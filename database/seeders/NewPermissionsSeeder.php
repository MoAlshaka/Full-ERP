<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class NewPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // New permissions for Fixed Assets
        $fixedAssetPermissions = [
            'view fixed assets',
            'create fixed assets',
            'edit fixed assets',
            'delete fixed assets',
        ];

        // New permissions for Recurring Invoices
        $recurringInvoicePermissions = [
            'view recurring invoices',
            'create recurring invoices',
            'edit recurring invoices',
            'delete recurring invoices',
        ];

        // Create all new permissions
        foreach (array_merge($fixedAssetPermissions, $recurringInvoicePermissions) as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Assign new permissions to super-admin role
        $superAdmin = Role::where('name', 'super-admin')->first();
        if ($superAdmin) {
            $superAdmin->syncPermissions(Permission::where('guard_name', 'web')->get());
        }

        $this->command->info('New permissions seeded successfully.');
    }
}
