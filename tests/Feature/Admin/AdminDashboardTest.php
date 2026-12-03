<?php

namespace Tests\Feature\Admin;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_moderation_dashboard(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->create([
            'owner_id' => $owner->id,
            'name' => 'Kos Melati Admin',
            'is_published' => true,
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Panel Admin')
            ->assertSee('Kos Melati Admin')
            ->assertSee($owner->email);
    }

    public function test_non_admin_cannot_view_admin_dashboard(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get('/admin')
            ->assertForbidden();
    }
}
