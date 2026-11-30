<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\User;
use App\Services\LetterApprovalService;
use App\Services\LetterPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminLetterController extends Controller
{
    /**
     * Tampilkan ringkasan statistik dan antrean terbaru di Dashboard RT.
     */
    public function dashboard(): View
    {
        $stats = [
            'total'     => Letter::count(),
            'menunggu'  => Letter::where('status', 'menunggu')->count(),
            'disetujui' => Letter::where('status', 'disetujui')->count(),
            'ditolak'   => Letter::where('status', 'ditolak')->count(),
        ];

        // Eager load relasi user dan letterType untuk mencegah N+1 query
        $recentLetters = Letter::with('user', 'letterType')
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', [
            'stats'         => $stats,
            'recentLetters' => $recentLetters,
        ]);
    }

    /**
     * Tampilkan daftar antrean permohonan surat dengan filter status.
     * Menggunakan eager loading with('user', 'letterType').
     */
    public function index(Request $request): View
    {
        $status = $request->query('status', 'semua');

        $query = Letter::with('user', 'letterType');

        if (in_array($status, ['menunggu', 'disetujui', 'ditolak'])) {
            $query->where('status', $status);
        }

        $letters = $query->latest()->get();

        // Hitungan per status untuk indikator jumlah pada tab filter
        $counts = [
            'semua'     => Letter::count(),
            'menunggu'  => Letter::where('status', 'menunggu')->count(),
            'disetujui' => Letter::where('status', 'disetujui')->count(),
            'ditolak'   => Letter::where('status', 'ditolak')->count(),
        ];

        return view('admin.permohonan.index', [
            'letters'       => $letters,
            'currentStatus' => $status,
            'counts'        => $counts,
        ]);
    }

    /**
     * Rekap laporan bulanan jumlah surat per status (PRD §7: /admin/laporan).
     */
    public function laporan(Request $request): View
    {
        $selectedYear = (int) $request->query('tahun', now()->year);

        $availableYears = Letter::selectRaw('YEAR(created_at) as year')
            ->whereNotNull('created_at')
            ->groupBy('year')
            ->orderByDesc('year')
            ->pluck('year')
            ->toArray();

        if (! in_array(now()->year, $availableYears)) {
            array_unshift($availableYears, now()->year);
        }

        $rawRows = Letter::selectRaw(
                'MONTH(created_at) as bulan,
                 COUNT(*) as total,
                 SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as menunggu,
                 SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as disetujui,
                 SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as ditolak',
                ['menunggu', 'disetujui', 'ditolak']
            )
            ->whereYear('created_at', $selectedYear)
            ->groupBy('bulan')
            ->orderBy('bulan')
            ->get()
            ->keyBy('bulan');

        $perJenis = Letter::with('letterType')
            ->selectRaw('letter_type_id, COUNT(*) as total')
            ->whereYear('created_at', $selectedYear)
            ->groupBy('letter_type_id')
            ->get();

        $totalTahun = [
            'total'     => Letter::whereYear('created_at', $selectedYear)->count(),
            'menunggu'  => Letter::whereYear('created_at', $selectedYear)->where('status', 'menunggu')->count(),
            'disetujui' => Letter::whereYear('created_at', $selectedYear)->where('status', 'disetujui')->count(),
            'ditolak'   => Letter::whereYear('created_at', $selectedYear)->where('status', 'ditolak')->count(),
        ];

        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return view('admin.laporan', [
            'rawRows'        => $rawRows,
            'perJenis'       => $perJenis,
            'totalTahun'     => $totalTahun,
            'namaBulan'      => $namaBulan,
            'selectedYear'   => $selectedYear,
            'availableYears' => $availableYears,
        ]);
    }

    /**
     * Tampilkan detail berkas permohonan surat warga (preview KTP/KK & tombol TTE).
     */
    public function show(Letter $letter): View
    {
        // Eager load relasi user dan letterType untuk mencegah N+1
        $letter->loadMissing(['user', 'letterType']);

        return view('admin.permohonan.show', [
            'letter' => $letter,
        ]);
    }

    /**
     * Setujui dan sahkan permohonan surat secara digital (TTE).
     * Menggunakan DB::transaction dan lockForUpdate untuk mencegah race condition penomoran surat.
     */
    public function approve(Letter $letter, LetterApprovalService $approvalService): RedirectResponse
    {
        $approvalService->approve($letter, auth()->user());

        return redirect()->back()->with('success', 'Surat pengantar berhasil disetujui dan ditandatangani secara elektronik.');
    }

    /**
     * Tampilkan formulir pelayanan surat di tempat (walk-in) untuk warga lansia.
     */
    public function walkInCreate(): View
    {
        $letterTypes = LetterType::orderBy('name')->get();

        return view('admin.permohonan.walk-in', [
            'letterTypes' => $letterTypes,
        ]);
    }

    /**
     * Simpan permohonan surat walk-in dan langsung terbitkan (status disetujui + TTE) seketika.
     */
    public function walkInStore(Request $request, LetterApprovalService $approvalService): RedirectResponse
    {
        $validated = $request->validate([
            'applicant_nik'  => ['required', 'digits:16'],
            'applicant_name' => ['required', 'string', 'max:255'],
            'no_kk'          => ['nullable', 'digits:16'],
            'phone'          => ['nullable', 'string', 'max:20'],
            'letter_type_id' => ['required', 'integer', 'exists:letter_types,id'],
            'purpose'        => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'applicant_nik.required'  => 'NIK warga pemohon wajib diisi 16 digit.',
            'applicant_nik.digits'    => 'NIK harus tepat 16 digit angka.',
            'applicant_name.required' => 'Nama lengkap warga wajib diisi.',
            'letter_type_id.required' => 'Jenis surat wajib dipilih.',
            'letter_type_id.exists'   => 'Jenis surat yang dipilih tidak valid.',
            'purpose.required'        => 'Keperluan surat wajib diisi.',
            'purpose.min'             => 'Keperluan surat minimal 5 karakter.',
        ]);

        // Cari atau buat akun warga untuk menampung data surat
        $resident = User::where('nik', $validated['applicant_nik'])->first();
        if (!$resident) {
            $resident = User::create([
                'nik'      => $validated['applicant_nik'],
                'name'     => $validated['applicant_name'],
                'no_kk'    => $validated['no_kk'] ?? $validated['applicant_nik'],
                'phone'    => $validated['phone'] ?? '080000000000',
                'email'    => null,
                'password' => bcrypt(Str::random(16)),
                'role'     => 'warga',
            ]);
        }

        // Buat record surat tanpa file KTP/KK (walk-in fisik terverifikasi langsung oleh RT)
        $letter = Letter::create([
            'user_id'        => $resident->id,
            'letter_type_id' => $validated['letter_type_id'],
            'applicant_name' => $validated['applicant_name'],
            'applicant_nik'  => $validated['applicant_nik'],
            'purpose'        => $validated['purpose'],
            'status'         => 'menunggu',
            'ktp_file_path'  => null,
            'kk_file_path'   => null,
        ]);

        // Terbitkan dan tandatangani secara digital seketika
        $approvedLetter = $approvalService->approve($letter, auth()->user());

        return redirect()
            ->route('admin.permohonan.show', $approvedLetter->id)
            ->with('success', 'Surat permohonan di tempat (walk-in) berhasil diterbitkan dan disahkan! Dokumen PDF resmi siap dicetak.');
    }

    /**
     * Tolak permohonan surat dengan alasan wajib (min 5 karakter).
     */
    public function reject(Request $request, Letter $letter): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi agar warga mengetahui perbaikan yang diperlukan.',
            'rejection_reason.min'      => 'Alasan penolakan minimal 5 karakter.',
            'rejection_reason.max'      => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        $letter->update([
            'status'           => 'ditolak',
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        return redirect()->back()->with('success', 'Permohonan surat berhasil ditolak beserta catatan alasan.');
    }

    /**
     * Unduh atau buka dokumen PDF surat pengantar yang telah disetujui.
     */
    public function download(Letter $letter, LetterPdfService $pdfService): Response
    {
        return $pdfService->generateResponse($letter, auth()->user());
    }
}
