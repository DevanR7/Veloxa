<?php

namespace App\Console\Commands;

use App\Support\PrivateStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class SecurityCheckProduction extends Command
{
    protected $signature = 'security:check-production';

    protected $description = 'Memeriksa kesiapan konfigurasi keamanan aplikasi untuk environment production';

    public function handle(): int
    {
        $unmigratedCount = 0;
        $publicDisk = Storage::disk('public');
        foreach (PrivateStorage::PRIVATE_DIRECTORIES as $dir) {
            if ($publicDisk->exists($dir)) {
                $unmigratedCount += count($publicDisk->allFiles($dir));
            }
        }

        $logLevel = strtolower((string) config('logging.channels.single.level', config('logging.channels.daily.level', 'debug')));
        $trustedProxies = config('app.trusted_proxies');

        $checks = [
            [
                'Item' => 'APP_ENV=production',
                'Status' => config('app.env') === 'production' ? 'PASS' : 'FAIL',
                'Detail' => 'Current: ' . (string) config('app.env'),
            ],
            [
                'Item' => 'APP_DEBUG=false',
                'Status' => config('app.debug') === false ? 'PASS' : 'FAIL',
                'Detail' => 'Current: ' . (config('app.debug') ? 'true' : 'false'),
            ],
            [
                'Item' => 'SESSION_ENCRYPT=true',
                'Status' => config('session.encrypt') === true ? 'PASS' : 'FAIL',
                'Detail' => 'Current: ' . (config('session.encrypt') ? 'true' : 'false'),
            ],
            [
                'Item' => 'SESSION_SECURE_COOKIE=true',
                'Status' => config('session.secure') === true ? 'PASS' : 'FAIL',
                'Detail' => 'Current: ' . var_export(config('session.secure'), true),
            ],
            [
                'Item' => 'FILESYSTEM_DISK != public',
                'Status' => config('filesystems.default') !== 'public' ? 'PASS' : 'FAIL',
                'Detail' => 'Current: ' . (string) config('filesystems.default'),
            ],
            [
                'Item' => 'cache.serializable_classes=false',
                'Status' => config('cache.serializable_classes') === false ? 'PASS' : 'FAIL',
                'Detail' => 'Current: ' . var_export(config('cache.serializable_classes'), true),
            ],
            [
                'Item' => 'BACKUP_ARCHIVE_PASSWORD set',
                'Status' => is_string(config('backup.backup.password')) && config('backup.backup.password') !== '' ? 'PASS' : 'FAIL',
                'Detail' => is_string(config('backup.backup.password')) && config('backup.backup.password') !== '' ? 'Configured' : 'Empty (backup zip unencrypted)',
            ],
            [
                'Item' => 'KIRIMINAJA_WEBHOOK_SECRET set',
                'Status' => is_string(config('kiriminaja.webhook_secret')) && config('kiriminaja.webhook_secret') !== '' ? 'PASS' : 'FAIL',
                'Detail' => is_string(config('kiriminaja.webhook_secret')) && config('kiriminaja.webhook_secret') !== '' ? 'Configured' : 'Empty (webhook fail-closed 503)',
            ],
            [
                'Item' => 'TRUSTED_PROXIES != *',
                'Status' => $trustedProxies !== '*' ? 'PASS' : 'FAIL',
                'Detail' => 'Current: ' . ($trustedProxies ?: '(none)'),
            ],
            [
                'Item' => 'LOG_LEVEL != debug',
                'Status' => $logLevel !== 'debug' ? 'PASS' : 'FAIL',
                'Detail' => 'Current: ' . $logLevel,
            ],
            [
                'Item' => 'No private files left in public disk',
                'Status' => $unmigratedCount === 0 ? 'PASS' : 'FAIL',
                'Detail' => $unmigratedCount === 0 ? 'Clean (0 files)' : "{$unmigratedCount} files (run: php artisan storage:migrate-private)",
            ],
        ];

        $this->table(['Check', 'Status', 'Detail'], $checks);

        $failed = collect($checks)->where('Status', 'FAIL')->count();

        if ($failed > 0) {
            $this->error("Production security check FAILED ({$failed} issue(s) found).");
            return self::FAILURE;
        }

        $this->info('All production security checks PASSED.');
        return self::SUCCESS;
    }
}
