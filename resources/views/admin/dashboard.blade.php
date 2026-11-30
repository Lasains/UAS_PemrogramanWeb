@extends('layouts.app')

@section('title', 'Dashboard Pengurus RT 02')

@section('content')
<div class="max-w-5xl mx-auto px-4 py-6 space-y-6">

    {{-- ============================================================ --}}
    {{-- WELCOME BANNER PENGURUS RT                                    --}}
    {{-- ============================================================ --}}
    <div class="bg-gradient-to-r from-emerald-800 to-emerald-700 rounded-2xl shadow-sm p-6 text-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-900/60 text-emerald-200 border border-emerald-600/40">
                Panel Administrasi RT 02 / RW 03
            </span>
            <h1 class="text-2xl font-black text-white tracking-tight">
                Halo, {{ auth()->user()->name }}
            </h1>
            <p class="text-sm text-emerald-100/90 max-w-xl">
                Pantau permohonan surat warga lingkungan RT 02. Segera periksa dokumen yang menunggu verifikasi.
            </p>
        </div>

        <div class="flex flex-col sm:flex-row gap-2.5 flex-shrink-0">
            <a href="{{ url('/admin/permohonan?status=menunggu') }}"
               class="inline-flex items-center justify-center gap-2 bg-amber-500 hover:bg-amber-600 active:bg-amber-700 text-slate-950 font-bold text-sm px-5 py-3 rounded-xl shadow transition min-h-[48px]">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-950 animate-pulse"></span>
                Antrean Menunggu ({{ $stats['menunggu'] }})
            </a>
            <a href="{{ url('/admin/permohonan/walk-in') }}"
               class="inline-flex items-center justify-center gap-2 bg-white/10 hover:bg-white/20 text-white font-bold text-sm px-4 py-3 rounded-xl border border-white/20 transition min-h-[48px]">
                + Input Walk-in
            </a>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- STATISTIK KARTU BESAR (SENIOR-FRIENDLY)                       --}}
    {{-- ============================================================ --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">

        {{-- 1. Menunggu Verifikasi --}}
        <a href="{{ url('/admin/permohonan?status=menunggu') }}"
           class="group bg-white rounded-2xl p-5 border-2 {{ $stats['menunggu'] > 0 ? 'border-amber-400 bg-amber-50/30' : 'border-slate-200' }} shadow-sm hover:shadow-md transition flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-amber-800">Menunggu</span>
                <span class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center font-bold text-sm">⏳</span>
            </div>
            <div class="mt-3">
                <span class="text-3xl sm:text-4xl font-black text-slate-900 group-hover:text-amber-700 transition">
                    {{ $stats['menunggu'] }}
                </span>
                <p class="text-xs text-slate-500 mt-1 font-medium">Perlu ditinjau RT</p>
            </div>
        </a>

        {{-- 2. Disetujui --}}
        <a href="{{ url('/admin/permohonan?status=disetujui') }}"
           class="group bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:shadow-md transition flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-800">Disetujui</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-sm">✓</span>
            </div>
            <div class="mt-3">
                <span class="text-3xl sm:text-4xl font-black text-slate-900 group-hover:text-emerald-700 transition">
                    {{ $stats['disetujui'] }}
                </span>
                <p class="text-xs text-slate-500 mt-1 font-medium">Surat diterbitkan</p>
            </div>
        </a>

        {{-- 3. Ditolak --}}
        <a href="{{ url('/admin/permohonan?status=ditolak') }}"
           class="group bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:shadow-md transition flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-rose-800">Ditolak</span>
                <span class="w-8 h-8 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center font-bold text-sm">✕</span>
            </div>
            <div class="mt-3">
                <span class="text-3xl sm:text-4xl font-black text-slate-900 group-hover:text-rose-700 transition">
                    {{ $stats['ditolak'] }}
                </span>
                <p class="text-xs text-slate-500 mt-1 font-medium">Berkas tidak sesuai</p>
            </div>
        </a>

        {{-- 4. Total Surat --}}
        <a href="{{ url('/admin/permohonan?status=semua') }}"
           class="group bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:shadow-md transition flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Total Surat</span>
                <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-sm">📄</span>
            </div>
            <div class="mt-3">
                <span class="text-3xl sm:text-4xl font-black text-slate-900 group-hover:text-emerald-700 transition">
                    {{ $stats['total'] }}
                </span>
                <p class="text-xs text-slate-500 mt-1 font-medium">Semua arsip permohonan</p>
            </div>
        </a>

    </div>

    {{-- ============================================================ --}}
    {{-- ANTREAN TERBARU (CARD-VIEW VERTIKAL)                          --}}
    {{-- ============================================================ --}}
    <div class="space-y-4 pt-2">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Antrean Permohonan Terbaru</h2>
                <p class="text-xs text-slate-500">Tinjauan cepat 5 permohonan terkini dari warga.</p>
            </div>
            <a href="{{ url('/admin/permohonan') }}"
               class="text-sm font-bold text-emerald-700 hover:text-emerald-800 transition flex items-center gap-1 min-h-[44px]">
                Buka Semua Antrean &rarr;
            </a>
        </div>

        @forelse($recentLetters as $letter)
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
                {{-- Baris Atas: Kode Surat & Badge Status --}}
                <div class="flex items-start justify-between gap-3 flex-wrap">
                    <div class="space-y-0.5">
                        <span class="inline-block px-2.5 py-1 rounded-md text-xs font-mono font-bold bg-slate-100 text-slate-700">
                            #SRT-{{ str_pad($letter->id, 3, '0', STR_PAD_LEFT) }}
                        </span>
                        <h3 class="text-base font-bold text-slate-900">
                            {{ $letter->letterType->name ?? 'Surat Pengantar RT' }}
                        </h3>
                        <p class="text-xs text-slate-500">
                            Diajukan {{ $letter->created_at->diffForHumans() }} ({{ $letter->created_at->translatedFormat('d M Y, H:i') }} WIB)
                        </p>
                    </div>

                    {{-- Badge Status --}}
                    @php
                        $badgeClasses = [
                            'menunggu'  => 'bg-amber-100 text-amber-900 border-amber-300',
                            'disetujui' => 'bg-emerald-100 text-emerald-900 border-emerald-300',
                            'ditolak'   => 'bg-rose-100 text-rose-900 border-rose-300',
                        ];
                        $badgeLabels = [
                            'menunggu'  => '⏳ Menunggu',
                            'disetujui' => '✅ Disetujui',
                            'ditolak'   => '✕ Ditolak',
                        ];
                    @endphp
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $badgeClasses[$letter->status] ?? 'bg-slate-100 text-slate-700 border-slate-300' }}">
                        {{ $badgeLabels[$letter->status] ?? ucfirst($letter->status) }}
                    </span>
                </div>

                {{-- Detail Pemohon & Keperluan --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm pt-1 border-t border-slate-100">
                    <div>
                        <span class="text-xs font-medium text-slate-400 block">Pemohon:</span>
                        <span class="font-bold text-slate-900">{{ $letter->applicant_name }}</span>
                        <span class="text-xs text-slate-500 block">NIK: {{ $letter->applicant_nik }}</span>
                    </div>
                    <div>
                        <span class="text-xs font-medium text-slate-400 block">Keperluan:</span>
                        <p class="text-slate-700 line-clamp-2">{{ $letter->purpose }}</p>
                    </div>
                </div>

                {{-- Tombol Buka Lampiran Berkas --}}
                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                    <span class="text-xs font-semibold text-slate-400 mr-1">Berkas:</span>
                    @if($letter->ktp_file_path)
                        <a href="{{ route('attachment.ktp', $letter) }}" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-semibold border border-blue-200 transition min-h-[44px]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            Foto KTP
                        </a>
                    @endif
                    @if($letter->kk_file_path)
                        <a href="{{ route('attachment.kk', $letter) }}" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-semibold border border-blue-200 transition min-h-[44px]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            Foto KK
                        </a>
                    @endif
                </div>

                {{-- Tautan Aksi ke Detail Permohonan --}}
                <div class="pt-2">
                    <a href="{{ route('admin.permohonan.show', $letter) }}"
                       class="inline-flex items-center justify-center w-full py-2.5 px-4 rounded-xl text-sm font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800 transition min-h-[44px]">
                        Tinjau Berkas & Keputusan RT &rarr;
                    </a>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-8 text-center space-y-2">
                <span class="text-3xl">📭</span>
                <p class="font-bold text-slate-700">Belum Ada Permohonan Masuk</p>
                <p class="text-xs text-slate-500">Saat warga mengajukan surat pengantar, kartu permohonan akan tampil di sini.</p>
            </div>
        @endforelse
    </div>

</div>
@endsection
