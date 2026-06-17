<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = [
            [
                'supplier_name' => 'CV. BUDI LUHUR',
                'person_in_charge' => 'LILY SETIAWATI',
                'phone_numbers' => json_encode(['085866313945']),
                'address' => 'Jl. Magelang - Purworejo, Punduh Sari, Tempurejo, Kec. Tempuran, Kabupaten Magelang, Jawa Tengah 56161',
                'npwp' => '082.174.014.6-524.000',
                'bank_name' => 'BCA',
                'account_number' => '344-970-7070',
            ]
        ];

        foreach ($suppliers as $data) {
            DB::table('suppliers')->updateOrInsert(
                ['supplier_name' => $data['supplier_name']],
                array_merge($data, ['created_at' => now(), 'updated_at' => now()])
            );
        }
    }
}
