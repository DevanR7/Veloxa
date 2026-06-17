<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class NewPasswordController extends Controller
{
    public function create(Request $request): Response
    {
        $user = \App\Models\User::where('email', $request->email)->first();

        return Inertia::render('Auth/ResetPassword', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'username' => $user ? $user->username : 'Tidak ditemukan',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) use ($request) {
                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                ])->save();

                if (! $user->hasVerifiedEmail()) {
                    $user->markEmailAsVerified();
                }

                event(new PasswordReset($user));
            }
        );

        // KAMUS TERJEMAHAN KUSTOM (Bahasa Indonesia)
        $messages = [
            Password::PASSWORD_RESET => 'Password Anda berhasil diperbarui! Silakan login menggunakan password baru Anda.',
            Password::INVALID_USER   => 'Kami tidak dapat menemukan staf yang terdaftar dengan alamat email tersebut.',
            Password::INVALID_TOKEN  => 'Tautan keamanan tidak valid atau sudah kedaluwarsa (melewati batas waktu 10 menit). Silakan minta tautan baru.',
            Password::RESET_THROTTLED => 'Anda melakukan permintaan terlalu cepat. Harap tunggu beberapa saat.',
        ];

        $customMessage = $messages[$status] ?? __($status);

        return $status == Password::PASSWORD_RESET
                    ? redirect()->route('admin.login')->with('status', $customMessage)
                    : back()->withInput($request->only('email'))
                            ->withErrors(['email' => $customMessage]);
    }
}
