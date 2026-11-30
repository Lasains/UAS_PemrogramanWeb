@extends('layouts.guest')

@section('title', 'Pendaftaran Pengurus RT 02')

@section('content')
<div class="max-w-lg mx-auto my-8 sm:my-12 px-4 w-full">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8 space-y-6">

        <!-- Header Card -->
        <div class="text-center space-y-2">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-emerald-700 text-white font-bold text-lg shadow-md mb-1">
                RT
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Aktivasi Pengurus RT 02</h1>
            <p class="text-xs sm:text-sm text-slate-600">
                Formulir ini khusus untuk Ketua RT dan Sekretaris RT yang memegang SK Otorisasi Resmi
            </p>
        </div>

        <!-- Form Registrasi Pengurus RT -->
        <form method="POST" action="{{ route('admin.register', ['token' => $token]) }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <!-- Jabatan -->
            <div class="space-y-1">
                <label for="position" class="block text-sm font-semibold text-slate-700">
                    Jabatan Kepengurusan <span class="text-rose-500">*</span>
                </label>
                <select
                    id="position"
                    name="position"
                    required
                    class="w-full h-12 px-4 rounded-xl border @error('position') border-rose-500 @else border-slate-300 @enderror bg-white text-slate-900 text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none transition"
                >
                    <option value="">-- Pilih Jabatan --</option>
                    <option value="ketua_rt" @selected(old('position') === 'ketua_rt')>Ketua Rukun Tetangga (TTE Utama)</option>
                    <option value="sekretaris_rt" @selected(old('position') === 'sekretaris_rt')>Sekretaris RT 02 (TTE Delegasi a.n.)</option>
                </select>
                @error('position')
                    <p class="text-xs text-rose-600 font-medium flex items-center gap-1 mt-1">
                        <span>&cross;</span> {{ $message }}
                    </p>
                @enderror
            </div>

            <!-- NIK Pengurus -->
            <div class="space-y-1">
                <label for="nik" class="block text-sm font-semibold text-slate-700">
                    Nomor Induk Kependudukan (NIK) <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    id="nik"
                    name="nik"
                    maxlength="16"
                    inputmode="numeric"
                    value="{{ old('nik') }}"
                    required
                    placeholder="16 digit nomor NIK sesuai KTP"
                    class="w-full h-12 px-4 rounded-xl border @error('nik') border-rose-500 bg-rose-50/30 @else border-slate-300 @enderror focus:ring-2 focus:ring-emerald-600 focus:outline-none text-sm transition font-mono tracking-wider"
                >
                @error('nik')
                    <p class="text-xs text-rose-600 font-medium flex items-center gap-1 mt-1">
                        <span>&cross;</span> {{ $message }}
                    </p>
                @enderror
            </div>

            <!-- Nama Lengkap -->
            <div class="space-y-1">
                <label for="name" class="block text-sm font-semibold text-slate-700">
                    Nama Lengkap &amp; Gelar <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    placeholder="Contoh: Bambang Sudarmo, S.T."
                    class="w-full h-12 px-4 rounded-xl border @error('name') border-rose-500 bg-rose-50/30 @else border-slate-300 @enderror focus:ring-2 focus:ring-emerald-600 focus:outline-none text-sm transition"
                >
                <p class="text-[11px] text-slate-500">Nama ini akan dicetak pada blok tanda tangan digital dokumen.</p>
                @error('name')
                    <p class="text-xs text-rose-600 font-medium flex items-center gap-1 mt-1">
                        <span>&cross;</span> {{ $message }}
                    </p>
                @enderror
            </div>

            <!-- No HP & Email (2 Kolom) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label for="phone" class="block text-sm font-semibold text-slate-700">
                        Nomor WhatsApp Aktif <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        value="{{ old('phone') }}"
                        required
                        placeholder="Contoh: 081234567890"
                        class="w-full h-12 px-4 rounded-xl border @error('phone') border-rose-500 bg-rose-50/30 @else border-slate-300 @enderror focus:ring-2 focus:ring-emerald-600 focus:outline-none text-sm transition"
                    >
                    @error('phone')
                        <p class="text-xs text-rose-600 font-medium flex items-center gap-1 mt-1">
                            <span>&cross;</span> {{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="space-y-1">
                    <label for="email" class="block text-sm font-semibold text-slate-700">
                        Alamat Email <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        placeholder="nama@email.com"
                        class="w-full h-12 px-4 rounded-xl border @error('email') border-rose-500 bg-rose-50/30 @else border-slate-300 @enderror focus:ring-2 focus:ring-emerald-600 focus:outline-none text-sm transition"
                    >
                    @error('email')
                        <p class="text-xs text-rose-600 font-medium flex items-center gap-1 mt-1">
                            <span>&cross;</span> {{ $message }}
                        </p>
                    @enderror
                </div>
            </div>

            <!-- Kata Sandi & Konfirmasi (2 Kolom) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label for="password" class="block text-sm font-semibold text-slate-700">
                        Kata Sandi <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        placeholder="Min. 8 karakter"
                        class="w-full h-12 px-4 rounded-xl border @error('password') border-rose-500 bg-rose-50/30 @else border-slate-300 @enderror focus:ring-2 focus:ring-emerald-600 focus:outline-none text-sm transition"
                    >
                    @error('password')
                        <p class="text-xs text-rose-600 font-medium flex items-center gap-1 mt-1">
                            <span>&cross;</span> {{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="space-y-1">
                    <label for="password_confirmation" class="block text-sm font-semibold text-slate-700">
                        Ulangi Kata Sandi <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        required
                        placeholder="Ketik ulang kata sandi"
                        class="w-full h-12 px-4 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-600 focus:outline-none text-sm transition"
                    >
                </div>
            </div>

            <!-- Tombol Submit -->
            <div class="pt-3">
                <button
                    type="submit"
                    class="w-full h-12 sm:h-14 flex items-center justify-center rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-base shadow-md transition transform active:scale-[0.99] min-h-[48px]"
                >
                    AKTIVASI AKUN PENGURUS
                </button>
            </div>
        </form>

        <!-- Link navigasi -->
        <div class="border-t border-slate-200 pt-5 space-y-2 text-center text-xs sm:text-sm text-slate-600">
            <div>
                Sudah memiliki akun pengurus?
                <a href="{{ route('admin.login') }}" class="font-bold text-emerald-700 hover:text-emerald-800 underline ml-1">
                    Masuk di sini
                </a>
            </div>
            <div>
                <a href="{{ route('home') }}" class="text-slate-400 hover:text-slate-600 transition">
                    &larr; Kembali ke Beranda
                </a>
            </div>
        </div>

    </div>
</div>
@endsection
