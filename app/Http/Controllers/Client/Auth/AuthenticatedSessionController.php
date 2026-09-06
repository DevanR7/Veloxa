<?php

namespace App\Http\Controllers\Client\Auth;

use App\Http\Controllers\Controller;
use App\Models\ClientUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    /**
     * Menampilkan halaman login.
     */
    public function create(): \Inertia\Response
    {
        return \Inertia\Inertia::render('Client/Auth/Login', [
            'allow_registration' => filter_var(\App\Models\Setting::getValue('allow_client_registration', true), FILTER_VALIDATE_BOOLEAN)
        ]);
    }

    /**
     * Menangani proses login dengan validasi status akun spesifik.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // 1. Cari ClientUser berdasarkan Email
        $clientUser = ClientUser::where('email', $request->email)->first();

        // 2. Cek apakah Email ditemukan
        if (! $clientUser) {
            throw ValidationException::withMessages([
                'email' => 'Akun dengan email tersebut tidak ditemukan.',
            ]);
        }

        // 3. Cek Status: Terkunci (Locked) — sekarang di client_users
        if ($clientUser->is_locked) {
            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Akun Anda telah dikunci karena alasan keamanan. Silakan hubungi admin.');
        }

        // 4. Cek Password & Login
        if (! Auth::guard('client')->attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Password yang Anda masukkan salah.',
            ]);
        }

        // 5. Regenerasi Sesi
        $request->session()->regenerate();

        // 6. Auto-select perusahaan jika hanya punya 1
        $clients = $clientUser->clients()->get();
        if ($clients->count() === 1) {
            session(['active_client_id' => $clients->first()->client_id]);
            return redirect()->intended(route('client.dashboard'))
                ->with('success', "Selamat datang kembali, {$clientUser->name}!");
        }

        // 7. Jika punya >1 perusahaan, redirect ke halaman pilih
        if ($clients->count() > 1) {
            return redirect()->route('client.select-company')
                ->with('success', "Halo {$clientUser->name}, silakan pilih perusahaan Anda.");
        }

        // 8. Jika tidak punya perusahaan sama sekali
        Auth::guard('client')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('client.login')
            ->with('error', 'Akun Anda belum terhubung ke perusahaan manapun. Silakan hubungi admin.');
    }

    /**
     * Logout.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('client')->logout();
        session()->forget('active_client_id');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('client.login');
    }
}
