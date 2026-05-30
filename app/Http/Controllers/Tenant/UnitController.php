<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class UnitController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view inventory', only: ['index', 'show']),
            new Middleware('permission:manage units', only: ['create', 'store', 'edit', 'update', 'destroy', 'toggleStatus']),
        ];
    }

    public function index()
    {
        $units = Unit::with('baseUnit')->latest()->paginate(15);
        return view('tenant.units.index', compact('units'));
    }

    public function create()
    {
        $baseUnits = Unit::whereNull('base_unit_id')->where('status', 1)->get();
        return view('tenant.units.create', compact('baseUnits'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:50',
            'base_unit_id' => 'nullable|exists:units,id',
            'operator' => 'required|in:*,/',
            'operator_value' => 'required|numeric|min:1',
            'status' => 'boolean'
        ]);

        $tenantId = auth('admin')->check() ? auth('admin')->user()->tenant_id : auth()->user()->tenant_id;

        Unit::create([
            'tenant_id' => $tenantId,
            'name' => $request->name,
            'short_name' => $request->short_name,
            'base_unit_id' => $request->base_unit_id,
            'operator' => $request->base_unit_id ? $request->operator : '*',
            'operator_value' => $request->base_unit_id ? $request->operator_value : 1,
            'status' => $request->has('status') ? 1 : 0,
        ]);

        return redirect()->route('tenant.units.index')->with('success', ___('Unit created successfully.'));
    }

    public function edit(Unit $unit)
    {
        $baseUnits = Unit::whereNull('base_unit_id')->where('status', 1)->where('id', '!=', $unit->id)->get();
        return view('tenant.units.edit', compact('unit', 'baseUnits'));
    }

    public function update(Request $request, Unit $unit)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:50',
            'base_unit_id' => 'nullable|exists:units,id',
            'operator' => 'required|in:*,/',
            'operator_value' => 'required|numeric|min:1',
            'status' => 'boolean'
        ]);

        $unit->update([
            'name' => $request->name,
            'short_name' => $request->short_name,
            'base_unit_id' => $request->base_unit_id,
            'operator' => $request->base_unit_id ? $request->operator : '*',
            'operator_value' => $request->base_unit_id ? $request->operator_value : 1,
            'status' => $request->has('status') ? 1 : 0,
        ]);

        return redirect()->route('tenant.units.index')->with('success', ___('Unit updated successfully.'));
    }

    public function destroy(Unit $unit)
    {
        $unit->delete();
        return redirect()->route('tenant.units.index')->with('success', ___('Unit deleted successfully.'));
    }

    public function toggleStatus(Unit $unit)
    {
        $unit->update(['status' => !$unit->status]);
        return back()->with('success', ___('Status updated successfully.'));
    }
}
