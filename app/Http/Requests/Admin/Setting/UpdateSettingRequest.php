<?php

namespace App\Http\Requests\Admin\Setting;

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
            
            // Aset Visual & Branding Perusahaan
            'company_logo_icon' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:5120',
            'company_logo_full' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:5120',
            'remove_company_logo_icon' => 'nullable|boolean',
            'remove_company_logo_full' => 'nullable|boolean',
            
            // Sistem & Dokumen
            'system_version' => 'nullable|string|max:20',
            'prefix_invoice' => 'nullable|string|max:15',
            'prefix_so' => 'nullable|string|max:15',
            'prefix_po' => 'nullable|string|max:15',
            'prefix_sq' => 'nullable|string|max:15',
            'prefix_do' => 'nullable|string|max:15',
            'prefix_sr' => 'nullable|string|max:15',
            'prefix_receipt' => 'nullable|string|max:15',
            'prefix_bulk_sls' => 'nullable|string|max:15',
            'prefix_grn' => 'nullable|string|max:15',
            'prefix_pr' => 'nullable|string|max:15',
            'prefix_receipt_po' => 'nullable|string|max:15',
            'prefix_bulk_po' => 'nullable|string|max:15',
            'prefix_ocr' => 'nullable|string|max:15',
            'prefix_stf' => 'nullable|string|max:15',
            'prefix_sop' => 'nullable|string|max:15',
            'prefix_itf' => 'nullable|string|max:15',
            'prefix_exp' => 'nullable|string|max:15',
            'prefix_loan' => 'nullable|string|max:15',
            'prefix_eq' => 'nullable|string|max:15',
            'prefix_rec' => 'nullable|string|max:15',
            'prefix_jum' => 'nullable|string|max:15',
            'prefix_fa' => 'nullable|string|max:15',
            'prefix_ctr' => 'nullable|string|max:15',
            'prefix_pay' => 'nullable|string|max:15',
            'prefix_lpay' => 'nullable|string|max:15',
            'prefix_lrq' => 'nullable|string|max:15',
            'prefix_otr' => 'nullable|string|max:15',
            'prefix_iadj' => 'nullable|string|max:15',
            'prefix_padj' => 'nullable|string|max:15',
            'prefix_bom' => 'nullable|string|max:15',
            'prefix_mpo' => 'nullable|string|max:15',
            'prefix_prj' => 'nullable|string|max:15',
            'prefix_pmu' => 'nullable|string|max:15',
            'prefix_reim' => 'nullable|string|max:15',
            'hq_code_alias' => 'nullable|string|max:15',
            'default_invoice_document_title' => 'nullable|string|max:100',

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
            'acct_default_salary_expense' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_salary_payable' => 'nullable|exists:chart_of_accounts,account_id',
            'acct_default_reimbursement_payable' => 'nullable|exists:chart_of_accounts,account_id',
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
