<?php

namespace App\Helpers;

use App\Models\Letter;

class WhatsAppHelper
{
    /**
     * Format nomor telepon lokal Indonesia (08... / +628... / 8...) menjadi format internasional 628...
     *
     * @param string|null $phone
     * @return string
     */
    public static function formatPhone(?string $phone): string
    {
        if (empty($phone)) {
            return '';
        }

        // Hapus semua karakter non-angka
        $clean = preg_replace('/[^0-9]/', '', $phone);

        if (empty($clean)) {
            return '';
        }

        // Jika nomor diawali '0', ganti menjadi '62' (contoh: 0812... -> 62812...)
        if (str_starts_with($clean, '0')) {
            $clean = '62' . substr($clean, 1);
        } elseif (str_starts_with($clean, '8')) {
            // Jika diawali langsung angka '8', tambahkan kode negara '62' (contoh: 812... -> 62812...)
            $clean = '62' . $clean;
        }

        return $clean;
    }

    /**
     * Bangun pesan notifikasi persetujuan surat sesuai spesifikasi PRD FR-5:
     * "Halo Bapak/Ibu [Nama], permohonan [Jenis Surat] Anda dengan nomor surat [Nomor] telah DISETUJUI oleh Ketua RT.
     * Anda dapat mengunduh dokumen resmi PDF yang sah melalui tautan berikut: [Link_Download_PDF]. Terima kasih."
     *
     * @param Letter $letter
     * @return string
     */
    public static function buildApprovedMessage(Letter $letter): string
    {
        $applicantName = $letter->applicant_name ?: ($letter->user->name ?? 'Warga');
        $letterTypeName = $letter->letterType->name ?? 'Surat Pengantar';
        $letterNumber = $letter->letter_number ?? '-';
        $downloadUrl = route('warga.surat.download', $letter->id);

        return "Halo Bapak/Ibu {$applicantName}, permohonan {$letterTypeName} Anda dengan nomor surat {$letterNumber} telah DISETUJUI oleh Ketua RT. Anda dapat mengunduh dokumen resmi PDF yang sah melalui tautan berikut: {$downloadUrl}. Terima kasih.";
    }

    /**
     * Bangun URL langsung menuju WhatsApp Web / Mobile (https://wa.me/62...?...).
     *
     * @param Letter $letter
     * @return string|null
     */
    public static function generateNotificationUrl(Letter $letter): ?string
    {
        $rawPhone = $letter->user->phone ?? null;
        $formattedPhone = self::formatPhone($rawPhone);

        if (empty($formattedPhone)) {
            return null;
        }

        $message = self::buildApprovedMessage($letter);

        return "https://wa.me/{$formattedPhone}?text=" . urlencode($message);
    }
}
