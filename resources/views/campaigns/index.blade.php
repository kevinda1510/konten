@extends('layouts.app')

@section('title', 'Campaign Management')

@section('page-header')
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Campaign Management</h1>
        <p class="mt-1 text-sm text-slate-500">Kelola kampanye promosi dan pantau total performa konten per campaign.</p>
    </div>
    @can('create', \App\Models\Campaign::class)
        <a href="{{ route('campaigns.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-xs transition">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Buat Campaign</span>
        </a>
    @endcan
@endsection

@section('content')
    <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4 mb-6">
        <form method="GET" action="{{ route('campaigns.index') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau deskripsi campaign..."
                   class="flex-1 px-3.5 py-2 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-600">
            <select name="status" class="px-3.5 py-2 text-sm border border-slate-200 rounded-xl bg-white focus:outline-none focus:border-blue-600">
                <option value="">Semua Status</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                Filter
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @forelse($campaigns as $campaign)
            @php
                $perf = $performanceByCampaign->get($campaign->id);
            @endphp
            <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <a href="{{ route('campaigns.show', $campaign) }}" class="text-base font-semibold text-slate-900 hover:text-blue-600">
                            {{ $campaign->name }}
                        </a>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset {{ $campaign->status->badgeClasses() }} shrink-0">
                            {{ $campaign->status->label() }}
                        </span>
                    </div>

                    <p class="mt-2 text-xs text-slate-500 line-clamp-2">
                        {{ $campaign->description ?: 'Tidak ada deskripsi.' }}
                    </p>

                    <div class="mt-3 flex items-center gap-2 text-xs text-slate-500">
                        <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400"></i>
                        <span>
                            {{ $campaign->start_date?->format('d M Y') ?? '—' }} s.d. {{ $campaign->end_date?->format('d M Y') ?? '—' }}
                        </span>
                    </div>

                    <div class="mt-4 pt-4 border-t border-slate-100 grid grid-cols-3 gap-2 text-center">
                        <div class="bg-slate-50 rounded-xl p-2">
                            <p class="text-[11px] text-slate-500">Konten</p>
                            <p class="text-sm font-semibold text-slate-900">{{ number_format($perf['total_contents'] ?? 0) }}</p>
                        </div>
                        <div class="bg-slate-50 rounded-xl p-2">
                            <p class="text-[11px] text-slate-500">Views</p>
                            <p class="text-sm font-semibold text-slate-900">{{ number_format($perf['total_views'] ?? 0) }}</p>
                        </div>
                        <div class="bg-slate-50 rounded-xl p-2">
                            <p class="text-[11px] text-slate-500">Avg ER</p>
                            <p class="text-sm font-semibold text-blue-600">
                                {{ isset($perf['engagement_rate']) && $perf['engagement_rate'] !== null ? number_format($perf['engagement_rate'], 2).'%' : 'N/A' }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="text-slate-400">Oleh {{ $campaign->creator?->name ?? 'System' }}</span>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('campaigns.show', $campaign) }}" class="font-semibold text-blue-600 hover:text-blue-700">Detail</a>
                        @can('update', $campaign)
                            <a href="{{ route('campaigns.edit', $campaign) }}" class="font-medium text-slate-600 hover:text-slate-900">Edit</a>
                        @endcan
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-10 text-center text-sm text-slate-500">
                Belum ada campaign yang dibuat.
            </div>
        @endforelse
    </div>

    @if($campaigns->hasPages())
        <div class="mt-6">
            {{ $campaigns->links() }}
        </div>
    @endif
@endsection
