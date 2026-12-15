<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Final idempotent cleanup for any existing tenant that still has an unposted 3900
     * account alongside 3200 (e.g. if 2026_08_11 ran before the hardened version was deployed).
     */
    public function up(): void
    {
        if (!Schema::hasTable('accounts')) {
            return;
        }

        $canonical3200Name = json_encode([
            'ar' => 'الأرباح المرحلة',
            'en' => 'Retained Earnings',
        ], JSON_UNESCAPED_UNICODE);

        foreach (DB::table('accounts')->where('code', '3200')->get() as $acc3200) {
            DB::table('accounts')
                ->where('id', $acc3200->id)
                ->update(['name' => $canonical3200Name, 'updated_at' => now()]);
            Cache::forget("account_{$acc3200->tenant_id}_3200");
        }

        foreach (DB::table('accounts')->where('code', '3900')->get() as $acc3900) {
            $tenantId = (int) $acc3900->tenant_id;

            $acc3200 = DB::table('accounts')
                ->where('tenant_id', $tenantId)
                ->where('code', '3200')
                ->first();

            if (!$acc3200) {
                continue;
            }

            $hasPostings = Schema::hasTable('journal_items')
                && DB::table('journal_items')->where('account_id', $acc3900->id)->exists();

            if ($hasPostings) {
                DB::table('accounts')
                    ->where('id', $acc3900->id)
                    ->update([
                        'name' => json_encode([
                            'ar' => 'أرباح مرحلة (حساب قديم 3900)',
                            'en' => 'Retained Earnings (Legacy 3900)',
                        ], JSON_UNESCAPED_UNICODE),
                        'updated_at' => now(),
                    ]);
                Cache::forget("account_{$tenantId}_3900");
                continue;
            }

            $otherMappingsExist = false;
            if (Schema::hasTable('account_mappings')) {
                DB::table('account_mappings')
                    ->where('tenant_id', $tenantId)
                    ->where('key', 'retained_earnings')
                    ->where('account_id', $acc3900->id)
                    ->update(['account_id' => $acc3200->id, 'updated_at' => now()]);

                $otherMappingsExist = DB::table('account_mappings')
                    ->where('tenant_id', $tenantId)
                    ->where('key', '!=', 'retained_earnings')
                    ->where('account_id', $acc3900->id)
                    ->exists();
            }

            if ($otherMappingsExist) {
                DB::table('accounts')
                    ->where('id', $acc3900->id)
                    ->update([
                        'name' => json_encode([
                            'ar' => 'حساب حقوق ملكية (3900)',
                            'en' => 'Equity Account (3900)',
                        ], JSON_UNESCAPED_UNICODE),
                        'updated_at' => now(),
                    ]);
            } else {
                try {
                    DB::table('accounts')->where('id', $acc3900->id)->delete();
                } catch (\Throwable $e) {
                    Log::warning("Tenant #{$tenantId}: Could not delete 3900 ({$e->getMessage()}); deactivating instead.");
                    DB::table('accounts')->where('id', $acc3900->id)->update([
                        'status' => false,
                        'name' => json_encode([
                            'ar' => 'أرباح مرحلة (معطّل 3900)',
                            'en' => 'Retained Earnings (Inactive 3900)',
                        ], JSON_UNESCAPED_UNICODE),
                        'updated_at' => now(),
                    ]);
                }
            }

            Cache::forget("account_{$tenantId}_3900");
            Cache::forget("account_{$tenantId}_3200");
        }
    }

    public function down(): void
    {
        // No-op
    }
};
