<?php

namespace App\Http\Controllers\Client\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredClientController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Client/Auth/Register', [
            'recaptchaSiteKey' => config('services.recaptcha.site_key')
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // 1. Validasi Input + CAPTCHA
        $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'company_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:100', 'unique:client_users,email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            
            // VALIDASI CAPTCHA NATIVE
            'g-recaptcha-response' => ['required', function ($attribute, $value, $fail) {
                $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => config('services.recaptcha.secret_key'),
                    'response' => $value,
                    'remoteip' => request()->ip()
                ]);
                
                if (!$response->json('success')) {
                    $fail('Verifikasi CAPTCHA gagal. Silakan centang kembali.');
                }
            }],
        ], [
            'g-recaptcha-response.required' => 'Anda wajib mencentang kotak verifikasi keamanan (CAPTCHA).',
        ]);

        // 2. Buat ClientUser (Akun Login)
        $clientUser = ClientUser::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'is_locked' => false,
        ]);

        // 3. Buat Client (Entitas Perusahaan) — default belum approved
        $client = Client::create([
            'client_name' => $request->company_name,
            'email' => $request->email, // Email kontak perusahaan (sama dengan user login saat registrasi)
            'is_approved' => false,
        ]);

        // 4. Hubungkan user dengan perusahaan via pivot
        $clientUser->clients()->attach($client->client_id, ['is_default' => true]);

        // 5. Trigger Event Registrasi
        event(new Registered($clientUser));

        // 6. Redirect ke halaman Login dengan membawa pesan sukses
        return redirect()->route('client.login')
                         ->with('registered_email', $clientUser->email)
                         ->with('success', 'Registrasi berhasil! Akun Anda sedang menunggu persetujuan Admin.');
    }
}
