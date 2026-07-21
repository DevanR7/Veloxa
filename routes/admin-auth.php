<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Admin\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Admin\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Admin\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Admin\Auth\NewPasswordController;
use App\Http\Controllers\Admin\Auth\PasswordController;
use App\Http\Controllers\Admin\Auth\PasswordResetLinkController;
use App\Http\Controllers\Admin\Auth\RegisteredUserController;
use App\Http\Controllers\Admin\Auth\VerifyOtpController;
use App\Http\Controllers\Admin\Auth\AdminGoogleController;

Route::middleware('guest')->group(function () {

    // === LOGIN GOOGLE ===
    Route::get('auth/google', [AdminGoogleController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('auth/google/callback', [AdminGoogleController::class, 'handleGoogleCallback']);

    $allowRegistration = config('app.allow_registration');
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
            $settingValue = \App\Models\Setting::getValue('allow_admin_registration', null);
            if ($settingValue !== null) {
                $allowRegistration = in_array($settingValue, [true, 'true', '1', 1], true);
            }
        }
    } catch (\Throwable $th) {
        // Fallback to config if DB is not accessible
    }

    if ($allowRegistration) {
        Route::get('register', [RegisteredUserController::class, 'create'])
                    ->name('register');

        Route::post('register', [RegisteredUserController::class, 'store']);
    } else {
        // JALUR JEBAKAN: Saat pendaftaran dimatikan
        // Tetap berikan ->name() agar Vue (Ziggy) tidak crash
        Route::get('register', function() {
            return redirect()->route('admin.login')->with('error', 'Pendaftaran publik saat ini ditutup. Silakan hubungi IT Support TDS.');
        })->name('register');
    }

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
                ->name('login'); // Akan menjadi route('admin.login')

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
                ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
                ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
                ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
                ->name('password.store');
});

Route::get('verify-otp', [VerifyOtpController::class, 'show'])->name('verification.otp');
Route::post('verify-otp', [VerifyOtpController::class, 'verify'])->name('verification.otp.verify');
Route::post('verify-otp/resend', [VerifyOtpController::class, 'resend'])->name('verification.otp.resend');

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
                ->name('verification.notice');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
                ->middleware('throttle:6,1')
                ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
                ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);
    
    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
                ->name('logout');
});