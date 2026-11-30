@extends('layouts.guest')

@section('title', 'Persetujuan 1-Tap Surat RT')

@section('content')
<div class="max-w-xl mx-auto px-4 py-8 space-y-6">

    {{-- ============================================================ --}}
    {{-- BADGE HEADER ZERO-NAVIGATION                                 --}}
    {{-- ============================================================ --}}
    <div class="text-center space-y-2">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-100 text-emerald-900 border border-emerald-300">
            <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
            1-Tap WhatsApp Approval Link
        </span>
        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
            Konfirmasi Persetujuan Surat
        </h1>
        <p class="text-sm text-slate-600">
            Periksa data warga di bawah ini sebelum mengesahkan surat pengantar secara elektronik.
        </p>
    </div>

    {{-- ============================================================ --}}
    {{-- KARTU KONFIRMASI UTAMA (SENIOR-FRIENDLY & KONTRAS TINGGI)    --}}
    {{-- ============================================================ --}}
    <div class="bg-white rounded-3xl shadow-md border-2 border-slate-200 p-6 sm:p-8 space-y-6">

        {{-- Pertanyaan Utama Raksasa --}}
        <div class="bg-emerald-50 rounded-2xl p-5 border-2 border-emerald-200 text-center space-y-1.5">
            <span class="text-3xl block">📋✍️</span>
            <h2 class="text-lg sm:text-xl font-black text-emerald-950">
                Setujui {{ $letter->letterType->name }} untuk {{ $letter->applicant_name }}?
            </h2>
            <p class="text-xs sm:text-sm text-emerald-800 font-medium">
                Sistem akan secara otomatis membubuhkan TTE QR Code resmi Ketua RT.
            </p>
        </div>

        {{-- Ringkasan Detail Permohonan --}}
        <div class="space-y-3.5 divide-y divide-slate-100 text-sm">
            <div class="flex justify-between items-center pt-2">
                <span class="text-slate-500 font-medium">Nama Pemohon</span>
                <span class="text-slate-900 font-bold text-base">{{ $letter->applicant_name }}</span>
            </div>
            <div class="flex justify-between items-center pt-2">
                <span class="text-slate-500 font-medium">NIK Pemohon</span>
                <span class="text-slate-900 font-mono font-bold">{{ $maskedNik ?? '-' }}</span>
            </div>
            <div class="flex justify-between items-center pt-2">
                <span class="text-slate-500 font-medium">Jenis Surat</span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-black uppercase bg-blue-100 text-blue-900 border border-blue-200">
                    {{ $letter->letterType->name }}
                </span>
            </div>
            <div class="pt-2 space-y-1">
                <span class="text-slate-500 font-medium block">Keperluan Pengajuan:</span>
                <p class="text-slate-800 font-medium bg-slate-50 p-3 rounded-xl border border-slate-200">
                    "{{ $letter->purpose }}"
                </p>
            </div>
            <div class="flex justify-between items-center pt-2 text-xs text-slate-400">
                <span>Waktu Pengajuan</span>
                <span>{{ $letter->created_at->format('d/m/Y H:i') }} WIB</span>
            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- FORM EKSEKUSI 1-TAP TOMBOL RAKSASA                          --}}
        {{-- ============================================================ --}}
        <form action="{{ url('/quick-approve/' . $token) }}" method="POST" class="space-y-3 pt-2">
            @csrf

            <button type="submit"
                    class="w-full h-16 inline-flex items-center justify-center gap-3 rounded-2xl bg-gradient-to-r from-emerald-600 to-emerald-700 hover:from-emerald-700 hover:to-emerald-800 active:from-emerald-900 active:to-emerald-950 text-white font-black text-lg shadow-lg hover:shadow-xl transition transform active:scale-[0.99] focus:outline-none focus:ring-4 focus:ring-emerald-300">
                <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                </svg>
                <span>YA, SETUJUI SEKARANG</span>
            </button>

            <p class="text-center text-xs text-slate-500">
                🔒 Tautan ini sekali pakai (single-use) dan langsung hangus setelah disetujui.
            </p>
        </form>

    </div>

</div>
@endsection
