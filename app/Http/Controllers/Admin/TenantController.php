<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\StandardCOASeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class TenantController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Tenant::with('plan');

        // Search Filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('domain', 'like', "%{$search}%");
            });
        }

        // Status Filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $tenants = $query->orderBy('created_at', 'desc')->paginate(10);
        $plans   = Plan::active()->get();

        return view('admin.tenants.index', compact('tenants', 'plans'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'           => 'required|string|max:255',
            'domain'         => 'required|string|max:255|unique:tenants,domain',
            'plan_id'        => 'required|exists:plans,id',
            'status'         => 'required|in:active,suspended',
            // Admin User Fields
            'admin_name'     => 'required|string|max:255',
            'admin_email'    => 'required|email|unique:users,email',
            'admin_password' => 'required|string|min:8',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 422, 'errors' => $validator->errors()], 422);
        }

        try {
            return DB::transaction(function () use ($request) {
                // 1. Determine subscription dates from selected plan
                $plan   = Plan::findOrFail($request->plan_id);
                $starts = Carbon::now();
                $ends   = $starts->copy()->addMonths($plan->duration_in_months);

                // 2. Create Tenant
                $tenant = Tenant::create([
                    'name'                   => $request->name,
                    'domain'                 => $request->domain,
                    'plan_id'                => $plan->id,
                    'status'                 => $request->status,
                    'subscription_starts_at' => $starts,
                    'subscription_ends_at'   => $ends,
                ]);

                // 2. Set Spatie Team ID for this tenant context
                setPermissionsTeamId($tenant->id);

                // 3. Create Tenant-Specific Super Admin Role
                $role = Role::create([
                    'name' => 'super-admin',
                    'tenant_id' => $tenant->id,
                    'guard_name' => 'web'
                ]);

                // 4. Give this role all web permissions
                $permissions = Permission::where('guard_name', 'web')->get();
                $role->syncPermissions($permissions);

                // 5. Create the Admin User
                $user = User::create([
                    'name' => $request->admin_name,
                    'email' => $request->admin_email,
                    'password' => Hash::make($request->admin_password),
                    'tenant_id' => $tenant->id,
                    'is_owner' => 1,
                ]);

                // 6. Assign Role
                $user->assignRole($role);

                // 7. Seed Standard Chart of Accounts, default account mappings, and default settings (SAR / 15% VAT)
                StandardCOASeeder::seedForTenant($tenant->id);
                app(\App\Services\AccountResolver::class)->installDefaultsForTenant((int) $tenant->id);
                \App\Models\TenantSetting::set('currency', 'SAR', (int) $tenant->id);
                \App\Models\TenantSetting::set('tax_rate', '15', (int) $tenant->id);

                return response()->json([
                    'status' => 200,
                    'message' => ___('Tenant and Super Admin Created Successfully'),
                    'data' => $tenant
                ]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => ___('Failed to create tenant: ') . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Tenant $tenant)
    {
        $validator = Validator::make($request->all(), [
            'name'    => 'required|string|max:255',
            'domain'  => 'required|string|max:255|unique:tenants,domain,' . $tenant->id,
            'plan_id' => 'required|exists:plans,id',
            'status'  => 'required|in:active,suspended',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 422, 'errors' => $validator->errors()], 422);
        }

        // Recalculate subscription end date only if plan actually changed
        $plan = Plan::findOrFail($request->plan_id);
        $starts = $tenant->subscription_starts_at ?? Carbon::now();
        $ends = ((int) $tenant->plan_id !== (int) $plan->id || !$tenant->subscription_ends_at)
            ? $starts->copy()->addMonths($plan->duration_in_months)
            : $tenant->subscription_ends_at;

        $tenant->update([
            'name'                   => $request->name,
            'domain'                 => $request->domain,
            'plan_id'                => $plan->id,
            'status'                 => $request->status,
            'subscription_starts_at' => $starts,
            'subscription_ends_at'   => $ends,
        ]);

        return response()->json([
            'status'  => 200,
            'message' => ___('Tenant Updated Successfully'),
            'data'    => $tenant->load('plan'),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Tenant $tenant)
    {
        $tenant->delete();

        return response()->json([
            'status' => 200,
            'message' => ___('Tenant Deleted Successfully')
        ]);
    }

    /**
     * Renew the tenant's subscription.
     * - If expired  → starts from today.
     * - If still active → extends from current end date (no loss of remaining days).
     */
    public function renew(Request $request, Tenant $tenant)
    {
        $validator = Validator::make($request->all(), [
            'plan_id' => 'required|exists:plans,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 422, 'errors' => $validator->errors()], 422);
        }

        $plan = Plan::findOrFail($request->plan_id);

        // Determine the new subscription range without overwriting active start date with a future date
        $now = Carbon::now();
        $isActiveFuture = $tenant->subscription_ends_at && $tenant->subscription_ends_at->isFuture();
        $starts = $isActiveFuture
            ? ($tenant->subscription_starts_at ?? $now)
            : $now;
        $baseForEnd = $isActiveFuture ? $tenant->subscription_ends_at : $now;
        $ends = $baseForEnd->copy()->addMonths($plan->duration_in_months);

        $tenant->update([
            'plan_id'                => $plan->id,
            'status'                 => 'active',    // Re-activate if suspended
            'subscription_starts_at' => $starts,
            'subscription_ends_at'   => $ends,
        ]);

        return response()->json([
            'status'  => 200,
            'message' => ___('Subscription renewed successfully until ') . $ends->format('Y-m-d'),
            'data'    => [
                'plan_name'   => $plan->name,
                'starts_at'   => $starts->format('Y-m-d'),
                'ends_at'     => $ends->format('Y-m-d'),
                'new_status'  => $tenant->status,
            ],
        ]);
    }

    /**
     * Toggle the status of the tenant.
     */
    public function toggleStatus(Tenant $tenant)
    {
        $tenant->status = $tenant->status === 'active' ? 'suspended' : 'active';
        $tenant->save();

        return response()->json([
            'status'         => 200,
            'message'        => ___('Status Updated Successfully'),
            'current_status' => $tenant->status,
        ]);
    }
}
