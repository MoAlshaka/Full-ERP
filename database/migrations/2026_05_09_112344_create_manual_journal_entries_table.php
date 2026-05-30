<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // We will use the existing journal_entries + journal_items tables.
        // No additional table needed - manual entries are journal_entries with type='manual'
        // This migration can be used as a placeholder or to add an index.
    }

    public function down(): void
    {
        //
    }
};
