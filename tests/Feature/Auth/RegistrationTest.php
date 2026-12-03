<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Penyewa');
        $response->assertSee('Pemilik');
        $response->assertSee('role=tenant');
        $response->assertSee('role=owner');
        $response->assertSee('Daftar dengan Google sesuai pilihan');
    }

    public function test_tenant_can_register_with_phone(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'role' => 'tenant',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::firstWhere('email', 'budi@example.com');
        $this->assertSame(UserRole::Tenant, $user->role);
        $this->assertSame('081234567890', $user->phone);
    }

    public function test_owner_can_register(): void
    {
        $this->post('/register', [
            'name' => 'Sari',
            'email' => 'sari@example.com',
            'phone' => '081200000001',
            'role' => 'owner',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertSame(UserRole::Owner, User::firstWhere('email', 'sari@example.com')->role);
    }

    public function test_admin_role_cannot_be_self_assigned(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Hacker',
            'email' => 'hacker@example.com',
            'phone' => '081200000002',
            'role' => 'admin',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('role');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'hacker@example.com']);
    }

    public function test_phone_is_required(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Tanpa HP',
            'email' => 'tanpahp@example.com',
            'role' => 'tenant',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('phone');
        $this->assertGuest();
    }
}
