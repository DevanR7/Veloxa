<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetLinkController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink(
            $request->only('email')
        );

        // KAMUS TERJEMAHAN KUSTOM (Bahasa Indonesia)
        $messages = [
            Password::RESET_LINK_SENT => 'Tautan reset password telah berhasil dikirim. Silakan cek kotak masuk atau folder spam pada email Anda.',
            Password::RESET_THROTTLED => 'Anda meminta tautan terlalu cepat. Harap tunggu beberapa saat sebelum mencoba lagi.',
            Password::INVALID_USER    => 'Kami tidak dapat menemukan staf yang terdaftar dengan alamat email tersebut.',
        ];

        // Ambil terjemahan dari array, jika tidak ada gunakan bawaan Laravel
        $customMessage = $messages[$status] ?? __($status);

        return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', $customMessage)
                    : back()->withInput($request->only('email'))
                            ->withErrors(['email' => $customMessage]);
    }
}
