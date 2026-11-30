<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class LetterPdfDownloadTest extends TestCase
{
    protected ?User $admin = null;
    protected ?User $wargaA = null;
    protected ?User $wargaB = null;
    protected ?LetterType $letterType = null;

    protected function setUp(): void
    {
        parent::setUp();

        // Admin RT fixture
        $this->admin = User::where('role', 'admin_rt')->first() ?? User::create([
            'nik' => '3201010101010001',
            'name' => 'Bambang Sudarmo (RT)',
            'no_kk' => '3201010101010000',
            'phone' => '081234567890',
            'email' => 'admin@esurat-rt.local',
            'password' => bcrypt('password123'),
            'role' => 'admin_rt',
        ]);

        // Warga A (Pemilik surat) fixture
        $this->wargaA = User::where('email', 'wargaA_pdf@esurat-rt.local')->first() ?? User::create([
            'nik' => '3201999900001111',
            'name' => 'Warga A Pemilik',
            'no_kk' => '3201999900000001',
            'phone' => '081299991111',
            'email' => 'wargaA_pdf@esurat-rt.local',
            'password' => bcrypt('password123'),
            'role' => 'warga',
        ]);

        // Warga B (Bukan pemilik surat) fixture
        $this->wargaB = User::where('email', 'wargaB_pdf@esurat-rt.local')->first() ?? User::create([
            'nik' => '3201999900002222',
            'name' => 'Warga B Pengintip',
            'no_kk' => '3201999900000002',
            'phone' => '081299992222',
            'email' => 'wargaB_pdf@esurat-rt.local',
            'password' => bcrypt('password123'),
            'role' => 'warga',
        ]);

        $this->letterType = LetterType::first() ?? LetterType::create([
            'code' => 'SKU',
            'name' => 'Surat Keterangan Usaha',
            'requirements_text' => 'Foto KTP & KK',
        ]);
    }

    protected function createLetter(string $status, ?User $user = null): Letter
    {
        $user = $user ?? $this->wargaA;
        $token = Str::uuid()->toString();

        return Letter::create([
            'user_id' => $user->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => $user->name,
            'applicant_nik' => $user->nik,
            'purpose' => 'Persyaratan pengajuan KUR Mikro BRI',
            'status' => $status,
            'letter_number' => $status === 'disetujui' ? '02/PDF-' . Str::random(5) . '/RT02/XI/2026' : null,
            'verification_token' => $status === 'disetujui' ? $token : null,
            'signed_by' => $status === 'disetujui' ? 'Bambang Sudarmo' : null,
            'approved_at' => $status === 'disetujui' ? now() : null,
            'rejection_reason' => $status === 'ditolak' ? 'Foto KTP blur' : null,
        ]);
    }

    public function test_guest_cannot_download_pdf(): void
    {
        $letter = $this->createLetter('disetujui');

        $responseWarga = $this->get('/warga/surat/' . $letter->id . '/download');
        $responseWarga->assertRedirect(route('login'));

        $responseAdmin = $this->get('/admin/permohonan/' . $letter->id . '/download');
        $responseAdmin->assertRedirect(route('login'));

        $letter->delete();
    }

    public function test_warga_cannot_download_pending_or_rejected_letter(): void
    {
        $pendingLetter = $this->createLetter('menunggu');
        $rejectedLetter = $this->createLetter('ditolak');

        $responsePending = $this->actingAs($this->wargaA)->get('/warga/surat/' . $pendingLetter->id . '/download');
        $responsePending->assertStatus(403);

        $responseRejected = $this->actingAs($this->wargaA)->get('/warga/surat/' . $rejectedLetter->id . '/download');
        $responseRejected->assertStatus(403);

        $pendingLetter->delete();
        $rejectedLetter->delete();
    }

    public function test_admin_cannot_download_pending_or_rejected_letter(): void
    {
        $pendingLetter = $this->createLetter('menunggu');
        $rejectedLetter = $this->createLetter('ditolak');

        $responsePending = $this->actingAs($this->admin)->get('/admin/permohonan/' . $pendingLetter->id . '/download');
        $responsePending->assertStatus(403);

        $responseRejected = $this->actingAs($this->admin)->get('/admin/permohonan/' . $rejectedLetter->id . '/download');
        $responseRejected->assertStatus(403);

        $pendingLetter->delete();
        $rejectedLetter->delete();
    }

    public function test_other_warga_cannot_download_approved_letter_of_another_warga(): void
    {
        $letter = $this->createLetter('disetujui', $this->wargaA);

        $response = $this->actingAs($this->wargaB)->get('/warga/surat/' . $letter->id . '/download');
        $response->assertStatus(403);

        $letter->delete();
    }

    public function test_owner_warga_can_download_approved_letter(): void
    {
        $letter = $this->createLetter('disetujui', $this->wargaA);

        $response = $this->actingAs($this->wargaA)->get('/warga/surat/' . $letter->id . '/download');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        $letter->delete();
    }

    public function test_admin_can_download_approved_letter_via_both_endpoints(): void
    {
        $letter = $this->createLetter('disetujui', $this->wargaA);

        // Endpoint /admin/permohonan/{letter}/download
        $response1 = $this->actingAs($this->admin)->get('/admin/permohonan/' . $letter->id . '/download');
        $response1->assertStatus(200);
        $response1->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response1->getContent());

        // Alias endpoint /admin/surat/{letter}/pdf
        $response2 = $this->actingAs($this->admin)->get('/admin/surat/' . $letter->id . '/pdf');
        $response2->assertStatus(200);
        $response2->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response2->getContent());

        $letter->delete();
    }
}
