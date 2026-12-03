<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OwnerProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_provision_owner_creates_sole_owner_and_blocks_second_user(): void
    {
        $this->artisan('app:provision-owner', [
            '--name' => 'Site Owner',
            '--email' => 'owner@example.com',
            '--password' => 'StrongPassphrase#2026',
        ])->assertSuccessful();

        $this->assertDatabaseCount('users', 1);
        $owner = User::query()->firstOrFail();
        $this->assertTrue($owner->isOwner());
        $this->assertTrue(Hash::check('StrongPassphrase#2026', $owner->password));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'owner.provisioned',
            'actor_id' => $owner->id,
        ]);

        // Attempt to provision a second user must fail
        $this->artisan('app:provision-owner', [
            '--name' => 'Second Admin',
            '--email' => 'second@example.com',
            '--password' => 'AnotherStrongPass#2026',
        ])->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }

    public function test_provision_owner_reset_updates_existing_sole_owner(): void
    {
        $this->artisan('app:provision-owner', [
            '--name' => 'Site Owner',
            '--email' => 'owner@example.com',
            '--password' => 'InitialStrongPass#2026',
        ])->assertSuccessful();

        $this->artisan('app:provision-owner', [
            '--name' => 'Updated Owner',
            '--email' => 'owner@example.com',
            '--password' => 'RotatedStrongPass#2026',
            '--reset' => true,
        ])->assertSuccessful();

        $this->assertDatabaseCount('users', 1);
        $owner = User::query()->firstOrFail();
        $this->assertSame('Updated Owner', $owner->name);
        $this->assertTrue(Hash::check('RotatedStrongPass#2026', $owner->password));
        $this->assertSame(2, AuditLog::query()->count());
    }

    public function test_provision_owner_rejects_short_password(): void
    {
        $this->artisan('app:provision-owner', [
            '--name' => 'Site Owner',
            '--email' => 'owner@example.com',
            '--password' => 'short123',
        ])->assertExitCode(2);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_no_public_registration_routes_exist(): void
    {
        $this->postJson('/register', [])->assertNotFound();
        $this->postJson('/api/register', [])->assertNotFound();
        $this->postJson('/api/auth/register', [])->assertNotFound();
    }
}
