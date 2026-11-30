@extends('layouts.app')

@section('title', 'Pelayanan Warga di Tempat (Walk-in)')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-6 space-y-6">

    {{-- ============================================================ --}}
    {{-- NAVIGASI KEMBALI                                             --}}
    {{-- ============================================================ --}}
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.permohonan.index') }}"
           class="inline-flex items-center gap-2 text-sm font-bold text-emerald-800 hover:text-emerald-900 bg-white border border-slate-200 px-4 py-2.5 rounded-xl shadow-sm transition min-h-[44px]">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/>
            </svg>
            Kembali ke Antrean Surat
        </a>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-amber-100 text-amber-900 border border-amber-300">
            <span class="w-2 h-2 rounded-full bg-amber-600 animate-pulse"></span>
            Pelayanan Offline / Lansia
        </span>
    </div>

    {{-- ============================================================ --}}
    {{-- HEADER FORM                                                  --}}
    {{-- ============================================================ --}}
    <div class="bg-emerald-800 rounded-2xl shadow-sm p-6 text-white space-y-2">
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-xl bg-white/10 flex items-center justify-center flex-shrink-0">
                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">
                    Pelayanan Warga di Tempat (Walk-in / Warga Lansia)
                </h1>
                <p class="text-sm text-emerald-100/80 mt-1">
                    Gunakan formulir ini jika warga lansia datang langsung ke rumah pengurus RT tanpa membawa smartphone atau akun web.
                </p>
            </div>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- KOTAK INFORMASI LAYANAN INSTAN                               --}}
    {{-- ============================================================ --}}
    <div class="bg-emerald-50 border-2 border-emerald-200 rounded-2xl p-4 sm:p-5 flex items-start gap-3.5">
        <div class="flex-shrink-0 mt-0.5">
            <svg class="w-5 h-5 text-emerald-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div class="text-xs sm:text-sm text-emerald-950 space-y-1">
            <p class="font-bold text-emerald-900">
                Penerbitan Seketika (Zero-Wait Service):
            </p>
            <p class="text-slate-700 leading-relaxed">
                Dokumen yang diinputkan melalui formulir ini akan <strong>langsung berstatus disetujui</strong> dan dibubuhi tanda tangan elektronik (TTE QR Code) otomatis atas nama <strong>{{ auth()->user()->name }}</strong>. Berkas PDF resmi dapat langsung dicetak untuk diserahkan ke warga.
            </p>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- FORM INPUT WALK-IN                                           --}}
    {{-- ============================================================ --}}
    <form action="{{ url('/admin/permohonan/walk-in') }}" method="POST" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-7 space-y-6">
        @csrf

        {{-- Pesan Error Validasi Umum --}}
        @if ($errors->any())
            <div class="bg-rose-50 border-l-4 border-rose-600 p-4 rounded-xl space-y-1">
                <p class="text-sm font-bold text-rose-800">Terdapat kesalahan pada isian formulir:</p>
                <ul class="text-xs sm:text-sm text-rose-700 list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- 1. NIK Pemohon --}}
        <div class="space-y-1.5">
            <label for="applicant_nik" class="block text-sm font-black text-slate-800">
                Nomor Induk Kependudukan (NIK) Warga <span class="text-rose-600">*</span>
            </label>
            <input type="text"
                   name="applicant_nik"
                   id="applicant_nik"
                   maxlength="16"
                   inputmode="numeric"
                   value="{{ old('applicant_nik') }}"
                   placeholder="Contoh: 3201010101010001"
                   class="w-full h-12 px-4 rounded-xl border {{ $errors->has('applicant_nik') ? 'border-rose-500 ring-2 ring-rose-200' : 'border-slate-300' }} focus:outline-none focus:ring-4 focus:ring-emerald-500/20 focus:border-emerald-600 text-slate-900 font-medium text-base transition"
                   required>
            <p class="text-xs text-slate-500">
                Wajib 16 digit angka sesuai KTP fisik yang dibawa warga.
            </p>
        </div>

        {{-- 2. Nama Lengkap Pemohon --}}
        <div class="space-y-1.5">
            <label for="applicant_name" class="block text-sm font-black text-slate-800">
                Nama Lengkap Warga Pemohon <span class="text-rose-600">*</span>
            </label>
            <input type="text"
                   name="applicant_name"
                   id="applicant_name"
                   value="{{ old('applicant_name') }}"
                   placeholder="Contoh: Mbah Supardi"
                   class="w-full h-12 px-4 rounded-xl border {{ $errors->has('applicant_name') ? 'border-rose-500 ring-2 ring-rose-200' : 'border-slate-300' }} focus:outline-none focus:ring-4 focus:ring-emerald-500/20 focus:border-emerald-600 text-slate-900 font-medium text-base transition"
                   required>
        </div>

        {{-- 3. Grid No KK & No HP (2 Kolom) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            {{-- No KK --}}
            <div class="space-y-1.5">
                <label for="no_kk" class="block text-sm font-black text-slate-800">
                    Nomor Kartu Keluarga (KK) <span class="text-slate-400 font-normal">(Opsional)</span>
                </label>
                <input type="text"
                       name="no_kk"
                       id="no_kk"
                       maxlength="16"
                       inputmode="numeric"
                       value="{{ old('no_kk') }}"
                       placeholder="16 digit nomor KK"
                       class="w-full h-12 px-4 rounded-xl border border-slate-300 focus:outline-none focus:ring-4 focus:ring-emerald-500/20 focus:border-emerald-600 text-slate-900 font-medium text-base transition">
                <p class="text-xs text-slate-400">Boleh dikosongkan jika tidak membawa KK.</p>
            </div>

            {{-- No HP/WA Keluarga --}}
            <div class="space-y-1.5">
                <label for="phone" class="block text-sm font-black text-slate-800">
                    No. WhatsApp / HP Keluarga <span class="text-slate-400 font-normal">(Opsional)</span>
                </label>
                <input type="tel"
                       name="phone"
                       id="phone"
                       value="{{ old('phone') }}"
                       placeholder="Contoh: 081234567890"
                       class="w-full h-12 px-4 rounded-xl border border-slate-300 focus:outline-none focus:ring-4 focus:ring-emerald-500/20 focus:border-emerald-600 text-slate-900 font-medium text-base transition">
                <p class="text-xs text-slate-400">Untuk mengirimkan link dokumen PDF via WA.</p>
            </div>
        </div>

        {{-- 4. Pilihan Jenis Surat --}}
        <div class="space-y-1.5">
            <label for="letter_type_id" class="block text-sm font-black text-slate-800">
                Pilih Jenis Surat Pengantar <span class="text-rose-600">*</span>
            </label>
            <select name="letter_type_id"
                    id="letter_type_id"
                    onchange="updateWalkinRequirements()"
                    class="w-full h-12 px-4 rounded-xl border {{ $errors->has('letter_type_id') ? 'border-rose-500 ring-2 ring-rose-200' : 'border-slate-300' }} focus:outline-none focus:ring-4 focus:ring-emerald-500/20 focus:border-emerald-600 text-slate-900 font-medium text-base bg-white transition"
                    required>
                <option value="">-- Pilih Jenis Surat --</option>
                @foreach ($letterTypes as $type)
                    <option value="{{ $type->id }}"
                            data-name="{{ $type->name }}"
                            data-requirements="{{ json_encode($type->requirements_list) }}"
                            {{ old('letter_type_id') == $type->id ? 'selected' : '' }}>
                        {{ $type->name }} ({{ $type->code }})
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Kotak Checklist Syarat Fisik Dokumen Walk-in --}}
        <div id="walkin-requirements-box" class="hidden bg-emerald-50/80 border-2 border-emerald-200 rounded-2xl p-4 sm:p-5 space-y-2.5">
            <div class="flex items-center justify-between pb-2 border-b border-emerald-200">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-900 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-emerald-700 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    Pedoman Berkas Fisik Warga yang Perlu Diperiksa:
                </span>
                <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-emerald-200 text-emerald-900">
                    Cek Fisik
                </span>
            </div>
            <ul id="walkin-requirements-list" class="space-y-1.5 text-xs sm:text-sm text-slate-800 font-medium"></ul>
        </div>

        {{-- 5. Keperluan Surat --}}
        <div class="space-y-1.5">
            <label for="purpose" class="block text-sm font-black text-slate-800">
                Keperluan Pengantar Surat <span class="text-rose-600">*</span>
            </label>
            <textarea name="purpose"
                      id="purpose"
                      rows="3"
                      placeholder="Contoh: Persyaratan pencairan bantuan sosial beras bagi warga lansia"
                      class="w-full p-4 rounded-xl border {{ $errors->has('purpose') ? 'border-rose-500 ring-2 ring-rose-200' : 'border-slate-300' }} focus:outline-none focus:ring-4 focus:ring-emerald-500/20 focus:border-emerald-600 text-slate-900 font-medium text-base transition"
                      required>{{ old('purpose') }}</textarea>
            <p class="text-xs text-slate-500">Tuliskan maksud penggunaan surat secara ringkas dan jelas.</p>
        </div>

        {{-- ============================================================ --}}
        {{-- TOMBOL EKSEKUSI RAKSASA (SENIOR-FRIENDLY & KONTRAS TINGGI)   --}}
        {{-- ============================================================ --}}
        <div class="pt-4 border-t border-slate-100">
            <button type="submit"
                    class="w-full h-14 sm:h-16 inline-flex items-center justify-center gap-3 rounded-2xl bg-gradient-to-r from-emerald-600 to-emerald-700 hover:from-emerald-700 hover:to-emerald-800 active:from-emerald-900 active:to-emerald-950 text-white font-black text-base sm:text-lg shadow-lg hover:shadow-xl transition transform active:scale-[0.99] focus:outline-none focus:ring-4 focus:ring-emerald-300">
                <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span>SIMPAN &amp; TERBITKAN SEKETIKA (CETAK SEKARANG)</span>
            </button>
            <p class="text-center text-xs text-slate-500 mt-2">
                Surat langsung mendapatkan nomor resmi berurutan dan QR Code validasi keaslian.
            </p>
        </div>

    </form>

</div>

<script>
    function updateWalkinRequirements() {
        const select = document.getElementById('letter_type_id');
        const box = document.getElementById('walkin-requirements-box');
        const list = document.getElementById('walkin-requirements-list');

        if (!select || !select.value) {
            box.classList.add('hidden');
            return;
        }

        const option = select.options[select.selectedIndex];
        const rawReqs = option.getAttribute('data-requirements');

        let items = [];
        try {
            items = rawReqs ? JSON.parse(rawReqs) : [];
        } catch (e) {
            console.error(e);
        }

        list.innerHTML = '';
        if (items && items.length > 0) {
            items.forEach((item) => {
                const li = document.createElement('li');
                li.className = 'flex items-start gap-2 bg-white/80 p-2 rounded-xl border border-emerald-200/60';
                li.innerHTML = `
                    <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-emerald-600 text-white text-[10px] font-bold flex-shrink-0 mt-0.5">✓</span>
                    <span>${item}</span>
                `;
                list.appendChild(li);
            });
            box.classList.remove('hidden');
        } else {
            box.classList.add('hidden');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        updateWalkinRequirements();
    });
</script>
@endsection
