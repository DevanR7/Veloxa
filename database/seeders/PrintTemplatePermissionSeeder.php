<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PrintTemplatePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Bersihkan cache Spatie
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Daftar Permission Khusus Print Templates
        $permissions = [
            'view-print-templates',
            'create-print-templates',
            'edit-print-templates',
            'delete-print-templates',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        // 3. Berikan permission ke role administratif
        $rolesToGrant = [
            'administrator', 
            'executive_admin', 
            'general_manager', 
            'operations_manager', 
            'branch_manager', 
            'branch_admin'
        ];

        foreach ($rolesToGrant as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $role->givePermissionTo($permissions);
            }
        }
    }
}
