<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Tenant>
 */
class TenantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'                   => fake()->company(),
            'domain'                 => fake()->unique()->slug() . '.erp.com',
            'status'                 => 'active',
            'plan_id'                => null,
            'subscription_starts_at' => null,
            'subscription_ends_at'   => null,
        ];
    }
}
