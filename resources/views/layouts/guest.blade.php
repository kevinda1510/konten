<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') — {{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 flex flex-col justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center">
        <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-blue-600 text-white shadow-sm mb-4">
            <i data-lucide="bar-chart-3" class="w-6 h-6"></i>
        </div>
        <h1 class="text-xl font-semibold tracking-tight text-slate-900">Content Tracker Voda Trip</h1>
        <p class="mt-1 text-sm text-slate-500">Platform analitik performa konten promosi Voda Trip</p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-6 shadow-sm ring-1 ring-slate-200/80 rounded-2xl sm:px-8">
            @yield('content')
        </div>
    </div>
</body>
</html>
