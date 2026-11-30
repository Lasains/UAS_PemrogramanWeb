<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class QuickApprovalTest extends TestCase
{
    protected ?User $admin = null;
    protected ?User $warga = null;
    protected ?LetterType $letterType = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->admin = User::where('role', 'admin_rt')->first() ?? User::create([
            'nik' => '3201010101010001',
            'name' => 'Bambang Sudarmo (RT)',
            'no_kk' => '3201010101010000',
            'phone' => '081234567890',
            'email' => 'admin@esurat-rt.local',
            'password' => bcrypt('password123'),
            'role' => 'admin_rt',
        ]);

        $this->warga = User::where('email', 'dina_quick@esurat-rt.local')->first() ?? User::create([
            'nik' => '3201666677778888',
            'name' => 'Dina QuickApprove',
            'no_kk' => '3201666677770000',
            'phone' => '081266667777',
            'email' => 'dina_quick@esurat-rt.local',
            'password' => bcrypt('password123'),
            'role' => 'warga',
        ]);

        $this->letterType = LetterType::first() ?? LetterType::create([
            'code' => 'KTP',
            'name' => 'Surat Pengantar KTP',
            'requirements_text' => 'KTP & KK',
        ]);
    }

    public function test_quick_approve_shows_confirmation_page_with_valid_token(): void
    {
        $quickToken = Str::random(40);

        $letter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Dina QuickApprove',
            'applicant_nik' => '3201666677778888',
            'purpose' => 'Penggantian e-KTP fisik yang rusak',
            'status' => 'menunggu',
            'quick_approve_token' => $quickToken,
        ]);

        $response = $this->get('/quick-approve/' . $quickToken);

        $response->assertStatus(200);
        $response->assertSee('Dina QuickApprove');
        $response->assertSee($this->letterType->name);
        $response->assertSee('YA, SETUJUI');

        $letter->delete();
    }

    public function test_quick_approve_post_approves_letter_and_burns_token(): void
    {
        $quickToken = Str::random(40);

        $letter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Dina QuickApprove',
            'applicant_nik' => '3201666677778888',
            'purpose' => 'Penggantian e-KTP fisik yang rusak',
            'status' => 'menunggu',
            'quick_approve_token' => $quickToken,
        ]);

        $response = $this->post('/quick-approve/' . $quickToken);

        // Status berhasil diubah menjadi disetujui
        $letter->refresh();
        $this->assertEquals('disetujui', $letter->status);
        $this->assertNotNull($letter->letter_number);
        $this->assertMatchesRegularExpression('/^02\/\d{3}\/RT02\/[IVXLCDM]+\/\d{4}$/', $letter->letter_number);
        $this->assertNotNull($letter->verification_token);
        $this->assertTrue(Str::isUuid($letter->verification_token));
        $this->assertNotNull($letter->approved_at);

        // Token langsung hangus (null) agar tidak dapat dipakai ulang (anti replay attack)
        $this->assertNull($letter->quick_approve_token);

        // Akses kedua menggunakan token yang sama ditolak (404)
        $secondGetResponse = $this->get('/quick-approve/' . $quickToken);
        $secondGetResponse->assertStatus(404);

        $secondPostResponse = $this->post('/quick-approve/' . $quickToken);
        $secondPostResponse->assertStatus(404);

        $letter->delete();
    }

    public function test_invalid_token_is_rejected(): void
    {
        $responseGet = $this->get('/quick-approve/token-palsu-ngawur-123');
        $responseGet->assertStatus(404);

        $responsePost = $this->post('/quick-approve/token-palsu-ngawur-123');
        $responsePost->assertStatus(404);
    }

    public function test_warga_letter_store_generates_quick_approve_token(): void
    {
        $ktpFile = UploadedFile::fake()->image('ktp.jpg');
        $kkFile = UploadedFile::fake()->image('kk.jpg');

        $response = $this->actingAs($this->warga)->post('/warga/surat', [
            'letter_type_id' => $this->letterType->id,
            'applicant_type' => 'diri_sendiri',
            'purpose' => 'Keperluan perpanjangan identitas e-KTP',
            'ktp_file' => $ktpFile,
            'kk_file' => $kkFile,
        ]);

        $response->assertRedirect(route('warga.dashboard'));

        $letter = Letter::where('user_id', $this->warga->id)->latest()->first();
        $this->assertNotNull($letter);
        $this->assertEquals('menunggu', $letter->status);
        $this->assertNotNull($letter->quick_approve_token);
        $this->assertNotEmpty($letter->quick_approve_token);

        $letter->delete();
    }
}
