<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        // Hanya Buat Kantor Pusat (HQ)
        Branch::create([
            'name' => 'Trois Dinamika Sentosa',
            'code' => 'HQ', // Mudahkan kode menjadi HQ
            'is_hq' => true,
            'inventory_source_branch_id' => null, // Pusat adalah sumber mandiri
            'address' => 'Perum Batursari Blok K3 No.16, Gebangsari, Batursari, Kec. Mranggen, Kabupaten Demak, Jawa Tengah 59567',
            'phone' => '081-809-550-671',
        ]);
    }
}
