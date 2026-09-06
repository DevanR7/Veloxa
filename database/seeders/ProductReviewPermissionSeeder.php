<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class ProductReviewPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Clear cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Define permissions
        $permissions = [
            'view-product-reviews',
            'create-product-reviews',
            'edit-product-reviews',
            'delete-product-reviews',
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(['name' => $permission]);
        }

        // 3. Assign full permissions to managerial and admin roles
        $fullRoles = [
            'administrator',
            'executive_admin',
            'general_manager',
            'operations_manager',
            'branch_manager',
            'branch_admin',
        ];

        foreach ($fullRoles as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $role->givePermissionTo($permissions);
            }
        }

        // 4. Assign view permission to frontliner / sales roles
        $viewOnlyRoles = [
            'sales_executive',
            'branch_sales',
            'pos_operator',
            'branch_cashier',
        ];

        foreach ($viewOnlyRoles as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $role->givePermissionTo(['view-product-reviews']);
            }
        }
    }
}
