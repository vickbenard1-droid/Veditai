<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Services\Editorial\EditorialSectionEditService;
use App\Services\Editorial\QualityControlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EditorialStage4Test extends TestCase
{
    use RefreshDatabase;

    private function createProjectWithTwoSections(User $owner): Project
    {
        return Project::create([
            'user_id' => $owner->id,
            'name' => 'Stage 4 QC Project',
            'timeline_state' => [
                'aspect_ratio' => '16:9',
                'color_preset' => 'documentary',
                'sections' => [
                    ['section_id' => 'sec_1', 'role' => 'cold_open', 'timeline_in' => 0.0, 'timeline_out' => 10.0],
                    ['section_id' => 'sec_2', 'role' => 'body', 'timeline_in' => 10.0, 'timeline_out' => 20.0],
                ],
                'clips' => [
                    ['id' => 'c_1', 'section_id' => 'sec_1', 'media_id' => 1, 'source_in' => 0.0, 'source_out' => 10.0, 'duration' => 10.0, 'timeline_in' => 0.0, 'timeline_out' => 10.0, 'transition' => 'cut'],
                    ['id' => 'c_2', 'section_id' => 'sec_2', 'media_id' => 2, 'source_in' => 0.0, 'source_out' => 10.0, 'duration' => 10.0, 'timeline_in' => 10.0, 'timeline_out' => 20.0, 'transition' => 'cut'],
                ],
                'broll' => [],
                'graphics' => [
                    ['graphic_id' => 'g_1', 'type' => 'lower_third', 'timeline_in' => 1.0, 'duration' => 3.5, 'timeline_out' => 4.5],
                ],
                'subtitles' => [
                    ['caption_id' => 'cap_1', 'start' => 0.5, 'end' => 3.0, 'text' => 'Hello world.', 'cps' => 4.8, 'review_required' => false],
                ],
                'audio' => [
                    'dialogue' => ['gain_db' => 0.0],
                    'music' => ['volume_db' => -16.0],
                    'ducking' => ['enabled' => true],
                ],
                'reviewState' => ['status' => 'pending_review', 'approved_at' => null],
            ],
        ]);
    }

    public function test_all_eleven_qc_checks_and_requires_worker_honesty(): void
    {
        $owner = User::factory()->create();
        $project = $this->createProjectWithTwoSections($owner);
        $qc = new QualityControlService();

        // Without worker frame/AV data -> checks 10 & 11 honestly return requires_worker (never false pass)
        $report = $qc->evaluate($project->timeline_state);
        $this->assertEquals(11, $report['checks_count']);
        $this->assertFalse($report['blocks_export']);
        $byName = collect($report['checks'])->keyBy('check');
        $this->assertEquals('requires_worker', $byName['black_frozen_frames']['status']);
        $this->assertEquals('requires_worker', $byName['audio_video_sync']['status']);
        $this->assertEquals('pass', $byName['speech_continuity']['status']);

        // With worker data exceeding 80ms A/V drift -> critical fail blocking export
        $failReport = $qc->evaluate($project->timeline_state, ['black_frames' => [], 'av_drift_ms' => 120.0]);
        $this->assertTrue($failReport['blocks_export']);
        $failByName = collect($failReport['checks'])->keyBy('check');
        $this->assertEquals('critical', $failByName['audio_video_sync']['severity']);
        $this->assertEquals('pass', $failByName['black_frozen_frames']['status']);
    }

    public function test_mandatory_approval_fingerprint_binding_and_invalidation(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $project = $this->createProjectWithTwoSections($owner);
        $svc = new EditorialSectionEditService(new QualityControlService());

        // Export blocked before approval
        try {
            $svc->assertApprovedForExport($project, $owner->id);
            $this->fail('Expected unapproved export to be blocked.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('not been explicitly approved', $e->getMessage());
        }

        // Non-owner cannot approve
        Sanctum::actingAs($other);
        $this->postJson('/api/studio/editorial/approve', ['project_id' => $project->id])->assertStatus(403);

        // Owner approves -> export allowed
        Sanctum::actingAs($owner);
        $res = $this->postJson('/api/studio/editorial/approve', ['project_id' => $project->id])->assertStatus(200);
        $fingerprint = $res->json('approved_fingerprint');
        $project->refresh();
        $this->assertTrue($svc->assertApprovedForExport($project, $owner->id));

        // Scoped section edit invalidates approval automatically
        $editRes = $this->postJson('/api/studio/editorial/section-edit', [
            'project_id' => $project->id,
            'section_id' => 'sec_1',
            'expected_fingerprint' => $fingerprint,
            'patch' => ['transition' => 'dissolve', 'trim_end_delta' => -1.5],
        ])->assertStatus(200);

        $project->refresh();
        $this->assertEquals('pending_review', $project->timeline_state['reviewState']['status']);
        // sec_1 updated, sec_2 untouched
        $this->assertEquals('dissolve', $project->timeline_state['clips'][0]['transition']);
        $this->assertEquals('cut', $project->timeline_state['clips'][1]['transition']);

        // Stale fingerprint rejected with 409 Conflict
        $this->postJson('/api/studio/editorial/section-edit', [
            'project_id' => $project->id,
            'section_id' => 'sec_1',
            'expected_fingerprint' => $fingerprint,
            'patch' => ['transition' => 'fadeblack'],
        ])->assertStatus(409);

        // Undo restores previous transition, Redo reapplies dissolve
        $this->postJson('/api/studio/editorial/undo', ['project_id' => $project->id])->assertStatus(200);
        $project->refresh();
        $this->assertEquals('cut', $project->timeline_state['clips'][0]['transition']);

        $this->postJson('/api/studio/editorial/redo', ['project_id' => $project->id])->assertStatus(200);
        $project->refresh();
        $this->assertEquals('dissolve', $project->timeline_state['clips'][0]['transition']);
    }

    public function test_invalid_section_id_and_scope_violation_are_rejected(): void
    {
        $owner = User::factory()->create();
        $project = $this->createProjectWithTwoSections($owner);
        Sanctum::actingAs($owner);

        // Unknown section_id -> 422
        $this->postJson('/api/studio/editorial/section-edit', [
            'project_id' => $project->id,
            'section_id' => 'sec_nonexistent',
            'patch' => ['transition' => 'dissolve'],
        ])->assertStatus(422);

        // Out-of-scope clip patch targeting sec_2 while editing sec_1 -> 422
        $this->postJson('/api/studio/editorial/section-edit', [
            'project_id' => $project->id,
            'section_id' => 'sec_1',
            'patch' => ['clips' => [['section_id' => 'sec_2']]],
        ])->assertStatus(422);
    }
}
