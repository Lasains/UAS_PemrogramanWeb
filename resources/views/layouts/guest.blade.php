<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'E-Surat Pengantar RT/RW Digital' }} - RT 02 / RW 03</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex flex-col min-h-screen text-slate-900 font-sans antialiased bg-slate-50">

    <!-- Top Header Bar -->
    <header class="sticky top-0 z-40 bg-emerald-700 text-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center space-x-3 text-white focus:outline-none">
                <div class="w-10 h-10 rounded-xl bg-emerald-800 border border-emerald-600 flex items-center justify-center font-bold text-lg shadow-inner">
                    RT
                </div>
                <div class="flex flex-col leading-tight">
                    <span class="font-extrabold text-base tracking-tight sm:text-lg">E-Surat RT 02</span>
                    <span class="text-xs text-emerald-200">RW 03 Kelurahan Digital</span>
                </div>
            </a>

            <div class="flex items-center space-x-2 sm:space-x-3">
                @auth
                    @if(auth()->user()->isAdminRt())
                        <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-semibold transition min-h-[44px]">
                            Panel RT &rarr;
                        </a>
                    @else
                        <a href="{{ route('warga.dashboard') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-semibold transition min-h-[44px]">
                            Dashboard Saya &rarr;
                        </a>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center px-3.5 py-2 rounded-lg border border-emerald-500 hover:bg-emerald-800 text-white text-sm font-medium transition min-h-[44px]">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="inline-flex items-center px-3.5 py-2 rounded-lg bg-white hover:bg-emerald-50 text-emerald-800 text-sm font-bold transition shadow-sm min-h-[44px]">
                        Daftar Warga
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Global Alert / Flash Messages -->
    @if(session('success') || session('error') || session('warning') || session('status'))
        <div class="max-w-4xl mx-auto px-4 pt-4 w-full">
            @if(session('success') || session('status'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm flex items-start space-x-3">
                    <span class="font-bold text-emerald-600 text-base">&check;</span>
                    <div>{{ session('success') ?? session('status') }}</div>
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-sm flex items-start space-x-3">
                    <span class="font-bold text-rose-600 text-base">&cross;</span>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            @if(session('warning'))
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm flex items-start space-x-3">
                    <span class="font-bold text-amber-600 text-base">&excl;</span>
                    <div>{{ session('warning') }}</div>
                </div>
            @endif
        </div>
    @endif

    <!-- Main Content Area -->
    <main class="flex-grow">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-6 text-center text-xs text-slate-500 mt-auto">
        <div class="max-w-7xl mx-auto px-4 space-y-1">
            <p class="font-semibold text-slate-700">Sistem Informasi E-Surat Pengantar RT/RW Digital (E-Surat RT)</p>
            <p>Rukun Tetangga 04 / Rukun Warga 02 &bull; Pelayanan Cepat, Transparan, & Sah Secara Digital</p>
            <p class="text-slate-400">&copy; {{ date('Y') }} E-Surat RT. Proyek UAS Pemrograman Web.</p>
        </div>
    </footer>

</body>
</html>
