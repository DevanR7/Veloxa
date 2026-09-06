<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LocaleController extends Controller
{
    /**
     * Switch system language / locale.
     */
    public function switch(Request $request)
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', 'in:id,en'],
        ]);

        $locale = $validated['locale'];

        // 1. Simpan ke session
        session(['locale' => $locale]);

        // 2. Simpan ke cookie (1 tahun)
        cookie()->queue('locale', $locale, 60 * 24 * 365);

        // 3. Simpan ke database jika user sudah terautentikasi
        if (auth()->check()) {
            auth()->user()->update(['locale' => $locale]);
        } elseif (auth()->guard('client')->check()) {
            auth()->guard('client')->user()->update(['locale' => $locale]);
        }

        // 4. Set locale saat ini
        app()->setLocale($locale);

        return back()->with('success', $locale === 'en' ? 'Language changed successfully' : 'Bahasa berhasil diubah');
    }
}
