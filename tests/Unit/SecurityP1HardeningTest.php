<?php

use App\Support\SafeErrorMessage;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class);

it('masks SQL, PDO, PHP runtime, and filesystem path leaks while preserving clean business messages', function () {
    $sqlEx = new QueryException(
        'mysql',
        'select * from users where id = ?',
        [1],
        new \PDOException('SQLSTATE[42S02]: Base table or view not found: 1146 Table tds.users does not exist')
    );

    expect(SafeErrorMessage::fromException($sqlEx, 'Gagal menyimpan data.'))
        ->toBe('Gagal menyimpan data.');

    $pathLeak = new \RuntimeException('file_get_contents(D:\0_Project\Trois-Dinamika-Sentosa\.env): failed to open stream: Permission denied');
    expect(SafeErrorMessage::fromException($pathLeak, 'Gagal membaca berkas.'))
        ->toBe('Gagal membaca berkas.');

    $curlLeak = new \Exception('cURL error 28: Connection timed out after 30001 milliseconds to https://api.midtrans.com');
    expect(SafeErrorMessage::fromException($curlLeak, 'Gagal menghubungi layanan pembayaran.'))
        ->toBe('Gagal menghubungi layanan pembayaran.');

    // Clean business/domain error messages remain visible to users
    $businessEx = new \Exception('Stok produk tidak mencukupi untuk diproses.');
    expect(SafeErrorMessage::fromException($businessEx, 'Gagal memproses.'))
        ->toBe('Stok produk tidak mencukupi untuk diproses.');

    // Sanitizes prefixed strings (e.g. from legacy controllers doing 'Gagal: ' . $e->getMessage())
    expect(SafeErrorMessage::sanitizeText('Gagal menyimpan: SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry'))
        ->toBe(SafeErrorMessage::DEFAULT_MESSAGE);

    expect(SafeErrorMessage::sanitizeText('Hanya dokumen Draft yang bisa diubah.'))
        ->toBe('Hanya dokumen Draft yang bisa diubah.');
});

it('removes stack trace responses from Chat controllers and sanitizes JSON and flash error responses globally', function () {
    $adminChat = file_get_contents(app_path('Http/Controllers/Admin/ChatController.php'));
    $clientChat = file_get_contents(app_path('Http/Controllers/Client/ChatController.php'));
    $clientPayment = file_get_contents(app_path('Http/Controllers/Client/ClientPaymentController.php'));
    $bulkPayment = file_get_contents(app_path('Http/Controllers/Admin/BulkInvoicePaymentController.php'));
    $backupCtrl = file_get_contents(app_path('Http/Controllers/Admin/BackupController.php'));

    expect($adminChat)->not->toContain("getTraceAsString()")
        ->and($clientChat)->not->toContain("getTraceAsString()")
        ->and($clientPayment)->not->toContain("'Gagal memproses pembayaran: ' . \$e->getMessage()")
        ->and($bulkPayment)->not->toContain("'Gateway Error: ' . \$e->getMessage()")
        ->and($backupCtrl)->not->toContain("'Gagal membuat backup: ' . \$e->getMessage()");

    // Verify global middleware sanitizes technical leaks in error JSON payloads and strips trace keys
    $middleware = new \App\Http\Middleware\SanitizeErrorResponses();
    $request = \Illuminate\Http\Request::create('/api/test', 'POST');

    $leakingResponse = response()->json([
        'status' => 'error',
        'message' => 'Gagal menyimpan: SQLSTATE[42S22]: Column not found: 1054 Unknown column secret_key',
        'trace' => '#0 /var/www/app/Http/Controllers/Foo.php(42)',
    ], 500);

    $sanitized = $middleware->handle($request, fn () => $leakingResponse);
    $payload = $sanitized->getData(true);

    expect($payload['message'])->toBe(SafeErrorMessage::DEFAULT_MESSAGE)
        ->and(array_key_exists('trace', $payload))->toBeFalse();
});

it('fails security:check-production when production settings are insecure and passes when hardened', function () {
    Storage::fake('public');

    // Insecure configuration (testing/local defaults)
    config([
        'app.env' => 'local',
        'app.debug' => true,
        'session.encrypt' => false,
        'session.secure' => false,
        'filesystems.default' => 'public',
        'cache.serializable_classes' => true,
        'backup.backup.password' => null,
        'kiriminaja.webhook_secret' => null,
        'app.trusted_proxies' => '*',
    ]);

    $this->artisan('security:check-production')->assertFailed();

    // Hardened production configuration
    config([
        'app.env' => 'production',
        'app.debug' => false,
        'session.encrypt' => true,
        'session.secure' => true,
        'filesystems.default' => 'local',
        'cache.serializable_classes' => false,
        'backup.backup.password' => 'strong-archive-pass',
        'kiriminaja.webhook_secret' => 'strong-webhook-secret',
        'app.trusted_proxies' => '10.0.0.1',
        'logging.channels.single.level' => 'warning',
    ]);

    $this->artisan('security:check-production')->assertSuccessful();
});
