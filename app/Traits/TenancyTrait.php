<?php

namespace App\Traits;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;

trait TenancyTrait
{
    protected static function bootTenancyTrait(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder) {
            $tenantId = TenantContext::optional();

            if ($tenantId) {
                $builder->where($builder->getModel()->getTable() . '.tenant_id', $tenantId);
            }
        });

        static::creating(function ($model) {
            if (empty($model->tenant_id)) {
                $tenantId = TenantContext::optional();

                if ($tenantId) {
                    $model->tenant_id = $tenantId;
                }
            }
        });
    }
}
