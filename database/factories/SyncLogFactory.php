<?php

namespace Database\Factories;

use App\Enums\SyncLogStatus;
use App\Models\Content;
use App\Models\SyncLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SyncLog>
 */
class SyncLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'content_id' => Content::factory(),
            'social_account_id' => null,
            'trigger_type' => 'manual',
            'status' => SyncLogStatus::Success,
            'error_code' => null,
            'error_message' => null,
            'synced_at' => now(),
        ];
    }
}
