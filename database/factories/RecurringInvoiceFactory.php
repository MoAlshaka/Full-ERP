<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\RecurringInvoice>
 */
class RecurringInvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(),
            'customer_id' => null,
            'warehouse_id' => null,
            'invoice_no' => fake()->unique()->bothify('REC-####'),
            'start_date' => now()->format('Y-m-d'),
            'next_invoice_date' => now()->addMonth()->format('Y-m-d'),
            'end_date' => now()->addYear()->format('Y-m-d'),
            'frequency' => fake()->randomElement(['daily', 'weekly', 'monthly', 'quarterly', 'annually']),
            'total_amount' => fake()->randomFloat(2, 100, 10000),
            'is_active' => true,
        ];
    }
}
