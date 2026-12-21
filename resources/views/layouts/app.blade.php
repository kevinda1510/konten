<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dasbor') — {{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <div class="min-h-screen flex">
        <!-- Mobile Sidebar Backdrop -->
        <div id="sidebar-backdrop" class="fixed inset-0 z-30 bg-slate-900/40 hidden lg:hidden" onclick="toggleSidebar(false)"></div>

        <!-- Sidebar Navigation -->
        <aside id="app-sidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200 flex flex-col transform -translate-x-full transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static lg:inset-auto">
            <div class="h-16 flex items-center justify-between px-5 border-b border-slate-200/80 shrink-0">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-blue-600 text-white shadow-xs">
                        <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
                    </span>
                    <div class="leading-tight">
                        <span class="block text-sm font-semibold text-slate-900">Content Tracker</span>
                        <span class="block text-[11px] font-medium text-blue-600">Voda Trip</span>
                    </div>
                </a>
                <button type="button" class="lg:hidden p-1.5 rounded-lg text-slate-500 hover:bg-slate-100" onclick="toggleSidebar(false)" aria-label="Tutup menu">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
                <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Menu Utama</p>

                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i>
                    <span>Dasbor</span>
                </a>

                <a href="{{ route('contents.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('contents.*') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <i data-lucide="video" class="w-4 h-4 shrink-0"></i>
                    <span>Manajemen Konten</span>
                </a>

                <a href="{{ route('campaigns.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('campaigns.*') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <i data-lucide="megaphone" class="w-4 h-4 shrink-0"></i>
                    <span>Kampanye</span>
                </a>

                <a href="{{ route('analytics.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('analytics.*') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <i data-lucide="trending-up" class="w-4 h-4 shrink-0"></i>
                    <span>Analitik</span>
                </a>

                <a href="{{ route('reports.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('reports.*') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <i data-lucide="file-text" class="w-4 h-4 shrink-0"></i>
                    <span>Laporan</span>
                </a>

                <a href="{{ route('sync-logs.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('sync-logs.*') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <i data-lucide="activity" class="w-4 h-4 shrink-0"></i>
                    <span>Pantau Sinkronisasi</span>
                </a>

                @if(auth()->user()?->isAdmin())
                    <div class="pt-4">
                        <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Administrasi</p>

                        <a href="{{ route('social-accounts.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('social-accounts.*') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <i data-lucide="link-2" class="w-4 h-4 shrink-0"></i>
                            <span>Akun Media Sosial</span>
                        </a>

                        <a href="{{ route('users.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('users.*') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <i data-lucide="users" class="w-4 h-4 shrink-0"></i>
                            <span>Manajemen Pengguna</span>
                        </a>
                    </div>
                @endif
            </nav>

            <div class="p-4 border-t border-slate-200/80 space-y-3">
                <div class="flex items-center justify-between text-xs text-slate-500">
                    <span>Peran Aktif</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-200">
                        {{ auth()->user()?->role?->label() }}
                    </span>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl border border-red-200 text-sm font-semibold text-red-600 hover:bg-red-50 transition">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Area -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Top Navigation -->
            <header class="h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-4 sticky top-0 z-20">
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <button type="button" class="lg:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100" onclick="toggleSidebar(true)" aria-label="Buka menu">
                        <i data-lucide="menu" class="w-5 h-5"></i>
                    </button>

                    <!-- Global Search -->
                    <form action="{{ route('contents.index') }}" method="GET" class="hidden sm:block w-full max-w-md">
                        <div class="relative">
                            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                            <input
                                type="text"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Cari konten, URL, atau ID eksternal..."
                                class="w-full pl-9 pr-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition"
                            >
                        </div>
                    </form>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <!-- Notification Indicator -->
                    <div class="relative">
                        <button type="button" id="notif-btn" onclick="toggleDropdown('notif-menu')" class="relative p-2 rounded-xl text-slate-600 hover:bg-slate-100 transition" aria-label="Notifikasi">
                            <i data-lucide="bell" class="w-5 h-5"></i>
                            @if(($navNotificationCount ?? 0) > 0)
                                <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-red-500 ring-2 ring-white"></span>
                            @endif
                        </button>

                        <div id="notif-menu" class="hidden absolute right-0 mt-2 w-80 bg-white rounded-2xl shadow-lg ring-1 ring-slate-200 overflow-hidden z-30">
                            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                                <span class="text-sm font-semibold text-slate-900">Notifikasi Sistem</span>
                                <span class="text-xs font-medium text-slate-500">{{ $navNotificationCount ?? 0 }} item</span>
                            </div>
                            <div class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                                @forelse(($navNotifications ?? collect()) as $notif)
                                    <a href="{{ $notif['url'] }}" class="block px-4 py-3 hover:bg-slate-50 transition">
                                        <p class="text-xs font-semibold text-slate-800 truncate">{{ $notif['title'] }}</p>
                                        <p class="text-xs text-slate-500 mt-0.5 line-clamp-2">{{ $notif['message'] }}</p>
                                        <p class="text-[11px] text-slate-400 mt-1">{{ $notif['time'] }}</p>
                                    </a>
                                @empty
                                    <div class="px-4 py-6 text-center text-xs text-slate-500">
                                        Semua sinkronisasi dan token berjalan normal.
                                    </div>
                                @endforelse
                            </div>
                            <a href="{{ route('sync-logs.index') }}" class="block px-4 py-2.5 text-center text-xs font-medium text-blue-600 bg-slate-50 hover:bg-slate-100 border-t border-slate-100">
                                Lihat semua log sinkronisasi
                            </a>
                        </div>
                    </div>

                    <!-- User Profile Dropdown -->
                    <div class="relative">
                        <button type="button" onclick="toggleDropdown('profile-menu')" class="flex items-center gap-2.5 pl-2 pr-3 py-1.5 rounded-xl hover:bg-slate-100 transition">
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-blue-600 text-white text-xs font-semibold">
                                {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 2)) }}
                            </span>
                            <div class="hidden md:block text-left">
                                <p class="text-xs font-semibold text-slate-900 leading-tight">{{ auth()->user()->name }}</p>
                                <p class="text-[11px] text-slate-500 leading-tight">{{ auth()->user()->role?->label() }}</p>
                            </div>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400"></i>
                        </button>

                        <div id="profile-menu" class="hidden absolute right-0 mt-2 w-56 bg-white rounded-2xl shadow-lg ring-1 ring-slate-200 py-1.5 z-30">
                            <div class="px-4 py-2.5 border-b border-slate-100">
                                <p class="text-xs font-semibold text-slate-900 truncate">{{ auth()->user()->name }}</p>
                                <p class="text-[11px] text-slate-500 truncate">{{ auth()->user()->email }}</p>
                            </div>
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <i data-lucide="user" class="w-4 h-4 text-slate-400"></i>
                                <span>Profil & Kata Sandi</span>
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2 text-sm text-red-600 hover:bg-red-50 text-left">
                                    <i data-lucide="log-out" class="w-4 h-4"></i>
                                    <span>Keluar</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Header & Flash Alerts -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1600px] w-full mx-auto">
                @hasSection('page-header')
                    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        @yield('page-header')
                    </div>
                @endif

                @if(session('status'))
                    <div class="mb-6 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-center gap-2.5">
                        <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if(session('warning'))
                    <div class="mb-6 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800 flex items-center gap-2.5">
                        <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600 shrink-0"></i>
                        <span>{{ session('warning') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-6 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                        <div class="flex items-center gap-2 font-semibold mb-1">
                            <i data-lucide="alert-circle" class="w-4 h-4 text-red-600 shrink-0"></i>
                            <span>Terjadi kesalahan validasi</span>
                        </div>
                        <ul class="list-disc list-inside space-y-0.5 text-xs">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <script>
        function toggleSidebar(open) {
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            if (!sidebar || !backdrop) return;
            if (open) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }

        function toggleDropdown(id) {
            ['notif-menu', 'profile-menu'].forEach((menuId) => {
                const el = document.getElementById(menuId);
                if (!el) return;
                if (menuId === id) {
                    el.classList.toggle('hidden');
                } else {
                    el.classList.add('hidden');
                }
            });
        }

        document.addEventListener('click', (event) => {
            const target = event.target;
            if (!target.closest('#notif-menu') && !target.closest('#notif-btn')) {
                document.getElementById('notif-menu')?.classList.add('hidden');
            }
            if (!target.closest('#profile-menu') && !target.closest('[onclick*="profile-menu"]')) {
                document.getElementById('profile-menu')?.classList.add('hidden');
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
