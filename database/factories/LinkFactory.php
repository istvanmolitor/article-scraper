<?php

namespace Database\Factories;

use App\Enums\LinkStatus;
use App\Enums\LinkType;
use App\Models\Domain;
use App\Models\Link;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Link>
 */
class LinkFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $url = fake()->unique()->url();

        return [
            'domain_id' => Domain::factory(),
            'parent_link_id' => null,
            'type' => LinkType::Article,
            'url' => $url,
            'url_hash' => hash('sha256', $url),
            'status' => LinkStatus::Pending,
            'attempts' => 0,
        ];
    }

    public function robotsTxt(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => LinkType::RobotsTxt,
        ]);
    }

    public function sitemap(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => LinkType::Sitemap,
        ]);
    }

    public function downloaded(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => LinkStatus::Downloaded,
            'downloaded_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => LinkStatus::Failed,
            'error' => fake()->sentence(),
        ]);
    }
}
