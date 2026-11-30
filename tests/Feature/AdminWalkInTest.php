<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminWalkInTest extends TestCase
{
    protected ?User $admin = null;
    protected ?User $warga = null;
    protected ?LetterType $letterType = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('role', 'admin_rt')->first() ?? User::create([
            'nik' => '3201010101010001',
            'name' => 'Bambang Sudarmo (RT)',
            'no_kk' => '3201010101010000',
            'phone' => '081234567890',
            'email' => 'admin@esurat-rt.local',
            'password' => bcrypt('password123'),
            'role' => 'admin_rt',
        ]);

        $this->warga = User::where('email', 'warga_walkin@esurat-rt.local')->first() ?? User::create([
            'nik' => '3201777700001111',
            'name' => 'Warga Walkin User',
            'no_kk' => '3201777700000001',
            'phone' => '081277771111',
            'email' => 'warga_walkin@esurat-rt.local',
            'password' => bcrypt('password123'),
            'role' => 'warga',
        ]);

        $this->letterType = LetterType::first() ?? LetterType::create([
            'code' => 'DOMISILI',
            'name' => 'Surat Keterangan Domisili',
            'requirements_text' => 'KTP & KK',
        ]);
    }

    public function test_guest_cannot_access_walk_in(): void
    {
        $response = $this->get('/admin/permohonan/walk-in');
        $response->assertRedirect(route('login'));

        $responsePost = $this->post('/admin/permohonan/walk-in', []);
        $responsePost->assertRedirect(route('login'));
    }

    public function test_warga_cannot_access_walk_in(): void
    {
        $response = $this->actingAs($this->warga)->get('/admin/permohonan/walk-in');
        $response->assertStatus(403);

        $responsePost = $this->actingAs($this->warga)->post('/admin/permohonan/walk-in', []);
        $responsePost->assertStatus(403);
    }

    public function test_admin_can_view_walk_in_form(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/permohonan/walk-in');
        $response->assertStatus(200);
        $response->assertSee('Pelayanan Warga di Tempat (Walk-in / Warga Lansia)');
        $response->assertSee('SIMPAN &amp; TERBITKAN SEKETIKA', false);
        $response->assertSee($this->letterType->name);
    }

    public function test_walk_in_validation_errors(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/permohonan/walk-in', [
            'applicant_nik' => '123', // kurang dari 16 digit
            'applicant_name' => '',
            'letter_type_id' => 99999, // tidak ada
            'purpose' => '',
        ]);

        $response->assertSessionHasErrors(['applicant_nik', 'applicant_name', 'letter_type_id', 'purpose']);
    }

    public function test_admin_can_submit_walk_in_and_immediately_approves_and_can_download_pdf(): void
    {
        $nik = '3201' . rand(100000000000, 999999999999);
        $name = 'Mbah Supardi Lansia';
        $phone = '081399887766';

        $payload = [
            'applicant_nik' => $nik,
            'applicant_name' => $name,
            'no_kk' => $nik,
            'phone' => $phone,
            'letter_type_id' => $this->letterType->id,
            'purpose' => 'Persyaratan pencairan bantuan beras dan sembako lansia',
        ];

        $response = $this->actingAs($this->admin)->post('/admin/permohonan/walk-in', $payload);

        // Cari surat yang baru saja dibuat
        $letter = Letter::where('applicant_nik', $nik)->latest()->first();
        $this->assertNotNull($letter, 'Surat walk-in gagal tersimpan ke database.');

        // Verifikasi properti surat: langsung disetujui tanpa file KTP/KK
        $this->assertEquals('disetujui', $letter->status);
        $this->assertEquals($name, $letter->applicant_name);
        $this->assertNull($letter->ktp_file_path);
        $this->assertNull($letter->kk_file_path);
        $this->assertNotNull($letter->letter_number);
        $this->assertMatchesRegularExpression('/^02\/\d{3}\/RT02\/[IVXLCDM]+\/\d{4}$/', $letter->letter_number);
        $this->assertNotNull($letter->verification_token);
        $this->assertTrue(Str::isUuid($letter->verification_token));
        $this->assertEquals($this->admin->name, $letter->signed_by);
        $this->assertNotNull($letter->approved_at);

        // Verifikasi redirect
        $response->assertRedirect(route('admin.permohonan.show', $letter->id));
        $response->assertSessionHas('success');

        // Verifikasi PDF dapat langsung diunduh
        $pdfResponse = $this->actingAs($this->admin)->get('/admin/permohonan/' . $letter->id . '/download');
        $pdfResponse->assertStatus(200);
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        // Cleanup
        $letter->delete();
        User::where('nik', $nik)->delete();
    }
}
