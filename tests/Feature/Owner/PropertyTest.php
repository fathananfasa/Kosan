<?php

namespace Tests\Feature\Owner;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Kos Melati',
            'type' => 'kos',
            'gender_type' => 'putri',
            'description' => 'Kos nyaman dekat kampus.',
            'address' => 'Jl. Melati No. 5',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'latitude' => -6.8900000,
            'longitude' => 107.6100000,
            'contact_whatsapp' => '081234567890',
        ], $overrides);
    }

    public function test_tenant_cannot_access_owner_area(): void
    {
        $tenant = User::factory()->tenant()->create();

        $this->actingAs($tenant)->get('/owner/properties')->assertForbidden();
    }

    public function test_owner_can_create_property_with_generated_slug(): void
    {
        $owner = User::factory()->owner()->create();

        $response = $this->actingAs($owner)->post('/owner/properties', $this->payload());

        $response->assertRedirect(route('owner.properties.index', absolute: false));

        $property = Property::sole();
        $this->assertSame($owner->id, $property->owner_id);
        $this->assertSame('kos-melati', $property->slug);
        $this->assertFalse($property->is_published);
    }

    public function test_slug_is_unique_when_name_repeats(): void
    {
        $owner = User::factory()->owner()->create();
        Property::factory()->for($owner, 'owner')->create(['name' => 'Kos Melati', 'slug' => 'kos-melati']);

        $this->actingAs($owner)->post('/owner/properties', $this->payload());

        $this->assertSame('kos-melati-2', Property::latest('id')->first()->slug);
    }

    public function test_owner_only_sees_own_properties(): void
    {
        $owner = User::factory()->owner()->create();
        $mine = Property::factory()->for($owner, 'owner')->create(['name' => 'Kos Milikku']);
        Property::factory()->create(['name' => 'Kos Orang Lain']);

        $this->actingAs($owner)
            ->get('/owner/properties')
            ->assertOk()
            ->assertSee('Kos Milikku')
            ->assertDontSee('Kos Orang Lain');
    }

    public function test_owner_cannot_update_another_owners_property(): void
    {
        $owner = User::factory()->owner()->create();
        $foreign = Property::factory()->create();

        $this->actingAs($owner)
            ->put("/owner/properties/{$foreign->id}", $this->payload(['name' => 'Diretas']))
            ->assertForbidden();

        $this->assertNotSame('Diretas', $foreign->fresh()->name);
    }

    public function test_owner_can_update_own_property(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();

        $this->actingAs($owner)
            ->put("/owner/properties/{$property->id}", $this->payload(['name' => 'Kos Baru']))
            ->assertRedirect(route('owner.properties.index', absolute: false));

        $this->assertSame('Kos Baru', $property->fresh()->name);
    }

    public function test_owner_can_publish_and_unpublish(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->unpublished()->create();

        $this->actingAs($owner)->patch("/owner/properties/{$property->id}/publish")
            ->assertRedirect();
        $this->assertTrue($property->fresh()->is_published);

        $this->actingAs($owner)->patch("/owner/properties/{$property->id}/unpublish")
            ->assertRedirect();
        $this->assertFalse($property->fresh()->is_published);
    }

    public function test_owner_without_phone_cannot_publish_until_profile_complete(): void
    {
        $owner = User::factory()->owner()->withoutPhone()->create();
        $property = Property::factory()->for($owner, 'owner')->unpublished()->create();

        $this->actingAs($owner)
            ->patch("/owner/properties/{$property->id}/publish")
            ->assertRedirect(route('profile.complete.show', absolute: false));

        $this->assertFalse($property->fresh()->is_published);
    }

    public function test_owner_can_delete_own_property(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();

        $this->actingAs($owner)
            ->delete("/owner/properties/{$property->id}")
            ->assertRedirect(route('owner.properties.index', absolute: false));

        $this->assertDatabaseMissing('properties', ['id' => $property->id]);
    }

    public function test_deleting_property_without_booking_history_removes_its_rooms(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();
        $room = Room::factory()->for($property)->create();

        $this->actingAs($owner)
            ->delete("/owner/properties/{$property->id}")
            ->assertRedirect(route('owner.properties.index', absolute: false));

        $this->assertDatabaseMissing('properties', ['id' => $property->id]);
        $this->assertDatabaseMissing('rooms', ['id' => $room->id]);
    }

    public function test_property_with_ended_booking_history_cannot_be_deleted(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();
        $room = Room::factory()->for($property)->create();
        $booking = Booking::factory()->for($room)->ended()->create();
        $invoice = Invoice::factory()->for($booking)->create();

        $this->actingAs($owner)
            ->delete("/owner/properties/{$property->id}")
            ->assertSessionHasErrors('property');

        $this->assertDatabaseHas('properties', ['id' => $property->id]);
        $this->assertDatabaseHas('rooms', ['id' => $room->id]);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id]);
        $this->assertDatabaseHas('invoices', ['id' => $invoice->id]);
    }
}
