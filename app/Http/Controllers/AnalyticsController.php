<?php

namespace App\Http\Controllers;

use App\Enums\Platform;
use App\Models\Campaign;
use App\Models\Content;
use App\Models\PlatformMetricMapping;
use App\Services\Analytics\MetricAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function __construct(private readonly MetricAnalyticsService $analytics) {}

    public function index(Request $request): View
    {
        $filters = [
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'platform' => $request->query('platform'),
            'campaign_id' => $request->query('campaign_id'),
            'content_id' => $request->query('content_id'),
        ];

        $granularity = in_array($request->query('granularity'), ['daily', 'monthly', 'yearly'], true)
            ? (string) $request->query('granularity')
            : 'daily';

        $summary = $this->analytics->getSummaryMetrics($filters);
        $platformComparison = $this->analytics->getPlatformComparison($filters);
        $campaignPerformance = $this->analytics->getCampaignPerformance($filters);
        $timeSeries = $this->analytics->getPerformanceTimeSeries($granularity, $filters);
        $topContents = $this->analytics->getTopPerformingContent('engagement_rate', 10, $filters);

        $contentPerformance = $this->analytics->applyContentFilters(Content::query(), $filters)
            ->with(['campaign:id,name', 'latestMetric'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $metricMappings = PlatformMetricMapping::query()
            ->orderBy('platform')
            ->orderBy('metric_name')
            ->get()
            ->groupBy(fn (PlatformMetricMapping $m) => $m->platform->value);

        return view('analytics.index', [
            'filters' => $filters,
            'granularity' => $granularity,
            'summary' => $summary,
            'platformComparison' => $platformComparison,
            'campaignPerformance' => $campaignPerformance,
            'timeSeries' => $timeSeries,
            'topContents' => $topContents,
            'contentPerformance' => $contentPerformance,
            'metricMappings' => $metricMappings,
            'platforms' => Platform::cases(),
            'campaigns' => Campaign::query()->orderBy('name')->get(['id', 'name']),
            'allContents' => Content::query()->orderBy('title')->get(['id', 'title', 'platform']),
        ]);
    }
}
