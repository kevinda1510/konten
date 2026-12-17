<?php

namespace App\Services\Reports;

use App\Services\Analytics\MetricAnalyticsService;
use Carbon\Carbon;

class ReportDataService
{
    public function __construct(private readonly MetricAnalyticsService $analytics) {}

    /**
     * Build the full report dataset from actual database records.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function build(array $filters): array
    {
        $summary = $this->analytics->getSummaryMetrics($filters);
        $platforms = $this->analytics->getPlatformComparison($filters);
        $campaigns = $this->analytics->getCampaignPerformance($filters);
        $topContents = $this->analytics->getTopPerformingContent('views', 20, $filters);

        $periodLabel = match (true) {
            ! empty($filters['start_date']) && ! empty($filters['end_date']) => Carbon::parse($filters['start_date'])->format('d M Y').' - '.Carbon::parse($filters['end_date'])->format('d M Y'),
            ! empty($filters['start_date']) => 'Mulai '.Carbon::parse($filters['start_date'])->format('d M Y'),
            ! empty($filters['end_date']) => 'Sampai '.Carbon::parse($filters['end_date'])->format('d M Y'),
            default => 'Seluruh Periode',
        };

        return [
            'generated_at' => now(),
            'period_label' => $periodLabel,
            'filters' => $filters,
            'summary' => $summary,
            'platforms' => $platforms,
            'campaigns' => $campaigns,
            'top_contents' => $topContents,
        ];
    }
}
