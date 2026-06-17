<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckClientApprovedStatus
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // PERBAIKAN LOGIKA:
        // 1. Pastikan user dengan guard 'client' sedang login
        // 2. Ambil user object-nya
        // 3. Cek apakah is_approved == false
        
        if (Auth::guard('client')->check()) {
            $client = Auth::guard('client')->user();
            
            if (!$client->is_approved) {
                // Jika belum disetujui, paksa logout
                Auth::guard('client')->logout();

                // Hapus session
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                // Redirect kembali ke halaman login dengan pesan error
                return redirect()->route('client.login')
                    ->with('error', 'Akun Anda sedang ditinjau dan belum disetujui oleh Admin.');
            }
        }

        // Jika disetujui atau belum login (biarkan middleware auth yang handle), lanjutkan request
        return $next($request);
    }
}
