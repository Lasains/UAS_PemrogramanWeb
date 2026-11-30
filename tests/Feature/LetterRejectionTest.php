<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterType;
use App\Models\User;
use Tests\TestCase;

class LetterRejectionTest extends TestCase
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

    public function test_guest_cannot_reject_letter(): void
    {
        $letter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Warga Reject Guest Test',
            'applicant_nik' => '3201111122223401',
            'purpose' => 'Keperluan permohonan',
            'status' => 'menunggu',
        ]);

        $response = $this->post("/admin/permohonan/{$letter->id}/reject", [
            'rejection_reason' => 'Foto KTP tidak terbaca jelas.',
        ]);

        $response->assertRedirect(route('login'));

        $letter->delete();
    }

    public function test_warga_cannot_reject_letter(): void
    {
        $letter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Warga Reject Warga Test',
            'applicant_nik' => '3201111122223402',
            'purpose' => 'Keperluan permohonan',
            'status' => 'menunggu',
        ]);

        $response = $this->actingAs($this->warga)->post("/admin/permohonan/{$letter->id}/reject", [
            'rejection_reason' => 'Foto KTP tidak terbaca jelas.',
        ]);

        $response->assertStatus(403);

        $letter->delete();
    }

    public function test_rejection_without_reason_fails_validation(): void
    {
        $letter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Warga Reject Empty Test',
            'applicant_nik' => '3201111122223403',
            'purpose' => 'Keperluan permohonan',
            'status' => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->post("/admin/permohonan/{$letter->id}/reject", [
            'rejection_reason' => '',
        ]);

        $response->assertSessionHasErrors('rejection_reason');

        $letter->refresh();
        $this->assertEquals('menunggu', $letter->status);
        $this->assertNull($letter->rejection_reason);

        $letter->delete();
    }

    public function test_rejection_with_reason_under_5_characters_fails_validation(): void
    {
        $letter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Warga Reject Short Test',
            'applicant_nik' => '3201111122223404',
            'purpose' => 'Keperluan permohonan',
            'status' => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->post("/admin/permohonan/{$letter->id}/reject", [
            'rejection_reason' => 'Tdk',
        ]);

        $response->assertSessionHasErrors('rejection_reason');

        $letter->refresh();
        $this->assertEquals('menunggu', $letter->status);

        $letter->delete();
    }

    public function test_valid_rejection_updates_status_and_reason_and_displays_on_warga_dashboard(): void
    {
        $letter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Warga Reject Valid Test',
            'applicant_nik' => '3201111122223405',
            'purpose' => 'Keperluan permohonan',
            'status' => 'menunggu',
        ]);

        $reason = 'Foto KTP buram dan gelap, mohon unggah ulang dengan pencahayaan terang.';

        $response = $this->actingAs($this->admin)->post("/admin/permohonan/{$letter->id}/reject", [
            'rejection_reason' => $reason,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $letter->refresh();
        $this->assertEquals('ditolak', $letter->status);
        $this->assertEquals($reason, $letter->rejection_reason);

        // Verifikasi alasan tampil di dashboard warga
        $wargaDashboardResponse = $this->actingAs($this->warga)->get(route('warga.dashboard'));
        $wargaDashboardResponse->assertStatus(200);
        $wargaDashboardResponse->assertSee($reason);
        $wargaDashboardResponse->assertSee('Catatan Penolakan dari RT');

        $letter->delete();
    }
}
