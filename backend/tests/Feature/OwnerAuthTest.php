<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OwnerAuthTest extends TestCase
{
    use RefreshDatabase;

    private function createOwner(string $password = 'OwnerSecret#2026'): User
    {
        return User::query()->create([
            'name' => 'Site Owner',
            'email' => 'owner@example.com',
            'password' => Hash::make($password),
            'is_owner' => true,
        ]);
    }

    public function test_unauthenticated_visitors_cannot_access_private_endpoints(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
        $this->getJson('/api/admin/dashboard')->assertUnauthorized();
        $this->getJson('/api/admin/donations')->assertUnauthorized();
        $this->getJson('/api/admin/settings')->assertUnauthorized();
        $this->getJson('/api/admin/payment-methods')->assertUnauthorized();
        $this->getJson('/api/admin/expenses')->assertUnauthorized();
        $this->getJson('/api/admin/audit-logs')->assertUnauthorized();
    }

    public function test_non_owner_authenticated_user_is_forbidden_from_admin_routes(): void
    {
        $nonOwner = User::query()->create([
            'name' => 'Unauthorized Account',
            'email' => 'nonowner@example.com',
            'password' => Hash::make('SomeStrongPass#2026'),
            'is_owner' => false,
        ]);

        Sanctum::actingAs($nonOwner);

        $this->getJson('/api/auth/me')->assertForbidden();
        $this->getJson('/api/admin/dashboard')->assertForbidden();
        $this->getJson('/api/admin/donations')->assertForbidden();
    }

    public function test_owner_can_login_with_stateful_spa_session_update_profile_password_and_logout(): void
    {
        $owner = $this->createOwner();

        $loginResponse = $this->withHeader('Origin', 'http://localhost:5173')
            ->postJson('/api/auth/login', [
                'email' => $owner->email,
                'password' => 'OwnerSecret#2026',
            ]);

        $loginResponse->assertOk()
            ->assertJsonPath('data.email', 'owner@example.com');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.login_succeeded',
            'actor_id' => $owner->id,
        ]);

        $this->withHeader('Origin', 'http://localhost:5173')
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.name', 'Site Owner');

        $this->withHeader('Origin', 'http://localhost:5173')
            ->patchJson('/api/auth/profile', [
                'name' => 'Alfie Graduate',
                'email' => 'owner@example.com',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Alfie Graduate');

        $this->withHeader('Origin', 'http://localhost:5173')
            ->patchJson('/api/auth/password', [
                'current_password' => 'WrongPassword#2026',
                'password' => 'NewOwnerSecret#2026',
                'password_confirmation' => 'NewOwnerSecret#2026',
            ])
            ->assertUnprocessable();

        $this->withHeader('Origin', 'http://localhost:5173')
            ->patchJson('/api/auth/password', [
                'current_password' => 'OwnerSecret#2026',
                'password' => 'NewOwnerSecret#2026',
                'password_confirmation' => 'NewOwnerSecret#2026',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('NewOwnerSecret#2026', $owner->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.password_changed']);

        $this->withHeader('Origin', 'http://localhost:5173')
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.logout']);
    }

    public function test_invalid_login_is_audited_and_rate_limited(): void
    {
        $this->createOwner();

        for ($i = 0; $i < 5; $i++) {
            $this->withHeader('Origin', 'http://localhost:5173')
                ->postJson('/api/auth/login', [
                    'email' => 'owner@example.com',
                    'password' => 'WrongPassword#2026',
                ])
                ->assertUnprocessable();
        }

        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login_failed']);

        $this->withHeader('Origin', 'http://localhost:5173')
            ->postJson('/api/auth/login', [
                'email' => 'owner@example.com',
                'password' => 'WrongPassword#2026',
            ])
            ->assertStatus(429);
    }
}
