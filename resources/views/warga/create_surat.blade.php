@extends('layouts.app')

@section('title', 'Ajukan Surat Baru')

@section('content')
{{-- Container utama: max-w-2xl, responsif 360px+ (DESAIN.md S4) --}}
<div class="max-w-2xl mx-auto px-4 py-6 space-y-6">

    {{-- Page heading --}}
    <div class="flex items-center gap-3">
        <a href="{{ route('warga.dashboard') }}"
           class="inline-flex items-center justify-center w-11 h-11 rounded-lg bg-white border border-slate-200 text-slate-500 hover:bg-slate-50 transition flex-shrink-0"
           aria-label="Kembali ke Dashboard">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <div>
            <h1 class="text-xl font-bold text-slate-900 leading-tight">Ajukan Surat Baru</h1>
            <p class="text-xs text-slate-500 mt-0.5">Isi tiga blok data di bawah lalu kirim permohonan.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('warga.surat.store') }}" enctype="multipart/form-data"
          class="space-y-5" id="form-surat" novalidate>
        @csrf

        {{-- ============================================================ --}}
        {{-- KARTU 1: PILIHAN JENIS SURAT                                 --}}
        {{-- ============================================================ --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
            <h2 class="text-base font-bold text-slate-800 flex items-center gap-2">
                <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-emerald-600 text-white text-xs font-bold flex-shrink-0">1</span>
                Pilihan Jenis Surat Pengantar
            </h2>

            <div class="space-y-2">
                <label for="letter_type_id" class="block text-sm font-medium text-slate-700">
                    Jenis Surat <span class="text-rose-500">*</span>
                </label>
                <select id="letter_type_id" name="letter_type_id"
                        onchange="updateRequirements()"
                        class="w-full px-4 py-3 rounded-xl border {{ $errors->has('letter_type_id') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-slate-300' }}
                               bg-white text-slate-900 text-base focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:border-emerald-600 transition min-h-[48px]">
                    <option value="">— Pilih jenis surat —</option>
                    @foreach($letterTypes as $type)
                        <option value="{{ $type->id }}"
                                data-name="{{ $type->name }}"
                                data-requirements="{{ json_encode($type->requirements_list) }}"
                                {{ old('letter_type_id') == $type->id ? 'selected' : '' }}>
                            {{ $type->name }}
                        </option>
                    @endforeach
                </select>
                @error('letter_type_id')
                    <p class="text-xs text-rose-600 font-medium mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Kotak Persyaratan Dinamis Berdasarkan Jenis Surat (LetterTypeSeeder) --}}
            <div id="requirements-box" class="rounded-2xl transition-all duration-200">
                {{-- State belum memilih --}}
                <div id="requirements-empty" class="bg-slate-50 border border-slate-200 rounded-2xl p-4 text-center">
                    <div class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-slate-200 text-slate-600 text-sm mb-1.5">
                        📋
                    </div>
                    <p class="text-xs sm:text-sm font-bold text-slate-700">Pilih jenis surat di atas</p>
                    <p class="text-xs text-slate-500 mt-0.5">Daftar dokumen persyaratan resmi dari RT akan otomatis tampil di sini.</p>
                </div>

                {{-- State sudah memilih --}}
                <div id="requirements-content" class="hidden bg-emerald-50/90 border border-emerald-300 rounded-2xl p-4 sm:p-5 space-y-3">
                    <div class="flex items-center justify-between pb-2.5 border-b border-emerald-200">
                        <div class="flex items-center gap-2">
                            <span class="text-xl">📋</span>
                            <div>
                                <h3 class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">Syarat Berkas yang Wajib Dipenuhi:</h3>
                                <p class="text-sm font-black text-slate-900" id="requirements-type-name"></p>
                            </div>
                        </div>
                        <span class="text-[11px] font-black px-2.5 py-1 rounded-full bg-emerald-200 text-emerald-900">
                            Wajib
                        </span>
                    </div>

                    <div class="space-y-1.5">
                        <p class="text-xs font-semibold text-emerald-950">Pastikan Anda telah menyiapkan berkas berikut:</p>
                        <ul id="requirements-list" class="space-y-1.5"></ul>
                    </div>

                    <div class="pt-2 border-t border-emerald-200 flex items-center gap-2 text-xs text-emerald-800">
                        <span>ℹ️</span>
                        <span>Format berkas: <strong>JPG, PNG, atau PDF</strong> (Maksimal 2MB per file).</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- KARTU 2: IDENTITAS PEMOHON                                   --}}
        {{-- ============================================================ --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
            <h2 class="text-base font-bold text-slate-800 flex items-center gap-2">
                <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-emerald-600 text-white text-xs font-bold flex-shrink-0">2</span>
                Identitas yang Diuruskan
            </h2>

            {{-- Radio: Diri Sendiri vs Anggota Keluarga --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" role="radiogroup" aria-label="Jenis Pemohon">

                {{-- Opsi: Diri Sendiri --}}
                <label class="relative flex items-start gap-3 p-4 rounded-xl border-2 cursor-pointer transition
                              {{ old('applicant_type', 'diri_sendiri') === 'diri_sendiri'
                                 ? 'border-emerald-600 bg-emerald-50'
                                 : 'border-slate-200 bg-white hover:border-emerald-300' }}"
                       id="label-diri">
                    <input type="radio" name="applicant_type" value="diri_sendiri"
                           id="applicant_diri"
                           class="mt-0.5 accent-emerald-600 w-5 h-5 flex-shrink-0"
                           {{ old('applicant_type', 'diri_sendiri') === 'diri_sendiri' ? 'checked' : '' }}
                           onchange="toggleApplicantFields(this)">
                    <div class="min-w-0">
                        <p class="font-semibold text-slate-900 text-sm">Diri Sendiri</p>
                        <p class="text-xs text-slate-500 mt-0.5">Data diisi otomatis dari akun</p>
                        <p class="text-xs font-medium text-emerald-700 mt-1">
                            {{ auth()->user()->name }}
                            &bull; NIK {{ auth()->user()->nik }}
                        </p>
                    </div>
                </label>

                {{-- Opsi: Anggota Keluarga --}}
                <label class="relative flex items-start gap-3 p-4 rounded-xl border-2 cursor-pointer transition
                              {{ old('applicant_type') === 'anggota_keluarga'
                                 ? 'border-emerald-600 bg-emerald-50'
                                 : 'border-slate-200 bg-white hover:border-emerald-300' }}"
                       id="label-anggota">
                    <input type="radio" name="applicant_type" value="anggota_keluarga"
                           id="applicant_anggota"
                           class="mt-0.5 accent-emerald-600 w-5 h-5 flex-shrink-0"
                           {{ old('applicant_type') === 'anggota_keluarga' ? 'checked' : '' }}
                           onchange="toggleApplicantFields(this)">
                    <div>
                        <p class="font-semibold text-slate-900 text-sm">Anggota Keluarga (1 KK)</p>
                        <p class="text-xs text-slate-500 mt-0.5">Isi nama &amp; NIK anggota keluarga</p>
                    </div>
                </label>
            </div>

            @error('applicant_type')
                <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
            @enderror

            {{-- Fields anggota keluarga (muncul / sembunyi via JS) --}}
            <div id="anggota-fields"
                 class="{{ old('applicant_type') === 'anggota_keluarga' ? '' : 'hidden' }} space-y-3 pt-1">

                <div class="space-y-1">
                    <label for="applicant_name" class="block text-sm font-medium text-slate-700">
                        Nama Lengkap Anggota Keluarga <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="applicant_name" name="applicant_name"
                           value="{{ old('applicant_name') }}"
                           placeholder="Contoh: Budi Santoso"
                           class="w-full px-4 py-3 rounded-xl border {{ $errors->has('applicant_name') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-slate-300' }}
                                  text-base focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:border-emerald-600 transition min-h-[48px]">
                    @error('applicant_name')
                        <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1">
                    <label for="applicant_nik" class="block text-sm font-medium text-slate-700">
                        NIK Anggota Keluarga <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="applicant_nik" name="applicant_nik"
                           value="{{ old('applicant_nik') }}"
                           inputmode="numeric" maxlength="16"
                           placeholder="16 digit nomor NIK"
                           class="w-full px-4 py-3 rounded-xl border {{ $errors->has('applicant_nik') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-slate-300' }}
                                  text-base tracking-widest focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:border-emerald-600 transition min-h-[48px]">
                    @error('applicant_nik')
                        <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Keperluan Surat --}}
            <div class="space-y-1 pt-1">
                <label for="purpose" class="block text-sm font-medium text-slate-700">
                    Keperluan Pengurusan <span class="text-rose-500">*</span>
                </label>
                <textarea id="purpose" name="purpose" rows="3"
                          placeholder="Tuliskan alasan/keperluan surat secara spesifik, misalnya: Penggantian e-KTP fisik yang patah dan rusak."
                          class="w-full px-4 py-3 rounded-xl border {{ $errors->has('purpose') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-slate-300' }}
                                 text-base focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:border-emerald-600 transition resize-none">{{ old('purpose') }}</textarea>
                @error('purpose')
                    <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
                <p class="text-xs text-slate-400">Minimal 10 karakter. Mohon tulis dengan jelas agar Ketua RT dapat memverifikasi dengan tepat.</p>
            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- KARTU 3: UNGGAH DOKUMEN PENDUKUNG                            --}}
        {{-- ============================================================ --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
            <h2 class="text-base font-bold text-slate-800 flex items-center gap-2">
                <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-emerald-600 text-white text-xs font-bold flex-shrink-0">3</span>
                Unggah Dokumen Pendukung
            </h2>

            {{-- Upload KTP --}}
            <div class="space-y-2">
                <label for="ktp_file" class="block text-sm font-medium text-slate-700">
                    Foto / Berkas KTP <span class="text-rose-500">*</span>
                </label>
                <label for="ktp_file"
                       class="flex flex-col items-center justify-center w-full min-h-[120px] border-2 border-dashed rounded-xl cursor-pointer transition
                              {{ $errors->has('ktp_file') ? 'border-rose-400 bg-rose-50' : 'border-slate-300 bg-slate-50 hover:border-emerald-400 hover:bg-emerald-50' }}
                              p-4 text-center group">
                    <svg class="w-8 h-8 {{ $errors->has('ktp_file') ? 'text-rose-400' : 'text-slate-400 group-hover:text-emerald-500' }} mb-2 transition"
                         fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75"/>
                    </svg>
                    <p class="text-sm font-semibold {{ $errors->has('ktp_file') ? 'text-rose-600' : 'text-slate-600 group-hover:text-emerald-700' }}">
                        Klik untuk pilih file KTP
                    </p>
                    <p class="text-xs text-slate-400 mt-0.5">JPG, PNG atau PDF &bull; Maks. 2MB</p>
                    <p class="text-xs font-medium text-emerald-700 mt-1 hidden" id="ktp-filename"></p>
                    <input type="file" id="ktp_file" name="ktp_file"
                           accept=".jpg,.jpeg,.png,.pdf"
                           class="sr-only"
                           onchange="showFileName(this, 'ktp-filename')">
                </label>
                @error('ktp_file')
                    <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            {{-- Upload KK --}}
            <div class="space-y-2">
                <label for="kk_file" class="block text-sm font-medium text-slate-700">
                    Foto / Berkas Kartu Keluarga (KK) <span class="text-rose-500">*</span>
                </label>
                <label for="kk_file"
                       class="flex flex-col items-center justify-center w-full min-h-[120px] border-2 border-dashed rounded-xl cursor-pointer transition
                              {{ $errors->has('kk_file') ? 'border-rose-400 bg-rose-50' : 'border-slate-300 bg-slate-50 hover:border-emerald-400 hover:bg-emerald-50' }}
                              p-4 text-center group">
                    <svg class="w-8 h-8 {{ $errors->has('kk_file') ? 'text-rose-400' : 'text-slate-400 group-hover:text-emerald-500' }} mb-2 transition"
                         fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75"/>
                    </svg>
                    <p class="text-sm font-semibold {{ $errors->has('kk_file') ? 'text-rose-600' : 'text-slate-600 group-hover:text-emerald-700' }}">
                        Klik untuk pilih file KK
                    </p>
                    <p class="text-xs text-slate-400 mt-0.5">JPG, PNG atau PDF &bull; Maks. 2MB</p>
                    <p class="text-xs font-medium text-emerald-700 mt-1 hidden" id="kk-filename"></p>
                    <input type="file" id="kk_file" name="kk_file"
                           accept=".jpg,.jpeg,.png,.pdf"
                           class="sr-only"
                           onchange="showFileName(this, 'kk-filename')">
                </label>
                @error('kk_file')
                    <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            {{-- Upload Dokumen Pendukung Tambahan Sesuai Syarat --}}
            <div class="space-y-2 pt-3 border-t border-slate-100">
                <div class="flex items-center justify-between">
                    <label for="lampiran_file" class="block text-sm font-medium text-slate-700">
                        Dokumen Pendukung Tambahan <span class="text-slate-400 font-normal">(Opsional)</span>
                    </label>
                    <span class="text-[11px] text-slate-400">Sesuai persyaratan surat</span>
                </div>
                <label for="lampiran_file"
                       class="flex flex-col items-center justify-center w-full min-h-[105px] border-2 border-dashed rounded-xl cursor-pointer transition
                              {{ $errors->has('lampiran_file') ? 'border-rose-400 bg-rose-50' : 'border-slate-300 bg-slate-50 hover:border-emerald-400 hover:bg-emerald-50' }}
                              p-4 text-center group">
                    <svg class="w-7 h-7 {{ $errors->has('lampiran_file') ? 'text-rose-400' : 'text-slate-400 group-hover:text-emerald-500' }} mb-1 transition"
                         fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.37l-9.193 9.193a1.5 1.5 0 01-2.121-2.121l8.132-8.132"/>
                    </svg>
                    <p class="text-xs sm:text-sm font-semibold {{ $errors->has('lampiran_file') ? 'text-rose-600' : 'text-slate-600 group-hover:text-emerald-700' }}">
                        Klik untuk unggah berkas pendukung tambahan
                    </p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Misal: Akta Kelahiran, Surat Pernyataan, Bukti Usaha, Pasfoto, dsb. (Maks. 2MB)</p>
                    <p class="text-xs font-medium text-emerald-700 mt-1 hidden" id="lampiran-filename"></p>
                    <input type="file" id="lampiran_file" name="lampiran_file"
                           accept=".jpg,.jpeg,.png,.pdf"
                           class="sr-only"
                           onchange="showFileName(this, 'lampiran-filename')">
                </label>
                @error('lampiran_file')
                    <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- KARTU 4: PERNYATAAN PEMENUHAN SYARAT                         --}}
        {{-- ============================================================ --}}
        <div class="bg-amber-50/80 border-2 border-amber-200 rounded-2xl p-4 sm:p-5">
            <label class="flex items-start gap-3 cursor-pointer select-none">
                <input type="checkbox" name="syarat_dipenuhi" value="1" id="syarat_dipenuhi"
                       class="mt-1 w-5 h-5 rounded border-amber-400 text-emerald-600 focus:ring-emerald-500 accent-emerald-600 flex-shrink-0"
                       {{ old('syarat_dipenuhi', '1') ? 'checked' : '' }} required>
                <div class="text-xs sm:text-sm text-slate-800">
                    <span class="font-bold text-slate-900 block">Pernyataan Pemenuhan Persyaratan Dokumen <span class="text-rose-600">*</span></span>
                    <span class="text-slate-600 leading-relaxed block mt-0.5">
                        Saya menyatakan telah membaca, memahami, dan melampirkan berkas persyaratan yang sah dan benar sesuai ketentuan permohonan surat RT di atas.
                    </span>
                </div>
            </label>
            @error('syarat_dipenuhi')
                <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- ============================================================ --}}
        {{-- TOMBOL SUBMIT                                                --}}
        {{-- ============================================================ --}}
        <button type="submit"
                class="w-full h-14 flex items-center justify-center gap-2
                       bg-emerald-700 hover:bg-emerald-800 active:bg-emerald-900 text-white
                       font-bold text-lg rounded-2xl shadow-md transition
                       focus:outline-none focus:ring-4 focus:ring-emerald-400"
                id="btn-submit">
            <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2.5"
                 viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/>
            </svg>
            KIRIM PERMOHONAN KE KETUA RT
        </button>

        <p class="text-center text-xs text-slate-400">
            Dengan mengirim permohonan ini, Anda menyatakan data yang diisi adalah benar dan sah.
        </p>

    </form>
</div>

{{-- ================================================================== --}}
{{-- Vanilla JS: toggle anggota fields + tampilkan nama file            --}}
{{-- ================================================================== --}}
<script>
    // Tampilkan / sembunyikan field anggota keluarga
    function toggleApplicantFields(radio) {
        const anggotaFields = document.getElementById('anggota-fields');
        const labelDiri     = document.getElementById('label-diri');
        const labelAnggota  = document.getElementById('label-anggota');

        if (radio.value === 'anggota_keluarga') {
            anggotaFields.classList.remove('hidden');
            labelAnggota.classList.add('border-emerald-600', 'bg-emerald-50');
            labelAnggota.classList.remove('border-slate-200', 'bg-white');
            labelDiri.classList.remove('border-emerald-600', 'bg-emerald-50');
            labelDiri.classList.add('border-slate-200', 'bg-white');
        } else {
            anggotaFields.classList.add('hidden');
            // Kosongkan supaya tidak ikut tervalidasi
            document.getElementById('applicant_name').value = '';
            document.getElementById('applicant_nik').value  = '';
            labelDiri.classList.add('border-emerald-600', 'bg-emerald-50');
            labelDiri.classList.remove('border-slate-200', 'bg-white');
            labelAnggota.classList.remove('border-emerald-600', 'bg-emerald-50');
            labelAnggota.classList.add('border-slate-200', 'bg-white');
        }
    }

    // Validasi file langsung saat dipilih (format: JPG/PNG/PDF, ukuran: maks. 2 MB).
    // Aturan ini harus sama dengan validasi server di LetterController@store.
    const FILE_ALLOWED_EXT = ['jpg', 'png', 'pdf'];
    const FILE_MAX_BYTES   = 2 * 1024 * 1024; // 2 MB (setara max:2048 KB di Laravel)

    const FILE_BOX_STATE_CLASSES = {
        netral: ['border-slate-300', 'bg-slate-50'],
        valid:  ['border-emerald-500', 'bg-emerald-50'],
        salah:  ['border-rose-400', 'bg-rose-50']
    };
    const FILE_BOX_ALL_CLASSES = [
        'border-slate-300', 'bg-slate-50',
        'border-emerald-500', 'bg-emerald-50',
        'border-rose-400', 'bg-rose-50',
        'hover:border-emerald-400', 'hover:bg-emerald-50'
    ];
    const FILE_TEXT_ALL_CLASSES = ['text-emerald-700', 'text-rose-600'];

    // Ubah warna kotak unggah (label pembungkus input) sesuai status
    function setFileBoxState(input, state) {
        const box = input.closest('label');
        if (!box) return;
        box.classList.remove(...FILE_BOX_ALL_CLASSES);
        box.classList.add(...FILE_BOX_STATE_CLASSES[state]);
        if (state === 'netral') {
            box.classList.add('hover:border-emerald-400', 'hover:bg-emerald-50');
        }
    }

    // Tampilkan nama file yang dipilih + periksa format & ukurannya
    function showFileName(input, labelId) {
        const label = document.getElementById(labelId);
        if (!label) return;

        // Pengguna membatalkan pilihan file -> kembali ke tampilan awal
        if (!input.files || input.files.length === 0) {
            label.textContent = '';
            label.classList.add('hidden');
            label.classList.remove(...FILE_TEXT_ALL_CLASSES);
            setFileBoxState(input, 'netral');
            return;
        }

        const file = input.files[0];
        const dotIndex  = file.name.lastIndexOf('.');
        const extension = dotIndex >= 0 ? file.name.slice(dotIndex + 1).toLowerCase() : '';

        let errorMessage = '';
        if (!FILE_ALLOWED_EXT.includes(extension)) {
            errorMessage = 'Format file tidak sesuai. Gunakan JPG, PNG, atau PDF.';
        } else if (file.size > FILE_MAX_BYTES) {
            errorMessage = 'Ukuran file melebihi batas maksimal 2 MB.';
        }

        label.classList.remove(...FILE_TEXT_ALL_CLASSES);

        if (errorMessage) {
            // File tidak valid: indikator merah, kosongkan input agar tidak ikut terkirim ke server
            input.value = '';
            label.textContent = '✖ ' + errorMessage;
            label.classList.add('text-rose-600');
            setFileBoxState(input, 'salah');
        } else {
            // File valid: indikator hijau + nama file
            label.textContent = '✔ ' + file.name;
            label.classList.add('text-emerald-700');
            setFileBoxState(input, 'valid');
        }

        label.classList.remove('hidden');
    }

    // Perbarui kotak persyaratan dinamis sesuai pilihan jenis surat
    function updateRequirements() {
        const select = document.getElementById('letter_type_id');
        const emptyBox = document.getElementById('requirements-empty');
        const contentBox = document.getElementById('requirements-content');
        const typeNameEl = document.getElementById('requirements-type-name');
        const listEl = document.getElementById('requirements-list');

        if (!select || !select.value) {
            if (emptyBox) emptyBox.classList.remove('hidden');
            if (contentBox) contentBox.classList.add('hidden');
            return;
        }

        const selectedOption = select.options[select.selectedIndex];
        const rawReqs = selectedOption.getAttribute('data-requirements');
        const typeName = selectedOption.getAttribute('data-name') || selectedOption.text.trim();

        let items = [];
        try {
            items = rawReqs ? JSON.parse(rawReqs) : [];
        } catch (e) {
            console.error('Gagal parse syarat surat:', e);
        }

        typeNameEl.textContent = typeName;
        listEl.innerHTML = '';

        if (items && items.length > 0) {
            items.forEach((item) => {
                const li = document.createElement('li');
                li.className = 'flex items-start gap-2.5 text-xs sm:text-sm text-slate-800 bg-white/80 p-2.5 rounded-xl border border-emerald-200/60 shadow-xs';
                li.innerHTML = `
                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-emerald-600 text-white text-[11px] font-bold flex-shrink-0 mt-0.5">✓</span>
                    <span class="font-medium leading-relaxed">${item}</span>
                `;
                listEl.appendChild(li);
            });
        } else {
            const li = document.createElement('li');
            li.className = 'text-xs text-slate-500 italic p-2';
            li.textContent = 'Tidak ada persyaratan berkas khusus.';
            listEl.appendChild(li);
        }

        if (emptyBox) emptyBox.classList.add('hidden');
        if (contentBox) contentBox.classList.remove('hidden');
    }

    // Jalankan update persyaratan saat halaman dimuat jika ada nilai awal terpilih
    document.addEventListener('DOMContentLoaded', function () {
        updateRequirements();
    });

    // Loading state saat submit
    document.getElementById('form-surat').addEventListener('submit', function () {
        const btn = document.getElementById('btn-submit');
        btn.disabled = true;
        btn.innerHTML = `<svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
        </svg> Mengirim Permohonan...`;
    });
</script>
@endsection