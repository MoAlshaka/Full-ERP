<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\SalesInvoice;
use App\Models\Voucher;
use App\Models\Supplier;
use App\Models\PurchaseInvoice;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class StatementController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view reports', only: ['customerStatement', 'supplierStatement', 'ledgerStatement']),
        ];
    }

    // ============================================
    // CUSTOMER STATEMENT
    // ============================================
    public function customerStatement(Request $request)
    {
        $customers  = Customer::orderBy('name')->get();
        $customerId = $request->get('customer_id');
        $fromDate   = $request->get('from', date('Y-m-01'));
        $toDate     = $request->get('to', date('Y-m-d'));

        $customer    = null;
        $transactions = collect();
        $openingBalance = 0;

        if ($customerId) {
            $customer = Customer::findOrFail($customerId);
            $statement = app(\App\Services\ArSubledgerService::class)->getCustomerStatement(
                (int) $customer->tenant_id,
                (int) $customer->id,
                $fromDate,
                $toDate
            );

            $openingBalance = $statement['opening_balance'];
            $transactions = $statement['transactions'];
        }

        return view('tenant.reports.customer_statement', compact(
            'customers',
            'customer',
            'transactions',
            'openingBalance',
            'fromDate',
            'toDate',
            'customerId'
        ));
    }

    // ============================================
    // SUPPLIER STATEMENT
    // ============================================
    public function supplierStatement(Request $request)
    {
        $suppliers   = Supplier::orderBy('name')->get();
        $supplierId  = $request->get('supplier_id');
        $fromDate    = $request->get('from', date('Y-m-01'));
        $toDate      = $request->get('to', date('Y-m-d'));

        $supplier    = null;
        $transactions = collect();
        $openingBalance = 0;

        if ($supplierId) {
            $supplier = Supplier::findOrFail($supplierId);
            $statement = app(\App\Services\ApSubledgerService::class)->getSupplierStatement(
                (int) $supplier->tenant_id,
                (int) $supplier->id,
                $fromDate,
                $toDate
            );

            $openingBalance = $statement['opening_balance'];
            $transactions = $statement['transactions'];
        }

        return view('tenant.reports.supplier_statement', compact(
            'suppliers',
            'supplier',
            'transactions',
            'openingBalance',
            'fromDate',
            'toDate',
            'supplierId'
        ));
    }
}
