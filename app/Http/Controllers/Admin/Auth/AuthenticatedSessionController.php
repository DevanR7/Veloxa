<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Menggunakan Inertia
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Menampilkan halaman/view formulir login menggunakan Vue (Inertia).
     */
    public function create(Request $request): Response
    {
        // LOGIKA COOKIE DIHAPUS. Kembali murni menggunakan sistem bawaan.
        return Inertia::render('Auth/Login', [
            'status' => session('status'),
            'error' => session('error'),
        ]);
    }

    /**
     * Menangani permintaan login yang masuk.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        // 1. Auth::attempt sudah dipanggil di dalam authenticate().
        // Jika form.remember true, Laravel otomatis membuat "Remember Token" yang aman.
        $request->authenticate();

        $user = Auth::user();
        
        // Pengecekan status kunci akun (Locked)
        if ($user->is_locked) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')
                ->with('error', 'Akun Anda ditangguhkan/dikunci sementara karena sedang dalam peninjauan. Silakan hubungi Administrator.');
        }

        $isAdmin = $user->hasRole(['executive_admin', 'administrator']);

        // Pengecekan status approval
        if (!$user->is_approved && !$isAdmin) {
            $guard = Auth::guard('web');
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')
                ->with('error', 'Akun Anda belum di-approve dan sedang ditinjau. Mohon menunggu 2x24 jam.');
        }
        
        $request->session()->regenerate();

        // Login audit tracking
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        // LOGIKA CUSTOM COOKIE "remembered_username" SUDAH DIHAPUS SEPENUHNYA.

        return redirect()->intended(route('admin.dashboard'))
            ->with('success', "Selamat datang kembali, {$user->full_name}!");
    }

    /**
     * Menghancurkan sesi (Logout).
     */
    public function destroy(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login'); 
    }
}
