<?php

namespace App\Services;

use App\Models\Letter;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class LetterPdfService
{
    /**
     * Otorisasi hak akses unduh PDF untuk pengguna tertentu.
     *
     * @param Letter $letter
     * @param User $user
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    public function authorize(Letter $letter, User $user): void
    {
        // Admin RT berhak mengunduh/melihat seluruh surat
        if ($user->isAdminRt()) {
            return;
        }

        // Warga hanya boleh mengakses surat miliknya sendiri
        if ($user->isWarga() && (int) $letter->user_id === (int) $user->id) {
            return;
        }

        abort(403, 'Akses ditolak: Anda tidak memiliki hak untuk mengunduh dokumen surat ini.');
    }

    /**
     * Pastikan status surat sudah disetujui sebelum dapat digenerate/diunduh.
     *
     * @param Letter $letter
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    public function ensureApproved(Letter $letter): void
    {
        if ($letter->status !== 'disetujui') {
            abort(403, 'Surat belum disetujui sehingga belum dapat diunduh.');
        }
    }

    /**
     * Generate response PDF untuk surat yang telah disetujui.
     *
     * @param Letter $letter
     * @param User|null $user Jika disediakan, otorisasi akan divalidasi
     * @param string $disposition 'inline' (stream) atau 'attachment' (download)
     * @return Response
     */
    public function generateResponse(Letter $letter, ?User $user = null, string $disposition = 'inline'): Response
    {
        if ($user !== null) {
            $this->authorize($letter, $user);
        }

        $this->ensureApproved($letter);

        // Eager load relasi untuk mencegah N+1
        $letter->loadMissing(['user', 'letterType']);

        $pdf = Pdf::loadView('pdf.surat-pengantar', [
            'letter' => $letter,
        ]);

        $safeNumber = Str::slug(str_replace(['/', '\\'], '-', $letter->letter_number ?? ('surat-' . $letter->id)));
        $filename = 'surat-pengantar-' . $safeNumber . '.pdf';

        if ($disposition === 'attachment') {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }
}
