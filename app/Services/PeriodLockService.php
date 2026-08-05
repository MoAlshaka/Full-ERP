<?php

namespace App\Services;

use App\Models\TenantSetting;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class PeriodLockService
{
    /**
     * Ensure the given posting date is not in a locked fiscal period.
     *
     * @throws \RuntimeException
     */
    public function assertOpen(CarbonInterface|string|null $date): void
    {
        if ($date === null) {
            return;
        }

        $lockDate = TenantSetting::get('fiscal_lock_date');

        if (!$lockDate) {
            return;
        }

        $postingDate = Carbon::parse($date)->startOfDay();
        $lockedUntil = Carbon::parse($lockDate)->startOfDay();

        if ($postingDate->lessThanOrEqualTo($lockedUntil)) {
            throw new \RuntimeException(
                ___('This date falls within a locked fiscal period (locked through') . ' ' . $lockedUntil->format('Y-m-d') . ').'
            );
        }
    }
}
