@extends('layouts.app')

@section('title', 'Daftar Antrean Permohonan Surat - RT 02')

@section('content')
<div class="max-w-4xl mx-auto px-4 py-6 space-y-6">

    {{-- ============================================================ --}}
    {{-- HEADER HALAMAN & RINGKASAN                                   --}}
    {{-- ============================================================ --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">
                Antrean Surat Warga
            </h1>
            <p class="text-sm text-slate-600 mt-0.5">
                Verifikasi berkas, setujui tanda tangan digital, atau tolak permohonan yang tidak lengkap.
            </p>
        </div>

        <a href="{{ url('/admin/permohonan/walk-in') }}"
           class="inline-flex items-center justify-center gap-2 bg-amber-600 hover:bg-amber-700 active:bg-amber-800 text-white font-bold text-sm px-5 py-3 rounded-xl shadow-sm transition min-h-[48px] flex-shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            + Input Walk-in Lansia
        </a>
    </div>

    {{-- ============================================================ --}}
    {{-- TAB FILTER STATUS (RESPONSIF 360px+)                          --}}
    {{-- ============================================================ --}}
    <div class="flex items-center gap-2 overflow-x-auto pb-2 scrollbar-none">
        @php
            $tabs = [
                'menunggu'  => ['label' => 'Menunggu', 'icon' => '⏳', 'color' => 'amber'],
                'semua'     => ['label' => 'Semua Arsip', 'icon' => '📄', 'color' => 'slate'],
                'disetujui' => ['label' => 'Disetujui', 'icon' => '✓', 'color' => 'emerald'],
                'ditolak'   => ['label' => 'Ditolak', 'icon' => '✕', 'color' => 'rose'],
            ];
        @endphp

        @foreach($tabs as $key => $tab)
            @php
                $isActive = $currentStatus === $key;
                $count = $counts[$key] ?? 0;
            @endphp
            <a href="{{ url('/admin/permohonan?status=' . $key) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-bold text-sm whitespace-nowrap transition min-h-[44px] border
                      {{ $isActive
                         ? 'bg-emerald-700 text-white border-emerald-800 shadow-sm'
                         : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100 hover:text-slate-900' }}">
                <span>{{ $tab['icon'] }} {{ $tab['label'] }}</span>
                <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full text-xs font-black
                             {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">
                    {{ $count }}
                </span>
            </a>
        @endforeach
    </div>

    {{-- ============================================================ --}}
    {{-- DAFTAR KARTU PERMOHONAN (CARD-VIEW VERTIKAL SENIOR-FRIENDLY) --}}
    {{-- ============================================================ --}}
    <div class="space-y-5">
        @forelse($letters as $letter)
            <div class="bg-white rounded-2xl border-2 {{ $letter->status === 'menunggu' ? 'border-amber-300 ring-2 ring-amber-100' : 'border-slate-200' }} shadow-sm p-5 sm:p-6 space-y-4">

                {{-- Header Kartu: ID, Jenis Surat & Badge Status --}}
                <div class="flex items-start justify-between gap-3 flex-wrap border-b border-slate-100 pb-3">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-md font-mono text-xs font-bold bg-slate-100 text-slate-700">
                                #SRT-{{ str_pad($letter->id, 3, '0', STR_PAD_LEFT) }}
                            </span>
                            @if($letter->letter_number)
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    No: {{ $letter->letter_number }}
                                </span>
                            @endif
                        </div>
                        <h2 class="text-lg font-black text-slate-900 uppercase tracking-tight hover:text-emerald-700 transition">
                            <a href="{{ route('admin.permohonan.show', $letter) }}">
                                {{ $letter->letterType->name ?? 'Surat Pengantar RT' }}
                            </a>
                        </h2>
                    </div>

                    {{-- Badge Status --}}
                    @php
                        $badgeClasses = [
                            'menunggu'  => 'bg-amber-100 text-amber-950 border-amber-300',
                            'disetujui' => 'bg-emerald-100 text-emerald-950 border-emerald-300',
                            'ditolak'   => 'bg-rose-100 text-rose-950 border-rose-300',
                        ];
                        $badgeLabels = [
                            'menunggu'  => '⏳ MENUNGGU VERIFIKASI',
                            'disetujui' => '✅ TELAH DISETUJUI',
                            'ditolak'   => '✕ PERMOHONAN DITOLAK',
                        ];
                    @endphp
                    <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-black uppercase tracking-wider border {{ $badgeClasses[$letter->status] ?? 'bg-slate-100 text-slate-800 border-slate-300' }}">
                        {{ $badgeLabels[$letter->status] ?? $letter->status }}
                    </span>
                </div>

                {{-- Info Pemohon & Keperluan --}}
                <div class="space-y-2 text-sm text-slate-800">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <div>
                            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Pemohon</span>
                            <span class="text-base font-bold text-slate-900">{{ $letter->applicant_name }}</span>
                            <span class="text-xs text-slate-500 block">NIK: {{ $letter->applicant_nik }}</span>
                        </div>
                        <div>
                            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Waktu Pengajuan</span>
                            <span class="font-semibold text-slate-800">{{ $letter->created_at->translatedFormat('d F Y, H:i') }} WIB</span>
                            <span class="text-xs text-slate-500 block">({{ $letter->created_at->diffForHumans() }})</span>
                        </div>
                        <div>
                            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Akun Pengirim</span>
                            <span class="font-semibold text-slate-800">{{ $letter->user->name ?? 'Warga' }}</span>
                            <span class="text-xs text-slate-500 block">No KK: {{ $letter->user->no_kk ?? '-' }}</span>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-100">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block mb-1">Keperluan Pengurusan</span>
                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-slate-800 text-sm font-medium leading-relaxed">
                            "{{ $letter->purpose }}"
                        </div>
                    </div>
                </div>

                {{-- Lampiran Berkas (KTP & KK) --}}
                <div class="pt-2 border-t border-slate-100 space-y-2">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block">Lampiran Berkas Warga:</span>
                    <div class="flex flex-wrap gap-2.5">
                        @if($letter->ktp_file_path)
                            <a href="{{ route('attachment.ktp', $letter) }}" target="_blank"
                               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-sm border border-blue-200 transition min-h-[44px]">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                Buka Foto KTP
                            </a>
                        @else
                            <span class="text-xs text-slate-400 italic">KTP tidak dilampirkan</span>
                        @endif

                        @if($letter->kk_file_path)
                            <a href="{{ route('attachment.kk', $letter) }}" target="_blank"
                               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-sm border border-blue-200 transition min-h-[44px]">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                Buka Foto KK
                            </a>
                        @else
                            <span class="text-xs text-slate-400 italic">KK tidak dilampirkan</span>
                        @endif
                    </div>
                </div>

                {{-- Catatan Penolakan (Jika status Ditolak) --}}
                @if($letter->status === 'ditolak' && $letter->rejection_reason)
                    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 space-y-1">
                        <span class="text-xs font-black uppercase tracking-wider text-rose-700 block">Alasan Penolakan:</span>
                        <p class="text-sm font-semibold">{{ $letter->rejection_reason }}</p>
                    </div>
                @endif

                {{-- ======================================================== --}}
                {{-- BLOK AKSI KEPUTUSAN RT (SENIOR-GRADE ACTION BUTTONS)     --}}
                {{-- ======================================================== --}}
                <div class="pt-3 border-t-2 border-slate-100 space-y-3">
                    <a href="{{ route('admin.permohonan.show', $letter) }}"
                       class="inline-flex items-center justify-center w-full py-2.5 px-4 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition min-h-[44px]">
                        Tinjau Detail & Pratinjau Berkas Lengkap &rarr;
                    </a>

                    @if($letter->status === 'menunggu')
                        <div class="flex flex-col gap-3">
                            {{-- Tombol Setujui Raksasa --}}
                            <form method="POST" action="{{ route('admin.permohonan.approve', $letter) }}"
                                  onsubmit="return confirm('Sahkan dan tanda tangani surat pengantar ini secara elektronik?')">
                                @csrf
                                <button type="submit"
                                        class="w-full h-14 inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white font-black text-lg shadow-md hover:shadow-lg transition focus:outline-none focus:ring-4 focus:ring-emerald-300">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    SETUJUI & TANDA TANGANI DIGITAL
                                </button>
                            </form>

                            {{-- Tombol Tolak Kontras --}}
                            <button type="button"
                                    onclick="openRejectModal({{ $letter->id }}, '{{ addslashes($letter->applicant_name) }}')"
                                    class="w-full h-12 inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 hover:bg-rose-700 active:bg-rose-800 text-white font-bold text-base shadow transition focus:outline-none focus:ring-4 focus:ring-rose-300">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                TOLAK PERMOHONAN
                            </button>
                        </div>

                    @elseif($letter->status === 'disetujui')
                        <div class="flex flex-col sm:flex-row gap-3">
                            {{-- Tombol Cetak PDF --}}
                            <a href="{{ url('/admin/surat/' . $letter->id . '/pdf') }}" target="_blank"
                               class="flex-1 h-12 inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white font-bold text-base shadow transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                Cetak / Unduh PDF
                            </a>

                            {{-- Tombol WhatsApp --}}
                            @if($letter->whatsapp_url)
                                <a href="{{ $letter->whatsapp_url }}" target="_blank"
                                   class="flex-1 h-12 inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 active:bg-emerald-700 text-white font-bold text-base shadow transition">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/></svg>
                                    Kirim Notifikasi WA
                                </a>
                            @endif
                        </div>

                    @elseif($letter->status === 'ditolak')
                        <div class="p-3 bg-slate-50 rounded-xl text-center text-xs text-slate-500 font-medium">
                            Permohonan ini telah ditolak. Warga dapat mengajukan permohonan baru dari akun mereka.
                        </div>
                    @endif
                </div>

            </div>
        @empty
            <div class="bg-white rounded-2xl border-2 border-dashed border-slate-300 p-12 text-center space-y-3">
                <span class="text-4xl">📭</span>
                <h3 class="text-lg font-bold text-slate-800">Tidak Ada Permohonan pada Status Ini</h3>
                <p class="text-sm text-slate-500 max-w-sm mx-auto">
                    Tidak ditemukan data surat dengan filter "<span class="font-bold text-slate-700">{{ $currentStatus }}</span>".
                </p>
                <div class="pt-2">
                    <a href="{{ url('/admin/permohonan?status=semua') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-sm transition min-h-[44px]">
                        Tampilkan Semua Arsip
                    </a>
                </div>
            </div>
        @endforelse
    </div>

</div>

{{-- ============================================================ --}}
{{-- MODAL TOLAK PERMOHONAN (DESAIN.MD 3.2)                        --}}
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
