<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProfileCompletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'profile.complete'])
            ->get('/_protected', fn () => 'ok');
    }

    public function test_user_without_phone_is_redirected_to_complete_profile(): void
    {
        $user = User::factory()->withoutPhone()->create();

        $this->actingAs($user)
            ->get('/_protected')
            ->assertRedirect(route('profile.complete.show', absolute: false));
    }

    public function test_user_with_phone_can_access_protected_route(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/_protected')
            ->assertOk()
            ->assertSee('ok');
    }

    public function test_user_can_complete_profile(): void
    {
        $user = User::factory()->withoutPhone()->create();

        $response = $this->actingAs($user)->post('/profile/complete', [
            'phone' => '081298765432',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertSame('081298765432', $user->fresh()->phone);
    }

    public function test_phone_is_required_when_completing_profile(): void
    {
        $user = User::factory()->withoutPhone()->create();

        $this->actingAs($user)
            ->from('/profile/complete')
            ->post('/profile/complete', ['phone' => ''])
            ->assertSessionHasErrors('phone');

        $this->assertNull($user->fresh()->phone);
    }
}
