<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\ChartOfAccount;
use App\Http\Requests\Admin\UpdateSettingRequest;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-settings', only: ['index']),
            new Middleware('can:edit-settings', only: ['edit', 'update']),
        ];
    }

    public function index(): Response 
    {
        $settings = Setting::getAllSettings();

        // Ambil data untuk sekadar ditampilkan jika dibutuhkan
        return Inertia::render('Settings/Index', [
            'settings' => $settings
        ]);
    }

    public function edit(): Response 
    {
        $settings = Setting::getAllSettings();
        
        // Format COA untuk SelectInput PrimeVue
        $allAccounts = ChartOfAccount::where('is_active', true)
            ->orderBy('account_number', 'asc')
            ->get()
            ->map(function($account) {
                return [
                    'value' => (string) $account->account_id, 
                    'label' => $account->account_number . ' - ' . $account->account_name
                ];
            });

        return Inertia::render('Settings/Edit', [
            'settings' => $settings,
            'allAccounts' => $allAccounts
        ]);
    }

    public function update(UpdateSettingRequest $request): RedirectResponse
    {
        $validatedData = $request->validated();

        foreach ($validatedData as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value ?? '']
            );
        }

        return redirect()->route('admin.settings.index')->with('success', 'Konfigurasi sistem berhasil diperbarui.');
    }
}
