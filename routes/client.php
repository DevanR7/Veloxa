<?php

use App\Http\Controllers\Client\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Client\Auth\ClientGoogleController;
use App\Http\Controllers\Client\DashboardController;
use App\Http\Controllers\Client\InvoiceController;
use App\Http\Controllers\Client\ProfileController;
use App\Http\Controllers\Client\SalesPlacedOrderController; 
use App\Http\Controllers\Client\ClientOnlineOrderController; 
use App\Http\Controllers\Client\OrderChangeRequestController;
use App\Http\Controllers\Client\Auth\ForgotPasswordController;
use App\Http\Controllers\Client\Auth\ResetPasswordController;
use App\Http\Controllers\Client\Auth\RegisteredClientController;
use App\Http\Controllers\Client\AnnouncementController;
// Import Controller Pembayaran Client
use App\Http\Controllers\Client\ClientPaymentController; 

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\CheckClientLockStatus;

Route::prefix('client')->name('client.')->group(function () {

    Route::get('/', function () {
        return auth()->guard('client')->check() 
            ? redirect()->route('client.dashboard') 
            : redirect()->route('client.login');
    });
    
    // === LOGIN GOOGLE ===
    Route::get('auth/google', [ClientGoogleController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('auth/google/callback', [ClientGoogleController::class, 'handleGoogleCallback']);

    // === GUEST ROUTES ===
    Route::middleware('guest:client')->group(function () {
        Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
        Route::post('login', [AuthenticatedSessionController::class, 'store']);
        
        Route::get('forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
        Route::post('forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
        Route::get('reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
        Route::post('reset-password', [ResetPasswordController::class, 'reset'])->name('password.update');
        
        $allowClientRegistration = true; // Default true if not set
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
                $settingValue = \App\Models\Setting::getValue('allow_client_registration', null);
                if ($settingValue !== null) {
                    $allowClientRegistration = in_array($settingValue, [true, 'true', '1', 1], true);
                }
            }
        } catch (\Throwable $th) {
            // Fallback
        }

        if ($allowClientRegistration) {
            Route::get('register', [RegisteredClientController::class, 'create'])->name('register');
            Route::post('register', [RegisteredClientController::class, 'store']);
        } else {
            Route::get('register', function() {
                return redirect()->route('client.login')->with('error', 'Pendaftaran klien saat ini ditutup. Silakan hubungi tim kami untuk bantuan.');
            })->name('register');
        }
    });

    // === AUTHENTICATED ROUTES ===
    Route::middleware(['auth:client', CheckClientLockStatus::class, 'client.approved'])
     ->group(function () {
        Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
        
        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
        
        // === MIDTRANS PAYMENT ROUTES (NEW) ===
        // Single Invoice
        Route::post('/invoices/{invoice}/pay-midtrans', [ClientPaymentController::class, 'payMidtrans'])
            ->name('invoices.pay.midtrans');

        Route::post('/invoices/{invoice}/reset-token', [ClientPaymentController::class, 'resetToken'])
            ->name('invoices.reset-token');

        Route::post('/payments/{payment}/cancel', [ClientPaymentController::class, 'cancelManualPayment'])
            ->name('payments.cancel');
        
        // Bulk Payment
        Route::post('/invoices/bulk-pay-midtrans', [ClientPaymentController::class, 'payBulkMidtrans'])
            ->name('invoices.bulkPay.midtrans');

        // === MAIN DASHBOARD & FEATURES ===
        Route::middleware('ensure.client.profile.complete')->group(function() {
            Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
            
            // Invoices
            Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
            
            Route::get('invoices/bulk-pay', [InvoiceController::class, 'showBulkPay']) 
                ->name('invoices.bulkPay.create'); 
            
            // Manual Transfer Proof Upload
            Route::post('invoices/bulk-pay-manual', [InvoiceController::class, 'storeBulkProof'])
                ->name('invoices.bulkPay.storeManual'); 
            
            Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
            Route::post('invoices/{invoice}/upload-proof', [InvoiceController::class, 'uploadProof'])->name('invoices.uploadProof');

            Route::get('bulk-payments', [ClientPaymentController::class, 'bulkIndex'])->name('bulk-payments.index');
            Route::get('bulk-payments/{bulkPayment}', [ClientPaymentController::class, 'bulkShow'])->name('bulk-payments.show');
            
            // Client Orders
            Route::prefix('client-orders')->name('client-orders.')->group(function() {
                Route::get('/', [ClientOnlineOrderController::class, 'index'])->name('index'); 
                Route::get('/create', [ClientOnlineOrderController::class, 'create'])->name('create'); 
                Route::post('/', [ClientOnlineOrderController::class, 'store'])->name('store'); 
                Route::get('/{order}', [ClientOnlineOrderController::class, 'show'])->name('show'); 
                Route::post('/{order}', [ClientOnlineOrderController::class, 'submit'])->name('submit');
                Route::get('/{order}/edit', [ClientOnlineOrderController::class, 'edit'])->name('edit');
                Route::put('/{order}', [ClientOnlineOrderController::class, 'update'])->name('update');
                Route::delete('/{order}', [ClientOnlineOrderController::class, 'destroy'])->name('destroy');
                Route::get('/{order}/request-change', [OrderChangeRequestController::class, 'create'])->name('requestChange.create'); 
                Route::post('/{order}/request-change', [OrderChangeRequestController::class, 'store'])->name('requestChange.store'); 
            });

            // Sales Placed Orders
            Route::prefix('sales-orders')->name('sales-orders.')->group(function() {
                Route::get('/', [SalesPlacedOrderController::class, 'index'])->name('index'); 
                Route::get('/{order}', [SalesPlacedOrderController::class, 'show'])->name('show'); 
                
                Route::get('/{order}/request-change', [OrderChangeRequestController::class, 'create'])->name('requestChange.create'); 
                Route::post('/{order}/request-change', [OrderChangeRequestController::class, 'store'])->name('requestChange.store'); 
            });
        });
        
        Route::get('/api/my-announcements', [AnnouncementController::class, 'index'])->name('api.announcements');
    });

    /*Route::fallback(function () {
        // Jika user mengetik URL ngawur (misal: /client/asdfgh)
        if (auth()->guard('client')->check()) {
            // Jika sudah login, kembalikan ke dashboard dengan pesan error (opsional)
            return redirect()->route('client.dashboard')->with('error', 'Halaman yang Anda cari tidak ditemukan.');
        }
        // Jika belum login, lempar ke login
        return redirect()->route('client.login');
    });*/
    
});
