<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\Link;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'link_id' => Link::factory(),
            'title' => fake()->sentence(),
            'excerpt' => fake()->sentence(),
            'content' => fake()->paragraphs(3, true),
            'author' => fake()->name(),
            'image_url' => fake()->imageUrl(),
            'published_at' => fake()->dateTimeThisYear(),
        ];
    }
}
