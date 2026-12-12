<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Warehouse;
use App\Rules\BelongsToTenant;
use App\Services\ProductService;
use App\Services\InventoryService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ProductController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view inventory', only: ['index', 'show', 'export', 'printBarcode']),
            new Middleware('permission:manage products', only: ['store', 'edit', 'update', 'destroy', 'toggleStatus', 'import', 'importTemplate', 'generateBarcode']),
        ];
    }
    protected ProductService $productService;
    protected InventoryService $inventoryService;

    public function __construct(ProductService $productService, InventoryService $inventoryService)
    {
        $this->productService = $productService;
        $this->inventoryService = $inventoryService;
    }

    public function index(Request $request)
    {
        $query = Product::with(['category', 'brand']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('sku', 'like', '%' . $search . '%')
                    ->orWhere('barcode', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $products = $query->latest()->paginate(10)->withQueryString();

        // Data for modals - cached for performance
        $tenantId = TenantContext::id();
        $categories = cache()->remember("categories_{$tenantId}", 300, function () use ($tenantId) {
            return Category::where('tenant_id', $tenantId)->get();
        });
        $brands = cache()->remember("brands_{$tenantId}", 300, function () use ($tenantId) {
            return Brand::where('tenant_id', $tenantId)->get();
        });
        $warehouses = cache()->remember("warehouses_{$tenantId}", 300, function () use ($tenantId) {
            return Warehouse::where('tenant_id', $tenantId)->get();
        });
        $units = cache()->remember("units_active_{$tenantId}", 300, function () use ($tenantId) {
            return \App\Models\Unit::where('tenant_id', $tenantId)->where('status', 1)->get();
        });

        return view('tenant.products.index', compact('products', 'categories', 'brands', 'warehouses', 'units'));
    }

    public function store(Request $request)
    {
        if (!$request->ajax()) abort(403);

        $validated = $request->validate([
            'name' => 'required|array',
            'name.en' => 'required|string|max:255',
            'name.ar' => 'required|string|max:255',
            'barcode' => 'nullable|string|max:255',
            'category_id' => ['nullable', new BelongsToTenant('categories')],
            'brand_id' => ['nullable', new BelongsToTenant('brands')],
            'unit_id' => ['nullable', new BelongsToTenant('units')],
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'wholesale_price' => 'required|numeric|min:0',
            'reorder_level' => 'required|numeric|min:0',
            'description' => 'nullable|array',
            'description.en' => 'nullable|string',
            'description.ar' => 'nullable|string',
            'status' => 'required|boolean',
            'warehouse_id' => ['nullable', new BelongsToTenant('warehouses')],
            'initial_stock' => 'nullable|numeric|min:0' // Added
        ]);

        $product = $this->productService->createProduct($validated);

        // Handle Initial Stock if provided
        if ($request->filled('initial_stock') && $request->filled('warehouse_id') && $request->initial_stock > 0) {
            $this->inventoryService->adjustStock(
                $product->id,
                $request->warehouse_id,
                $request->initial_stock,
                'opening',
                ___('Initial stock on creation')
            );
        }

        return response()->json(['message' => ___('Product created successfully.')]);
    }

    public function show(Product $product)
    {
        $product->load(['category', 'brand']);
        return view('tenant.products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $product->name_translations = $product->getTranslations('name');
        $product->description_translations = $product->getTranslations('description');
        return response()->json(['data' => $product]);
    }

    public function update(Request $request, Product $product)
    {
        if (!$request->ajax()) abort(403);

        $validated = $request->validate([
            'name' => 'required|array',
            'name.en' => 'required|string|max:255',
            'name.ar' => 'required|string|max:255',
            'barcode' => 'nullable|string|max:255',
            'category_id' => ['nullable', new BelongsToTenant('categories')],
            'brand_id' => ['nullable', new BelongsToTenant('brands')],
            'unit_id' => ['nullable', new BelongsToTenant('units')],
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'wholesale_price' => 'required|numeric|min:0',
            'reorder_level' => 'required|numeric|min:0',
            'description' => 'nullable|array',
            'description.en' => 'nullable|string',
            'description.ar' => 'nullable|string',
            'status' => 'required|boolean'
        ]);

        $product->update($validated);
        return response()->json(['message' => ___('Product updated successfully.')]);
    }

    public function destroy(Product $product, Request $request)
    {
        $product->delete();
        if ($request->ajax()) {
            return response()->json(['message' => ___('Deleted successfully.')]);
        }
        return back()->with('success', ___('Deleted successfully.'));
    }
    public function toggleStatus(Product $product, Request $request)
    {
        if (!$request->ajax()) abort(403);
        $product->status = !$product->status;
        $product->save();
        return response()->json(['message' => ___('Status updated successfully.')]);
    }

    public function printBarcode(Request $request)
    {
        $products = Product::where('status', 1)->get();
        return view('tenant.inventory.products.barcode', compact('products'));
    }

    public function generateBarcode(Request $request)
    {
        $request->validate([
            'product_id' => ['required', new BelongsToTenant('products')],
            'quantity' => 'required|integer|min:1|max:100',
        ]);

        $product = Product::findOrFail($request->product_id);

        $generator = new \Picqer\Barcode\BarcodeGeneratorHTML();
        $barcode = $generator->getBarcode($product->sku ?? str_pad($product->id, 8, '0', STR_PAD_LEFT), $generator::TYPE_CODE_128, 2, 60);

        return view('tenant.inventory.products.barcode_print', [
            'product' => $product,
            'barcode' => $barcode,
            'quantity' => $request->quantity,
            'code' => $product->sku ?? str_pad($product->id, 8, '0', STR_PAD_LEFT)
        ]);
    }

    public function export(\App\Services\DataMigrationService $migrationService)
    {
        $callback = $migrationService->exportProducts();

        return response()->stream($callback, 200, [
            "Content-type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=products_export_" . date('Y-m-d') . ".csv",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ]);
    }

    public function import(Request $request, \App\Services\DataMigrationService $migrationService)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt'
        ]);

        try {
            $result = $migrationService->importProducts($request->file('csv_file'));

            $msg = ___('Imported successfully.') . ' (' . $result['success'] . ' ' . ___('success') . ', ' . $result['failed'] . ' ' . ___('failed') . ')';

            if (!empty($result['errors'])) {
                return back()->with('success', $msg)->with('import_errors', $result['errors']);
            }

            return back()->with('success', $msg);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function importTemplate(\App\Services\DataMigrationService $migrationService)
    {
        $callback = $migrationService->getProductTemplate();

        return response()->stream($callback, 200, [
            "Content-type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=products_import_template.csv",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ]);
    }
}
