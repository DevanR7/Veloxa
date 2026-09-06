<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class Phase123PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            // Phase 1: Production & BOM
            'view-boms', 'create-boms', 'edit-boms', 'delete-boms', 'request-approval-boms', 'withdraw-approval-boms', 'approve-boms', 'reject-boms', 'toggle-status-boms',
            'view-production-orders', 'create-production-orders', 'edit-production-orders', 'delete-production-orders', 'update-status-production-orders',
            
            // Phase 2: CRM & Commissions
            'view-leads', 'create-leads', 'edit-leads', 'delete-leads', 'update-stage-leads', 'convert-leads',
            'view-sales-commissions', 'mark-paid-sales-commissions',

            // Phase 3: Overtime, Shift, Payroll
            'view-shifts', 'create-shifts', 'edit-shifts', 'delete-shifts',
            'view-overtime-requests', 'create-overtime-requests', 'approve-overtime-requests',
            'view-payroll', 'generate-payroll', 'approve-payroll', 'pay-payroll', 'void-payroll',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Optional: Assign these permissions to Super Admin role if it exists
        $superAdmin = Role::where('name', 'Super Admin')->first();
        if ($superAdmin) {
            $superAdmin->givePermissionTo($permissions);
        }
    }
}
