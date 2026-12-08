<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use App\Models\Project;
use App\Services\Editorial\EditorialDirectorService;
use App\Services\Editorial\EditorialInstructionResolver;
use App\Services\Editorial\EditPlanValidator;
use App\Services\Editorial\FootageIntelligenceService;
use App\Services\Editorial\QualityControlService;
use App\Services\Editorial\TimelineAssemblyService;
use App\Services\Worker\WorkerJobService;
use Illuminate\Http\Request;

class EditorialPipelineController extends Controller
{
    public function __construct(
        protected EditorialInstructionResolver $instructionResolver,
        protected FootageIntelligenceService $footageService,
        protected EditorialDirectorService $directorService,
        protected EditPlanValidator $planValidator,
        protected TimelineAssemblyService $timelineService,
        protected QualityControlService $qcService,
        protected WorkerJobService $workerJobService
    ) {}

    /**
     * POST /api/studio/editorial/run
     * Unified Stage 1-5 Editorial Pipeline:
     * Resolves 4-tier preferences -> analyzes full project footage -> generates & validates V2.1 plan ->
     * applies confidence-based cuts -> assembles multi-track timeline (graphics, captions, audio) ->
     * runs 11-check QC -> persists pending_review state.
     * NEVER auto-enqueues a final render job.
     */
    public function run(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|integer|exists:projects,id',
            'media_ids' => 'required|array|min:1',
            'media_ids.*' => 'integer',
            'profile' => 'nullable|string|in:' . implode(',', EditPlanValidator::VALID_PROFILES),
            'intensity' => 'nullable|string|in:' . implode(',', EditPlanValidator::VALID_INTENSITIES),
            'aspect_ratio' => 'nullable|string|in:16:9,9:16,1:1,4:5,4:3',
            'target_duration_sec' => 'nullable|numeric|min:3|max:3600',
            'project_instructions' => 'nullable|array',
            'session_instructions' => 'nullable|array',
        ]);

        $user = $request->user();
        $project = Project::findOrFail($data['project_id']);
        if ((int) $project->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Forbidden: You do not own this project.'], 403);
        }

        // Verify ownership of all referenced media
        $requestedIds = array_values(array_unique($data['media_ids']));
        $mediaFiles = MediaFile::whereIn('id', $requestedIds)
            ->where('user_id', $user->id)
            ->get();

        if ($mediaFiles->count() !== count($requestedIds)) {
            return response()->json(['message' => 'Forbidden or missing media_id in request.'], 403);
        }

        // Resolve 4-tier editorial instructions
        $projectInstr = $data['project_instructions'] ?? [];
        $sessionInstr = $data['session_instructions'] ?? [];
        if (!empty($data['profile'])) {
            $sessionInstr['preferred_profile'] = $data['profile'];
        }
        if (!empty($data['intensity'])) {
            $sessionInstr['cut_intensity'] = $data['intensity'];
        }
        if (!empty($data['aspect_ratio'])) {
            $sessionInstr['aspect_ratio'] = $data['aspect_ratio'];
        }

        $resolved = $this->instructionResolver->resolve($user->id, $projectInstr, $sessionInstr);
        $prefs = $resolved['resolved'];

        // Stage 1: Full-project footage intelligence & Editorial Director
        $footageIndex = $this->footageService->analyzeProjectFootage($project->id, $mediaFiles);
        $plan = $this->directorService->generateEditPlan($footageIndex, [
            'project_id' => $project->id,
            'profile' => $prefs['preferred_profile'],
            'intensity' => $prefs['cut_intensity'],
            'aspect_ratio' => $prefs['aspect_ratio'],
            'target_duration_sec' => $data['target_duration_sec'] ?? null,
            'title' => $project->name,
        ]);

        $validation = $this->planValidator->validate($plan);
        if (!$validation['valid']) {
            return response()->json([
                'message' => 'Generated edit plan failed V2.1 validation.',
                'errors' => $validation['errors'],
            ], 422);
        }

        // Stage 2 & 3: Intelligent cutting + multi-track timeline assembly (graphics, captions, audio)
        $timelineState = $this->timelineService->assembleAndPersist($project, $plan, null);

        // Stage 4: Run 11-check QC & store pending_review (NEVER auto-export)
        $qcReport = $this->qcService->evaluate($timelineState);
        $timelineState['lastQcReport'] = $qcReport;
        $timelineState['preferenceProvenance'] = $resolved['provenance'];
        $project->timeline_state = $timelineState;
        $project->save();

        return response()->json([
            'project_id' => $project->id,
            'review_status' => $timelineState['reviewState']['status'],
            'timeline_fingerprint' => $qcReport['timeline_fingerprint'],
            'preference_provenance' => $resolved['provenance'],
            'footage_summary' => [
                'clip_count' => $footageIndex['clip_count'],
                'total_source_duration_sec' => $footageIndex['total_source_duration_sec'],
                'relationships' => $footageIndex['relationships'],
            ],
            'qc_report' => $qcReport,
            'timeline_state' => $timelineState,
        ]);
    }

    /**
     * POST /api/studio/editorial/export
     * Enforces exact owner approval + fingerprint + QC + render config allowlist,
     * then idempotently enqueues a worker render job via WorkerJobService.
     */
    public function export(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|integer|exists:projects,id',
            'idempotency_key' => 'required|string|max:100',
            'render_config' => 'nullable|array',
            'priority' => 'nullable|integer|min:1|max:10',
        ]);

        $user = $request->user();
        $project = Project::findOrFail($data['project_id']);

        $renderConfig = array_merge([
            'video_codec' => 'libx264',
            'audio_codec' => 'aac',
            'format' => 'mp4',
            'resolution' => '1920x1080',
            'fps' => 30,
        ], $data['render_config'] ?? []);

        try {
            $result = $this->workerJobService->enqueue(
                $project,
                (int) $user->id,
                $data['idempotency_key'],
                $renderConfig,
                (int) ($data['priority'] ?? 5)
            );
            return response()->json($result, $result['duplicate'] ? 200 : 201);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
