<?php

namespace Database\Seeders;

use App\Enums\CampaignStatus;
use App\Enums\Platform;
use App\Enums\SocialAccountStatus;
use App\Enums\SyncLogStatus;
use App\Enums\SyncStatus;
use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\Content;
use App\Models\ContentMetric;
use App\Models\SocialAccount;
use App\Models\SyncLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Development-only demo seeder.
 * Run manually when needed: php artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('DemoDataSeeder skipped in production environment.');

            return;
        }

        $this->call(PlatformMetricMappingSeeder::class);

        $admin = User::firstOrCreate(
            ['email' => 'admin@company.local'],
            [
                'name' => 'Admin Marketing',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $marketer = User::firstOrCreate(
            ['email' => 'marketing@company.local'],
            [
                'name' => 'Siti Rahma (Marketing)',
                'password' => Hash::make('password'),
                'role' => UserRole::Marketing,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $campaign1 = Campaign::firstOrCreate(
            ['name' => 'Q4 Brand Launch'],
            [
                'description' => 'Kampanye peluncuran produk utama kuartal keempat.',
                'start_date' => now()->subDays(20)->toDateString(),
                'end_date' => now()->addDays(25)->toDateString(),
                'status' => CampaignStatus::Active,
                'created_by' => $admin->id,
            ]
        );

        $campaign2 = Campaign::firstOrCreate(
            ['name' => 'Year-End Promo'],
            [
                'description' => 'Promo akhir tahun lintas platform media sosial.',
                'start_date' => now()->subDays(10)->toDateString(),
                'end_date' => now()->addDays(15)->toDateString(),
                'status' => CampaignStatus::Active,
                'created_by' => $marketer->id,
            ]
        );

        $demoAccounts = [];
        foreach (Platform::cases() as $platform) {
            $demoAccounts[$platform->value] = SocialAccount::firstOrCreate(
                [
                    'platform' => $platform->value,
                    'external_account_id' => 'demo_'.$platform->value.'_001',
                ],
                [
                    'user_id' => $admin->id,
                    'account_name' => 'Official '.$platform->label().' Demo',
                    'username' => '@official_'.$platform->value,
                    'status' => SocialAccountStatus::NotConfigured,
                    'last_error' => 'Demo record — hubungkan akun OAuth resmi di halaman Social Accounts.',
                ]
            );
        }

        $samples = [
            [
                'platform' => Platform::YouTube,
                'external_id' => 'dQw4w9WgXcQ',
                'title' => 'Product Walkthrough & Feature Highlights',
                'post_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'campaign' => $campaign1,
                'user' => $admin,
                'days_ago' => 7,
                'series' => [
                    ['views' => 4200, 'likes' => 240, 'comments' => 32, 'shares' => null],
                    ['views' => 7850, 'likes' => 490, 'comments' => 61, 'shares' => null],
                    ['views' => 12450, 'likes' => 810, 'comments' => 94, 'shares' => null],
                ],
            ],
            [
                'platform' => Platform::Instagram,
                'external_id' => 'C_demoReel01',
                'title' => 'Reels Behind the Scenes Production',
                'post_url' => 'https://www.instagram.com/reel/C_demoReel01/',
                'campaign' => $campaign1,
                'user' => $marketer,
                'days_ago' => 5,
                'series' => [
                    ['views' => 6500, 'likes' => 540, 'comments' => 42, 'shares' => 38],
                    ['views' => 14200, 'likes' => 1180, 'comments' => 89, 'shares' => 115],
                ],
            ],
            [
                'platform' => Platform::TikTok,
                'external_id' => '7312345678901234567',
                'title' => '3 Tips Hemat dengan Paket Promo Akhir Tahun',
                'post_url' => 'https://www.tiktok.com/@official_tiktok/video/7312345678901234567',
                'campaign' => $campaign2,
                'user' => $marketer,
                'days_ago' => 4,
                'series' => [
                    ['views' => 9800, 'likes' => 760, 'comments' => 54, 'shares' => 92],
                    ['views' => 21300, 'likes' => 1840, 'comments' => 128, 'shares' => 240],
                ],
            ],
            [
                'platform' => Platform::Facebook,
                'external_id' => '102938475610293',
                'title' => 'Announcement: Official Year-End Discount Program',
                'post_url' => 'https://www.facebook.com/official/posts/102938475610293',
                'campaign' => $campaign2,
                'user' => $admin,
                'days_ago' => 3,
                'series' => [
                    ['views' => 3100, 'likes' => 185, 'comments' => 24, 'shares' => 31],
                    ['views' => 5400, 'likes' => 310, 'comments' => 41, 'shares' => 58],
                ],
            ],
        ];

        foreach ($samples as $sample) {
            $content = Content::firstOrCreate(
                [
                    'platform' => $sample['platform']->value,
                    'external_id' => $sample['external_id'],
                ],
                [
                    'user_id' => $sample['user']->id,
                    'campaign_id' => $sample['campaign']->id,
                    'social_account_id' => $demoAccounts[$sample['platform']->value]->id,
                    'title' => $sample['title'],
                    'description' => 'Konten demo untuk pengujian analitik lokal.',
                    'post_url' => $sample['post_url'],
                    'published_at' => now()->subDays($sample['days_ago']),
                    'sync_status' => SyncStatus::Synced,
                    'last_synced_at' => now()->subMinutes(30),
                ]
            );

            if ($content->metrics()->count() === 0) {
                $totalSteps = count($sample['series']);
                foreach ($sample['series'] as $idx => $point) {
                    $recordedAt = now()->subDays($totalSteps - 1 - $idx)->startOfDay()->addHours(10);
                    ContentMetric::create([
                        'content_id' => $content->id,
                        'views' => $point['views'],
                        'likes' => $point['likes'],
                        'comments' => $point['comments'],
                        'shares' => $point['shares'],
                        'raw_metrics' => ['demo_snapshot' => true, 'step' => $idx + 1],
                        'recorded_at' => $recordedAt,
                    ]);
                }

                SyncLog::create([
                    'content_id' => $content->id,
                    'social_account_id' => $content->social_account_id,
                    'trigger_type' => 'manual',
                    'status' => SyncLogStatus::Success,
                    'synced_at' => now()->subMinutes(30),
                ]);
            }
        }
    }
}
