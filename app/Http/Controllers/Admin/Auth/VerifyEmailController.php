<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerifyEmailController extends Controller
{
    /**
     * Mark the user's email address as verified (Mendukung Guest/Belum Login).
     */
    public function __invoke(Request $request, $id, $hash): RedirectResponse
    {
        // Cari user berdasarkan ID yang ada di URL tautan
        $user = User::findOrFail($id);

        // Validasi keaslian Hash keamanan
        if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            abort(403, 'Tautan verifikasi tidak valid atau sudah rusak.');
        }

        // Jika sudah pernah diverifikasi sebelumnya
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('admin.login')->with('status', 'Email sudah diverifikasi sebelumnya. Silakan tunggu persetujuan Admin.');
        }

        // Eksekusi verifikasi
        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        // Arahkan kembali ke halaman Login dengan notifikasi hijau
        return redirect()->route('admin.login')->with('status', 'Verifikasi email berhasil! Silakan tunggu Admin menyetujui akun Anda sebelum dapat digunakan.');
    }
}
