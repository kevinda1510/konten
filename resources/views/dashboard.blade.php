@extends('layouts.app')

@section('title', 'Dasbor')

@section('page-header')
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Dasbor Performa Konten</h1>
        <p class="mt-1 text-sm text-slate-500">Ringkasan akumulasi performa konten promosi Voda Trip berdasarkan snapshot metrik terbaru.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('contents.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-xs transition">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Konten</span>
        </a>
        <a href="{{ route('reports.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium transition">
            <i data-lucide="download" class="w-4 h-4"></i>
            <span>Ekspor Laporan</span>
        </a>
    </div>
@endsection

@section('content')
    <!-- 6 KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Total Konten</span>
                <span class="p-2 rounded-xl bg-blue-50 text-blue-600"><i data-lucide="video" class="w-4 h-4"></i></span>
            </div>
            <p class="mt-3 text-2xl font-semibold text-slate-900">{{ number_format($summary['total_contents']) }}</p>
        </div>

        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Total Tayangan</span>
                <span class="p-2 rounded-xl bg-indigo-50 text-indigo-600"><i data-lucide="eye" class="w-4 h-4"></i></span>
            </div>
            <p class="mt-3 text-2xl font-semibold text-slate-900">{{ number_format($summary['total_views']) }}</p>
        </div>

        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Total Suka</span>
                <span class="p-2 rounded-xl bg-rose-50 text-rose-600"><i data-lucide="heart" class="w-4 h-4"></i></span>
            </div>
            <p class="mt-3 text-2xl font-semibold text-slate-900">{{ number_format($summary['total_likes']) }}</p>
        </div>

        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Total Komentar</span>
                <span class="p-2 rounded-xl bg-amber-50 text-amber-600"><i data-lucide="message-circle" class="w-4 h-4"></i></span>
            </div>
            <p class="mt-3 text-2xl font-semibold text-slate-900">{{ number_format($summary['total_comments']) }}</p>
        </div>

        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Total Bagikan</span>
                <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600"><i data-lucide="share-2" class="w-4 h-4"></i></span>
            </div>
            <p class="mt-3 text-2xl font-semibold text-slate-900">{{ number_format($summary['total_shares']) }}</p>
        </div>

        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Rata-rata Engagement</span>
                <span class="p-2 rounded-xl bg-blue-50 text-blue-600"><i data-lucide="trending-up" class="w-4 h-4"></i></span>
            </div>
            <p class="mt-3 text-2xl font-semibold text-blue-600">
                {{ $summary['engagement_rate'] !== null ? number_format($summary['engagement_rate'], 2).'%' : 'N/A' }}
            </p>
        </div>
    </div>

    <!-- A. Performance Overview + B. Platform Distribution -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">
        <div class="xl:col-span-2 bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Ringkasan Performa</h2>
                    <p class="text-xs text-slate-500">Pertumbuhan tayangan, suka, dan tingkat keterlibatan (engagement rate) dari snapshot metrik.</p>
                </div>
                <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-medium">
                    @foreach(['daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'yearly' => 'Tahunan'] as $key => $label)
                        <a href="{{ route('dashboard', ['granularity' => $key, 'top_by' => $topBy]) }}"
                           class="px-3 py-1.5 rounded-lg transition {{ $granularity === $key ? 'bg-white text-blue-600 shadow-2xs font-semibold' : 'text-slate-600 hover:text-slate-900' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>
            @if(!empty($timeSeries['labels']))
                <div class="h-72">
                    <canvas id="performanceOverviewChart"></canvas>
                </div>
            @else
                <div class="h-72 flex items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50 text-sm text-slate-500">
                    Belum ada snapshot metrik untuk grafik performa.
                </div>
            @endif
        </div>

        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-5 flex flex-col justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Distribusi Platform</h2>
                <p class="text-xs text-slate-500">Perbandingan tayangan dan konten antarplatform.</p>
            </div>
            <div class="h-52 my-4">
                <canvas id="platformDistributionChart"></canvas>
            </div>
            <div class="space-y-2.5 pt-3 border-t border-slate-100">
                @foreach($platformDistribution as $item)
                    <div class="flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $item['color'] }}"></span>
                            <span class="font-medium text-slate-700">{{ $item['label'] }}</span>
                            <span class="text-slate-400">({{ $item['total_contents'] }})</span>
                        </div>
                        <span class="font-semibold text-slate-900">{{ number_format($item['total_views']) }} tayangan</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- C. Top Performing Content, D. Recent Content, E. Recent Synchronization -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <!-- Top Performing Content -->
        <div class="xl:col-span-2 bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Konten Performa Terbaik</h2>
                    <p class="text-xs text-slate-500">Daftar konten dengan performa terbaik berdasarkan metrik terbaru.</p>
                </div>
                <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-medium">
                    @foreach(['views' => 'Tayangan', 'likes' => 'Suka', 'engagement_rate' => 'Engagement'] as $sortKey => $sortLabel)
                        <a href="{{ route('dashboard', ['granularity' => $granularity, 'top_by' => $sortKey]) }}"
                           class="px-2.5 py-1 rounded-lg transition {{ $topBy === $sortKey ? 'bg-white text-blue-600 shadow-2xs font-semibold' : 'text-slate-600 hover:text-slate-900' }}">
                            {{ $sortLabel }}
                        </a>
                    @endforeach
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500 border-b border-slate-200/80">
                        <tr>
                            <th class="px-5 py-3">Konten</th>
                            <th class="px-5 py-3">Platform</th>
                            <th class="px-5 py-3 text-right">Tayangan</th>
                            <th class="px-5 py-3 text-right">Suka</th>
                            <th class="px-5 py-3 text-right">ER</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($topContents as $row)
                            @php($c = $row['content'])
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 max-w-xs">
                                    <a href="{{ route('contents.show', $c) }}" class="font-medium text-slate-900 hover:text-blue-600 block truncate">
                                        {{ $c->title }}
                                    </a>
                                    <span class="text-xs text-slate-400">{{ $c->campaign?->name ?? 'Tanpa Kampanye' }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset {{ $c->platform->badgeClasses() }}">
                                        {{ $c->platform->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right font-medium">{{ number_format($row['views']) }}</td>
                                <td class="px-5 py-3 text-right font-medium">{{ number_format($row['likes']) }}</td>
                                <td class="px-5 py-3 text-right font-semibold text-blue-600">
                                    {{ $row['engagement_rate'] !== null ? number_format($row['engagement_rate'], 2).'%' : 'N/A' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">Belum ada data konten.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Content + Recent Synchronization -->
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200/80 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900">Konten Terbaru</h2>
                    <a href="{{ route('contents.index') }}" class="text-xs font-medium text-blue-600 hover:underline">Semua</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($recentContents as $content)
                        <a href="{{ route('contents.show', $content) }}" class="block px-5 py-3 hover:bg-slate-50 transition">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-semibold text-slate-900 truncate">{{ $content->title }}</p>
                                <span class="text-[11px] font-medium text-slate-500 shrink-0">{{ $content->platform->label() }}</span>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-0.5">Ditambahkan {{ $content->created_at?->diffForHumans() }}</p>
                        </a>
                    @empty
                        <div class="px-5 py-6 text-center text-xs text-slate-500">Belum ada konten terbaru.</div>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200/80 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900">Sinkronisasi Terakhir</h2>
                    <a href="{{ route('sync-logs.index') }}" class="text-xs font-medium text-blue-600 hover:underline">Log</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($recentSyncLogs as $log)
                        <div class="px-5 py-3 flex items-center justify-between gap-3 text-xs">
                            <div class="min-w-0">
                                <p class="font-medium text-slate-900 truncate">
                                    {{ $log->content?->title ?? ($log->socialAccount?->account_name ?? 'Sistem') }}
                                </p>
                                <p class="text-[11px] text-slate-400">{{ $log->synced_at?->diffForHumans() }}</p>
                            </div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium ring-1 ring-inset shrink-0 {{ $log->status->badgeClasses() }}">
                                {{ $log->status->label() }}
                            </span>
                        </div>
                    @empty
                        <div class="px-5 py-6 text-center text-xs text-slate-500">Belum ada riwayat sinkronisasi.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
const initDashboardCharts = () => {
    if (typeof window.Chart === 'undefined') return false;

    let initialized = false;
    const overviewCtx = document.getElementById('performanceOverviewChart');
    if (overviewCtx) {
        const ts = @json($timeSeries);
        new window.Chart(overviewCtx, {
            type: 'line',
            data: {
                labels: ts.labels,
                datasets: [
                    { label: 'Tayangan', data: ts.views, borderColor: '#2563EB', backgroundColor: 'rgba(37,99,235,0.08)', fill: true, tension: 0.35, yAxisID: 'y' },
                    { label: 'Suka', data: ts.likes, borderColor: '#10B981', fill: false, tension: 0.35, yAxisID: 'y' },
                    { label: 'Engagement Rate (%)', data: ts.engagement_rate, borderColor: '#F59E0B', borderDash: [5, 4], fill: false, tension: 0.35, yAxisID: 'y1' }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { position: 'bottom' } },
                scales: {
                    y: { beginAtZero: true, position: 'left' },
                    y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { callback: (v) => v + '%' } }
                }
            }
        });
        initialized = true;
    }

    const platformCtx = document.getElementById('platformDistributionChart');
    if (platformCtx) {
        const dist = @json($platformDistribution->values());
        new window.Chart(platformCtx, {
            type: 'doughnut',
            data: {
                labels: dist.map(d => d.label),
                datasets: [{
                    data: dist.map(d => d.total_views),
                    backgroundColor: dist.map(d => d.color),
                    borderWidth: 2,
                    borderColor: '#FFFFFF'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: { legend: { display: false } }
            }
        });
        initialized = true;
    }

    return initialized;
};

const startDashboardCharts = (attempt = 0) => {
    if (initDashboardCharts() || attempt >= 20) return;
    window.setTimeout(() => startDashboardCharts(attempt + 1), 50);
};

document.addEventListener('DOMContentLoaded', () => startDashboardCharts());
</script>
@endpush
