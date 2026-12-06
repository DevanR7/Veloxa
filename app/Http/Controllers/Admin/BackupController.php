<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;

class BackupController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:manage-backups'),
        ];
    }
    public function index()
    {
        $disk = Storage::disk(config('backup.backup.destination.disks')[0] ?? 'local');
        $backupName = config('backup.backup.name', env('APP_NAME', 'laravel'));
        
        // Cek direktori, kalau belum ada balikin array kosong
        if (!$disk->exists($backupName)) {
            $files = [];
        } else {
            $files = $disk->files($backupName);
        }
        
        $backups = [];

        foreach ($files as $file) {
            if (substr($file, -4) == '.zip') {
                $backups[] = [
                    'file_path' => $file,
                    'file_name' => str_replace($backupName . '/', '', $file),
                    'file_size' => $this->humanFilesize($disk->size($file)),
                    'last_modified' => date("Y-m-d H:i:s", $disk->lastModified($file)),
                ];
            }
        }

        $backups = array_reverse($backups);

        return Inertia::render('Backup/Index', [
            'backups' => $backups
        ]);
    }

    public function create()
    {
        try {
            $exitCode = Artisan::call('backup:run');
            $output = Artisan::output();

            if ($exitCode !== 0) {
                // Return the error with some context for Flyenv/mysqldump users
                return redirect()->back()->with('error', 'Backup gagal (Exit Code: ' . $exitCode . '). Jika mysqldump tidak ditemukan, atur DB_DUMP_BINARY_PATH di file .env Anda.');
            }

            return redirect()->back()->with('success', 'Backup berhasil dibuat.');
        } catch (\Exception $e) {
            $message = \App\Support\SafeErrorMessage::reportAndMessage($e, 'Backup creation failed', 'Gagal membuat backup. Silakan periksa log server.');
            return redirect()->back()->with('error', $message);
        }
    }

    public function download(Request $request)
    {
        $request->validate([
            'file_name' => ['required', 'string', 'regex:/^[A-Za-z0-9._-]+\.zip$/'],
        ]);

        $safeFileName = basename($request->string('file_name')->toString());
        $disk = Storage::disk(config('backup.backup.destination.disks')[0] ?? 'local');
        $backupName = config('backup.backup.name', config('app.name', 'laravel'));
        $file = $backupName . '/' . $safeFileName;

        if ($disk->exists($file)) {
            return $disk->download($file);
        }

        return redirect()->back()->with('error', 'File backup tidak ditemukan.');
    }

    public function delete(Request $request)
    {
        $request->validate([
            'file_name' => ['required', 'string', 'regex:/^[A-Za-z0-9._-]+\.zip$/'],
        ]);

        $safeFileName = basename($request->string('file_name')->toString());
        $disk = Storage::disk(config('backup.backup.destination.disks')[0] ?? 'local');
        $backupName = config('backup.backup.name', config('app.name', 'laravel'));
        $file = $backupName . '/' . $safeFileName;

        if ($disk->exists($file)) {
            $disk->delete($file);
            return redirect()->back()->with('success', 'Backup berhasil dihapus.');
        }

        return redirect()->back()->with('error', 'File backup tidak ditemukan.');
    }

    private function humanFilesize($bytes, $decimals = 2)
    {
        $size = array('B','kB','MB','GB','TB','PB','EB','ZB','YB');
        $factor = floor((strlen($bytes) - 1) / 3);
        if ($factor < 0) return '0 B';
        return sprintf("%.{$decimals}f", $bytes / pow(1024, $factor)) . @$size[$factor];
    }
}
