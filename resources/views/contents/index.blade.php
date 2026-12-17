@extends('layouts.app')

@section('title', 'Content Management')

@section('page-header')
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Content Management</h1>
        <p class="mt-1 text-sm text-slate-500">Kelola tautan konten promosi, deteksi platform otomatis, dan pantau status sinkronisasi API.</p>
    </div>
    <a href="{{ route('contents.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-xs transition">
        <i data-lucide="plus" class="w-4 h-4"></i>
        <span>Tambah Konten</span>
    </a>
@endsection

@section('content')
    <!-- Filters -->
    <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4 mb-6">
        <form method="GET" action="{{ route('contents.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul, URL, ID..."
                   class="lg:col-span-2 px-3.5 py-2 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-600">

            <select name="platform" class="px-3 py-2 text-sm border border-slate-200 rounded-xl bg-white focus:outline-none focus:border-blue-600">
                <option value="">Semua Platform</option>
                @foreach($platforms as $platform)
                    <option value="{{ $platform->value }}" @selected(request('platform') === $platform->value)>{{ $platform->label() }}</option>
                @endforeach
            </select>

            <select name="campaign_id" class="px-3 py-2 text-sm border border-slate-200 rounded-xl bg-white focus:outline-none focus:border-blue-600">
                <option value="">Semua Campaign</option>
                @foreach($campaigns as $campaign)
                    <option value="{{ $campaign->id }}" @selected((string) request('campaign_id') === (string) $campaign->id)>{{ $campaign->name }}</option>
                @endforeach
            </select>

            <select name="sync_status" class="px-3 py-2 text-sm border border-slate-200 rounded-xl bg-white focus:outline-none focus:border-blue-600">
                <option value="">Semua Status</option>
                @foreach($syncStatuses as $status)
                    <option value="{{ $status->value }}" @selected(request('sync_status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>

            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                    Filter
                </button>
                <a href="{{ route('contents.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            </div>

            <div class="sm:col-span-2 lg:col-span-3 flex items-center gap-2">
                <label class="text-xs text-slate-500 whitespace-nowrap">Tanggal Publish:</label>
                <input type="date" name="start_date" value="{{ request('start_date') }}" class="w-full px-3 py-1.5 text-xs border border-slate-200 rounded-xl">
                <span class="text-xs text-slate-400">s.d.</span>
                <input type="date" name="end_date" value="{{ request('end_date') }}" class="w-full px-3 py-1.5 text-xs border border-slate-200 rounded-xl">
            </div>
        </form>
    </div>

    <!-- Contents Table -->
    <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 border-b border-slate-200/80">
                    <tr>
                        <th class="px-5 py-3.5">Konten</th>
                        <th class="px-5 py-3.5">Platform</th>
                        <th class="px-5 py-3.5">Campaign</th>
                        <th class="px-5 py-3.5 text-right">Views</th>
                        <th class="px-5 py-3.5 text-right">Likes</th>
                        <th class="px-5 py-3.5 text-right">ER</th>
                        <th class="px-5 py-3.5">Status Sync</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($contents as $content)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 max-w-xs">
                                <a href="{{ route('contents.show', $content) }}" class="font-medium text-slate-900 hover:text-blue-600 block truncate">
                                    {{ $content->title }}
                                </a>
                                <p class="text-xs text-slate-400 truncate">{{ $content->external_id ? 'ID: '.$content->external_id : $content->post_url }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset {{ $content->platform->badgeClasses() }}">
                                    {{ $content->platform->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">
                                {{ $content->campaign?->name ?? '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-medium text-slate-900">
                                {{ $content->latestMetric?->views !== null ? number_format($content->latestMetric->views) : '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-medium text-slate-900">
                                {{ $content->latestMetric?->likes !== null ? number_format($content->latestMetric->likes) : '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-medium text-blue-600">
                                @php($er = $content->latestMetric?->engagementRate())
                                {{ $er !== null ? number_format($er, 2).'%' : 'N/A' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset {{ $content->sync_status->badgeClasses() }}" title="{{ $content->sync_error }}">
                                    {{ $content->sync_status->label() }}
                                </span>
                                @if($content->sync_error)
                                    <p class="mt-1 max-w-48 text-[11px] text-slate-500">{{ $content->sync_error }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('contents.show', $content) }}" class="p-1.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-blue-600" title="Detail">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </a>
                                    @can('update', $content)
                                        <a href="{{ route('contents.edit', $content) }}" class="p-1.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-blue-600" title="Edit">
                                            <i data-lucide="pencil" class="w-4 h-4"></i>
                                        </a>
                                    @endcan
                                    @can('delete', $content)
                                        <form method="POST" action="{{ route('contents.destroy', $content) }}" onsubmit="return confirm('Hapus konten ini beserta riwayat metriknya?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 rounded-lg text-slate-600 hover:bg-red-50 hover:text-red-600" title="Hapus">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-slate-500">
                                Belum ada konten yang terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($contents->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-200/80">
                {{ $contents->links() }}
            </div>
        @endif
    </div>
@endsection
