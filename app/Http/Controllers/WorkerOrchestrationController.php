<?php

namespace App\Http\Controllers;

use App\Services\Worker\WorkerJobService;
use App\Services\Worker\WorkerSignatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkerOrchestrationController extends Controller
{
    public function __construct(
        protected WorkerSignatureService $sigService,
        protected WorkerJobService $jobService
    ) {}

    protected function verifyWorker(Request $request): ?\Illuminate\Http\JsonResponse
    {
        $check = $this->sigService->verify(
            (string) $request->getContent(),
            $request->header('X-Vedit-Signature'),
            $request->header('X-Vedit-Timestamp'),
            $request->header('X-Vedit-Nonce'),
            $request->header('X-Vedit-Worker-Id')
        );
        if (!$check['valid']) {
            return response()->json(['message' => $check['reason']], $check['status']);
        }
        return null;
    }

    public function heartbeat(Request $request)
    {
        if ($err = $this->verifyWorker($request)) {
            return $err;
        }
        $workerId = (string) $request->header('X-Vedit-Worker-Id');
        $data = $request->validate([
            'cpu_percent' => 'required|numeric|min:0|max:100',
            'ram_percent' => 'required|numeric|min:0|max:100',
            'disk_free_gb' => 'required|numeric|min:0',
            'active_jobs' => 'required|integer|min:0',
            'max_concurrent_jobs' => 'required|integer|min:1',
        ]);

        DB::table('worker_health_heartbeats')->updateOrInsert(
            ['worker_id' => $workerId],
            array_merge($data, ['last_seen_at' => now('UTC'), 'updated_at' => now('UTC'), 'created_at' => now('UTC')])
        );

        return response()->json(['ok' => true, 'worker_id' => $workerId]);
    }

    public function poll(Request $request)
    {
        if ($err = $this->verifyWorker($request)) {
            return $err;
        }
        $workerId = (string) $request->header('X-Vedit-Worker-Id');
        $maxConcurrent = (int) $request->input('max_concurrent_jobs', 1);

        $job = $this->jobService->claimNextJob($workerId, $maxConcurrent);
        return response()->json(['job' => $job]);
    }

    public function progress(Request $request, string $jobUuid)
    {
        if ($err = $this->verifyWorker($request)) {
            return $err;
        }
        $workerId = (string) $request->header('X-Vedit-Worker-Id');
        $data = $request->validate([
            'status' => 'required|string|in:downloading,processing,validating,uploading',
            'progress_percent' => 'required|integer|min:0|max:99',
            'current_stage' => 'required|string|max:120',
        ]);

        try {
            $job = $this->jobService->updateProgress($jobUuid, $workerId, $data['status'], $data['progress_percent'], $data['current_stage']);
            return response()->json(['ok' => true, 'job' => $job]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    public function complete(Request $request, string $jobUuid)
    {
        if ($err = $this->verifyWorker($request)) {
            return $err;
        }
        $workerId = (string) $request->header('X-Vedit-Worker-Id');
        try {
            $res = $this->jobService->completeJob($jobUuid, $workerId, $request->all());
            return response()->json(['ok' => true] + $res);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    public function fail(Request $request, string $jobUuid)
    {
        if ($err = $this->verifyWorker($request)) {
            return $err;
        }
        $workerId = (string) $request->header('X-Vedit-Worker-Id');
        try {
            $job = $this->jobService->failJob($jobUuid, $workerId, (string) $request->input('error_message', 'Unknown worker failure'));
            return response()->json(['ok' => true, 'job' => $job]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }
}
