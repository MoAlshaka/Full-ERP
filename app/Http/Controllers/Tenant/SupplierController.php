<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class SupplierController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view purchases', only: ['index']),
            new Middleware('permission:manage suppliers', only: ['store', 'edit', 'update', 'destroy', 'toggleStatus']),
        ];
    }

    public function index(Request $request)
    {
        $query = Supplier::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('phone', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%');
        }

        $suppliers = $query->latest()->paginate(10);
        return view('tenant.suppliers.index', compact('suppliers'));
    }

    public function store(Request $request)
    {
        if(!$request->ajax()) abort(403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'tax_number' => 'nullable|string|max:255',
            'status' => 'required|boolean'
        ]);

        Supplier::create($validated);
        return response()->json(['message' => ___('Supplier created successfully.')]);
    }

    public function edit(Supplier $supplier)
    {
        return response()->json(['data' => $supplier]);
    }

    public function update(Request $request, Supplier $supplier)
    {
        if(!$request->ajax()) abort(403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'tax_number' => 'nullable|string|max:255',
            'status' => 'required|boolean'
        ]);

        $supplier->update($validated);
        return response()->json(['message' => ___('Supplier updated successfully.')]);
    }

    public function destroy(Supplier $supplier, Request $request)
    {
        $supplier->delete();
        if($request->ajax()) {
            return response()->json(['message' => ___('Deleted successfully.')]);
        }
        return back()->with('success', ___('Deleted successfully.'));
    }

    public function toggleStatus(Supplier $supplier, Request $request)
    {
        if(!$request->ajax()) abort(403);
        $supplier->status = !$supplier->status;
        $supplier->save();
        return response()->json(['message' => ___('Status updated successfully.')]);
    }
}
