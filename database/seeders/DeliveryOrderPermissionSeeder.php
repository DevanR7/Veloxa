<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DeliveryOrderPermissionSeeder extends Seeder {
    public function run() {
        $permissions = [
            'view-delivery-orders', 
            'create-delivery-orders', 
            'edit-delivery-orders', 
            'delete-delivery-orders',
            'request-approval-delivery-orders',
            'cancel-approval-delivery-orders',
            'approve-delivery-orders',
            'process-delivery-orders',
            'cancel-delivery-orders'
        ];
        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        $rolesToGrant = ['administrator', 'executive_admin', 'general_manager', 'operations_manager', 'branch_manager', 'branch_admin'];
        foreach ($rolesToGrant as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $role->givePermissionTo($permissions);
            }
        }
    }
}