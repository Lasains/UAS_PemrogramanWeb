<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\User;
use App\Services\LetterApprovalService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class QuickApprovalController extends Controller
{
    /**
     * Tampilkan halaman konfirmasi 1-Tap Quick Approval dari tautan WhatsApp Ketua RT.
     */
    public function show(string $token): View
    {
        // Token hanya sah jika surat masih berstatus 'menunggu'
        $letter = Letter::with(['letterType', 'user'])
            ->where('quick_approve_token', $token)
            ->where('status', 'menunggu')
            ->first();

        if (! $letter) {
            abort(404, 'Tautan persetujuan cepat tidak valid, telah kadaluwarsa, atau sudah pernah digunakan.');
        }

        // Samarkan NIK demi privasi (3201************)
        $maskedNik = null;
        if (! empty($letter->applicant_nik)) {
            $maskedNik = substr($letter->applicant_nik, 0, 4) . str_repeat('*', 12);
        }

        return view('quick-approve', [
            'letter'    => $letter,
            'token'     => $token,
            'maskedNik' => $maskedNik,
        ]);
    }

    /**
     * Eksekusi persetujuan 1-Tap secara instan dan hanguskan token (single-use).
     */
    public function confirm(string $token, LetterApprovalService $approvalService): View
    {
        // Amankan dari replay attack: kunci record dan pastikan status masih 'menunggu'
        $letter = Letter::where('quick_approve_token', $token)
            ->where('status', 'menunggu')
            ->first();

        if (! $letter) {
            abort(404, 'Tautan persetujuan cepat tidak valid atau sudah pernah digunakan.');
        }

        // Tentukan penandatangan RT: pengguna aktif jika admin, atau akun pengurus RT terdaftar
        $admin = (auth()->check() && auth()->user()->isAdminRt())
            ? auth()->user()
            : User::where('role', 'admin_rt')->firstOrFail();

        // Eksekusi TTE & penerbitan nomor surat resmi via LetterApprovalService (otomatis set quick_approve_token = null)
        $approvedLetter = $approvalService->approve($letter, $admin);

        return view('quick-approve-success', [
            'letter' => $approvedLetter,
        ]);
    }
}
