@extends('layouts.app')

@section('title', 'Sync Monitoring')

@section('page-header')
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Sync & Error Monitoring</h1>
        <p class="mt-1 text-sm text-slate-500">Riwayat sinkronisasi otomatis, pemeriksaan token, dan pemantauan error API.</p>
    </div>
@endsection

@section('content')
    <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-4 mb-6">
        <form method="GET" action="{{ route('sync-logs.index') }}" class="flex flex-col sm:flex-row gap-3">
            <select name="status" class="px-3.5 py-2 text-sm border border-slate-200 rounded-xl bg-white focus:outline-none focus:border-blue-600">
                <option value="">Semua Status</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <select name="trigger_type" class="px-3.5 py-2 text-sm border border-slate-200 rounded-xl bg-white focus:outline-none focus:border-blue-600">
                <option value="">Semua Trigger</option>
                <option value="manual" @selected(request('trigger_type') === 'manual')>Manual</option>
                <option value="scheduled" @selected(request('trigger_type') === 'scheduled')>Scheduled</option>
                <option value="initial" @selected(request('trigger_type') === 'initial')>Initial</option>
                <option value="token_check" @selected(request('trigger_type') === 'token_check')>Token Check</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                Filter
            </button>
        </form>
    </div>

    <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 border-b border-slate-200/80">
                    <tr>
                        <th class="px-5 py-3.5">Waktu</th>
                        <th class="px-5 py-3.5">Konten / Akun</th>
                        <th class="px-5 py-3.5">Trigger</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Detail Error / Pesan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 text-xs text-slate-500 whitespace-nowrap">
                                {{ $log->synced_at?->format('d M Y H:i:s') }}
                            </td>
                            <td class="px-5 py-3">
                                @if($log->content)
                                    <a href="{{ route('contents.show', $log->content) }}" class="font-medium text-slate-900 hover:text-blue-600">
                                        {{ $log->content->title }}
                                    </a>
                                    <p class="text-xs text-slate-400">{{ $log->content->platform->label() }}</p>
                                @elseif($log->socialAccount)
                                    <span class="font-medium text-slate-900">{{ $log->socialAccount->account_name }}</span>
                                    <p class="text-xs text-slate-400">{{ $log->socialAccount->platform->label() }}</p>
                                @else
                                    <span class="text-slate-500">System</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-xs uppercase text-slate-500">{{ $log->trigger_type }}</td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset {{ $log->status->badgeClasses() }}">
                                    {{ $log->status->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-600 max-w-md">
                                @if($log->error_code)
                                    <span class="font-mono text-[11px] text-slate-400 mr-1">[{{ $log->error_code }}]</span>
                                @endif
                                {{ $log->error_message ?: 'Sinkronisasi berhasil.' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada log sinkronisasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-200/80">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
