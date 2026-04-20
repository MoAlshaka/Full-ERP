<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('phone', 'like', '%' . $request->search . '%');
        }

        $customers = $query->latest()->paginate(10);
        return view('tenant.customers.index', compact('customers'));
    }

    public function store(Request $request)
    {
        if(!$request->ajax()) abort(403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'tax_number' => 'nullable|string|max:255',
            'opening_balance' => 'required|numeric',
            'status' => 'required|boolean'
        ]);

        // When creating, set current_balance equal to opening_balance
        $validated['current_balance'] = $validated['opening_balance'];

        Customer::create($validated);
        return response()->json(['message' => ___('Customer created successfully.')]);
    }

    public function edit(Customer $customer)
    {
        return response()->json(['data' => $customer]);
    }

    public function update(Request $request, Customer $customer)
    {
        if(!$request->ajax()) abort(403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'tax_number' => 'nullable|string|max:255',
            'opening_balance' => 'required|numeric',
            'status' => 'required|boolean'
        ]);

        $customer->update($validated);
        return response()->json(['message' => ___('Customer updated successfully.')]);
    }

    public function destroy(Customer $customer, Request $request)
    {
        $customer->delete();
        if($request->ajax()) {
            return response()->json(['message' => ___('Deleted successfully.')]);
        }
        return back()->with('success', ___('Deleted successfully.'));
    }

    public function toggleStatus(Customer $customer, Request $request)
    {
        if(!$request->ajax()) abort(403);
        $customer->status = !$customer->status;
        $customer->save();
        return response()->json(['message' => ___('Status updated successfully.')]);
    }
}
