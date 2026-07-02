<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Exception;

class GoogleAuthController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [];
    }

    public function redirectToGoogle(): RedirectResponse
    {
        try {
            return Socialite::driver('google')->redirect();
        } catch (Exception $e) {
            Log::error('Google redirect error', ['message' => $e->getMessage()]);
            return redirect()->route('admin.login')->with('error', 'Gagal menghubungkan ke Google. Silakan coba lagi.');
        }
    }

    public function handleGoogleCallback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
            
            $user = User::where('email', $googleUser->email)->first();

            // ==========================================================
            // 1. PENJAGA UTAMA: Tolak jika email belum didaftarkan Admin
            // (Blok User::create telah dihapus total dari sini)
            // ==========================================================
            if (!$user) {
                return redirect()->route('admin.login')
                    ->with('error', 'Akses ditolak: Alamat email Google ini tidak terdaftar di sistem ERP Trois Dinamika Sentosa. Silakan hubungi Administrator.');
            }

            // 2. PENJAGA KEDUA: Tolak jika akun ditangguhkan (is_approved = false)
            $isAdmin = $user->hasRole(['executive_admin', 'administrator']);
            if (!$user->is_approved && !$isAdmin) {
                return redirect()->route('admin.login')
                    ->with('error', 'Akun Anda ditemukan, namun masih menunggu persetujuan Administrator.');
            }

            // 3. TAUTKAN AKUN & OTOMATIS VERIFIKASI EMAIL
            if (empty($user->google_id)) {
                $user->google_id = $googleUser->id;
                
                // Jika login via Google berhasil, berarti email valid.
                // Otomatis verifikasi emailnya agar staf bisa langsung bekerja.
                if (!$user->hasVerifiedEmail()) {
                    $user->markEmailAsVerified();
                }
                
                $user->avatar_path = $user->avatar_path ?? $googleUser->avatar;
                $user->save();
            }

            // 4. IZINKAN MASUK
            Auth::login($user, true);

            return redirect()->intended(route('admin.dashboard'));

        } catch (Exception $e) {
            Log::error('Google login error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->route('admin.login')
                ->with('error', 'Terjadi kesalahan saat otentikasi dengan Google: ' . $e->getMessage());
        }
    }
}
