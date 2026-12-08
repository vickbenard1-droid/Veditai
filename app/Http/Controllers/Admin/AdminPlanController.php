<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminPlanController extends Controller
{
    /**
     * List all plans and credit packages.
     */
    public function index(Request $request)
    {
        $plans = Plan::orderBy('type', 'asc')->orderBy('price_minor', 'asc')->get();
        return response()->json($plans);
    }

    /**
     * Create a new plan or credit pack.
     */
    public function store(Request $request)
    {
        $request->validate([
            'code' => 'required|string|alpha_dash|unique:plans,code',
            'name' => 'required|string|max:100',
            'type' => ['required', Rule::in(['onetime', 'monthly', 'yearly'])],
            'price_minor' => 'required|integer|min:0',
            'currency' => 'required|string|size:3',
            'credits' => 'required|integer|min:1',
            'paystack_plan_code' => 'nullable|string|max:100',
            'active' => 'boolean',
        ]);

        $admin = $request->user();

        $plan = Plan::create([
            'code' => strtolower(trim($request->code)),
            'name' => $request->name,
            'type' => $request->type,
            'price_minor' => (int) $request->price_minor,
            'currency' => strtoupper($request->currency),
            'credits' => (int) $request->credits,
            'paystack_plan_code' => $request->paystack_plan_code ?: null,
            'active' => $request->boolean('active', true),
        ]);

        AdminAuditLog::log($admin, 'create_plan', 'Plan', $plan->id, [
            'code' => $plan->code,
            'name' => $plan->name,
            'price_minor' => $plan->price_minor,
            'credits' => $plan->credits,
        ]);

        return response()->json([
            'message' => 'Plan created successfully.',
            'plan' => $plan,
        ], 201);
    }

    /**
     * Update an existing plan.
     */
    public function update(Request $request, $id)
    {
        $plan = Plan::findOrFail($id);
        $admin = $request->user();

        $request->validate([
            'name' => 'sometimes|string|max:100',
            'price_minor' => 'sometimes|integer|min:0',
            'currency' => 'sometimes|string|size:3',
            'credits' => 'sometimes|integer|min:1',
            'paystack_plan_code' => 'nullable|string|max:100',
            'active' => 'sometimes|boolean',
        ]);

        $updates = $request->only(['name', 'price_minor', 'currency', 'credits', 'paystack_plan_code', 'active']);
        if (isset($updates['currency'])) {
            $updates['currency'] = strtoupper($updates['currency']);
        }

        $plan->update($updates);

        AdminAuditLog::log($admin, 'update_plan', 'Plan', $plan->id, [
            'updated_fields' => array_keys($updates),
            'new_values' => $updates,
        ]);

        return response()->json([
            'message' => 'Plan updated successfully.',
            'plan' => $plan,
        ]);
    }

    /**
     * Delete or deactivate a plan.
     */
    public function destroy(Request $request, $id)
    {
        $plan = Plan::findOrFail($id);
        $admin = $request->user();

        $planCode = $plan->code;
        $plan->delete();

        AdminAuditLog::log($admin, 'delete_plan', 'Plan', $id, [
            'deleted_code' => $planCode,
        ]);

        return response()->json(['message' => 'Plan deleted successfully.']);
    }
}
