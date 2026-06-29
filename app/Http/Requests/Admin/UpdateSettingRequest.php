<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('edit-settings');
    }

    public function rules(): array
    {
        return [
            // Profil Perusahaan
            'company_name' => 'required|string|max:255',
            'company_owner' => 'required|string|max:255',
            'company_address' => 'nullable|string',
            'company_city_province' => 'nullable|string|max:255',
            'company_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9\+\-\s]+$/'], 
            'company_npwp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9\.\-\/]+$/'],
            'company_email' => 'nullable|email|max:255',
            
            // Sistem & Dokumen
            'system_version' => 'nullable|string|max:20',
            'prefix_invoice' => 'nullable|string|max:15',
            'prefix_so' => 'nullable|string|max:15',
            'prefix_po' => 'nullable|string|max:15',
            'hq_code_alias' => 'nullable|string|max:15',

            // Akun Default (COA)
            'acct_default_ar' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_ap' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_inventory' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_sales_revenue' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_cogs' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_invoice_return' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_purchase_return' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_supplier_deposit' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_client_deposit' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_gateway' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_inventory_adjustment' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_retained_earnings' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_rounding_difference' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_vat_in' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_vat_out' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_other_income' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_asset_disposal_gain_loss' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_forex_gain_loss' => 'nullable|exists:chart_of_accounts,account_id',
        ];
    }

    public function messages(): array
    {
        return [
            'company_phone.regex' => 'Format nomor telepon tidak valid.',
            'company_npwp.regex' => 'Format NPWP tidak valid (hanya angka, titik, strip).',
        ];
    }
}
