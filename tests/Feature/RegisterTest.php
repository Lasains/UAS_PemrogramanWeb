<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
    }

    public function test_new_warga_can_register_and_auto_login_to_dashboard(): void
    {
        $nik = '3201999999990001';
        User::where('nik', $nik)->delete();

        $response = $this->post('/register', [
            'nik' => $nik,
            'no_kk' => '3201999999990000',
            'name' => 'Warga Baru Uji Coba',
            'phone' => '081299999999',
            'email' => 'wargabaru@esurat-rt.local',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $user = User::where('nik', $nik)->first();
        $this->assertNotNull($user);
        $this->assertEquals('warga', $user->role);
        $this->assertTrue(Hash::check('password123', $user->password));

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('warga.dashboard'));
        $response->assertSessionHas('success');
    }

    public function test_server_enforces_warga_role_even_if_client_attempts_tampering(): void
    {
        $nik = '3201999999990002';
        User::where('nik', $nik)->delete();

        $response = $this->post('/register', [
            'nik' => $nik,
            'no_kk' => '3201999999990000',
            'name' => 'Peretas Role',
            'phone' => '081299999998',
            'email' => 'hacker@esurat-rt.local',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin_rt', // Coba manipulasi parameter role
        ]);

        $user = User::where('nik', $nik)->first();
        $this->assertNotNull($user);
        $this->assertEquals('warga', $user->role); // Wajib tetap warga
    }

    public function test_registration_fails_if_nik_not_16_digits(): void
    {
        $response = $this->from('/register')->post('/register', [
            'nik' => '12345', // kurang dari 16 digit
            'no_kk' => '3201999999990000',
            'name' => 'Nama Warga',
            'phone' => '081299999999',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('nik');
        $this->assertGuest();
    }

    public function test_registration_fails_if_nik_already_registered(): void
    {
        $existing = User::first();

        $response = $this->from('/register')->post('/register', [
            'nik' => $existing->nik, // NIK duplikat
            'no_kk' => '3201999999990000',
            'name' => 'Nama Warga Lain',
            'phone' => '081299999999',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('nik');
        $this->assertGuest();
    }

    public function test_registration_fails_if_password_confirmation_does_not_match(): void
    {
        $response = $this->from('/register')->post('/register', [
            'nik' => '3201999999990003',
            'no_kk' => '3201999999990000',
            'name' => 'Nama Warga',
            'phone' => '081299999999',
            'password' => 'password123',
            'password_confirmation' => 'beda-kata-sandi',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }
}
