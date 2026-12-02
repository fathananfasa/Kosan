<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserProfileSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_role_is_cast_to_enum_and_google_account_can_have_no_password(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Owner,
            'password' => null,
            'phone' => '08123456789',
            'google_id' => 'google-123',
            'avatar_url' => 'https://example.com/avatar.png',
        ]);

        $fresh = $user->fresh();

        $this->assertSame(UserRole::Owner, $fresh->role);
        $this->assertNull($fresh->password);
        $this->assertSame('google-123', $fresh->google_id);
        $this->assertTrue($fresh->hasCompletedProfile());
    }

    public function test_user_without_phone_has_not_completed_profile(): void
    {
        $user = User::factory()->create(['phone' => null]);

        $this->assertSame(UserRole::Tenant, $user->role);
        $this->assertFalse($user->hasCompletedProfile());
    }
}
