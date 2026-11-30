<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificationController extends Controller
{
    /**
     * Halaman verifikasi publik keabsahan tanda tangan elektronik surat pengantar.
     * Dapat diakses 100% bebas oleh siapa saja tanpa perlu login (kelurahan, kepolisian, dsb).
     */
    public function show(string $token): View
    {
        // Cari surat berdasarkan token dan pastikan statusnya sudah disetujui
        $letter = Letter::with('letterType')
            ->where('verification_token', $token)
            ->where('status', 'disetujui')
            ->first();

        // Samarkan NIK demi privasi data kependudukan: 4 digit awal + 12 bintang (3201************)
        $maskedNik = null;
        if ($letter && ! empty($letter->applicant_nik)) {
            $prefix = substr($letter->applicant_nik, 0, 4);
            $maskedNik = $prefix . str_repeat('*', 12);
        }

        return view('verifikasi', [
            'isValid'   => (bool) $letter,
            'letter'    => $letter,
            'token'     => $token,
            'maskedNik' => $maskedNik,
        ]);
    }
}
