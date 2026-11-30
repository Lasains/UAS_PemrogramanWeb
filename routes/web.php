<?php

use App\Http\Controllers\Admin\AdminLetterController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\QuickApprovalController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\Warga\DashboardController as WargaDashboardController;
use App\Http\Controllers\Warga\LetterController as WargaLetterController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

// Halaman Publik Verifikasi TTE Surat (Tanpa Login)
Route::get('/verifikasi-surat/{token}', [VerificationController::class, 'show'])->name('surat.verifikasi');

// Magic Approval Link via WhatsApp (1-Tap Approval)
Route::get('/quick-approve/{token}',  [QuickApprovalController::class, 'show'])->name('quick-approve.show');
Route::post('/quick-approve/{token}', [QuickApprovalController::class, 'confirm'])->name('quick-approve.confirm');

// Guest Auth Routes (Warga)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);
});

// Portal Khusus Pengurus RT (Login & Registrasi Rahasia dengan Kode Otorisasi)
Route::middleware('guest')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/login',    [AdminAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login',   [AdminAuthController::class, 'login']);
    Route::get('/register', [AdminAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register',[AdminAuthController::class, 'register']);
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // ----------------------------------------------------------------
    // Attachment: file KTP & KK — otorisasi di dalam controller
    // Dapat diakses oleh admin_rt maupun warga pemilik surat
    // ----------------------------------------------------------------
    Route::get('/surat/{letter}/ktp', [AttachmentController::class, 'ktp'])->name('attachment.ktp');
    Route::get('/surat/{letter}/kk',  [AttachmentController::class, 'kk'])->name('attachment.kk');
    Route::get('/surat/{letter}/lampiran', [AttachmentController::class, 'lampiran'])->name('attachment.lampiran');

    // Admin RT Routes
    Route::middleware('role:admin_rt')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard',  [AdminLetterController::class, 'dashboard'])->name('dashboard');
        Route::get('/laporan',    [AdminLetterController::class, 'laporan'])->name('laporan');
        Route::get('/permohonan', [AdminLetterController::class, 'index'])->name('permohonan.index');
        Route::get('/permohonan/walk-in',  [AdminLetterController::class, 'walkInCreate'])->name('permohonan.walkin.create');
        Route::post('/permohonan/walk-in', [AdminLetterController::class, 'walkInStore'])->name('permohonan.walkin.store');
        Route::get('/permohonan/{letter}', [AdminLetterController::class, 'show'])->name('permohonan.show');
        Route::post('/permohonan/{letter}/approve', [AdminLetterController::class, 'approve'])->name('permohonan.approve');
        Route::post('/permohonan/{letter}/reject',  [AdminLetterController::class, 'reject'])->name('permohonan.reject');
        Route::get('/permohonan/{letter}/download', [AdminLetterController::class, 'download'])->name('permohonan.download');
        Route::get('/surat/{letter}/pdf',           [AdminLetterController::class, 'download'])->name('surat.pdf');
    });

    // Warga Routes
    Route::middleware('role:warga')->prefix('warga')->name('warga.')->group(function () {
        Route::get('/dashboard', [WargaDashboardController::class, 'index'])->name('dashboard');

        // Pengajuan surat baru, batalkan & unduh PDF
        Route::get('/surat/create',    [WargaLetterController::class, 'create'])->name('surat.create');
        Route::post('/surat',          [WargaLetterController::class, 'store'])->name('surat.store');
        Route::delete('/surat/{letter}', [WargaLetterController::class, 'destroy'])->name('surat.destroy');
        Route::get('/surat/{letter}/download', [WargaLetterController::class, 'download'])->name('surat.download');
    });
});
