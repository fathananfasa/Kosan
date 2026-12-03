<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_dashboard_links_to_property_management(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Properti Saya')
            ->assertSee('Kelola properti dan kamar');
    }

    public function test_tenant_dashboard_does_not_show_owner_menu(): void
    {
        $tenant = User::factory()->tenant()->create();

        $this->actingAs($tenant)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Cari Kos')
            ->assertSee(route('catalog.index'), false)
            ->assertDontSee('Kelola properti dan kamar');
    }

    public function test_admin_dashboard_can_be_rendered(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Dasbor');
    }
}
