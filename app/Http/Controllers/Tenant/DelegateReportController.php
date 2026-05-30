<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Delegate;
use App\Models\SalesInvoice;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class DelegateReportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view reports', only: ['index']),
        ];
    }

    public function index(Request $request)
    {
        $fromDate = $request->get('from', date('Y-m-01'));
        $toDate   = $request->get('to', date('Y-m-d'));
        $delegateId = $request->get('delegate_id');

        $delegates = Delegate::all();

        // Build summary per delegate
        $query = Delegate::with(['salesInvoices' => function ($q) use ($fromDate, $toDate) {
            $q->where('status', 'completed')
                ->whereBetween('date', [$fromDate, $toDate]);
        }]);

        if ($delegateId) {
            $query->where('id', $delegateId);
        }

        $delegateStats = $query->get()->map(function ($delegate) {
            $invoices   = $delegate->salesInvoices;
            $totalSales = $invoices->sum('total_amount');
            $totalPaid  = $invoices->sum('paid_amount');
            $invoiceCount = $invoices->count();

            // Calculate commission
            $commission = 0;
            if ($delegate->commission_type === 'percentage') {
                $commission = ($totalSales * $delegate->commission_value) / 100;
            } else {
                // Fixed: per invoice
                $commission = $invoiceCount * $delegate->commission_value;
            }

            return [
                'id'              => $delegate->id,
                'name'            => $delegate->name,
                'phone'           => $delegate->phone,
                'commission_type' => $delegate->commission_type,
                'commission_value' => $delegate->commission_value,
                'invoice_count'   => $invoiceCount,
                'total_sales'     => $totalSales,
                'total_paid'      => $totalPaid,
                'commission'      => round($commission, 2),
                'status'          => $delegate->status,
                'invoices'        => $invoices,
            ];
        })->filter(fn($d) => $request->filled('show_all') || $d['invoice_count'] > 0);

        return view('tenant.reports.delegates_commission', compact(
            'delegateStats',
            'delegates',
            'fromDate',
            'toDate',
            'delegateId'
        ));
    }
}
