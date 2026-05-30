<?php

namespace App\Services;

use App\Models\Product;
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
        // Using a subquery in whereRaw to compare stock with reorder_level safely
        $query = Product::where('status', 1)
            ->where(function($q) {
                $q->whereRaw('(SELECT SUM(quantity) FROM inventories WHERE inventories.product_id = products.id) <= products.reorder_level')
                  ->orWhereRaw('(SELECT SUM(quantity) FROM inventories WHERE inventories.product_id = products.id) IS NULL');
            })
            ->withSum('inventories as total_stock', 'quantity'); // Still load the sum for display

        if ($limit) {
            return $query->limit($limit)->get();
        }

        return $query->get();
    }
}
