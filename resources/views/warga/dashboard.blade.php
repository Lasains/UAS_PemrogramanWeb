@extends('layouts.app')

@section('title', 'Dashboard Saya')

@section('content')
{{-- Container utama: max-w-4xl, responsif 360px+ --}}
<div class="max-w-4xl mx-auto px-4 py-6 space-y-6">

    {{-- ============================================================ --}}
    {{-- WELCOME BANNER                                               --}}
    {{-- ============================================================ --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-0.5">
            <h1 class="text-xl font-bold text-slate-900 leading-snug">
                Selamat Datang,&nbsp;{{ auth()->user()->name }}
            </h1>
            <p class="text-sm text-slate-500">
                No&nbsp;KK:&nbsp;<span class="font-medium text-slate-700">{{ auth()->user()->no_kk ?? '—' }}</span>
                &nbsp;&bull;&nbsp;NIK:&nbsp;<span class="font-medium text-slate-700">{{ auth()->user()->nik }}</span>
            </p>
            <p class="text-xs text-slate-400">
                {{ $letters->count() }} pengajuan tercatat di akun Anda.
            </p>
        </div>

        {{-- Tombol Ajukan Surat Baru — min touch-target 48px --}}
        <a href="{{ url('/warga/surat/create') }}"
           class="inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800
                  text-white font-bold text-base px-6 py-3 rounded-xl shadow-sm transition
                  min-h-[48px] whitespace-nowrap w-full sm:w-auto focus:outline-none focus:ring-2 focus:ring-emerald-500">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2.5"
                 viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Ajukan Surat Baru
        </a>
    </div>

    {{-- ============================================================ --}}
    {{-- DAFTAR RIWAYAT PERMOHONAN                                    --}}
    {{-- ============================================================ --}}
    <div class="space-y-4">
        <h2 class="text-base font-bold text-slate-700 tracking-wide uppercase">
            Riwayat Permohonan
        </h2>

        @forelse($letters as $letter)
            {{-- ======================================================= --}}
            {{-- CARD PERMOHONAN                                          --}}
            {{-- ======================================================= --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-4">

                {{-- Header Kartu: ID / Nomor Surat + Badge Status --}}
                <div class="flex items-start justify-between gap-3 flex-wrap">
                    <div class="space-y-0.5 min-w-0">
                        <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">
                            @if($letter->letter_number)
                                No.&nbsp;Surat:
                                <span class="text-slate-700">{{ $letter->letter_number }}</span>
                            @else
                                Draft &mdash; Belum Dinomori
                            @endif
                        </p>
                        <p class="text-xs text-slate-400">
                            Diajukan:&nbsp;{{ $letter->created_at->translatedFormat('d F Y, H:i') }}&nbsp;WIB
                        </p>
                    </div>

                    {{-- Badge Status --}}
                    @php
                        $badgeMap = [
                            'menunggu'  => 'bg-amber-100 text-amber-800 ring-amber-300',
                            'disetujui' => 'bg-emerald-100 text-emerald-800 ring-emerald-300',
                            'ditolak'   => 'bg-rose-100 text-rose-800 ring-rose-300',
                        ];
                        $badgeLabel = [
                            'menunggu'  => '⏳ Menunggu Verifikasi',
                            'disetujui' => '✅ Disetujui',
                            'ditolak'   => '✖ Ditolak',
                        ];
                        $badgeClass = $badgeMap[$letter->status] ?? 'bg-slate-100 text-slate-700 ring-slate-300';
                        $badgeText  = $badgeLabel[$letter->status] ?? ucfirst($letter->status);
                    @endphp
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold ring-1 {{ $badgeClass }} flex-shrink-0">
                        {{ $badgeText }}
                    </span>
                </div>

                {{-- Rincian Surat --}}
                <div class="grid grid-cols-1 gap-1 text-sm text-slate-700">
                    <div class="flex gap-2">
                        <span class="font-medium text-slate-500 w-28 flex-shrink-0">Jenis Surat</span>
                        <span class="font-semibold">{{ $letter->letterType->name ?? '—' }}</span>
                    </div>
                    <div class="flex gap-2">
                        <span class="font-medium text-slate-500 w-28 flex-shrink-0">Atas Nama</span>
                        <span>{{ $letter->applicant_name }}</span>
                    </div>
                    <div class="flex gap-2">
                        <span class="font-medium text-slate-500 w-28 flex-shrink-0">NIK Pemohon</span>
                        <span>{{ $letter->applicant_nik }}</span>
                    </div>
                    <div class="flex gap-2">
                        <span class="font-medium text-slate-500 w-28 flex-shrink-0">Keperluan</span>
                        <span class="text-slate-600">{{ Str::limit($letter->purpose, 100) }}</span>
                    </div>
                    @if($letter->status === 'disetujui' && $letter->approved_at)
                        <div class="flex gap-2">
                            <span class="font-medium text-slate-500 w-28 flex-shrink-0">Tgl Disetujui</span>
                            <span class="text-emerald-700 font-medium">
                                {{ $letter->approved_at->translatedFormat('d F Y, H:i') }}&nbsp;WIB
                            </span>
                        </div>
                    @endif
                </div>

                {{-- --------------------------------------------------- --}}
                {{-- CATATAN PENOLAKAN (hanya tampil jika status=ditolak)  --}}
                {{-- --------------------------------------------------- --}}
                @if($letter->status === 'ditolak' && $letter->rejection_reason)
                    <div class="rounded-lg bg-rose-50 border border-rose-200 p-4 space-y-1">
                        <p class="text-xs font-bold text-rose-700 uppercase tracking-wide flex items-center gap-1">
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                                 viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                            </svg>
                            Catatan Penolakan dari RT
                        </p>
                        <p class="text-sm text-rose-800 font-medium leading-relaxed">
                            {{ $letter->rejection_reason }}
                        </p>
                    </div>
                @endif

                {{-- --------------------------------------------------- --}}
                {{-- TOMBOL AKSI RESPONSIF                                --}}
                {{-- --------------------------------------------------- --}}
                <div class="flex flex-col sm:flex-row gap-2 pt-1">

                    @if($letter->status === 'menunggu')
                        {{-- Batalkan Permohonan --}}
                        <form method="POST" action="{{ route('warga.surat.destroy', $letter) }}"
                              onsubmit="return confirm('Apakah Anda yakin ingin membatalkan permohonan surat ini?')"
                              class="w-full sm:w-auto">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5
                                           border border-rose-400 text-rose-600 font-semibold text-sm
                                           px-4 py-2.5 rounded-lg hover:bg-rose-50 active:bg-rose-100
                                           transition min-h-[44px] focus:outline-none focus:ring-2 focus:ring-rose-400">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                                     viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                                Batalkan Permohonan
                            </button>
                        </form>

                    @elseif($letter->status === 'disetujui')
                        {{-- Unduh PDF Resmi --}}
                        <a href="{{ url('/warga/surat/' . $letter->id . '/download') }}"
                           class="w-full sm:w-auto inline-flex items-center justify-center gap-2
                                  bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white
                                  font-semibold text-sm px-5 py-2.5 rounded-lg shadow-sm
                                  transition min-h-[44px] focus:outline-none focus:ring-2 focus:ring-blue-400">
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                                 viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Unduh PDF Resmi
                        </a>

                        {{-- Verifikasi QR --}}
                        @if($letter->verification_token)
                            <a href="{{ url('/verifikasi-surat/' . $letter->verification_token) }}"
                               target="_blank" rel="noopener"
                               class="w-full sm:w-auto inline-flex items-center justify-center gap-2
                                      border border-emerald-500 text-emerald-700 font-semibold text-sm
                                      px-4 py-2.5 rounded-lg hover:bg-emerald-50 active:bg-emerald-100
                                      transition min-h-[44px] focus:outline-none focus:ring-2 focus:ring-emerald-400">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                                     viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M12 4a8 8 0 100 16A8 8 0 0012 4zm0 0v4m0 4h.01"/>
                                </svg>
                                Cek Validasi QR
                            </a>
                        @endif

                    @elseif($letter->status === 'ditolak')
                        {{-- Ajukan Ulang --}}
                        <a href="{{ url('/warga/surat/create') }}"
                           class="w-full sm:w-auto inline-flex items-center justify-center gap-2
                                  bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white
                                  font-semibold text-sm px-5 py-2.5 rounded-lg shadow-sm
                                  transition min-h-[44px] focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                                 viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            Ajukan Ulang
                        </a>
                    @endif

                </div>
            </div>{{-- /card --}}

        @empty
            {{-- ======================================================= --}}
            {{-- EMPTY STATE                                              --}}
            {{-- ======================================================= --}}
            <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center space-y-4">
                <div class="mx-auto w-14 h-14 rounded-full bg-slate-100 flex items-center justify-center">
                    <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5"
                         viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                    </svg>
                </div>
                <div class="space-y-1">
                    <p class="text-base font-semibold text-slate-700">Belum Ada Riwayat Pengajuan</p>
                    <p class="text-sm text-slate-500 max-w-xs mx-auto">
                        Anda belum memiliki riwayat pengajuan surat.
                        Klik tombol hijau di atas untuk membuat permohonan pertama.
                    </p>
                </div>
                <a href="{{ url('/warga/surat/create') }}"
                   class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white
                          font-bold px-6 py-3 rounded-xl shadow-sm transition min-h-[48px]
                          focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5"
                         viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    Buat Permohonan Pertama
                </a>
            </div>
        @endforelse
    </div>{{-- /space-y-4 --}}

</div>{{-- /max-w-4xl --}}
@endsection
