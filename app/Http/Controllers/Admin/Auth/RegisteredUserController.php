<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response; 

class RegisteredUserController extends Controller
{

    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        // Render menggunakan Inertia dan kirimkan Site Key reCAPTCHA
        return Inertia::render('Auth/Register', [
            'recaptchaSiteKey' => config('services.recaptcha.site_key')
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'unique:users'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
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

        $user = User::create([
            'full_name' => $request->full_name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'is_approved' => false, // User harus menunggu persetujuan admin
        ]);

        if (Role::where('name', 'sales')->exists()) {
            $user->assignRole('sales');
        } else {
            Log::error("Role 'sales' tidak ditemukan saat user {$user->email} mendaftar. Harap jalankan seeder.");
        }
        $otp = rand(100000, 999999);
        \Illuminate\Support\Facades\Cache::put('otp_admin_' . $user->email, $otp, now()->addMinutes(10));
        \Illuminate\Support\Facades\Cache::put('otp_admin_cooldown_' . $user->email, true, now()->addMinutes(1));
        
        \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\AdminOtpMail($otp, $user->full_name));

        // Arahkan ke halaman input OTP
        return redirect()->route('admin.verification.otp', ['email' => $user->email]);
    }
}
