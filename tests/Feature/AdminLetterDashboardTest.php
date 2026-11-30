<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminLetterDashboardTest extends TestCase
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

    public function test_guest_cannot_access_admin_dashboard_or_permohonan(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/permohonan')->assertRedirect(route('login'));
    }

    public function test_warga_cannot_access_admin_dashboard_or_permohonan(): void
    {
        $letter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Warga Access Check',
            'applicant_nik' => '3201111122223399',
            'purpose' => 'Checking unauthorized access',
            'status' => 'menunggu',
        ]);

        $this->actingAs($this->warga)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($this->warga)->get('/admin/permohonan')->assertStatus(403);
        $this->actingAs($this->warga)->get(route('admin.permohonan.show', $letter))->assertStatus(403);

        $letter->delete();
    }

    public function test_admin_can_access_dashboard_with_statistics(): void
    {
        $letter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Warga Test Dashboard',
            'applicant_nik' => '3201111122223333',
            'purpose' => 'Keperluan permohonan dashboard test',
            'status' => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Panel Administrasi RT 02 / RW 03');
        $response->assertSee('Menunggu');
        $response->assertSee('Disetujui');
        $response->assertSee('Ditolak');
        $response->assertSee('Total Surat');
        $response->assertSee('Warga Test Dashboard');

        $letter->delete();
    }

    public function test_admin_can_access_permohonan_index_with_card_view_and_filter(): void
    {
        $letterPending = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Warga Menunggu Filter',
            'applicant_nik' => '3201111122223334',
            'purpose' => 'Keperluan surat menunggu filter test',
            'status' => 'menunggu',
        ]);

        $letterApproved = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Warga Disetujui Filter',
            'applicant_nik' => '3201111122223335',
            'purpose' => 'Keperluan surat disetujui filter test',
            'status' => 'disetujui',
            'letter_number' => '02/999/RT02/XI/2026',
        ]);

        // 1. Filter default/semua
        $responseAll = $this->actingAs($this->admin)->get(route('admin.permohonan.index'));
        $responseAll->assertStatus(200);
        $responseAll->assertSee('Warga Menunggu Filter');
        $responseAll->assertSee('Warga Disetujui Filter');
        $responseAll->assertSee('Antrean Surat Warga');

        // 2. Filter status=menunggu
        $responsePending = $this->actingAs($this->admin)->get(route('admin.permohonan.index', ['status' => 'menunggu']));
        $responsePending->assertStatus(200);
        $responsePending->assertSee('Warga Menunggu Filter');
        $responsePending->assertDontSee('Warga Disetujui Filter');

        // 3. Filter status=disetujui
        $responseApproved = $this->actingAs($this->admin)->get(route('admin.permohonan.index', ['status' => 'disetujui']));
        $responseApproved->assertStatus(200);
        $responseApproved->assertSee('Warga Disetujui Filter');
        $responseApproved->assertDontSee('Warga Menunggu Filter');

        // Cleanup
        $letterPending->delete();
        $letterApproved->delete();
    }

    public function test_permohonan_index_does_not_have_n_plus_one_query(): void
    {
        $letter1 = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'N1 Test 1',
            'applicant_nik' => '3201111122223336',
            'purpose' => 'N1 check letter 1',
            'status' => 'menunggu',
        ]);

        $letter2 = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'N1 Test 2',
            'applicant_nik' => '3201111122223337',
            'purpose' => 'N1 check letter 2',
            'status' => 'menunggu',
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($this->admin)->get(route('admin.permohonan.index'));
        $response->assertStatus(200);

        $queries = DB::getQueryLog();
        // Eager loading should only run 1 query for letters, 1 for users, and 1 for letter_types (plus counts)
        // Regardless of how many letters are rendered, queries for users/letter_types are NOT repeated per row.
        $userQueries = array_filter($queries, fn($q) => str_contains($q['query'], '`users` where `users`.`id` in'));
        $typeQueries = array_filter($queries, fn($q) => str_contains($q['query'], '`letter_types` where `letter_types`.`id` in'));

        $this->assertLessThanOrEqual(1, count($userQueries));
        $this->assertLessThanOrEqual(1, count($typeQueries));

        // Cleanup
        $letter1->delete();
        $letter2->delete();
    }

    public function test_admin_can_access_permohonan_show_with_preview_and_decision_buttons(): void
    {
        $letter = Letter::create([
            'user_id' => $this->warga->id,
            'letter_type_id' => $this->letterType->id,
            'applicant_name' => 'Warga Show Detail Test',
            'applicant_nik' => '3201111122223338',
            'purpose' => 'Keperluan pengurusan surat detail show test',
            'ktp_file_path' => 'letters/' . $this->warga->id . '/sample_ktp.jpg',
            'kk_file_path' => 'letters/' . $this->warga->id . '/sample_kk.jpg',
            'status' => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.permohonan.show', $letter));

        $response->assertStatus(200);
        $response->assertSee('Warga Show Detail Test');
        $response->assertSee('3201111122223338');
        $response->assertSee('Keperluan pengurusan surat detail show test');
        $response->assertSee('SETUJUI & TANDA TANGANI DIGITAL', false);
        $response->assertSee('TOLAK PERMOHONAN');
        $response->assertSee(route('attachment.ktp', $letter));
        $response->assertSee(route('attachment.kk', $letter));

        $letter->delete();
    }
}
