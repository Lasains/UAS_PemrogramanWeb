<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthPortalTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::firstOrCreate(
            ['nik' => '3201010101600001'],
            [
                'name'     => 'Bambang Sudarmo, S.T.',
                'no_kk'    => '3201010101600000',
                'phone'    => '081200000001',
                'email'    => 'pakrt@esurat-rt.local',
                'password' => Hash::make('password123'),
                'role'     => 'admin_rt',
                'position' => 'ketua_rt',
            ]
        );
    }

    private function createWarga(): User
    {
        return User::firstOrCreate(
            ['nik' => '3201020202020002'],
            [
                'name'     => 'Dina Ramadhani',
                'no_kk'    => '3201020202020001',
                'phone'    => '081234567890',
                'email'    => 'dina@example.com',
                'password' => Hash::make('password123'),
                'role'     => 'warga',
            ]
        );
    }

    private function getValidRegistrationToken(): string
    {
        return config('auth.rt_registration_token', 'sec_rt_8f93a1c4e7025b6d91a8e32c0f4b7a15');
    }

    public function test_admin_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/admin/login');
        $response->assertStatus(200);
        $response->assertSee('Portal Khusus Pengurus RT');
        $response->assertSee('Masuk Panel RT 02');
    }

    public function test_admin_register_screen_returns_404_without_token(): void
    {
        // Jika warga atau pihak luar mengetik URL /admin/register langsung tanpa token, wajib 404
        $response = $this->get('/admin/register');
        $response->assertStatus(404);
    }

    public function test_admin_register_screen_returns_404_with_invalid_token(): void
    {
        // Jika token ditebak sembarangan, wajib 404
        $response = $this->get('/admin/register?token=invalid_guess_token_123');
        $response->assertStatus(404);
    }

    public function test_admin_register_screen_can_be_rendered_with_valid_token(): void
    {
        $validToken = $this->getValidRegistrationToken();

        $response = $this->get('/admin/register?token=' . $validToken);
        $response->assertStatus(200);
        $response->assertSee('Portal Rahasia Pendaftaran RT');
        $response->assertSee('Aktivasi Pengurus RT 02');
        $response->assertSee('Sesi Terverifikasi SK Kelurahan');
    }

    public function test_admin_rt_can_login_via_admin_portal(): void
    {
        $admin = $this->createAdmin();

        $response = $this->post('/admin/login', [
            'login'    => $admin->nik,
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_warga_cannot_login_via_admin_portal(): void
    {
        $warga = $this->createWarga();

        $response = $this->from('/admin/login')->post('/admin/login', [
            'login'    => $warga->nik,
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/admin/login');
        $response->assertSessionHasErrors('login');
    }

    public function test_admin_register_post_returns_404_without_token(): void
    {
        $response = $this->post('/admin/register', [
            'nik'                   => '3201888877776666',
            'name'                  => 'Calon RT Ilegal',
            'phone'                 => '081299990000',
            'email'                 => 'calonrt@esurat-rt.local',
            'position'              => 'ketua_rt',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(404);
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'calonrt@esurat-rt.local']);
    }

    public function test_admin_register_post_returns_404_with_invalid_token(): void
    {
        $response = $this->post('/admin/register', [
            'token'                 => 'wrong_token_guess',
            'nik'                   => '3201888877776666',
            'name'                  => 'Calon RT Ilegal',
            'phone'                 => '081299990000',
            'email'                 => 'calonrt@esurat-rt.local',
            'position'              => 'ketua_rt',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(404);
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'calonrt@esurat-rt.local']);
    }

    public function test_admin_register_succeeds_with_valid_token_and_becomes_admin_rt(): void
    {
        $validToken = $this->getValidRegistrationToken();
        $nik = '3201888877776666';

        $response = $this->post('/admin/register', [
            'token'                 => $validToken,
            'nik'                   => $nik,
            'name'                  => 'Bapak RT Resmi Baru, M.Si.',
            'no_kk'                 => '3201888877770001',
            'phone'                 => '081299991111',
            'email'                 => 'rtresmi@esurat-rt.local',
            'position'              => 'ketua_rt',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $user = User::where('nik', $nik)->first();
        $this->assertNotNull($user);
        $this->assertEquals('admin_rt', $user->role, 'Wajib ber-role admin_rt');
        $this->assertEquals('ketua_rt', $user->position);
        $this->assertTrue($user->isAdminRt());
        $this->assertTrue($user->isKetuaRt());

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHas('success');
    }

    public function test_admin_register_can_register_as_sekretaris_rt(): void
    {
        $validToken = $this->getValidRegistrationToken();
        $nik = '3201888877776667';

        $response = $this->post('/admin/register', [
            'token'                 => $validToken,
            'nik'                   => $nik,
            'name'                  => 'Sekretaris RT Baru',
            'phone'                 => '081299992222',
            'email'                 => 'sekretarisbaru@esurat-rt.local',
            'position'              => 'sekretaris_rt',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $user = User::where('nik', $nik)->first();
        $this->assertNotNull($user);
        $this->assertEquals('admin_rt', $user->role);
        $this->assertEquals('sekretaris_rt', $user->position);
        $this->assertTrue($user->isSecretaryRt());

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('admin.dashboard'));
    }
}
