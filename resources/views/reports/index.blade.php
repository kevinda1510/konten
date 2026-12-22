@extends('layouts.app')

@section('title', 'Reports')

@section('page-header')
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Performance Reports</h1>
        <p class="mt-1 text-sm text-slate-500">Susun laporan performa promosi dan ekspor ke format Excel atau PDF.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('reports.excel', array_filter($filters)) }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-xs transition">
            <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
            <span>Export Excel</span>
        </a>
        <a href="{{ route('reports.pdf', array_filter($filters)) }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-xs transition">
            <i data-lucide="file-text" class="w-4 h-4"></i>
            <span>Export PDF</span>
        </a>
    </div>
@endsection

@section('content')
    <!-- Report Filters -->
    <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4 mb-6">
        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $filters['start_date'] }}" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl">
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $filters['end_date'] }}" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl">
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Platform</label>
                <select name="platform" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl bg-white">
                    <option value="">Semua Platform</option>
                    @foreach($platforms as $platform)
                        <option value="{{ $platform->value }}" @selected($filters['platform'] === $platform->value)>{{ $platform->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Campaign</label>
                <select name="campaign_id" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl bg-white">
                    <option value="">Semua Campaign</option>
                    @foreach($campaigns as $campaign)
                        <option value="{{ $campaign->id }}" @selected((string) $filters['campaign_id'] === (string) $campaign->id)>{{ $campaign->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800">
                    Generate Report
                </button>
                <a href="{{ route('reports.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Report Preview -->
    <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 border-b border-slate-200/80">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Ringkasan Laporan Performa Promosi</h2>
                <p class="text-xs text-slate-500">Periode: <strong>{{ $report['period_label'] }}</strong> • Dibuat {{ $report['generated_at']->format('d M Y H:i') }}</p>
            </div>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
            <div class="bg-slate-50 rounded-xl p-4">
                <p class="text-xs text-slate-500">Total Konten</p>
                <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($report['summary']['total_contents']) }}</p>
            </div>
            <div class="bg-slate-50 rounded-xl p-4">
                <p class="text-xs text-slate-500">Total Views</p>
                <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($report['summary']['total_views']) }}</p>
            </div>
            <div class="bg-slate-50 rounded-xl p-4">
                <p class="text-xs text-slate-500">Total Likes</p>
                <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($report['summary']['total_likes']) }}</p>
            </div>
            <div class="bg-slate-50 rounded-xl p-4">
                <p class="text-xs text-slate-500">Total Comments</p>
                <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($report['summary']['total_comments']) }}</p>
            </div>
            <div class="bg-slate-50 rounded-xl p-4">
                <p class="text-xs text-slate-500">Total Shares</p>
                <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($report['summary']['total_shares']) }}</p>
            </div>
            <div class="bg-slate-50 rounded-xl p-4">
                <p class="text-xs text-slate-500">Avg Engagement</p>
                <p class="mt-1 text-xl font-semibold text-blue-600">
                    {{ $report['summary']['engagement_rate'] !== null ? number_format($report['summary']['engagement_rate'], 2).'%' : 'N/A' }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="rounded-2xl border border-slate-200/80 p-5">
                <h3 class="text-sm font-semibold text-slate-900">Ringkasan Performa per Platform</h3>
                <p class="mt-1 text-xs text-slate-500">Perbandingan total tayangan dan suka pada periode laporan.</p>
                @if(count($report['platforms']) > 0)
                    <div class="h-72 mt-4">
                        <canvas id="reportPlatformChart"></canvas>
                    </div>
                @else
                    <div class="h-72 mt-4 flex items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50 text-sm text-slate-500">
                        Belum ada data performa platform.
                    </div>
                @endif
            </div>
            <div class="rounded-2xl border border-slate-200/80 p-5">
                <h3 class="text-sm font-semibold text-slate-900">Perbandingan Interaksi</h3>
                <p class="mt-1 text-xs text-slate-500">Likes, comments, dan shares pada periode laporan.</p>
                @if(count($report['platforms']) > 0)
                    <div class="h-72 mt-4">
                        <canvas id="reportInteractionChart"></canvas>
                    </div>
                @else
                    <div class="h-72 mt-4 flex items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50 text-sm text-slate-500">
                        Belum ada data interaksi.
                    </div>
                @endif
            </div>
        </div>

        <!-- Platform Breakdown -->
        <div>
            <h3 class="text-sm font-semibold text-slate-900 mb-3">Performa per Platform</h3>
            <div class="overflow-x-auto border border-slate-200/80 rounded-xl">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 font-semibold text-slate-500 uppercase border-b border-slate-200/80">
                        <tr>
                            <th class="px-4 py-3">Platform</th>
                            <th class="px-4 py-3 text-right">Konten</th>
                            <th class="px-4 py-3 text-right">Views</th>
                            <th class="px-4 py-3 text-right">Likes</th>
                            <th class="px-4 py-3 text-right">Comments</th>
                            <th class="px-4 py-3 text-right">Shares</th>
                            <th class="px-4 py-3 text-right">ER</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($report['platforms'] as $p)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ $p['label'] }}</td>
                                <td class="px-4 py-2.5 text-right">{{ number_format($p['total_contents']) }}</td>
                                <td class="px-4 py-2.5 text-right">{{ number_format($p['total_views']) }}</td>
                                <td class="px-4 py-2.5 text-right">{{ number_format($p['total_likes']) }}</td>
                                <td class="px-4 py-2.5 text-right">{{ number_format($p['total_comments']) }}</td>
                                <td class="px-4 py-2.5 text-right">{{ number_format($p['total_shares']) }}</td>
                                <td class="px-4 py-2.5 text-right font-semibold text-blue-600">
                                    {{ $p['engagement_rate'] !== null ? number_format($p['engagement_rate'], 2).'%' : 'N/A' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Campaign Breakdown -->
        <div>
            <h3 class="text-sm font-semibold text-slate-900 mb-3">Performa per Campaign</h3>
            <div class="overflow-x-auto border border-slate-200/80 rounded-xl">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 font-semibold text-slate-500 uppercase border-b border-slate-200/80">
                        <tr>
                            <th class="px-4 py-3">Campaign</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Konten</th>
                            <th class="px-4 py-3 text-right">Views</th>
                            <th class="px-4 py-3 text-right">Likes</th>
                            <th class="px-4 py-3 text-right">Comments</th>
                            <th class="px-4 py-3 text-right">Shares</th>
                            <th class="px-4 py-3 text-right">ER</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($report['campaigns'] as $c)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ $c['campaign']->name }}</td>
                                <td class="px-4 py-2.5 text-slate-500">{{ $c['campaign']->status->label() }}</td>
                                <td class="px-4 py-2.5 text-right">{{ number_format($c['total_contents']) }}</td>
                                <td class="px-4 py-2.5 text-right">{{ number_format($c['total_views']) }}</td>
                                <td class="px-4 py-2.5 text-right">{{ number_format($c['total_likes']) }}</td>
                                <td class="px-4 py-2.5 text-right">{{ number_format($c['total_comments']) }}</td>
                                <td class="px-4 py-2.5 text-right">{{ number_format($c['total_shares']) }}</td>
                                <td class="px-4 py-2.5 text-right font-semibold text-blue-600">
                                    {{ $c['engagement_rate'] !== null ? number_format($c['engagement_rate'], 2).'%' : 'N/A' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">Belum ada campaign.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top Performing Content -->
        <div>
            <h3 class="text-sm font-semibold text-slate-900 mb-3">Top Performing Content</h3>
            <div class="overflow-x-auto border border-slate-200/80 rounded-xl">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 font-semibold text-slate-500 uppercase border-b border-slate-200/80">
                        <tr>
                            <th class="px-4 py-3">Konten</th>
                            <th class="px-4 py-3">Platform</th>
                            <th class="px-4 py-3">Campaign</th>
                            <th class="px-4 py-3 text-right">Views</th>
                            <th class="px-4 py-3 text-right">Likes</th>
                            <th class="px-4 py-3 text-right">Comments</th>
                            <th class="px-4 py-3 text-right">Shares</th>
                            <th class="px-4 py-3 text-right">ER</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($report['top_contents'] as $row)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ $row['content']->title }}</td>
                                <td class="px-4 py-2.5">{{ $row['content']->platform->label() }}</td>
                                <td class="px-4 py-2.5 text-slate-500">{{ $row['content']->campaign?->name ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-right">{{ number_format($row['views']) }}</td>
                                <td class="px-4 py-2.5 text-right">{{ number_format($row['likes']) }}</td>
                                <td class="px-4 py-2.5 text-right">{{ number_format($row['comments']) }}</td>
                                <td class="px-4 py-2.5 text-right">{{ number_format($row['shares']) }}</td>
                                <td class="px-4 py-2.5 text-right font-semibold text-blue-600">
                                    {{ $row['engagement_rate'] !== null ? number_format($row['engagement_rate'], 2).'%' : 'N/A' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">Belum ada konten.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const platforms = @json($report['platforms']);
    if (!platforms.length) return;

    const initReportCharts = (attempt = 0) => {
        if (typeof window.Chart === 'undefined') {
            if (attempt < 20) window.setTimeout(() => initReportCharts(attempt + 1), 50);
            return;
        }

        const platformCtx = document.getElementById('reportPlatformChart');
        if (platformCtx) {
            new window.Chart(platformCtx, {
                type: 'bar',
                data: {
                    labels: platforms.map(item => item.label),
                    datasets: [
                        { label: 'Views', data: platforms.map(item => item.total_views), backgroundColor: '#2563EB', borderRadius: 6 },
                        { label: 'Likes', data: platforms.map(item => item.total_likes), backgroundColor: '#10B981', borderRadius: 6 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        }

        const interactionCtx = document.getElementById('reportInteractionChart');
        if (interactionCtx) {
            new window.Chart(interactionCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Likes', 'Comments', 'Shares'],
                    datasets: [{
                        data: [
                            platforms.reduce((sum, item) => sum + Number(item.total_likes || 0), 0),
                            platforms.reduce((sum, item) => sum + Number(item.total_comments || 0), 0),
                            platforms.reduce((sum, item) => sum + Number(item.total_shares || 0), 0)
                        ],
                        backgroundColor: ['#10B981', '#F59E0B', '#8B5CF6'],
                        borderWidth: 2,
                        borderColor: '#FFFFFF'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        }
    };

    initReportCharts();
});
</script>
@endpush
