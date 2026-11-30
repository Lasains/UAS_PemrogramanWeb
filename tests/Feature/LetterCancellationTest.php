<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LetterCancellationTest extends TestCase
{
    protected ?User $warga = null;
    protected ?User $otherWarga = null;
    protected ?LetterType $letterType = null;

    protected function setUp(): void
    {
        parent::setUp();

        // Ambil atau buat akun warga
        $this->warga = User::where('role', 'warga')->first() ?? User::create([
            'nik' => '3201020202020002',
            'name' => 'Dina Ramadhani',
            'no_kk' => '3201020202020001',
            'phone' => '089876543210',
            'email' => 'dina@esurat-rt.local',
            'password' => bcrypt('password123'),
            'role' => 'warga',
        ]);

        $this->otherWarga = User::where('nik', '3201999999999999')->first() ?? User::create([
            'nik' => '3201999999999999',
            'name' => 'Warga Lain',
            'no_kk' => '3201999999999998',
            'phone' => '089999999999',
            'email' => 'wargalain@esurat-rt.local',
            'password' => bcrypt('password123'),
            'role' => 'warga',
        ]);

        $this->letterType = LetterType::first() ?? LetterType::create([
            'code' => 'KTP',
            'name' => 'Surat Pengantar KTP',
            'requirements_text' => 'Syarat KTP',
        ]);
    }

    public function test_warga_can_cancel_pending_letter_and_files_are_deleted(): void
    {
        Storage::fake('public');

        // Buat dummy file KTP & KK di storage fake
        $ktpPath = 'letters/' . $this->warga->id . '/dummy_ktp.jpg';
        $kkPath  = 'letters/' . $this->warga->id . '/dummy_kk.pdf';
        Storage::disk('public')->put($ktpPath, 'konten file ktp');
        Storage::disk('public')->put($kkPath, 'konten file kk');

        $this->assertTrue(Storage::disk('public')->exists($ktpPath));
        $this->assertTrue(Storage::disk('public')->exists($kkPath));

        $letter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => $this->warga->name,
            'applicant_nik' => $this->warga->nik,
            'purpose' => 'Keperluan perpanjangan KTP',
            'ktp_file_path' => $ktpPath,
            'kk_file_path' => $kkPath,
            'status' => 'menunggu',
        ]);

        $response = $this->actingAs($this->warga)
            ->delete(route('warga.surat.destroy', $letter));

        $response->assertRedirect(route('warga.dashboard'));
        $response->assertSessionHas('success');

        // Pastikan record terhapus dari database
        $this->assertDatabaseMissing('letters', [
            'id' => $letter->id,
        ]);

        // Pastikan file KTP & KK terhapus dari disk public
        $this->assertFalse(Storage::disk('public')->exists($ktpPath));
        $this->assertFalse(Storage::disk('public')->exists($kkPath));
    }

    public function test_warga_cannot_cancel_approved_letter(): void
    {
        $letter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => $this->warga->name,
            'applicant_nik' => $this->warga->nik,
            'purpose' => 'Surat yang sudah disetujui',
            'status' => 'disetujui',
            'letter_number' => '02/001/RT02/XI/2026',
        ]);

        $response = $this->actingAs($this->warga)
            ->delete(route('warga.surat.destroy', $letter));

        $response->assertStatus(403);

        // Pastikan data surat masih ada di database
        $this->assertDatabaseHas('letters', [
            'id' => $letter->id,
            'status' => 'disetujui',
        ]);

        // Cleanup
        $letter->delete();
    }

    public function test_warga_cannot_cancel_other_warga_letter(): void
    {
        $letter = Letter::create([
            'user_id' => $this->otherWarga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => $this->otherWarga->name,
            'applicant_nik' => $this->otherWarga->nik,
            'purpose' => 'Surat milik warga lain',
            'status' => 'menunggu',
        ]);

        // Dicoba hapus oleh $this->warga
        $response = $this->actingAs($this->warga)
            ->delete(route('warga.surat.destroy', $letter));

        $response->assertStatus(403);

        // Pastikan data surat masih ada di database
        $this->assertDatabaseHas('letters', [
            'id' => $letter->id,
        ]);

        // Cleanup
        $letter->delete();
    }
}
