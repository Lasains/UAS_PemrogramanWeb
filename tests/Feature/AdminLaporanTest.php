<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLaporanTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'nik'      => '3201010101600001',
            'name'     => 'Bambang Sudarmo, S.T.',
            'no_kk'    => '3201010101600000',
            'phone'    => '081200000001',
            'email'    => 'pakrt@esurat-rt.local',
            'password' => bcrypt('password'),
            'role'     => 'admin_rt',
            'position' => 'ketua_rt',
        ]);
    }

    private function createWarga(): User
    {
        return User::create([
            'nik'      => '3201020202020002',
            'name'     => 'Dina Ramadhani',
            'no_kk'    => '3201020202020001',
            'phone'    => '081234567890',
            'email'    => 'dina@example.com',
            'password' => bcrypt('password'),
            'role'     => 'warga',
        ]);
    }

    public function test_guest_cannot_access_laporan(): void
    {
        $response = $this->get('/admin/laporan');
        $response->assertRedirect(route('login'));
    }

    public function test_warga_cannot_access_laporan(): void
    {
        $warga = $this->createWarga();
        $response = $this->actingAs($warga)->get('/admin/laporan');
        $response->assertStatus(403);
    }

    public function test_admin_can_access_laporan_and_view_recap(): void
    {
        $admin = $this->createAdmin();
        $warga = $this->createWarga();

        $type = LetterType::create([
            'code' => 'SKD',
            'name' => 'Surat Keterangan Domisili',
        ]);

        Letter::create([
            'user_id'        => $warga->id,
            'letter_type_id' => $type->id,
            'applicant_name' => $warga->name,
            'applicant_nik'  => $warga->nik,
            'purpose'        => 'Keperluan Laporan',
            'status'         => 'disetujui',
        ]);

        $response = $this->actingAs($admin)->get('/admin/laporan');
        $response->assertStatus(200);
        $response->assertSee('Laporan Rekap Data Surat');
        $response->assertSee('Rekap Per Bulan');
        $response->assertSee('Surat Keterangan Domisili');
    }

    public function test_admin_can_filter_laporan_by_year(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get('/admin/laporan?tahun=' . now()->year);
        $response->assertStatus(200);
        $response->assertSee('Tahun ' . now()->year);
    }
}
