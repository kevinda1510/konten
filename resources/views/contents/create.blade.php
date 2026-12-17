@extends('layouts.app')

@section('title', 'Tambah Konten')

@section('page-header')
    <div>
        <a href="{{ route('contents.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-blue-600 mb-2">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
            <span>Kembali ke Content Management</span>
        </a>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Tambah Konten Promosi</h1>
        <p class="mt-1 text-sm text-slate-500">Masukkan URL konten dari Instagram, TikTok, YouTube, atau Facebook untuk deteksi otomatis.</p>
    </div>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-6">
            <form method="POST" action="{{ route('contents.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="post_url" class="block text-sm font-medium text-slate-700 mb-1.5">URL Konten</label>
                    <div class="flex gap-2">
                        <input id="post_url" type="url" name="post_url" value="{{ old('post_url') }}" required
                               placeholder="https://www.youtube.com/watch?v=..."
                               class="flex-1 px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                        <button type="button" id="detect-url-btn" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-700 whitespace-nowrap">
                            Deteksi URL
                        </button>
                    </div>
                    <div id="url-detection-feedback" class="hidden mt-2 rounded-xl px-3.5 py-2.5 text-xs"></div>
                </div>

                <div>
                    <label for="title" class="block text-sm font-medium text-slate-700 mb-1.5">Judul Konten</label>
                    <input id="title" type="text" name="title" value="{{ old('title') }}" required
                           placeholder="Contoh: Reels Peluncuran Produk Q4"
                           class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="platform" class="block text-sm font-medium text-slate-700 mb-1.5">Platform (Otomatis dari URL)</label>
                        <select id="platform" name="platform" class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                            <option value="">Deteksi Otomatis</option>
                            @foreach($platforms as $platform)
                                <option value="{{ $platform->value }}" @selected(old('platform') === $platform->value)>{{ $platform->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="campaign_id" class="block text-sm font-medium text-slate-700 mb-1.5">Campaign</label>
                        <select id="campaign_id" name="campaign_id" class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                            <option value="">Tanpa Campaign</option>
                            @foreach($campaigns as $campaign)
                                <option value="{{ $campaign->id }}" @selected((string) old('campaign_id', request('campaign_id')) === (string) $campaign->id)>
                                    {{ $campaign->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="social_account_id" class="block text-sm font-medium text-slate-700 mb-1.5">Akun Media Sosial (Opsional)</label>
                        <select id="social_account_id" name="social_account_id" class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                            <option value="">Pilih Otomatis Akun Terhubung</option>
                            @foreach($connectedAccounts as $account)
                                <option value="{{ $account->id }}" @selected((string) old('social_account_id') === (string) $account->id)>
                                    [{{ $account->platform->label() }}] {{ $account->account_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="published_at" class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Publikasi</label>
                        <input id="published_at" type="datetime-local" name="published_at" value="{{ old('published_at') }}"
                               class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi / Catatan</label>
                    <textarea id="description" name="description" rows="3"
                              class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">{{ old('description') }}</textarea>
                </div>

                <div class="pt-3 flex items-center gap-3">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition">
                        Simpan & Jadwalkan Sync
                    </button>
                    <a href="{{ route('contents.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Batal
                    </a>
                </div>
            </form>
        </div>

        <!-- Info Panel -->
        <div class="bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-5 h-fit space-y-4">
            <h2 class="text-sm font-semibold text-slate-900">Alur Validasi & Sinkronisasi</h2>
            <ul class="space-y-2.5 text-xs text-slate-600">
                <li class="flex gap-2">
                    <span class="font-semibold text-blue-600">1.</span>
                    <span>Sistem mendeteksi platform dan Post/Video ID secara otomatis dari URL.</span>
                </li>
                <li class="flex gap-2">
                    <span class="font-semibold text-blue-600">2.</span>
                    <span>Pencegahan duplikasi diterapkan berdasarkan kombinasi platform dan external ID.</span>
                </li>
                <li class="flex gap-2">
                    <span class="font-semibold text-blue-600">3.</span>
                    <span>Statistik hanya dapat diambil via API resmi jika kredensial & akun OAuth platform yang bersangkutan tersedia.</span>
                </li>
            </ul>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const urlInput = document.getElementById('post_url');
    const detectBtn = document.getElementById('detect-url-btn');
    const platformSelect = document.getElementById('platform');
    const feedback = document.getElementById('url-detection-feedback');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    async function runDetection() {
        const val = urlInput.value.trim();
        if (!val) return;
        feedback.className = 'mt-2 rounded-xl px-3.5 py-2.5 text-xs bg-slate-100 text-slate-600';
        feedback.textContent = 'Mendeteksi platform & ID konten...';
        feedback.classList.remove('hidden');

        try {
            const res = await fetch('{{ route('contents.detect-url') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ post_url: val }),
            });
            const data = await res.json();
            if (!res.ok || !data.valid) {
                feedback.className = 'mt-2 rounded-xl px-3.5 py-2.5 text-xs bg-red-50 text-red-700 border border-red-200';
                feedback.textContent = data.message || 'URL tidak valid atau platform tidak didukung.';
                return;
            }
            platformSelect.value = data.platform;
            if (data.duplicate) {
                feedback.className = 'mt-2 rounded-xl px-3.5 py-2.5 text-xs bg-red-50 text-red-700 border border-red-200';
                feedback.textContent = `Duplikat terdeteksi: Konten ${data.platform_label} (${data.external_id}) sudah terdaftar.`;
            } else if (data.warning) {
                feedback.className = 'mt-2 rounded-xl px-3.5 py-2.5 text-xs bg-amber-50 text-amber-800 border border-amber-200';
                feedback.textContent = `${data.platform_label} terdeteksi. ${data.warning}`;
            } else {
                feedback.className = 'mt-2 rounded-xl px-3.5 py-2.5 text-xs bg-emerald-50 text-emerald-800 border border-emerald-200';
                const accNote = data.connected_account ? `Akun terhubung: ${data.connected_account}` : (data.configured ? 'Siap disinkronkan via API' : 'Status API: Not Configured');
                feedback.textContent = `Terdeteksi: ${data.platform_label} (ID: ${data.external_id}) — ${accNote}.`;
            }
        } catch (err) {
            feedback.className = 'mt-2 rounded-xl px-3.5 py-2.5 text-xs bg-red-50 text-red-700';
            feedback.textContent = 'Gagal memeriksa URL.';
        }
    }

    detectBtn?.addEventListener('click', runDetection);
    urlInput?.addEventListener('blur', runDetection);
});
</script>
@endpush
