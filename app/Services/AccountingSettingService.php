<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Service helper untuk mengambil ID Akun (COA) default dari database settings.
 * Ini membuat controller tidak perlu tahu 'key' dari setting.
 */
class AccountingSettingService
{
    /**
     * Mengambil ID Akun (COA) untuk Piutang Usaha.
     */
    public function getAccountsReceivableId(): ?int
    {
        return (int) Setting::getValue('acct_default_ar');
    }

    /**
     * Mengambil ID Akun (COA) untuk Hutang Dagang.
     */
    public function getAccountsPayableId(): ?int
    {
        return (int) Setting::getValue('acct_default_ap');
    }

    /**
     * Mengambil ID Akun (COA) untuk Persediaan Barang.
     */
    public function getInventoryId(): ?int
    {
        return (int) Setting::getValue('acct_default_inventory');
    }

    /**
     * Mengambil ID Akun (COA) untuk Pendapatan Penjualan.
     */
    public function getSalesRevenueId(): ?int
    {
        return (int) Setting::getValue('acct_default_sales_revenue');
    }

    /**
     * Mengambil ID Akun (COA) untuk Harga Pokok Penjualan (HPP).
     */
    public function getCogsId(): ?int
    {
        return (int) Setting::getValue('acct_default_cogs');
    }

    /**
     * Mengambil ID Akun (COA) untuk Retur Penjualan / Potongan.
     */
    public function getInvoiceReturnId(): ?int
    {
        return (int) Setting::getValue('acct_default_invoice_return');
    }
    
    /**
     * Mengambil ID Akun (COA) untuk Retur Pembelian / Potongan.
     */
    public function getPurchaseReturnId(): ?int
    {
        return (int) Setting::getValue('acct_default_purchase_return');
    }

    public function getSupplierDepositId(): ?int
    {
        return (int) Setting::getValue('acct_default_supplier_deposit');
    }

    /**
     * Mengambil ID Akun (COA) untuk Deposit Klien (Kelebihan Bayar).
     * Ini adalah akun Liabilitas (Uang Muka Diterima).
     */
    public function getClientDepositId(): ?int
    {
        return (int) Setting::getValue('acct_default_client_deposit');
    }

    public function getGatewayAccountId(): ?int
    {
        return (int) Setting::getValue('acct_default_gateway');
    }

    public function getRetainedEarningsId(): ?int
    {
        return (int) Setting::getValue('acct_default_retained_earnings');
    }
        
    public function getInventoryAdjustmentId(): ?int
    {
        return (int) Setting::getValue('acct_default_inventory_adjustment');
    }

    /**
     * [BARU] Mengambil ID Akun (COA) untuk Menampung Selisih Pembulatan (Rounding Difference).
     */
    public function getRoundingDifferenceId(): ?int
    {
        return (int) Setting::getValue('acct_default_rounding_difference');
    }

    /**
     * [BARU] Mengambil ID Akun (COA) untuk PPN Masukan (VAT In).
     * Digunakan untuk standar perusahaan PKP.
     */
    public function getVatInId(): ?int
    {
        return Setting::getValue('acct_default_vat_in') ? (int) Setting::getValue('acct_default_vat_in') : null;
    }

    /**
     * [BARU] Mengambil ID Akun (COA) untuk PPN Keluaran (VAT Out).
     * Digunakan untuk standar perusahaan PKP pada Invoice Penjualan.
     */
    public function getVatOutId(): ?int
    {
        return Setting::getValue('acct_default_vat_out') ? (int) Setting::getValue('acct_default_vat_out') : null;
    }

    /**
     * Mengambil ID Akun (COA) untuk Pendapatan Lain-lain (Other Income).
     */
    public function getOtherIncomeId(): ?int
    {
        return (int) Setting::getValue('acct_default_other_income');
    }
    public function getAssetDisposalGainLossId(): ?int
    {
        return (int) Setting::getValue('acct_default_asset_disposal_gain_loss');
    }

    public function getForexGainLossId(): ?int
    {
        return (int) Setting::getValue('acct_default_forex_gain_loss');
    }
}
