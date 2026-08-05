<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class DelegateReportController extends Controller implements HasMiddleware
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('permission:view reports', only: ['index']),
        ];
    }

    public function index(Request $request)
    {
        $fromDate = $request->get('from', date('Y-m-01'));
        $toDate = $request->get('to', date('Y-m-d'));
        $delegateId = $request->get('delegate_id');

        $summary = $this->reportService->getDelegateCommissionSummary(
            $fromDate,
            $toDate,
            $delegateId ? (int) $delegateId : null,
            $request->filled('show_all')
        );

        return view('tenant.reports.delegates_commission', array_merge($summary, compact(
            'fromDate',
            'toDate',
            'delegateId'
        )));
    }
}
