@extends('layouts.app')

@section('title', 'Detail Permohonan #' . str_pad($letter->id, 3, '0', STR_PAD_LEFT) . ' - RT 02')

@section('content')
<div class="max-w-4xl mx-auto px-4 py-6 space-y-6">

    {{-- ============================================================ --}}
    {{-- NAVIGASI KEMBALI & BREADCRUMB                                --}}
    {{-- ============================================================ --}}
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.permohonan.index') }}"
           class="inline-flex items-center gap-2 text-sm font-bold text-emerald-800 hover:text-emerald-950 transition min-h-[44px]">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Kembali ke Daftar Antrean
        </a>

        <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-md bg-slate-100 text-slate-700">
            #SRT-{{ str_pad($letter->id, 3, '0', STR_PAD_LEFT) }}
        </span>
    </div>

    {{-- ============================================================ --}}
    {{-- KARTU UTAMA: DETAIL PERMOHONAN                               --}}
    {{-- ============================================================ --}}
    <div class="bg-white rounded-2xl border-2 border-slate-200 shadow-sm p-6 space-y-5">

        {{-- Header: Jenis Surat & Badge Status --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
            <div class="space-y-1">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 block">
                    Detail Pengajuan Surat Warga
                </span>
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">
                    {{ $letter->letterType->name ?? 'Surat Pengantar RT' }}
                </h1>
                <p class="text-xs text-slate-500">
                    Diajukan pada: <strong class="text-slate-700">{{ $letter->created_at->translatedFormat('d F Y, H:i') }} WIB</strong>
                    ({{ $letter->created_at->diffForHumans() }})
                </p>
            </div>

            {{-- Badge Status --}}
            @php
                $badgeClasses = [
                    'menunggu'  => 'bg-amber-100 text-amber-950 border-amber-300 ring-2 ring-amber-200',
                    'disetujui' => 'bg-emerald-100 text-emerald-950 border-emerald-300 ring-2 ring-emerald-200',
                    'ditolak'   => 'bg-rose-100 text-rose-950 border-rose-300 ring-2 ring-rose-200',
                ];
                $badgeLabels = [
                    'menunggu'  => '⏳ MENUNGGU VERIFIKASI',
                    'disetujui' => '✅ TELAH DISETUJUI',
                    'ditolak'   => '✕ PERMOHONAN DITOLAK',
                ];
            @endphp
            <span class="inline-flex items-center px-4 py-2 rounded-full text-xs font-black uppercase tracking-wider border {{ $badgeClasses[$letter->status] ?? 'bg-slate-100 text-slate-800 border-slate-300' }}">
                {{ $badgeLabels[$letter->status] ?? $letter->status }}
            </span>
        </div>

        {{-- Grid Data Pemohon (Senior-Friendly, Besar & Jelas) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm bg-slate-50 p-4 rounded-xl border border-slate-200">
            <div>
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block">Nama Lengkap Pemohon</span>
                <span class="text-base font-black text-slate-900 block mt-0.5">{{ $letter->applicant_name }}</span>
            </div>

            <div>
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block">Nomor Induk Kependudukan (NIK)</span>
                <span class="text-base font-mono font-bold text-slate-900 block mt-0.5">{{ $letter->applicant_nik }}</span>
            </div>

            <div>
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block">Nomor Kartu Keluarga (KK)</span>
                <span class="text-base font-mono font-bold text-slate-900 block mt-0.5">{{ $letter->user->no_kk ?? '-' }}</span>
            </div>

            <div>
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block">Nomor WhatsApp Warga</span>
                <span class="text-base font-bold text-slate-900 block mt-0.5">{{ $letter->user->phone ?? '-' }}</span>
            </div>

            <div class="sm:col-span-2 pt-2 border-t border-slate-200">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1">Keperluan Pengurusan Surat</span>
                <div class="bg-white p-3.5 rounded-xl border border-slate-200 text-slate-800 text-sm font-medium leading-relaxed">
                    "{{ $letter->purpose }}"
                </div>
            </div>
        </div>

        {{-- Info Tambahan Jika Surat Sudah Disetujui --}}
        @if($letter->status === 'disetujui')
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-950 space-y-1">
                <span class="text-xs font-black uppercase tracking-wider text-emerald-800 block">Informasi Tanda Tangan Elektronik:</span>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                    <div>
                        <span class="text-emerald-700 font-semibold">Nomor Surat Resmi:</span>
                        <span class="font-bold font-mono">{{ $letter->letter_number }}</span>
                    </div>
                    <div>
                        <span class="text-emerald-700 font-semibold">Penandatangan:</span>
                        <span class="font-bold">{{ $letter->signed_by ?? 'Ketua RT 02' }}</span>
                    </div>
                    <div>
                        <span class="text-emerald-700 font-semibold">Waktu Disahkan:</span>
                        <span class="font-bold">{{ $letter->approved_at ? $letter->approved_at->translatedFormat('d F Y, H:i') . ' WIB' : '-' }}</span>
                    </div>
                    <div>
                        <span class="text-emerald-700 font-semibold">Token Validasi:</span>
                        <span class="font-mono text-[11px]">{{ $letter->verification_token }}</span>
                    </div>
                </div>
            </div>
        @endif

        {{-- Catatan Penolakan (Jika status Ditolak) --}}
        @if($letter->status === 'ditolak' && $letter->rejection_reason)
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-950 space-y-1">
                <span class="text-xs font-black uppercase tracking-wider text-rose-700 block">Alasan Penolakan:</span>
                <p class="text-sm font-semibold">{{ $letter->rejection_reason }}</p>
            </div>
        @endif

    </div>

    {{-- ============================================================ --}}
    {{-- LEMBAR KETENTUAN PERSYARATAN RT (LetterTypeSeeder)           --}}
    {{-- ============================================================ --}}
    <div class="bg-emerald-50/90 border-2 border-emerald-300 rounded-2xl p-5 space-y-3">
        <div class="flex items-center justify-between pb-2.5 border-b border-emerald-200">
            <div class="flex items-center gap-2.5">
                <span class="text-2xl">📋</span>
                <div>
                    <h2 class="text-sm font-black text-slate-900 tracking-tight">
                        Daftar Persyaratan Resmi RT: {{ $letter->letterType->name ?? 'Surat Pengantar RT' }}
                    </h2>
                    <p class="text-xs text-emerald-800">
                        Pastikan warga telah memenuhi butir-butir persyaratan di bawah sebelum Anda menyetujui permohonan ini.
                    </p>
                </div>
            </div>
            <span class="text-[11px] font-black px-3 py-1 rounded-full bg-emerald-200 text-emerald-950 uppercase tracking-wider">
                Pedoman Verifikasi
            </span>
        </div>

        @if(!empty($letter->letterType->requirements_list))
            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                @foreach($letter->letterType->requirements_list as $reqItem)
                    <li class="flex items-start gap-2 bg-white/80 p-2.5 rounded-xl border border-emerald-200 text-xs sm:text-sm text-slate-800 font-medium shadow-2xs">
                        <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-emerald-600 text-white text-[11px] font-bold flex-shrink-0 mt-0.5">✓</span>
                        <span>{{ $reqItem }}</span>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="text-xs text-slate-500 italic">Tidak ada rincian persyaratan khusus.</p>
        @endif
    </div>

    {{-- ============================================================ --}}
    {{-- PRATINJAU BERKAS LAMPIRAN: KTP, KK, & DOKUMEN PENDUKUNG      --}}
    {{-- ============================================================ --}}
    <div class="space-y-4">
        <div>
            <h2 class="text-lg font-black text-slate-900 tracking-tight">
                Pratinjau Berkas Lampiran
            </h2>
            <p class="text-xs text-slate-500">
                Periksa kejelasan foto dan kecocokan data NIK/KK serta dokumen pendukung sebelum membuat keputusan.
            </p>
        </div>

        <div class="grid grid-cols-1 {{ $letter->lampiran_file_path ? 'md:grid-cols-3' : 'md:grid-cols-2' }} gap-5">

            {{-- 1. Kartu Pratinjau KTP --}}
            <div class="bg-white rounded-2xl border-2 border-slate-200 shadow-sm p-5 space-y-3 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                        <span class="font-bold text-slate-800 text-sm">Lampiran 1: Foto KTP</span>
                        @if($letter->ktp_file_path)
                            <a href="{{ route('attachment.ktp', $letter) }}" target="_blank"
                               class="text-xs font-bold text-blue-600 hover:text-blue-800 flex items-center gap-1">
                                Buka di Tab Baru &rarr;
                            </a>
                        @endif
                    </div>

                    <div class="mt-3">
                        @if($letter->ktp_file_path)
                            @php
                                $ktpExt = strtolower(pathinfo($letter->ktp_file_path, PATHINFO_EXTENSION));
                            @endphp

                            @if(in_array($ktpExt, ['jpg', 'jpeg', 'png', 'webp']))
                                <a href="{{ route('attachment.ktp', $letter) }}" target="_blank" class="block group relative overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                                    <img src="{{ route('attachment.ktp', $letter) }}"
                                         alt="Foto KTP {{ $letter->applicant_name }}"
                                         class="w-full max-h-72 object-contain mx-auto transition duration-200 group-hover:scale-105"
                                         loading="lazy">
                                    <div class="absolute inset-0 bg-slate-900/20 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white text-xs font-bold">
                                        Klik untuk perbesar
                                    </div>
                                </a>
                            @else
                                <div class="p-6 rounded-xl border-2 border-dashed border-slate-200 bg-slate-50 text-center space-y-2">
                                    <span class="text-3xl">📄</span>
                                    <p class="text-xs font-bold text-slate-700">Dokumen PDF KTP</p>
                                    <a href="{{ route('attachment.ktp', $letter) }}" target="_blank"
                                       class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-blue-600 text-white text-xs font-bold shadow hover:bg-blue-700 transition">
                                        Buka Dokumen PDF
                                    </a>
                                </div>
                            @endif
                        @else
                            <div class="p-6 rounded-xl border border-slate-200 bg-slate-50 text-center text-xs text-slate-400 italic">
                                Berkas KTP tidak dilampirkan
                            </div>
                        @endif
                    </div>
                </div>

                @if($letter->ktp_file_path)
                    <div class="pt-2">
                        <a href="{{ route('attachment.ktp', $letter) }}" target="_blank"
                           class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-blue-50 text-blue-700 font-bold text-xs hover:bg-blue-100 border border-blue-200 transition min-h-[44px]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            Buka Foto KTP Ukuran Asli
                        </a>
                    </div>
                @endif
            </div>

            {{-- 2. Kartu Pratinjau KK --}}
            <div class="bg-white rounded-2xl border-2 border-slate-200 shadow-sm p-5 space-y-3 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                        <span class="font-bold text-slate-800 text-sm">Lampiran 2: Foto Kartu Keluarga (KK)</span>
                        @if($letter->kk_file_path)
                            <a href="{{ route('attachment.kk', $letter) }}" target="_blank"
                               class="text-xs font-bold text-blue-600 hover:text-blue-800 flex items-center gap-1">
                                Buka di Tab Baru &rarr;
                            </a>
                        @endif
                    </div>

                    <div class="mt-3">
                        @if($letter->kk_file_path)
                            @php
                                $kkExt = strtolower(pathinfo($letter->kk_file_path, PATHINFO_EXTENSION));
                            @endphp

                            @if(in_array($kkExt, ['jpg', 'jpeg', 'png', 'webp']))
                                <a href="{{ route('attachment.kk', $letter) }}" target="_blank" class="block group relative overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                                    <img src="{{ route('attachment.kk', $letter) }}"
                                         alt="Foto KK {{ $letter->applicant_name }}"
                                         class="w-full max-h-72 object-contain mx-auto transition duration-200 group-hover:scale-105"
                                         loading="lazy">
                                    <div class="absolute inset-0 bg-slate-900/20 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white text-xs font-bold">
                                        Klik untuk perbesar
                                    </div>
                                </a>
                            @else
                                <div class="p-6 rounded-xl border-2 border-dashed border-slate-200 bg-slate-50 text-center space-y-2">
                                    <span class="text-3xl">📄</span>
                                    <p class="text-xs font-bold text-slate-700">Dokumen PDF KK</p>
                                    <a href="{{ route('attachment.kk', $letter) }}" target="_blank"
                                       class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-blue-600 text-white text-xs font-bold shadow hover:bg-blue-700 transition">
                                        Buka Dokumen PDF
                                    </a>
                                </div>
                            @endif
                        @else
                            <div class="p-6 rounded-xl border border-slate-200 bg-slate-50 text-center text-xs text-slate-400 italic">
                                Berkas KK tidak dilampirkan
                            </div>
                        @endif
                    </div>
                </div>

                @if($letter->kk_file_path)
                    <div class="pt-2">
                        <a href="{{ route('attachment.kk', $letter) }}" target="_blank"
                           class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-blue-50 text-blue-700 font-bold text-xs hover:bg-blue-100 border border-blue-200 transition min-h-[44px]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            Buka Foto KK Ukuran Asli
                        </a>
                    </div>
                @endif
            </div>

            {{-- 3. Kartu Pratinjau Dokumen Pendukung Tambahan (jika diunggah) --}}
            @if($letter->lampiran_file_path)
                <div class="bg-white rounded-2xl border-2 border-slate-200 shadow-sm p-5 space-y-3 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                            <span class="font-bold text-slate-800 text-sm">Lampiran 3: Berkas Pendukung</span>
                            <a href="{{ route('attachment.lampiran', $letter) }}" target="_blank"
                               class="text-xs font-bold text-blue-600 hover:text-blue-800 flex items-center gap-1">
                                Buka di Tab Baru &rarr;
                            </a>
                        </div>

                        <div class="mt-3">
                            @php
                                $lampiranExt = strtolower(pathinfo($letter->lampiran_file_path, PATHINFO_EXTENSION));
                            @endphp

                            @if(in_array($lampiranExt, ['jpg', 'jpeg', 'png', 'webp']))
                                <a href="{{ route('attachment.lampiran', $letter) }}" target="_blank" class="block group relative overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                                    <img src="{{ route('attachment.lampiran', $letter) }}"
                                         alt="Berkas Pendukung {{ $letter->applicant_name }}"
                                         class="w-full max-h-72 object-contain mx-auto transition duration-200 group-hover:scale-105"
                                         loading="lazy">
                                    <div class="absolute inset-0 bg-slate-900/20 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white text-xs font-bold">
                                        Klik untuk perbesar
                                    </div>
                                </a>
                            @else
                                <div class="p-6 rounded-xl border-2 border-dashed border-slate-200 bg-slate-50 text-center space-y-2">
                                    <span class="text-3xl">📄</span>
                                    <p class="text-xs font-bold text-slate-700">Dokumen PDF Pendukung</p>
                                    <a href="{{ route('attachment.lampiran', $letter) }}" target="_blank"
                                       class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-blue-600 text-white text-xs font-bold shadow hover:bg-blue-700 transition">
                                        Buka Dokumen PDF
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="pt-2">
                        <a href="{{ route('attachment.lampiran', $letter) }}" target="_blank"
                           class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-blue-50 text-blue-700 font-bold text-xs hover:bg-blue-100 border border-blue-200 transition min-h-[44px]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            Buka Berkas Ukuran Asli
                        </a>
                    </div>
                </div>
            @endif

        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- BLOK KEPUTUSAN RT: DUA TOMBOL RAKSASA KONTRAS TINGGI         --}}
    {{-- ============================================================ --}}
    <div class="bg-white rounded-2xl border-2 {{ $letter->status === 'menunggu' ? 'border-emerald-300 ring-4 ring-emerald-100' : 'border-slate-200' }} shadow-md p-6 space-y-4">
        <div>
            <h2 class="text-lg font-black text-slate-900 tracking-tight">
                Keputusan Pengurus RT
            </h2>
            <p class="text-xs text-slate-500">
                Pilih tindakan yang akan diambil untuk permohonan surat ini.
            </p>
        </div>

        @if($letter->status === 'menunggu')
            <div class="space-y-3 pt-1">
                {{-- Tombol Setujui Raksasa (Senior-Grade 56px) --}}
                <form method="POST" action="{{ route('admin.permohonan.approve', $letter) }}"
                      onsubmit="return confirm('Sahkan dan tanda tangani surat pengantar ini secara elektronik?')">
                    @csrf
                    <button type="submit"
                            class="w-full h-14 inline-flex items-center justify-center gap-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white font-black text-lg shadow-lg hover:shadow-xl transition focus:outline-none focus:ring-4 focus:ring-emerald-300">
                        <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        SETUJUI & TANDA TANGANI DIGITAL
                    </button>
                </form>

                {{-- Tombol Tolak Kontras (48px) --}}
                <button type="button"
                        onclick="openRejectModal({{ $letter->id }}, '{{ addslashes($letter->applicant_name) }}')"
                        class="w-full h-12 inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 hover:bg-rose-700 active:bg-rose-800 text-white font-bold text-base shadow transition focus:outline-none focus:ring-4 focus:ring-rose-300">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    TOLAK PERMOHONAN
                </button>
            </div>

        @elseif($letter->status === 'disetujui')
            <div class="flex flex-col sm:flex-row gap-3 pt-1">
                {{-- Tombol Unduh PDF --}}
                <a href="{{ url('/admin/surat/' . $letter->id . '/pdf') }}" target="_blank"
                   class="flex-1 h-14 inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-base shadow transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Cetak / Unduh PDF Resmi
                </a>

                {{-- Tombol WhatsApp --}}
                @if($letter->whatsapp_url)
                    <a href="{{ $letter->whatsapp_url }}" target="_blank"
                       class="flex-1 h-14 inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-base shadow transition">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/></svg>
                        Kirim Notifikasi WA
                    </a>
                @endif
            </div>

        @elseif($letter->status === 'ditolak')
            <div class="p-4 bg-slate-50 rounded-xl text-center text-sm text-slate-500 font-medium">
                Surat ini berstatus <strong class="text-rose-700">Ditolak</strong>. Tidak ada aksi lanjutan yang diperlukan.
            </div>
        @endif
    </div>

</div>

{{-- ============================================================ --}}
{{-- MODAL TOLAK PERMOHONAN                                       --}}
{{-- ============================================================ --}}
<div id="reject-modal" class="fixed inset-0 z-50 hidden transition-opacity">
    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeRejectModal()"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4 z-10">
        <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-6 space-y-4 border border-slate-200">
            <div class="flex items-start justify-between">
                <div>
                    <h3 class="text-lg font-black text-slate-900">Tolak Permohonan Surat</h3>
                    <p class="text-xs text-slate-500 mt-0.5" id="reject-modal-subtitle">
                        Masukkan alasan penolakan untuk warga.
                    </p>
                </div>
                <button type="button" onclick="closeRejectModal()" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold flex items-center justify-center">
                    ✕
                </button>
            </div>

            <form id="reject-form" method="POST" action="" class="space-y-4">
                @csrf
                <div>
                    <label for="rejection_reason" class="block text-sm font-bold text-slate-700 mb-1">
                        Alasan Penolakan <span class="text-rose-600">*</span>
                    </label>
                    <textarea id="rejection_reason" name="rejection_reason" rows="3" required minlength="5"
                              placeholder="Contoh: Foto KTP buram dan tidak terbaca jelas, mohon unggah ulang dengan pencahayaan terang."
                              class="w-full px-4 py-3 rounded-xl border {{ $errors->has('rejection_reason') ? 'border-rose-500 ring-2 ring-rose-200' : 'border-slate-300' }} text-sm focus:ring-2 focus:ring-rose-500 focus:border-rose-500 outline-none">{{ old('rejection_reason') }}</textarea>
                    @error('rejection_reason')
                        <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-slate-500 mt-1">Alasan ini akan langsung tampil di dashboard warga pemohon.</p>
                </div>

                <div class="flex flex-col sm:flex-row gap-2 pt-2">
                    <button type="button" onclick="closeRejectModal()"
                            class="flex-1 h-12 rounded-xl border border-slate-300 font-bold text-slate-700 hover:bg-slate-50 transition">
                        Batal
                    </button>
                    <button type="submit"
                            class="flex-1 h-12 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold transition">
                        Kirim Penolakan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openRejectModal(letterId, applicantName) {
        const modal = document.getElementById('reject-modal');
        const form = document.getElementById('reject-form');
        const subtitle = document.getElementById('reject-modal-subtitle');

        form.action = '/admin/permohonan/' + letterId + '/reject';
        subtitle.textContent = 'Pemohon: ' + applicantName;
        modal.classList.remove('hidden');
    }

    function closeRejectModal() {
        document.getElementById('reject-modal').classList.add('hidden');
    }
</script>
@endsection
