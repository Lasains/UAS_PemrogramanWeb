@extends('layouts.guest')

@section('title', 'Masuk Panel Pengurus RT 02')

@section('content')
<div class="max-w-md mx-auto my-8 sm:my-12 px-4 w-full">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8 space-y-6">

        <!-- Header Card -->
        <div class="text-center space-y-2">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-emerald-700 text-white font-bold text-lg shadow-md mb-1">
                RT
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Masuk Panel Pengurus RT 02</h1>
            <p class="text-xs sm:text-sm text-slate-600">
                Akses administrasi surat warga RT 02 / RW 03
            </p>
        </div>

        <!-- Form Login Pengurus RT -->
        <form method="POST" action="{{ route('admin.login') }}" class="space-y-4">
            @csrf

            <!-- Identifier (NIK / Email) -->
            <div class="space-y-1.5">
                <label for="login" class="block text-sm font-semibold text-slate-700">
                    NIK / Alamat Email <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    id="login"
                    name="login"
                    value="{{ old('login') }}"
                    required
                    autofocus
                    placeholder="Masukkan 16 digit NIK atau email"
                    class="w-full h-12 px-4 rounded-xl border @error('login') border-rose-500 bg-rose-50/30 @else border-slate-300 @enderror focus:ring-2 focus:ring-emerald-600 focus:outline-none text-sm transition"
                >
                @error('login')
                    <p class="text-xs text-rose-600 font-medium flex items-center gap-1 mt-1">
                        <span>&cross;</span> {{ $message }}
                    </p>
                @enderror
            </div>

            <!-- Kata Sandi -->
            <div class="space-y-1.5">
                <label for="password" class="block text-sm font-semibold text-slate-700">
                    Kata Sandi <span class="text-rose-500">*</span>
                </label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    placeholder="Masukkan kata sandi Anda"
                    class="w-full h-12 px-4 rounded-xl border @error('password') border-rose-500 bg-rose-50/30 @else border-slate-300 @enderror focus:ring-2 focus:ring-emerald-600 focus:outline-none text-sm transition"
                >
                @error('password')
                    <p class="text-xs text-rose-600 font-medium flex items-center gap-1 mt-1">
                        <span>&cross;</span> {{ $message }}
                    </p>
                @enderror
            </div>

            <!-- Remember Me -->
            <div class="flex items-center pt-1">
                <label class="flex items-center space-x-2.5 cursor-pointer">
                    <input
                        type="checkbox"
                        name="remember"
                        id="remember"
                        checked
                        class="w-4 h-4 rounded text-emerald-600 border-slate-300 focus:ring-emerald-500"
                    >
                    <span class="text-xs sm:text-sm text-slate-700 select-none font-medium">Ingat saya di perangkat ini</span>
                </label>
            </div>

            <!-- Tombol Submit -->
            <div class="pt-2">
                <button
                    type="submit"
                    class="w-full h-12 sm:h-14 flex items-center justify-center rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-base shadow-md transition transform active:scale-[0.99] min-h-[48px]"
                >
                    MASUK KE PANEL PENGURUS
                </button>
            </div>
        </form>

        <!-- Info pendaftaran & navigasi -->
        <div class="border-t border-slate-200 pt-5 space-y-3">
            <p class="text-xs text-slate-500 text-center leading-relaxed">
                Pendaftaran akun pengurus dilakukan melalui tautan resmi dari Kelurahan / RW.
                Hubungi pengurus wilayah Anda untuk mendapatkan akses registrasi.
            </p>
            <div class="text-center text-xs sm:text-sm text-slate-600">
                <a href="{{ route('login') }}" class="font-bold text-emerald-700 hover:text-emerald-800 underline">
                    &larr; Kembali ke Portal Masuk Warga
                </a>
            </div>
        </div>

    </div>
</div>
@endsection
