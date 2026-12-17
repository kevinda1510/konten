<?php

namespace Database\Factories;

use App\Models\SocialAccount;
use App\Models\SocialConnection;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SocialConnection>
 */
class SocialConnectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'social_account_id' => SocialAccount::factory(),
            'access_token' => 'token_'.Str::random(40),
            'refresh_token' => 'refresh_'.Str::random(40),
            'token_type' => 'Bearer',
            'expires_at' => now()->addDays(30),
            'scopes' => ['read_insights'],
            'metadata' => [],
        ];
    }
}
