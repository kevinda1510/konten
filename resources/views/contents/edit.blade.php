@extends('layouts.app')

@section('title', 'Edit Konten')

@section('page-header')
    <div>
        <a href="{{ route('contents.show', $content) }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-blue-600 mb-2">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
            <span>Kembali ke Detail Konten</span>
        </a>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Edit Konten</h1>
    </div>
@endsection

@section('content')
    <div class="max-w-2xl bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-6">
        <form method="POST" action="{{ route('contents.update', $content) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">URL Konten ({{ $content->platform->label() }})</label>
                <input type="text" value="{{ $content->post_url }}" disabled class="w-full px-3.5 py-2.5 text-sm bg-slate-50 text-slate-500 border border-slate-200 rounded-xl">
            </div>

            <div>
                <label for="title" class="block text-sm font-medium text-slate-700 mb-1.5">Judul Konten</label>
                <input id="title" type="text" name="title" value="{{ old('title', $content->title) }}" required
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="campaign_id" class="block text-sm font-medium text-slate-700 mb-1.5">Campaign</label>
                    <select id="campaign_id" name="campaign_id" class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-blue-600">
                        <option value="">Tanpa Campaign</option>
                        @foreach($campaigns as $campaign)
                            <option value="{{ $campaign->id }}" @selected((string) old('campaign_id', $content->campaign_id) === (string) $campaign->id)>
                                {{ $campaign->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="social_account_id" class="block text-sm font-medium text-slate-700 mb-1.5">Akun Media Sosial</label>
                    <select id="social_account_id" name="social_account_id" class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-blue-600">
                        <option value="">Tidak Terkait</option>
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}" @selected((string) old('social_account_id', $content->social_account_id) === (string) $account->id)>
                                {{ $account->account_name }} ({{ $account->status->label() }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="published_at" class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Publikasi</label>
                <input id="published_at" type="datetime-local" name="published_at"
                       value="{{ old('published_at', $content->published_at?->format('Y-m-d\TH:i')) }}"
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:border-blue-600">
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi</label>
                <textarea id="description" name="description" rows="3"
                          class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:border-blue-600">{{ old('description', $content->description) }}</textarea>
            </div>

            <div class="pt-3 flex items-center gap-3">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition">
                    Simpan Perubahan
                </button>
                <a href="{{ route('contents.show', $content) }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
