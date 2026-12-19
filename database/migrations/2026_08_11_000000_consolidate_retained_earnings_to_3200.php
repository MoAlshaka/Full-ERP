<?php

use App\Support\RetainedEarningsConsolidation;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        RetainedEarningsConsolidation::run();
    }

    public function down(): void
    {
        // Irreversible data consolidation migration
    }
};
