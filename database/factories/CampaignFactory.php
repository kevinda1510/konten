<?php

namespace Database\Factories;

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Campaign>
 */
class CampaignFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->catchPhrase(),
            'description' => fake()->sentence(),
            'start_date' => now()->subDays(14)->toDateString(),
            'end_date' => now()->addDays(30)->toDateString(),
            'status' => CampaignStatus::Active,
            'created_by' => User::factory(),
        ];
    }
}
