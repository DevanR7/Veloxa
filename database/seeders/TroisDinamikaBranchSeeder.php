<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder untuk setup struktur entitas bisnis Trois Dinamika Sentosa.
 * 
 * Struktur:
 *   - Gudang Utama TDS (is_hq: true) ← Sumber stok fisik semua divisi
 *   - TDS - Divisi Bapak             ← Entitas operasional Bapak
 *   - TDS - Divisi Anak              ← Entitas operasional Anak
 *
 * Cara jalankan: php artisan db:seed --class=TroisDinamikaBranchSeeder
 * AMAN dijalankan berulang kali (menggunakan firstOrCreate).
 */
class TroisDinamikaBranchSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('🏢 Setup Entitas Bisnis Trois Dinamika Sentosa...');

        // Step 1: Buat atau update Gudang Utama (HQ)
        $hq = DB::table('branches')->where('code', 'TDS-HQ')->first();
        
        if (!$hq) {
            $hqId = DB::table('branches')->insertGetId([
                'name'                       => 'Gudang Utama Trois Dinamika',
                'code'                       => 'TDS-HQ',
                'is_hq'                      => true,
                'inventory_source_branch_id' => null,
                'address'                    => null,
                'phone'                      => null,
                'created_at'                 => now(),
                'updated_at'                 => now(),
            ]);
            $this->command->info("  ✅ Gudang Utama dibuat (ID: {$hqId})");
        } else {
            $hqId = $hq->id;
            // Pastikan flagged sebagai HQ
            DB::table('branches')->where('id', $hqId)->update(['is_hq' => true]);
            $this->command->info("  ℹ️  Gudang Utama sudah ada (ID: {$hqId}), dilewati.");
        }

        // Step 2: Buat Divisi Bapak
        $bapak = DB::table('branches')->where('code', 'TDS-BPK')->first();
        if (!$bapak) {
            $bapakId = DB::table('branches')->insertGetId([
                'name'                       => 'TDS - Divisi Bapak',
                'code'                       => 'TDS-BPK',
                'is_hq'                      => false,
                'inventory_source_branch_id' => $hqId, // Ambil stok dari Gudang Utama
                'address'                    => null,
                'phone'                      => null,
                'created_at'                 => now(),
                'updated_at'                 => now(),
            ]);
            $this->command->info("  ✅ Divisi Bapak dibuat (ID: {$bapakId})");
        } else {
            $this->command->info("  ℹ️  Divisi Bapak sudah ada, dilewati.");
        }

        // Step 3: Buat Divisi Anak
        $anak = DB::table('branches')->where('code', 'TDS-ANK')->first();
        if (!$anak) {
            $anakId = DB::table('branches')->insertGetId([
                'name'                       => 'TDS - Divisi Anak',
                'code'                       => 'TDS-ANK',
                'is_hq'                      => false,
                'inventory_source_branch_id' => $hqId, // Ambil stok dari Gudang Utama
                'address'                    => null,
                'phone'                      => null,
                'created_at'                 => now(),
                'updated_at'                 => now(),
            ]);
            $this->command->info("  ✅ Divisi Anak dibuat (ID: {$anakId})");
        } else {
            $this->command->info("  ℹ️  Divisi Anak sudah ada, dilewati.");
        }

        $this->command->newLine();
        $this->command->info('🎉 Setup selesai! Langkah selanjutnya:');
        $this->command->line('   1. Buka menu Manajemen Cabang di Admin');
        $this->command->line('   2. Assign User Bapak ke branch "TDS - Divisi Bapak"');
        $this->command->line('   3. Assign User Anak ke branch "TDS - Divisi Anak"');
        $this->command->line('   4. Super Admin tetap branch_id = NULL (akses global)');
        $this->command->newLine();
        $this->command->warn('⚠️  PENTING: Semua stok fisik tersimpan di Gudang Utama.');
        $this->command->warn('   Kedua divisi berbagi stok gudang yang sama (inventory_source_branch_id).');
    }
}
