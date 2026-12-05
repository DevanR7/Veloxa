<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\MidtransController;
use App\Http\Controllers\Api\KiriminAjaCallbackController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Webhook untuk Midtrans Callback
Route::post('/midtrans/callback', [MidtransController::class, 'callback'])->name('api.midtrans.callback');

// Webhook untuk KiriminAja Callback
Route::post('/kiriminaja/callback', [KiriminAjaCallbackController::class, 'callback'])->name('api.kiriminaja.callback');
