@extends('layouts.app')

@section('title', 'Edit Campaign')

@section('page-header')
    <div>
        <a href="{{ route('campaigns.show', $campaign) }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-blue-600 mb-2">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
            <span>Kembali ke Detail Campaign</span>
        </a>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Edit Campaign: {{ $campaign->name }}</h1>
    </div>
@endsection

@section('content')
    <div class="max-w-2xl bg-white rounded-2xl shadow-xs ring-1 ring-slate-200/80 p-6">
        <form method="POST" action="{{ route('campaigns.update', $campaign) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-sm font-medium text-slate-700 mb-1.5">Nama Campaign</label>
                <input id="name" type="text" name="name" value="{{ old('name', $campaign->name) }}" required
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi</label>
                <textarea id="description" name="description" rows="3"
                          class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">{{ old('description', $campaign->description) }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="start_date" class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Mulai</label>
                    <input id="start_date" type="date" name="start_date" value="{{ old('start_date', $campaign->start_date?->format('Y-m-d')) }}"
                           class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                </div>
                <div>
                    <label for="end_date" class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Selesai</label>
                    <input id="end_date" type="date" name="end_date" value="{{ old('end_date', $campaign->end_date?->format('Y-m-d')) }}"
                           class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                </div>
            </div>

            <div>
                <label for="status" class="block text-sm font-medium text-slate-700 mb-1.5">Status Campaign</label>
                <select id="status" name="status" required class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                    @foreach($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $campaign->status->value) === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div class="pt-4 flex items-center gap-3">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition">
                    Simpan Perubahan
                </button>
                <a href="{{ route('campaigns.show', $campaign) }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
