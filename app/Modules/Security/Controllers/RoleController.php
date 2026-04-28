<?php

namespace App\Modules\Security\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::where('tenant_id', auth()->user()->tenant_id)
            ->withCount('permissions')
            ->get();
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
            'guard_name' => 'web'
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
        if ($role->tenant_id != auth()->user()->tenant_id) {
            abort(403);
        }

        $permissions = Permission::where('guard_name', 'web')->orderBy('name')->get();
        $selectedPermissions = $role->permissions->pluck('name')->toArray();
        return view('modules.security.roles.edit', compact('role', 'permissions', 'selectedPermissions'));
    }

    public function update(Request $request, Role $role)
    {
        if ($role->tenant_id != auth()->user()->tenant_id) {
            abort(403);
        }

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
        if ($role->tenant_id != auth()->user()->tenant_id) {
            abort(403);
        }

        // Check if role is assigned to any users
        if ($role->users()->count() > 0) {
            return back()->with('error', ___('Cannot delete a role that is assigned to active users.'));
        }

        $role->delete();

        return redirect()->route('tenant.roles.index')->with('success', ___('Role deleted successfully.'));
    }
}
