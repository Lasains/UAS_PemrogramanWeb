<?php

namespace Tests\Feature;

use App\Helpers\WhatsAppHelper;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class WhatsAppNotificationTest extends TestCase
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

        $this->warga = User::where('email', 'dina_wa@esurat-rt.local')->first() ?? User::create([
            'nik' => '3201888877770001',
            'name' => 'Dina Ramadhani',
            'no_kk' => '3201888877770000',
            'phone' => '081298765432',
            'email' => 'dina_wa@esurat-rt.local',
            'password' => bcrypt('password123'),
            'role' => 'warga',
        ]);

        $this->letterType = LetterType::first() ?? LetterType::create([
            'code' => 'KTP',
            'name' => 'Surat Pengantar KTP',
            'requirements_text' => 'Syarat KTP',
        ]);
    }

    public function test_format_phone_converts_local_numbers_to_62_international_format(): void
    {
        $this->assertEquals('6281298765432', WhatsAppHelper::formatPhone('081298765432'));
        $this->assertEquals('6281298765432', WhatsAppHelper::formatPhone('+62812-9876-5432'));
        $this->assertEquals('6281298765432', WhatsAppHelper::formatPhone('62812 9876 5432'));
        $this->assertEquals('628987654321', WhatsAppHelper::formatPhone('0898-765-4321'));
        $this->assertEquals('6285211223344', WhatsAppHelper::formatPhone('85211223344'));
        $this->assertEquals('', WhatsAppHelper::formatPhone(''));
        $this->assertEquals('', WhatsAppHelper::formatPhone(null));
    }

    public function test_wa_message_contains_required_fr5_components(): void
    {
        $letterNumber = '02/WA-' . Str::random(6) . '/RT02/XI/2026';
        $token = Str::uuid()->toString();

        $letter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Dina Ramadhani',
            'applicant_nik' => '3201888877770001',
            'purpose' => 'Penerbitan KTP baru karena hilang',
            'status' => 'disetujui',
            'letter_number' => $letterNumber,
            'verification_token' => $token,
            'signed_by' => 'Bambang Sudarmo',
            'approved_at' => now(),
        ]);

        $letter->load(['user', 'letterType']);

        $message = WhatsAppHelper::buildApprovedMessage($letter);

        $this->assertStringContainsString('Dina Ramadhani', $message);
        $this->assertStringContainsString($this->letterType->name, $message);
        $this->assertStringContainsString($letterNumber, $message);
        $this->assertStringContainsString('DISETUJUI', $message);
        $this->assertStringContainsString(route('warga.surat.download', $letter->id), $message);

        $url = WhatsAppHelper::generateNotificationUrl($letter);
        $this->assertNotNull($url);
        $this->assertStringStartsWith('https://wa.me/6281298765432?text=', $url);

        // Pastikan url ter-decode dengan benar
        $parsedUrl = parse_url($url);
        parse_str($parsedUrl['query'] ?? '', $queryParams);
        $this->assertEquals($message, $queryParams['text']);

        $letter->delete();
    }

    public function test_admin_permohonan_index_and_show_display_wa_button_for_approved_letters(): void
    {
        $letterNumber = '02/WA-' . Str::random(6) . '/RT02/XI/2026';
        $token = Str::uuid()->toString();

        $approvedLetter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Dina Ramadhani',
            'applicant_nik' => '3201888877770001',
            'purpose' => 'Penerbitan KTP baru karena hilang',
            'status' => 'disetujui',
            'letter_number' => $letterNumber,
            'verification_token' => $token,
            'signed_by' => 'Bambang Sudarmo',
            'approved_at' => now(),
        ]);

        $pendingLetter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Dina Ramadhani',
            'applicant_nik' => '3201888877770001',
            'purpose' => 'Penerbitan KTP baru karena hilang',
            'status' => 'menunggu',
        ]);

        // Cek halaman index permohonan admin
        $responseIndex = $this->actingAs($this->admin)->get('/admin/permohonan');
        $responseIndex->assertStatus(200);
        $responseIndex->assertSee('Kirim Notifikasi WA');
        $responseIndex->assertSee('https://wa.me/6281298765432');

        // Cek halaman show permohonan yang disetujui
        $responseShowApproved = $this->actingAs($this->admin)->get('/admin/permohonan/' . $approvedLetter->id);
        $responseShowApproved->assertStatus(200);
        $responseShowApproved->assertSee('Kirim Notifikasi WA');
        $responseShowApproved->assertSee('https://wa.me/6281298765432');

        // Cek halaman show permohonan yang masih menunggu (tidak boleh ada tombol WA kirim notifikasi persetujuan)
        $responseShowPending = $this->actingAs($this->admin)->get('/admin/permohonan/' . $pendingLetter->id);
        $responseShowPending->assertStatus(200);
        $responseShowPending->assertDontSee('https://wa.me/6281298765432');

        $approvedLetter->delete();
        $pendingLetter->delete();
    }
}
