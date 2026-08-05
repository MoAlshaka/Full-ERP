<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    protected $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Test Tenant',
            'domain' => 'test.local',
            'status' => 'active',
            'plan' => 'premium',
        ]);
    }

    public function test_can_create_user(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'tenant_id' => $this->tenant->id,
            'is_owner' => false,
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'tenant_id' => $this->tenant->id,
        ]);

        $this->assertEquals('Test User', $user->name);
        $this->assertFalse($user->is_owner);
    }

    public function test_user_belongs_to_tenant(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'tenant_id' => $this->tenant->id,
            'is_owner' => false,
        ]);

        $this->assertInstanceOf(Tenant::class, $user->tenant);
        $this->assertEquals($this->tenant->id, $user->tenant->id);
    }

    public function test_can_check_if_user_is_owner(): void
    {
        $owner = User::create([
            'name' => 'Owner User',
            'email' => 'owner@example.com',
            'password' => bcrypt('password'),
            'tenant_id' => $this->tenant->id,
            'is_owner' => true,
        ]);

        $regularUser = User::create([
            'name' => 'Regular User',
            'email' => 'regular@example.com',
            'password' => bcrypt('password'),
            'tenant_id' => $this->tenant->id,
            'is_owner' => false,
        ]);

        $this->assertTrue($owner->isOwner());
        $this->assertFalse($regularUser->isOwner());
    }

    public function test_can_update_user(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'tenant_id' => $this->tenant->id,
            'is_owner' => false,
        ]);

        $user->update([
            'name' => 'Updated User',
            'is_owner' => true,
        ]);

        $this->assertEquals('Updated User', $user->fresh()->name);
        $this->assertTrue($user->fresh()->is_owner);
    }

    public function test_can_delete_user(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'tenant_id' => $this->tenant->id,
            'is_owner' => false,
        ]);

        $user->delete();

        $this->assertDatabaseMissing('users', [
            'email' => 'test@example.com',
        ]);
    }
}
