<?php

namespace App\Modules\Security\Controllers;

use App\Http\Controllers\Concerns\AuthorizesTenantResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class UserController extends Controller implements HasMiddleware
{
    use AuthorizesTenantResource;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:view users', only: ['index']),
            new Middleware('permission:create users', only: ['create', 'store']),
            new Middleware('permission:edit users', only: ['edit', 'update']),
            new Middleware('permission:delete users', only: ['destroy']),
        ];
    }
    public function index()
    {
        $users = User::where('tenant_id', TenantContext::id())
            ->with('roles')
            ->paginate(15);

        $roles = Role::where('tenant_id', TenantContext::id())->orderBy('name')->get();

        return view('modules.security.users.index', compact('users', 'roles'));
    }

    public function create()
    {
        $roles = Role::where('tenant_id', auth()->user()->tenant_id)->get();
        $permissions = Permission::where('guard_name', 'web')->get();
        return view('modules.security.users.create', compact('roles', 'permissions'));
    }

    public function store(Request $request)
    {
        $tenantId = TenantContext::id();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'roles' => 'nullable|array',
            'roles.*' => ['string', Rule::exists('roles', 'name')->where('tenant_id', $tenantId)->where('guard_name', 'web')],
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'tenant_id' => auth()->user()->tenant_id,
        ]);

        if ($request->has('roles')) {
            $user->syncRoles($request->roles);
        }

        if ($request->has('permissions')) {
            $user->syncPermissions($request->permissions);
        }

        if ($request->ajax()) {
            return response()->json(['message' => ___('User created successfully.')]);
        }

        return redirect()->route('tenant.users.index')->with('success', ___('User created successfully.'));
    }

    public function edit(User $user)
    {
        $this->ensureBelongsToTenant($user);

        if ($user->isOwner() && !auth()->user()->isOwner()) {
            abort(403, ___('Only the system owner can modify the owner account.'));
        }

        $roles = Role::where('tenant_id', auth()->user()->tenant_id)->get();
        $permissions = Permission::where('guard_name', 'web')->get();
        $userRoles = $user->roles->pluck('name')->toArray();
        $userPermissions = $user->permissions->pluck('name')->toArray();
        
        return view('modules.security.users.edit', compact('user', 'roles', 'permissions', 'userRoles', 'userPermissions'));
    }

    public function update(Request $request, User $user)
    {
        $this->ensureBelongsToTenant($user);

        if ($user->isOwner() && !auth()->user()->isOwner()) {
            abort(403, ___('Only the system owner can modify the owner account.'));
        }

        $tenantId = TenantContext::id();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'roles' => 'nullable|array',
            'roles.*' => ['string', Rule::exists('roles', 'name')->where('tenant_id', $tenantId)->where('guard_name', 'web')],
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        if (!$user->isOwner()) {
            $user->syncRoles($request->roles ?? []);
            $user->syncPermissions($request->permissions ?? []);
        }

        if ($request->ajax()) {
            return response()->json(['message' => ___('User updated successfully.')]);
        }

        return redirect()->route('tenant.users.index')->with('success', ___('User updated successfully.'));
    }
    public function destroy(User $user)
    {
        $this->ensureBelongsToTenant($user);

        if ($user->isOwner()) {
            return back()->with('error', ___('The system owner cannot be deleted.'));
        }

        if ($user->id === auth()->id()) {
            return back()->with('error', ___('You cannot delete your own account.'));
        }

        $user->delete();

        return redirect()->route('tenant.users.index')->with('success', ___('User deleted successfully.'));
    }
}
