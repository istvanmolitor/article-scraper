<?php

namespace Database\Factories;

use App\Models\ArticleImage;
use App\Models\Face;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Face>
 */
class FaceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'article_image_id' => ArticleImage::factory(),
            'path' => fake()->uuid().'.jpg',
        ];
    }
}
