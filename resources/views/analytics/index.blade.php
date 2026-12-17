@extends('layouts.app')

@section('title', 'Analytics')

@section('page-header')
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Performance Analytics</h1>
        <p class="mt-1 text-sm text-slate-500">Analisis mendalam lintas platform, campaign, konten, dan tren waktu.</p>
    </div>
    <a href="{{ route('reports.index', array_filter($filters)) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-xs transition">
        <i data-lucide="file-text" class="w-4 h-4"></i>
        <span>Buat Laporan dari Filter</span>
    </a>
@endsection

@section('content')
    <!-- Analytics Filters -->
    <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4 mb-6">
        <form method="GET" action="{{ route('analytics.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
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
            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Konten Spesifik</label>
                <select name="content_id" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl bg-white">
                    <option value="">Semua Konten</option>
                    @foreach($allContents as $c)
                        <option value="{{ $c->id }}" @selected((string) $filters['content_id'] === (string) $c->id)>
                            [{{ $c->platform->label() }}] {{ \Illuminate\Support\Str::limit($c->title, 35) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <input type="hidden" name="granularity" value="{{ $granularity }}">
                <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800">Terapkan</button>
                <a href="{{ route('analytics.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-600 hover:bg-slate-50">Reset</a>
            </div>
        </form>
    </div>

    <!-- Total Performance Summary + Transparent Engagement Formula -->
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-4 mb-6">
        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4">
            <p class="text-xs text-slate-500">Konten</p>
            <p class="mt-1 text-xl font-semibold">{{ number_format($summary['total_contents']) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4">
            <p class="text-xs text-slate-500">Total Views</p>
            <p class="mt-1 text-xl font-semibold">{{ number_format($summary['total_views']) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4">
            <p class="text-xs text-slate-500">Total Likes</p>
            <p class="mt-1 text-xl font-semibold">{{ number_format($summary['total_likes']) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4">
            <p class="text-xs text-slate-500">Total Comments</p>
            <p class="mt-1 text-xl font-semibold">{{ number_format($summary['total_comments']) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4">
            <p class="text-xs text-slate-500">Total Shares</p>
            <p class="mt-1 text-xl font-semibold">{{ number_format($summary['total_shares']) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4">
            <p class="text-xs text-slate-500">Engagement Rate</p>
            <p class="mt-1 text-xl font-semibold text-blue-600">
                {{ $summary['engagement_rate'] !== null ? number_format($summary['engagement_rate'], 2).'%' : 'N/A' }}
            </p>
        </div>
    </div>

    <!-- Time Series & Platform Comparison Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-5">
            <div class="flex items-center justify-between gap-2 mb-4">
                <h2 class="text-base font-semibold text-slate-900">Tren Performa ({{ ucfirst($granularity) }})</h2>
                <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-medium">
                    @foreach(['daily' => 'Harian', 'monthly' => 'Bulanan', 'yearly' => 'Tahunan'] as $gKey => $gLabel)
                        <a href="{{ route('analytics.index', array_merge(array_filter($filters), ['granularity' => $gKey])) }}"
                           class="px-2.5 py-1 rounded-lg {{ $granularity === $gKey ? 'bg-white text-blue-600 shadow-2xs font-semibold' : 'text-slate-600' }}">
                            {{ $gLabel }}
                        </a>
                    @endforeach
                </div>
            </div>
            <div class="h-72">
                <canvas id="analyticsTimeChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-5">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Perbandingan Antarplatform</h2>
            <div class="h-72">
                <canvas id="analyticsPlatformChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Campaign Performance & Top Performing Content -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200/80">
                <h2 class="text-base font-semibold text-slate-900">Performa per Campaign</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 font-semibold text-slate-500 uppercase border-b border-slate-200/80">
                        <tr>
                            <th class="px-4 py-3">Campaign</th>
                            <th class="px-4 py-3 text-right">Konten</th>
                            <th class="px-4 py-3 text-right">Views</th>
                            <th class="px-4 py-3 text-right">Likes</th>
                            <th class="px-4 py-3 text-right">ER</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($campaignPerformance as $row)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">
                                    <a href="{{ route('campaigns.show', $row['campaign']) }}" class="hover:text-blue-600">{{ $row['campaign']->name }}</a>
                                </td>
                                <td class="px-4 py-3 text-right">{{ number_format($row['total_contents']) }}</td>
                                <td class="px-4 py-3 text-right font-medium">{{ number_format($row['total_views']) }}</td>
                                <td class="px-4 py-3 text-right">{{ number_format($row['total_likes']) }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-blue-600">
                                    {{ $row['engagement_rate'] !== null ? number_format($row['engagement_rate'], 2).'%' : 'N/A' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada data campaign.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200/80">
                <h2 class="text-base font-semibold text-slate-900">Engagement Analysis & Rumus Metrik</h2>
            </div>
            <div class="p-5 space-y-4 text-xs text-slate-600">
                <div class="rounded-xl bg-blue-50/70 border border-blue-100 p-4">
                    <p class="font-semibold text-blue-900">Rumus Engagement Rate (ER)</p>
                    <p class="mt-1 font-mono text-blue-800">ER = ((Likes + Comments + Shares) / Views) × 100%</p>
                    <p class="mt-2 text-blue-700">
                        Jika jumlah Views tidak tersedia atau bernilai 0, ER ditampilkan sebagai <strong>N/A</strong> dan tidak dihitung untuk mencegah distorsi statistik.
                        Total performa dihitung dari <strong>snapshot terbaru</strong> masing-masing konten.
                    </p>
                </div>

                <div>
                    <p class="font-semibold text-slate-900 mb-2">Ketersediaan Metrik per Platform API</p>
                    <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                        @foreach($platforms as $platform)
                            @php($mappings = $metricMappings->get($platform->value, collect()))
                            <div class="border border-slate-100 rounded-xl p-2.5">
                                <span class="font-semibold text-slate-800">{{ $platform->label() }}:</span>
                                <span class="text-slate-500">
                                    {{ $mappings->where('is_available', true)->pluck('display_name')->implode(', ') ?: 'Terstandardisasi' }}
                                </span>
                                @if($mappings->where('is_available', false)->isNotEmpty())
                                    <p class="text-[11px] text-amber-700 mt-0.5">
                                        Tidak tersedia publik: {{ $mappings->where('is_available', false)->pluck('display_name')->implode(', ') }}
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Content Performance Table -->
    <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200/80">
            <h2 class="text-base font-semibold text-slate-900">Detail Performa Konten</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500 border-b border-slate-200/80">
                    <tr>
                        <th class="px-5 py-3">Konten</th>
                        <th class="px-5 py-3">Platform</th>
                        <th class="px-5 py-3">Campaign</th>
                        <th class="px-5 py-3 text-right">Views</th>
                        <th class="px-5 py-3 text-right">Likes</th>
                        <th class="px-5 py-3 text-right">Comments</th>
                        <th class="px-5 py-3 text-right">Shares</th>
                        <th class="px-5 py-3 text-right">ER</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($contentPerformance as $content)
                        @php($m = $content->latestMetric)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 font-medium text-slate-900">
                                <a href="{{ route('contents.show', $content) }}" class="hover:text-blue-600">{{ $content->title }}</a>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset {{ $content->platform->badgeClasses() }}">
                                    {{ $content->platform->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-500">{{ $content->campaign?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-right">{{ $m?->views !== null ? number_format($m->views) : 'N/A' }}</td>
                            <td class="px-5 py-3 text-right">{{ $m?->likes !== null ? number_format($m->likes) : 'N/A' }}</td>
                            <td class="px-5 py-3 text-right">{{ $m?->comments !== null ? number_format($m->comments) : 'N/A' }}</td>
                            <td class="px-5 py-3 text-right">{{ $m?->shares !== null ? number_format($m->shares) : 'N/A' }}</td>
                            <td class="px-5 py-3 text-right font-semibold text-blue-600">
                                @php($er = $m?->engagementRate())
                                {{ $er !== null ? number_format($er, 2).'%' : 'N/A' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-8 text-center text-slate-500">Tidak ada konten yang cocok dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($contentPerformance->hasPages())
            <div class="px-5 py-3 border-t border-slate-200/80">{{ $contentPerformance->links() }}</div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof window.Chart === 'undefined') return;

    const timeCtx = document.getElementById('analyticsTimeChart');
    if (timeCtx) {
        const ts = @json($timeSeries);
        new window.Chart(timeCtx, {
            type: 'line',
            data: {
                labels: ts.labels,
                datasets: [
                    { label: 'Views', data: ts.views, borderColor: '#2563EB', backgroundColor: 'rgba(37,99,235,0.08)', fill: true, tension: 0.3 },
                    { label: 'Likes', data: ts.likes, borderColor: '#10B981', tension: 0.3 },
                    { label: 'Comments', data: ts.comments, borderColor: '#F59E0B', tension: 0.3 }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }

    const platCtx = document.getElementById('analyticsPlatformChart');
    if (platCtx) {
        const comp = @json($platformComparison->values());
        new window.Chart(platCtx, {
            type: 'bar',
            data: {
                labels: comp.map(c => c.label),
                datasets: [
                    { label: 'Views', data: comp.map(c => c.total_views), backgroundColor: '#2563EB', borderRadius: 6 },
                    { label: 'Likes', data: comp.map(c => c.total_likes), backgroundColor: '#10B981', borderRadius: 6 },
                    { label: 'Comments', data: comp.map(c => c.total_comments), backgroundColor: '#F59E0B', borderRadius: 6 }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }
});
</script>
@endpush
