<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class CustomerController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view sales', only: ['index', 'export']),
            new Middleware('permission:manage customers', only: ['store', 'edit', 'update', 'destroy', 'toggleStatus', 'import', 'importTemplate']),
        ];
    }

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
            'credit_limit' => 'nullable|numeric|min:0',
            'status' => 'required|boolean'
        ]);

        // When creating, set current_balance equal to opening_balance
        $validated['current_balance'] = $validated['opening_balance'];
        $validated['credit_limit'] = $validated['credit_limit'] ?? null;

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
            'credit_limit' => 'nullable|numeric|min:0',
            'status' => 'required|boolean'
        ]);

        $customer->update($validated);
        return response()->json(['message' => ___('Customer updated successfully.')]);
    }

    public function destroy(Customer $customer, Request $request)
    {
        // Revert Lead status if this customer was originally a lead
        if ($customer->lead_id) {
            \App\Models\Lead::where('id', $customer->lead_id)->update(['status' => 'interested']);
        }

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

    public function export(\App\Services\DataMigrationService $migrationService)
    {
        $callback = $migrationService->exportCustomers();
        
        return response()->stream($callback, 200, [
            "Content-type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=customers_export_" . date('Y-m-d') . ".csv",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ]);
    }

    public function import(Request $request, \App\Services\DataMigrationService $migrationService)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt'
        ]);

        try {
            $result = $migrationService->importCustomers($request->file('csv_file'));
            
            $msg = ___('Imported successfully.') . ' (' . $result['success'] . ' ' . ___('success') . ', ' . $result['failed'] . ' ' . ___('failed') . ')';
            
            if (!empty($result['errors'])) {
                return back()->with('success', $msg)->with('import_errors', $result['errors']);
            }
            
            return back()->with('success', $msg);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function importTemplate(\App\Services\DataMigrationService $migrationService)
    {
        $callback = $migrationService->getCustomerTemplate();
        
        return response()->stream($callback, 200, [
            "Content-type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=customers_import_template.csv",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ]);
    }
}
