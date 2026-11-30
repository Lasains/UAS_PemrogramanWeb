@extends('layouts.guest')

@section('content')
<div class="max-w-md mx-auto my-8 sm:my-12 px-4 w-full">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8 space-y-6">
        
        <!-- Header Card -->
        <div class="text-center space-y-2">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-emerald-700 text-white font-bold text-lg shadow-md mb-1">
                RT
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Masuk Layanan E-Surat</h1>
            <p class="text-xs sm:text-sm text-slate-600">
                Masuk menggunakan NIK 16 digit atau alamat email Anda
            </p>
        </div>

        <!-- Form Login -->
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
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

            <!-- Remember Me (Senior-Friendly untuk Pak RT) -->
            <div class="flex items-center justify-between pt-1">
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

            <!-- Tombol Submit (Senior Grade min-h-48px) -->
            <div class="pt-2">
                <button 
                    type="submit" 
                    class="w-full h-12 sm:h-14 flex items-center justify-center rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-base shadow-md transition transform active:scale-[0.99] min-h-[48px]"
                >
                    MASUK KE AKUN
                </button>
            </div>
        </form>

        <!-- Divider & Link Daftar -->
        <div class="border-t border-slate-200 pt-5 text-center text-xs sm:text-sm text-slate-600">
            Belum memiliki akun warga? 
            <a href="{{ route('register') }}" class="font-bold text-emerald-700 hover:text-emerald-800 underline">
                Daftar Akun Baru
            </a>
        </div>

        <!-- Akun Uji Coba Demo (Khusus Presentasi/UAS) -->
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 text-[11px] text-slate-500 space-y-1">
            <p class="font-bold text-slate-700">Kredensial Demo Sidang UAS:</p>
            <p>&bull; <strong>Ketua RT</strong>: NIK `3201010101600001` / Pass: `password123`</p>
            <p>&bull; <strong>Warga</strong>: NIK `3201020202020002` / Pass: `password123`</p>
        </div>

    </div>
</div>
@endsection
