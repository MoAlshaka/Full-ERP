<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class TenantTestingSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Reset Cached Permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $plan = Plan::firstOrCreate(
            ['name' => 'Pro'],
            [
                'price' => 0,
                'duration_in_months' => 12,
                'status' => true,
            ]
        );

        // 2. Create Tenant A
        $tenantA = Tenant::firstOrCreate(['domain' => 'tenant-a'], [
            'name' => 'Company Alpha',
            'status' => 'active',
            'plan_id' => $plan->id,
        ]);

        // 3. Create Tenant B
        $tenantB = Tenant::firstOrCreate(['domain' => 'tenant-b'], [
            'name' => 'Company Beta',
            'status' => 'active',
            'plan_id' => $plan->id,
        ]);

        // 4. Set Team ID and Create Roles for Tenant A
        setPermissionsTeamId($tenantA->id);
        $roleA = Role::firstOrCreate(['name' => 'super-admin', 'tenant_id' => $tenantA->id, 'guard_name' => 'web']);
        $roleA->syncPermissions(Permission::where('guard_name', 'web')->get());

        $userA = User::updateOrCreate(['email' => 'admin-a@erp.com'], [
            'name' => 'Admin Alpha',
            'password' => Hash::make('password'),
            'tenant_id' => $tenantA->id,
            'is_owner' => 1
        ]);
        $userA->assignRole($roleA);

        // 5. Set Team ID and Create Roles for Tenant B
        setPermissionsTeamId($tenantB->id);
        $roleB = Role::firstOrCreate(['name' => 'super-admin', 'tenant_id' => $tenantB->id, 'guard_name' => 'web']);
        $roleB->syncPermissions(Permission::where('guard_name', 'web')->get());

        $userB = User::updateOrCreate(['email' => 'admin-b@erp.com'], [
            'name' => 'Admin Beta',
            'password' => Hash::make('password'),
            'tenant_id' => $tenantB->id,
            'is_owner' => 1
        ]);
        $userB->assignRole($roleB);
    }
}
