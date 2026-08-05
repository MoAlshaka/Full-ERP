<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PurchaseReturn>
 */
class PurchaseReturnFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => null,
            'supplier_id' => null,
            'warehouse_id' => null,
            'return_no' => fake()->unique()->bothify('PR-####'),
            'date' => now()->format('Y-m-d'),
            'total_amount' => fake()->randomFloat(2, 100, 10000),
            'status' => 'completed',
        ];
    }
}
