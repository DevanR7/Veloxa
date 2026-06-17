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
        // Pastikan HQ dibuat jika belum ada (Auto-healing)
        $branchHq = Branch::firstOrCreate(
            ['is_hq' => true],
            [
                'name' => 'Trois Dinamika Sentosa', 
                'code' => 'HQ',
                'address' => 'Perum Batursari Blok K3 No.16, Demak',
                'phone' => '081-809-550-671'
            ]
        );

        // 1. Super Admin (GLOBAL / AKSES PENUH)
        // Email dikembalikan ke: troisdinamikasentosa@gmail.com
        // branch_id = null agar memiliki akses "Mata Elang" ke semua data
        $superadmin = User::create([
            'full_name'  => 'Superadmin Global TDS',
            'username'   => 'superadmin',
            'email'      => 'troisdinamikasentosa@gmail.com', // KOREKSI EMAIL
            'password'   => Hash::make('password'),
            'branch_id'  => null, 
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);
        $superadmin->assignRole('superadmin');

        // 2. Admin Operasional Pusat (GLOBAL / AKSES PENUH)
        // branch_id = null agar memiliki akses "Mata Elang" ke semua data
        $adminPusat = User::create([
            'full_name'  => 'Admin Utama Pusat',
            'username'   => 'admin',
            'email'      => 'admin@example.com',
            'password'   => Hash::make('password'),
            'branch_id'  => null, 
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);
        $adminPusat->assignRole('admin');

        // 3. Admin Kantor (LOKAL HQ / OPERATOR KASIR)
        // Ditempatkan sebagai karyawan yang bertugas secara fisik di gedung HQ
        $adminKantor = User::create([
            'full_name'  => 'Staf Admin Kantor',
            'username'   => 'adminkantor',
            'email'      => 'adminkantor@example.com',
            'password'   => Hash::make('password'),
            'branch_id'  => $branchHq->id, // Terikat secara fisik di cabang HQ
            'is_approved' => false,
            'email_verified_at' => now(),
        ]);
        $adminKantor->assignRole('admin_kantor');
    }
}
