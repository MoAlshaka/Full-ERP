<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // For SQLite, we need to recreate the table
        if (DB::connection()->getDriverName() === 'sqlite') {
            Schema::table('leads', function (Blueprint $table) {
                $table->string('status')->default('new')->change();
            });
        } else {
            // For MySQL
            DB::statement("ALTER TABLE leads MODIFY COLUMN status ENUM('new', 'contacted', 'interested', 'unqualified', 'converted') DEFAULT 'new'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // For SQLite, we need to recreate the table
        if (DB::connection()->getDriverName() === 'sqlite') {
            Schema::table('leads', function (Blueprint $table) {
                $table->string('status')->default('new')->change();
            });
        } else {
            // For MySQL
            DB::statement("ALTER TABLE leads MODIFY COLUMN status ENUM('new', 'contacted', 'interested', 'unqualified') DEFAULT 'new'");
        }
    }
};
