<?php

namespace Database\Seeders;

use App\Enums\Platform;
use App\Models\PlatformMetricMapping;
use Illuminate\Database\Seeder;

class PlatformMetricMappingSeeder extends Seeder
{
    public function run(): void
    {
        $mappings = [
            // Instagram (Meta Graph API - Professional Accounts)
            ['platform' => Platform::Instagram, 'metric_name' => 'views', 'display_name' => 'Plays / Views', 'aggregation_type' => 'latest', 'is_available' => true, 'notes' => 'Tersedia untuk Reels/Video melalui Instagram Graph API insights (plays/views).'],
            ['platform' => Platform::Instagram, 'metric_name' => 'likes', 'display_name' => 'Likes', 'aggregation_type' => 'latest', 'is_available' => true, 'notes' => 'Diambil dari field like_count pada IG Media.'],
            ['platform' => Platform::Instagram, 'metric_name' => 'comments', 'display_name' => 'Comments', 'aggregation_type' => 'latest', 'is_available' => true, 'notes' => 'Diambil dari field comments_count pada IG Media.'],
            ['platform' => Platform::Instagram, 'metric_name' => 'shares', 'display_name' => 'Shares', 'aggregation_type' => 'latest', 'is_available' => true, 'notes' => 'Tersedia pada Reels insights (shares) untuk akun profesional.'],
            ['platform' => Platform::Instagram, 'metric_name' => 'saves', 'display_name' => 'Saves', 'aggregation_type' => 'latest', 'is_available' => true, 'notes' => 'Diambil dari insight saved pada IG Media.'],
            ['platform' => Platform::Instagram, 'metric_name' => 'reach', 'display_name' => 'Reach', 'aggregation_type' => 'latest', 'is_available' => true, 'notes' => 'Diambil dari insight reach pada IG Media.'],

            // TikTok (Display API v2)
            ['platform' => Platform::TikTok, 'metric_name' => 'views', 'display_name' => 'Video Views', 'aggregation_type' => 'latest', 'is_available' => true, 'notes' => 'Diambil dari view_count pada TikTok Display API /v2/video/query/.'],
            ['platform' => Platform::TikTok, 'metric_name' => 'likes', 'display_name' => 'Likes', 'aggregation_type' => 'latest', 'is_available' => true, 'notes' => 'Diambil dari like_count pada TikTok Display API.'],
            ['platform' => Platform::TikTok, 'metric_name' => 'comments', 'display_name' => 'Comments', 'aggregation_type' => 'latest', 'is_available' => true, 'notes' => 'Diambil dari comment_count pada TikTok Display API.'],
            ['platform' => Platform::TikTok, 'metric_name' => 'shares', 'display_name' => 'Shares', 'aggregation_type' => 'latest', 'is_available' => true, 'notes' => 'Diambil dari share_count pada TikTok Display API.'],

            // YouTube (YouTube Data API v3)
            ['platform' => Platform::YouTube, 'metric_name' => 'views', 'display_name' => 'Views', 'aggregation_type' => 'latest', 'is_available' => true, 'notes' => 'Diambil dari statistics.viewCount pada YouTube Data API v3.'],
            ['platform' => Platform::YouTube, 'metric_name' => 'likes', 'display_name' => 'Likes', 'aggregation_type' => 'latest', 'is_available' => true, 'notes' => 'Diambil dari statistics.likeCount pada YouTube Data API v3.'],
            ['platform' => Platform::YouTube, 'metric_name' => 'comments', 'display_name' => 'Comments', 'aggregation_type' => 'latest', 'is_available' => true, 'notes' => 'Diambil dari statistics.commentCount pada YouTube Data API v3.'],
            ['platform' => Platform::YouTube, 'metric_name' => 'shares', 'display_name' => 'Shares', 'aggregation_type' => 'latest', 'is_available' => false, 'notes' => 'YouTube Data API v3 tidak menyediakan jumlah share publik; membutuhkan YouTube Analytics API (OAuth channel owner).'],

            // Facebook (Meta Graph API & Page Insights)
            ['platform' => Platform::Facebook, 'metric_name' => 'views', 'display_name' => 'Post Impressions / Video Views', 'aggregation_type' => 'latest', 'is_available' => true, 'notes' => 'Diambil dari Page Post Insights (post_impressions / video_views) untuk Page terhubung.'],
            ['platform' => Platform::Facebook, 'metric_name' => 'likes', 'display_name' => 'Reactions / Likes', 'aggregation_type' => 'latest', 'is_available' => true, 'notes' => 'Diambil dari summary.total_count pada reactions.'],
            ['platform' => Platform::Facebook, 'metric_name' => 'comments', 'display_name' => 'Comments', 'aggregation_type' => 'latest', 'is_available' => true, 'notes' => 'Diambil dari summary.total_count pada comments.'],
            ['platform' => Platform::Facebook, 'metric_name' => 'shares', 'display_name' => 'Shares', 'aggregation_type' => 'latest', 'is_available' => true, 'notes' => 'Diambil dari field shares.count pada Facebook Page Post.'],
            ['platform' => Platform::Facebook, 'metric_name' => 'reach', 'display_name' => 'Reach', 'aggregation_type' => 'latest', 'is_available' => true, 'notes' => 'Diambil dari insight post_impressions_unique.'],
        ];

        foreach ($mappings as $mapping) {
            PlatformMetricMapping::updateOrCreate(
                [
                    'platform' => $mapping['platform']->value,
                    'metric_name' => $mapping['metric_name'],
                ],
                [
                    'display_name' => $mapping['display_name'],
                    'aggregation_type' => $mapping['aggregation_type'],
                    'is_available' => $mapping['is_available'],
                    'notes' => $mapping['notes'],
                ]
            );
        }
    }
}
