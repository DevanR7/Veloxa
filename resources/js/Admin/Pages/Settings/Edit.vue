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
    prefix_invoice: props.settings.prefix_invoice || 'INV-',
    prefix_so: props.settings.prefix_so || 'SO-',
    prefix_po: props.settings.prefix_po || 'PO-',
    hq_code_alias: props.settings.hq_code_alias || 'HQ',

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
                                <TextInput label="Prefix Invoice" v-model="form.prefix_invoice" placeholder="Contoh: INV-" :errorMessage="form.errors.prefix_invoice" />
                                <TextInput label="Prefix Client Order" v-model="form.prefix_so" placeholder="Contoh: SO-" :errorMessage="form.errors.prefix_so" />
                                <TextInput label="Prefix Purchase Order" v-model="form.prefix_po" placeholder="Contoh: PO-" :errorMessage="form.errors.prefix_po" />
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
