<?php

namespace App\Services;

use App\Models\FiscalPeriod;
use App\Models\TenantSetting;
use App\Support\TenantContext;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class PeriodLockService
{
    /**
     * Ensure the given posting date is in an open fiscal period (or after fiscal_lock_date fallback).
     *
     * @throws \RuntimeException
     */
    public function assertOpen(CarbonInterface|string|null $date): void
    {
        if ($date === null) {
            return;
        }

        $postingDate = Carbon::parse($date)->startOfDay();
        $tenantId = TenantContext::optional();

        if ($tenantId) {
            $hasPeriods = FiscalPeriod::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->exists();

            if ($hasPeriods) {
                $period = FiscalPeriod::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->whereDate('starts_on', '<=', $postingDate->format('Y-m-d'))
                    ->whereDate('ends_on', '>=', $postingDate->format('Y-m-d'))
                    ->first();

                if (!$period) {
                    throw new \RuntimeException(
                        ___('No open fiscal period covers the date') . ' ' . $postingDate->format('Y-m-d') . '.'
                    );
                }

                if ($period->status === 'closed') {
                    throw new \RuntimeException(
                        ___('Fiscal period is closed:') . ' ' . $period->name . '.'
                    );
                }

                return;
            }
        }

        $lockDate = TenantSetting::get('fiscal_lock_date');

        if (!$lockDate) {
            return;
        }

        $lockedUntil = Carbon::parse($lockDate)->startOfDay();

        if ($postingDate->lessThanOrEqualTo($lockedUntil)) {
            throw new \RuntimeException(
                ___('This date falls within a locked fiscal period (locked through') . ' ' . $lockedUntil->format('Y-m-d') . ').'
            );
        }
    }
}
