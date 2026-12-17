<?php

namespace App\Services\Analytics;

use App\Enums\Platform;
use App\Models\Campaign;
use App\Models\Content;
use App\Models\ContentMetric;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MetricAnalyticsService
{
    /**
     * Build filtered base query for contents.
     *
     * @param  array<string, mixed>  $filters
     */
    public function applyContentFilters(Builder $query, array $filters): Builder
    {
        if (! empty($filters['platform'])) {
            $query->where('contents.platform', $filters['platform']);
        }

        if (! empty($filters['campaign_id'])) {
            $query->where('contents.campaign_id', $filters['campaign_id']);
        }

        if (! empty($filters['content_id'])) {
            $query->where('contents.id', $filters['content_id']);
        }

        if (! empty($filters['start_date'])) {
            $start = Carbon::parse($filters['start_date'])->startOfDay();
            $query->where(function (Builder $q) use ($start): void {
                $q->where('contents.published_at', '>=', $start)
                    ->orWhere(function (Builder $sub) use ($start): void {
                        $sub->whereNull('contents.published_at')
                            ->where('contents.created_at', '>=', $start);
                    });
            });
        }

        if (! empty($filters['end_date'])) {
            $end = Carbon::parse($filters['end_date'])->endOfDay();
            $query->where(function (Builder $q) use ($end): void {
                $q->where('contents.published_at', '<=', $end)
                    ->orWhere(function (Builder $sub) use ($end): void {
                        $sub->whereNull('contents.published_at')
                            ->where('contents.created_at', '<=', $end);
                    });
            });
        }

        return $query;
    }

    /**
     * Subquery that finds the single latest metric snapshot ID per content.
     */
    private function latestMetricIdSubquery(): \Illuminate\Database\Query\Builder
    {
        $latestRecorded = DB::table('content_metrics as cm_time')
            ->select('content_id', DB::raw('MAX(recorded_at) as max_recorded_at'))
            ->groupBy('content_id');

        return DB::table('content_metrics as cm')
            ->joinSub($latestRecorded, 'lr', function ($join): void {
                $join->on('cm.content_id', '=', 'lr.content_id')
                    ->on('cm.recorded_at', '=', 'lr.max_recorded_at');
            })
            ->select('cm.content_id', DB::raw('MAX(cm.id) as latest_metric_id'))
            ->groupBy('cm.content_id');
    }

    /**
     * Aggregate total KPIs using ONLY the latest snapshot per content.
     *
     * @param  array<string, mixed>  $filters
     * @return array{total_contents: int, total_views: int, total_likes: int, total_comments: int, total_shares: int, engagement_rate: ?float}
     */
    public function getSummaryMetrics(array $filters = []): array
    {
        $contentIdsQuery = $this->applyContentFilters(Content::query(), $filters)->select('contents.id');
        $totalContents = (clone $contentIdsQuery)->count();

        $latestPerContent = $this->latestMetricIdSubquery();

        $totals = DB::table('contents')
            ->leftJoinSub($latestPerContent, 'lm_ref', function ($join): void {
                $join->on('contents.id', '=', 'lm_ref.content_id');
            })
            ->leftJoin('content_metrics as lm', 'lm.id', '=', 'lm_ref.latest_metric_id')
            ->whereIn('contents.id', $contentIdsQuery)
            ->selectRaw('
                COALESCE(SUM(lm.views), 0) as total_views,
                COALESCE(SUM(lm.likes), 0) as total_likes,
                COALESCE(SUM(lm.comments), 0) as total_comments,
                COALESCE(SUM(lm.shares), 0) as total_shares,
                COUNT(lm.id) as synced_count
            ')
            ->first();

        $views = (int) ($totals->total_views ?? 0);
        $likes = (int) ($totals->total_likes ?? 0);
        $comments = (int) ($totals->total_comments ?? 0);
        $shares = (int) ($totals->total_shares ?? 0);

        $er = ContentMetric::calculateEngagementRate(
            $views > 0 ? $views : null,
            $totals->synced_count > 0 ? $likes : null,
            $totals->synced_count > 0 ? $comments : null,
            $totals->synced_count > 0 ? $shares : null,
        );

        return [
            'total_contents' => $totalContents,
            'total_views' => $views,
            'total_likes' => $likes,
            'total_comments' => $comments,
            'total_shares' => $shares,
            'engagement_rate' => $er,
        ];
    }

    /**
     * Platform comparison based on latest snapshots.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function getPlatformComparison(array $filters = []): Collection
    {
        $contentIdsQuery = $this->applyContentFilters(Content::query(), $filters)->select('contents.id');
        $latestPerContent = $this->latestMetricIdSubquery();

        $rows = DB::table('contents')
            ->leftJoinSub($latestPerContent, 'lm_ref', function ($join): void {
                $join->on('contents.id', '=', 'lm_ref.content_id');
            })
            ->leftJoin('content_metrics as lm', 'lm.id', '=', 'lm_ref.latest_metric_id')
            ->whereIn('contents.id', $contentIdsQuery)
            ->groupBy('contents.platform')
            ->selectRaw('
                contents.platform,
                COUNT(contents.id) as total_contents,
                COALESCE(SUM(lm.views), 0) as total_views,
                COALESCE(SUM(lm.likes), 0) as total_likes,
                COALESCE(SUM(lm.comments), 0) as total_comments,
                COALESCE(SUM(lm.shares), 0) as total_shares
            ')
            ->get()
            ->keyBy('platform');

        return collect(Platform::cases())->map(function (Platform $platform) use ($rows): array {
            $row = $rows->get($platform->value);
            $count = (int) ($row->total_contents ?? 0);
            $views = (int) ($row->total_views ?? 0);
            $likes = (int) ($row->total_likes ?? 0);
            $comments = (int) ($row->total_comments ?? 0);
            $shares = (int) ($row->total_shares ?? 0);

            return [
                'platform' => $platform,
                'label' => $platform->label(),
                'color' => $platform->colorHex(),
                'total_contents' => $count,
                'total_views' => $views,
                'total_likes' => $likes,
                'total_comments' => $comments,
                'total_shares' => $shares,
                'engagement_rate' => $count > 0
                    ? ContentMetric::calculateEngagementRate($views, $likes, $comments, $shares)
                    : null,
            ];
        });
    }

    /**
     * Campaign performance comparison based on latest snapshots.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function getCampaignPerformance(array $filters = []): Collection
    {
        $campaigns = Campaign::query()
            ->when(! empty($filters['campaign_id']), fn (Builder $q) => $q->where('id', $filters['campaign_id']))
            ->orderByDesc('created_at')
            ->get();

        $latestPerContent = $this->latestMetricIdSubquery();

        $contentQuery = $this->applyContentFilters(Content::query(), $filters)
            ->whereNotNull('contents.campaign_id')
            ->select('contents.id');

        $rows = DB::table('contents')
            ->leftJoinSub($latestPerContent, 'lm_ref', function ($join): void {
                $join->on('contents.id', '=', 'lm_ref.content_id');
            })
            ->leftJoin('content_metrics as lm', 'lm.id', '=', 'lm_ref.latest_metric_id')
            ->whereIn('contents.id', $contentQuery)
            ->groupBy('contents.campaign_id')
            ->selectRaw('
                contents.campaign_id,
                COUNT(contents.id) as total_contents,
                COALESCE(SUM(lm.views), 0) as total_views,
                COALESCE(SUM(lm.likes), 0) as total_likes,
                COALESCE(SUM(lm.comments), 0) as total_comments,
                COALESCE(SUM(lm.shares), 0) as total_shares
            ')
            ->get()
            ->keyBy('campaign_id');

        return $campaigns->map(function (Campaign $campaign) use ($rows): array {
            $row = $rows->get($campaign->id);
            $count = (int) ($row->total_contents ?? 0);
            $views = (int) ($row->total_views ?? 0);
            $likes = (int) ($row->total_likes ?? 0);
            $comments = (int) ($row->total_comments ?? 0);
            $shares = (int) ($row->total_shares ?? 0);

            return [
                'campaign' => $campaign,
                'total_contents' => $count,
                'total_views' => $views,
                'total_likes' => $likes,
                'total_comments' => $comments,
                'total_shares' => $shares,
                'engagement_rate' => $count > 0
                    ? ContentMetric::calculateEngagementRate($views, $likes, $comments, $shares)
                    : null,
            ];
        });
    }

    /**
     * Time-series performance overview across snapshots (daily, weekly, monthly, yearly).
     * Uses the latest snapshot per content within each time bucket, so multiple snapshots on the same day
     * never inflate totals.
     *
     * @param  array<string, mixed>  $filters
     * @return array{labels: array<int, string>, views: array<int, int>, likes: array<int, int>, comments: array<int, int>, shares: array<int, int>, engagement_rate: array<int, float>}
     */
    public function getPerformanceTimeSeries(string $granularity = 'daily', array $filters = []): array
    {
        $contentIdsQuery = $this->applyContentFilters(Content::query(), $filters)->select('contents.id');

        $since = match ($granularity) {
            'weekly' => now()->subWeeks(12)->startOfWeek(),
            'monthly' => now()->subMonths(12)->startOfMonth(),
            'yearly' => now()->subYears(5)->startOfYear(),
            default => now()->subDays(30)->startOfDay(),
        };

        $snapshots = ContentMetric::query()
            ->whereIn('content_id', $contentIdsQuery)
            ->where('recorded_at', '>=', $since)
            ->orderBy('recorded_at')
            ->orderBy('id')
            ->get(['content_id', 'views', 'likes', 'comments', 'shares', 'recorded_at']);

        // Keep only the latest snapshot per (bucket, content_id), then sum across contents in that bucket.
        $buckets = [];
        foreach ($snapshots as $metric) {
            $bucketKey = match ($granularity) {
                'weekly' => $metric->recorded_at->copy()->startOfWeek()->format('Y-m-d'),
                'monthly' => $metric->recorded_at->format('Y-m'),
                'yearly' => $metric->recorded_at->format('Y'),
                default => $metric->recorded_at->format('Y-m-d'),
            };

            $buckets[$bucketKey][$metric->content_id] = $metric;
        }

        ksort($buckets);

        $labels = [];
        $viewsSeries = [];
        $likesSeries = [];
        $commentsSeries = [];
        $sharesSeries = [];
        $erSeries = [];

        foreach ($buckets as $bucketKey => $contentSnapshots) {
            $label = match ($granularity) {
                'weekly' => 'Mg '.Carbon::parse($bucketKey)->format('d M'),
                'monthly' => Carbon::createFromFormat('Y-m', $bucketKey)->translatedFormat('M Y'),
                'yearly' => $bucketKey,
                default => Carbon::parse($bucketKey)->format('d M'),
            };

            $v = 0;
            $l = 0;
            $c = 0;
            $s = 0;
            foreach ($contentSnapshots as $snap) {
                $v += (int) ($snap->views ?? 0);
                $l += (int) ($snap->likes ?? 0);
                $c += (int) ($snap->comments ?? 0);
                $s += (int) ($snap->shares ?? 0);
            }

            $labels[] = $label;
            $viewsSeries[] = $v;
            $likesSeries[] = $l;
            $commentsSeries[] = $c;
            $sharesSeries[] = $s;
            $erSeries[] = ContentMetric::calculateEngagementRate($v, $l, $c, $s) ?? 0.0;
        }

        return [
            'labels' => $labels,
            'views' => $viewsSeries,
            'likes' => $likesSeries,
            'comments' => $commentsSeries,
            'shares' => $sharesSeries,
            'engagement_rate' => $erSeries,
        ];
    }

    /**
     * Top performing content ordered by views, likes, or engagement_rate.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function getTopPerformingContent(string $sortBy = 'views', int $limit = 10, array $filters = []): Collection
    {
        $contents = $this->applyContentFilters(Content::query(), $filters)
            ->with(['campaign:id,name', 'latestMetric'])
            ->get();

        $mapped = $contents->map(function (Content $content): array {
            $m = $content->latestMetric;
            $er = $m?->engagementRate();

            return [
                'content' => $content,
                'views' => $m?->views ?? 0,
                'likes' => $m?->likes ?? 0,
                'comments' => $m?->comments ?? 0,
                'shares' => $m?->shares ?? 0,
                'engagement_rate' => $er,
            ];
        });

        $sorted = match ($sortBy) {
            'likes' => $mapped->sortByDesc('likes'),
            'engagement_rate' => $mapped->sortByDesc(fn (array $item) => $item['engagement_rate'] ?? -1),
            default => $mapped->sortByDesc('views'),
        };

        return $sorted->take($limit)->values();
    }

    /**
     * Compute growth delta between latest snapshot and previous snapshot for a content item.
     *
     * @return array<string, array{current: ?int, previous: ?int, diff: ?int, pct: ?float}>
     */
    public function getContentGrowth(Content $content): array
    {
        $snapshots = $content->metrics()->limit(2)->get();
        $latest = $snapshots->get(0);
        $previous = $snapshots->get(1);

        $fields = ['views', 'likes', 'comments', 'shares'];
        $growth = [];

        foreach ($fields as $field) {
            $curr = $latest?->{$field};
            $prev = $previous?->{$field};
            $diff = ($curr !== null && $prev !== null) ? ($curr - $prev) : null;
            $pct = ($diff !== null && $prev > 0) ? round(($diff / $prev) * 100, 1) : null;

            $growth[$field] = [
                'current' => $curr,
                'previous' => $prev,
                'diff' => $diff,
                'pct' => $pct,
            ];
        }

        return $growth;
    }
}
