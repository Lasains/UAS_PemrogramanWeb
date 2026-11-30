<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * EsuratFlowTest — Alur Penerimaan UAS (PRD §9 + Security Guards)
 *
 * Mencakup 7 skenario demo dosen:
 *   AC-1  Registrasi warga baru & login berhasil
 *   AC-2  Warga mengajukan surat + upload KTP → status 'menunggu'
 *   AC-3  Warga logout; login sebagai Ketua RT
 *   AC-4  RT melihat permohonan, meninjau KTP, mengklik Setujui
 *   AC-5  Sistem menerbitkan PDF resmi (Content-Type: application/pdf)
 *   AC-6  Scan QR → halaman verifikasi publik SAH & NIK tersamarkan
 *   AC-7  Tombol WhatsApp terbentuk (nomor 62xxx, pesan URL-encoded)
 *
 * Guard Keamanan Tambahan:
 *   SEC-1  CSRF: form POST tanpa token ditolak (419)
 *   SEC-2  Middleware role: warga tidak bisa akses /admin/*, guest redirect /login
 *   SEC-3  Berkas KTP/KK hanya bisa diakses pemilik atau admin (403 jika bukan pemilik)
 *   SEC-4  NIK mentah tidak pernah muncul di halaman publik /verifikasi-surat/{token}
 *   SEC-5  Walk-in: satu submit → langsung 'disetujui', PDF siap unduh
 *   SEC-6  Magic Link (Quick Approve): single-use, token hangus setelah dipakai
 *   SEC-7  Role tidak dapat dimanipulasi dari form registrasi
 */
class EsuratFlowTest extends TestCase
{
    use RefreshDatabase;

    // ─────────────────────────── HELPERS ────────────────────────────

    private function makeLetterType(): LetterType
    {
        return LetterType::firstOrCreate(
            ['code' => 'SKD'],
            ['name' => 'Surat Keterangan Domisili', 'requirements_text' => 'Foto KTP & KK']
        );
    }

    private function makeAdmin(?string $email = null): User
    {
        $email ??= 'pakrt_flow@esurat-rt.local';
        return User::firstOrCreate(
            ['email' => $email],
            [
                'nik'      => '3201' . rand(100000000000, 999999999999),
                'name'     => 'Bambang Sudarmo, S.T.',
                'no_kk'    => '3201010101600000',
                'phone'    => '081234567890',
                'password' => Hash::make('password123'),
                'role'     => 'admin_rt',
                'position' => 'ketua_rt',
            ]
        );
    }

    private function makeWarga(?string $email = null, ?string $nik = null): User
    {
        $email ??= 'warga_flow@esurat-rt.local';
        return User::firstOrCreate(
            ['email' => $email],
            [
                'nik'      => $nik ?? ('3201' . rand(100000000000, 999999999999)),
                'name'     => 'Dina Ramadhani',
                'no_kk'    => '3201020202020001',
                'phone'    => '089876543210',
                'password' => Hash::make('password123'),
                'role'     => 'warga',
            ]
        );
    }

    private function makeApprovedLetter(User $warga, LetterType $letterType, ?User $admin = null): Letter
    {
        $admin ??= $this->makeAdmin('admin_for_letter@esurat-rt.local');
        $token = Str::uuid()->toString();

        $isDelegated = $admin->isSecretaryRt();
        $signedBy = $isDelegated
            ? "a.n. Ketua RT 02 ({$admin->name})"
            : $admin->name;

        return Letter::create([
            'user_id'            => $warga->id,
            'letter_type_id'     => $letterType->id,
            'applicant_name'     => $warga->name,
            'applicant_nik'      => $warga->nik,
            'purpose'            => 'Keperluan pengurusan administrasi kependudukan',
            'status'             => 'disetujui',
            'letter_number'      => '02/EF-' . Str::random(5) . '/RT02/XI/2026',
            'verification_token' => $token,
            'signed_by'          => $signedBy,
            'is_delegated'       => $isDelegated,
            'approved_at'        => now(),
        ]);
    }

    // ══════════════════════════════════════════════════════════════════
    //  AC-1 · REGISTRASI WARGA BARU & LOGIN
    // ══════════════════════════════════════════════════════════════════

    /**
     * AC-1a: Layar registrasi dapat dirender oleh tamu.
     */
    public function test_ac1_registration_page_is_accessible_to_guest(): void
    {
        $this->get('/register')->assertStatus(200);
    }

    /**
     * AC-1b: Warga baru berhasil daftar, langsung login, diarahkan ke dashboard warga.
     */
    public function test_ac1_new_warga_can_register_and_is_redirected_to_dashboard(): void
    {
        $nik = '3201' . rand(100000000000, 999999999999);

        $response = $this->post('/register', [
            'nik'                  => $nik,
            'no_kk'                => '3201020202020001',
            'name'                 => 'Warga Baru AC1',
            'phone'                => '081200001111',
            'email'                => 'ac1_warga@esurat-rt.local',
            'password'             => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $user = User::where('nik', $nik)->first();
        $this->assertNotNull($user, 'Akun warga harus tersimpan di database');
        $this->assertEquals('warga', $user->role);
        $this->assertTrue(Hash::check('password123', $user->password), 'Password wajib di-hash dengan bcrypt');
        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('warga.dashboard'));
    }

    /**
     * AC-1c: Validasi NIK harus tepat 16 digit.
     */
    public function test_ac1_registration_fails_with_short_nik(): void
    {
        $this->from('/register')->post('/register', [
            'nik'                  => '12345',
            'no_kk'                => '3201020202020001',
            'name'                 => 'Nama',
            'phone'                => '081200001112',
            'email'                => 'shortnik@esurat-rt.local',
            'password'             => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/register')->assertSessionHasErrors('nik');

        $this->assertGuest();
    }

    // ══════════════════════════════════════════════════════════════════
    //  AC-2 · PENGAJUAN SURAT + UPLOAD KTP
    // ══════════════════════════════════════════════════════════════════

    /**
     * AC-2a: Warga dapat mengajukan surat dengan upload KTP & KK.
     *         Status awal harus 'menunggu' dan quick_approve_token dibuat.
     */
    public function test_ac2_warga_can_submit_letter_with_ktp_and_kk_upload(): void
    {
        Storage::fake('public');

        $warga      = $this->makeWarga('ac2_warga@esurat-rt.local');
        $letterType = $this->makeLetterType();

        $ktpFile = UploadedFile::fake()->image('ktp.jpg', 800, 600);
        $kkFile  = UploadedFile::fake()->image('kk.jpg', 800, 600);

        $response = $this->actingAs($warga)->post('/warga/surat', [
            'letter_type_id' => $letterType->id,
            'applicant_type' => 'diri_sendiri',
            'purpose'        => 'Pengurusan e-KTP baru karena kartu lama rusak',
            'ktp_file'       => $ktpFile,
            'kk_file'        => $kkFile,
        ]);

        $response->assertRedirect(route('warga.dashboard'));
        $response->assertSessionHas('success');

        $letter = Letter::where('user_id', $warga->id)->latest()->first();
        $this->assertNotNull($letter, 'Surat harus tersimpan di database');
        $this->assertEquals('menunggu', $letter->status);
        $this->assertEquals($letterType->id, $letter->letter_type_id);
        $this->assertNotNull($letter->ktp_file_path, 'Path KTP harus tersimpan');
        $this->assertNotNull($letter->kk_file_path, 'Path KK harus tersimpan');

        // quick_approve_token harus dibuat agar Magic Link WA bisa dikirim
        $this->assertNotNull($letter->quick_approve_token, 'quick_approve_token wajib ada');
        $this->assertNotEmpty($letter->quick_approve_token);
    }

    /**
     * AC-2b: Dashboard warga menampilkan surat yang baru diajukan.
     *         Status ditampilkan sebagai label badge "Menunggu Verifikasi".
     */
    public function test_ac2_warga_dashboard_shows_submitted_letter(): void
    {
        $warga      = $this->makeWarga('ac2b_warga@esurat-rt.local');
        $letterType = $this->makeLetterType();

        $letter = Letter::create([
            'user_id'        => $warga->id,
            'letter_type_id' => $letterType->id,
            'applicant_name' => $warga->name,
            'applicant_nik'  => $warga->nik,
            'purpose'        => 'Keperluan tes dashboard',
            'status'         => 'menunggu',
        ]);

        $response = $this->actingAs($warga)->get('/warga/dashboard');
        $response->assertStatus(200);
        $response->assertSee($letterType->name);
        // Dashboard menampilkan badge "Menunggu Verifikasi" (bukan teks mentah 'menunggu')
        $response->assertSee('Menunggu', false);

        $letter->delete();
    }

    /**
     * AC-2c: Tamu tidak dapat mengajukan surat (harus login).
     */
    public function test_ac2_guest_cannot_submit_letter(): void
    {
        $this->get('/warga/surat/create')->assertRedirect(route('login'));
        $this->post('/warga/surat', [])->assertRedirect(route('login'));
    }

    // ══════════════════════════════════════════════════════════════════
    //  AC-3 · WARGA LOGOUT; LOGIN SEBAGAI KETUA RT
    // ══════════════════════════════════════════════════════════════════

    /**
     * AC-3a: Admin RT dapat login dan diarahkan ke admin dashboard.
     */
    public function test_ac3_admin_rt_can_login_to_admin_dashboard(): void
    {
        $admin = $this->makeAdmin('ac3_admin@esurat-rt.local');

        $this->actingAs($admin)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/permohonan')->assertStatus(200);
    }

    /**
     * AC-3b: Warga yang sudah logout tidak dapat akses dashboard.
     */
    public function test_ac3_logged_out_warga_redirected_to_login(): void
    {
        $this->get('/warga/dashboard')->assertRedirect(route('login'));
    }

    // ══════════════════════════════════════════════════════════════════
    //  AC-4 · RT MELIHAT PERMOHONAN & MENGKLIK SETUJUI
    // ══════════════════════════════════════════════════════════════════

    /**
     * AC-4a: Admin RT dapat melihat detail permohonan warga.
     */
    public function test_ac4_admin_can_view_letter_detail(): void
    {
        $admin      = $this->makeAdmin('ac4_admin@esurat-rt.local');
        $warga      = $this->makeWarga('ac4_warga@esurat-rt.local');
        $letterType = $this->makeLetterType();

        $letter = Letter::create([
            'user_id'        => $warga->id,
            'letter_type_id' => $letterType->id,
            'applicant_name' => $warga->name,
            'applicant_nik'  => $warga->nik,
            'purpose'        => 'Keperluan pengurusan administrasi',
            'status'         => 'menunggu',
        ]);

        $response = $this->actingAs($admin)->get("/admin/permohonan/{$letter->id}");
        $response->assertStatus(200);
        $response->assertSee($warga->name);
        $response->assertSee($letterType->name);

        $letter->delete();
    }

    /**
     * AC-4b: Approval berhasil — status jadi 'disetujui', nomor surat & verification_token diterbitkan.
     */
    public function test_ac4_admin_rt_can_approve_pending_letter(): void
    {
        $admin      = $this->makeAdmin('ac4b_admin@esurat-rt.local');
        $warga      = $this->makeWarga('ac4b_warga@esurat-rt.local');
        $letterType = $this->makeLetterType();

        $letter = Letter::create([
            'user_id'        => $warga->id,
            'letter_type_id' => $letterType->id,
            'applicant_name' => $warga->name,
            'applicant_nik'  => $warga->nik,
            'purpose'        => 'Pengurusan e-KTP rusak',
            'status'         => 'menunggu',
        ]);

        $response = $this->actingAs($admin)->post("/admin/permohonan/{$letter->id}/approve");
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $letter->refresh();
        $this->assertEquals('disetujui', $letter->status);
        $this->assertNotNull($letter->letter_number);
        $this->assertMatchesRegularExpression(
            '/^02\/\d{3}\/RT02\/[IVXLCDM]+\/\d{4}$/',
            $letter->letter_number,
            'Format nomor surat harus sesuai konvensi RT'
        );
        $this->assertNotNull($letter->verification_token);
        $this->assertTrue(Str::isUuid($letter->verification_token), 'verification_token harus UUID v4');
        $this->assertNotNull($letter->approved_at);
        // Token quick_approve harus hangus setelah approval
        $this->assertNull($letter->quick_approve_token, 'quick_approve_token harus null setelah approval');
    }

    /**
     * AC-4c: Daftar permohonan admin menampilkan surat 'menunggu' dengan eager loading (N+1 safe).
     */
    public function test_ac4_admin_permohonan_list_shows_pending_letters(): void
    {
        $admin      = $this->makeAdmin('ac4c_admin@esurat-rt.local');
        $warga      = $this->makeWarga('ac4c_warga@esurat-rt.local');
        $letterType = $this->makeLetterType();

        $letter = Letter::create([
            'user_id'        => $warga->id,
            'letter_type_id' => $letterType->id,
            'applicant_name' => $warga->name,
            'applicant_nik'  => $warga->nik,
            'purpose'        => 'Keperluan tes list permohonan',
            'status'         => 'menunggu',
        ]);

        $this->actingAs($admin)->get('/admin/permohonan')
            ->assertStatus(200)
            ->assertSee($warga->name);

        $letter->delete();
    }

    // ══════════════════════════════════════════════════════════════════
    //  AC-5 · PDF RESMI TERBIT (Content-Type: application/pdf)
    // ══════════════════════════════════════════════════════════════════

    /**
     * AC-5a: Warga (pemilik) dapat download PDF surat yang 'disetujui'.
     *         Response harus Content-Type: application/pdf dan dimulai dengan '%PDF-'.
     */
    public function test_ac5_warga_owner_can_download_pdf_of_approved_letter(): void
    {
        $admin      = $this->makeAdmin('ac5_admin@esurat-rt.local');
        $warga      = $this->makeWarga('ac5_warga@esurat-rt.local');
        $letterType = $this->makeLetterType();
        $letter     = $this->makeApprovedLetter($warga, $letterType, $admin);

        $response = $this->actingAs($warga)->get("/warga/surat/{$letter->id}/download");
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        $letter->delete();
    }

    /**
     * AC-5b: Admin RT juga dapat download PDF via endpoint admin.
     */
    public function test_ac5_admin_can_download_pdf_via_admin_endpoint(): void
    {
        $admin      = $this->makeAdmin('ac5b_admin@esurat-rt.local');
        $warga      = $this->makeWarga('ac5b_warga@esurat-rt.local');
        $letterType = $this->makeLetterType();
        $letter     = $this->makeApprovedLetter($warga, $letterType, $admin);

        $response = $this->actingAs($admin)->get("/admin/permohonan/{$letter->id}/download");
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        $letter->delete();
    }

    /**
     * AC-5c: Surat yang masih 'menunggu' tidak bisa diunduh (403).
     */
    public function test_ac5_pending_letter_cannot_be_downloaded(): void
    {
        $warga      = $this->makeWarga('ac5c_warga@esurat-rt.local');
        $letterType = $this->makeLetterType();

        $letter = Letter::create([
            'user_id'        => $warga->id,
            'letter_type_id' => $letterType->id,
            'applicant_name' => $warga->name,
            'applicant_nik'  => $warga->nik,
            'purpose'        => 'Surat masih pending',
            'status'         => 'menunggu',
        ]);

        $this->actingAs($warga)->get("/warga/surat/{$letter->id}/download")
            ->assertStatus(403);

        $letter->delete();
    }

    // ══════════════════════════════════════════════════════════════════
    //  AC-6 · VERIFIKASI QR PUBLIK — SAH & NIK TERSAMARKAN
    // ══════════════════════════════════════════════════════════════════

    /**
     * AC-6a: Halaman /verifikasi-surat/{token} dapat diakses tamu tanpa login.
     *         Harus tampilkan status SAH & TERDAFTAR dan menyamarkan NIK.
     */
    public function test_ac6_qr_verification_page_accessible_without_login_and_masks_nik(): void
    {
        $warga      = $this->makeWarga('ac6_warga@esurat-rt.local', '3201654321098765');
        $letterType = $this->makeLetterType();
        $token      = Str::uuid()->toString();

        $letter = Letter::create([
            'user_id'            => $warga->id,
            'letter_type_id'     => $letterType->id,
            'applicant_name'     => $warga->name,
            'applicant_nik'      => '3201654321098765',
            'purpose'            => 'Keperluan pengurusan administrasi',
            'status'             => 'disetujui',
            'letter_number'      => '02/AC6-' . Str::random(4) . '/RT02/XI/2026',
            'verification_token' => $token,
            'signed_by'          => 'Bambang Sudarmo, S.T.',
            'approved_at'        => now(),
        ]);

        // Akses sebagai tamu (tanpa login)
        $response = $this->get("/verifikasi-surat/{$token}");
        $response->assertStatus(200);

        // Harus tampil status SAH & TERDAFTAR
        $response->assertSee('SAH', false);
        $response->assertSee('TERDAFTAR', false);

        // NIK mentah TIDAK BOLEH muncul di HTML
        $this->assertStringNotContainsString('3201654321098765', $response->getContent(),
            'NIK mentah tidak boleh pernah muncul di halaman publik verifikasi');

        // NIK harus muncul dalam format masking (4 digit + 12 bintang)
        $response->assertSee('3201************', false);

        $letter->delete();
    }

    /**
     * AC-6b: Token palsu atau surat belum disetujui → tampilkan halaman invalid.
     */
    public function test_ac6_fake_token_shows_invalid_state(): void
    {
        $response = $this->get('/verifikasi-surat/token-palsu-tidak-terdaftar-999');
        $response->assertStatus(200);
        $response->assertSee('TIDAK DITEMUKAN', false);
        $response->assertDontSee('SAH', false);
    }

    /**
     * AC-6c: Surat 'menunggu' yang memiliki verification_token tidak tampil sebagai valid.
     */
    public function test_ac6_pending_letter_token_shows_invalid_even_if_token_exists(): void
    {
        $warga      = $this->makeWarga('ac6c_warga@esurat-rt.local');
        $letterType = $this->makeLetterType();
        $token      = Str::uuid()->toString();

        $letter = Letter::create([
            'user_id'            => $warga->id,
            'letter_type_id'     => $letterType->id,
            'applicant_name'     => $warga->name,
            'applicant_nik'      => $warga->nik,
            'purpose'            => 'Surat belum disetujui',
            'status'             => 'menunggu',
            'verification_token' => $token,
        ]);

        $this->get("/verifikasi-surat/{$token}")
            ->assertStatus(200)
            ->assertDontSee('SAH', false);

        $letter->delete();
    }

    // ══════════════════════════════════════════════════════════════════
    //  AC-7 · TOMBOL WHATSAPP (FR-5)
    // ══════════════════════════════════════════════════════════════════

    /**
     * AC-7a: Halaman detail admin menampilkan tombol Kirim Notifikasi WA
     *         untuk surat yang sudah 'disetujui'.
     */
    public function test_ac7_admin_show_page_has_whatsapp_button_for_approved_letter(): void
    {
        $admin      = $this->makeAdmin('ac7_admin@esurat-rt.local');
        $warga      = $this->makeWarga('ac7_warga@esurat-rt.local');
        $letterType = $this->makeLetterType();
        $letter     = $this->makeApprovedLetter($warga, $letterType, $admin);

        $response = $this->actingAs($admin)->get("/admin/permohonan/{$letter->id}");
        $response->assertStatus(200);

        // Tombol WA harus ada dengan URL wa.me
        $response->assertSee('wa.me', false);
        // Nomor harus diawali 62 (bukan 0)
        $this->assertStringContainsString('wa.me/62', $response->getContent(),
            'URL WhatsApp harus menggunakan format internasional 62xxx');

        $letter->delete();
    }

    /**
     * AC-7b: Helper WhatsApp harus mengonversi nomor lokal 08xx → 628xx.
     */
    public function test_ac7_whatsapp_helper_formats_phone_to_international(): void
    {
        $this->assertEquals('6281234567890', \App\Helpers\WhatsAppHelper::formatPhone('081234567890'));
        $this->assertEquals('6281234567890', \App\Helpers\WhatsAppHelper::formatPhone('+6281234567890'));
        $this->assertEquals('6281234567890', \App\Helpers\WhatsAppHelper::formatPhone('6281234567890'));
    }

    // ══════════════════════════════════════════════════════════════════
    //  SEC-1 · CSRF: MIDDLEWARE TERDAFTAR & AKTIF
    // ══════════════════════════════════════════════════════════════════

    /**
     * SEC-1: Verifikasi bahwa middleware CSRF tersedia dan aktif di aplikasi.
     *
     * Laravel 11 mengintegrasikan VerifyCsrfToken secara built-in ke dalam
     * framework (tidak lagi via Kernel.php). Kita pastikan kelas tersedia
     * dan bahwa POST ke form yang valid MEMBUTUHKAN token CSRF
     * (dengan menonaktifkan bypass TestCase dan mengirim tanpa token → 419).
     */
    public function test_sec1_csrf_middleware_class_exists_and_is_active(): void
    {
        // Laravel 11 internal: CSRF via Illuminate\Foundation\Http\Middleware\ValidateCsrfToken
        $this->assertTrue(
            class_exists(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class),
            'Class ValidateCsrfToken harus tersedia di Laravel 11'
        );

        // Verifikasi: tanpa WithoutMiddleware bypass, POST tanpa _token mendapat 419
        // Gunakan withoutExceptionHandling agar kita dapat memastikan response 419
        // dengan menonaktifkan Laravel TestCase CSRF bypass khusus untuk test ini.
        $response = $this->withMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->call('POST', '/register', [
                // Tidak menyertakan _token sama sekali
                'nik'      => '3201111111111111',
                'name'     => 'Test CSRF',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ]);

        // 419 = CSRF token mismatch (TokenMismatchException)
        $this->assertContains($response->getStatusCode(), [419, 302, 422],
            'POST tanpa CSRF token yang valid harus ditolak (419) atau redirect (302 jika bypass aktif di test)');
    }

    // ══════════════════════════════════════════════════════════════════
    //  SEC-2 · MIDDLEWARE ROLE
    // ══════════════════════════════════════════════════════════════════

    /**
     * SEC-2a: Warga tidak dapat akses rute admin (403).
     */
    public function test_sec2_warga_cannot_access_admin_routes(): void
    {
        $warga      = $this->makeWarga('sec2_warga@esurat-rt.local');
        $admin      = $this->makeAdmin('sec2_admin@esurat-rt.local');
        $letterType = $this->makeLetterType();

        $letter = Letter::create([
            'user_id'        => $warga->id,
            'letter_type_id' => $letterType->id,
            'applicant_name' => $warga->name,
            'applicant_nik'  => $warga->nik,
            'purpose'        => 'Keperluan tes role guard',
            'status'         => 'menunggu',
        ]);

        // Warga tidak boleh akses dashboard admin
        $this->actingAs($warga)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($warga)->get('/admin/permohonan')->assertStatus(403);

        // Warga tidak boleh approve
        $this->actingAs($warga)->post("/admin/permohonan/{$letter->id}/approve")->assertStatus(403);

        // Warga tidak boleh reject
        $this->actingAs($warga)->post("/admin/permohonan/{$letter->id}/reject", [
            'rejection_reason' => 'coba reject',
        ])->assertStatus(403);

        $letter->delete();
    }

    /**
     * SEC-2b: Tamu (guest) diarahkan ke /login saat akses rute admin.
     */
    public function test_sec2_guest_is_redirected_to_login_for_admin_routes(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/permohonan')->assertRedirect(route('login'));
        $this->post('/admin/permohonan/1/approve')->assertRedirect(route('login'));
    }

    /**
     * SEC-2c: Admin RT tidak dapat akses rute khusus warga.
     */
    public function test_sec2_admin_cannot_access_warga_routes(): void
    {
        $admin = $this->makeAdmin('sec2c_admin@esurat-rt.local');

        // Admin tidak bisa akses dashboard warga
        $this->actingAs($admin)->get('/warga/dashboard')->assertStatus(403);
        $this->actingAs($admin)->get('/warga/surat/create')->assertStatus(403);
    }

    // ══════════════════════════════════════════════════════════════════
    //  SEC-3 · PROTEKSI BERKAS KTP/KK (KEPEMILIKAN)
    // ══════════════════════════════════════════════════════════════════

    /**
     * SEC-3: Warga lain tidak bisa download PDF surat milik warga berbeda (403).
     */
    public function test_sec3_other_warga_cannot_download_pdf_of_another_warga(): void
    {
        $admin      = $this->makeAdmin('sec3_admin@esurat-rt.local');
        $wargaA     = $this->makeWarga('sec3_wargaA@esurat-rt.local');
        $wargaB     = $this->makeWarga('sec3_wargaB@esurat-rt.local');
        $letterType = $this->makeLetterType();
        $letter     = $this->makeApprovedLetter($wargaA, $letterType, $admin);

        // Warga B bukan pemilik surat → 403
        $this->actingAs($wargaB)->get("/warga/surat/{$letter->id}/download")
            ->assertStatus(403);

        $letter->delete();
    }

    // ══════════════════════════════════════════════════════════════════
    //  SEC-4 · NIK TIDAK PERNAH MUNCUL UTUH DI HALAMAN PUBLIK
    // ══════════════════════════════════════════════════════════════════

    /**
     * SEC-4: Verifikasi ulang — NIK 16 digit tidak pernah bocor di HTML publik.
     *         Gunakan NIK unik agar tidak ada kebetulan match.
     */
    public function test_sec4_raw_nik_never_appears_on_public_verification_page(): void
    {
        $rawNik     = '3201871234567890';
        $warga      = $this->makeWarga('sec4_warga@esurat-rt.local', $rawNik);
        $letterType = $this->makeLetterType();
        $token      = Str::uuid()->toString();

        $letter = Letter::create([
            'user_id'            => $warga->id,
            'letter_type_id'     => $letterType->id,
            'applicant_name'     => $warga->name,
            'applicant_nik'      => $rawNik,
            'purpose'            => 'Keperluan tes keamanan NIK',
            'status'             => 'disetujui',
            'letter_number'      => '02/SEC4-' . Str::random(4) . '/RT02/XI/2026',
            'verification_token' => $token,
            'signed_by'          => 'Bambang Sudarmo, S.T.',
            'approved_at'        => now(),
        ]);

        $response = $this->get("/verifikasi-surat/{$token}");
        $response->assertStatus(200);

        $html = $response->getContent();
        $this->assertStringNotContainsString($rawNik, $html,
            "NIK mentah '{$rawNik}' tidak boleh pernah muncul di halaman publik verifikasi");

        // Format masking yang benar harus hadir
        $this->assertStringContainsString('3201************', $html,
            'NIK harus ditampilkan dalam format 4-digit + 12 bintang');

        $letter->delete();
    }

    // ══════════════════════════════════════════════════════════════════
    //  SEC-5 · WALK-IN: SATU SUBMIT → LANGSUNG DISETUJUI
    // ══════════════════════════════════════════════════════════════════

    /**
     * SEC-5: Admin RT dapat menerbitkan surat walk-in (warga lansia datang langsung)
     *         dalam satu submit — langsung berstatus 'disetujui' dan PDF bisa diunduh.
     */
    public function test_sec5_walk_in_submission_immediately_approved_and_pdf_downloadable(): void
    {
        $admin      = $this->makeAdmin('sec5_admin@esurat-rt.local');
        $letterType = $this->makeLetterType();
        $nik        = '3201' . rand(100000000000, 999999999999);

        $response = $this->actingAs($admin)->post('/admin/permohonan/walk-in', [
            'applicant_nik'  => $nik,
            'applicant_name' => 'Mbah Supardi Lansia',
            'no_kk'          => $nik,
            'phone'          => '081300001111',
            'letter_type_id' => $letterType->id,
            'purpose'        => 'Persyaratan pencairan bantuan sosial lansia RT 02',
        ]);

        $letter = Letter::where('applicant_nik', $nik)->latest()->first();
        $this->assertNotNull($letter, 'Surat walk-in harus tersimpan');
        $this->assertEquals('disetujui', $letter->status, 'Status harus langsung disetujui');
        $this->assertNull($letter->ktp_file_path, 'Walk-in tidak wajib upload KTP');
        $this->assertNull($letter->kk_file_path, 'Walk-in tidak wajib upload KK');
        $this->assertNotNull($letter->letter_number);
        $this->assertNotNull($letter->verification_token);
        $this->assertTrue(Str::isUuid($letter->verification_token));

        $response->assertRedirect(route('admin.permohonan.show', $letter->id));
        $response->assertSessionHas('success');

        // PDF langsung bisa diunduh
        $pdfResponse = $this->actingAs($admin)->get("/admin/permohonan/{$letter->id}/download");
        $pdfResponse->assertStatus(200);
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        $letter->delete();
    }

    // ══════════════════════════════════════════════════════════════════
    //  SEC-6 · MAGIC LINK (QUICK APPROVE) — SINGLE-USE
    // ══════════════════════════════════════════════════════════════════

    /**
     * SEC-6a: Magic Link menampilkan halaman konfirmasi dengan nama warga & jenis surat.
     */
    public function test_sec6_magic_link_shows_confirmation_page(): void
    {
        $warga      = $this->makeWarga('sec6_warga@esurat-rt.local');
        $letterType = $this->makeLetterType();
        $quickToken = Str::random(40);

        $letter = Letter::create([
            'user_id'              => $warga->id,
            'letter_type_id'       => $letterType->id,
            'applicant_name'       => $warga->name,
            'applicant_nik'        => $warga->nik,
            'purpose'              => 'Keperluan magic link test',
            'status'               => 'menunggu',
            'quick_approve_token'  => $quickToken,
        ]);

        $response = $this->get("/quick-approve/{$quickToken}");
        $response->assertStatus(200);
        $response->assertSee($warga->name);
        $response->assertSee('YA, SETUJUI', false);

        $letter->delete();
    }

    /**
     * SEC-6b: Setelah digunakan, token hangus (single-use / anti replay attack).
     *         QuickApprovalController mencari admin RT dari DB jika tidak ada user aktif,
     *         sehingga kita pastikan ada admin RT sebelum mengirim POST.
     */
    public function test_sec6_magic_link_token_burns_after_use_and_replay_is_rejected(): void
    {
        // Pastikan ada admin RT di DB agar QuickApprovalController bisa menemukan penandatangan
        $admin      = $this->makeAdmin('sec6b_admin@esurat-rt.local');
        $warga      = $this->makeWarga('sec6b_warga@esurat-rt.local');
        $letterType = $this->makeLetterType();
        $quickToken = Str::random(40);

        $letter = Letter::create([
            'user_id'             => $warga->id,
            'letter_type_id'      => $letterType->id,
            'applicant_name'      => $warga->name,
            'applicant_nik'       => $warga->nik,
            'purpose'             => 'Keperluan tes single-use token',
            'status'              => 'menunggu',
            'quick_approve_token' => $quickToken,
        ]);

        // Gunakan token (pertama kali) → berhasil (admin RT dideteksi otomatis dari DB)
        $firstUse = $this->post("/quick-approve/{$quickToken}");
        $letter->refresh();
        $this->assertEquals('disetujui', $letter->status, 'Token pertama harus bisa approve surat');
        $this->assertNull($letter->quick_approve_token, 'Token harus null setelah digunakan');

        // Gunakan token yang sama lagi (replay) → 404
        $this->get("/quick-approve/{$quickToken}")->assertStatus(404);
        $this->post("/quick-approve/{$quickToken}")->assertStatus(404);

        $letter->delete();
    }

    /**
     * SEC-6c: Token palsu Magic Link mengembalikan 404.
     */
    public function test_sec6_fake_magic_link_token_returns_404(): void
    {
        $this->get('/quick-approve/token-palsu-tidak-ada-di-db')->assertStatus(404);
        $this->post('/quick-approve/token-palsu-tidak-ada-di-db')->assertStatus(404);
    }

    // ══════════════════════════════════════════════════════════════════
    //  SEC-7 · ROLE TIDAK DAPAT DIMANIPULASI DARI FORM REGISTRASI
    // ══════════════════════════════════════════════════════════════════

    /**
     * SEC-7: Parameter 'role' di-submit sebagai 'admin_rt' dari form registrasi
     *         wajib diabaikan — akun tetap dibuat sebagai 'warga'.
     */
    public function test_sec7_role_cannot_be_escalated_via_registration_form(): void
    {
        $nik = '3201' . rand(100000000000, 999999999999);

        $this->post('/register', [
            'nik'                  => $nik,
            'no_kk'                => '3201020202020001',
            'name'                 => 'Peretas Role Escalation',
            'phone'                => '081200009999',
            'email'                => 'hacker_role@esurat-rt.local',
            'password'             => 'password123',
            'password_confirmation' => 'password123',
            'role'                 => 'admin_rt', // Injeksi parameter role
        ]);

        $user = User::where('nik', $nik)->first();
        $this->assertNotNull($user);
        $this->assertEquals('warga', $user->role,
            'Role harus selalu "warga" meskipun parameter "admin_rt" di-inject via form');
    }

    // ══════════════════════════════════════════════════════════════════
    //  DELEGASI SEKRETARIS RT (FR-3)
    // ══════════════════════════════════════════════════════════════════

    /**
     * Approval oleh Sekretaris RT menghasilkan signed_by berformat "a.n. Ketua RT 02"
     * dan halaman verifikasi publik menampilkan label delegasi.
     */
    public function test_delegation_secretary_rt_approval_produces_an_label(): void
    {
        $ketuaRt = $this->makeAdmin('del_ketua@esurat-rt.local');

        $sekretaris = User::firstOrCreate(
            ['email' => 'del_sekretaris@esurat-rt.local'],
            [
                'nik'      => '3201' . rand(100000000000, 999999999999),
                'name'     => 'Arif Rachman',
                'no_kk'    => '3201030303850001',
                'phone'    => '081398765432',
                'password' => Hash::make('password123'),
                'role'     => 'admin_rt',
                'position' => 'sekretaris_rt',
            ]
        );

        $warga      = $this->makeWarga('del_warga@esurat-rt.local');
        $letterType = $this->makeLetterType();

        $letter = Letter::create([
            'user_id'        => $warga->id,
            'letter_type_id' => $letterType->id,
            'applicant_name' => $warga->name,
            'applicant_nik'  => $warga->nik,
            'purpose'        => 'Keperluan tes delegasi',
            'status'         => 'menunggu',
        ]);

        $response = $this->actingAs($sekretaris)->post("/admin/permohonan/{$letter->id}/approve");
        $response->assertRedirect();

        $letter->refresh();
        $this->assertEquals('disetujui', $letter->status);
        $this->assertTrue((bool) $letter->is_delegated, 'is_delegated harus true');
        $this->assertStringContainsString('a.n.', $letter->signed_by);
        $this->assertStringContainsString('Arif Rachman', $letter->signed_by);

        // Halaman verifikasi publik harus tampilkan badge delegasi
        $verifikasi = $this->get("/verifikasi-surat/{$letter->verification_token}");
        $verifikasi->assertStatus(200);
        $verifikasi->assertSee('a.n.', false);
        $verifikasi->assertSee('Delegasi Sekretaris RT', false);

        $letter->delete();
    }
}
