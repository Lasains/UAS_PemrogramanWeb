<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} - E-Surat RT 02</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex flex-col min-h-screen text-slate-900 font-sans antialiased bg-slate-50">

    <!-- Top Header Bar (Sticky, 64px) -->
    <header class="sticky top-0 z-40 bg-emerald-700 text-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            
            <!-- Brand & Role Indicator -->
            <div class="flex items-center space-x-3">
                <a href="{{ auth()->user()->isAdminRt() ? route('admin.dashboard') : route('warga.dashboard') }}" class="flex items-center space-x-3 text-white focus:outline-none">
                    <div class="w-10 h-10 rounded-xl {{ auth()->user()->isAdminRt() ? 'bg-amber-600' : 'bg-emerald-800' }} border border-white/20 flex items-center justify-center font-black text-lg shadow-inner">
                        {{ auth()->user()->isAdminRt() ? 'RT' : 'W' }}
                    </div>
                    <div class="flex flex-col leading-tight">
                        <span class="font-bold text-base tracking-tight">
                            {{ auth()->user()->isAdminRt() ? 'Panel Pengurus RT 02' : 'E-Surat Warga RT 02' }}
                        </span>
                        <span class="text-xs text-emerald-200">
                            {{ auth()->user()->name }} ({{ auth()->user()->isAdminRt() ? 'Ketua/Pengurus RT' : 'Warga' }})
                        </span>
                    </div>
                </a>
            </div>

            <!-- Desktop Navigation Links -->
            <nav class="hidden md:flex items-center space-x-1 lg:space-x-2">
                @if(auth()->user()->isAdminRt())
                    <a href="{{ route('admin.dashboard') }}" class="px-3.5 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('admin.dashboard') ? 'bg-emerald-800 text-white' : 'text-emerald-100 hover:bg-emerald-800/60' }} transition">
                        Dashboard
                    </a>
                    <a href="{{ url('/admin/permohonan') }}" class="px-3.5 py-2 rounded-lg text-sm font-semibold {{ request()->is('admin/permohonan*') && !request()->is('admin/permohonan/walk-in*') ? 'bg-emerald-800 text-white' : 'text-emerald-100 hover:bg-emerald-800/60' }} transition">
                        Antrean Surat
                    </a>
                    <a href="{{ url('/admin/permohonan/walk-in') }}" class="px-3.5 py-2 rounded-lg text-sm font-semibold {{ request()->is('admin/permohonan/walk-in*') ? 'bg-amber-600 text-white' : 'text-emerald-100 hover:bg-emerald-800/60' }} transition">
                        + Input Walk-in
                    </a>
                    <a href="{{ route('admin.laporan') }}" class="px-3.5 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('admin.laporan') ? 'bg-emerald-800 text-white' : 'text-emerald-100 hover:bg-emerald-800/60' }} transition">
                        Laporan
                    </a>
                @else
                    <a href="{{ route('warga.dashboard') }}" class="px-3.5 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('warga.dashboard') ? 'bg-emerald-800 text-white' : 'text-emerald-100 hover:bg-emerald-800/60' }} transition">
                        Riwayat Surat
                    </a>
                    <a href="{{ url('/warga/surat/create') }}" class="px-3.5 py-2 rounded-lg text-sm font-bold bg-white text-emerald-800 hover:bg-emerald-50 transition shadow-sm">
                        + Ajukan Surat Baru
                    </a>
                @endif

                <form method="POST" action="{{ route('logout') }}" class="inline-block ml-3">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-emerald-500/70 text-xs font-semibold hover:bg-rose-600 hover:border-rose-600 transition min-h-[38px]">
                        Keluar
                    </button>
                </form>
            </nav>

            <!-- Mobile Hamburger Button (Min touch target 44px) -->
            <div class="flex items-center md:hidden">
                <button type="button" id="hamburger-btn" class="w-11 h-11 inline-flex items-center justify-center rounded-xl bg-emerald-800 text-white focus:outline-none focus:ring-2 focus:ring-white" aria-label="Buka Menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
            </div>

        </div>
    </header>

    <!-- Mobile Drawer Overlay & Menu -->
    <div id="mobile-drawer" class="fixed inset-0 z-50 hidden transition-opacity duration-300">
        <!-- Backdrop -->
        <div id="drawer-backdrop" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>

        <!-- Drawer Content -->
        <div class="fixed inset-y-0 right-0 max-w-xs w-full bg-white shadow-2xl flex flex-col z-10">
            <!-- Drawer Header -->
            <div class="p-5 bg-emerald-700 text-white flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-base">{{ auth()->user()->name }}</h3>
                    <p class="text-xs text-emerald-200">NIK: {{ auth()->user()->nik }}</p>
                    <span class="inline-block mt-1 px-2 py-0.5 rounded text-[11px] font-bold uppercase {{ auth()->user()->isAdminRt() ? 'bg-amber-500 text-amber-950' : 'bg-emerald-800 text-emerald-100' }}">
                        {{ auth()->user()->isAdminRt() ? 'Ketua RT' : 'Warga RT 02' }}
                    </span>
                </div>
                <button type="button" id="close-drawer-btn" class="w-10 h-10 flex items-center justify-center rounded-lg bg-emerald-800 hover:bg-emerald-900 text-white text-xl">
                    &times;
                </button>
            </div>

            <!-- Drawer Navigation -->
            <div class="p-4 space-y-2 flex-grow overflow-y-auto">
                @if(auth()->user()->isAdminRt())
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center px-4 py-3 rounded-xl text-base font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition">
                        Dashboard RT
                    </a>
                    <a href="{{ url('/admin/permohonan') }}" class="flex items-center px-4 py-3 rounded-xl text-base font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition">
                        Daftar Antrean Surat
                    </a>
                    <a href="{{ url('/admin/permohonan/walk-in') }}" class="flex items-center px-4 py-3 rounded-xl text-base font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 transition">
                        + Input Walk-in Lansia
                    </a>
                    <a href="{{ route('admin.laporan') }}" class="flex items-center px-4 py-3 rounded-xl text-base font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition">
                        📊 Laporan Rekap Bulanan
                    </a>
                @else
                    <a href="{{ route('warga.dashboard') }}" class="flex items-center px-4 py-3 rounded-xl text-base font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition">
                        Riwayat Surat Saya
                    </a>
                    <a href="{{ url('/warga/surat/create') }}" class="flex items-center px-4 py-3 rounded-xl text-base font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition shadow-sm">
                        + Ajukan Surat Baru
                    </a>
                @endif
            </div>

            <!-- Drawer Footer Logout -->
            <div class="p-4 border-t border-slate-200">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full h-12 flex items-center justify-center rounded-xl bg-rose-600 text-white font-bold hover:bg-rose-700 transition">
                        Keluar Akun
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Global Alert / Flash Messages -->
    @if(session('success') || session('error') || session('warning') || session('status'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 w-full">
            @if(session('success') || session('status'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm flex items-start space-x-3 shadow-sm">
                    <span class="font-bold text-emerald-600 text-lg">&check;</span>
                    <div class="pt-0.5 font-medium">{{ session('success') ?? session('status') }}</div>
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-sm flex items-start space-x-3 shadow-sm">
                    <span class="font-bold text-rose-600 text-lg">&cross;</span>
                    <div class="pt-0.5 font-medium">{{ session('error') }}</div>
                </div>
            @endif

            @if(session('warning'))
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm flex items-start space-x-3 shadow-sm">
                    <span class="font-bold text-amber-600 text-lg">&excl;</span>
                    <div class="pt-0.5 font-medium">{{ session('warning') }}</div>
                </div>
            @endif
        </div>
    @endif

    <!-- Main Content Area -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-500 mt-auto">
        <div class="max-w-7xl mx-auto px-4">
            E-Surat RT 02 / RW 03 &bull; Sistem Administrasi Pengantar Digital Mandiri &bull; UAS 2026
        </div>
    </footer>

    <!-- Vanilla JS Toggle for Mobile Drawer -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const hamburgerBtn = document.getElementById('hamburger-btn');
            const closeBtn = document.getElementById('close-drawer-btn');
            const drawer = document.getElementById('mobile-drawer');
            const backdrop = document.getElementById('drawer-backdrop');

            function toggleDrawer() {
                if (drawer.classList.contains('hidden')) {
                    drawer.classList.remove('hidden');
                } else {
                    drawer.classList.add('hidden');
                }
            }

            if (hamburgerBtn) hamburgerBtn.addEventListener('click', toggleDrawer);
            if (closeBtn) closeBtn.addEventListener('click', toggleDrawer);
            if (backdrop) backdrop.addEventListener('click', toggleDrawer);
        });
    </script>
</body>
</html>
