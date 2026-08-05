<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixed_asset_categories', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->unique(['tenant_id', 'code']);
        });

        Schema::table('fixed_assets', function (Blueprint $table) {
            $table->dropUnique(['asset_code']);
            $table->unique(['tenant_id', 'asset_code']);
        });
    }

    public function down(): void
    {
        Schema::table('fixed_asset_categories', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'code']);
            $table->unique('code');
        });

        Schema::table('fixed_assets', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'asset_code']);
            $table->unique('asset_code');
        });
    }
};
