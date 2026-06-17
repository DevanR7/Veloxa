<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Mail\AdminOtpMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class VerifyOtpController extends Controller
{
    // 1. Tampilkan Halaman Vue
    public function show(Request $request)
    {
        if (!$request->email) return redirect()->route('admin.login');

        // PENJAGA 1: Cegah akses jika sudah diverifikasi
        $user = User::where('email', $request->email)->first();
        if ($user && $user->hasVerifiedEmail()) {
            return redirect()->route('admin.login')->with('status', 'Email Anda sudah diverifikasi sebelumnya. Silakan tunggu persetujuan Admin.');
        }
        
        return Inertia::render('Auth/VerifyOtp', [
            'email' => $request->email
        ]);
    }

    // 2. Proses Verifikasi OTP
    public function verify(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|digits:6',
        ]);

        $user = User::where('email', $request->email)->first();
        if (!$user) return redirect()->route('admin.login');

        // PENJAGA 2: Cegah spam tombol submit jika sudah terverifikasi
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('admin.login')->with('status', 'Email Anda sudah diverifikasi. Silakan tunggu persetujuan Admin.');
        }

        $cachedOtp = Cache::get('otp_admin_' . $request->email);

        if (!$cachedOtp || $cachedOtp != $request->otp) {
            return back()->withErrors(['otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa.']);
        }

        // Eksekusi Verifikasi
        $user->markEmailAsVerified();
        Cache::forget('otp_admin_' . $request->email); 
        
        return redirect()->route('admin.login')
            ->with('status', 'Verifikasi berhasil! Silakan tunggu Admin menyetujui akun Anda.');
    }

    // 3. Kirim Ulang OTP
    public function resend(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $user = User::where('email', $request->email)->first();

        if (!$user) return back()->withErrors(['email' => 'User tidak ditemukan.']);

        // PENJAGA 3: Cegah spam tombol resend jika sudah diverifikasi
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('admin.login')->with('status', 'Email Anda sudah diverifikasi.');
        }

        if (Cache::has('otp_admin_cooldown_' . $request->email)) {
            return back()->withErrors(['otp' => 'Harap tunggu 1 menit sebelum meminta kode baru.']);
        }

        $otp = rand(100000, 999999);
        
        Cache::put('otp_admin_' . $user->email, $otp, now()->addMinutes(10));
        Cache::put('otp_admin_cooldown_' . $user->email, true, now()->addMinutes(1));

        Mail::to($user->email)->send(new AdminOtpMail($otp, $user->full_name));

        return back()->with('status', 'Kode OTP baru telah dikirim ke email Anda.');
    }
}
