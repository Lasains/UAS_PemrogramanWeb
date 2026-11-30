<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'role:admin_rt'])->get('/test-admin', function () {
            return response('admin ok', 200);
        });

        Route::middleware(['web', 'role:warga'])->get('/test-warga', function () {
            return response('warga ok', 200);
        });
    }

    public function test_guest_is_forbidden(): void
    {
        $response = $this->get('/test-admin');
        $response->assertStatus(403);
    }

    public function test_warga_cannot_access_admin_route(): void
    {
        $warga = User::where('role', 'warga')->first() ?? User::factory()->create(['role' => 'warga']);

        $response = $this->actingAs($warga)->get('/test-admin');
        $response->assertStatus(403);
    }

    public function test_admin_rt_can_access_admin_route(): void
    {
        $admin = User::where('role', 'admin_rt')->first() ?? User::factory()->create(['role' => 'admin_rt']);

        $response = $this->actingAs($admin)->get('/test-admin');
        $response->assertStatus(200);
        $response->assertSee('admin ok');
    }

    public function test_warga_can_access_warga_route(): void
    {
        $warga = User::where('role', 'warga')->first() ?? User::factory()->create(['role' => 'warga']);

        $response = $this->actingAs($warga)->get('/test-warga');
        $response->assertStatus(200);
        $response->assertSee('warga ok');
    }

    public function test_admin_cannot_access_warga_route(): void
    {
        $admin = User::where('role', 'admin_rt')->first() ?? User::factory()->create(['role' => 'admin_rt']);

        $response = $this->actingAs($admin)->get('/test-warga');
        $response->assertStatus(403);
    }
}
