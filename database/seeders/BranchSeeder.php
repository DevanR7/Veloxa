<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pusat (Headquarter)
        $hq = Branch::create([
            'name' => 'Trois Dinamika Sentosa (HQ)',
            'code' => 'TDS-HQ',
            'is_hq' => true,
            'inventory_source_branch_id' => null, // Pusat adalah sumber mandiri
            'address' => 'Perum Batursari Blok K3 No.16, Demak, Jawa Tengah',
            'phone' => '081-809-550-671',
        ]);

        // 2. Cabang Bergantung Pusat (TDS)
        Branch::create([
            'name' => 'Cabang Jogja (TDS)',
            'code' => 'TDS-JOGJA',
            'is_hq' => false,
            'inventory_source_branch_id' => $hq->id,
            'address' => 'Jl. Malioboro, Yogyakarta',
            'phone' => '081-123-456-789',
        ]);

        // 3. Cabang Mandiri (MAN)
        Branch::create([
            'name' => 'Cabang Surabaya (Mandiri)',
            'code' => 'MAN-SBY',
            'is_hq' => false,
            'inventory_source_branch_id' => null,
            'address' => 'Jl. Tunjungan, Surabaya',
            'phone' => '081-987-654-321',
        ]);
    }
}
