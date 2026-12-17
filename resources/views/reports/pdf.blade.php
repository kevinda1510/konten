<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Content Performance Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 20px; }
        h1 { font-size: 18px; color: #0f172a; margin: 0 0 4px 0; }
        .meta { font-size: 10px; color: #64748b; margin-bottom: 16px; }
        h2 { font-size: 13px; color: #1e40af; margin: 18px 0 8px 0; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; }
        .kpi-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .kpi-table td { border: 1px solid #e2e8f0; padding: 8px; background: #f8fafc; width: 16.66%; }
        .kpi-label { font-size: 9px; color: #64748b; display: block; }
        .kpi-value { font-size: 14px; font-weight: bold; color: #0f172a; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.data th { background: #f1f5f9; color: #475569; text-align: left; padding: 6px 8px; font-size: 9px; text-transform: uppercase; border: 1px solid #e2e8f0; }
        table.data td { padding: 6px 8px; border: 1px solid #e2e8f0; }
        .num { text-align: right; }
    </style>
</head>
<body>
    <h1>Content Performance Tracker — Laporan Performa Promosi</h1>
    <div class="meta">
        Periode: <strong>{{ $report['period_label'] }}</strong> &nbsp;|&nbsp;
        Tanggal Cetak: {{ $report['generated_at']->format('d M Y H:i') }}
    </div>

    <table class="kpi-table">
        <tr>
            <td><span class="kpi-label">Total Konten</span><span class="kpi-value">{{ number_format($report['summary']['total_contents']) }}</span></td>
            <td><span class="kpi-label">Total Views</span><span class="kpi-value">{{ number_format($report['summary']['total_views']) }}</span></td>
            <td><span class="kpi-label">Total Likes</span><span class="kpi-value">{{ number_format($report['summary']['total_likes']) }}</span></td>
            <td><span class="kpi-label">Total Comments</span><span class="kpi-value">{{ number_format($report['summary']['total_comments']) }}</span></td>
            <td><span class="kpi-label">Total Shares</span><span class="kpi-value">{{ number_format($report['summary']['total_shares']) }}</span></td>
            <td><span class="kpi-label">Avg Engagement</span><span class="kpi-value">{{ $report['summary']['engagement_rate'] !== null ? number_format($report['summary']['engagement_rate'], 2).'%' : 'N/A' }}</span></td>
        </tr>
    </table>

    <h2>Performa per Platform</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Platform</th>
                <th class="num">Konten</th>
                <th class="num">Views</th>
                <th class="num">Likes</th>
                <th class="num">Comments</th>
                <th class="num">Shares</th>
                <th class="num">Engagement Rate</th>
            </tr>
        </thead>
        <tbody>
            @foreach($report['platforms'] as $p)
                <tr>
                    <td>{{ $p['label'] }}</td>
                    <td class="num">{{ number_format($p['total_contents']) }}</td>
                    <td class="num">{{ number_format($p['total_views']) }}</td>
                    <td class="num">{{ number_format($p['total_likes']) }}</td>
                    <td class="num">{{ number_format($p['total_comments']) }}</td>
                    <td class="num">{{ number_format($p['total_shares']) }}</td>
                    <td class="num">{{ $p['engagement_rate'] !== null ? number_format($p['engagement_rate'], 2).'%' : 'N/A' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Performa per Campaign</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Campaign</th>
                <th>Status</th>
                <th class="num">Konten</th>
                <th class="num">Views</th>
                <th class="num">Likes</th>
                <th class="num">Comments</th>
                <th class="num">Shares</th>
                <th class="num">ER</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report['campaigns'] as $c)
                <tr>
                    <td>{{ $c['campaign']->name }}</td>
                    <td>{{ $c['campaign']->status->label() }}</td>
                    <td class="num">{{ number_format($c['total_contents']) }}</td>
                    <td class="num">{{ number_format($c['total_views']) }}</td>
                    <td class="num">{{ number_format($c['total_likes']) }}</td>
                    <td class="num">{{ number_format($c['total_comments']) }}</td>
                    <td class="num">{{ number_format($c['total_shares']) }}</td>
                    <td class="num">{{ $c['engagement_rate'] !== null ? number_format($c['engagement_rate'], 2).'%' : 'N/A' }}</td>
                </tr>
            @empty
                <tr><td colspan="8">Belum ada campaign.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Top Performing Content</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Judul Konten</th>
                <th>Platform</th>
                <th>Campaign</th>
                <th class="num">Views</th>
                <th class="num">Likes</th>
                <th class="num">Comments</th>
                <th class="num">Shares</th>
                <th class="num">ER</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report['top_contents'] as $row)
                <tr>
                    <td>{{ $row['content']->title }}</td>
                    <td>{{ $row['content']->platform->label() }}</td>
                    <td>{{ $row['content']->campaign?->name ?? '-' }}</td>
                    <td class="num">{{ number_format($row['views']) }}</td>
                    <td class="num">{{ number_format($row['likes']) }}</td>
                    <td class="num">{{ number_format($row['comments']) }}</td>
                    <td class="num">{{ number_format($row['shares']) }}</td>
                    <td class="num">{{ $row['engagement_rate'] !== null ? number_format($row['engagement_rate'], 2).'%' : 'N/A' }}</td>
                </tr>
            @empty
                <tr><td colspan="8">Belum ada konten.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
