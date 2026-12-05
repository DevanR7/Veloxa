<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\ChartOfAccount;
use App\Http\Requests\Admin\Setting\UpdateSettingRequest;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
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

        // Siapkan URL logo kustom jika ada di storage publik
        $settings['company_logo_icon_url'] = !empty($settings['company_logo_icon']) && Storage::disk('public')->exists($settings['company_logo_icon'])
            ? asset('storage/' . $settings['company_logo_icon'])
            : null;

        $settings['company_logo_full_url'] = !empty($settings['company_logo_full']) && Storage::disk('public')->exists($settings['company_logo_full'])
            ? asset('storage/' . $settings['company_logo_full'])
            : null;

        // Ambil mapping seluruh COA aktif agar di halaman ringkasan menampilkan nomor & nama akun
        $accountsMap = ChartOfAccount::where('is_active', true)
            ->get()
            ->keyBy('account_id')
            ->map(function ($account) {
                return [
                    'id' => (string) $account->account_id,
                    'number' => $account->account_number,
                    'name' => $account->account_name,
                    'full_label' => $account->account_number . ' - ' . $account->account_name,
                ];
            });

        // Hitung statistik pemetaan akun COA
        $coaKeys = [
            'acct_default_ar', 'acct_default_ap', 'acct_default_inventory', 'acct_default_sales_revenue', 'acct_default_cogs',
            'acct_default_invoice_return', 'acct_default_purchase_return', 'acct_default_client_deposit', 'acct_default_supplier_deposit',
            'acct_default_vat_in', 'acct_default_vat_out', 'acct_default_inventory_adjustment', 'acct_default_gateway',
            'acct_default_retained_earnings', 'acct_default_rounding_difference', 'acct_default_other_income',
            'acct_default_asset_disposal_gain_loss', 'acct_default_forex_gain_loss', 'acct_default_salary_expense',
            'acct_default_salary_payable', 'acct_default_reimbursement_payable'
        ];

        $configuredCoaCount = 0;
        foreach ($coaKeys as $k) {
            if (!empty($settings[$k])) {
                $configuredCoaCount++;
            }
        }

        $stats = [
            'total_coa_params' => count($coaKeys),
            'configured_coa_count' => $configuredCoaCount,
            'is_fully_configured' => $configuredCoaCount === count($coaKeys),
        ];

        return Inertia::render('Settings/Index', [
            'settings' => $settings,
            'accountsMap' => $accountsMap,
            'stats' => $stats,
        ]);
    }

    public function edit(): Response 
    {
        $settings = Setting::getAllSettings();

        // Siapkan URL logo kustom untuk komponen ImageCropperInput
        $settings['company_logo_icon_url'] = !empty($settings['company_logo_icon']) && Storage::disk('public')->exists($settings['company_logo_icon'])
            ? asset('storage/' . $settings['company_logo_icon'])
            : null;

        $settings['company_logo_full_url'] = !empty($settings['company_logo_full']) && Storage::disk('public')->exists($settings['company_logo_full'])
            ? asset('storage/' . $settings['company_logo_full'])
            : null;
        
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

        // Pastikan direktori branding ada
        Storage::disk('public')->makeDirectory('branding');

        // 1. Tangani Penghapusan / Upload Logo Icon (1:1)
        if ($request->boolean('remove_company_logo_icon')) {
            $existingIcon = Setting::getValue('company_logo_icon');
            if ($existingIcon && Storage::disk('public')->exists($existingIcon)) {
                Storage::disk('public')->delete($existingIcon);
            }
            Setting::updateOrCreate(['key' => 'company_logo_icon'], ['value' => '']);
            unset($validatedData['company_logo_icon']);
        } elseif ($request->hasFile('company_logo_icon')) {
            $existingIcon = Setting::getValue('company_logo_icon');
            if ($existingIcon && Storage::disk('public')->exists($existingIcon)) {
                Storage::disk('public')->delete($existingIcon);
            }
            $iconFile = $request->file('company_logo_icon');
            $iconExt = $iconFile->getClientOriginalExtension() ?: 'png';
            $iconPath = $iconFile->storeAs('branding', 'logo_icon_' . time() . '_' . uniqid() . '.' . $iconExt, 'public');
            Setting::updateOrCreate(['key' => 'company_logo_icon'], ['value' => $iconPath]);
            unset($validatedData['company_logo_icon']);
        }
        unset($validatedData['remove_company_logo_icon']);

        // 2. Tangani Penghapusan / Upload Logo Utama Horizontal
        if ($request->boolean('remove_company_logo_full')) {
            $existingFull = Setting::getValue('company_logo_full');
            if ($existingFull && Storage::disk('public')->exists($existingFull)) {
                Storage::disk('public')->delete($existingFull);
            }
            Setting::updateOrCreate(['key' => 'company_logo_full'], ['value' => '']);
            unset($validatedData['company_logo_full']);
        } elseif ($request->hasFile('company_logo_full')) {
            $existingFull = Setting::getValue('company_logo_full');
            if ($existingFull && Storage::disk('public')->exists($existingFull)) {
                Storage::disk('public')->delete($existingFull);
            }
            $fullFile = $request->file('company_logo_full');
            $fullExt = $fullFile->getClientOriginalExtension() ?: 'png';
            $fullPath = $fullFile->storeAs('branding', 'logo_full_' . time() . '_' . uniqid() . '.' . $fullExt, 'public');
            Setting::updateOrCreate(['key' => 'company_logo_full'], ['value' => $fullPath]);
            unset($validatedData['company_logo_full']);
        }
        unset($validatedData['remove_company_logo_full']);

        // 3. Simpan parameter text & COA lainnya
        foreach ($validatedData as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value ?? '']
            );
        }

        // Hapus cache agar pembaruan langsung terlihat secara real-time
        Cache::forget('app_settings');
        Cache::forget('company_branding');

        return redirect()->route('admin.settings.index')->with('success', 'Konfigurasi sistem dan aset branding berhasil diperbarui.');
    }
}
