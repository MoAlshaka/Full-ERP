<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class AgingReportController extends Controller implements HasMiddleware
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('permission:view reports', only: ['receivable', 'payable']),
        ];
    }

    public function receivable(Request $request)
    {
        $asOfDate = $request->get('as_of_date', now()->format('Y-m-d'));
        $summary = $this->reportService->getAgingReceivableSummary($asOfDate);

        return view('tenant.reports.aging_receivable', array_merge($summary, compact('asOfDate')));
    }

    public function payable(Request $request)
    {
        $asOfDate = $request->get('as_of_date', now()->format('Y-m-d'));
        $summary = $this->reportService->getAgingPayableSummary($asOfDate);

        return view('tenant.reports.aging_payable', array_merge($summary, compact('asOfDate')));
    }
}
