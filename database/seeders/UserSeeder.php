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
        $branchJogja = Branch::where('code', 'TDS-JOGJA')->first();
        $branchSby = Branch::where('code', 'MAN-SBY')->first();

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

        // 4. Cabang TDS-JOGJA Users
        if ($branchJogja) {
            $bmJogja = User::create([
                'full_name'  => 'Branch Manager Jogja',
                'username'   => 'bm_jogja',
                'email'      => 'bm.jogja@example.com',
                'password'   => Hash::make('password'),
                'branch_id'  => $branchJogja->id,
                'is_approved' => true,
                'email_verified_at' => now(),
            ]);
            $bmJogja->assignRole('branch_manager');

            $adminJogja = User::create([
                'full_name'  => 'Admin Jogja',
                'username'   => 'admin_jogja',
                'email'      => 'admin.jogja@example.com',
                'password'   => Hash::make('password'),
                'branch_id'  => $branchJogja->id,
                'is_approved' => true,
                'email_verified_at' => now(),
            ]);
            $adminJogja->assignRole('branch_admin');

            $cashierJogja = User::create([
                'full_name'  => 'Cashier Jogja',
                'username'   => 'cashier_jogja',
                'email'      => 'cashier.jogja@example.com',
                'password'   => Hash::make('password'),
                'branch_id'  => $branchJogja->id,
                'is_approved' => true,
                'email_verified_at' => now(),
            ]);
            $cashierJogja->assignRole('branch_cashier');

            $salesJogja = User::create([
                'full_name'  => 'Sales Jogja',
                'username'   => 'sales_jogja',
                'email'      => 'sales.jogja@example.com',
                'password'   => Hash::make('password'),
                'branch_id'  => $branchJogja->id,
                'is_approved' => true,
                'email_verified_at' => now(),
            ]);
            $salesJogja->assignRole('branch_sales');
        }

        // 5. Cabang MAN-SBY Users
        if ($branchSby) {
            $bmSby = User::create([
                'full_name'  => 'Branch Manager Surabaya',
                'username'   => 'bm_sby',
                'email'      => 'bm.sby@example.com',
                'password'   => Hash::make('password'),
                'branch_id'  => $branchSby->id,
                'is_approved' => true,
                'email_verified_at' => now(),
            ]);
            $bmSby->assignRole('branch_manager');

            $adminSby = User::create([
                'full_name'  => 'Admin Surabaya',
                'username'   => 'admin_sby',
                'email'      => 'admin.sby@example.com',
                'password'   => Hash::make('password'),
                'branch_id'  => $branchSby->id,
                'is_approved' => true,
                'email_verified_at' => now(),
            ]);
            $adminSby->assignRole('branch_admin');

            $cashierSby = User::create([
                'full_name'  => 'Cashier Surabaya',
                'username'   => 'cashier_sby',
                'email'      => 'cashier.sby@example.com',
                'password'   => Hash::make('password'),
                'branch_id'  => $branchSby->id,
                'is_approved' => true,
                'email_verified_at' => now(),
            ]);
            $cashierSby->assignRole('branch_cashier');

            $salesSby = User::create([
                'full_name'  => 'Sales Surabaya',
                'username'   => 'sales_sby',
                'email'      => 'sales.sby@example.com',
                'password'   => Hash::make('password'),
                'branch_id'  => $branchSby->id,
                'is_approved' => true,
                'email_verified_at' => now(),
            ]);
            $salesSby->assignRole('branch_sales');
        }
    }
}
