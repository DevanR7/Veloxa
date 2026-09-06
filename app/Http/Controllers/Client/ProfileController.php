<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $clientUser = Auth::guard('client')->user();
        $activeClientId = session('active_client_id');
        $client = $activeClientId ? Client::find($activeClientId) : null;

        return Inertia::render('Client/Profile/Edit', [
            'clientUser' => [
                'client_user_id' => $clientUser->client_user_id,
                'name' => $clientUser->name,
                'email' => $clientUser->email,
                'avatar_url' => $clientUser->avatar_url,
                'avatar_path' => $clientUser->avatar_path,
            ],
            'client' => $client,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $clientUser = Auth::guard('client')->user();
        $client = Client::find(session('active_client_id'));

        $validated = $request->validate([
            // Data User Login (ClientUser)
            'name' => 'required|string|max:150',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'current_password' => [
                'nullable',
                'required_with:password',
                'current_password:client'
            ],
            'password' => [
                'nullable',
                'confirmed',
                Password::defaults()
            ],

            // Data Perusahaan (Client)
            'client_name' => 'nullable|string|max:150',
            'person_in_charge' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'phone_number' => 'nullable|string|max:20',
        ]);

        // Update data user login
        $clientUser->name = $validated['name'];

        if ($request->hasFile('avatar')) {
            if ($clientUser->avatar_path && Storage::disk('public')->exists($clientUser->avatar_path)) {
                Storage::disk('public')->delete($clientUser->avatar_path);
            }
            $path = $request->file('avatar')->store('avatars/clients', 'public');
            $clientUser->avatar_path = $path;
        }

        $clientUser->save();

        if ($request->filled('password')) {
            $clientUser->forceFill([
                'password' => Hash::make($request->password),
            ])->save();
        }

        // Update data perusahaan (jika ada active client)
        if ($client) {
            if ($request->filled('client_name')) {
                $client->client_name = $validated['client_name'];
            }
            $client->person_in_charge = $validated['person_in_charge'] ?? $client->person_in_charge;
            $client->address = $validated['address'] ?? $client->address;

            if ($request->filled('phone_number')) {
                $client->phone_numbers = [$request->phone_number];
            }

            $client->save();
        }

        return redirect()->route('client.profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }
}
