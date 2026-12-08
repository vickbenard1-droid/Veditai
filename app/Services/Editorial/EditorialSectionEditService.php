<?php

namespace App\Services\Editorial;

use App\Models\Project;
use Illuminate\Support\Facades\DB;

class EditorialSectionEditService
{
    public function __construct(protected QualityControlService $qcService) {}

    /**
     * Apply a strictly scoped edit patch to a single narrative section.
     * Validates ownership, section existence, timeline fingerprint (stale-version guard),
     * captures undo snapshot, applies atomically, and invalidates prior export approval.
     */
    public function applySectionEdit(
        Project $project,
        int $userId,
        string $sectionId,
        array $patch,
        ?string $expectedFingerprint = null
    ): array {
        if ((int) $project->user_id !== $userId) {
            throw new \RuntimeException('Forbidden: You do not own this project.');
        }

        $state = is_array($project->timeline_state) ? $project->timeline_state : [];
        $sections = collect($state['sections'] ?? []);
        $targetSection = $sections->firstWhere('section_id', $sectionId);

        if (!$targetSection) {
            throw new \InvalidArgumentException("Section '{$sectionId}' does not exist in this project.");
        }

        $currentFingerprint = QualityControlService::timelineFingerprint($state);
        if ($expectedFingerprint !== null && !hash_equals($currentFingerprint, $expectedFingerprint)) {
            throw new \DomainException('Stale timeline version: timeline has been modified since your last fetch.');
        }

        // Reject any patch attempting to touch clips outside the permitted section
        if (isset($patch['clips']) && is_array($patch['clips'])) {
            foreach ($patch['clips'] as $c) {
                if (isset($c['section_id']) && $c['section_id'] !== $sectionId) {
                    throw new \InvalidArgumentException("Patch scope violation: clip targets section '{$c['section_id']}' instead of '{$sectionId}'.");
                }
            }
        }

        // Capture undo snapshot before mutating
        $snapshot = $state;
        unset($snapshot['undoStack'], $snapshot['redoStack']);
        $undoStack = $state['undoStack'] ?? [];
        $undoStack[] = [
            'captured_at' => now('UTC')->toIso8601String(),
            'section_id' => $sectionId,
            'state' => $snapshot,
        ];
        if (count($undoStack) > 20) {
            $undoStack = array_slice($undoStack, -20);
        }

        // Apply strictly scoped clip updates within $sectionId
        if (!empty($patch['transition'])) {
            foreach ($state['clips'] as &$clip) {
                if (($clip['section_id'] ?? null) === $sectionId) {
                    $clip['transition'] = (string) $patch['transition'];
                    $clip['transition_out'] = (string) $patch['transition'];
                }
            }
            unset($clip);
        }

        if (isset($patch['trim_end_delta']) && is_numeric($patch['trim_end_delta'])) {
            $delta = (float) $patch['trim_end_delta'];
            foreach ($state['clips'] as &$clip) {
                if (($clip['section_id'] ?? null) === $sectionId) {
                    $newOut = round(max((float) $clip['source_in'] + 0.5, (float) $clip['source_out'] + $delta), 3);
                    $clip['source_out'] = $newOut;
                    $clip['end'] = $newOut;
                    $clip['duration'] = round($newOut - (float) $clip['source_in'], 3);
                }
            }
            unset($clip);
        }

        // Recalculate sequential timeline positions
        $cursor = 0.0;
        foreach ($state['clips'] as &$c) {
            $dur = round((float) ($c['duration'] ?? 0), 3);
            $c['timeline_in'] = round($cursor, 3);
            $c['timeline_out'] = round($cursor + $dur, 3);
            $cursor += $dur;
        }
        unset($c);

        // Invalidate previous export approval & mark QC stale
        $state['undoStack'] = $undoStack;
        $state['redoStack'] = [];
        $state['reviewState'] = [
            'status' => 'pending_review',
            'approved_at' => null,
            'approved_fingerprint' => null,
            'qc_stale' => true,
        ];

        DB::transaction(function () use ($project, $state) {
            $project->timeline_state = $state;
            $project->save();
        });

        return [
            'timeline_state' => $state,
            'timeline_fingerprint' => QualityControlService::timelineFingerprint($state),
        ];
    }

    public function undo(Project $project, int $userId): array
    {
        if ((int) $project->user_id !== $userId) {
            throw new \RuntimeException('Forbidden: You do not own this project.');
        }

        $state = is_array($project->timeline_state) ? $project->timeline_state : [];
        $undoStack = $state['undoStack'] ?? [];
        if (empty($undoStack)) {
            throw new \InvalidArgumentException('Nothing to undo.');
        }

        $currentSnapshot = $state;
        unset($currentSnapshot['undoStack'], $currentSnapshot['redoStack']);

        $prevEntry = array_pop($undoStack);
        $restored = $prevEntry['state'];
        $redoStack = $state['redoStack'] ?? [];
        $redoStack[] = ['captured_at' => now('UTC')->toIso8601String(), 'state' => $currentSnapshot];

        $restored['undoStack'] = $undoStack;
        $restored['redoStack'] = $redoStack;
        $restored['reviewState'] = [
            'status' => 'pending_review',
            'approved_at' => null,
            'approved_fingerprint' => null,
            'qc_stale' => true,
        ];

        DB::transaction(function () use ($project, $restored) {
            $project->timeline_state = $restored;
            $project->save();
        });

        return $restored;
    }

    public function redo(Project $project, int $userId): array
    {
        if ((int) $project->user_id !== $userId) {
            throw new \RuntimeException('Forbidden: You do not own this project.');
        }

        $state = is_array($project->timeline_state) ? $project->timeline_state : [];
        $redoStack = $state['redoStack'] ?? [];
        if (empty($redoStack)) {
            throw new \InvalidArgumentException('Nothing to redo.');
        }

        $currentSnapshot = $state;
        unset($currentSnapshot['undoStack'], $currentSnapshot['redoStack']);

        $nextEntry = array_pop($redoStack);
        $restored = $nextEntry['state'];
        $undoStack = $state['undoStack'] ?? [];
        $undoStack[] = ['captured_at' => now('UTC')->toIso8601String(), 'state' => $currentSnapshot];

        $restored['undoStack'] = $undoStack;
        $restored['redoStack'] = $redoStack;
        $restored['reviewState'] = [
            'status' => 'pending_review',
            'approved_at' => null,
            'approved_fingerprint' => null,
            'qc_stale' => true,
        ];

        DB::transaction(function () use ($project, $restored) {
            $project->timeline_state = $restored;
            $project->save();
        });

        return $restored;
    }

    /**
     * Server-side explicit owner approval bound to the exact timeline fingerprint.
     * Blocks approval if any critical QC issue remains unresolved.
     */
    public function approveTimeline(Project $project, int $userId, array $analysisMeta = []): array
    {
        if ((int) $project->user_id !== $userId) {
            throw new \RuntimeException('Forbidden: Only the project owner can approve final export.');
        }

        $state = is_array($project->timeline_state) ? $project->timeline_state : [];
        $qcReport = $this->qcService->evaluate($state, $analysisMeta);

        if ($qcReport['blocks_export']) {
            throw new \DomainException('Cannot approve: Critical QC issues must be resolved before final export.');
        }

        $fingerprint = $qcReport['timeline_fingerprint'];
        $state['reviewState'] = [
            'status' => 'approved',
            'approved_by' => $userId,
            'approved_at' => now('UTC')->toIso8601String(),
            'approved_fingerprint' => $fingerprint,
            'qc_stale' => false,
        ];
        $state['lastQcReport'] = $qcReport;

        DB::transaction(function () use ($project, $state) {
            $project->timeline_state = $state;
            $project->save();
        });

        return [
            'approved' => true,
            'approved_fingerprint' => $fingerprint,
            'qc_report' => $qcReport,
        ];
    }

    /**
     * Enforce mandatory server-side approval before final master export.
     */
    public function assertApprovedForExport(Project $project, int $userId): bool
    {
        if ((int) $project->user_id !== $userId) {
            throw new \RuntimeException('Forbidden: You do not own this project.');
        }

        $state = is_array($project->timeline_state) ? $project->timeline_state : [];
        $review = $state['reviewState'] ?? [];
        if (($review['status'] ?? null) !== 'approved' || empty($review['approved_fingerprint'])) {
            throw new \DomainException('Export blocked: Project timeline has not been explicitly approved by the owner.');
        }

        $currentFingerprint = QualityControlService::timelineFingerprint($state);
        if (!hash_equals((string) $review['approved_fingerprint'], $currentFingerprint)) {
            throw new \DomainException('Export blocked: Timeline has changed since approval. Re-review and approve again.');
        }

        return true;
    }
}
