<?php

use App\Http\Controllers\Web\FrontController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;

use Inertia\Inertia;

$adminDomain = env('ADMIN_DOMAIN');
$clientDomain = env('CLIENT_DOMAIN');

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

Route::get('/setup-storage', function () {
    \Illuminate\Support\Facades\Artisan::call('storage:link');
    return 'Terowongan Storage Berhasil Dibuat!';
});

Route::post('/locale', [\App\Http\Controllers\LocaleController::class, 'switch'])->name('locale.switch');

require __DIR__.'/auth.php';
