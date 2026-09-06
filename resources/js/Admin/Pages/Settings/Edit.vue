<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';

import { Save, Building, FileText, BookOpen } from 'lucide-vue-next';

const props = defineProps({
    settings: Object,
    allAccounts: Array // Format [{value: 'id', label: '1000 - Kas'}]
});

const form = useForm({
    // Profil
    company_name: props.settings.company_name || '',
    company_owner: props.settings.company_owner || '',
    company_email: props.settings.company_email || '',
    company_phone: props.settings.company_phone || '',
    company_npwp: props.settings.company_npwp || '',
    company_address: props.settings.company_address || '',
    company_city_province: props.settings.company_city_province || '',
    
    // Sistem & Dokumen
    system_version: props.settings.system_version || '1.0.0',
    prefix_invoice: props.settings.prefix_invoice || 'INV',
    prefix_so: props.settings.prefix_so || 'SO',
    prefix_po: props.settings.prefix_po || 'PO',
    prefix_sq: props.settings.prefix_sq || 'SQ',
    prefix_do: props.settings.prefix_do || 'SJ',
    prefix_sr: props.settings.prefix_sr || 'SR',
    prefix_receipt: props.settings.prefix_receipt || 'RCP',
    prefix_bulk_sls: props.settings.prefix_bulk_sls || 'BIP',
    prefix_grn: props.settings.prefix_grn || 'GRN',
    prefix_pr: props.settings.prefix_pr || 'PR',
    prefix_receipt_po: props.settings.prefix_receipt_po || 'PPO',
    prefix_bulk_po: props.settings.prefix_bulk_po || 'BPP',
    prefix_ocr: props.settings.prefix_ocr || 'OCR',
    prefix_stf: props.settings.prefix_stf || 'STF',
    prefix_sop: props.settings.prefix_sop || 'SOP',
    prefix_itf: props.settings.prefix_itf || 'ITF',
    prefix_exp: props.settings.prefix_exp || 'EXP',
    prefix_loan: props.settings.prefix_loan || 'LOAN',
    prefix_eq: props.settings.prefix_eq || 'EQ',
    prefix_rec: props.settings.prefix_rec || 'REC',
    prefix_jum: props.settings.prefix_jum || 'JUM',
    prefix_fa: props.settings.prefix_fa || 'FA',
    prefix_ctr: props.settings.prefix_ctr || 'CTR',
    prefix_pay: props.settings.prefix_pay || 'PAY',
    prefix_lpay: props.settings.prefix_lpay || 'LPAY',
    prefix_lrq: props.settings.prefix_lrq || 'LRQ',
    prefix_otr: props.settings.prefix_otr || 'OTR',
    prefix_iadj: props.settings.prefix_iadj || 'ADJ-INV',
    prefix_padj: props.settings.prefix_padj || 'ADJ-PO',
    prefix_bom: props.settings.prefix_bom || 'BOM',
    prefix_mpo: props.settings.prefix_mpo || 'MPO',
    prefix_prj: props.settings.prefix_prj || 'PRJ',
    prefix_pmu: props.settings.prefix_pmu || 'PMU',
    prefix_reim: props.settings.prefix_reim || 'REIM',
    hq_code_alias: props.settings.hq_code_alias || 'HQ',
    default_invoice_document_title: props.settings.default_invoice_document_title || 'INVOICE',

    // Akuntansi Default (Pastikan dikonversi ke string agar terbaca oleh PrimeVue Select)
    acct_default_ar: props.settings.acct_default_ar ? String(props.settings.acct_default_ar) : null,
    acct_default_ap: props.settings.acct_default_ap ? String(props.settings.acct_default_ap) : null,
    acct_default_inventory: props.settings.acct_default_inventory ? String(props.settings.acct_default_inventory) : null,
    acct_default_sales_revenue: props.settings.acct_default_sales_revenue ? String(props.settings.acct_default_sales_revenue) : null,
    acct_default_cogs: props.settings.acct_default_cogs ? String(props.settings.acct_default_cogs) : null,
    acct_default_invoice_return: props.settings.acct_default_invoice_return ? String(props.settings.acct_default_invoice_return) : null,
    acct_default_purchase_return: props.settings.acct_default_purchase_return ? String(props.settings.acct_default_purchase_return) : null,
    acct_default_supplier_deposit: props.settings.acct_default_supplier_deposit ? String(props.settings.acct_default_supplier_deposit) : null,
    acct_default_client_deposit: props.settings.acct_default_client_deposit ? String(props.settings.acct_default_client_deposit) : null,
    acct_default_gateway: props.settings.acct_default_gateway ? String(props.settings.acct_default_gateway) : null,
    acct_default_inventory_adjustment: props.settings.acct_default_inventory_adjustment ? String(props.settings.acct_default_inventory_adjustment) : null,
    acct_default_retained_earnings: props.settings.acct_default_retained_earnings ? String(props.settings.acct_default_retained_earnings) : null,
    acct_default_rounding_difference: props.settings.acct_default_rounding_difference ? String(props.settings.acct_default_rounding_difference) : null,
    acct_default_vat_in: props.settings.acct_default_vat_in ? String(props.settings.acct_default_vat_in) : null,
    acct_default_vat_out: props.settings.acct_default_vat_out ? String(props.settings.acct_default_vat_out) : null,
    acct_default_other_income: props.settings.acct_default_other_income ? String(props.settings.acct_default_other_income) : null,
    acct_default_asset_disposal_gain_loss: props.settings.acct_default_asset_disposal_gain_loss ? String(props.settings.acct_default_asset_disposal_gain_loss) : null,
    acct_default_forex_gain_loss: props.settings.acct_default_forex_gain_loss ? String(props.settings.acct_default_forex_gain_loss) : null,
});

const submit = () => {
    form.put(route('admin.settings.update'));
};
</script>

<template>
    <Head title="Edit Konfigurasi Sistem" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Konfigurasi Sistem" subtitle="Perbarui profil, penomoran dokumen, dan integrasi akuntansi.">
            <BackButton :href="route('admin.settings.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full pb-20">
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                
                <div class="space-y-6">
                    <CardWrapper>
                        <CardSection title="Profil Perusahaan" :icon="Building">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <TextInput label="Nama Perusahaan" v-model="form.company_name" required :errorMessage="form.errors.company_name" class="sm:col-span-2" />
                                <TextInput label="Pemilik / Direktur" v-model="form.company_owner" required :errorMessage="form.errors.company_owner" />
                                <TextInput label="Email Resmi" type="email" v-model="form.company_email" :errorMessage="form.errors.company_email" />
                                <TextInput label="Nomor Telepon" v-model="form.company_phone" placeholder="Contoh: 021-xxxx" :errorMessage="form.errors.company_phone" />
                                <TextInput label="Nomor NPWP" v-model="form.company_npwp" placeholder="00.000.000.0-000.000" :errorMessage="form.errors.company_npwp" />
                                <TextInput label="Kota & Provinsi" v-model="form.company_city_province" placeholder="Contoh: Semarang, Jawa Tengah" class="sm:col-span-2" :errorMessage="form.errors.company_city_province" />
                                <TextareaInput label="Alamat Fisik Lengkap" v-model="form.company_address" :rows="3" class="sm:col-span-2" :errorMessage="form.errors.company_address" />
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper>
                        <CardSection title="Format Dokumen & Sistem" :icon="FileText">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <TextInput label="Versi Sistem" v-model="form.system_version" helpText="Hanya untuk label tampilan" :errorMessage="form.errors.system_version" />
                                <TextInput label="Alias Kode Pusat (HQ)" v-model="form.hq_code_alias" placeholder="Contoh: HQ" :errorMessage="form.errors.hq_code_alias" />
                                <TextInput label="Judul Default Dokumen Invoice" v-model="form.default_invoice_document_title" placeholder="Contoh: INVOICE / NOTA PENJUALAN / BUKTI TITIPAN" helpText="Judul default cetak/tampilan invoice (bisa diubah fleksibel)" class="sm:col-span-2" :errorMessage="form.errors.default_invoice_document_title" />
                            </div>
                        </CardSection>

                        <CardSection title="Format Penomoran Dokumen" :icon="FileText" class="mt-6 border-t pt-6">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <TextInput label="Prefix Invoice" v-model="form.prefix_invoice" placeholder="Contoh: INV" :errorMessage="form.errors.prefix_invoice" />
                                <TextInput label="Prefix Sales Order" v-model="form.prefix_so" placeholder="Contoh: SO" :errorMessage="form.errors.prefix_so" />
                                <TextInput label="Prefix Purchase Order" v-model="form.prefix_po" placeholder="Contoh: PO" :errorMessage="form.errors.prefix_po" />
                                <TextInput label="Prefix Quotation" v-model="form.prefix_sq" placeholder="Contoh: SQ" :errorMessage="form.errors.prefix_sq" />
                                <TextInput label="Prefix Delivery Order" v-model="form.prefix_do" placeholder="Contoh: SJ" :errorMessage="form.errors.prefix_do" />
                                <TextInput label="Prefix Sales Return" v-model="form.prefix_sr" placeholder="Contoh: SR" :errorMessage="form.errors.prefix_sr" />
                                <TextInput label="Prefix Invoice Receipt" v-model="form.prefix_receipt" placeholder="Contoh: RCP" :errorMessage="form.errors.prefix_receipt" />
                                <TextInput label="Prefix Bulk Invoice Payment" v-model="form.prefix_bulk_sls" placeholder="Contoh: BIP" :errorMessage="form.errors.prefix_bulk_sls" />
                                <TextInput label="Prefix Goods Receipt Note" v-model="form.prefix_grn" placeholder="Contoh: GRN" :errorMessage="form.errors.prefix_grn" />
                                <TextInput label="Prefix Purchase Return" v-model="form.prefix_pr" placeholder="Contoh: PR" :errorMessage="form.errors.prefix_pr" />
                                <TextInput label="Prefix PO Payment" v-model="form.prefix_receipt_po" placeholder="Contoh: PPO" :errorMessage="form.errors.prefix_receipt_po" />
                                <TextInput label="Prefix Bulk PO Payment" v-model="form.prefix_bulk_po" placeholder="Contoh: BPP" :errorMessage="form.errors.prefix_bulk_po" />
                                <TextInput label="Prefix Order Change Req." v-model="form.prefix_ocr" placeholder="Contoh: OCR" :errorMessage="form.errors.prefix_ocr" />
                                <TextInput label="Prefix Stock Transfer" v-model="form.prefix_stf" placeholder="Contoh: STF" :errorMessage="form.errors.prefix_stf" />
                                <TextInput label="Prefix Stock Opname" v-model="form.prefix_sop" placeholder="Contoh: SOP" :errorMessage="form.errors.prefix_sop" />
                                <TextInput label="Prefix Internal Transfer" v-model="form.prefix_itf" placeholder="Contoh: ITF" :errorMessage="form.errors.prefix_itf" />
                                <TextInput label="Prefix Expense" v-model="form.prefix_exp" placeholder="Contoh: EXP" :errorMessage="form.errors.prefix_exp" />
                                <TextInput label="Prefix Loan" v-model="form.prefix_loan" placeholder="Contoh: LOAN" :errorMessage="form.errors.prefix_loan" />
                                <TextInput label="Prefix Equity Transaction" v-model="form.prefix_eq" placeholder="Contoh: EQ" :errorMessage="form.errors.prefix_eq" />
                                <TextInput label="Prefix Bank Reconcile" v-model="form.prefix_rec" placeholder="Contoh: REC" :errorMessage="form.errors.prefix_rec" />
                                <TextInput label="Prefix Manual Journal" v-model="form.prefix_jum" placeholder="Contoh: JUM" :errorMessage="form.errors.prefix_jum" />
                                <TextInput label="Prefix Fixed Asset" v-model="form.prefix_fa" placeholder="Contoh: FA" :errorMessage="form.errors.prefix_fa" />
                                <TextInput label="Prefix Emp. Contract" v-model="form.prefix_ctr" placeholder="Contoh: CTR" :errorMessage="form.errors.prefix_ctr" />
                                <TextInput label="Prefix Payroll" v-model="form.prefix_pay" placeholder="Contoh: PAY" :errorMessage="form.errors.prefix_pay" />
                                <TextInput label="Prefix Loan Payment" v-model="form.prefix_lpay" placeholder="Contoh: LPAY" :errorMessage="form.errors.prefix_lpay" />
                                <TextInput label="Prefix Leave Request" v-model="form.prefix_lrq" placeholder="Contoh: LRQ" :errorMessage="form.errors.prefix_lrq" />
                                <TextInput label="Prefix Overtime Request" v-model="form.prefix_otr" placeholder="Contoh: OTR" :errorMessage="form.errors.prefix_otr" />
                                <TextInput label="Prefix Invoice Adjust." v-model="form.prefix_iadj" placeholder="Contoh: ADJ-INV" :errorMessage="form.errors.prefix_iadj" />
                                <TextInput label="Prefix PO Adjust." v-model="form.prefix_padj" placeholder="Contoh: ADJ-PO" :errorMessage="form.errors.prefix_padj" />
                                <TextInput label="Prefix Bill of Material" v-model="form.prefix_bom" placeholder="Contoh: BOM" :errorMessage="form.errors.prefix_bom" />
                                <TextInput label="Prefix Prod. Order" v-model="form.prefix_mpo" placeholder="Contoh: MPO" :errorMessage="form.errors.prefix_mpo" />
                                <TextInput label="Prefix Project" v-model="form.prefix_prj" placeholder="Contoh: PRJ" :errorMessage="form.errors.prefix_prj" />
                                <TextInput label="Prefix Proj. Mat. Usage" v-model="form.prefix_pmu" placeholder="Contoh: PMU" :errorMessage="form.errors.prefix_pmu" />
                                <TextInput label="Prefix Reimbursement" v-model="form.prefix_reim" placeholder="Contoh: REIM" :errorMessage="form.errors.prefix_reim" />
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <div class="space-y-6">
                    <CardWrapper>
                        <CardSection title="Pemetaan Akun Default (COA)" :icon="BookOpen">
                            <div class="p-3 bg-indigo-50 border border-indigo-100 rounded-lg mb-5 dark:bg-indigo-900/20 dark:border-indigo-800">
                                <p class="text-xs text-indigo-700 dark:text-indigo-400 font-medium">Sistem ERP akan melakukan jurnal otomatis (*Auto-Journal*) berdasarkan akun-akun yang Anda tetapkan di bawah ini. Kosongkan jika belum tersedia.</p>
                            </div>

                            <div class="grid grid-cols-1 gap-4">
                                <SelectInput label="Akun Piutang Usaha (AR)" v-model="form.acct_default_ar" :options="allAccounts" placeholder="Pilih akun..." :errorMessage="form.errors.acct_default_ar" />
                                <SelectInput label="Akun Hutang Usaha (AP)" v-model="form.acct_default_ap" :options="allAccounts" placeholder="Pilih akun..." :errorMessage="form.errors.acct_default_ap" />
                                <SelectInput label="Akun Persediaan Barang (Inventory)" v-model="form.acct_default_inventory" :options="allAccounts" placeholder="Pilih akun..." :errorMessage="form.errors.acct_default_inventory" />
                                <SelectInput label="Akun Pendapatan Penjualan" v-model="form.acct_default_sales_revenue" :options="allAccounts" placeholder="Pilih akun..." :errorMessage="form.errors.acct_default_sales_revenue" />
                                <SelectInput label="Akun Harga Pokok Penjualan (HPP / COGS)" v-model="form.acct_default_cogs" :options="allAccounts" placeholder="Pilih akun..." :errorMessage="form.errors.acct_default_cogs" />
                                
                                <hr class="border-gray-200 dark:border-gray-700 my-2" />
                                
                                <SelectInput label="Akun Retur Penjualan" v-model="form.acct_default_invoice_return" :options="allAccounts" placeholder="Pilih akun..." :errorMessage="form.errors.acct_default_invoice_return" />
                                <SelectInput label="Akun Retur Pembelian" v-model="form.acct_default_purchase_return" :options="allAccounts" placeholder="Pilih akun..." :errorMessage="form.errors.acct_default_purchase_return" />
                                <SelectInput label="Akun Titipan Klien (Uang Muka Penjualan)" v-model="form.acct_default_client_deposit" :options="allAccounts" placeholder="Pilih akun..." :errorMessage="form.errors.acct_default_client_deposit" />
                                <SelectInput label="Akun Uang Muka Supplier" v-model="form.acct_default_supplier_deposit" :options="allAccounts" placeholder="Pilih akun..." :errorMessage="form.errors.acct_default_supplier_deposit" />
                                <SelectInput label="Akun Penyesuaian Persediaan (Inventory Adj.)" v-model="form.acct_default_inventory_adjustment" :options="allAccounts" placeholder="Pilih akun..." :errorMessage="form.errors.acct_default_inventory_adjustment" />
                                <SelectInput label="Akun Titipan Payment Gateway (Midtrans/Moota)" v-model="form.acct_default_gateway" :options="allAccounts" placeholder="Pilih akun..." :errorMessage="form.errors.acct_default_gateway" />
                                <SelectInput label="Akun Laba Ditahan (Retained Earnings)" v-model="form.acct_default_retained_earnings" :options="allAccounts" placeholder="Pilih akun..." :errorMessage="form.errors.acct_default_retained_earnings" />
                                <SelectInput label="Akun Selisih Pembulatan (Rounding Difference)" v-model="form.acct_default_rounding_difference" :options="allAccounts" placeholder="Pilih akun..." :errorMessage="form.errors.acct_default_rounding_difference" />
                                <SelectInput label="Akun PPN Masukan (VAT In - Standar PKP)" v-model="form.acct_default_vat_in" :options="allAccounts" placeholder="Pilih akun..." :errorMessage="form.errors.acct_default_vat_in" />
                                <SelectInput label="Akun PPN Keluaran (VAT Out - Standar PKP)" v-model="form.acct_default_vat_out" :options="allAccounts" placeholder="Pilih akun..." :errorMessage="form.errors.acct_default_vat_out" />
                                
                                <hr class="border-gray-200 dark:border-gray-700 my-2" />
                                
                                <SelectInput label="Akun Pendapatan Lain-lain / Biaya Tambahan (Other Income)" v-model="form.acct_default_other_income" :options="allAccounts" placeholder="Pilih akun..." :errorMessage="form.errors.acct_default_other_income" />
                                <SelectInput label="Akun Laba/Rugi Pelepasan Aset (Asset Disposal Gain/Loss)" v-model="form.acct_default_asset_disposal_gain_loss" :options="allAccounts" placeholder="Pilih akun..." :errorMessage="form.errors.acct_default_asset_disposal_gain_loss" />
                                <SelectInput label="Akun Laba/Rugi Selisih Kurs (Forex Gain/Loss)" v-model="form.acct_default_forex_gain_loss" :options="allAccounts" placeholder="Pilih akun..." :errorMessage="form.errors.acct_default_forex_gain_loss" />
                            </div>
                        </CardSection>

                        <div class="p-6 bg-gray-50 dark:bg-gray-800/50 flex justify-end gap-3 rounded-b-2xl border-t border-gray-100 dark:border-gray-800 mt-auto">
                            <BackButton label="Batal" :href="route('admin.settings.index')" />
                            <PrimaryButton type="submit" label="Simpan Pengaturan" :icon="Save" :isLoading="form.processing" />
                        </div>
                    </CardWrapper>
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
