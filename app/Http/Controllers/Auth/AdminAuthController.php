<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    /**
     * Tampilkan formulir masuk khusus Pengurus RT.
     */
    public function showLoginForm(): View
    {
        return view('auth.admin-login');
    }

    /**
     * Proses autentikasi login khusus Pengurus RT (Ketua & Sekretaris).
     */
    public function login(Request $request): RedirectResponse
    {
        $loginValue = $request->input('login') ?? $request->input('nik') ?? $request->input('email');
        $request->merge(['login' => $loginValue]);

        $request->validate([
            'login'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required'    => 'NIK atau Email Pengurus RT wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $this->ensureIsNotRateLimited($request, $loginValue);

        $isEmail = filter_var($loginValue, FILTER_VALIDATE_EMAIL);
        $credentials = [
            $isEmail ? 'email' : 'nik' => $loginValue,
            'password' => $request->input('password'),
        ];

        $remember = $request->boolean('remember');

        if (!Auth::attempt($credentials, $remember)) {
            $this->incrementLoginAttempts($request, $loginValue);

            throw ValidationException::withMessages([
                'login' => 'Kredensial pengurus RT yang Anda masukkan tidak cocok.',
            ]);
        }

        // Pastikan hanya role admin_rt yang boleh masuk melalui portal ini
        if (!Auth::user()->isAdminRt()) {
            Auth::logout();
            $this->incrementLoginAttempts($request, $loginValue);

            throw ValidationException::withMessages([
                'login' => 'Akses ditolak: Akun Anda terdaftar sebagai Warga. Silakan masuk melalui Portal Warga.',
            ]);
        }

        $this->clearLoginAttempts($request, $loginValue);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'))
            ->with('success', 'Selamat datang kembali, ' . Auth::user()->name . '!');
    }

    /**
     * Tampilkan formulir registrasi rahasia khusus Pengurus RT.
     * Wajib menyertakan token acak rahasia (?token=...) agar warga yang mengetik URL manual ditolak dengan 404.
     */
    public function showRegisterForm(Request $request): View
    {
        $expectedToken = config('auth.rt_registration_token', 'sec_rt_8f93a1c4e7025b6d91a8e32c0f4b7a15');
        $providedToken = $request->query('token');

        // Jika tidak ada token atau token salah, samarkan rute dengan 404 Not Found
        if (empty($providedToken) || !hash_equals($expectedToken, (string) $providedToken)) {
            abort(404, 'Halaman pendaftaran tidak ditemukan.');
        }

        return view('auth.admin-register', [
            'token' => $providedToken,
        ]);
    }

    /**
     * Proses pendaftaran pengurus RT baru yang diproteksi token URL acak.
     */
    public function register(Request $request): RedirectResponse
    {
        $expectedToken = config('auth.rt_registration_token', 'sec_rt_8f93a1c4e7025b6d91a8e32c0f4b7a15');
        $providedToken = $request->input('token') ?? $request->query('token');

        // Cegah akses submit langsung tanpa token yang valid
        if (empty($providedToken) || !hash_equals($expectedToken, (string) $providedToken)) {
            abort(404, 'Halaman pendaftaran tidak ditemukan.');
        }

        $request->validate([
            'nik'        => ['required', 'digits:16', 'unique:users,nik'],
            'name'       => ['required', 'string', 'min:3', 'max:255'],
            'no_kk'      => ['nullable', 'digits:16'],
            'phone'      => ['required', 'string', 'max:20'],
            'email'      => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'position'   => ['required', 'in:ketua_rt,sekretaris_rt'],
            'password'   => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nik.required'        => 'NIK 16 digit wajib diisi.',
            'nik.digits'          => 'NIK harus tepat 16 digit angka.',
            'nik.unique'          => 'NIK ini telah terdaftar di sistem.',
            'name.required'       => 'Nama lengkap wajib diisi.',
            'phone.required'      => 'Nomor telepon/WhatsApp wajib diisi.',
            'email.required'      => 'Alamat email dinas/pribadi wajib diisi.',
            'email.unique'        => 'Email ini telah terdaftar di sistem.',
            'position.required'   => 'Pilih jabatan kepengurusan RT.',
            'position.in'         => 'Jabatan harus Ketua RT atau Sekretaris RT.',
            'password.required'   => 'Kata sandi wajib diisi.',
            'password.min'        => 'Kata sandi minimal 8 karakter.',
            'password.confirmed'  => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::create([
            'nik'      => $request->input('nik'),
            'name'     => $request->input('name'),
            'no_kk'    => $request->input('no_kk') ?: $request->input('nik'),
            'phone'    => $request->input('phone'),
            'email'    => $request->input('email'),
            'password' => Hash::make($request->input('password')),
            'role'     => 'admin_rt',
            'position' => $request->input('position'),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        $jabatanText = $user->isSecretaryRt() ? 'Sekretaris RT' : 'Ketua RT';

        return redirect()->route('admin.dashboard')
            ->with('success', "Selamat datang! Akun resmi {$jabatanText} atas nama {$user->name} berhasil didaftarkan dan diaktifkan.");
    }

    /**
     * Dapatkan throttle key berbasis identifier login dan IP.
     */
    protected function throttleKey(Request $request, string $loginValue): string
    {
        return Str::transliterate(Str::lower($loginValue) . '|' . $request->ip());
    }

    /**
     * Pastikan percobaan login belum melebihi batas.
     */
    protected function ensureIsNotRateLimited(Request $request, string $loginValue): void
    {
        $key = $this->throttleKey($request, $loginValue);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'login' => "Terlalu banyak percobaan masuk pengurus RT. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }
    }

    /**
     * Tambah counter percobaan gagal.
     */
    protected function incrementLoginAttempts(Request $request, string $loginValue): void
    {
        RateLimiter::hit($this->throttleKey($request, $loginValue), 60);
    }

    /**
     * Bersihkan counter percobaan saat berhasil login.
     */
    protected function clearLoginAttempts(Request $request, string $loginValue): void
    {
        RateLimiter::clear($this->throttleKey($request, $loginValue));
    }
}
