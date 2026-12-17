<?php

namespace Tests\Unit;

use App\Enums\Platform;
use App\Models\Content;
use App\Models\ContentMetric;
use App\Services\Analytics\MetricAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MetricAggregationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_uses_latest_snapshot_only_instead_of_summing_all_snapshots(): void
    {
        $content = Content::factory()->create([
            'platform' => Platform::YouTube,
            'social_account_id' => null,
        ]);

        // Dec 17 snapshot
        ContentMetric::factory()->create([
            'content_id' => $content->id,
            'views' => 1000,
            'likes' => 100,
            'comments' => 20,
            'shares' => 10,
            'recorded_at' => now()->subDay(),
        ]);

        // Dec 18 snapshot (latest)
        ContentMetric::factory()->create([
            'content_id' => $content->id,
            'views' => 1500,
            'likes' => 150,
            'comments' => 30,
            'shares' => 15,
            'recorded_at' => now(),
        ]);

        $analytics = app(MetricAnalyticsService::class);
        $summary = $analytics->getSummaryMetrics();

        // Must be 1500 (latest), NOT 2500 (sum)!
        $this->assertSame(1, $summary['total_contents']);
        $this->assertSame(1500, $summary['total_views']);
        $this->assertSame(150, $summary['total_likes']);
        $this->assertSame(30, $summary['total_comments']);
        $this->assertSame(15, $summary['total_shares']);
        // ER = ((150 + 30 + 15) / 1500) * 100 = 13.0%
        $this->assertSame(13.0, $summary['engagement_rate']);
    }

    public function test_it_computes_snapshot_growth_and_guards_zero_views_er(): void
    {
        $content = Content::factory()->create(['social_account_id' => null]);

        ContentMetric::factory()->create([
            'content_id' => $content->id,
            'views' => 1000,
            'likes' => 100,
            'comments' => 20,
            'shares' => 10,
            'recorded_at' => now()->subDay(),
        ]);

        ContentMetric::factory()->create([
            'content_id' => $content->id,
            'views' => 1500,
            'likes' => 150,
            'comments' => 30,
            'shares' => 15,
            'recorded_at' => now(),
        ]);

        $analytics = app(MetricAnalyticsService::class);
        $growth = $analytics->getContentGrowth($content);

        $this->assertSame(500, $growth['views']['diff']);
        $this->assertSame(50.0, $growth['views']['pct']);

        $this->assertNull(ContentMetric::calculateEngagementRate(0, 10, 2, 1));
        $this->assertNull(ContentMetric::calculateEngagementRate(null, 10, 2, 1));
        $this->assertNull(ContentMetric::calculateEngagementRate(100, null, null, null));
    }
}
