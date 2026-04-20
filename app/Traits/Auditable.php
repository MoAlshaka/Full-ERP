<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    /**
     * Boot the auditable trait for a model.
     *
     * @return void
     */
    protected static function bootAuditable()
    {
        static::created(function (Model $model) {
            $model->logAudit('created', null, $model->getAttributes());
        });

        static::updated(function (Model $model) {
            // getChanges() only contains updated fields, so we need to match them in getOriginal()
            $changes = $model->getChanges();
            $original = array_intersect_key($model->getOriginal(), $changes);
            
            $model->logAudit('updated', $original, $changes);
        });

        static::deleted(function (Model $model) {
            $model->logAudit('deleted', $model->getAttributes(), null);
        });
    }

    /**
     * Log the audit trail.
     */
    protected function logAudit(string $action, ?array $oldValues = null, ?array $newValues = null)
    {
        $tenantId = $this->tenant_id ?? (auth()->check() ? auth()->user()->tenant_id : null);
        $userId = auth()->id();

        if (!$tenantId) {
            return;
        }

        // We bypass TenancyTrait for AuditLog by using a direct model creation
        // The tenant_id will be set properly since we pass it
        AuditLog::create([
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'model_type' => static::class,
            'model_id' => $this->getKey(),
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
        ]);
    }
}
