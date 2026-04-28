<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view users', only: ['index', 'create']),
            new Middleware('permission:create users', only: ['store']),
            new Middleware('permission:delete users', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $query = User::where('tenant_id', auth()->user()->tenant_id);

        // Search Filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->with('roles')->orderBy('created_at', 'desc')->paginate(10);
        
        if ($request->ajax()) {
            return response()->json([
                'status' => 200,
                'data' => view('tenant.users._table', compact('users'))->render(),
                'pagination' => (string) $users->links()
            ]);
        }

        return view('tenant.users.index', compact('users'));
    }

    public function create()
    {
        $roles = Role::where('tenant_id', auth()->user()->tenant_id)->get();
        return view('tenant.users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'roles' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 422, 'errors' => $validator->errors()], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'tenant_id' => auth()->user()->tenant_id,
        ]);

        if ($request->has('roles')) {
            $user->assignRole($request->roles);
        }

        return response()->json([
            'status' => 200,
            'message' => ___('User Created Successfully'),
            'data' => $user
        ]);
    }

    public function destroy(User $user)
    {
        if ($user->tenant_id != auth()->user()->tenant_id) {
            abort(403);
        }

        $user->delete();

        return response()->json([
            'status' => 200,
            'message' => ___('User Deleted Successfully')
        ]);
    }
}
