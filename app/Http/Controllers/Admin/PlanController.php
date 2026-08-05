<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlanController extends Controller
{
    /**
     * Display all plans (AJAX JSON for modals).
     */
    public function index()
    {
        $plans = Plan::withCount('tenants')->latest()->get();
        return view('admin.plans.index', compact('plans'));
    }

    /**
     * Store a new plan via AJAX.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'               => 'required|string|max:255|unique:plans,name',
            'price'              => 'required|numeric|min:0',
            'duration_in_months' => 'required|integer|min:1',
            'status'             => 'boolean',
        ]);

        $plan = Plan::create([
            'name'               => $request->name,
            'price'              => $request->price,
            'duration_in_months' => $request->duration_in_months,
            'status'             => $request->boolean('status', true),
        ]);

        return response()->json([
            'status'  => 200,
            'message' => ___('Plan created successfully'),
            'data'    => $plan,
        ]);
    }

    /**
     * Update an existing plan via AJAX.
     */
    public function update(Request $request, Plan $plan)
    {
        $request->validate([
            'name'               => ['required', 'string', 'max:255', Rule::unique('plans', 'name')->ignore($plan->id)],
            'price'              => 'required|numeric|min:0',
            'duration_in_months' => 'required|integer|min:1',
            'status'             => 'boolean',
        ]);

        $plan->update([
            'name'               => $request->name,
            'price'              => $request->price,
            'duration_in_months' => $request->duration_in_months,
            'status'             => $request->boolean('status', true),
        ]);

        return response()->json([
            'status'  => 200,
            'message' => ___('Plan updated successfully'),
            'data'    => $plan,
        ]);
    }

    /**
     * Delete a plan (only if no tenants are using it).
     */
    public function destroy(Plan $plan)
    {
        if ($plan->tenants()->count() > 0) {
            return response()->json([
                'status'  => 422,
                'message' => ___('Cannot delete a plan that has active tenants assigned to it.'),
            ], 422);
        }

        $plan->delete();

        return response()->json([
            'status'  => 200,
            'message' => ___('Plan deleted successfully'),
        ]);
    }

    /**
     * Toggle active/inactive status.
     */
    public function toggleStatus(Plan $plan)
    {
        $plan->update(['status' => !$plan->status]);

        return response()->json([
            'status'         => 200,
            'message'        => ___('Status Updated Successfully'),
            'current_status' => $plan->status,
        ]);
    }
}
