<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CostCenter;

class CostCenterSeeder extends Seeder
{
    public function run(): void
    {
        $costCenters = [
            [
                'code' => 'DIR', 
                'name' => 'Direksi & Manajemen', 
                'description' => 'Pusat biaya untuk keperluan level eksekutif dan manajemen.'
            ],
            [
                'code' => 'HRD', 
                'name' => 'Human Resources & GA', 
                'description' => 'Pusat biaya untuk personalia, rekrutmen, dan kerumahtanggaan.'
            ],
            [
                'code' => 'IT', 
                'name' => 'Information Technology', 
                'description' => 'Pusat biaya untuk infrastruktur, server, dan lisensi software.'
            ],
            [
                'code' => 'OPR', 
                'name' => 'Operasional Lapangan', 
                'description' => 'Pusat biaya untuk kegiatan operasional harian dan logistik.'
            ],
            [
                'code' => 'MKT', 
                'name' => 'Sales & Marketing', 
                'description' => 'Pusat biaya untuk promosi, periklanan, dan entertain klien.'
            ],
        ];

        foreach ($costCenters as $cc) {
            CostCenter::create($cc);
        }
    }
}