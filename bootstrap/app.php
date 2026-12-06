<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // 1. Route PUBLIC (Wajib ada file routes/web.php, jangan dihapus/rename)
        web: __DIR__.'/../routes/web.php',

        // 2. Route API
        api: __DIR__.'/../routes/api.php',

        // 3. Route Console (Artisan commands)
        commands: __DIR__.'/../routes/console.php',
        
        // 4. Route Channels (Broadcasting)
        channels: __DIR__.'/../routes/channels.php',
        
        health: '/up',
        
        // 4. Registrasi Route Tambahan (Admin & Client)
        then: function () {
            $adminDomain = config('app.admin_domain');
            $clientDomain = config('app.client_domain');

            // Konfigurasi Route ADMIN — prefix diganti /velx/ untuk keamanan (tidak mudah ditebak)
            $adminRoute = Route::middleware(['web', 'sanitize.money']) 
                ->prefix('velx')      
                ->name('admin.');
            
            if ($adminDomain) {
                $adminRoute->domain($adminDomain);
            }
            
            $adminRoute->group(base_path('routes/admin.php'));

            // Konfigurasi Route CLIENT (Kembalikan seperti semula)
            $clientRoute = Route::middleware(['web']);

            if ($clientDomain) {
                $clientRoute->domain($clientDomain);
            }

            $clientRoute->group(base_path('routes/client.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\SanitizeErrorResponses::class,
        ]);

        $middleware->api(append: [
            \App\Http\Middleware\SanitizeErrorResponses::class,
        ]);

        // Trusted Proxies dikonfigurasi via AppServiceProvider::boot() dari config('app.trusted_proxies')

        // A. Alias Middleware (Pengganti $middlewareAliases di Kernel.php lama)
        $middleware->alias([
            // Spatie Permission
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,

            // Custom Middleware Anda 
            // (PASTIKAN file-file ini sudah ada di app/Http/Middleware/)
            'client.approved' => \App\Http\Middleware\CheckClientApprovedStatus::class,
            'CheckClientLockStatus' => \App\Http\Middleware\CheckClientLockStatus::class,
            'ensure.client.profile.complete' => \App\Http\Middleware\EnsureClientProfileIsComplete::class,
            'client.active' => \App\Http\Middleware\EnsureActiveClientSelected::class,

            // Package External
            'sanitize.money' => \App\Http\Middleware\SanitizeMoneyInput::class,
            
            // Stock Freeze
            'stock.freeze' => \App\Http\Middleware\CheckStockFreeze::class,
        ]);

        // B. Exclude CSRF (Pengganti VerifyCsrfToken.php)
        $middleware->validateCsrfTokens(except: [
            'api/midtrans/*',
            '/api/midtrans/*',
            'api/kiriminaja/*',
            '/api/kiriminaja/*',
            'velx/payment/callback',
            'velx/print-templates/preview*',
            'print-templates/preview*',
        ]);

        // C. Redirect Login (Pengganti Authenticate.php)
        $middleware->redirectGuestsTo(function (Request $request) {
            $host = $request->getHost();
            $clientDomain = config('app.client_domain');
            $adminDomain = config('app.admin_domain');

            $isClient = $request->is('client') || $request->is('client/*') 
                || ($clientDomain && $host === $clientDomain) 
                || str_starts_with($host, 'client.');

            $isAdmin = $request->is('velx') || $request->is('velx/*') 
                || ($adminDomain && $host === $adminDomain) 
                || str_starts_with($host, 'admin.');

            if ($isClient) {
                return route('client.login');
            }
            if ($isAdmin) {
                return route('admin.login');
            }
            
            // Biarkan tamu public website tidak di-redirect
            return null; 
        });

        // D. Redirect Dashboard (Pengganti RedirectIfAuthenticated.php)
        // Jika user SUDAH login tapi coba akses halaman login lagi, lempar ke mana?
        $middleware->redirectUsersTo(function (Request $request) {
            if (auth()->guard('client')->check()) {
                return route('client.dashboard');
            }
            // Default ke admin dashboard
            return route('admin.dashboard');
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Helper deteksi konteks portal vs web
        $checkContext = function (Request $request) {
            $host = $request->getHost();
            $clientDomain = config('app.client_domain');
            $adminDomain = config('app.admin_domain');

            $isClient = $request->is('client') || $request->is('client/*') 
                || ($clientDomain && $host === $clientDomain) 
                || str_starts_with($host, 'client.');

            $isAdmin = $request->is('velx') || $request->is('velx/*') 
                || ($adminDomain && $host === $adminDomain) 
                || str_starts_with($host, 'admin.');

            return ['isClient' => $isClient, 'isAdmin' => $isAdmin, 'isPortal' => ($isClient || $isAdmin)];
        };
        
        // Mencegat Error 404 (Not Found) & Model Not Found
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, Request $request) use ($checkContext) {
            if ($request->header('X-Inertia')) {
                return \Inertia\Inertia::render('Error/Index', ['status' => 404])->toResponse($request)->setStatusCode(404);
            }

            $ctx = $checkContext($request);
            if ($ctx['isClient'] && view()->exists('errors.404-client')) {
                return response()->view('errors.404-client', [], 404);
            }
            if ($ctx['isAdmin'] && view()->exists('errors.404-admin')) {
                return response()->view('errors.404-admin', [], 404);
            }
            if (view()->exists('errors.404-web')) {
                return response()->view('errors.404-web', [], 404);
            }
            return response()->view('errors.404', [], 404);
        });

        // Mencegat Error 403 (Forbidden / Akses Ditolak)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e, Request $request) {
            if ($request->header('X-Inertia')) {
                return \Inertia\Inertia::render('Error/Index', ['status' => 403])->toResponse($request)->setStatusCode(403);
            }
            return response()->view('errors.403', [], 403);
        });

        // Mencegat Error 419 (CSRF Token Expired)
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, Request $request) {
            $host = $request->getHost();
            $clientDomain = config('app.client_domain');
            $isClient = $request->is('client') || $request->is('client/*') || ($clientDomain && $host === $clientDomain) || str_starts_with($host, 'client.');
            $loginRoute = $isClient ? 'client.login' : 'admin.login';

            // Jika terjadi pada route auth / login atau request via Inertia, refresh ke route login dengan CSRF token segar
            if ($request->header('X-Inertia')) {
                return \Inertia\Inertia::location(route($loginRoute));
            }

            if ($request->is('velx/login') || $request->is('client/login') || $request->is('login') || $request->is('*/login')) {
                return redirect()->route($loginRoute)->with('error', 'Sesi formulir telah diperbarui. Silakan masukkan kembali kredensial Anda.');
            }

            return response()->view('errors.419', [], 419);
        });

        // Mencegat Error Server & Status Lainnya
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, Request $request) {
            $code = $e->getStatusCode();

            // Mencegat 419 (CSRF Mismatch / Sesi Kedaluwarsa)
            if ($code === 419) {
                $host = $request->getHost();
                $clientDomain = config('app.client_domain');
                $isClient = $request->is('client') || $request->is('client/*') || ($clientDomain && $host === $clientDomain) || str_starts_with($host, 'client.');
                $loginRoute = $isClient ? 'client.login' : 'admin.login';

                if ($request->header('X-Inertia')) {
                    return \Inertia\Inertia::location(route($loginRoute));
                }
                return redirect()->route($loginRoute)->with('error', 'Sesi formulir telah kedaluwarsa. Silakan login kembali.');
            }

            if ($request->header('X-Inertia')) {
                return \Inertia\Inertia::render('Error/Index', ['status' => $code])->toResponse($request)->setStatusCode($code);
            }

            if ($code === 500 && view()->exists('errors.500')) {
                return response()->view('errors.500', [], 500);
            }
            if ($code === 503 && view()->exists('errors.503')) {
                return response()->view('errors.503', [], 503);
            }
            if ($code === 429 && view()->exists('errors.429')) {
                return response()->view('errors.429', [], 429);
            }
            if ($code === 401 && view()->exists('errors.401')) {
                return response()->view('errors.401', [], 401);
            }
        });

    })->create();
