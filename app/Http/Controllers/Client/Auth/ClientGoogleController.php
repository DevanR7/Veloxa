<?php

namespace App\Http\Controllers\Client\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Laravel\Socialite\Facades\Socialite;
use Exception;

/**
 * Menangani proses autentikasi (Login/Register) untuk 'client'
 * menggunakan Google Socialite (OAuth).
 */
class ClientGoogleController extends Controller
{
    /**
     * Mengarahkan (redirect) user ke halaman login Google.
     */
    public function redirectToGoogle(Request $request): RedirectResponse
    {
        try {
            session()->forget('state');
            session()->forget('code_verifier');

            $config = config('services.google_client');
            $google = Socialite::buildProvider(\Laravel\Socialite\Two\GoogleProvider::class, $config);

            if ($request->get('prompt') === 'select_account') {
                $google->with(['prompt' => 'select_account']);
            }

            return $google->redirect();

        } catch (Exception $e) {
            Log::error('Google redirect error (client)', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->route('client.login')->with('error', 'Gagal menghubungkan ke Google. Silakan coba lagi.');
        }
    }

    /**
     * Menangani data (callback) yang dikirimkan oleh Google setelah user
     * berhasil login di sana.
     */
    public function handleGoogleCallback(): RedirectResponse
    {
        try {
            $config = config('services.google_client');
            $google = Socialite::buildProvider(\Laravel\Socialite\Two\GoogleProvider::class, $config);
            $googleUser = $google->user();

            // --- 1. Cari atau Buat ClientUser ---
            $clientUser = ClientUser::where('email', $googleUser->getEmail())->first();

            if (!$clientUser) {
                // User baru: buat ClientUser + Client entity
                $clientUser = ClientUser::create([
                    'name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'password' => bcrypt(Str::random(12)),
                    'is_locked' => false,
                ]);

                // Buat entitas perusahaan baru (default belum approved)
                $client = Client::create([
                    'client_name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'is_approved' => false,
                ]);

                // Hubungkan via pivot
                $clientUser->clients()->attach($client->client_id, ['is_default' => true]);
            } else {
                // Update google_id jika belum ada
                if (!$clientUser->google_id) {
                    $clientUser->update(['google_id' => $googleUser->getId()]);
                }
            }

            // --- 2. Validasi Status ClientUser ---
            if ($clientUser->is_locked) {
                return redirect()->route('client.login')
                    ->with('error', 'Akun Anda telah dikunci. Silakan hubungi admin.');
            }

            // --- 3. Ambil daftar perusahaan ---
            $clients = $clientUser->clients()->get();

            if ($clients->isEmpty()) {
                return redirect()->route('client.login')
                    ->with('error', 'Akun Anda belum terhubung ke perusahaan manapun. Silakan hubungi admin.');
            }

            // Cek apakah akun baru (dan belum di-approve perusahaannya)
            if ($clientUser->wasRecentlyCreated) {
                return redirect()->route('client.login')
                    ->with('error', 'Akun Anda berhasil dibuat dan sedang menunggu persetujuan admin.');
            }

            // --- 4. Login ClientUser ---
            Auth::guard('client')->login($clientUser, true);

            // Auto-select jika hanya 1 perusahaan
            if ($clients->count() === 1) {
                $activeClient = $clients->first();
                if (!$activeClient->is_active) {
                    Auth::guard('client')->logout();
                    return redirect()->route('client.login')
                        ->with('error', 'Perusahaan Anda sudah tidak aktif.');
                }
                if (!$activeClient->is_approved) {
                    Auth::guard('client')->logout();
                    return redirect()->route('client.login')
                        ->with('error', 'Akun Anda sedang dalam proses verifikasi admin.');
                }
                session(['active_client_id' => $activeClient->client_id]);
                return redirect()->intended(route('client.dashboard'))
                    ->with('success', "Selamat datang kembali, {$clientUser->name}!");
            }

            // Jika punya >1 perusahaan, redirect ke halaman pilih
            return redirect()->route('client.select-company')
                ->with('success', "Halo {$clientUser->name}, silakan pilih perusahaan Anda.");

        } catch (Exception $e) {
            Log::error('Google login error (client)', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->route('client.login')
                ->with('error', 'Terjadi kesalahan saat login menggunakan Google. Silakan coba lagi.');
        }
    }
}
