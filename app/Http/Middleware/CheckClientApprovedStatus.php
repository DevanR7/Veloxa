<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Client;

class CheckClientApprovedStatus
{
    /**
     * Handle an incoming request.
     * Mengecek apakah perusahaan aktif sudah di-approve oleh admin.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('client')->check()) {
            $activeClientId = session('active_client_id');
            
            if ($activeClientId) {
                $client = Client::find($activeClientId);
                
                if ($client && (!$client->is_approved || !$client->is_active)) {
                    // Hapus active client dari session
                    session()->forget('active_client_id');
                    
                    $message = !$client->is_active 
                        ? 'Perusahaan yang Anda pilih sudah tidak aktif.' 
                        : 'Perusahaan yang Anda pilih sedang ditinjau dan belum disetujui oleh Admin.';

                    // Redirect kembali ke halaman select company atau login
                    return redirect()->route('client.select-company')
                        ->with('error', $message);
                }
            }
        }

        return $next($request);
    }
}
