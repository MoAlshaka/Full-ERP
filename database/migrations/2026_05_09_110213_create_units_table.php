<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('name');
            $table->string('short_name')->nullable();
            $table->unsignedBigInteger('base_unit_id')->nullable();
            $table->string('operator')->default('*'); // * or /
            $table->decimal('operator_value', 15, 4)->default(1);
            $table->boolean('status')->default(1);
            $table->timestamps();

            $table->index('tenant_id');
            $table->foreign('base_unit_id')->references('id')->on('units')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
