<?php

use App\Http\Controllers\Web\FrontController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;

use Inertia\Inertia;

$adminDomain = config('app.admin_domain');
$clientDomain = config('app.client_domain');

if ($adminDomain) {
    Route::domain($adminDomain)->group(function () {
        Route::get('/', function () {
            return redirect()->route('admin.login');
        });
    });
}

if ($clientDomain) {
    Route::domain($clientDomain)->group(function () {
        Route::get('/', function () {
            return redirect()->route('client.login');
        });
    });
}

// Public Web Routes (IndustrialPRO / Trois Dinamika)
Route::get('/', [FrontController::class, 'index'])->name('home');
Route::get('/katalog', [FrontController::class, 'catalog'])->name('catalog');
Route::get('/katalog/{slug}', [FrontController::class, 'productDetail'])->name('product.detail');
Route::get('/profil-perusahaan', [FrontController::class, 'companyProfile'])->name('company.profile');
Route::get('/tentang-kami', [FrontController::class, 'about'])->name('about');
Route::post('/inquiry', [FrontController::class, 'submitInquiry'])->name('inquiry.submit');

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::post('/locale', [\App\Http\Controllers\LocaleController::class, 'switch'])->name('locale.switch');

// Route Terotorisasi untuk Dokumen Sensitif (Private Storage)
Route::get('/private-files/{path}', [\App\Http\Controllers\PrivateFileController::class, 'show'])
    ->where('path', '.*')
    ->name('private-files.show');

if (app()->isLocal()) {
    // Route Preview Khusus Pengujian Tampilan Error Blade (Hanya aktif di environment local)
    Route::get('/error-preview/{code}', function ($code) {
        $views = [
            '401' => 'errors.401',
            '403' => 'errors.403',
            '404' => 'errors.404',
            '404-admin' => 'errors.404-admin',
            '404-client' => 'errors.404-client',
            '404-web' => 'errors.404-web',
            '419' => 'errors.419',
            '429' => 'errors.429',
            '500' => 'errors.500',
            '503' => 'errors.503',
        ];

        abort_unless(isset($views[$code]), 404, 'View error tidak ditemukan.');

        return view($views[$code]);
    });

    // Route Preview Khusus Pengujian Tampilan Error Inertia Vue SPA (Hanya aktif di environment local)
    Route::get('/inertia-error-preview/{code}', function ($code) {
        return \Inertia\Inertia::render('Error/Index', ['status' => (int) $code]);
    });
}

require __DIR__.'/auth.php';

