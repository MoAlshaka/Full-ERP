<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductService
{
    /**
     * Generate a unique SKU for a new product.
     * Format: PRD-{Random 5 Characters}
     *
     * @return string
     */
    public function generateSku(): string
    {
        do {
            $sku = 'PRD-' . strtoupper(Str::random(5));
            // withoutGlobalScopes() ensures uniqueness across all tenants if desired.
            // If SKU could be duplicate across tenants, we just use Standard queries.
            $exists = Product::withoutGlobalScopes()->where('sku', $sku)->exists();
        } while ($exists);

        return $sku;
    }

    /**
     * Create a new product with business logic embedded.
     *
     * @param array $data
     * @return Product
     */
    public function createProduct(array $data): Product
    {
        if (empty($data['sku'])) {
            $data['sku'] = $this->generateSku();
        }

        return Product::create($data);
    }
    /**
     * Get products that are below or equal to their reorder level.
     *
     * @param int|null $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getLowStockProducts($limit = null)
    {
        // Use subquery to avoid GROUP BY issues with MySQL strict mode
        $tenantId = auth()->user()->tenant_id;

        $query = Product::withoutGlobalScopes()
            ->where('status', 1)
            ->where('tenant_id', $tenantId)
            ->with(['category', 'brand'])
            ->get()
            ->map(function ($product) use ($tenantId) {
                $totalStock = DB::table('inventories')
                    ->where('product_id', $product->id)
                    ->where('tenant_id', $tenantId)
                    ->sum('quantity');

                $product->total_stock = $totalStock ?? 0;
                return $product;
            })
            ->filter(function ($product) {
                return $product->total_stock <= $product->reorder_level || $product->total_stock === null;
            })
            ->sortBy('total_stock');

        if ($limit) {
            return $query->take($limit);
        }

        return $query;
    }
}
