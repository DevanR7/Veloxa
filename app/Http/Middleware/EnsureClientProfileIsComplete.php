<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Client;

class EnsureClientProfileIsComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $clientUser = Auth::guard('client')->user();

        if (!$clientUser) {
            return $next($request);
        }

        if ($request->routeIs('client.logout')) {
            return $next($request);
        }

        if ($request->routeIs('client.profile.edit') || $request->routeIs('client.profile.update')) {
            return $next($request);
        }

        // Cek kelengkapan profil perusahaan aktif (bukan user login)
        $activeClientId = session('active_client_id');
        if (!$activeClientId) {
            return $next($request);
        }

        $client = Client::find($activeClientId);
        if (!$client) {
            return $next($request);
        }

        $requiredFields = ['client_name', 'address', 'phone_numbers', 'person_in_charge'];
        foreach ($requiredFields as $field) {
            if (empty($client->$field)) {
                return redirect()->route('client.profile.edit')
                    ->with('info', 'Harap lengkapi informasi profil perusahaan Anda (Nama, Alamat, Telepon, PIC) untuk melanjutkan.');
            }
        }

        return $next($request);
    }
}
