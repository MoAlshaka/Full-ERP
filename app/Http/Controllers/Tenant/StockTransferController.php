<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Warehouse;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Support\Facades\Auth;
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
    protected InventoryService $inventoryService;

    public function __construct(InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    public function index()
    {
        $transfers = StockTransfer::with(['fromWarehouse', 'toWarehouse', 'user', 'items.product'])
            ->latest()
            ->paginate(15);
            
        $warehouses = Warehouse::all();
        $products = Product::all();

        return view('tenant.transfers.index', compact('transfers', 'warehouses', 'products'));
    }

    public function store(Request $request)
    {
        if(!$request->ajax()) abort(403);

        $validated = $request->validate([
            'from_warehouse_id' => 'required|exists:warehouses,id|different:to_warehouse_id',
            'to_warehouse_id' => 'required|exists:warehouses,id',
            'date' => 'required|date',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01'
        ]);

        try {
            DB::beginTransaction();

            $tenantId = Auth::guard('admin')->check() ? Auth::guard('admin')->user()->tenant_id : Auth::user()->tenant_id;

            // 1. Create Transfer Header
            $transfer = StockTransfer::create([
                'tenant_id' => $tenantId,
                'from_warehouse_id' => $validated['from_warehouse_id'],
                'to_warehouse_id' => $validated['to_warehouse_id'],
                'user_id' => Auth::id(),
                'date' => $validated['date'],
                'notes' => $validated['notes'],
                'status' => 'completed'
            ]);

            // 2. Process Items
            foreach ($validated['items'] as $item) {
                StockTransferItem::create([
                    'stock_transfer_id' => $transfer->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity']
                ]);

                // 3. Trigger Inventory Movements
                $this->inventoryService->transferStock(
                    $item['product_id'],
                    $validated['from_warehouse_id'],
                    $validated['to_warehouse_id'],
                    $item['quantity'],
                    $validated['notes'],
                    $transfer->id
                );
            }

            DB::commit();
            return response()->json(['message' => ___('Stock transfer completed successfully.')]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => ___('Error occurred:') . ' ' . $e->getMessage()], 500);
        }
    }
}
