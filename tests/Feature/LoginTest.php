<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginTest extends TestCase
{
    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
    }

    public function test_admin_rt_can_login_with_nik_and_redirects_to_admin_dashboard(): void
    {
        $admin = User::where('role', 'admin_rt')->first();

        $response = $this->post('/login', [
            'login' => $admin->nik,
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_warga_can_login_with_email_and_redirects_to_warga_dashboard(): void
    {
        $warga = User::where('role', 'warga')->first();

        $response = $this->post('/login', [
            'login' => $warga->email,
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($warga);
        $response->assertRedirect(route('warga.dashboard'));
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        $warga = User::where('role', 'warga')->first();

        $response = $this->from('/login')->post('/login', [
            'login' => $warga->nik,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
    }

    public function test_remember_me_functionality(): void
    {
        $admin = User::where('role', 'admin_rt')->first();

        $response = $this->post('/login', [
            'login' => $admin->nik,
            'password' => 'password123',
            'remember' => '1',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertCookieNotExpired(\Illuminate\Support\Facades\Auth::guard()->getRecallerName());
    }

    public function test_login_is_rate_limited_after_5_failed_attempts(): void
    {
        RateLimiter::clear('invalid-user|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'login' => 'invalid-user',
                'password' => 'wrong-pass',
            ]);
        }

        $response = $this->post('/login', [
            'login' => 'invalid-user',
            'password' => 'wrong-pass',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertTrue(str_contains(session('errors')->first('login'), 'Terlalu banyak percobaan masuk'));
    }

    public function test_user_can_logout(): void
    {
        $warga = User::where('role', 'warga')->first();

        $response = $this->actingAs($warga)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
