<?php

namespace App\Http\Controllers;

use App\Models\CreditLedger;
use App\Models\User;
use App\Services\CrmAutomationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:8',
        ]);
        $user = User::create($d);
        if (config('vedit.trial_credits') > 0) {
            CreditLedger::create(['user_id' => $user->id, 'delta' => config('vedit.trial_credits'), 'reason' => 'trial']);
        }
        try {
            app(CrmAutomationService::class)->trigger('user_registered', $user, ['credits' => $user->creditBalance()]);
        } catch (\Throwable $e) {}
        return response()->json(['token' => $user->createToken('vedit-desktop')->plainTextToken, 'credits' => $user->creditBalance()], 201);
    }

    public function login(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required']);
        $user = User::where('email', $d['email'])->first();
        if (!$user || !Hash::check($d['password'], $user->password)) {
            return response()->json(['message' => 'Wrong email or password'], 422);
        }
        return response()->json(['token' => $user->createToken('vedit-desktop')->plainTextToken, 'credits' => $user->creditBalance()]);
    }

    public function me(Request $r)
    {
        $u = $r->user();
        $sub = $u->subscriptions()->with('plan')->where('status', 'active')->latest()->first();
        return response()->json([
            'name' => $u->name,
            'email' => $u->email,
            'credits' => $u->creditBalance(),
            'subscription' => $sub ? ['plan' => $sub->plan->name, 'renews_or_ends' => $sub->current_period_end] : null,
        ]);
    }
}
