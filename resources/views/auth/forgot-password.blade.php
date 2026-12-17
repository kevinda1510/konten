@extends('layouts.guest')

@section('title', 'Lupa Kata Sandi')

@section('content')
    <h2 class="text-lg font-semibold text-slate-900">Reset Kata Sandi</h2>
    <p class="mt-1 text-sm text-slate-500">Masukkan email terdaftar untuk menerima tautan reset kata sandi.</p>

    @if(session('status'))
        <div class="mt-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700">
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mt-4 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1.5">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-xl focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
        </div>

        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-xs transition">
            Kirim Tautan Reset
        </button>

        <div class="text-center pt-2">
            <a href="{{ route('login') }}" class="text-xs font-medium text-slate-600 hover:text-blue-600">
                Kembali ke halaman masuk
            </a>
        </div>
    </form>
@endsection
