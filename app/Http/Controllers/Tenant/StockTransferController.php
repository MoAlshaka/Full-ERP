<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\StockTransfer;
use App\Rules\BelongsToTenant;
use App\Services\StockTransferService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class StockTransferController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view inventory', only: ['index']),
            new Middleware('permission:transfer stock', only: ['store']),
        ];
    }

    public function __construct(
        protected StockTransferService $stockTransferService
    ) {}

    public function index()
    {
        $transfers = StockTransfer::with(['fromWarehouse', 'toWarehouse', 'user', 'items.product'])
            ->latest()
            ->paginate(15);

        return view('tenant.stock-transfers.index', compact('transfers'));
    }

    public function store(Request $request)
    {
        if (!$request->ajax()) {
            abort(403);
        }

        $validated = $request->validate([
            'from_warehouse_id' => ['required', new BelongsToTenant('warehouses'), 'different:to_warehouse_id'],
            'to_warehouse_id' => ['required', new BelongsToTenant('warehouses')],
            'date' => 'required|date',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => ['required', new BelongsToTenant('products')],
            'items.*.quantity' => 'required|numeric|min:0.01',
        ]);

        try {
            $this->stockTransferService->createTransfer($validated, TenantContext::id());

            return response()->json(['message' => ___('Stock transfer completed successfully.')]);
        } catch (\Exception $e) {
            return response()->json(['message' => ___('Error occurred:') . ' ' . $e->getMessage()], 500);
        }
    }
}
