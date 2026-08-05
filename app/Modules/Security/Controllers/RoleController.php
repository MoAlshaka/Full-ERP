<?php

namespace App\Modules\Security\Controllers;

use App\Http\Controllers\Concerns\AuthorizesTenantResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller implements HasMiddleware
{
    use AuthorizesTenantResource;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:view roles', only: ['index']),
            new Middleware('permission:create roles', only: ['create', 'store']),
            new Middleware('permission:edit roles', only: ['edit', 'update']),
            new Middleware('permission:delete roles', only: ['destroy']),
        ];
    }

    public function index()
    {
        $roles = Role::where('tenant_id', TenantContext::id())
            ->withCount(['permissions', 'users'])
            ->paginate(15);

        return view('modules.security.roles.index', compact('roles'));
    }

    public function create()
    {
        $permissions = Permission::where('guard_name', 'web')->orderBy('name')->get();

        return view('modules.security.roles.create', compact('permissions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,NULL,id,tenant_id,' . auth()->user()->tenant_id,
            'permissions' => 'nullable|array',
        ]);

        $role = Role::create([
            'name' => $request->name,
            'tenant_id' => auth()->user()->tenant_id,
            'guard_name' => 'web',
        ]);

        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        if ($request->ajax()) {
            return response()->json(['message' => ___('Role created successfully.')]);
        }

        return redirect()->route('tenant.roles.index')->with('success', ___('Role created successfully.'));
    }

    public function edit(Role $role)
    {
        $this->ensureBelongsToTenant($role);

        $permissions = Permission::where('guard_name', 'web')->orderBy('name')->get();
        $selectedPermissions = $role->permissions->pluck('name')->toArray();

        return view('modules.security.roles.edit', compact('role', 'permissions', 'selectedPermissions'));
    }

    public function update(Request $request, Role $role)
    {
        $this->ensureBelongsToTenant($role);

        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id . ',id,tenant_id,' . auth()->user()->tenant_id,
            'permissions' => 'nullable|array',
        ]);

        $role->update(['name' => $request->name]);
        $role->syncPermissions($request->permissions ?? []);

        if ($request->ajax()) {
            return response()->json(['message' => ___('Role updated successfully.')]);
        }

        return redirect()->route('tenant.roles.index')->with('success', ___('Role updated successfully.'));
    }

    public function destroy(Role $role)
    {
        $this->ensureBelongsToTenant($role);

        if ($role->users()->count() > 0) {
            return back()->with('error', ___('Cannot delete a role that is assigned to active users.'));
        }

        $role->delete();

        return redirect()->route('tenant.roles.index')->with('success', ___('Role deleted successfully.'));
    }
}
