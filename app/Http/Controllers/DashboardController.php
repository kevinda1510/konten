<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\SyncLog;
use App\Services\Analytics\MetricAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly MetricAnalyticsService $analytics) {}

    public function index(Request $request): View
    {
        $granularity = in_array($request->query('granularity'), ['daily', 'weekly', 'monthly', 'yearly'], true)
            ? (string) $request->query('granularity')
            : 'daily';

        $topBy = in_array($request->query('top_by'), ['views', 'likes', 'engagement_rate'], true)
            ? (string) $request->query('top_by')
            : 'views';

        $summary = $this->analytics->getSummaryMetrics();
        $timeSeries = $this->analytics->getPerformanceTimeSeries($granularity);
        $platformDistribution = $this->analytics->getPlatformComparison();
        $topContents = $this->analytics->getTopPerformingContent($topBy, 5);

        $recentContents = Content::query()
            ->with(['campaign:id,name', 'latestMetric'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $recentSyncLogs = SyncLog::query()
            ->with(['content:id,title,platform', 'socialAccount:id,account_name'])
            ->orderByDesc('synced_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('dashboard', [
            'granularity' => $granularity,
            'topBy' => $topBy,
            'summary' => $summary,
            'timeSeries' => $timeSeries,
            'platformDistribution' => $platformDistribution,
            'topContents' => $topContents,
            'recentContents' => $recentContents,
            'recentSyncLogs' => $recentSyncLogs,
        ]);
    }
}
