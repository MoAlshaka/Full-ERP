<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Create Global System Administrator in Admins table First
        $globalAdmin = \App\Models\Admin::create([
            'name' => 'Global System Admin',
            'email' => 'system@erp.com',
            'password' => Hash::make('password'),
        ]);

        // 2. Create a Default Tenant (Created by Admins logically)
        $tenant = \App\Models\Tenant::create([
            'name' => 'Main Company',
            'domain' => 'main',
            'status' => 'active',
            'plan' => 'enterprise'
        ]);

        // 3. Set the global Spatie Team ID to this Tenant
        setPermissionsTeamId($tenant->id);

        // 4. Define All Permissions (Action Module)
        $permissions = [
            // User & Role Management
            'view users', 'create users', 'edit users', 'delete users',
            'view roles', 'create roles', 'edit roles', 'delete roles',
            
            // Inventory
            'view inventory', 'manage products', 'manage categories', 'manage brands', 
            'manage warehouses', 'adjust stock', 'transfer stock', 'audit stock',
            
            // Sales & Purchases
            'view sales', 'create sale', 'delete sale', 'view sales returns',
            'view purchases', 'create purchase', 'manage suppliers', 'manage customers',
            'manage pos',
            
            // CRM
            'view leads', 'manage leads', 'view pipeline', 'manage deals',
            
            // Accounting
            'view coa', 'view ledger', 'view reports', 'create voucher', 'create transfer',
            
            // HR
            'view employees', 'manage employees', 'manage departments', 'manage attendance', 'manage payroll',
            
            // MRP
            'view boms', 'manage boms', 'view production', 'manage production',
            
            // Settings
            'manage settings'
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // 5. Create Tenant-Specific Roles and assign permissions
        $role1 = Role::firstOrCreate(['name' => 'super-admin', 'tenant_id' => $tenant->id, 'guard_name' => 'web']);
        $role1->syncPermissions(Permission::where('guard_name', 'web')->get()); // ALL permissions for super-admin

        $role2 = Role::firstOrCreate(['name' => 'accountant', 'tenant_id' => $tenant->id, 'guard_name' => 'web']);
        $role2->syncPermissions([
            'view coa', 'view ledger', 'view reports', 'create voucher', 'view sales', 'view purchases'
        ]);

        $role3 = Role::firstOrCreate(['name' => 'salesman', 'tenant_id' => $tenant->id, 'guard_name' => 'web']);
        $role3->syncPermissions([
            'view sales', 'create sale', 'manage pos', 'view inventory', 'manage customers'
        ]);

        // 6. Create default Tenant users and assign their Tenant and Roles (At the end)
        $user = User::firstOrCreate(
            ['email' => 'admin@erp.com'],
            [
                'name' => 'Tenant Super Admin',
                'password' => Hash::make('password'),
                'tenant_id' => $tenant->id,
            ]
        );
        $user->assignRole($role1);

        $adminUser = User::firstOrCreate(
            ['email' => 'manager@erp.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
                'tenant_id' => $tenant->id,
            ]
        );
        $adminUser->assignRole($role2);

        $employee = User::firstOrCreate(
            ['email' => 'employee@erp.com'],
            [
                'name' => 'Regular Employee',
                'password' => Hash::make('password'),
                'tenant_id' => $tenant->id,
            ]
        );
        $employee->assignRole($role3);
    }
}
