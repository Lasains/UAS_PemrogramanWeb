@extends('layouts.guest')

@section('title', 'Surat Berhasil Disetujui')

@section('content')
<div class="max-w-xl mx-auto px-4 py-10 space-y-6">

    <div class="bg-white rounded-3xl shadow-lg border-2 border-emerald-200 p-6 sm:p-8 text-center space-y-6">

        {{-- Checkmark Icon --}}
        <div class="w-20 h-20 mx-auto rounded-full bg-emerald-100 border-4 border-emerald-300 flex items-center justify-center text-4xl shadow-sm">
            ✅
        </div>

        <div class="space-y-2">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-100 text-emerald-900 border border-emerald-300">
                Surat Resmi Terbit
            </span>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                Persetujuan Berhasil!
            </h1>
            <p class="text-sm text-slate-600 max-w-md mx-auto">
                Surat permohonan telah berhasil disahkan secara digital dan tercatat di database RT 02.
            </p>
        </div>

        {{-- Ringkasan Dokumen yang Terbit --}}
        <div class="bg-slate-50 rounded-2xl p-5 border border-slate-200 text-left text-sm space-y-2.5">
            <div class="flex justify-between items-center">
                <span class="text-slate-500 font-medium">Nomor Surat Resmi</span>
                <span class="text-emerald-900 font-mono font-black text-base">{{ $letter->letter_number }}</span>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-slate-500 font-medium">Pemohon</span>
                <span class="text-slate-900 font-bold">{{ $letter->applicant_name }}</span>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-slate-500 font-medium">Jenis Surat</span>
                <span class="text-slate-900 font-bold">{{ $letter->letterType->name }}</span>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-slate-500 font-medium">Penandatangan TTE</span>
                <span class="text-slate-900 font-bold">{{ $letter->signed_by }}</span>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-slate-500 font-medium">Waktu Disahkan</span>
                <span class="text-slate-900 font-mono text-xs">{{ $letter->approved_at?->format('d/m/Y H:i:s') }} WIB</span>
            </div>
        </div>

        {{-- Tombol Aksi Lanjutan --}}
        <div class="space-y-3 pt-2">
            {{-- Tombol Unduh / Lihat PDF --}}
            <a href="{{ url('/admin/surat/' . $letter->id . '/pdf') }}" target="_blank"
               class="w-full h-14 inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white font-bold text-base shadow transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Buka / Cetak PDF Resmi (TTE)
            </a>

            {{-- Tombol WhatsApp --}}
            @if($letter->whatsapp_url)
                <a href="{{ $letter->whatsapp_url }}" target="_blank"
                   class="w-full h-14 inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 active:bg-emerald-700 text-white font-bold text-base shadow transition">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/></svg>
                    Kirim Notifikasi WA ke Warga
                </a>
            @endif

            @if(auth()->check() && auth()->user()->isAdminRt())
                <a href="{{ route('admin.permohonan.index') }}"
                   class="inline-block text-sm font-bold text-slate-500 hover:text-slate-800 transition pt-2">
                    &larr; Kembali ke Daftar Permohonan RT
                </a>
            @endif
        </div>

    </div>

</div>
@endsection
