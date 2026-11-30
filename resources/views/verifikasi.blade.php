@extends('layouts.guest')

@section('title', $isValid ? 'Sertifikat Verifikasi Surat Sah - RT 02' : 'Verifikasi Gagal - Dokumen Tidak Valid')

@section('content')
<div class="max-w-xl mx-auto my-4 sm:my-8">

    {{-- KARTU SERTIFIKAT DIGITAL VERIFIKASI (DESAIN.MD S6) --}}
    <div class="bg-white rounded-2xl shadow-xl border-2 {{ $isValid ? 'border-emerald-500' : 'border-rose-400' }} p-6 sm:p-8 space-y-6">

        {{-- Header Sertifikat: Lambang / Identitas Resmi --}}
        <div class="text-center space-y-2 border-b border-slate-100 pb-5">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl {{ $isValid ? 'bg-emerald-700' : 'bg-rose-700' }} text-white font-black text-2xl shadow-md">
                RT
            </div>
            <div class="space-y-0.5">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block">
                    Pemerintah Kota Bandung &bull; Kelurahan Sukamaju
                </span>
                <h1 class="text-xl font-black text-slate-900 tracking-tight">
                    RUKUN TETANGGA 02 / RUKUN WARGA 03
                </h1>
                <p class="text-xs font-semibold text-slate-500">
                    Sistem Layanan Mandiri &amp; Verifikasi Dokumen Digital
                </p>
            </div>
        </div>

        @if($isValid && $letter)
            {{-- ======================================================== --}}
            {{-- STATE VALID: DOKUMEN RESMI SAH & TERDAFTAR               --}}
            {{-- ======================================================== --}}
            <div class="bg-emerald-600 rounded-xl p-5 text-white shadow-md text-center space-y-2">
                <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-white text-emerald-700 text-2xl font-black shadow-inner mx-auto">
                    &#10003;
                </div>
                <div>
                    <h2 class="text-base sm:text-lg font-black tracking-tight leading-snug">
                        DOKUMEN RESMI TELAH DITANDATANGANI SECARA ELEKTRONIK
                    </h2>
                    <p class="text-xs font-bold text-emerald-100 mt-1 uppercase tracking-wider">
                        Status Dokumen: SAH &amp; TERDAFTAR DI DATABASE RT 02
                    </p>
                </div>
            </div>

            {{-- Tabel Kunci-Nilai Rincian Integritas Dokumen --}}
            <div class="space-y-3 pt-1">
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-400">
                    Rincian Integritas Surat Resmi:
                </h3>

                <div class="bg-slate-50 rounded-xl border border-slate-200 divide-y divide-slate-200/80 text-sm">
                    {{-- 1. Nomor Surat --}}
                    <div class="p-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                        <span class="text-xs font-semibold text-slate-500 sm:w-40 flex-shrink-0">Nomor Surat Resmi</span>
                        <span class="font-mono font-bold text-slate-900 sm:text-right">{{ $letter->letter_number }}</span>
                    </div>

                    {{-- 2. Jenis Dokumen --}}
                    <div class="p-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                        <span class="text-xs font-semibold text-slate-500 sm:w-40 flex-shrink-0">Jenis Dokumen</span>
                        <span class="font-bold text-slate-900 sm:text-right">{{ $letter->letterType->name ?? 'Surat Pengantar RT' }}</span>
                    </div>

                    {{-- 3. Pejabat Pengesah --}}
                    <div class="p-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                        <span class="text-xs font-semibold text-slate-500 sm:w-40 flex-shrink-0">Pejabat Pengesah</span>
                        <span class="font-bold text-emerald-800 sm:text-right">
                            {{ $letter->signed_by ?? 'Ketua RT 02' }}
                            @if($letter->is_delegated)
                                <span class="ml-1 inline-flex items-center gap-1 text-[11px] font-semibold bg-sky-100 text-sky-800 border border-sky-200 rounded-full px-2 py-0.5">
                                    <svg class="w-3 h-3 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    a.n. Ketua RT 02 (Delegasi Sekretaris RT)
                                </span>
                            @endif
                        </span>
                    </div>

                    {{-- 4. Waktu TTE --}}
                    <div class="p-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                        <span class="text-xs font-semibold text-slate-500 sm:w-40 flex-shrink-0">Waktu TTE Digital</span>
                        <span class="font-semibold text-slate-800 sm:text-right">
                            {{ $letter->approved_at ? $letter->approved_at->translatedFormat('d F Y, H:i:s') . ' WIB' : '-' }}
                        </span>
                    </div>

                    {{-- 5. Nama Pemohon --}}
                    <div class="p-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                        <span class="text-xs font-semibold text-slate-500 sm:w-40 flex-shrink-0">Nama Pemohon</span>
                        <span class="font-black text-slate-900 sm:text-right text-base">{{ $letter->applicant_name }}</span>
                    </div>

                    {{-- 6. NIK Tersamarkan (Privasi Warga) --}}
                    <div class="p-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                        <span class="text-xs font-semibold text-slate-500 sm:w-40 flex-shrink-0">NIK Pemohon</span>
                        <span class="font-mono font-bold text-slate-900 sm:text-right tracking-wider">
                            {{ $maskedNik }}
                            <span class="text-[11px] font-normal text-slate-500 block sm:inline">(Tersensor demi privasi)</span>
                        </span>
                    </div>

                    {{-- 7. Keperluan Surat --}}
                    <div class="p-3.5 space-y-1">
                        <span class="text-xs font-semibold text-slate-500 block">Keperluan Pengurusan Surat:</span>
                        <div class="text-slate-800 italic bg-white p-2.5 rounded-lg border border-slate-200">
                            "{{ $letter->purpose }}"
                        </div>
                    </div>

                    {{-- 8. Token Identifikasi --}}
                    <div class="p-3.5 space-y-1">
                        <span class="text-xs font-semibold text-slate-500 block">Kode Token TTE (UUID):</span>
                        <span class="font-mono text-xs text-slate-600 block break-all bg-white p-2 rounded-lg border border-slate-200 select-all">
                            {{ $letter->verification_token }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Catatan Keamanan Publik --}}
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-950 text-xs space-y-1 leading-relaxed">
                <span class="font-bold flex items-center gap-1.5 text-amber-900">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    Pemberitahuan Validitas Dokumen:
                </span>
                <p>
                    Informasi di atas dihasilkan langsung dari database resmi RT 02 / RW 03.
                    Jika data pemohon pada kertas cetak fisik tidak cocok dengan nama di atas, dokumen fisik tersebut dinyatakan <strong>PALSU / TIDAK SAH</strong>.
                </p>
            </div>

        @else
            {{-- ======================================================== --}}
            {{-- STATE TIDAK VALID: TOKEN TIDAK TERDAFTAR / PALSU         --}}
            {{-- ======================================================== --}}
            <div class="bg-rose-600 rounded-xl p-5 text-white shadow-md text-center space-y-2">
                <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-white text-rose-700 text-2xl font-black shadow-inner mx-auto">
                    &#10005;
                </div>
                <div>
                    <h2 class="text-base sm:text-lg font-black tracking-tight leading-snug">
                        PERINGATAN: DOKUMEN TIDAK DITEMUKAN ATAU TIDAK VALID
                    </h2>
                    <p class="text-xs font-bold text-rose-100 mt-1 uppercase tracking-wider">
                        Kode token tidak terdaftar atau belum disahkan
                    </p>
                </div>
            </div>

            <div class="bg-rose-50 border-2 border-rose-200 rounded-xl p-5 text-rose-950 text-xs sm:text-sm space-y-3 leading-relaxed">
                <p class="font-semibold text-rose-900">
                    Kode token tanda tangan elektronik berikut tidak terdaftar pada basis data resmi RT 02 / RW 03:
                </p>
                <div class="font-mono text-xs text-rose-800 bg-white p-3 rounded-lg border border-rose-200 break-all select-all">
                    {{ $token }}
                </div>
                <p class="text-rose-800">
                    Harap waspada terhadap indikasi dokumen palsu atau surat yang belum disetujui secara resmi oleh Ketua RT.
                    Silakan hubungi pengurus RT 02 / RW 03 untuk konfirmasi lebih lanjut.
                </p>
            </div>

            <div class="pt-2 text-center">
                <a href="{{ route('home') }}"
                   class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-sm shadow transition min-h-[48px]">
                    &larr; Kembali ke Beranda
                </a>
            </div>
        @endif

        {{-- Footer Kartu --}}
        <div class="border-t border-slate-100 pt-4 text-center text-[11px] text-slate-400">
            Sistem E-Surat Pengantar RT/RW Digital &bull; Dokumen Elektronik Berbasis QR Code TTE
        </div>

    </div>

</div>
@endsection
