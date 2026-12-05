<?php

use Tests\TestCase;

uses(TestCase::class);

it('has no dd() debug calls left in InvoiceController', function () {
    $source = file_get_contents(app_path('Http/Controllers/Admin/InvoiceController.php'));

    expect(preg_match('/\bdd\s*\(/', $source))->toBe(0);
});

it('removes public /setup-storage route and restricts preview/playground debug routes', function () {
    $routes = collect(app('router')->getRoutes()->getRoutes());

    $setupStorage = $routes->first(fn ($route) => $route->uri() === 'setup-storage');
    expect($setupStorage)->toBeNull();

    // Outside local environment (APP_ENV=testing), preview and playground routes must not be exposed publicly
    $this->get('/error-preview/500')->assertStatus(404);
    $this->get('/inertia-error-preview/500')->assertStatus(404);

    // /velx/playground must either be absent outside local or require auth (never 200 for guest)
    $playgroundResponse = $this->get('/velx/playground');
    expect($playgroundResponse->status())->toBeIn([302, 404]);
});

it('rejects unauthenticated KiriminAja webhook callbacks with invalid or missing secret', function () {
    config(['kiriminaja.webhook_secret' => 'test-kiriminaja-secret-123']);

    // No auth header -> 403
    $this->postJson('/api/kiriminaja/callback', [
        'order_id' => 'DO-001',
        'status' => 'delivered',
    ])->assertStatus(403);

    // Wrong secret -> 403
    $this->withHeader('X-Webhook-Secret', 'wrong-secret')
        ->postJson('/api/kiriminaja/callback', [
            'order_id' => 'DO-001',
            'status' => 'delivered',
        ])->assertStatus(403);

    // Valid secret -> passes auth middleware/check and reaches payload validation (400 when identifier missing)
    $this->withHeader('X-Webhook-Secret', 'test-kiriminaja-secret-123')
        ->postJson('/api/kiriminaja/callback', [])
        ->assertStatus(400);

    // Valid HMAC-SHA256 signature -> passes auth check and reaches payload validation (400 when identifier missing)
    $body = json_encode([]);
    $hmac = hash_hmac('sha256', $body, 'test-kiriminaja-secret-123');
    $this->withHeader('X-KiriminAja-Signature', $hmac)
        ->postJson('/api/kiriminaja/callback', [])
        ->assertStatus(400);
});

it('fails closed when KiriminAja webhook secret is not configured', function () {
    config(['kiriminaja.webhook_secret' => null]);

    $this->postJson('/api/kiriminaja/callback', [
        'order_id' => 'DO-001',
        'status' => 'delivered',
    ])->assertStatus(503);
});

it('uses hash_equals for Midtrans signature verification and does not leak raw exception messages in webhook controllers', function () {
    $midtransSource = file_get_contents(app_path('Http/Controllers/Admin/MidtransController.php'));
    $kiriminAjaSource = file_get_contents(app_path('Http/Controllers/Api/KiriminAjaCallbackController.php'));

    expect($midtransSource)->toContain('hash_equals(')
        ->and($midtransSource)->not->toContain("'Gagal menghubungi Midtrans: ' . \$e->getMessage()")
        ->and($kiriminAjaSource)->not->toContain("'Gagal memproses webhook: ' . \$e->getMessage()");
});

it('sanitizes backup file_name in BackupController and does not blindly trust all proxies in bootstrap', function () {
    $backupSource = file_get_contents(app_path('Http/Controllers/Admin/BackupController.php'));
    $bootstrapSource = file_get_contents(base_path('bootstrap/app.php'));
    $appConfig = require base_path('config/app.php');

    expect($backupSource)->toContain('basename(')
        ->and($backupSource)->toContain('.zip')
        ->and(array_key_exists('trusted_proxies', $appConfig))->toBeTrue()
        ->and($bootstrapSource)->not->toContain("trustProxies(at: '*')");
});
