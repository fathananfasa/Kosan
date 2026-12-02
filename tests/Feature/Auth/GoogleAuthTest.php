<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGoogleUser(string $id = 'google-1', ?string $email = 'google@example.com', bool $verified = true): SocialiteUser
    {
        return (new SocialiteUser)->setRaw([
            'sub' => $id,
            'name' => 'Google User',
            'email' => $email,
            'picture' => 'https://example.com/avatar.png',
            'email_verified' => $verified,
        ])->map([
            'id' => $id,
            'nickname' => null,
            'name' => 'Google User',
            'email' => $email,
            'avatar' => 'https://example.com/avatar.png',
        ]);
    }

    private function mockProvider(?SocialiteUser $user = null): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('redirect')->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));
        $provider->shouldReceive('user')->andReturn($user);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_redirect_stores_whitelisted_role(): void
    {
        $this->mockProvider();

        $response = $this->get('/auth/google/redirect?role=owner');

        $response->assertRedirect('https://accounts.google.com/o/oauth2/auth');
        $this->assertSame('owner', session('oauth_role'));
    }

    public function test_unknown_role_falls_back_to_tenant(): void
    {
        $this->mockProvider();

        $this->get('/auth/google/redirect?role=admin');

        $this->assertSame('tenant', session('oauth_role'));
    }

    public function test_callback_creates_new_verified_user_without_password(): void
    {
        $this->mockProvider($this->fakeGoogleUser());
        $this->withSession(['oauth_role' => 'owner']);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();

        $user = User::sole();
        $this->assertSame(UserRole::Owner, $user->role);
        $this->assertSame('google-1', $user->google_id);
        $this->assertSame('https://example.com/avatar.png', $user->avatar_url);
        $this->assertNull($user->password);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_callback_links_verified_google_email_to_existing_user(): void
    {
        $existing = User::factory()->tenant()->create([
            'email' => 'google@example.com',
            'google_id' => null,
        ]);

        $this->mockProvider($this->fakeGoogleUser(verified: true));

        $this->get('/auth/google/callback')->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($existing);
        $this->assertSame(1, User::count());
        $this->assertSame('google-1', $existing->fresh()->google_id);
        $this->assertSame(UserRole::Tenant, $existing->fresh()->role);
    }

    public function test_callback_rejects_unverified_google_email_for_existing_user(): void
    {
        $existing = User::factory()->tenant()->create([
            'email' => 'google@example.com',
            'google_id' => null,
        ]);

        $this->mockProvider($this->fakeGoogleUser(verified: false));

        $this->get('/auth/google/callback')->assertRedirect(route('login', absolute: false));

        $this->assertGuest();
        $this->assertNull($existing->fresh()->google_id);
        $this->assertSame(1, User::count());
    }

    public function test_callback_login_for_known_google_id(): void
    {
        $existing = User::factory()->tenant()->create(['google_id' => 'google-1']);

        $this->mockProvider($this->fakeGoogleUser());

        $this->get('/auth/google/callback')->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($existing);
        $this->assertSame(1, User::count());
    }

    public function test_callback_with_admin_session_role_creates_tenant(): void
    {
        $this->mockProvider($this->fakeGoogleUser());
        $this->withSession(['oauth_role' => 'admin']);

        $this->get('/auth/google/callback');

        $this->assertSame(UserRole::Tenant, User::sole()->role);
    }

    public function test_callback_without_email_does_not_create_user(): void
    {
        $this->mockProvider($this->fakeGoogleUser(email: null));

        $this->get('/auth/google/callback')->assertRedirect(route('login', absolute: false));

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }
}
