<?php

namespace App\Http\Controllers\Client\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Http; // <-- WAJIB IMPORT INI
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
        // 1. Validasi Input + CAPTCHA MANUAL (SAMA PERSIS DENGAN ADMIN)
        $request->validate([
            'client_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:100', 'unique:'.Client::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            
            // =======================================================
            // VALIDASI CAPTCHA NATIVE
            // =======================================================
            'g-recaptcha-response' => ['required', function ($attribute, $value, $fail) {
                $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                    // Menggunakan config persis seperti di Admin
                    'secret' => config('services.recaptcha.secret_key'),
                    'response' => $value,
                    'remoteip' => request()->ip()
                ]);
                
                if (!$response->json('success')) {
                    $fail('Verifikasi CAPTCHA gagal. Silakan centang kembali.');
                }
            }],
        ], [
            // Pesan error jika kotak sama sekali tidak dicentang
            'g-recaptcha-response.required' => 'Anda wajib mencentang kotak verifikasi keamanan (CAPTCHA).',
        ]);

        // 2. Buat Client Baru (Default Belum Approved & Saldo 0)
        $client = Client::create([
            'client_name' => $request->client_name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'is_approved' => false, // Client harus menunggu persetujuan admin
            'is_locked' => false,
            'balance' => 0, 
        ]);

        // 3. Trigger Event Registrasi
        event(new Registered($client));

        // 4. Redirect ke halaman Login dengan membawa pesan sukses & input email
        return redirect()->route('client.login')
                         ->with('registered_email', $client->email)
                         ->with('success', 'Registrasi berhasil! Akun Anda sedang menunggu persetujuan Admin.');
    }
}
