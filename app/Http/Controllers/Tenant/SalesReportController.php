<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\SalesInvoice;
use App\Services\ReportService;
use App\Exports\SalesAnalysisExport;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class SalesReportController extends Controller implements HasMiddleware
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('permission:view reports', only: ['index', 'exportPDF', 'exportExcel']),
        ];
    }

    public function index(Request $request)
    {
        $fromDate = $request->get('from', date('Y-m-01'));
        $toDate = $request->get('to', date('Y-m-d'));
        $groupBy = $request->get('group_by', 'date');

        $summary = $this->reportService->getSalesAnalysisSummary($fromDate, $toDate, $groupBy);

        return view('tenant.reports.sales_analysis', array_merge($summary, compact(
            'fromDate',
            'toDate',
            'groupBy'
        )));
    }

    public function exportPDF(Request $request)
    {
        $fromDate = $request->get('from', date('Y-m-01'));
        $toDate = $request->get('to', date('Y-m-d'));
        $groupBy = $request->get('group_by', 'date');

        $data = $this->reportService->getSalesAnalysis($fromDate, $toDate, $groupBy);

        $pdfData = [
            'data' => $data,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'groupBy' => $groupBy,
            'title' => ___('Sales Analysis Report'),
        ];

        return $this->reportService->generatePDF('tenant.reports.pdf.sales_analysis', $pdfData, 'sales_analysis_' . date('Y-m-d'));
    }

    public function exportExcel(Request $request)
    {
        $fromDate = $request->get('from', date('Y-m-01'));
        $toDate = $request->get('to', date('Y-m-d'));
        $groupBy = $request->get('group_by', 'date');

        $data = $this->reportService->getSalesAnalysis($fromDate, $toDate, $groupBy);

        return $this->reportService->generateExcel(new SalesAnalysisExport($data), 'sales_analysis_' . date('Y-m-d'));
    }
}
