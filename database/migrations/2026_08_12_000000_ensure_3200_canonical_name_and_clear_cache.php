<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Idempotent follow-up migration for deployments that already ran 2026_08_11:
     * ensures 3200 is named "الأرباح المرحلة" / "Retained Earnings" and clears cached account models.
     */
    public function up(): void
    {
        if (!Schema::hasTable('accounts')) {
            return;
        }

        $canonicalName = json_encode([
            'ar' => 'الأرباح المرحلة',
            'en' => 'Retained Earnings',
        ], JSON_UNESCAPED_UNICODE);

        $accounts3200 = DB::table('accounts')->where('code', '3200')->get();
        foreach ($accounts3200 as $acc) {
            DB::table('accounts')
                ->where('id', $acc->id)
                ->update([
                    'name' => $canonicalName,
                    'updated_at' => now(),
                ]);

            Cache::forget("account_{$acc->tenant_id}_3200");
            Cache::forget("account_{$acc->tenant_id}_3900");
            Cache::forget("account_{$acc->tenant_id}_1107");
            Cache::forget("account_{$acc->tenant_id}_1104");
        }
    }

    public function down(): void
    {
        // No-op
    }
};
