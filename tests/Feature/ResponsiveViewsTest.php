<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ResponsiveViewsTest extends TestCase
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
                'password' => bcrypt('password'),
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
                'password' => bcrypt('password'),
                'role'     => 'warga',
            ]
        );
    }

    private function createLetterType(): LetterType
    {
        return LetterType::firstOrCreate(
            ['code' => 'SKD'],
            ['name' => 'Surat Keterangan Domisili']
        );
    }

    public function test_all_public_views_render_successfully(): void
    {
        // 1. Landing Page
        $homeRes = $this->get('/');
        $homeRes->assertStatus(200);
        $homeRes->assertSee('viewport', false);
        $homeRes->assertSee('width=device-width', false);

        // 2. Login Page
        $loginRes = $this->get('/login');
        $loginRes->assertStatus(200);
        $loginRes->assertSee('viewport', false);

        // 3. Register Page
        $regRes = $this->get('/register');
        $regRes->assertStatus(200);
        $regRes->assertSee('viewport', false);
    }

    public function test_warga_views_render_successfully(): void
    {
        $warga = $this->createWarga();
        $this->createLetterType();

        // 1. Dashboard Warga
        $dashRes = $this->actingAs($warga)->get('/warga/dashboard');
        $dashRes->assertStatus(200);
        $dashRes->assertSee('viewport', false);

        // 2. Form Create Surat
        $createRes = $this->actingAs($warga)->get('/warga/surat/create');
        $createRes->assertStatus(200);
        $createRes->assertSee('viewport', false);
    }

    public function test_admin_views_render_successfully(): void
    {
        $admin = $this->createAdmin();
        $warga = $this->createWarga();
        $type = $this->createLetterType();

        $letter = Letter::create([
            'user_id'        => $warga->id,
            'letter_type_id' => $type->id,
            'applicant_name' => $warga->name,
            'applicant_nik'  => $warga->nik,
            'purpose'        => 'Keperluan Uji Tinjauan',
            'status'         => 'disetujui',
            'verification_token' => Str::uuid()->toString(),
        ]);

        // 1. Admin Dashboard
        $dashRes = $this->actingAs($admin)->get('/admin/dashboard');
        $dashRes->assertStatus(200);
        $dashRes->assertSee('viewport', false);

        // 2. Admin Permohonan Index
        $indexRes = $this->actingAs($admin)->get('/admin/permohonan');
        $indexRes->assertStatus(200);
        $indexRes->assertSee('viewport', false);

        // 3. Admin Permohonan Show
        $showRes = $this->actingAs($admin)->get('/admin/permohonan/' . $letter->id);
        $showRes->assertStatus(200);
        $showRes->assertSee('viewport', false);

        // 4. Admin Walk-in
        $walkinRes = $this->actingAs($admin)->get('/admin/permohonan/walk-in');
        $walkinRes->assertStatus(200);
        $walkinRes->assertSee('viewport', false);

        // 5. Admin Laporan
        $laporanRes = $this->actingAs($admin)->get('/admin/laporan');
        $laporanRes->assertStatus(200);
        $laporanRes->assertSee('viewport', false);
    }

    public function test_verification_public_page_renders_successfully(): void
    {
        $warga = $this->createWarga();
        $type = $this->createLetterType();
        $token = Str::uuid()->toString();

        Letter::create([
            'user_id'            => $warga->id,
            'letter_type_id'     => $type->id,
            'applicant_name'     => $warga->name,
            'applicant_nik'      => $warga->nik,
            'purpose'            => 'Keperluan Verifikasi',
            'status'             => 'disetujui',
            'verification_token' => $token,
            'letter_number'      => '02/001/RT02/XI/2026',
        ]);

        $res = $this->get('/verifikasi-surat/' . $token);
        $res->assertStatus(200);
        $res->assertSee('viewport', false);
        $res->assertSee('SAH &amp; TERDAFTAR', false);
    }
}
