<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Branch;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $branchHq = Branch::where('code', 'TDS-HQ')->first();
        $branchDjansen = Branch::where('code', 'DJANSEN')->first();
        $branchKelvin = Branch::where('code', 'KELVIN')->first();

        // 1. Support System Users
        $supportAdmin = User::create([
            'full_name'  => 'Support Administrator',
            'username'   => 'administrator',
            'email'      => 'support.admin@example.com',
            'password'   => Hash::make('password'),
            'branch_id'  => null,
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);
        $supportAdmin->assignRole('administrator'); // Dulu superadmin

        $supportExecutive = User::create([
            'full_name'  => 'Support Executive Admin',
            'username'   => 'executive',
            'email'      => 'support.executive@example.com',
            'password'   => Hash::make('password'),
            'branch_id'  => null,
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);
        $supportExecutive->assignRole('executive_admin'); // Dulu admin

        // 2. Global Operations Users
        $gm = User::create([
            'full_name'  => 'General Manager',
            'username'   => 'general_manager',
            'email'      => 'gm@example.com',
            'password'   => Hash::make('password'),
            'branch_id'  => null,
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);
        $gm->assignRole('general_manager');

        $opsManager = User::create([
            'full_name'  => 'Operations Manager',
            'username'   => 'ops_manager',
            'email'      => 'ops@example.com',
            'password'   => Hash::make('password'),
            'branch_id'  => null,
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);
        $opsManager->assignRole('operations_manager');

        // 3. HQ Staff Users
        $financeOp = User::create([
            'full_name'  => 'Finance Operator HQ',
            'username'   => 'finance_hq',
            'email'      => 'finance@example.com',
            'password'   => Hash::make('password'),
            'branch_id'  => $branchHq->id ?? null,
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);
        $financeOp->assignRole('finance_operator');

        $posOp = User::create([
            'full_name'  => 'POS Operator HQ',
            'username'   => 'pos_hq',
            'email'      => 'pos@example.com',
            'password'   => Hash::make('password'),
            'branch_id'  => $branchHq->id ?? null,
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);
        $posOp->assignRole('pos_operator');

        $salesExec = User::create([
            'full_name'  => 'Sales Executive HQ',
            'username'   => 'sales_hq',
            'email'      => 'sales@example.com',
            'password'   => Hash::make('password'),
            'branch_id'  => $branchHq->id ?? null,
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);
        $salesExec->assignRole('sales_executive');

        // 4. Cabang Djansen Users
        if ($branchDjansen) {
            $bmDjansen = User::create([
                'full_name'  => 'Branch Manager Djansen',
                'username'   => 'bm_djansen',
                'email'      => 'bm.djansen@example.com',
                'password'   => Hash::make('password'),
                'branch_id'  => $branchDjansen->id,
                'is_approved' => true,
                'email_verified_at' => now(),
            ]);
            $bmDjansen->assignRole('branch_manager');

            $adminDjansen = User::create([
                'full_name'  => 'Admin Djansen',
                'username'   => 'admin_djansen',
                'email'      => 'admin.djansen@example.com',
                'password'   => Hash::make('password'),
                'branch_id'  => $branchDjansen->id,
                'is_approved' => true,
                'email_verified_at' => now(),
            ]);
            $adminDjansen->assignRole('branch_admin');

            $cashierDjansen = User::create([
                'full_name'  => 'Cashier Djansen',
                'username'   => 'cashier_djansen',
                'email'      => 'cashier.djansen@example.com',
                'password'   => Hash::make('password'),
                'branch_id'  => $branchDjansen->id,
                'is_approved' => true,
                'email_verified_at' => now(),
            ]);
            $cashierDjansen->assignRole('branch_cashier');

            $salesDjansen = User::create([
                'full_name'  => 'Sales Djansen',
                'username'   => 'sales_djansen',
                'email'      => 'sales.djansen@example.com',
                'password'   => Hash::make('password'),
                'branch_id'  => $branchDjansen->id,
                'is_approved' => true,
                'email_verified_at' => now(),
            ]);
            $salesDjansen->assignRole('branch_sales');
        }

        // 5. Cabang Kelvin Users
        if ($branchKelvin) {
            $bmKelvin = User::create([
                'full_name'  => 'Branch Manager Kelvin',
                'username'   => 'bm_kelvin',
                'email'      => 'bm.kelvin@example.com',
                'password'   => Hash::make('password'),
                'branch_id'  => $branchKelvin->id,
                'is_approved' => true,
                'email_verified_at' => now(),
            ]);
            $bmKelvin->assignRole('branch_manager');

            $adminKelvin = User::create([
                'full_name'  => 'Admin Kelvin',
                'username'   => 'admin_kelvin',
                'email'      => 'admin.kelvin@example.com',
                'password'   => Hash::make('password'),
                'branch_id'  => $branchKelvin->id,
                'is_approved' => true,
                'email_verified_at' => now(),
            ]);
            $adminKelvin->assignRole('branch_admin');

            $cashierKelvin = User::create([
                'full_name'  => 'Cashier Kelvin',
                'username'   => 'cashier_kelvin',
                'email'      => 'cashier.kelvin@example.com',
                'password'   => Hash::make('password'),
                'branch_id'  => $branchKelvin->id,
                'is_approved' => true,
                'email_verified_at' => now(),
            ]);
            $cashierKelvin->assignRole('branch_cashier');

            $salesKelvin = User::create([
                'full_name'  => 'Sales Kelvin',
                'username'   => 'sales_kelvin',
                'email'      => 'sales.kelvin@example.com',
                'password'   => Hash::make('password'),
                'branch_id'  => $branchKelvin->id,
                'is_approved' => true,
                'email_verified_at' => now(),
            ]);
            $salesKelvin->assignRole('branch_sales');
        }
    }
}
