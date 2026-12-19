<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\FixedAsset;
use App\Models\FixedAssetCategory;
use App\Rules\BelongsToTenant;
use App\Services\FixedAssetService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class FixedAssetController extends Controller implements HasMiddleware
{
    protected FixedAssetService $fixedAssetService;

    public function __construct(FixedAssetService $fixedAssetService)
    {
        $this->fixedAssetService = $fixedAssetService;
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:view fixed assets', only: ['index', 'show']),
            new Middleware('permission:create fixed assets', only: ['create', 'store']),
            new Middleware('permission:edit fixed assets', only: ['edit', 'update', 'calculateDepreciation', 'dispose', 'processDisposal']),
            new Middleware('permission:delete fixed assets', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of fixed assets.
     */
    public function index()
    {
        $assets = FixedAsset::with('category', 'location')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $categories = FixedAssetCategory::all();

        return view('tenant.fixed_assets.index', compact('assets', 'categories'));
    }

    /**
     * Show the form for creating a new fixed asset.
     */
    public function create()
    {
        $categories = FixedAssetCategory::where('is_active', true)->get();
        $warehouses = \App\Models\Warehouse::where('status', 1)->get();

        return view('tenant.fixed_assets.create', compact('categories', 'warehouses'));
    }

    /**
     * Store a newly created fixed asset.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => ['nullable', new BelongsToTenant('fixed_asset_categories')],
            'location_id' => ['nullable', new BelongsToTenant('warehouses')],
            'purchase_date' => 'required|date',
            'purchase_cost' => 'required|numeric|min:0',
            'payment_method' => 'nullable|in:cash,bank',
            'salvage_value' => 'nullable|numeric|min:0',
            'useful_life_years' => 'required|integer|min:1',
            'depreciation_start_date' => 'nullable|date',
            'depreciation_method' => 'nullable|string|in:straight_line,declining_balance',
            'serial_number' => 'nullable|string|max:255',
            'barcode' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $asset = $this->fixedAssetService->createAsset($request->all());

        return redirect()->route('tenant.fixed-assets.index')
            ->with('success', ___('Fixed asset created successfully.'));
    }

    /**
     * Display the specified fixed asset.
     */
    public function show(FixedAsset $fixedAsset)
    {
        $fixedAsset->load('category', 'location', 'depreciationEntries');
        $fixedAsset->accumulated_depreciation = $fixedAsset->calculateAccumulatedDepreciation();
        $fixedAsset->net_book_value = $fixedAsset->calculateNetBookValue();

        return view('tenant.fixed_assets.show', compact('fixedAsset'));
    }

    public function edit(FixedAsset $fixedAsset)
    {
        $categories = FixedAssetCategory::where('is_active', true)->get();
        $warehouses = \App\Models\Warehouse::where('status', 1)->get();

        return view('tenant.fixed_assets.edit', compact('fixedAsset', 'categories', 'warehouses'));
    }

    public function update(Request $request, FixedAsset $fixedAsset)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => ['nullable', new BelongsToTenant('fixed_asset_categories')],
            'location_id' => ['nullable', new BelongsToTenant('warehouses')],
            'salvage_value' => 'nullable|numeric|min:0',
            'useful_life_years' => 'required|integer|min:1',
            'serial_number' => 'nullable|string|max:255',
            'barcode' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $this->fixedAssetService->updateAsset($fixedAsset, $request->all());

        return redirect()->route('tenant.fixed-assets.index')
            ->with('success', ___('Fixed asset updated successfully.'));
    }

    /**
     * Remove the specified fixed asset.
     */
    public function destroy(FixedAsset $fixedAsset)
    {
        $fixedAsset->delete();

        return redirect()->route('tenant.fixed-assets.index')
            ->with('success', ___('Fixed asset deleted successfully.'));
    }

    /**
     * Calculate depreciation for an asset.
     */
    public function calculateDepreciation(FixedAsset $fixedAsset)
    {
        $depreciation = $this->fixedAssetService->calculateDepreciation($fixedAsset);

        if ($depreciation) {
            return redirect()->route('tenant.fixed-assets.show', $fixedAsset)
                ->with('success', ___('Depreciation calculated successfully.'));
        }

        return redirect()->route('tenant.fixed-assets.show', $fixedAsset)
            ->with('error', ___('Asset is fully depreciated or inactive.'));
    }

    /**
     * Show disposal form.
     */
    public function dispose(FixedAsset $fixedAsset)
    {
        return view('tenant.fixed_assets.dispose', compact('fixedAsset'));
    }

    /**
     * Process asset disposal.
     */
    public function processDisposal(Request $request, FixedAsset $fixedAsset)
    {
        $request->validate([
            'disposal_date' => 'required|date',
            'disposal_reason' => 'required|string',
            'disposal_value' => 'nullable|numeric|min:0',
        ]);

        $this->fixedAssetService->disposeAsset($fixedAsset, $request->all());

        return redirect()->route('tenant.fixed-assets.show', $fixedAsset)
            ->with('success', ___('Asset disposed successfully.'));
    }
}
