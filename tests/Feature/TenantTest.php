<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantTest extends TestCase
{
    use RefreshDatabase;

    protected Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        // Create a default plan for use in all tests
        $this->plan = Plan::create([
            'name'               => 'Test Plan',
            'price'              => 99.00,
            'duration_in_months' => 12,
            'status'             => true,
        ]);
    }

    public function test_can_create_tenant(): void
    {
        $starts = Carbon::now();
        $ends   = $starts->copy()->addMonths($this->plan->duration_in_months);

        $tenant = Tenant::create([
            'name'                   => 'Test Tenant',
            'domain'                 => 'test.local',
            'status'                 => 'active',
            'plan_id'                => $this->plan->id,
            'subscription_starts_at' => $starts,
            'subscription_ends_at'   => $ends,
        ]);

        $this->assertDatabaseHas('tenants', [
            'name'    => 'Test Tenant',
            'domain'  => 'test.local',
            'plan_id' => $this->plan->id,
        ]);

        $this->assertEquals('active', $tenant->status);
        $this->assertEquals($this->plan->id, $tenant->plan_id);
        $this->assertTrue($tenant->isSubscriptionActive());
    }

    public function test_tenant_has_many_users(): void
    {
        $tenant = Tenant::create([
            'name'    => 'Test Tenant',
            'domain'  => 'test.local',
            'status'  => 'active',
            'plan_id' => $this->plan->id,
        ]);

        $user1 = User::create([
            'name'      => 'User 1',
            'email'     => 'user1@example.com',
            'password'  => bcrypt('password'),
            'tenant_id' => $tenant->id,
            'is_owner'  => true,
        ]);

        $user2 = User::create([
            'name'      => 'User 2',
            'email'     => 'user2@example.com',
            'password'  => bcrypt('password'),
            'tenant_id' => $tenant->id,
            'is_owner'  => false,
        ]);

        $this->assertCount(2, $tenant->users);
        $this->assertTrue($tenant->users->contains($user1));
        $this->assertTrue($tenant->users->contains($user2));
    }

    public function test_can_update_tenant(): void
    {
        $tenant = Tenant::create([
            'name'    => 'Test Tenant',
            'domain'  => 'test.local',
            'status'  => 'active',
            'plan_id' => $this->plan->id,
        ]);

        $tenant->update(['status' => 'suspended']);

        $this->assertEquals('suspended', $tenant->fresh()->status);
    }

    public function test_can_delete_tenant(): void
    {
        $tenant = Tenant::create([
            'name'    => 'Test Tenant',
            'domain'  => 'test.local',
            'status'  => 'active',
            'plan_id' => $this->plan->id,
        ]);

        $tenant->delete();

        $this->assertDatabaseMissing('tenants', [
            'name' => 'Test Tenant',
        ]);
    }

    public function test_subscription_is_active_before_expiry(): void
    {
        $tenant = Tenant::create([
            'name'                   => 'Active Tenant',
            'domain'                 => 'active.local',
            'status'                 => 'active',
            'plan_id'                => $this->plan->id,
            'subscription_starts_at' => Carbon::now()->subMonth(),
            'subscription_ends_at'   => Carbon::now()->addMonths(11),
        ]);

        $this->assertTrue($tenant->isSubscriptionActive());
    }

    public function test_subscription_is_expired_after_end_date(): void
    {
        $tenant = Tenant::create([
            'name'                   => 'Expired Tenant',
            'domain'                 => 'expired.local',
            'status'                 => 'active',
            'plan_id'                => $this->plan->id,
            'subscription_starts_at' => Carbon::now()->subMonths(13),
            'subscription_ends_at'   => Carbon::now()->subMonth(),
        ]);

        $this->assertFalse($tenant->isSubscriptionActive());
    }

    public function test_tenant_belongs_to_plan(): void
    {
        $tenant = Tenant::create([
            'name'    => 'Test Tenant',
            'domain'  => 'plan-test.local',
            'status'  => 'active',
            'plan_id' => $this->plan->id,
        ]);

        $this->assertInstanceOf(Plan::class, $tenant->plan);
        $this->assertEquals('Test Plan', $tenant->plan->name);
    }
}
