<?php

namespace App\Http\Controllers\Tenant;

use App\Exports\AgingPayableExport;
use App\Exports\AgingReceivableExport;
use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Maatwebsite\Excel\Facades\Excel;

class AgingReportController extends Controller implements HasMiddleware
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('permission:view reports', only: ['receivable', 'payable', 'exportReceivable', 'exportPayable']),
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

    public function exportReceivable()
    {
        $data = $this->reportService->getAgingReceivable();

        return Excel::download(new AgingReceivableExport($data), 'aging-receivable-' . now()->format('Y-m-d') . '.xlsx');
    }

    public function exportPayable()
    {
        $data = $this->reportService->getAgingPayable();

        return Excel::download(new AgingPayableExport($data), 'aging-payable-' . now()->format('Y-m-d') . '.xlsx');
    }
}
