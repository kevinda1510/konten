<?php

namespace App\Exports;

use App\Exports\Sheets\ReportSheet;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PerformanceReportExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(private readonly array $report) {}

    /**
     * @return array<int, ReportSheet>
     */
    public function sheets(): array
    {
        $summary = $this->report['summary'];
        $summaryRows = [
            ['Periode Laporan', $this->report['period_label']],
            ['Dibuat Pada', $this->report['generated_at']->format('d M Y H:i')],
            ['Total Konten', $summary['total_contents']],
            ['Total Views', $summary['total_views']],
            ['Total Likes', $summary['total_likes']],
            ['Total Comments', $summary['total_comments']],
            ['Total Shares', $summary['total_shares']],
            ['Average Engagement Rate (%)', $summary['engagement_rate'] !== null ? number_format($summary['engagement_rate'], 2).'%' : 'N/A'],
        ];

        $platformRows = $this->report['platforms']->map(fn (array $p): array => [
            $p['label'],
            $p['total_contents'],
            $p['total_views'],
            $p['total_likes'],
            $p['total_comments'],
            $p['total_shares'],
            $p['engagement_rate'] !== null ? number_format($p['engagement_rate'], 2).'%' : 'N/A',
        ])->values()->all();

        $campaignRows = $this->report['campaigns']->map(fn (array $c): array => [
            $c['campaign']->name,
            $c['campaign']->status->label(),
            $c['total_contents'],
            $c['total_views'],
            $c['total_likes'],
            $c['total_comments'],
            $c['total_shares'],
            $c['engagement_rate'] !== null ? number_format($c['engagement_rate'], 2).'%' : 'N/A',
        ])->values()->all();

        $contentRows = $this->report['top_contents']->map(fn (array $row): array => [
            $row['content']->title,
            $row['content']->platform->label(),
            $row['content']->campaign?->name ?? '-',
            $row['content']->post_url,
            $row['views'],
            $row['likes'],
            $row['comments'],
            $row['shares'],
            $row['engagement_rate'] !== null ? number_format($row['engagement_rate'], 2).'%' : 'N/A',
        ])->values()->all();

        return [
            new ReportSheet('Ringkasan', ['Metrik', 'Nilai'], $summaryRows),
            new ReportSheet('Performa Platform', ['Platform', 'Total Konten', 'Views', 'Likes', 'Comments', 'Shares', 'Engagement Rate'], $platformRows),
            new ReportSheet('Performa Campaign', ['Campaign', 'Status', 'Total Konten', 'Views', 'Likes', 'Comments', 'Shares', 'Engagement Rate'], $campaignRows),
            new ReportSheet('Top Konten', ['Judul', 'Platform', 'Campaign', 'URL', 'Views', 'Likes', 'Comments', 'Shares', 'Engagement Rate'], $contentRows),
        ];
    }
}
