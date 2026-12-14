<?php

namespace App\Models;

use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

class AccountMapping extends Model
{
    use TenancyTrait;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saving(function (self $mapping) {
            $mapping->scope_hash = self::makeScopeHash(
                (string) $mapping->key,
                $mapping->product_category_id !== null ? (int) $mapping->product_category_id : null,
                $mapping->warehouse_id !== null ? (int) $mapping->warehouse_id : null
            );
        });
    }

    public static function makeScopeHash(string $key, ?int $productCategoryId = null, ?int $warehouseId = null): string
    {
        $cat = $productCategoryId !== null ? (string) $productCategoryId : '';
        $wh = $warehouseId !== null ? (string) $warehouseId : '';

        return hash('sha256', "{$key}|{$cat}|{$wh}");
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'product_category_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }
}
