<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminAuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'two_factor_pin' => 'nullable|string',
        ]);

        $admin = Admin::where('email', strtolower($request->email))->first();

        if (!$admin || !Hash::check($request->password, $admin->password)) {
            return response()->json(['message' => 'Invalid administrative credentials.'], 401);
        }

        if ($admin->status === 'suspended') {
            return response()->json(['message' => 'Administrator account is suspended.'], 403);
        }

        if ($admin->two_factor_enabled && !empty($admin->two_factor_pin)) {
            if ($request->two_factor_pin !== $admin->two_factor_pin) {
                return response()->json(['message' => 'Invalid Two-Factor PIN.'], 422);
            }
        }

        $admin->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        AdminAuditLog::log($admin, 'admin_login', 'Admin', $admin->id, [
            'ip' => $request->ip(),
        ]);

        $token = $admin->createToken('admin-control-centre', ['admin'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'admin' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => $admin->role,
                'two_factor_enabled' => $admin->two_factor_enabled,
            ],
        ]);
    }

    public function me(Request $request)
    {
        $admin = $request->user();
        return response()->json([
            'id' => $admin->id,
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => $admin->role,
            'two_factor_enabled' => $admin->two_factor_enabled,
            'last_login_at' => $admin->last_login_at?->toIso8601String(),
        ]);
    }

    public function logout(Request $request)
    {
        $admin = $request->user();
        if ($admin) {
            AdminAuditLog::log($admin, 'admin_logout', 'Admin', $admin->id);
            $admin->currentAccessToken()->delete();
        }
        return response()->json(['message' => 'Logged out successfully.']);
    }
}
