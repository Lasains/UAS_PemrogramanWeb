<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AttachmentController extends Controller
{
    /**
     * Sajikan file KTP yang dilampirkan pada surat.
     *
     * Otorisasi:
     *   - admin_rt → boleh lihat semua
     *   - warga pemilik (letters.user_id === auth()->id()) → boleh lihat miliknya
     *   - selain itu → 403
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException 403 | 404
     */
    public function ktp(Request $request, Letter $letter): BinaryFileResponse
    {
        $this->authorizeAccess($letter);

        return $this->serveFile($letter->ktp_file_path, 'KTP');
    }

    /**
     * Sajikan file KK yang dilampirkan pada surat.
     */
    public function kk(Request $request, Letter $letter): BinaryFileResponse
    {
        $this->authorizeAccess($letter);

        return $this->serveFile($letter->kk_file_path, 'KK');
    }

    /**
     * Sajikan berkas lampiran pendukung lainnya yang dilampirkan pada surat.
     */
    public function lampiran(Request $request, Letter $letter): BinaryFileResponse
    {
        $this->authorizeAccess($letter);

        return $this->serveFile($letter->lampiran_file_path, 'Dokumen Pendukung');
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    /**
     * Periksa otorisasi akses berkas.
     * - admin_rt : izin penuh.
     * - warga    : hanya jika letter.user_id == auth()->id().
     * - lainnya  : abort(403).
     */
    private function authorizeAccess(Letter $letter): void
    {
        $user = auth()->user();

        // admin_rt boleh mengakses semua berkas
        if ($user->isAdminRt()) {
            return;
        }

        // warga hanya boleh mengakses miliknya sendiri
        if ($user->isWarga() && (int) $letter->user_id === (int) $user->id) {
            return;
        }

        abort(403, 'Akses ditolak: Anda tidak memiliki izin untuk melihat berkas ini.');
    }

    /**
     * Buka file dari storage dan kembalikan sebagai BinaryFileResponse.
     * Jika path kosong atau file tidak ada di disk → abort(404).
     *
     * @param string|null $relativePath  Path relatif di disk 'public'
     * @param string      $label         Nama berkas untuk pesan error
     */
    private function serveFile(?string $relativePath, string $label): BinaryFileResponse
    {
        // Path belum pernah disimpan (kolom null)
        if (empty($relativePath)) {
            abort(404, "Berkas {$label} tidak ditemukan pada permohonan ini.");
        }

        // Konversi path relatif ke path absolut di disk 'public'
        $absolutePath = Storage::disk('public')->path($relativePath);

        // File tidak ada secara fisik di storage
        if (! file_exists($absolutePath)) {
            abort(404, "Berkas {$label} tidak tersedia. Mungkin sudah dihapus.");
        }

        // Tentukan header Content-Disposition:
        // - PDF → inline (buka di tab browser)
        // - Gambar → inline agar bisa dipreview langsung
        $extension   = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        $disposition = 'inline';

        return response()->file($absolutePath, [
            'Content-Disposition' => $disposition . '; filename="' . basename($absolutePath) . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
