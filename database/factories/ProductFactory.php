<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ['ar' => fake()->word(), 'en' => fake()->word()],
            'sku' => fake()->unique()->bothify('SKU-####-????'),
            'cost_price' => fake()->randomFloat(2, 10, 1000),
            'selling_price' => fake()->randomFloat(2, 20, 2000),
            'wholesale_price' => fake()->randomFloat(2, 15, 1500),
            'reorder_level' => fake()->numberBetween(5, 40),
            'status' => true,
        ];
    }

    public function forTenant(int $tenantId): static
    {
        return $this->state(fn () => ['tenant_id' => $tenantId]);
    }
}
