<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Account>
 */
class AccountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => ['ar' => fake()->word(), 'en' => fake()->word()],
            'code' => fake()->unique()->numerify('####'),
            'type' => fake()->randomElement(['asset', 'liability', 'equity', 'revenue', 'expense', 'cogs']),
            'is_group' => false,
            'status' => true,
        ];
    }
}
