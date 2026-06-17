<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Kosongkan tabel sebelum seeding (opsional, agar tidak duplikat jika di-run berkali-kali)
        // DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        // DB::table('categories')->truncate();
        // DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $categories = [
            [
                'name' => 'Kelistrikan & Instalasi',
                'description' => 'Kabel, stop kontak, MCB, saklar, dan perlengkapan instalasi listrik lainnya.',
            ],
            [
                'name' => 'Perangkat Jaringan',
                'description' => 'Router, switch, access point, kabel LAN, server, dan perangkat networking.',
            ],
            [
                'name' => 'Komputer & Periferal',
                'description' => 'PC Desktop, laptop, monitor, keyboard, mouse, printer, dan aksesoris komputer.',
            ],
            [
                'name' => 'Alat Tulis Kantor (ATK)',
                'description' => 'Kertas cetak, pena, map, ordner, tinta printer, dan perlengkapan administrasi kantor.',
            ],
            [
                'name' => 'Furnitur Kantor',
                'description' => 'Meja kerja, kursi ergonomis, lemari arsip, rak besi, dan laci penyimpanan.',
            ],
            [
                'name' => 'Perkakas & Alat Teknik',
                'description' => 'Bor listrik, obeng set, palu, meteran, tang, dan perlengkapan teknisi lainnya.',
            ],
            [
                'name' => 'Perlengkapan Keamanan (CCTV)',
                'description' => 'Kamera CCTV, DVR, NVR, kabel coaxial, dan perlengkapan sistem keamanan.',
            ],
        ];

        $insertData = [];
        
        foreach ($categories as $category) {
            $insertData[] = [
                'name'        => $category['name'],
                'slug'        => Str::slug($category['name']),
                'description' => $category['description'],
                'is_active'   => true,
                'created_at'  => now(), // <--- Spasi sudah dihapus
                'updated_at'  => now(), // <--- Spasi sudah dihapus
            ];
        }

        DB::table('categories')->insert($insertData);
    }
}
