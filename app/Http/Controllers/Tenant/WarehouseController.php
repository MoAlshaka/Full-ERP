<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use Illuminate\Http\Request;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class WarehouseController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view inventory', only: ['index', 'show']),
            new Middleware('permission:manage warehouses', only: ['store', 'edit', 'update', 'destroy', 'toggleStatus']),
        ];
    }

    public function index(Request $request)
    {
        $query = Warehouse::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('location', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $warehouses = $query->latest()->paginate(10)->withQueryString();
        return view('tenant.warehouses.index', compact('warehouses'));
    }

    public function store(Request $request)
    {
        if(!$request->ajax()) abort(403);

        $validated = $request->validate([
            'name' => 'required|array',
            'name.en' => 'required|string|max:255',
            'name.ar' => 'required|string|max:255',
            'location' => 'nullable|array',
            'location.en' => 'nullable|string|max:255',
            'location.ar' => 'nullable|string|max:255',
            'status' => 'required|boolean'
        ]);

        Warehouse::create($validated);
        return response()->json(['message' => ___('Warehouse created successfully.')]);
    }

    public function show(Warehouse $warehouse)
    {
        return view('tenant.warehouses.show', compact('warehouse'));
    }

    public function edit(Warehouse $warehouse)
    {
        $warehouse->name_translations = $warehouse->getTranslations('name');
        $warehouse->location_translations = $warehouse->getTranslations('location');
        return response()->json(['data' => $warehouse]);
    }

    public function update(Request $request, Warehouse $warehouse)
    {
        if(!$request->ajax()) abort(403);

        $validated = $request->validate([
            'name' => 'required|array',
            'name.en' => 'required|string|max:255',
            'name.ar' => 'required|string|max:255',
            'location' => 'nullable|array',
            'location.en' => 'nullable|string|max:255',
            'location.ar' => 'nullable|string|max:255',
            'status' => 'required|boolean'
        ]);

        $warehouse->update($validated);
        return response()->json(['message' => ___('Warehouse updated successfully.')]);
    }

    public function destroy(Warehouse $warehouse, Request $request)
    {
        $warehouse->delete();
        if($request->ajax()) {
            return response()->json(['message' => ___('Deleted successfully.')]);
        }
        return back()->with('success', ___('Deleted successfully.'));
    }
    public function toggleStatus(Warehouse $warehouse, Request $request)
    {
        if(!$request->ajax()) abort(403);
        $warehouse->status = !$warehouse->status;
        $warehouse->save();
        return response()->json(['message' => ___('Status updated successfully.')]);
    }
}
