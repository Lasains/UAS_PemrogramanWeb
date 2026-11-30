<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Tampilkan formulir masuk.
     */
    public function showLoginForm(): View
    {
        if (view()->exists('auth.login')) {
            return view('auth.login');
        }

        return view('welcome');
    }

    /**
     * Proses autentikasi login pengguna.
     */
    public function login(Request $request): RedirectResponse
    {
        $loginValue = $request->input('login') ?? $request->input('nik') ?? $request->input('email');

        $request->merge(['login' => $loginValue]);

        $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'NIK atau Email wajib diisi.',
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
                'login' => 'NIK / Email atau kata sandi yang Anda masukkan salah.',
            ]);
        }

        $this->clearLoginAttempts($request, $loginValue);
        $request->session()->regenerate();

        if ($request->user()->isAdminRt()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        return redirect()->intended(route('warga.dashboard'));
    }

    /**
     * Logout pengguna dan hapus sesi.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * Dapatkan throttle key berbasis identifier login dan IP.
     */
    protected function throttleKey(Request $request, string $loginValue): string
    {
        return Str::transliterate(Str::lower($loginValue) . '|' . $request->ip());
    }

    /**
     * Pastikan percobaan login belum melebihi batas (rate limit).
     */
    protected function ensureIsNotRateLimited(Request $request, string $loginValue): void
    {
        $key = $this->throttleKey($request, $loginValue);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'login' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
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
