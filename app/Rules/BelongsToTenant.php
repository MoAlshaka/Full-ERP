<?php

namespace App\Rules;

use App\Support\TenantContext;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

class BelongsToTenant implements ValidationRule
{
    public function __construct(
        protected string $table,
        protected string $column = 'id'
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $tenantId = TenantContext::optional();

        if (!$tenantId) {
            $fail(___('Unauthorized access.'));
            return;
        }

        $exists = DB::table($this->table)
            ->where($this->column, $value)
            ->where('tenant_id', $tenantId)
            ->exists();

        if (!$exists) {
            $fail(___('The selected :attribute is invalid.'));
        }
    }
}
