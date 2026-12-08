<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CrmCampaign;
use App\Models\CrmLead;
use App\Models\EditJob;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use App\Models\CreditLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function stats(Request $request)
    {
        $totalUsers = User::count();
        $newUsersThisMonth = User::where('created_at', '>=', now()->startOfMonth())->count();

        $activeSubscriptions = Subscription::where('status', 'active')->count();
        $cancelledSubscriptions = Subscription::where('status', 'cancelled')->count();

        $totalRevenueMinor = (int) Payment::where('status', 'success')->sum('amount_minor');
        $revenueThisMonthMinor = (int) Payment::where('status', 'success')
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('amount_minor');

        $successfulPayments = Payment::where('status', 'success')->count();
        $failedPayments = Payment::where('status', '!=', 'success')->count();

        $totalJobs = EditJob::count();
        $completedJobs = EditJob::where('status', 'done')->count();
        $failedJobs = EditJob::where('status', 'failed')->count();
        $pendingJobs = EditJob::where('status', 'open')->count();

        $totalCreditsIssued = (int) CreditLedger::where('delta', '>', 0)->sum('delta');
        $totalCreditsConsumed = abs((int) CreditLedger::where('delta', '<', 0)->sum('delta'));

        $totalLeads = CrmLead::count();
        $convertedLeads = CrmLead::where('stage', 'converted')->count();
        $campaignsSent = CrmCampaign::where('status', 'sent')->count();

        return response()->json([
            'users' => [
                'total' => $totalUsers,
                'new_this_month' => $newUsersThisMonth,
            ],
            'subscriptions' => [
                'active' => $activeSubscriptions,
                'cancelled' => $cancelledSubscriptions,
            ],
            'finances' => [
                'total_revenue_ngn' => $totalRevenueMinor / 100,
                'monthly_revenue_ngn' => $revenueThisMonthMinor / 100,
                'successful_payments' => $successfulPayments,
                'failed_payments' => $failedPayments,
            ],
            'video_jobs' => [
                'total' => $totalJobs,
                'completed' => $completedJobs,
                'failed' => $failedJobs,
                'pending' => $pendingJobs,
            ],
            'credits' => [
                'issued' => $totalCreditsIssued,
                'consumed' => $totalCreditsConsumed,
            ],
            'crm' => [
                'total_leads' => $totalLeads,
                'converted_leads' => $convertedLeads,
                'campaigns_sent' => $campaignsSent,
            ],
        ]);
    }
}
