<?php

use App\Models\Tenant;
use App\Services\AccountResolver;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fixed_assets') && !Schema::hasColumn('fixed_assets', 'payment_method')) {
            Schema::table('fixed_assets', function (Blueprint $table) {
                $table->string('payment_method', 20)->default('cash')->after('purchase_cost');
            });
        }

        if (Schema::hasTable('tenants') && Schema::hasTable('account_mappings') && Schema::hasTable('accounts')) {
            /** @var AccountResolver $resolver */
            $resolver = app(AccountResolver::class);
            foreach (Tenant::query()->pluck('id') as $tenantId) {
                $resolver->installDefaultsForTenant((int) $tenantId, false);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('fixed_assets') && Schema::hasColumn('fixed_assets', 'payment_method')) {
            Schema::table('fixed_assets', function (Blueprint $table) {
                $table->dropColumn('payment_method');
            });
        }
    }
};
