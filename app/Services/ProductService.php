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
}
