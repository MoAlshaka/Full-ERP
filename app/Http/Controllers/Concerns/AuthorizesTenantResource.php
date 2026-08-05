<?php

namespace App\Http\Controllers\Concerns;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;

trait AuthorizesTenantResource
{
    protected function ensureBelongsToTenant(Model $model, string $column = 'tenant_id'): void
    {
        if ((int) $model->{$column} !== TenantContext::id()) {
            abort(403, ___('Unauthorized access.'));
        }
    }
}
