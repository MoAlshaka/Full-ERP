<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Delegate;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class DelegateController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view delegates', only: ['index', 'show']),
            new Middleware('permission:create delegates', only: ['create', 'store']),
            new Middleware('permission:edit delegates', only: ['edit', 'update', 'toggleStatus']),
            new Middleware('permission:delete delegates', only: ['destroy']),
        ];
    }

    public function index()
    {
        $delegates = Delegate::latest()->paginate(15);
        return view('tenant.delegates.index', compact('delegates'));
    }

    public function create()
    {
        return view('tenant.delegates.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'commission_type' => 'required|in:percentage,fixed',
            'commission_value' => 'required|numeric|min:0',
            'status' => 'boolean'
        ]);

        $tenantId = auth('admin')->check() ? auth('admin')->user()->tenant_id : auth()->user()->tenant_id;

        Delegate::create([
            'tenant_id' => $tenantId,
            'name' => $request->name,
            'phone' => $request->phone,
            'commission_type' => $request->commission_type,
            'commission_value' => $request->commission_value,
            'status' => $request->has('status') ? 1 : 0,
        ]);

        return redirect()->route('tenant.delegates.index')->with('success', ___('Delegate created successfully.'));
    }

    public function edit(Delegate $delegate)
    {
        return view('tenant.delegates.edit', compact('delegate'));
    }

    public function update(Request $request, Delegate $delegate)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'commission_type' => 'required|in:percentage,fixed',
            'commission_value' => 'required|numeric|min:0',
            'status' => 'boolean'
        ]);

        $delegate->update([
            'name' => $request->name,
            'phone' => $request->phone,
            'commission_type' => $request->commission_type,
            'commission_value' => $request->commission_value,
            'status' => $request->has('status') ? 1 : 0,
        ]);

        return redirect()->route('tenant.delegates.index')->with('success', ___('Delegate updated successfully.'));
    }

    public function destroy(Delegate $delegate)
    {
        if ($delegate->salesInvoices()->count() > 0) {
            return back()->with('error', ___('Cannot delete a delegate who has sales invoices linked.'));
        }

        $delegate->delete();
        return redirect()->route('tenant.delegates.index')->with('success', ___('Delegate deleted successfully.'));
    }

    public function toggleStatus(Delegate $delegate)
    {
        $delegate->update(['status' => !$delegate->status]);
        return back()->with('success', ___('Status updated successfully.'));
    }
}
