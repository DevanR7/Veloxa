<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('Client/Profile/Edit', [
            'client' => $request->user('client')
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $client = $request->user('client');

        $validated = $request->validate([
            'client_name' => 'required|string|max:150',
            'person_in_charge' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'phone_number' => 'required|string|max:20',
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
        ]);

        $client->fill($request->except('password', 'password_confirmation', 'current_password', 'phone_number', 'avatar'));
        
        if ($request->hasFile('avatar')) {
            if ($client->avatar_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($client->avatar_path)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($client->avatar_path);
            }
            $path = $request->file('avatar')->store('avatars/clients', 'public');
            $client->avatar_path = $path;
        }

        if ($request->filled('phone_number')) {
            $client->phone_numbers = [$request->phone_number];
        }

        $client->save();

        if ($request->filled('password')) {
            $client->forceFill([
                'password' => Hash::make($request->password),
            ])->save();
        }

        return redirect()->route('client.profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }
}
