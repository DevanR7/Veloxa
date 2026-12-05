<?php

namespace App\Console\Commands;

use App\Support\PrivateStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MigratePrivateStorageFiles extends Command
{
    protected $signature = 'storage:migrate-private {--dry-run : Tampilkan file yang akan dipindahkan tanpa mengubah disk}';

    protected $description = 'Memindahkan file sensitif lama dari disk public ke disk local (storage/app/private)';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $publicDisk = Storage::disk('public');
        $privateDisk = Storage::disk(PrivateStorage::DISK);

        $moved = 0;
        $skipped = 0;

        foreach (PrivateStorage::PRIVATE_DIRECTORIES as $dir) {
            if (!$publicDisk->exists($dir)) {
                continue;
            }

            $files = $publicDisk->allFiles($dir);
            foreach ($files as $file) {
                if ($dryRun) {
                    $this->line("[DRY-RUN] Move: public/{$file} -> local/{$file}");
                    $moved++;
                    continue;
                }

                if (!$privateDisk->exists($file)) {
                    $stream = $publicDisk->readStream($file);
                    if ($stream === false) {
                        $this->warn("Gagal membaca: public/{$file}");
                        $skipped++;
                        continue;
                    }

                    $written = $privateDisk->writeStream($file, $stream);
                    if (is_resource($stream)) {
                        fclose($stream);
                    }

                    if (!$written || !$privateDisk->exists($file)) {
                        $this->warn("Gagal menulis ke disk privat: {$file}");
                        $skipped++;
                        continue;
                    }
                }

                $publicDisk->delete($file);
                $this->info("Moved: {$file}");
                $moved++;
            }
        }

        $prefix = $dryRun ? '[DRY-RUN] ' : '';
        $this->info("{$prefix}Selesai. Dipindahkan: {$moved}, Dilewati: {$skipped}.");

        return self::SUCCESS;
    }
}
