@extends('layouts.app')

@section('title', 'Laporan Rekap Surat Bulanan — RT 02')

@section('content')
<div class="max-w-5xl mx-auto px-4 py-6 space-y-6">

    {{-- ============================================================ --}}
    {{-- HEADER LAPORAN                                                --}}
    {{-- ============================================================ --}}
    <div class="bg-gradient-to-r from-slate-800 to-slate-700 rounded-2xl shadow-sm p-6 text-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-slate-900/60 text-slate-300 border border-slate-600/40">
                Panel Administrasi RT 02 / RW 03
            </span>
            <h1 class="text-2xl font-black text-white tracking-tight">
                📊 Laporan Rekap Data Surat
            </h1>
            <p class="text-sm text-slate-300 max-w-xl">
                Rekapitulasi jumlah surat pengantar per bulan beserta rincian status dan jenis surat.
            </p>
        </div>

        {{-- Filter Tahun --}}
        <form method="GET" action="{{ route('admin.laporan') }}" class="flex-shrink-0">
            <label for="tahun" class="sr-only">Pilih Tahun</label>
            <select id="tahun" name="tahun"
                    onchange="this.form.submit()"
                    class="bg-slate-700 border border-slate-500 text-white text-sm font-semibold rounded-xl px-4 py-3 min-h-[48px] focus:outline-none focus:ring-2 focus:ring-emerald-400 cursor-pointer">
                @foreach($availableYears as $yr)
                    <option value="{{ $yr }}" @selected($yr === $selectedYear)>Tahun {{ $yr }}</option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- ============================================================ --}}
    {{-- RINGKASAN TOTAL TAHUNAN                                       --}}
    {{-- ============================================================ --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm text-center">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Total Surat</p>
            <p class="text-3xl font-black text-slate-900">{{ $totalTahun['total'] }}</p>
            <p class="text-xs text-slate-400 mt-0.5">Tahun {{ $selectedYear }}</p>
        </div>
        <div class="bg-amber-50 rounded-2xl p-4 border border-amber-200 shadow-sm text-center">
            <p class="text-xs font-bold uppercase tracking-wider text-amber-700 mb-1">⏳ Menunggu</p>
            <p class="text-3xl font-black text-amber-800">{{ $totalTahun['menunggu'] }}</p>
            <p class="text-xs text-amber-500 mt-0.5">Belum diproses</p>
        </div>
        <div class="bg-emerald-50 rounded-2xl p-4 border border-emerald-200 shadow-sm text-center">
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-700 mb-1">✓ Disetujui</p>
            <p class="text-3xl font-black text-emerald-800">{{ $totalTahun['disetujui'] }}</p>
            <p class="text-xs text-emerald-500 mt-0.5">Surat diterbitkan</p>
        </div>
        <div class="bg-rose-50 rounded-2xl p-4 border border-rose-200 shadow-sm text-center">
            <p class="text-xs font-bold uppercase tracking-wider text-rose-700 mb-1">✕ Ditolak</p>
            <p class="text-3xl font-black text-rose-800">{{ $totalTahun['ditolak'] }}</p>
            <p class="text-xs text-rose-500 mt-0.5">Berkas dikembalikan</p>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- TABEL REKAP PER BULAN                                         --}}
    {{-- ============================================================ --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-base font-black text-slate-900">Rekap Per Bulan — {{ $selectedYear }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">Jumlah surat masuk setiap bulan beserta rincian status akhir.</p>
            </div>
            <span class="inline-flex items-center gap-1 text-xs font-semibold bg-slate-100 text-slate-600 px-3 py-1.5 rounded-full">
                📅 12 Bulan
            </span>
        </div>

        {{-- Tabel — didesain responsif untuk layar 360px+ --}}
        <div class="overflow-x-auto">
            <table class="w-full text-xs sm:text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200">
                        <th class="text-left px-2 sm:px-4 py-3 text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-500 w-8 sm:w-10">#</th>
                        <th class="text-left px-2 sm:px-4 py-3 text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-500">Bulan</th>
                        <th class="text-center px-2 sm:px-3 py-3 text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-600">Total</th>
                        <th class="text-center px-1.5 sm:px-3 py-3 text-[11px] sm:text-xs font-bold uppercase tracking-wider text-amber-700" title="Menunggu">⏳</th>
                        <th class="text-center px-1.5 sm:px-3 py-3 text-[11px] sm:text-xs font-bold uppercase tracking-wider text-emerald-700" title="Disetujui">✓</th>
                        <th class="text-center px-1.5 sm:px-3 py-3 text-[11px] sm:text-xs font-bold uppercase tracking-wider text-rose-700" title="Ditolak">✕</th>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider text-slate-500 hidden sm:table-cell">Grafik</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @php $grandTotal = $totalTahun['total']; @endphp
                    @for($m = 1; $m <= 12; $m++)
                        @php
                            $row       = $rawRows->get($m);
                            $total     = $row?->total     ?? 0;
                            $menunggu  = $row?->menunggu  ?? 0;
                            $disetujui = $row?->disetujui ?? 0;
                            $ditolak   = $row?->ditolak   ?? 0;
                            $pct       = $grandTotal > 0 ? round(($total / $grandTotal) * 100) : 0;
                            $isCurrent = ($m === now()->month && $selectedYear === now()->year);
                        @endphp
                        <tr class="{{ $isCurrent ? 'bg-emerald-50/60' : ($total > 0 ? '' : 'opacity-50') }} hover:bg-slate-50 transition">
                            <td class="px-2 sm:px-4 py-2.5 sm:py-3 text-[11px] sm:text-xs text-slate-400 font-mono">{{ sprintf('%02d', $m) }}</td>
                            <td class="px-2 sm:px-4 py-2.5 sm:py-3">
                                <span class="font-semibold text-slate-800 {{ $isCurrent ? 'text-emerald-800' : '' }}">
                                    {{ $namaBulan[$m] }}
                                </span>
                                @if($isCurrent)
                                    <span class="ml-1 text-[9px] sm:text-[10px] font-bold bg-emerald-100 text-emerald-700 px-1.5 py-0.5 rounded-full inline-block">Berjalan</span>
                                @endif
                            </td>
                            <td class="px-2 sm:px-3 py-2.5 sm:py-3 text-center">
                                <span class="font-black text-slate-900 text-sm sm:text-base">{{ $total }}</span>
                            </td>
                            <td class="px-1.5 sm:px-3 py-2.5 sm:py-3 text-center">
                                @if($menunggu > 0)
                                    <span class="inline-flex items-center justify-center min-w-[24px] sm:min-w-[28px] h-6 sm:h-7 px-1.5 rounded-full bg-amber-100 text-amber-800 text-[11px] sm:text-xs font-bold">{{ $menunggu }}</span>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="px-1.5 sm:px-3 py-2.5 sm:py-3 text-center">
                                @if($disetujui > 0)
                                    <span class="inline-flex items-center justify-center min-w-[24px] sm:min-w-[28px] h-6 sm:h-7 px-1.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] sm:text-xs font-bold">{{ $disetujui }}</span>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="px-1.5 sm:px-3 py-2.5 sm:py-3 text-center">
                                @if($ditolak > 0)
                                    <span class="inline-flex items-center justify-center min-w-[24px] sm:min-w-[28px] h-6 sm:h-7 px-1.5 rounded-full bg-rose-100 text-rose-800 text-[11px] sm:text-xs font-bold">{{ $ditolak }}</span>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            {{-- Bar chart sederhana (hanya tampil di sm+) --}}
                            <td class="px-4 py-2.5 sm:py-3 hidden sm:table-cell">
                                @if($total > 0)
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 bg-slate-100 rounded-full h-2 max-w-[120px]">
                                            <div class="bg-emerald-500 h-2 rounded-full transition-all"
                                                 style="width: {{ $pct }}%"></div>
                                        </div>
                                        <span class="text-xs text-slate-400 font-mono w-8 text-right">{{ $pct }}%</span>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-300">—</span>
                                @endif
                            </td>
                        </tr>
                    @endfor
                </tbody>
                <tfoot>
                    <tr class="bg-slate-100 border-t-2 border-slate-300">
                        <td colspan="2" class="px-2 sm:px-4 py-3 text-[11px] sm:text-xs font-black uppercase tracking-wider text-slate-700">Total {{ $selectedYear }}</td>
                        <td class="px-2 sm:px-3 py-3 text-center font-black text-slate-900 text-sm sm:text-base">{{ $totalTahun['total'] }}</td>
                        <td class="px-1.5 sm:px-3 py-3 text-center">
                            <span class="font-bold text-amber-700 text-xs sm:text-sm">{{ $totalTahun['menunggu'] }}</span>
                        </td>
                        <td class="px-1.5 sm:px-3 py-3 text-center">
                            <span class="font-bold text-emerald-700 text-xs sm:text-sm">{{ $totalTahun['disetujui'] }}</span>
                        </td>
                        <td class="px-1.5 sm:px-3 py-3 text-center">
                            <span class="font-bold text-rose-700 text-xs sm:text-sm">{{ $totalTahun['ditolak'] }}</span>
                        </td>
                        <td class="hidden sm:table-cell"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- REKAP PER JENIS SURAT                                         --}}
    {{-- ============================================================ --}}
    @if($perJenis->isNotEmpty())
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-base font-black text-slate-900">Rekap Per Jenis Surat — {{ $selectedYear }}</h2>
            <p class="text-xs text-slate-500 mt-0.5">Distribusi jenis surat yang paling banyak diajukan warga.</p>
        </div>
        <div class="p-4 space-y-3">
            @foreach($perJenis as $jenis)
                @php
                    $pctJenis = $totalTahun['total'] > 0
                        ? round(($jenis->total / $totalTahun['total']) * 100)
                        : 0;
                @endphp
                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                    <div class="sm:w-56 flex-shrink-0">
                        <span class="text-sm font-semibold text-slate-800">{{ $jenis->letterType->name ?? 'Tidak Diketahui' }}</span>
                        <span class="ml-2 text-xs font-mono text-slate-400">{{ $jenis->letterType->code ?? '—' }}</span>
                    </div>
                    <div class="flex-1 flex items-center gap-3">
                        <div class="flex-1 bg-slate-100 rounded-full h-3">
                            <div class="bg-emerald-500 h-3 rounded-full transition-all"
                                 style="width: {{ $pctJenis }}%"></div>
                        </div>
                        <span class="text-sm font-black text-slate-900 w-8 text-right">{{ $jenis->total }}</span>
                        <span class="text-xs text-slate-400 w-10 text-right">({{ $pctJenis }}%)</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- ============================================================ --}}
    {{-- CATATAN LAPORAN                                               --}}
    {{-- ============================================================ --}}
    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-slate-500 text-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <span>
            📄 Laporan berdasarkan tanggal pengajuan surat.
            Data diperbarui secara real-time dari database RT 02.
        </span>
        <span class="font-mono text-slate-400">
            Dicetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB
        </span>
    </div>

</div>
@endsection
