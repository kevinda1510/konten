<?php

namespace Database\Factories;

use App\Models\Content;
use App\Models\ContentMetric;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContentMetric>
 */
class ContentMetricFactory extends Factory
{
    public function definition(): array
    {
        return [
            'content_id' => Content::factory(),
            'views' => fake()->numberBetween(500, 50000),
            'likes' => fake()->numberBetween(20, 4000),
            'comments' => fake()->numberBetween(5, 400),
            'shares' => fake()->numberBetween(2, 300),
            'saves' => null,
            'reach' => null,
            'impressions' => null,
            'raw_metrics' => ['source' => 'factory'],
            'recorded_at' => now(),
        ];
    }
}
