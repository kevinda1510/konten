<?php

namespace Database\Factories;

use App\Enums\Platform;
use App\Enums\SyncStatus;
use App\Models\Campaign;
use App\Models\Content;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Content>
 */
class ContentFactory extends Factory
{
    public function definition(): array
    {
        $externalId = fake()->unique()->regexify('[A-Za-z0-9_-]{11}');

        return [
            'user_id' => User::factory(),
            'campaign_id' => Campaign::factory(),
            'social_account_id' => SocialAccount::factory()->state(['platform' => Platform::YouTube]),
            'platform' => Platform::YouTube,
            'title' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'post_url' => 'https://www.youtube.com/watch?v='.$externalId,
            'external_id' => $externalId,
            'published_at' => now()->subDays(fake()->numberBetween(1, 30)),
            'sync_status' => SyncStatus::Synced,
            'last_synced_at' => now()->subMinutes(15),
        ];
    }
}
