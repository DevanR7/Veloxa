<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Laravel\Socialite\Facades\Socialite;
use Exception;

/**
 * Menangani proses autentikasi (Login/Register) untuk 'admin'
 * menggunakan Google Socialite (OAuth).
 */
class AdminGoogleController extends Controller
{
    /**
     * Mengarahkan (redirect) user ke halaman login Google.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function redirectToGoogle(Request $request): RedirectResponse
    {
        try {
            session()->forget('state');
            session()->forget('code_verifier');

            // Ambil konfigurasi Google dari config/services.php
            $config = config('services.google');
            $google = Socialite::buildProvider(\Laravel\Socialite\Two\GoogleProvider::class, $config);

            if ($request->get('prompt') === 'select_account') {
                $google->with(['prompt' => 'select_account']);
            }

            return $google->redirect();
        } catch (Exception $e) {
            Log::error('Google redirect error (admin)', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->route('admin.login')->with('error', 'Gagal menghubungkan ke Google. Silakan coba lagi.');
        }
    }

    /**
     * Menangani data (callback) yang dikirimkan oleh Google.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function handleGoogleCallback(): RedirectResponse
    {
        try {
            $config = config('services.google');
            $google = Socialite::buildProvider(\Laravel\Socialite\Two\GoogleProvider::class, $config);

            $googleUser = $google->user();

            // Cari user berdasarkan email, TERMASUK yang sudah di soft-delete
            $user = User::where('email', $googleUser->getEmail())
                        ->withTrashed()
                        ->first();

            if (!$user) {
                // Generate username dengan format: nama_kombinasi_angka (menggunakan underscore)
                $baseUsername = Str::slug($googleUser->getName(), '_');
                $username = $baseUsername . '_' . rand(1000, 9999);

                // Pastikan unik
                while (User::where('username', $username)->exists()) {
                    $username = $baseUsername . '_' . rand(1000, 9999);
                }

                $user = User::create([
                    'full_name' => $googleUser->getName(),
                    'username' => $username,
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'password' => bcrypt(Str::random(12)), // Buat password acak
                    'is_approved' => false, // Akun baru harus menunggu persetujuan
                ]);
            } else if (!$user->google_id) {
                // Update google_id if user exists but hasn't linked google
                $user->update(['google_id' => $googleUser->getId()]);
            }

            // Validasi Status Admin
            if ($user->trashed()) {
                return redirect()->route('admin.login')
                    ->with('error', 'Akun Anda telah dinonaktifkan atau dihapus. Silakan hubungi IT Support TDS.');
            }

            if (!$user->is_approved) {
                if ($user->wasRecentlyCreated) {
                     return redirect()->route('admin.login')
                         ->with('error', 'Registrasi berhasil! Akun Anda sedang menunggu persetujuan Admin utama.');
                }
                return redirect()->route('admin.login')
                    ->with('error', 'Akun Anda sedang dalam proses verifikasi persetujuan.');
            }

            // Jika is_locked
            if ($user->is_locked) {
                return redirect()->route('admin.login')
                    ->with('error', 'Akun Anda telah dikunci karena alasan keamanan. Silakan hubungi IT Support.');
            }

            // Login
            Auth::login($user, true);
            
            return redirect()->intended(route('admin.dashboard'))
                ->with('success', "Selamat datang kembali, {$user->full_name}!");

        } catch (Exception $e) {
            Log::error('Google login error (admin)', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->route('admin.login')
                ->with('error', 'Terjadi kesalahan saat login menggunakan Google. Silakan coba lagi.');
        }
    }
}
