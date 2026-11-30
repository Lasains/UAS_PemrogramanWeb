<?php

namespace App\Services;

use App\Models\Letter;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LetterApprovalService
{
    /**
     * Setujui dan sahkan permohonan surat secara digital (TTE).
     * Menggunakan DB::transaction dan lockForUpdate untuk mencegah race condition nomor surat.
     *
     * @param Letter $letter
     * @param User $admin
     * @return Letter
     */
    public function approve(Letter $letter, User $admin): Letter
    {
        return DB::transaction(function () use ($letter, $admin) {
            // Lock record surat yang sedang diproses
            $lockedLetter = Letter::where('id', $letter->id)->lockForUpdate()->firstOrFail();

            $now = now();
            $year = $now->year;
            $romanMonths = [
                1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
                7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
            ];
            $romanMonth = $romanMonths[$now->month] ?? 'I';

            // Kunci dan hitung nomor urut tertinggi pada bulan & tahun berjalan
            $pattern = "%/RT02/{$romanMonth}/{$year}";
            $existingLetters = Letter::where('letter_number', 'like', $pattern)
                ->whereNotNull('letter_number')
                ->lockForUpdate()
                ->get();

            $maxSeq = 0;
            foreach ($existingLetters as $existing) {
                if (preg_match('/^02\/(\d+)\/RT02\/' . $romanMonth . '\/' . $year . '$/', $existing->letter_number, $matches)) {
                    $seq = (int) $matches[1];
                    if ($seq > $maxSeq) {
                        $maxSeq = $seq;
                    }
                }
            }

            $nextSeq = $maxSeq + 1;
            $letterNumber = sprintf('02/%03d/RT02/%s/%d', $nextSeq, $romanMonth, $year);

            // ── Logika Delegasi (FR-3) ──────────────────────────────────────
            // Jika approver adalah Sekretaris RT, surat ditandatangani "a.n." Ketua RT.
            $isDelegated = $admin->isSecretaryRt();

            if ($isDelegated) {
                // Format: "a.n. Ketua RT 02 (Arif Rachman)"
                $signedBy = "a.n. Ketua RT 02 ({$admin->name})";
            } else {
                $signedBy = $admin->name;
            }
            // ────────────────────────────────────────────────────────────────

            $lockedLetter->update([
                'letter_number'       => $letterNumber,
                'verification_token'  => Str::uuid()->toString(),
                'quick_approve_token' => null,
                'signed_by'           => $signedBy,
                'is_delegated'        => $isDelegated,
                'approved_at'         => $now,
                'status'              => 'disetujui',
                'rejection_reason'    => null,
            ]);

            return $lockedLetter->fresh();
        });
    }
}
