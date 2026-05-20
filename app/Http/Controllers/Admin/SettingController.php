<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\RedirectResponse;
use App\Models\ChartOfAccount;
use Illuminate\View\View;

class SettingController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-settings', only: ['index']),
            new Middleware('can:edit-settings', only: ['edit', 'update']),
        ];
    }

    public function index(): View 
    {
        $settings = Setting::getAllSettings();
        
        // Ambil semua COA yang aktif dan urutkan berdasarkan Nomor Akun
        $allAccounts = ChartOfAccount::where('is_active', true)
                                     ->orderBy('account_number', 'asc')
                                     ->get();

        return view('admin.settings.index', compact('settings', 'allAccounts'));
    }

    public function edit(): View 
    {
        $settings = Setting::getAllSettings();
        
        // Ambil semua COA yang aktif dan urutkan berdasarkan Nomor Akun
        $allAccounts = ChartOfAccount::where('is_active', true)
                                     ->orderBy('account_number', 'asc')
                                     ->get();

        return view('admin.settings.edit', compact('settings', 'allAccounts'));
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            // Validasi Akun Default
            'acct_default_ar' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_ap' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_inventory' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_sales_revenue' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_cogs' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_sales_return' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_purchase_return' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_supplier_deposit' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_client_deposit' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_gateway' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_inventory_adjustment' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_retained_earnings' => 'nullable|exists:chart_of_accounts,account_id',

            // Validasi Profil Perusahaan
            'company_name' => 'required|string|max:255',
            'company_owner' => 'required|string|max:255',
            'company_address' => 'nullable|string',
            'company_city_province' => 'nullable|string|max:255',
            
            // Regex Phone (Hanya angka, +, -, spasi)
            'company_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9\+\-\s]+$/'], 
            
            // Regex NPWP (Hanya angka, titik, strip)
            'company_npwp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9\.\-\/]+$/'],
            
            // Validasi Email Perusahaan (BARU)
            'company_email' => 'nullable|email|max:255',
            
            'system_version' => 'nullable|string|max:20',

            // Validasi Prefix Dokumen
            'prefix_invoice' => 'nullable|string|max:15',
            'prefix_so' => 'nullable|string|max:15',
            'prefix_po' => 'nullable|string|max:15',
            'hq_code_alias' => 'nullable|string|max:15',

        ], [
            'company_phone.regex' => 'Format nomor telepon tidak valid.',
            'company_npwp.regex' => 'Format NPWP tidak valid (hanya angka, titik, strip).',
        ]);

        foreach ($request->except('_token', '_method') as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value ?? '']
            );
        }

        return redirect()->route('admin.settings.index')->with('success', 'Pengaturan berhasil diperbarui.');
    }
}