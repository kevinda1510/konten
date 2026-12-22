@extends('layouts.app')

@section('title', 'Social Accounts')

@section('page-header')
    <div class="flex items-start justify-between gap-4 w-full">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Social Media Accounts</h1>
            <p class="mt-1 text-sm text-slate-500">Hubungkan akun resmi perusahaan melalui OAuth untuk sinkronisasi statistik otomatis.</p>
        </div>
        <a href="{{ route('dashboard') }}"
           class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 text-sm font-medium text-slate-700 hover:bg-slate-50 shrink-0">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali ke Dasbor</span>
        </a>
    </div>
@endsection

@section('content')
    @if($oauthPending)
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">
            <div class="flex items-start gap-2 text-sm text-amber-800">
                <i data-lucide="info" class="w-4 h-4 mt-0.5 shrink-0"></i>
                <span>Proses koneksi OAuth belum selesai. Anda dapat melanjutkan atau membatalkannya.</span>
            </div>
            <form method="POST" action="{{ route('social-accounts.cancel-oauth') }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg border border-amber-300 bg-white text-xs font-semibold text-amber-800 hover:bg-amber-100">
                    Batalkan proses koneksi
                </button>
            </form>
        </div>
    @endif

    <!-- Platform Integration Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">
        @foreach($platformStatuses as $item)
            @php
                /** @var \App\Enums\Platform $platform */
                $platform = $item['platform'];
                $configured = $item['configured'];
                $missingKeys = $item['missing_keys'];
                $connectedCount = $item['accounts']->where('status', \App\Enums\SocialAccountStatus::Connected)->count();
            @endphp
            <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold ring-1 ring-inset {{ $platform->badgeClasses() }}">
                            {{ $platform->label() }}
                        </span>
                        @if($configured)
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-emerald-700">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                Configured
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-slate-500">
                                <span class="w-2 h-2 rounded-full bg-slate-300"></span>
                                Not Configured
                            </span>
                        @endif
                    </div>

                    <p class="mt-3 text-sm font-semibold text-slate-900">
                        {{ $connectedCount }} akun aktif terhubung
                    </p>

                    @if(!$configured || !empty($missingKeys))
                        <div class="mt-2 rounded-xl bg-slate-50 border border-slate-200/80 p-2.5">
                            <p class="text-[11px] font-medium text-slate-600">Variabel `.env` yang belum diisi:</p>
                            <p class="mt-1 text-[11px] font-mono text-slate-500 break-all">
                                {{ implode(', ', $missingKeys) }}
                            </p>
                        </div>
                    @endif
                </div>

                <div class="mt-5 pt-4 border-t border-slate-100">
                    @if($configured)
                        <a href="{{ route('social-accounts.redirect', $platform->value) }}"
                           class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition">
                            <i data-lucide="link-2" class="w-3.5 h-3.5"></i>
                            <span>Hubungkan {{ $platform->label() }}</span>
                        </a>
                        @if($platform === \App\Enums\Platform::TikTok)
                            <details class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                                <summary class="cursor-pointer text-xs font-semibold text-slate-700">Hubungkan Manual</summary>
                                <form method="POST" action="{{ route('social-accounts.manual', $platform->value) }}" class="mt-3 space-y-3">
                                    @csrf
                                    <div>
                                        <label for="tiktok_access_token" class="block text-[11px] font-medium text-slate-600">Access Token</label>
                                        <input id="tiktok_access_token" name="access_token" type="password" required autocomplete="off"
                                               class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                    </div>
                                    <div>
                                        <label for="tiktok_refresh_token" class="block text-[11px] font-medium text-slate-600">Refresh Token</label>
                                        <input id="tiktok_refresh_token" name="refresh_token" type="password" required autocomplete="off"
                                               class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                    </div>
                                    <div>
                                        <label for="tiktok_expires_in" class="block text-[11px] font-medium text-slate-600">Waktu berlaku access token (detik)</label>
                                        <input id="tiktok_expires_in" name="expires_in" type="number" min="60" value="86400"
                                               class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                    </div>
                                    <button type="submit" class="w-full rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                                        Simpan & Validasi Token
                                    </button>
                                </form>
                            </details>
                        @endif
                    @else
                        <button type="button" disabled
                                class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-slate-100 text-slate-400 text-xs font-semibold cursor-not-allowed">
                            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                            <span>Not Configured</span>
                        </button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <!-- Connected Accounts Table -->
    <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 flex items-center justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar Akun Media Sosial</h2>
                <p class="text-xs text-slate-500 mt-0.5">Token OAuth disimpan terenkripsi di server dan tidak pernah dikirim ke browser.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 border-b border-slate-200/80">
                    <tr>
                        <th class="px-5 py-3.5">Platform</th>
                        <th class="px-5 py-3.5">Nama Akun</th>
                        <th class="px-5 py-3.5">Status Koneksi</th>
                        <th class="px-5 py-3.5">Status Token</th>
                        <th class="px-5 py-3.5">Catatan</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($accounts as $account)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset {{ $account->platform->badgeClasses() }}">
                                    {{ $account->platform->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-900">{{ $account->account_name }}</p>
                                <p class="text-xs text-slate-500">{{ $account->username ?: $account->external_account_id }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset {{ $account->status->badgeClasses() }}">
                                    {{ $account->status->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                @if(!$account->socialConnection)
                                    <span class="text-slate-400">Tidak ada token</span>
                                @elseif($account->isTokenExpired())
                                    <span class="text-red-600 font-medium">Kedaluwarsa ({{ $account->socialConnection->expires_at->format('d M Y H:i') }})</span>
                                @elseif($account->isTokenExpiringSoon())
                                    <span class="text-amber-600 font-medium">Segera berakhir ({{ $account->socialConnection->expires_at->diffForHumans() }})</span>
                                @elseif($account->socialConnection->expires_at)
                                    <span class="text-emerald-700">Aktif s.d. {{ $account->socialConnection->expires_at->format('d M Y') }}</span>
                                @else
                                    <span class="text-emerald-700">Aktif (Long-lived / Page Token)</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-500 max-w-xs">
                                {{ $account->last_error ?: 'Normal' }}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-2">
                                    @if($account->socialConnection && $account->status !== \App\Enums\SocialAccountStatus::Disconnected)
                                        <form method="POST" action="{{ route('social-accounts.refresh', $account) }}">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                                Refresh Token
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('social-accounts.disconnect', $account) }}" onsubmit="return confirm('Putuskan koneksi akun ini?')">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-red-200 text-xs font-medium text-red-600 hover:bg-red-50">
                                                Disconnect
                                            </button>
                                        </form>
                                    @else
                                        <a href="{{ route('social-accounts.redirect', $account->platform->value) }}"
                                           class="px-2.5 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-medium hover:bg-blue-700">
                                            Reconnect
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-500">
                                Belum ada akun media sosial yang terhubung.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
