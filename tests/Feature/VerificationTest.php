<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class VerificationTest extends TestCase
{
    protected ?User $warga = null;
    protected ?LetterType $letterType = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->warga = User::where('role', 'warga')->first() ?? User::create([
            'nik' => '3201020202020002',
            'name' => 'Dina Ramadhani',
            'no_kk' => '3201020202020001',
            'phone' => '089876543210',
            'email' => 'dina@esurat-rt.local',
            'password' => bcrypt('password123'),
            'role' => 'warga',
        ]);

        $this->letterType = LetterType::first() ?? LetterType::create([
            'code' => 'KTP',
            'name' => 'Surat Pengantar KTP',
            'requirements_text' => 'Syarat KTP',
        ]);
    }

    public function test_public_guest_can_access_verification_page_without_login(): void
    {
        $token = Str::uuid()->toString();
        $letterNumber = '02/TEST-' . Str::random(6) . '/RT02/XI/2026';
        $letter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Dina Ramadhani',
            'applicant_nik' => '3201123456789012',
            'purpose' => 'Keperluan KTP',
            'status' => 'disetujui',
            'letter_number' => $letterNumber,
            'verification_token' => $token,
            'signed_by' => 'Bambang Sudarmo, S.T.',
            'approved_at' => now(),
        ]);

        // Akses sebagai tamu publik (guest)
        $response = $this->get("/verifikasi-surat/{$token}");
        $response->assertStatus(200);

        $letter->delete();
    }

    public function test_valid_letter_shows_sah_status_and_masks_nik(): void
    {
        $rawNik = '3201987654321098';
        $maskedNik = '3201************';
        $token = Str::uuid()->toString();
        $letterNumber = '02/015/RT02/XI/' . rand(2030, 2099);

        // Pastikan tidak ada surat dengan nomor ini
        Letter::where('letter_number', $letterNumber)->delete();

        $letter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Dina Ramadhani',
            'applicant_nik' => $rawNik,
            'purpose' => 'Penggantian e-KTP fisik rusak',
            'status' => 'disetujui',
            'letter_number' => $letterNumber,
            'verification_token' => $token,
            'signed_by' => 'BAMBANG SUDARMO, S.T.',
            'approved_at' => now(),
        ]);

        $response = $this->get("/verifikasi-surat/{$token}");
        $response->assertStatus(200);

        // Status sah & detail surat
        $response->assertSee('SAH &amp; TERDAFTAR', false);
        $response->assertSee($letterNumber);
        $response->assertSee('Dina Ramadhani');
        $response->assertSee('BAMBANG SUDARMO, S.T.');
        $response->assertSee($token);

        // NIK wajib disamarkan: format 3201************ tampil, sedangkan raw NIK tidak boleh ada
        $response->assertSee($maskedNik);
        $response->assertDontSee($rawNik);

        $letter->delete();
    }

    public function test_invalid_or_fake_token_shows_invalid_state(): void
    {
        $fakeToken = 'invalid-fake-token-99999';

        $response = $this->get("/verifikasi-surat/{$fakeToken}");
        $response->assertStatus(200);

        $response->assertSee('DOKUMEN TIDAK DITEMUKAN ATAU TIDAK VALID');
        $response->assertDontSee('SAH &amp; TERDAFTAR', false);
    }

    public function test_unapproved_letter_token_shows_invalid_state(): void
    {
        $token = Str::uuid()->toString();

        $letter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Warga Pending',
            'applicant_nik' => '3201999988887777',
            'purpose' => 'Surat masih draft belum disahkan',
            'status' => 'menunggu',
            'verification_token' => $token,
        ]);

        $response = $this->get("/verifikasi-surat/{$token}");
        $response->assertStatus(200);

        $response->assertSee('DOKUMEN TIDAK DITEMUKAN ATAU TIDAK VALID');
        $response->assertDontSee('SAH &amp; TERDAFTAR', false);

        $letter->delete();
    }
}
