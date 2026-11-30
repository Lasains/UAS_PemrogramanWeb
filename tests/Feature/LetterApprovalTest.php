<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class LetterApprovalTest extends TestCase
{
    protected ?User $admin = null;
    protected ?User $warga = null;
    protected ?LetterType $letterType = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('role', 'admin_rt')->first() ?? User::create([
            'nik' => '3201010101600001',
            'name' => 'Bambang Sudarmo, S.T.',
            'no_kk' => '3201010101600001',
            'phone' => '081234567890',
            'email' => 'pakrt@esurat-rt.local',
            'password' => bcrypt('password123'),
            'role' => 'admin_rt',
        ]);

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

    public function test_guest_cannot_approve_letter(): void
    {
        $letter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Warga Test',
            'applicant_nik' => '3201111122223301',
            'purpose' => 'Keperluan permohonan',
            'status' => 'menunggu',
        ]);

        $response = $this->post("/admin/permohonan/{$letter->id}/approve");
        $response->assertRedirect(route('login'));

        $letter->delete();
    }

    public function test_warga_cannot_approve_letter(): void
    {
        $letter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Warga Test',
            'applicant_nik' => '3201111122223302',
            'purpose' => 'Keperluan permohonan',
            'status' => 'menunggu',
        ]);

        $response = $this->actingAs($this->warga)->post("/admin/permohonan/{$letter->id}/approve");
        $response->assertStatus(403);

        $letter->delete();
    }

    public function test_admin_can_approve_letters_with_sequential_numbers_and_uuid_token(): void
    {
        // Bersihkan surat bulan ini jika ada sisa testing agar nomor mulai dari 001
        $now = now();
        $romanMonths = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];
        $romanMonth = $romanMonths[$now->month];
        $year = $now->year;

        // Bersihkan surat disetujui yang nomornya sama di bulan ini
        Letter::where('letter_number', 'like', "%/RT02/{$romanMonth}/{$year}")->delete();

        $letter1 = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Warga Pemohon Satu',
            'applicant_nik' => '3201111122223303',
            'purpose' => 'Pengurusan KTP Pertama',
            'status' => 'menunggu',
        ]);

        $letter2 = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Warga Pemohon Dua',
            'applicant_nik' => '3201111122223304',
            'purpose' => 'Pengurusan KTP Kedua',
            'status' => 'menunggu',
        ]);

        // 1. Approval surat pertama
        $response1 = $this->actingAs($this->admin)->post("/admin/permohonan/{$letter1->id}/approve");
        $response1->assertRedirect();
        $response1->assertSessionHas('success');

        $letter1->refresh();
        $this->assertEquals('disetujui', $letter1->status);
        $this->assertEquals($this->admin->name, $letter1->signed_by);
        $this->assertNotNull($letter1->approved_at);
        $this->assertTrue(Str::isUuid($letter1->verification_token));

        $expectedNumber1 = sprintf('02/001/RT02/%s/%d', $romanMonth, $year);
        $this->assertEquals($expectedNumber1, $letter1->letter_number);

        // 2. Approval surat kedua
        $response2 = $this->actingAs($this->admin)->post("/admin/permohonan/{$letter2->id}/approve");
        $response2->assertRedirect();
        $response2->assertSessionHas('success');

        $letter2->refresh();
        $this->assertEquals('disetujui', $letter2->status);
        $this->assertEquals($this->admin->name, $letter2->signed_by);
        $this->assertNotNull($letter2->approved_at);
        $this->assertTrue(Str::isUuid($letter2->verification_token));
        $this->assertNotEquals($letter1->verification_token, $letter2->verification_token);

        $expectedNumber2 = sprintf('02/002/RT02/%s/%d', $romanMonth, $year);
        $this->assertEquals($expectedNumber2, $letter2->letter_number);

        // Cleanup
        $letter1->delete();
        $letter2->delete();
    }
}
