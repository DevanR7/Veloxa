<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveClientSelected
{
    /**
     * Memastikan user sudah memilih perusahaan aktif.
     * Jika hanya punya 1 perusahaan, otomatis set.
     * Jika >1, redirect ke halaman pilih perusahaan.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $clientUser = Auth::guard('client')->user();

        if (!$clientUser) {
            return $next($request);
        }

        // Bypass jika sedang di halaman select-company, switch, logout, atau profile
        if ($request->routeIs('client.select-company') || 
            $request->routeIs('client.set-active-company') ||
            $request->routeIs('client.switch-company') ||
            $request->routeIs('client.logout')) {
            return $next($request);
        }

        // Jika sudah ada active_client_id di session, validasi aksesnya
        $activeClientId = session('active_client_id');
        if ($activeClientId) {
            // Pastikan user masih punya akses ke perusahaan ini
            if ($clientUser->hasAccessTo($activeClientId)) {
                return $next($request);
            }
            // Jika sudah tidak punya akses, hapus session
            session()->forget('active_client_id');
        }

        // Belum ada active client → cek jumlah perusahaan user
        $clients = $clientUser->clients()->get();

        if ($clients->count() === 0) {
            // User tidak terhubung ke perusahaan manapun
            Auth::guard('client')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('client.login')
                ->with('error', 'Akun Anda belum terhubung ke perusahaan manapun. Silakan hubungi admin.');
        }

        if ($clients->count() === 1) {
            // Otomatis set jika hanya punya 1 perusahaan
            session(['active_client_id' => $clients->first()->client_id]);
            return $next($request);
        }

        // Punya >1 perusahaan → redirect ke halaman pilih
        return redirect()->route('client.select-company');
    }
}
