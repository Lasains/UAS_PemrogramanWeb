@extends('layouts.guest')

@section('content')
<div class="space-y-12 sm:space-y-16 pb-16">

    <!-- Hero Section -->
    <section class="relative bg-gradient-to-b from-emerald-700 via-emerald-800 to-emerald-900 text-white pt-12 pb-16 px-4 sm:px-6 lg:px-8 shadow-inner overflow-hidden">
        <div class="max-w-4xl mx-auto text-center space-y-6 relative z-10">
            <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-emerald-600/60 border border-emerald-400/30 text-xs sm:text-sm text-emerald-100 font-medium">
                <span class="w-2 h-2 rounded-full bg-emerald-300 animate-pulse"></span>
                <span>Layanan Resmi RT 02 / RW 03 Kelurahan Digital</span>
            </div>

            <h1 class="text-2xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight">
                Pengurusan Surat Pengantar RT Sekarang Cepat, Transparan, & Anti-Ribet
            </h1>

            <p class="text-base sm:text-lg text-emerald-100 max-w-2xl mx-auto font-normal leading-relaxed">
                Ajukan surat pengantar resmi dari smartphone kapan saja tanpa perlu izin kerja atau bolak-balik ke rumah pengurus RT. Dilengkapi tanda tangan digital sah anti-pemalsuan.
            </p>

            <!-- 2 Tombol Aksi Utama -->
            <div class="pt-4 flex flex-col sm:flex-row items-center justify-center gap-4">
                @auth
                    @if(auth()->user()->isAdminRt())
                        <a href="{{ route('admin.dashboard') }}" class="w-full sm:w-auto inline-flex items-center justify-center px-8 py-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-lg shadow-lg transition transform active:scale-95 min-h-[56px]">
                            Buka Dasbor Pengurus RT &rarr;
                        </a>
                    @else
                        <a href="{{ route('warga.dashboard') }}" class="w-full sm:w-auto inline-flex items-center justify-center px-8 py-4 rounded-xl bg-white hover:bg-emerald-50 text-emerald-800 font-bold text-lg shadow-lg transition transform active:scale-95 min-h-[56px]">
                            Buka Dashboard Warga &rarr;
                        </a>
                    @endif
                @else
                    <a href="{{ route('register') }}" class="w-full sm:w-auto inline-flex items-center justify-center px-8 py-4 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-lg shadow-lg transition transform active:scale-95 min-h-[56px]">
                        + AJUKAN SURAT MANDIRI
                    </a>
                @endauth

                <!-- Tombol Cek Validasi -->
                <a href="#cek-surat" class="w-full sm:w-auto inline-flex items-center justify-center px-6 py-4 rounded-xl bg-emerald-800/80 hover:bg-emerald-800 text-white border-2 border-emerald-400/50 font-bold text-base transition min-h-[56px]">
                    PINDAI / CEK VALIDASI DOKUMEN
                </a>
            </div>
        </div>
    </section>

    <!-- 3 Langkah Alur Pengajuan -->
    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center space-y-2 mb-10">
            <h2 class="text-xl sm:text-3xl font-bold text-slate-900">3 Langkah Mudah Pengurusan Surat</h2>
            <p class="text-sm sm:text-base text-slate-600">Alur sederhana dan praktis dari pengajuan hingga terbit surat resmi.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Langkah 1 -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm hover:shadow-md transition space-y-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xl">
                    1
                </div>
                <h3 class="font-bold text-lg text-slate-900">Isi Data & Upload Berkas</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Pilih jenis surat yang dibutuhkan, masukkan keperluan, serta unggah foto/scan KTP dan Kartu Keluarga langsung dari HP.
                </p>
            </div>

            <!-- Langkah 2 -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm hover:shadow-md transition space-y-4">
                <div class="w-12 h-12 rounded-xl bg-blue-100 text-blue-800 flex items-center justify-center font-bold text-xl">
                    2
                </div>
                <h3 class="font-bold text-lg text-slate-900">Verifikasi Digital Ketua RT</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Ketua RT meninjau kelengkapan berkas dan membubuhkan tanda tangan elektronik resmi (TTE) hanya dengan 1 ketukan.
                </p>
            </div>

            <!-- Langkah 3 -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm hover:shadow-md transition space-y-4">
                <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center font-bold text-xl">
                    3
                </div>
                <h3 class="font-bold text-lg text-slate-900">Unduh PDF Resmi Ber-QR</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Surat terbit seketika dalam format PDF resmi lengkap dengan QR code validasi keaslian yang diakui kelurahan dan instansi luar.
                </p>
            </div>
        </div>
    </section>

    <!-- Layanan Surat yang Tersedia -->
    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-emerald-50 border border-emerald-200 rounded-3xl p-6 sm:p-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold text-emerald-950">Jenis Surat Pengantar Tersedia</h2>
                    <p class="text-sm text-emerald-800">Dapat diajukan untuk diri sendiri maupun anggota keluarga dalam satu Kartu Keluarga.</p>
                </div>
                <a href="{{ route('register') }}" class="inline-flex items-center text-sm font-bold text-emerald-700 hover:text-emerald-900">
                    Mulai Buat Pengajuan &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white p-5 rounded-xl border border-emerald-100 shadow-sm">
                    <span class="inline-block px-2.5 py-1 rounded bg-emerald-100 text-emerald-800 font-bold text-xs mb-2">KODE: KTP</span>
                    <h4 class="font-bold text-slate-900 text-base">Pengantar KTP</h4>
                    <p class="text-xs text-slate-600 mt-1">Untuk perekaman e-KTP baru, penggantian KTP rusak, atau hilang.</p>
                </div>

                <div class="bg-white p-5 rounded-xl border border-emerald-100 shadow-sm">
                    <span class="inline-block px-2.5 py-1 rounded bg-blue-100 text-blue-800 font-bold text-xs mb-2">KODE: DOMISILI</span>
                    <h4 class="font-bold text-slate-900 text-base">Keterangan Domisili</h4>
                    <p class="text-xs text-slate-600 mt-1">Bukti tempat tinggal untuk keperluan kerja, bank, sekolah, atau usaha.</p>
                </div>

                <div class="bg-white p-5 rounded-xl border border-emerald-100 shadow-sm">
                    <span class="inline-block px-2.5 py-1 rounded bg-amber-100 text-amber-800 font-bold text-xs mb-2">KODE: SKCK</span>
                    <h4 class="font-bold text-slate-900 text-base">Pengantar SKCK</h4>
                    <p class="text-xs text-slate-600 mt-1">Surat rekomendasi kelakuan baik untuk permohonan SKCK di Polsek/Polres.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Cek Validasi Dokumen Section -->
    <section id="cek-surat" class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
            <div class="text-center space-y-2">
                <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-800 font-black text-xl mb-2">
                    QR
                </div>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Cek Keaslian Dokumen Surat</h2>
                <p class="text-sm text-slate-600 max-w-lg mx-auto">
                    Masukkan Token ID Dokumen yang tertera pada bagian bawah lembar surat fisik untuk memverifikasi keabsahannya.
                </p>
            </div>

            <form onsubmit="event.preventDefault(); const token = document.getElementById('tokenInput').value.trim(); if(token) window.location.href = '/verifikasi-surat/' + encodeURIComponent(token);" class="max-w-lg mx-auto flex flex-col sm:flex-row gap-3">
                <input type="text" id="tokenInput" placeholder="Masukkan ID Token (contoh: a8f9c12b-...)" required class="flex-grow h-12 px-4 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-600 focus:outline-none text-sm">
                <button type="submit" class="h-12 px-6 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-sm transition shadow-sm">
                    Periksa Dokumen
                </button>
            </form>
        </div>
    </section>

    <!-- Widget Kontak Pengurus RT & Walk-in Info -->
    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-slate-100 border border-slate-200 rounded-2xl p-6 flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="space-y-1 text-center md:text-left">
                <h4 class="font-bold text-slate-900 text-base">Bantuan Pelayanan & Warga Lansia (Walk-in)</h4>
                <p class="text-xs sm:text-sm text-slate-600">
                    Bagi warga lansia yang kesulitan menggunakan gawai, pengurus siap melayani pembuatan surat langsung di tempat (*Walk-in*).
                </p>
            </div>
            <div class="flex items-center space-x-3">
                <a href="https://wa.me/6281234567890?text=Halo%20Ketua%20RT%2004,%20saya%20butuh%20bantuan%20surat" target="_blank" class="inline-flex items-center px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold transition min-h-[44px]">
                    Hubungi WhatsApp RT
                </a>
            </div>
        </div>
    </section>

</div>
@endsection
