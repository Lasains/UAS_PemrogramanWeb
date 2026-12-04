<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Models\Letter;
use App\Models\LetterType;
use App\Services\LetterPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class LetterController extends Controller
{
    /**
     * Tampilkan form pengajuan surat baru.
     */
    public function create(): View
    {
        $letterTypes = LetterType::orderBy('name')->get();

        return view('warga.create_surat', [
            'letterTypes' => $letterTypes,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();

        // Catatan: rule bawaan 'mimes:jpg' di Laravel juga ikut meloloskan JPEG
        // (jpg & jpeg dianggap satu jenis). Karena JPEG harus ditolak, ditambahkan
        // pemeriksaan ekstensi asli file lewat closure di bawah ini.
        $onlyJpgPngPdf = function (string $attribute, mixed $value, \Closure $fail): void {
            if (! $value instanceof UploadedFile) {
                return;
            }

            $extension = strtolower($value->getClientOriginalExtension());

            if (! in_array($extension, ['jpg', 'png', 'pdf'], true)) {
                $fail('Format file tidak sesuai. Gunakan JPG, PNG, atau PDF.');
            }
        };

        $rules = [
            'letter_type_id'  => ['required', 'integer', 'exists:letter_types,id'],
            'applicant_type'  => ['required', 'in:diri_sendiri,anggota_keluarga'],
            'purpose'         => ['required', 'string', 'min:10', 'max:1000'],
            'ktp_file'        => ['required', 'file', 'mimes:jpg,png,pdf', $onlyJpgPngPdf, 'max:2048'],
            'kk_file'         => ['required', 'file', 'mimes:jpg,png,pdf', $onlyJpgPngPdf, 'max:2048'],
            'lampiran_file'   => ['nullable', 'file', 'mimes:jpg,png,pdf', $onlyJpgPngPdf, 'max:2048'],
            'syarat_dipenuhi' => ['sometimes', 'accepted'],
        ];

        // Jika anggota keluarga: wajib isi nama & NIK
        if ($request->input('applicant_type') === 'anggota_keluarga') {
            $rules['applicant_name'] = ['required', 'string', 'max:255'];
            $rules['applicant_nik']  = ['required', 'digits:16'];
        }

        $messages = [
            'letter_type_id.required'  => 'Pilihan jenis surat wajib dipilih.',
            'letter_type_id.exists'    => 'Jenis surat tidak valid.',
            'applicant_type.required'  => 'Pilih apakah surat untuk diri sendiri atau anggota keluarga.',
            'purpose.required'         => 'Kolom keperluan wajib diisi.',
            'purpose.min'              => 'Keperluan minimal 10 karakter agar jelas.',
            'ktp_file.required'        => 'File foto KTP wajib diunggah.',
            'ktp_file.file'            => 'File KTP tidak valid.',
            'ktp_file.mimes'           => 'Format file tidak sesuai. Gunakan JPG, PNG, atau PDF.',
            'ktp_file.max'             => 'Ukuran file melebihi batas maksimal 2 MB.',
            'ktp_file.uploaded'        => 'Ukuran file melebihi batas maksimal 2 MB.',
            'kk_file.required'         => 'File foto Kartu Keluarga wajib diunggah.',
            'kk_file.file'             => 'File Kartu Keluarga tidak valid.',
            'kk_file.mimes'            => 'Format file tidak sesuai. Gunakan JPG, PNG, atau PDF.',
            'kk_file.max'              => 'Ukuran file melebihi batas maksimal 2 MB.',
            'kk_file.uploaded'         => 'Ukuran file melebihi batas maksimal 2 MB.',
            'lampiran_file.file'       => 'Berkas pendukung tidak valid.',
            'lampiran_file.mimes'      => 'Format file tidak sesuai. Gunakan JPG, PNG, atau PDF.',
            'lampiran_file.max'        => 'Ukuran file melebihi batas maksimal 2 MB.',
            'lampiran_file.uploaded'   => 'Ukuran file melebihi batas maksimal 2 MB.',
            'syarat_dipenuhi.accepted' => 'Anda wajib menyetujui pernyataan pemenuhan persyaratan berkas.',
            'applicant_name.required'  => 'Nama anggota keluarga wajib diisi.',
            'applicant_nik.required'   => 'NIK anggota keluarga wajib diisi (16 digit).',
            'applicant_nik.digits'     => 'NIK harus tepat 16 digit angka.',
        ];

        $validated = $request->validate($rules, $messages);

        // ----------------------------------------------------------------
        // Tentukan data pemohon
        // ----------------------------------------------------------------
        if ($validated['applicant_type'] === 'diri_sendiri') {
            $applicantName = $user->name;
            $applicantNik  = $user->nik;
        } else {
            $applicantName = $validated['applicant_name'];
            $applicantNik  = $validated['applicant_nik'];
        }

        // ----------------------------------------------------------------
        // Simpan file ke storage/app/public/letters/{user_id}/
        // (dilindungi oleh middleware kepemilikan data pada endpoint download)
        // ----------------------------------------------------------------
        $folder       = 'letters/' . $user->id;
        $ktpPath      = $request->file('ktp_file')->store($folder, 'public');
        $kkPath       = $request->file('kk_file')->store($folder, 'public');
        $lampiranPath = $request->hasFile('lampiran_file')
            ? $request->file('lampiran_file')->store($folder, 'public')
            : null;

        // ----------------------------------------------------------------
        // Buat record surat — status awal 'menunggu'
        // ----------------------------------------------------------------
        Letter::create([
            'user_id'             => $user->id,
            'letter_type_id'      => $validated['letter_type_id'],
            'applicant_name'      => $applicantName,
            'applicant_nik'       => $applicantNik,
            'purpose'             => $validated['purpose'],
            'ktp_file_path'       => $ktpPath,
            'kk_file_path'        => $kkPath,
            'lampiran_file_path'  => $lampiranPath,
            'status'              => 'menunggu',
            'quick_approve_token' => Str::random(40),
        ]);

        return redirect()
            ->route('warga.dashboard')
            ->with('success', 'Permohonan surat berhasil dikirim! Mohon tunggu verifikasi dari Ketua RT.');
    }

    /**
     * Batalkan permohonan surat (hanya jika pemilik dan status masih 'menunggu').
     */
    public function destroy(Letter $letter): RedirectResponse
    {
        // Otorisasi kepemilikan surat
        if ((int) $letter->user_id !== (int) auth()->id()) {
            abort(403, 'Akses ditolak: Anda bukan pemilik surat ini.');
        }

        // Validasi status: hanya surat berstatus 'menunggu' yang dapat dibatalkan
        if ($letter->status !== 'menunggu') {
            abort(403, 'Surat yang sudah diproses tidak dapat dibatalkan.');
        }

        // Hapus file lampiran KTP, KK, dan berkas pendukung dari storage jika ada
        if ($letter->ktp_file_path && Storage::disk('public')->exists($letter->ktp_file_path)) {
            Storage::disk('public')->delete($letter->ktp_file_path);
        }

        if ($letter->kk_file_path && Storage::disk('public')->exists($letter->kk_file_path)) {
            Storage::disk('public')->delete($letter->kk_file_path);
        }

        if ($letter->lampiran_file_path && Storage::disk('public')->exists($letter->lampiran_file_path)) {
            Storage::disk('public')->delete($letter->lampiran_file_path);
        }

        $letter->delete();

        return redirect()
            ->route('warga.dashboard')
            ->with('success', 'Permohonan surat berhasil dibatalkan.');
    }

    /**
     * Unduh atau buka dokumen PDF surat pengantar yang telah disetujui.
     */
    public function download(Letter $letter, LetterPdfService $pdfService): Response
    {
        return $pdfService->generateResponse($letter, auth()->user());
    }
}