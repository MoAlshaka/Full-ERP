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

            // Opening Balance = completed purchase invoices - returns - payments before fromDate
            $prevInvoices = PurchaseInvoice::where('supplier_id', $supplierId)
                ->where('status', 'completed')
                ->where('date', '<', $fromDate)
                ->get();
            $prevReturns = \App\Models\PurchaseReturn::where('supplier_id', $supplierId)
                ->where('status', 'completed')
                ->where('date', '<', $fromDate)
                ->get();
            $prevPayments = Voucher::where('supplier_id', $supplierId)
                ->where('date', '<', $fromDate)
                ->get();

            $openingBalance = $prevInvoices->sum('total_amount')
                - $prevReturns->sum('total_amount')
                - $prevPayments->where('type', 'payment')->sum('amount')
                + $prevPayments->where('type', 'receipt')->sum('amount');

            // Transactions within range (completed invoices only — never include drafts or voided)
            $invoices = PurchaseInvoice::where('supplier_id', $supplierId)
                ->where('status', 'completed')
                ->whereBetween('date', [$fromDate, $toDate])
                ->orderBy('date')
                ->get()
                ->map(fn($inv) => [
                    'date'        => $inv->date,
                    'type'        => 'invoice',
                    'reference'   => $inv->reference_no,
                    'description' => ___('Purchase Invoice'),
                    'debit'       => $inv->total_amount,  // what we owe supplier
                    'credit'      => 0,
                    'id'          => $inv->id,
                ]);

            $returns = \App\Models\PurchaseReturn::where('supplier_id', $supplierId)
                ->where('status', 'completed')
                ->whereBetween('date', [$fromDate, $toDate])
                ->orderBy('date')
                ->get()
                ->map(fn($ret) => [
                    'date'        => $ret->date,
                    'type'        => 'return',
                    'reference'   => $ret->return_no,
                    'description' => ___('Purchase Return'),
                    'debit'       => 0,
                    'credit'      => $ret->total_amount,
                    'id'          => $ret->id,
                ]);

            $payments = Voucher::where('supplier_id', $supplierId)
                ->whereBetween('date', [$fromDate, $toDate])
                ->orderBy('date')
                ->get()
                ->map(fn($v) => [
                    'date'        => $v->date,
                    'type'        => $v->type,
                    'reference'   => $v->voucher_no,
                    'description' => $v->type === 'payment' ? ___('Payment Voucher') : ___('Receipt Voucher'),
                    'debit'       => $v->type === 'receipt' ? $v->amount : 0,
                    'credit'      => $v->type === 'payment' ? $v->amount : 0,
                    'id'          => null,
                ]);

            $typeOrder = ['invoice' => 1, 'return' => 2, 'receipt' => 3, 'payment' => 4];
            $transactions = $invoices->concat($returns)->concat($payments)
                ->sortBy(fn ($t) => sprintf('%s-%d-%010d', substr((string) $t['date'], 0, 10), $typeOrder[$t['type']] ?? 9, (int) ($t['id'] ?? 0)))
                ->values();

            $runningBalance = $openingBalance;
            $transactions = $transactions->map(function ($t) use (&$runningBalance) {
                $runningBalance += ($t['debit'] - $t['credit']);
                $t['balance'] = $runningBalance;
                return $t;
            });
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
