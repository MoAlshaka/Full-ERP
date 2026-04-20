<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait TenancyTrait
{
    /**
     * Boot the tenancy trait for a model.
     *
     * @return void
     */
    protected static function bootTenancyTrait()
    {
        // Add global scope to filter by tenant_id
        if (auth()->check() && auth()->user()->tenant_id) {
            static::addGlobalScope('tenant', function (Builder $builder) {
                $builder->where('tenant_id', auth()->user()->tenant_id);
            });
        }

        // Automatically set tenant_id when creating a record
        static::creating(function ($model) {
            if (empty($model->tenant_id) && auth()->check() && auth()->user()->tenant_id) {
                $model->tenant_id = auth()->user()->tenant_id;
            }
        });
    }
}
