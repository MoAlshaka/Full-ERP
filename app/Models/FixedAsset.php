<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

class FixedAsset extends Model
{
    use TenancyTrait, Auditable;

    protected $guarded = ['id'];

    protected $casts = [
        'purchase_date' => 'date',
        'depreciation_start_date' => 'date',
        'disposal_date' => 'date',
        'purchase_cost' => 'decimal:2',
        'salvage_value' => 'decimal:2',
        'current_value' => 'decimal:2',
        'accumulated_depreciation' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(FixedAssetCategory::class);
    }

    public function location()
    {
        return $this->belongsTo(Warehouse::class, 'location_id');
    }

    public function depreciationEntries()
    {
        return $this->hasMany(FixedAssetDepreciation::class);
    }

    /**
     * Calculate current accumulated depreciation
     */
    public function calculateAccumulatedDepreciation()
    {
        $entriesSum = $this->depreciationEntries()->sum('amount');

        return $entriesSum ?: $this->accumulated_depreciation;
    }

    /**
     * Calculate current net book value
     */
    public function calculateNetBookValue()
    {
        return $this->purchase_cost - $this->calculateAccumulatedDepreciation();
    }

    /**
     * Calculate annual depreciation using straight-line method
     */
    public function calculateAnnualDepreciation()
    {
        if ($this->useful_life_years <= 0) return 0;
        return ($this->purchase_cost - $this->salvage_value) / $this->useful_life_years;
    }

    /**
     * Check if asset is fully depreciated
     */
    public function isFullyDepreciated()
    {
        return $this->calculateAccumulatedDepreciation() >= ($this->purchase_cost - $this->salvage_value);
    }
}
