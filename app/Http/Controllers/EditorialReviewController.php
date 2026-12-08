<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\Editorial\EditorialSectionEditService;
use App\Services\Editorial\QualityControlService;
use Illuminate\Http\Request;

class EditorialReviewController extends Controller
{
    public function __construct(
        protected QualityControlService $qcService,
        protected EditorialSectionEditService $sectionService
    ) {}

    public function runQc(Request $request)
    {
        $data = $request->validate(['project_id' => 'required|integer|exists:projects,id']);
        $project = Project::findOrFail($data['project_id']);
        if ((int) $project->user_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $report = $this->qcService->evaluate(is_array($project->timeline_state) ? $project->timeline_state : []);
        return response()->json($report);
    }

    public function approve(Request $request)
    {
        $data = $request->validate(['project_id' => 'required|integer|exists:projects,id']);
        $project = Project::findOrFail($data['project_id']);

        try {
            $result = $this->sectionService->approveTimeline($project, (int) $request->user()->id);
            return response()->json($result);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function sectionEdit(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|integer|exists:projects,id',
            'section_id' => 'required|string|max:80',
            'expected_fingerprint' => 'nullable|string|max:128',
            'patch' => 'required|array',
        ]);

        $project = Project::findOrFail($data['project_id']);

        try {
            $result = $this->sectionService->applySectionEdit(
                $project,
                (int) $request->user()->id,
                $data['section_id'],
                $data['patch'],
                $data['expected_fingerprint'] ?? null
            );
            return response()->json($result);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function undo(Request $request)
    {
        $data = $request->validate(['project_id' => 'required|integer|exists:projects,id']);
        $project = Project::findOrFail($data['project_id']);
        try {
            return response()->json(['timeline_state' => $this->sectionService->undo($project, (int) $request->user()->id)]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function redo(Request $request)
    {
        $data = $request->validate(['project_id' => 'required|integer|exists:projects,id']);
        $project = Project::findOrFail($data['project_id']);
        try {
            return response()->json(['timeline_state' => $this->sectionService->redo($project, (int) $request->user()->id)]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
