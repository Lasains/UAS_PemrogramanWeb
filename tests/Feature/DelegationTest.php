<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterType;
use App\Models\User;
use App\Services\LetterApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DelegationTest extends TestCase
{
    use RefreshDatabase;

    private function createLetterType(): LetterType
    {
        return LetterType::firstOrCreate(
            ['code' => 'SKD'],
            ['name' => 'Surat Keterangan Domisili']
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

    private function createKetuaRt(): User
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

    private function createSekretarisRt(): User
    {
        return User::firstOrCreate(
            ['nik' => '3201030303850002'],
            [
                'name'     => 'Arif Rachman',
                'no_kk'    => '3201030303850001',
                'phone'    => '081398765432',
                'email'    => 'sekretaris@esurat-rt.local',
                'password' => bcrypt('password'),
                'role'     => 'admin_rt',
                'position' => 'sekretaris_rt',
            ]
        );
    }

    private function createPendingLetter(User $warga, LetterType $letterType): Letter
    {
        return Letter::create([
            'user_id'        => $warga->id,
            'letter_type_id' => $letterType->id,
            'applicant_nik'  => $warga->nik,
            'applicant_name' => $warga->name,
            'purpose'        => 'Keperluan tes delegasi',
            'status'         => 'menunggu',
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    // Test 1: Approval oleh Sekretaris RT → is_delegated=true, signed_by berformat a.n.
    // ─────────────────────────────────────────────────────────────
    public function test_secretary_rt_approval_sets_is_delegated_true_and_an_format(): void
    {
        $warga       = $this->createWarga();
        $ketuaRt     = $this->createKetuaRt();
        $sekretaris  = $this->createSekretarisRt();
        $letterType  = $this->createLetterType();
        $letter      = $this->createPendingLetter($warga, $letterType);

        /** @var LetterApprovalService $service */
        $service = app(LetterApprovalService::class);
        $approved = $service->approve($letter, $sekretaris);

        $this->assertTrue((bool) $approved->is_delegated, 'is_delegated harus true untuk sekretaris RT');
        $this->assertStringContainsString('a.n.', $approved->signed_by, 'signed_by harus mengandung "a.n."');
        $this->assertStringContainsString('Arif Rachman', $approved->signed_by, 'signed_by harus mengandung nama sekretaris');
        $this->assertEquals('disetujui', $approved->status);
    }

    // ─────────────────────────────────────────────────────────────
    // Test 2: Approval oleh Ketua RT → is_delegated=false, signed_by = nama biasa
    // ─────────────────────────────────────────────────────────────
    public function test_ketua_rt_approval_sets_is_delegated_false(): void
    {
        $warga      = $this->createWarga();
        $ketuaRt    = $this->createKetuaRt();
        $letterType = $this->createLetterType();
        $letter     = $this->createPendingLetter($warga, $letterType);

        /** @var LetterApprovalService $service */
        $service  = app(LetterApprovalService::class);
        $approved = $service->approve($letter, $ketuaRt);

        $this->assertFalse((bool) $approved->is_delegated, 'is_delegated harus false untuk ketua RT');
        $this->assertEquals('Bambang Sudarmo, S.T.', $approved->signed_by);
        $this->assertEquals('disetujui', $approved->status);
    }

    // ─────────────────────────────────────────────────────────────
    // Test 3: Halaman verifikasi publik menampilkan badge delegasi
    // ─────────────────────────────────────────────────────────────
    public function test_verification_page_shows_delegation_badge_if_delegated(): void
    {
        $warga      = $this->createWarga();
        $sekretaris = $this->createSekretarisRt();
        $ketuaRt    = $this->createKetuaRt();
        $letterType = $this->createLetterType();
        $letter     = $this->createPendingLetter($warga, $letterType);

        /** @var LetterApprovalService $service */
        $service  = app(LetterApprovalService::class);
        $approved = $service->approve($letter, $sekretaris);

        $response = $this->get(route('surat.verifikasi', ['token' => $approved->verification_token]));

        $response->assertStatus(200);
        $response->assertSee('a.n.', false);
        // NIK tidak boleh muncul utuh
        $this->assertStringNotContainsString($warga->nik, $response->content());
    }

    // ─────────────────────────────────────────────────────────────
    // Test 4: Halaman verifikasi publik TIDAK menampilkan badge "a.n." untuk Ketua RT
    // ─────────────────────────────────────────────────────────────
    public function test_verification_page_does_not_show_an_badge_for_ketua_rt(): void
    {
        $warga      = $this->createWarga();
        $ketuaRt    = $this->createKetuaRt();
        $letterType = $this->createLetterType();
        $letter     = $this->createPendingLetter($warga, $letterType);

        /** @var LetterApprovalService $service */
        $service  = app(LetterApprovalService::class);
        $approved = $service->approve($letter, $ketuaRt);

        $response = $this->get(route('surat.verifikasi', ['token' => $approved->verification_token]));

        $response->assertStatus(200);
        // is_delegated false → tidak ada teks "a.n. Ketua RT 02 (Delegasi"
        $response->assertDontSee('(Delegasi Sekretaris RT)', false);
    }
}
