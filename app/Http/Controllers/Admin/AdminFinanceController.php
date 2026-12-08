<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Subscription;
use Illuminate\Http\Request;

class AdminFinanceController extends Controller
{
    public function transactions(Request $request)
    {
        $status = $request->query('status');
        $query = Payment::with(['user', 'plan']);

        if (!empty($status)) {
            $query->where('status', $status);
        }

        $payments = $query->orderBy('created_at', 'desc')->paginate(25);

        return response()->json($payments);
    }

    public function subscriptions(Request $request)
    {
        $status = $request->query('status');
        $query = Subscription::with(['user', 'plan']);

        if (!empty($status)) {
            $query->where('status', $status);
        }

        $subs = $query->orderBy('created_at', 'desc')->paginate(25);

        return response()->json($subs);
    }

    public function exportTransactionsCsv(Request $request)
    {
        try {
            $token = $request->bearerToken() ?: $request->query('token');
            if (!$token) {
                return response()->json(['message' => 'Unauthorized: Administrator authentication required.'], 401);
            }

            $tokenModel = \Laravel\Sanctum\PersonalAccessToken::findToken($token);
            if (!$tokenModel || !($tokenModel->tokenable instanceof \App\Models\Admin)) {
                return response()->json(['message' => 'Forbidden: Invalid administrator session.'], 403);
            }

            $payments = Payment::with('user')->orderBy('created_at', 'desc')->get();

            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="vedit_transactions_' . date('Y-m-d') . '.csv"',
            ];

            $callback = function () use ($payments) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['ID', 'Reference', 'Customer Name', 'Customer Email', 'Amount (NGN)', 'Status', 'Date']);

                foreach ($payments as $p) {
                    fputcsv($file, [
                        $p->id,
                        $p->reference,
                        $p->user?->name ?? 'N/A',
                        $p->user?->email ?? 'N/A',
                        ($p->amount_minor ?? 0) / 100,
                        $p->status ?? 'success',
                        $p->created_at ? $p->created_at->toIso8601String() : '',
                    ]);
                }
                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Export error: ' . $e->getMessage()], 500);
        }
    }
}
