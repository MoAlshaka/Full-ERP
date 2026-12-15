<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('accounts')) {
            return;
        }

        $canonical3200Name = json_encode([
            'ar' => 'الأرباح المرحلة',
            'en' => 'Retained Earnings',
        ], JSON_UNESCAPED_UNICODE);

        // 1. Ensure every existing tenant's 3200 account has the canonical name "الأرباح المرحلة" / "Retained Earnings"
        $accounts3200 = DB::table('accounts')->where('code', '3200')->get();
        foreach ($accounts3200 as $acc3200) {
            DB::table('accounts')
                ->where('id', $acc3200->id)
                ->update([
                    'name' => $canonical3200Name,
                    'updated_at' => now(),
                ]);

            Cache::forget("account_{$acc3200->tenant_id}_3200");
        }

        // 2. Consolidate any legacy 3900 accounts safely per tenant
        $accounts3900 = DB::table('accounts')->where('code', '3900')->get();

        foreach ($accounts3900 as $acc3900) {
            $tenantId = (int) $acc3900->tenant_id;

            $acc3200 = DB::table('accounts')
                ->where('tenant_id', $tenantId)
                ->where('code', '3200')
                ->first();

            // Never delete 3900 if 3200 does not exist for this tenant (custom COA)
            if (!$acc3200) {
                Log::warning("Tenant #{$tenantId}: Skipping 3900 consolidation because account 3200 is missing.");
                continue;
            }

            $hasPostings = Schema::hasTable('journal_items')
                && DB::table('journal_items')->where('account_id', $acc3900->id)->exists();

            if ($hasPostings) {
                // Keep 3900 and its mapping intact, but rename 3900 so no two accounts share the same name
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
                Cache::forget("account_{$tenantId}_3200");

                Log::warning("Tenant #{$tenantId}: Account 3900 has posted journal lines; kept mapping as-is and renamed 3900 to avoid duplicate name with 3200.");
                continue;
            }

            $otherMappingsExist = false;
            if (Schema::hasTable('account_mappings')) {
                // Re-point ONLY the retained_earnings key from 3900 to 3200
                DB::table('account_mappings')
                    ->where('tenant_id', $tenantId)
                    ->where('key', 'retained_earnings')
                    ->where('account_id', $acc3900->id)
                    ->update([
                        'account_id' => $acc3200->id,
                        'updated_at' => now(),
                    ]);

                // Check if any OTHER key intentionally points to 3900
                $otherKeys = DB::table('account_mappings')
                    ->where('tenant_id', $tenantId)
                    ->where('key', '!=', 'retained_earnings')
                    ->where('account_id', $acc3900->id)
                    ->pluck('key')
                    ->all();

                if (!empty($otherKeys)) {
                    $otherMappingsExist = true;
                    Log::warning("Tenant #{$tenantId}: Account 3900 is referenced by non-retained_earnings mapping(s): " . implode(', ', $otherKeys) . "; renaming instead of deleting.");
                }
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
            Cache::forget("account_{$tenantId}_1107");
            Cache::forget("account_{$tenantId}_1104");
        }
    }

    public function down(): void
    {
        // Irreversible data consolidation migration
    }
};
