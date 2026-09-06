<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CompanySwitcherController extends Controller
{
    /**
     * Tampilkan halaman pilih perusahaan.
     */
    public function selectCompany(): Response|RedirectResponse
    {
        $clientUser = Auth::guard('client')->user();
        $clients = $clientUser->clients()->withTrashed()->get();

        // Jika hanya punya 1 perusahaan dan approved & aktif, otomatis set
        $activeClients = $clients->whereNull('deleted_at')->where('is_approved', true)->where('is_active', true);
        if ($activeClients->count() === 1) {
            session(['active_client_id' => $activeClients->first()->client_id]);
            return redirect()->route('client.dashboard');
        }

        return Inertia::render('Client/SelectCompany', [
            'clients' => $clients->map(fn ($c) => [
                'client_id' => $c->client_id,
                'client_name' => $c->client_name,
                'address' => $c->address,
                'is_approved' => $c->is_approved,
                'is_active' => $c->is_active,
                'is_deleted' => $c->trashed(),
                'is_default' => $c->pivot->is_default,
            ]),
        ]);
    }

    /**
     * Set perusahaan aktif di session.
     */
    public function setActiveCompany(Request $request): RedirectResponse
    {
        $request->validate([
            'client_id' => 'required|integer',
        ]);

        $clientUser = Auth::guard('client')->user();

        // Pastikan user punya akses ke perusahaan ini
        if (!$clientUser->hasAccessTo($request->client_id)) {
            return back()->with('error', 'Anda tidak memiliki akses ke perusahaan tersebut.');
        }

        // Pastikan perusahaan aktif dan approved
        $client = \App\Models\Client::find($request->client_id);
        if (!$client || $client->trashed()) {
            return back()->with('error', 'Perusahaan tidak ditemukan atau telah diarsipkan.');
        }
        if (!$client->is_active) {
            return back()->with('error', 'Perusahaan ini sudah tidak aktif.');
        }
        if (!$client->is_approved) {
            return back()->with('error', 'Perusahaan ini sedang menunggu persetujuan admin.');
        }

        session(['active_client_id' => $request->client_id]);

        return redirect()->route('client.dashboard')
            ->with('success', "Selamat datang kembali, {$clientUser->name}!");
    }

    /**
     * Switch ke perusahaan lain (dari dropdown di sidebar).
     */
    public function switchCompany(Request $request): RedirectResponse
    {
        $request->validate([
            'client_id' => 'required|integer',
        ]);

        $clientUser = Auth::guard('client')->user();

        if (!$clientUser->hasAccessTo($request->client_id)) {
            return back()->with('error', 'Anda tidak memiliki akses ke perusahaan tersebut.');
        }

        $client = \App\Models\Client::find($request->client_id);
        if (!$client || $client->trashed() || !$client->is_approved || !$client->is_active) {
            return back()->with('error', 'Perusahaan tidak valid, belum disetujui, atau tidak aktif.');
        }

        session(['active_client_id' => $request->client_id]);

        return redirect()->route('client.dashboard')->with('success', 'Berhasil beralih ke ' . $client->client_name);
    }
}
