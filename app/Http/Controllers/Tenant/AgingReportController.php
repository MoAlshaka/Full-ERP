<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\SalesInvoice;
use App\Models\PurchaseInvoice;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Carbon\Carbon;

class AgingReportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view reports', only: ['receivable', 'payable']),
        ];
    }

    /**
     * Accounts Receivable Aging (Customers who owe us money)
     */
    public function receivable(Request $request)
    {
        $asOfDate = $request->get('as_of_date', now()->format('Y-m-d'));
        $asOf = Carbon::parse($asOfDate);

        // Get all customers with unpaid/partial invoices
        $customers = Customer::whereHas('invoices', function ($q) use ($asOfDate) {
            $q->where('status', 'completed')
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->where('date', '<=', $asOfDate);
        })->with(['invoices' => function ($q) use ($asOfDate) {
            $q->where('status', 'completed')
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->where('date', '<=', $asOfDate);
        }])->get();

        $aging = $customers->map(function ($customer) use ($asOf) {
            $buckets = ['current' => 0, 'days_1_30' => 0, 'days_31_60' => 0, 'days_61_90' => 0, 'over_90' => 0];
            $total = 0;

            foreach ($customer->invoices as $invoice) {
                $outstanding = $invoice->due_amount; // amount still owed
                if ($outstanding <= 0) continue;

                $daysPast = Carbon::parse($invoice->date)->diffInDays($asOf);
                $total += $outstanding;

                if ($daysPast <= 0)         $buckets['current']    += $outstanding;
                elseif ($daysPast <= 30)    $buckets['days_1_30']  += $outstanding;
                elseif ($daysPast <= 60)    $buckets['days_31_60'] += $outstanding;
                elseif ($daysPast <= 90)    $buckets['days_61_90'] += $outstanding;
                else                        $buckets['over_90']    += $outstanding;
            }

            return array_merge($buckets, [
                'customer'  => $customer,
                'total'     => $total,
                'invoices'  => $customer->invoices,
            ]);
        })->filter(fn($r) => $r['total'] > 0)->sortByDesc('total')->values();

        // Grand totals
        $grandTotals = [
            'current'    => $aging->sum('current'),
            'days_1_30'  => $aging->sum('days_1_30'),
            'days_31_60' => $aging->sum('days_31_60'),
            'days_61_90' => $aging->sum('days_61_90'),
            'over_90'    => $aging->sum('over_90'),
            'total'      => $aging->sum('total'),
        ];

        return view('tenant.reports.aging_receivable', compact('aging', 'grandTotals', 'asOfDate'));
    }

    /**
     * Accounts Payable Aging (Suppliers we owe money to)
     */
    public function payable(Request $request)
    {
        $asOfDate = $request->get('as_of_date', now()->format('Y-m-d'));
        $asOf = Carbon::parse($asOfDate);

        $suppliers = Supplier::whereHas('invoices', function ($q) use ($asOfDate) {
            $q->whereIn('payment_status', ['unpaid', 'partial'])
                ->where('date', '<=', $asOfDate);
        })->with(['invoices' => function ($q) use ($asOfDate) {
            $q->whereIn('payment_status', ['unpaid', 'partial'])
                ->where('date', '<=', $asOfDate);
        }])->get();

        $aging = $suppliers->map(function ($supplier) use ($asOf) {
            $buckets = ['current' => 0, 'days_1_30' => 0, 'days_31_60' => 0, 'days_61_90' => 0, 'over_90' => 0];
            $total = 0;

            foreach ($supplier->invoices as $invoice) {
                $outstanding = $invoice->due_amount ?? ($invoice->total_amount - ($invoice->paid_amount ?? 0));
                if ($outstanding <= 0) continue;

                $daysPast = Carbon::parse($invoice->date)->diffInDays($asOf);
                $total += $outstanding;

                if ($daysPast <= 0)         $buckets['current']    += $outstanding;
                elseif ($daysPast <= 30)    $buckets['days_1_30']  += $outstanding;
                elseif ($daysPast <= 60)    $buckets['days_31_60'] += $outstanding;
                elseif ($daysPast <= 90)    $buckets['days_61_90'] += $outstanding;
                else                        $buckets['over_90']    += $outstanding;
            }

            return array_merge($buckets, [
                'supplier'  => $supplier,
                'total'     => $total,
                'invoices'  => $supplier->invoices,
            ]);
        })->filter(fn($r) => $r['total'] > 0)->sortByDesc('total')->values();

        $grandTotals = [
            'current'    => $aging->sum('current'),
            'days_1_30'  => $aging->sum('days_1_30'),
            'days_31_60' => $aging->sum('days_31_60'),
            'days_61_90' => $aging->sum('days_61_90'),
            'over_90'    => $aging->sum('over_90'),
            'total'      => $aging->sum('total'),
        ];

        return view('tenant.reports.aging_payable', compact('aging', 'grandTotals', 'asOfDate'));
    }
}
