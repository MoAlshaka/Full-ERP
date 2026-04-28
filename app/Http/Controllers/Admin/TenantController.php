<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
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
        $query = Tenant::query();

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
        
        return view('admin.tenants.index', compact('tenants'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'domain' => 'required|string|max:255|unique:tenants,domain',
            'plan' => 'required|in:basic,pro,enterprise',
            'status' => 'required|in:active,suspended',
            // Admin User Fields
            'admin_name' => 'required|string|max:255',
            'admin_email' => 'required|email|unique:users,email',
            'admin_password' => 'required|string|min:8',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 422, 'errors' => $validator->errors()], 422);
        }

        try {
            return DB::transaction(function () use ($request) {
                // 1. Create Tenant
                $tenant = Tenant::create([
                    'name' => $request->name,
                    'domain' => $request->domain,
                    'plan' => $request->plan,
                    'status' => $request->status,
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
            'name' => 'required|string|max:255',
            'domain' => 'required|string|max:255|unique:tenants,domain,' . $tenant->id,
            'plan' => 'required|in:basic,pro,enterprise',
            'status' => 'required|in:active,suspended',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 422, 'errors' => $validator->errors()], 422);
        }

        $tenant->update($request->all());

        return response()->json([
            'status' => 200,
            'message' => ___('Tenant Updated Successfully'),
            'data' => $tenant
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
     * Toggle the status of the tenant.
     */
    public function toggleStatus(Tenant $tenant)
    {
        $tenant->status = $tenant->status === 'active' ? 'suspended' : 'active';
        $tenant->save();

        return response()->json([
            'status' => 200,
            'message' => ___('Status Updated Successfully'),
            'current_status' => $tenant->status
        ]);
    }
}
