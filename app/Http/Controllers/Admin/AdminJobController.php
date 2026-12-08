<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\EditJob;
use Illuminate\Http\Request;

class AdminJobController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $query = EditJob::with('user');

        if (!empty($status)) {
            $query->where('status', $status);
        }

        $jobs = $query->orderBy('created_at', 'desc')->paginate(25);

        return response()->json($jobs);
    }

    public function retry(Request $request, $id)
    {
        $job = EditJob::findOrFail($id);
        $admin = $request->user();

        $job->update([
            'status' => 'open',
            'refunded' => false,
        ]);

        AdminAuditLog::log($admin, 'retry_job', 'EditJob', $job->id);

        return response()->json(['message' => 'Job status reset to open for reprocessing.']);
    }
}
