<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\CreditLedger;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->query('q');
        $status = $request->query('status');
        $query = User::with(['subscriptions.plan']);

        if (!empty($q)) {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }

        if (!empty($status)) {
            $query->where('status', $status);
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(20);

        $users->getCollection()->transform(function ($u) {
            $activeSub = $u->subscriptions->firstWhere('status', 'active');
            return [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'status' => $u->status ?? 'active',
                'credits' => $u->creditBalance(),
                'subscription_plan' => $activeSub ? $activeSub->plan?->name : 'Free Tier',
                'subscription_status' => $activeSub ? 'active' : 'none',
                'created_at' => $u->created_at->toIso8601String(),
            ];
        });

        return response()->json($users);
    }

    public function show($id)
    {
        $user = User::with(['subscriptions.plan'])->findOrFail($id);
        $credits = $user->creditBalance();
        $recentJobs = $user->editJobs()->orderBy('created_at', 'desc')->take(10)->get();
        $recentPayments = $user->payments()->orderBy('created_at', 'desc')->take(10)->get();
        $creditHistory = CreditLedger::where('user_id', $user->id)->orderBy('created_at', 'desc')->take(15)->get();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'status' => $user->status ?? 'active',
            'credits' => $credits,
            'created_at' => $user->created_at->toIso8601String(),
            'subscriptions' => $user->subscriptions,
            'recent_jobs' => $recentJobs,
            'recent_payments' => $recentPayments,
            'credit_history' => $creditHistory,
        ]);
    }

    public function adjustCredits(Request $request, $id)
    {
        $request->validate([
            'delta' => 'required|integer',
            'reason' => 'required|string|min:4|max:255',
        ]);

        $user = User::findOrFail($id);
        $admin = $request->user();

        DB::transaction(function () use ($user, $admin, $request) {
            $prevBalance = $user->creditBalance();
            $newBalance = $prevBalance + $request->delta;

            CreditLedger::create([
                'user_id' => $user->id,
                'delta' => $request->delta,
                'reason' => 'admin_adjustment: ' . $request->reason,
                'reference' => 'ADMIN-' . $admin->id . '-' . now()->timestamp,
            ]);

            AdminAuditLog::log($admin, 'adjust_credits', 'User', $user->id, [
                'user_email' => $user->email,
                'delta' => $request->delta,
                'previous_balance' => $prevBalance,
                'new_balance' => $newBalance,
                'reason' => $request->reason,
            ]);
        });

        return response()->json([
            'message' => 'Credits adjusted successfully.',
            'new_balance' => $user->creditBalance(),
        ]);
    }

    public function suspend(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $admin = $request->user();

        $user->update(['status' => 'suspended']);
        $user->tokens()->delete(); // Invalidate all active sessions

        AdminAuditLog::log($admin, 'suspend_user', 'User', $user->id, [
            'user_email' => $user->email,
            'reason' => $request->input('reason', 'Administrative suspension'),
        ]);

        return response()->json([
            'message' => 'User account suspended and all active sessions revoked.',
            'status' => 'suspended',
        ]);
    }

    public function reactivate(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $admin = $request->user();

        $user->update(['status' => 'active']);

        AdminAuditLog::log($admin, 'reactivate_user', 'User', $user->id, [
            'user_email' => $user->email,
        ]);

        return response()->json([
            'message' => 'User account reactivated successfully.',
            'status' => 'active',
        ]);
    }

    public function resetPassword(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $admin = $request->user();

        $tempPassword = Str::random(12) . '!Aa1';
        $user->update(['password' => Hash::make($tempPassword)]);
        $user->tokens()->delete(); // Invalidate sessions

        AdminAuditLog::log($admin, 'reset_user_password', 'User', $user->id, [
            'user_email' => $user->email,
        ]);

        return response()->json([
            'message' => 'Password reset successfully. The temporary password must be provided to the user securely.',
            'temporary_password' => $tempPassword,
        ]);
    }
}
