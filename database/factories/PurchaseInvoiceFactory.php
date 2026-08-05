<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PurchaseInvoice>
 */
class PurchaseInvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supplier_id' => null,
            'warehouse_id' => null,
            'date' => now()->format('Y-m-d'),
            'reference_no' => fake()->unique()->bothify('PI-####'),
            'status' => 'draft',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'total_amount' => fake()->randomFloat(2, 100, 10000),
            'tax_amount' => 0,
            'discount_amount' => 0,
            'paid_amount' => 0,
            'due_amount' => fake()->randomFloat(2, 100, 10000),
        ];
    }
}
