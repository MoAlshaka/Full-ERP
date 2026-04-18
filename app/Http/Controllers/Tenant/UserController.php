<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index()
    {
        $users = User::where('tenant_id', auth()->user()->tenant_id)->get();
        return view('tenant.users.index', compact('users'));
    }

    public function create()
    {
        // Get roles specific to this tenant
        $roles = Role::where('tenant_id', auth()->user()->tenant_id)->get();
        return view('tenant.users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'is_super_admin' => 'nullable|boolean',
            'roles' => 'nullable|array',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'tenant_id' => auth()->user()->tenant_id,
        ]);

        if ($request->has('is_super_admin') && $request->is_super_admin) {
            // Assign the super-admin role. Spatie respects the current Tenant ID set by Middleware.
            $user->assignRole('super-admin');
        } elseif ($request->has('roles')) {
            $user->assignRole($request->roles);
        }

        return redirect()->route('tenant.users.index')->with('success', ___('User created successfully.'));
    }
}
