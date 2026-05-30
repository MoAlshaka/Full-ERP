<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CostCenter;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class CostCenterController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view coa', only: ['index', 'show']),
            new Middleware('permission:manage accounting', only: ['create', 'store', 'edit', 'update', 'destroy']),
        ];
    }

    public function index()
    {
        $costCenters = CostCenter::with('parent')->latest()->paginate(15);
        $parents = CostCenter::whereNull('parent_id')->get();
        return view('tenant.cost_centers.index', compact('costCenters', 'parents'));
    }

    public function create()
    {
        $parents = CostCenter::all();
        return view('tenant.cost_centers.create', compact('parents'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:cost_centers,code',
            'parent_id' => 'nullable|exists:cost_centers,id',
            'description' => 'nullable|string',
            'status' => 'boolean'
        ]);

        $tenantId = auth('admin')->check() ? auth('admin')->user()->tenant_id : auth()->user()->tenant_id;

        CostCenter::create([
            'tenant_id' => $tenantId,
            'name' => $request->name,
            'code' => $request->code,
            'parent_id' => $request->parent_id,
            'description' => $request->description,
            'status' => $request->has('status') ? 1 : 0,
        ]);

        return redirect()->route('tenant.cost-centers.index')->with('success', ___('Cost Center created successfully.'));
    }

    public function edit(CostCenter $cost_center)
    {
        $parents = CostCenter::where('id', '!=', $cost_center->id)->get();
        return view('tenant.cost_centers.edit', compact('cost_center', 'parents'));
    }

    public function update(Request $request, CostCenter $cost_center)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:cost_centers,code,' . $cost_center->id,
            'parent_id' => 'nullable|exists:cost_centers,id',
            'description' => 'nullable|string',
            'status' => 'boolean'
        ]);

        // Prevent self-parenting
        if ($request->parent_id == $cost_center->id) {
            return back()->with('error', ___('A cost center cannot be its own parent.'));
        }

        $cost_center->update([
            'name' => $request->name,
            'code' => $request->code,
            'parent_id' => $request->parent_id,
            'description' => $request->description,
            'status' => $request->has('status') ? 1 : 0,
        ]);

        return redirect()->route('tenant.cost-centers.index')->with('success', ___('Cost Center updated successfully.'));
    }

    public function destroy(CostCenter $cost_center)
    {
        if ($cost_center->children()->count() > 0) {
            return back()->with('error', ___('Cannot delete a cost center that has sub-centers.'));
        }

        if ($cost_center->journalItems()->count() > 0) {
            return back()->with('error', ___('Cannot delete a cost center that has journal entries linked to it.'));
        }

        $cost_center->delete();
        return redirect()->route('tenant.cost-centers.index')->with('success', ___('Cost Center deleted successfully.'));
    }

    public function toggleStatus(CostCenter $cost_center)
    {
        $cost_center->update(['status' => !$cost_center->status]);
        return back()->with('success', ___('Status updated successfully.'));
    }
}
