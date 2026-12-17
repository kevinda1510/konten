@extends('layouts.app')

@section('title', $campaign->name)

@section('page-header')
    <div>
        <a href="{{ route('campaigns.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-blue-600 mb-2">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
            <span>Kembali ke Campaigns</span>
        </a>
        <div class="flex items-center gap-3">
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $campaign->name }}</h1>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset {{ $campaign->status->badgeClasses() }}">
                {{ $campaign->status->label() }}
            </span>
        </div>
        <p class="mt-1 text-sm text-slate-500">{{ $campaign->description ?: 'Tidak ada deskripsi.' }}</p>
    </div>

    <div class="flex items-center gap-2">
        @can('update', $campaign)
            <a href="{{ route('campaigns.edit', $campaign) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">
                <i data-lucide="pencil" class="w-4 h-4"></i>
                <span>Edit</span>
            </a>
        @endcan
        @can('delete', $campaign)
            <form method="POST" action="{{ route('campaigns.destroy', $campaign) }}" onsubmit="return confirm('Hapus campaign ini? Konten terkait tidak akan dihapus.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-red-200 bg-white text-sm font-medium text-red-600 hover:bg-red-50">
                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                    <span>Hapus</span>
                </button>
            </form>
        @endcan
    </div>
@endsection

@section('content')
    <!-- Campaign KPIs -->
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-4 mb-6">
        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4">
            <p class="text-xs text-slate-500">Total Konten</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($summary['total_contents']) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4">
            <p class="text-xs text-slate-500">Total Views</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($summary['total_views']) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4">
            <p class="text-xs text-slate-500">Total Likes</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($summary['total_likes']) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4">
            <p class="text-xs text-slate-500">Total Comments</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($summary['total_comments']) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4">
            <p class="text-xs text-slate-500">Total Shares</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($summary['total_shares']) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4">
            <p class="text-xs text-slate-500">Engagement Rate</p>
            <p class="mt-1 text-xl font-semibold text-blue-600">
                {{ $summary['engagement_rate'] !== null ? number_format($summary['engagement_rate'], 2).'%' : 'N/A' }}
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-5">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Tren Performa Campaign</h2>
            <div class="h-64">
                <canvas id="campaignTrendChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-5">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Distribusi Platform</h2>
            <div class="space-y-3">
                @foreach($platformComparison as $item)
                    <div class="flex items-center justify-between text-sm py-2 border-b border-slate-100 last:border-0">
                        <div>
                            <p class="font-medium text-slate-900">{{ $item['label'] }}</p>
                            <p class="text-xs text-slate-500">{{ $item['total_contents'] }} konten</p>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold text-slate-900">{{ number_format($item['total_views']) }} views</p>
                            <p class="text-xs text-blue-600">{{ $item['engagement_rate'] !== null ? number_format($item['engagement_rate'], 2).'%' : 'N/A' }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Campaign Contents Table -->
    <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200/80 flex items-center justify-between">
            <h2 class="text-base font-semibold text-slate-900">Konten dalam Campaign</h2>
            <a href="{{ route('contents.create', ['campaign_id' => $campaign->id]) }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">
                + Tambah Konten ke Campaign
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 border-b border-slate-200/80">
                    <tr>
                        <th class="px-5 py-3">Konten</th>
                        <th class="px-5 py-3">Platform</th>
                        <th class="px-5 py-3 text-right">Views</th>
                        <th class="px-5 py-3 text-right">Likes</th>
                        <th class="px-5 py-3 text-right">ER</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($contents as $content)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3">
                                <a href="{{ route('contents.show', $content) }}" class="font-medium text-slate-900 hover:text-blue-600">{{ $content->title }}</a>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset {{ $content->platform->badgeClasses() }}">
                                    {{ $content->platform->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right font-medium">{{ $content->latestMetric?->views !== null ? number_format($content->latestMetric->views) : '—' }}</td>
                            <td class="px-5 py-3 text-right font-medium">{{ $content->latestMetric?->likes !== null ? number_format($content->latestMetric->likes) : '—' }}</td>
                            <td class="px-5 py-3 text-right text-blue-600 font-medium">
                                @php($er = $content->latestMetric?->engagementRate())
                                {{ $er !== null ? number_format($er, 2).'%' : 'N/A' }}
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset {{ $content->sync_status->badgeClasses() }}">
                                    {{ $content->sync_status->label() }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500">Belum ada konten pada campaign ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($contents->hasPages())
            <div class="px-5 py-3 border-t border-slate-200/80">{{ $contents->links() }}</div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('campaignTrendChart');
    if (!ctx || typeof window.Chart === 'undefined') return;
    const series = @json($timeSeries);
    new window.Chart(ctx, {
        type: 'line',
        data: {
            labels: series.labels,
            datasets: [
                { label: 'Views', data: series.views, borderColor: '#2563EB', backgroundColor: 'rgba(37,99,235,0.08)', fill: true, tension: 0.3 },
                { label: 'Likes', data: series.likes, borderColor: '#10B981', backgroundColor: 'rgba(16,185,129,0.08)', fill: false, tension: 0.3 }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
});
</script>
@endpush
