<?php

use Illuminate\Database\Migrations\Migration;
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

        $accounts3900 = DB::table('accounts')->where('code', '3900')->get();

        foreach ($accounts3900 as $acc3900) {
            $tenantId = (int) $acc3900->tenant_id;

            $hasPostings = Schema::hasTable('journal_items')
                && DB::table('journal_items')->where('account_id', $acc3900->id)->exists();

            $acc3200 = DB::table('accounts')
                ->where('tenant_id', $tenantId)
                ->where('code', '3200')
                ->first();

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

                Log::warning("Tenant #{$tenantId}: Account 3900 has posted journal lines; kept mapping as-is and renamed 3900 to avoid duplicate name with 3200.");
                continue;
            }

            // No posted journal lines on 3900: re-point retained_earnings mapping to 3200 and remove/deactivate 3900
            if ($acc3200 && Schema::hasTable('account_mappings')) {
                DB::table('account_mappings')
                    ->where('tenant_id', $tenantId)
                    ->where('account_id', $acc3900->id)
                    ->update([
                        'account_id' => $acc3200->id,
                        'updated_at' => now(),
                    ]);
            }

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

        // Also re-point any unposted default inventory_raw -> 1107 mapping back to 1104 so existing tenants match the unified default
        if (Schema::hasTable('account_mappings')) {
            $rawMappings = DB::table('account_mappings')
                ->where('key', 'inventory_raw')
                ->whereNull('product_category_id')
                ->whereNull('warehouse_id')
                ->get();

            foreach ($rawMappings as $mapping) {
                $mappedAcc = DB::table('accounts')->where('id', $mapping->account_id)->first();
                if (!$mappedAcc || $mappedAcc->code !== '1107') {
                    continue;
                }

                $hasPostings = Schema::hasTable('journal_items')
                    && DB::table('journal_items')->where('account_id', $mappedAcc->id)->exists();

                if ($hasPostings) {
                    continue;
                }

                $acc1104 = DB::table('accounts')
                    ->where('tenant_id', $mapping->tenant_id)
                    ->where('code', '1104')
                    ->first();

                if ($acc1104) {
                    DB::table('account_mappings')
                        ->where('id', $mapping->id)
                        ->update([
                            'account_id' => $acc1104->id,
                            'updated_at' => now(),
                        ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Irreversible data consolidation migration
    }
};
