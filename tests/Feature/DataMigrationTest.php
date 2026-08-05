<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Tenant;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DataMigrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that authenticated tenant users can download CSV exports and templates successfully.
     */
    public function test_migration_exports_and_templates()
    {
        // 1. Create a dummy tenant
        $tenant = Tenant::create([
            'name' => 'Test Tenant',
            'domain' => 'test',
            'status' => 'active',
            'plan' => 'enterprise'
        ]);

        // 2. Set permission team
        setPermissionsTeamId($tenant->id);

        // 3. Create permissions
        $permissions = [
            'view inventory',
            'manage products',
            'view sales',
            'manage customers'
        ];
        foreach ($permissions as $perm) {
            Permission::firstOrCreate([
                'name' => $perm,
                'guard_name' => 'web',
                'team_id' => $tenant->id,
            ]);
        }

        // 4. Create role and assign permissions
        $role = Role::firstOrCreate(['name' => 'super-admin', 'tenant_id' => $tenant->id, 'guard_name' => 'web']);
        $role->syncPermissions($permissions);

        // 5. Create user
        $user = User::create([
            'name' => 'Tenant Super Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'tenant_id' => $tenant->id,
        ]);
        $user->assignRole($role);
        Auth::login($user);
        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);

        // 6. Test Products Export
        $response = $this->actingAs($user, 'web')
            ->withSession(['locale' => app()->getLocale()])
            ->get(route('tenant.products.export'));

        $response->assertStatus(200);
        $this->assertTrue(
            str_contains($response->headers->get('Content-Disposition'), 'attachment')
        );

        // 7. Test Products Template Download
        $templateResponse = $this->actingAs($user, 'web')
            ->withSession(['locale' => app()->getLocale()])
            ->get(route('tenant.products.import.template'));
        $templateResponse->assertStatus(200);

        // 8. Test Customers Export
        $customerExportResponse = $this->actingAs($user, 'web')
            ->withSession(['locale' => app()->getLocale()])
            ->get(route('tenant.customers.export'));

        $customerExportResponse->assertStatus(200);
        $this->assertTrue(
            str_contains($customerExportResponse->headers->get('Content-Disposition'), 'attachment')
        );

        // 9. Test Customers Template Download
        $customerTemplateResponse = $this->actingAs($user, 'web')
            ->withSession(['locale' => app()->getLocale()])
            ->get(route('tenant.customers.import.template'));

        $customerTemplateResponse->assertStatus(200);
    }
}
