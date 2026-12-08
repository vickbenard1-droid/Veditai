<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $projects = Project::where('user_id', $request->user()->id)
            ->orderBy('updated_at', 'desc')
            ->get();

        return response()->json($projects);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'nullable|string|max:120',
            'aspect_ratio' => 'nullable|string|in:16:9,9:16,1:1,4:5,4:3',
            'timeline_state' => 'nullable|array',
        ]);

        $project = Project::create([
            'user_id' => $request->user()->id,
            'name' => $data['name'] ?? 'Untitled Project',
            'aspect_ratio' => $data['aspect_ratio'] ?? '16:9',
            'timeline_state' => $data['timeline_state'] ?? null,
            'status' => 'draft',
        ]);

        return response()->json($project, 201);
    }

    public function show(Request $request, $id)
    {
        $project = Project::with('mediaFiles')
            ->where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$project) {
            return response()->json(['message' => 'Project not found'], 404);
        }

        return response()->json($project);
    }

    public function update(Request $request, $id)
    {
        $project = Project::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$project) {
            return response()->json(['message' => 'Project not found'], 404);
        }

        $data = $request->validate([
            'name' => 'nullable|string|max:120',
            'aspect_ratio' => 'nullable|string|in:16:9,9:16,1:1,4:5,4:3',
            'timeline_state' => 'nullable|array',
            'status' => 'nullable|string|in:draft,rendering,completed',
        ]);

        $project->update(array_filter($data, fn($v) => !is_null($v)));

        return response()->json($project);
    }

    public function destroy(Request $request, $id)
    {
        $project = Project::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$project) {
            return response()->json(['message' => 'Project not found'], 404);
        }

        $project->delete();

        return response()->json(['message' => 'Project deleted successfully']);
    }

    public function duplicate(Request $request, $id)
    {
        $orig = Project::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $copy = Project::create([
            'user_id' => $request->user()->id,
            'name' => $orig->name . ' (Copy)',
            'aspect_ratio' => $orig->aspect_ratio,
            'timeline_state' => $orig->timeline_state,
            'status' => 'draft',
        ]);

        return response()->json($copy, 201);
    }
}
