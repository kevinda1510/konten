<?php

namespace Database\Factories;

use App\Enums\Platform;
use App\Enums\SocialAccountStatus;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocialAccount>
 */
class SocialAccountFactory extends Factory
{
    public function definition(): array
    {
        $platform = fake()->randomElement(Platform::cases());

        return [
            'user_id' => User::factory(),
            'platform' => $platform,
            'account_name' => fake()->company().' '.$platform->label(),
            'external_account_id' => fake()->unique()->numerify('acc_########'),
            'username' => '@'.fake()->userName(),
            'status' => SocialAccountStatus::Connected,
        ];
    }
}
