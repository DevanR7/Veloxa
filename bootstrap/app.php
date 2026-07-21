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
        
        health: '/up',
        
        // 4. Registrasi Route Tambahan (Admin & Client)
        then: function () {
            // Konfigurasi Route ADMIN — prefix diganti /velx/ untuk keamanan (tidak mudah ditebak)
            Route::middleware(['web', 'sanitize.money']) 
                ->prefix('velx')      
                ->name('admin.')       
                ->group(base_path('routes/admin.php'));

            // Konfigurasi Route CLIENT (Kembalikan seperti semula)
            Route::middleware(['web'])
                ->group(base_path('routes/client.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
        ]);

        // --- TAMBAHKAN BARIS INI UNTUK NGROK / REVERSE PROXY ---
        $middleware->trustProxies(at: '*');
        // --------------------------------------------------------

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

            // Package External
            'sanitize.money' => \App\Http\Middleware\SanitizeMoneyInput::class,
            
            // Stock Freeze
            'stock.freeze' => \App\Http\Middleware\CheckStockFreeze::class,
        ]);

        // B. Exclude CSRF (Pengganti VerifyCsrfToken.php)
        $middleware->validateCsrfTokens(except: [
            'api/midtrans/*',
            '/api/midtrans/*',
            'velx/payment/callback',
        ]);

        // C. Redirect Login (Pengganti Authenticate.php)
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('client') || $request->is('client/*')) {
                return route('client.login');
            }
            if ($request->is('velx') || $request->is('velx/*')) {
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
        
        // Mencegat Error 404 (Not Found) & Model Not Found
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, Request $request) {
            
            // 1. Jika nyasar di area Admin (prefix /velx/)
            if ($request->is('velx') || $request->is('velx/*')) {
                return \Inertia\Inertia::render('Error/Index', ['status' => 404])->toResponse($request)->setStatusCode(404);
            }
            
            // 2. Jika nyasar di area Client
            if ($request->is('client') || $request->is('client/*')) {
                return response()->view('errors.404-client', [], 404);
            }
            
            // 3. Jika nyasar di Web Publik (Luar Admin & Client)
            return response()->view('errors.404-web', [], 404);
        });

        // Mencegat Error 403 (Forbidden / Akses Ditolak)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e, Request $request) {
            if ($request->is('velx') || $request->is('velx/*')) {
                return \Inertia\Inertia::render('Error/Index', ['status' => 403])->toResponse($request)->setStatusCode(403);
            }
            return response()->view('errors.403', [], 403);
        });

        // Mencegat Error 419 (CSRF Token Expired)
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, Request $request) {
            if ($request->is('velx') || $request->is('velx/*')) {
                return \Inertia\Inertia::render('Error/Index', ['status' => 419])->toResponse($request)->setStatusCode(419);
            }
            return response()->view('errors.419', [], 419);
        });

        // Mencegat Error 500 (Internal Server Error)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, Request $request) {
            $code = $e->getStatusCode();
            
            if ($request->is('velx') || $request->is('velx/*')) {
                return \Inertia\Inertia::render('Error/Index', ['status' => $code])->toResponse($request)->setStatusCode($code);
            }

            if ($code === 500 && view()->exists('errors.500')) {
                return response()->view('errors.500', [], 500);
            }
            if ($code === 503 && view()->exists('errors.503')) {
                return response()->view('errors.503', [], 503);
            }
        });

    })->create();
