<?php

namespace Database\Factories;

use App\Models\Domain;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Domain>
 */
class DomainFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $host = fake()->unique()->domainName();

        return [
            'name' => fake()->company(),
            'base_url' => "https://{$host}",
            'host' => $host,
            'is_active' => true,
            'fetch_robots_txt' => false,
        ];
    }
}
