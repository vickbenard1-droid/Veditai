<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminAdminController extends Controller
{
    /**
     * List all administrators (Super Admin only).
     */
    public function index(Request $request)
    {
        $admins = Admin::orderBy('id', 'asc')
            ->select(['id', 'name', 'email', 'role', 'status', 'two_factor_enabled', 'last_login_at', 'last_login_ip', 'created_at'])
            ->get();

        return response()->json($admins);
    }

    /**
     * Create a new administrator account.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:admins,email',
            'password' => 'required|string|min:8',
            'role' => ['required', Rule::in(['super_admin', 'admin', 'billing_manager', 'marketing_manager', 'support'])],
        ]);

        $currentAdmin = $request->user();

        $admin = Admin::create([
            'name' => $request->name,
            'email' => strtolower(trim($request->email)),
            'password' => $request->password,
            'role' => $request->role,
            'status' => 'active',
            'two_factor_enabled' => false,
        ]);

        AdminAuditLog::log($currentAdmin, 'create_admin', 'Admin', $admin->id, [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => $admin->role,
        ]);

        return response()->json([
            'message' => 'Administrator account created successfully.',
            'admin' => $admin->makeHidden(['password', 'two_factor_pin']),
        ], 201);
    }

    /**
     * Update an administrator account.
     */
    public function update(Request $request, $id)
    {
        $admin = Admin::findOrFail($id);
        $currentAdmin = $request->user();

        // Prevent non-super admins from modifying other accounts
        if (!$currentAdmin->isSuperAdmin() && $currentAdmin->id !== $admin->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => ['sometimes', 'email', Rule::unique('admins')->ignore($admin->id)],
            'role' => ['sometimes', Rule::in(['super_admin', 'admin', 'billing_manager', 'marketing_manager', 'support'])],
            'status' => ['sometimes', Rule::in(['active', 'suspended'])],
            'password' => 'nullable|string|min:8',
        ]);

        $updates = [];
        if ($request->has('name')) $updates['name'] = $request->name;
        if ($request->has('email')) $updates['email'] = strtolower(trim($request->email));
        if ($request->has('role') && $currentAdmin->isSuperAdmin()) $updates['role'] = $request->role;
        if ($request->has('status') && $currentAdmin->isSuperAdmin()) {
            // Cannot suspend the only or primary super admin
            if ($admin->id === 1 && $request->status === 'suspended') {
                return response()->json(['message' => 'Cannot suspend the primary Super Admin.'], 422);
            }
            $updates['status'] = $request->status;
        }
        if (!empty($request->password)) {
            $updates['password'] = Hash::make($request->password);
        }

        $admin->update($updates);

        AdminAuditLog::log($currentAdmin, 'update_admin', 'Admin', $admin->id, [
            'updated_fields' => array_keys($updates),
        ]);

        return response()->json([
            'message' => 'Administrator updated successfully.',
            'admin' => $admin->makeHidden(['password', 'two_factor_pin']),
        ]);
    }

    /**
     * Delete an administrator account.
     */
    public function destroy(Request $request, $id)
    {
        $admin = Admin::findOrFail($id);
        $currentAdmin = $request->user();

        if ($admin->id === 1 || $admin->id === $currentAdmin->id) {
            return response()->json(['message' => 'Cannot delete your own or the primary Super Admin account.'], 422);
        }

        $email = $admin->email;
        $admin->delete();

        AdminAuditLog::log($currentAdmin, 'delete_admin', 'Admin', $id, [
            'deleted_email' => $email,
        ]);

        return response()->json(['message' => 'Administrator account deleted successfully.']);
    }
}
