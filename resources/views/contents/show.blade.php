@extends('layouts.app')

@section('title', $content->title)

@section('page-header')
    <div class="min-w-0">
        <a href="{{ route('contents.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-blue-600 mb-2">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
            <span>Kembali ke Content Management</span>
        </a>
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset {{ $content->platform->badgeClasses() }}">
                {{ $content->platform->label() }}
            </span>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900 truncate">{{ $content->title }}</h1>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset {{ $content->sync_status->badgeClasses() }}">
                {{ $content->sync_status->label() }}
            </span>
        </div>
        <div class="mt-1 flex flex-wrap items-center gap-4 text-xs text-slate-500">
            <a href="{{ $content->post_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-blue-600 hover:underline">
                <span>Buka tautan asli</span>
                <i data-lucide="external-link" class="w-3 h-3"></i>
            </a>
            <span>Campaign: <strong>{{ $content->campaign?->name ?? '—' }}</strong></span>
            <span>Terakhir sync: <strong>{{ $content->last_synced_at?->diffForHumans() ?? 'Belum pernah' }}</strong></span>
        </div>
    </div>

    <div class="flex items-center gap-2 shrink-0">
        @can('sync', $content)
            <form method="POST" action="{{ route('contents.sync', $content) }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    <span>Sync Sekarang</span>
                </button>
            </form>
        @endcan
        @can('update', $content)
            <a href="{{ route('contents.edit', $content) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">
                <i data-lucide="pencil" class="w-4 h-4"></i>
                <span>Edit</span>
            </a>
        @endcan
    </div>
@endsection

@section('content')
    @if($content->sync_error && session('warning') !== $content->sync_error)
        <div class="mb-6 rounded-2xl bg-amber-50 border border-amber-200 p-4 text-sm text-amber-900 flex items-start gap-3">
            <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="font-semibold">Status Sinkronisasi: {{ $content->sync_status->label() }}</p>
                <p class="text-xs mt-1 text-amber-800">{{ $content->sync_error }}</p>
            </div>
        </div>
    @endif

    <!-- Latest Metric Cards with Growth Delta -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        @foreach(['views' => 'Views', 'likes' => 'Likes', 'comments' => 'Comments', 'shares' => 'Shares'] as $field => $label)
            @php($g = $growth[$field])
            <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4">
                <p class="text-xs text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">
                    {{ $g['current'] !== null ? number_format($g['current']) : 'N/A' }}
                </p>
                @if($g['diff'] !== null)
                    <p class="mt-1 text-xs font-medium {{ $g['diff'] >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
                        {{ $g['diff'] >= 0 ? '+' : '' }}{{ number_format($g['diff']) }}
                        @if($g['pct'] !== null)
                            ({{ $g['pct'] >= 0 ? '+' : '' }}{{ $g['pct'] }}%)
                        @endif
                        dari snapshot sebelumnya
                    </p>
                @else
                    <p class="mt-1 text-xs text-slate-400">Snapshot terbaru</p>
                @endif
            </div>
        @endforeach

        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4">
            <p class="text-xs text-slate-500">Engagement Rate</p>
            @php($er = $content->latestMetric?->engagementRate())
            <p class="mt-1 text-2xl font-semibold text-blue-600">
                {{ $er !== null ? number_format($er, 2).'%' : 'N/A' }}
            </p>
            <p class="mt-1 text-[11px] text-slate-400">((Likes+Comments+Shares)/Views) × 100%</p>
        </div>
    </div>

    <!-- Snapshot Chart & Metadata -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-5">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Perkembangan Snapshot Statistik</h2>
            <div class="h-72">
                <canvas id="snapshotHistoryChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-5 space-y-3 text-sm">
            <h2 class="text-base font-semibold text-slate-900">Informasi Konten</h2>
            <div class="pt-2 border-t border-slate-100 space-y-2.5 text-xs">
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500">External ID</span>
                    <span class="font-mono text-slate-900">{{ $content->external_id ?: '—' }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500">Akun Terhubung</span>
                    <span class="font-medium text-slate-900">{{ $content->socialAccount?->account_name ?? '—' }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500">Dipublikasikan</span>
                    <span class="text-slate-900">{{ $content->published_at?->format('d M Y H:i') ?? '—' }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500">Ditambahkan Oleh</span>
                    <span class="text-slate-900">{{ $content->user?->name ?? 'System' }}</span>
                </div>
            </div>
            @if($content->description)
                <div class="pt-3 border-t border-slate-100">
                    <p class="text-xs font-medium text-slate-500 mb-1">Deskripsi</p>
                    <p class="text-xs text-slate-700 whitespace-pre-line">{{ $content->description }}</p>
                </div>
            @endif
        </div>
    </div>

    <!-- Snapshot History & Sync Logs -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200/80">
                <h2 class="text-base font-semibold text-slate-900">Riwayat Snapshot Metrik</h2>
                <p class="text-xs text-slate-500">Total performa menggunakan snapshot terbaru, bukan penjumlahan seluruh snapshot.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 font-semibold text-slate-500 uppercase border-b border-slate-200/80">
                        <tr>
                            <th class="px-4 py-3">Waktu Rekam</th>
                            <th class="px-4 py-3 text-right">Views</th>
                            <th class="px-4 py-3 text-right">Likes</th>
                            <th class="px-4 py-3 text-right">Comments</th>
                            <th class="px-4 py-3 text-right">Shares</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($snapshots as $snap)
                            <tr>
                                <td class="px-4 py-2.5 text-slate-700">{{ $snap->recorded_at->format('d M Y H:i') }}</td>
                                <td class="px-4 py-2.5 text-right font-medium">{{ $snap->views !== null ? number_format($snap->views) : 'N/A' }}</td>
                                <td class="px-4 py-2.5 text-right font-medium">{{ $snap->likes !== null ? number_format($snap->likes) : 'N/A' }}</td>
                                <td class="px-4 py-2.5 text-right font-medium">{{ $snap->comments !== null ? number_format($snap->comments) : 'N/A' }}</td>
                                <td class="px-4 py-2.5 text-right font-medium">{{ $snap->shares !== null ? number_format($snap->shares) : 'N/A' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada snapshot metrik.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200/80">
                <h2 class="text-base font-semibold text-slate-900">Log Sinkronisasi Konten</h2>
            </div>
            <div class="divide-y divide-slate-100 max-h-96 overflow-y-auto">
                @forelse($syncLogs as $log)
                    <div class="px-5 py-3 flex items-start justify-between gap-3 text-xs">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium ring-1 ring-inset {{ $log->status->badgeClasses() }}">
                                    {{ $log->status->label() }}
                                </span>
                                <span class="text-slate-400 uppercase">{{ $log->trigger_type }}</span>
                            </div>
                            @if($log->error_message)
                                <p class="mt-1 text-slate-600">{{ $log->error_message }}</p>
                            @endif
                        </div>
                        <span class="text-slate-400 whitespace-nowrap">{{ $log->synced_at?->format('d M Y H:i') }}</span>
                    </div>
                @empty
                    <div class="px-5 py-6 text-center text-xs text-slate-500">Belum ada riwayat sinkronisasi.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('snapshotHistoryChart');
    if (!ctx || typeof window.Chart === 'undefined') return;
    const data = @json($chartData);
    new window.Chart(ctx, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: [
                { label: 'Views', data: data.views, borderColor: '#2563EB', backgroundColor: 'rgba(37,99,235,0.08)', fill: true, tension: 0.3 },
                { label: 'Likes', data: data.likes, borderColor: '#10B981', tension: 0.3 },
                { label: 'Comments', data: data.comments, borderColor: '#F59E0B', tension: 0.3 },
                { label: 'Shares', data: data.shares, borderColor: '#8B5CF6', tension: 0.3 }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
});
</script>
@endpush
