<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash; // ✅ ini wajib ditambahkan

class ClientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $clientsData = [
            [
                'client_name'      => 'Toko Besi Maju Mundur',
                'person_in_charge' => 'Pak Eko',
                'address'          => 'Jl. Pahlawan No. 10, Semarang',
                'phone_numbers'    => ['085678901234'],
                'email'            => 'devanramiroputratjen@gmail.com', // Company email
                'password'         => Hash::make('password'), // User password
                'is_approved'      => true,
            ],
            [
                'client_name'      => 'Toko Bangunan Kokoh',
                'person_in_charge' => 'Ibu Wati',
                'address'          => 'Jl. Gajah Mada No. 25, Semarang',
                'phone_numbers'    => ['085712345678'],
                'email'            => 'watikokoh@example.com',
                'password'         => Hash::make('password'),
                'is_approved'      => true,
            ],
            [
                'client_name'      => 'PT. Bangun Jaya Persada',
                'person_in_charge' => 'Bpk. Ahmad Sujatmiko',
                'email'            => 'procurement@bangunjaya.co.id',
                'password'         => Hash::make('password123'),
                'is_approved'      => true,
                'address'          => 'Jl. Gatot Subroto No. 45, Jakarta Selatan',
                'phone_numbers'    => ['085712345678'],
            ],
        ];

        foreach ($clientsData as $data) {
            $client = \App\Models\Client::create([
                'client_name'      => $data['client_name'],
                'person_in_charge' => $data['person_in_charge'],
                'address'          => $data['address'],
                'phone_numbers'    => $data['phone_numbers'],
                'email'            => $data['email'],
                'is_approved'      => $data['is_approved'],
            ]);

            $clientUser = \App\Models\ClientUser::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['person_in_charge'],
                    'password' => $data['password'],
                    'is_locked' => false,
                ]
            );

            $clientUser->clients()->attach($client->client_id, [
                'is_default' => true,
                'role' => 'admin',
            ]);
        }
    }
}
