<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PlatformMetricMappingSeeder::class,
        ]);

        if (User::query()->count() === 0) {
            User::query()->create([
                'name' => env('SEED_ADMIN_NAME', 'System Administrator'),
                'email' => env('SEED_ADMIN_EMAIL', 'admin@company.local'),
                'password' => Hash::make(env('SEED_ADMIN_PASSWORD', 'ChangeMe123!')),
                'role' => UserRole::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
        }
    }
}
