<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('code')->index();
            $table->json('name'); // Translatable
            $table->enum('type', ['asset', 'liability', 'equity', 'revenue', 'expense', 'cogs']);
            $table->boolean('is_group')->default(false); // If true, can't have transactions directly
            $table->boolean('status')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'code']);
            $table->foreign('parent_id')->references('id')->on('accounts')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
