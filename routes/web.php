<?php

use App\Http\Controllers\PortalRouteController;
use App\Http\Controllers\Web\FrontController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

$adminDomain = config('app.admin_domain');
$clientDomain = config('app.client_domain');

if ($adminDomain) {
    Route::domain($adminDomain)->group(function () {
        Route::get('/', [PortalRouteController::class, 'adminDomainHome']);
    });
}

if ($clientDomain) {
    Route::domain($clientDomain)->group(function () {
        Route::get('/', [PortalRouteController::class, 'clientDomainHome']);
    });
}

// Public Web Routes (IndustrialPRO / Trois Dinamika)
Route::get('/', [FrontController::class, 'index'])->name('home');
Route::get('/katalog', [FrontController::class, 'catalog'])->name('catalog');
Route::get('/katalog/{slug}', [FrontController::class, 'productDetail'])->name('product.detail');
Route::get('/profil-perusahaan', [FrontController::class, 'companyProfile'])->name('company.profile');
Route::get('/tentang-kami', [FrontController::class, 'about'])->name('about');
Route::post('/inquiry', [FrontController::class, 'submitInquiry'])->name('inquiry.submit');

Route::get('/dashboard', [PortalRouteController::class, 'dashboard'])
    ->middleware(['auth', 'verified'])->name('dashboard');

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
    Route::get('/error-preview/{code}', [PortalRouteController::class, 'errorPreview']);

    // Route Preview Khusus Pengujian Tampilan Error Inertia Vue SPA (Hanya aktif di environment local)
    Route::get('/inertia-error-preview/{code}', [PortalRouteController::class, 'inertiaErrorPreview']);
}

require __DIR__.'/auth.php';

