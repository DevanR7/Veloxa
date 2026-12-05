<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

uses(TestCase::class);

it('enables Laravel 13 cache serializable_classes protection by default', function () {
    expect(config('cache.serializable_classes'))->toBeFalse();
});

it('round-trips plain array payloads cleanly through file cache under serializable_classes false', function () {
    $store = Cache::store('file');
    $key = 'l13_upgrade_test_permissions_array';
    $payload = [
        'alias' => ['id' => 'a', 'name' => 'b'],
        'permissions' => [
            ['a' => 1, 'b' => 'view-invoices', 'r' => [1, 2]],
        ],
    ];

    $store->put($key, $payload, 60);
    $retrieved = $store->get($key);
    $store->forget($key);

    expect($retrieved)->toBe($payload);
});

it('defines admin_domain and client_domain in config/app.php without direct env() calls in bootstrap or web routes', function () {
    $appConfig = require base_path('config/app.php');
    $bootstrapSource = file_get_contents(base_path('bootstrap/app.php'));
    $webRoutesSource = file_get_contents(base_path('routes/web.php'));

    expect(array_key_exists('admin_domain', $appConfig))->toBeTrue()
        ->and(array_key_exists('client_domain', $appConfig))->toBeTrue()
        ->and($bootstrapSource)->not->toContain("env('ADMIN_DOMAIN')")
        ->and($bootstrapSource)->not->toContain("env('CLIENT_DOMAIN')")
        ->and($webRoutesSource)->not->toContain("env('ADMIN_DOMAIN')")
        ->and($webRoutesSource)->not->toContain("env('CLIENT_DOMAIN')");
});

it('does not append duplicate cookie middleware to the web middleware stack', function () {
    $bootstrapSource = file_get_contents(base_path('bootstrap/app.php'));

    expect($bootstrapSource)->not->toContain('AddQueuedCookiesToResponse::class')
        ->and($bootstrapSource)->not->toContain('EncryptCookies::class');
});

it('blocks arbitrary PHP object deserialization in file cache when serializable_classes is false', function () {
    $store = Cache::store('file');
    $key = 'l13_upgrade_test_object_guard';

    $store->put($key, new \stdClass(), 60);
    $retrieved = $store->get($key);
    $store->forget($key);

    expect($retrieved)->toBeInstanceOf(\__PHP_Incomplete_Class::class);
});

it('keeps Laravel 13 PreventRequestForgery active on web routes while allowing webhook callbacks', function () {
    $webGroup = app('router')->getMiddlewareGroups()['web'] ?? [];
    $csrfMiddleware = app(PreventRequestForgery::class);
    $inExceptArray = new ReflectionMethod($csrfMiddleware, 'inExceptArray');

    $midtransRequest = \Illuminate\Http\Request::create('/api/midtrans/callback', 'POST');
    $kiriminAjaRequest = \Illuminate\Http\Request::create('/api/kiriminaja/callback', 'POST');
    $localeRequest = \Illuminate\Http\Request::create('/locale', 'POST');

    expect($webGroup)->toContain(PreventRequestForgery::class)
        ->and($inExceptArray->invoke($csrfMiddleware, $midtransRequest))->toBeTrue()
        ->and($inExceptArray->invoke($csrfMiddleware, $kiriminAjaRequest))->toBeTrue()
        ->and($inExceptArray->invoke($csrfMiddleware, $localeRequest))->toBeFalse();

    // Midtrans callback must bypass CSRF/PreventRequestForgery and reach controller validation (400/403, not 419)
    $midtransResponse = $this->postJson('/api/midtrans/callback', []);
    expect($midtransResponse->status())->not->toBe(419);
});
