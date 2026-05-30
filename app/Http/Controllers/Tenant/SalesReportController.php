<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\SalesInvoice;
use App\Models\Category;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SalesReportController extends Controller implements HasMiddleware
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
        $groupBy  = $request->get('group_by', 'date'); // date, customer, category

        $query = SalesInvoice::with(['customer', 'items.product.category'])
            ->where('status', 'completed')
            ->whereBetween('date', [$fromDate, $toDate]);

        $invoices = $query->get();

        $reportData = collect();
        $totalSales = $invoices->sum('total_amount');
        $totalTax   = $invoices->sum('tax_amount');
        $totalNet   = $totalSales - $totalTax;

        if ($groupBy === 'date') {
            $reportData = $invoices->groupBy('date')->map(function ($group, $date) {
                return [
                    'label' => Carbon::parse($date)->format('d/m/Y'),
                    'count' => $group->count(),
                    'net'   => $group->sum('total_amount') - $group->sum('tax_amount'),
                    'tax'   => $group->sum('tax_amount'),
                    'total' => $group->sum('total_amount'),
                ];
            })->sortBy('label')->values();
        } elseif ($groupBy === 'customer') {
            $reportData = $invoices->groupBy('customer_id')->map(function ($group) {
                $customer = $group->first()->customer;
                return [
                    'label' => $customer ? $customer->name : ___('Walk-in Customer'),
                    'count' => $group->count(),
                    'net'   => $group->sum('total_amount') - $group->sum('tax_amount'),
                    'tax'   => $group->sum('tax_amount'),
                    'total' => $group->sum('total_amount'),
                ];
            })->sortByDesc('total')->values();
        } elseif ($groupBy === 'delegate') {
            $reportData = $invoices->groupBy('delegate_id')->map(function ($group) {
                $delegate = $group->first()->delegate;
                return [
                    'label' => $delegate ? $delegate->name : ___('Direct Sale'),
                    'count' => $group->count(),
                    'net'   => $group->sum('total_amount') - $group->sum('tax_amount'),
                    'tax'   => $group->sum('tax_amount'),
                    'total' => $group->sum('total_amount'),
                ];
            })->sortByDesc('total')->values();
        } elseif ($groupBy === 'category') {
            // Group by category means we need to look at items
            $allItems = $invoices->flatMap->items;
            $reportData = $allItems->groupBy(function ($item) {
                return $item->product?->category_id ?? 0;
            })->map(function ($group) {
                $cat = $group->first()->product?->category;
                return [
                    'label' => $cat ? $cat->name : ___('Uncategorized'),
                    'count' => $group->sum('quantity'), // For category, count is qty sold
                    'net'   => $group->sum('subtotal'), // Simplified, assumes item subtotal is net
                    'tax'   => 0, // Tax per item isn't tracked individually in basic setup usually
                    'total' => $group->sum('subtotal'),
                ];
            })->sortByDesc('total')->values();
        }

        return view('tenant.reports.sales_analysis', compact(
            'reportData',
            'fromDate',
            'toDate',
            'groupBy',
            'totalSales',
            'totalTax',
            'totalNet'
        ));
    }
}
