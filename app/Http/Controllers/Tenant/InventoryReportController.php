<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\ReportService;
use App\Exports\InventoryMovementExport;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class InventoryReportController extends Controller implements HasMiddleware
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('permission:view reports', only: ['movement', 'stock', 'exportPDF', 'exportExcel']),
        ];
    }

    public function movement(Request $request)
    {
        $products = Product::where('status', 1)->get();
        $warehouses = Warehouse::where('status', 1)->get();

        $fromDate = $request->get('from', date('Y-m-01'));
        $toDate = $request->get('to', date('Y-m-d'));
        $productId = $request->get('product_id');
        $warehouseId = $request->get('warehouse_id');

        $report = $this->reportService->getInventoryMovementReport(
            $fromDate,
            $toDate,
            $productId ? (int) $productId : null,
            $warehouseId ? (int) $warehouseId : null
        );

        return view('tenant.reports.inventory_movement', array_merge($report, compact(
            'products',
            'warehouses',
            'fromDate',
            'toDate',
            'productId',
            'warehouseId'
        )));
    }

    public function exportPDF(Request $request)
    {
        $fromDate = $request->get('from', date('Y-m-01'));
        $toDate = $request->get('to', date('Y-m-d'));
        $productId = $request->get('product_id');
        $warehouseId = $request->get('warehouse_id');

        $data = $this->reportService->getInventoryMovement($fromDate, $toDate, $productId, $warehouseId);

        $pdfData = [
            'data' => $data,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'title' => ___('Inventory Movement Report'),
        ];

        return $this->reportService->generatePDF('tenant.reports.pdf.inventory_movement', $pdfData, 'inventory_movement_' . date('Y-m-d'));
    }

    public function exportExcel(Request $request)
    {
        $fromDate = $request->get('from', date('Y-m-01'));
        $toDate = $request->get('to', date('Y-m-d'));
        $productId = $request->get('product_id');
        $warehouseId = $request->get('warehouse_id');

        $data = $this->reportService->getInventoryMovement($fromDate, $toDate, $productId, $warehouseId);

        return $this->reportService->generateExcel(new InventoryMovementExport($data), 'inventory_movement_' . date('Y-m-d'));
    }
}
