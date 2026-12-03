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

    public function test_admin_can_hide_a_listing(): void
    {
        $admin = User::factory()->admin()->create();
        $property = Property::factory()->create(['is_published' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.properties.toggle', $property))
            ->assertRedirect(route('admin.index'));

        $this->assertFalse($property->refresh()->is_published);
    }

    public function test_non_admin_cannot_hide_a_listing(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->create(['is_published' => true]);

        $this->actingAs($owner)
            ->patch(route('admin.properties.toggle', $property))
            ->assertForbidden();

        $this->assertTrue($property->refresh()->is_published);
    }

    public function test_non_admin_cannot_view_admin_dashboard(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get('/admin')
            ->assertForbidden();
    }
}
