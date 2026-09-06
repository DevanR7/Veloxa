<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';

import { Settings, Building, FileText, BookOpen, Edit } from 'lucide-vue-next';

defineProps({
    settings: Object
});
</script>

<template>
    <Head title="Konfigurasi Sistem" />

    <AuthenticatedLayout>
        <PageHeader title="Konfigurasi Sistem" subtitle="Ringkasan profil perusahaan, format dokumen, dan parameter akuntansi.">
            <Link :href="route('admin.settings.edit')">
                <PrimaryButton :icon="Edit" label="Ubah Konfigurasi" />
            </Link>
        </PageHeader>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 w-full">
            
            <div class="space-y-6">
                <CardWrapper>
                    <CardSection title="Profil Perusahaan" :icon="Building">
                        <dl class="divide-y divide-gray-100 dark:divide-gray-800 text-sm">
                            <div class="py-3 flex justify-between">
                                <dt class="text-gray-500">Nama Perusahaan</dt>
                                <dd class="font-bold text-gray-900 dark:text-white">{{ settings.company_name || '-' }}</dd>
                            </div>
                            <div class="py-3 flex justify-between">
                                <dt class="text-gray-500">Pemilik / Direktur</dt>
                                <dd class="font-medium text-gray-900 dark:text-gray-100">{{ settings.company_owner || '-' }}</dd>
                            </div>
                            <div class="py-3 flex justify-between">
                                <dt class="text-gray-500">Email Perusahaan</dt>
                                <dd class="font-medium text-gray-900 dark:text-gray-100">{{ settings.company_email || '-' }}</dd>
                            </div>
                            <div class="py-3 flex justify-between">
                                <dt class="text-gray-500">Nomor Telepon</dt>
                                <dd class="font-medium text-gray-900 dark:text-gray-100">{{ settings.company_phone || '-' }}</dd>
                            </div>
                            <div class="py-3 flex justify-between">
                                <dt class="text-gray-500">NPWP</dt>
                                <dd class="font-mono text-gray-900 dark:text-gray-100">{{ settings.company_npwp || '-' }}</dd>
                            </div>
                            <div class="py-3 flex flex-col gap-1">
                                <dt class="text-gray-500">Alamat Lengkap</dt>
                                <dd class="font-medium text-gray-900 dark:text-gray-100 leading-relaxed">{{ settings.company_address || '-' }} <br/> {{ settings.company_city_province || '' }}</dd>
                            </div>
                        </dl>
                    </CardSection>
                </CardWrapper>

                <CardWrapper>
                    <CardSection title="Format Dokumen & Sistem" :icon="FileText">
                        <dl class="divide-y divide-gray-100 dark:divide-gray-800 text-sm">
                            <div class="py-3 flex justify-between">
                                <dt class="text-gray-500">Versi Sistem</dt>
                                <dd class="font-mono bg-blue-50 text-blue-600 px-2 rounded dark:bg-blue-900/30 dark:text-blue-400">v{{ settings.system_version || '1.0.0' }}</dd>
                            </div>
                            <div class="py-3 flex justify-between">
                                <dt class="text-gray-500">Prefix Invoice</dt>
                                <dd class="font-mono text-gray-900 dark:text-gray-100">{{ settings.prefix_invoice || 'INV-' }}</dd>
                            </div>
                            <div class="py-3 flex justify-between">
                                <dt class="text-gray-500">Prefix Client Order</dt>
                                <dd class="font-mono text-gray-900 dark:text-gray-100">{{ settings.prefix_so || 'SO-' }}</dd>
                            </div>
                            <div class="py-3 flex justify-between">
                                <dt class="text-gray-500">Prefix Purchase Order</dt>
                                <dd class="font-mono text-gray-900 dark:text-gray-100">{{ settings.prefix_po || 'PO-' }}</dd>
                            </div>
                            <div class="py-3 flex justify-between">
                                <dt class="text-gray-500">Judul Default Invoice</dt>
                                <dd class="font-semibold text-gray-900 dark:text-gray-100">{{ settings.default_invoice_document_title || 'INVOICE' }}</dd>
                            </div>
                        </dl>
                    </CardSection>
                </CardWrapper>
            </div>

            <div class="space-y-6">
                <CardWrapper>
                    <CardSection title="Default Akun Akuntansi (COA)" :icon="BookOpen">
                        <p class="text-xs text-orange-600 bg-orange-50 p-3 rounded-lg border border-orange-200 mb-4 dark:bg-orange-900/20 dark:border-orange-800 dark:text-orange-400">
                            Pengaturan ini digunakan oleh sistem ERP untuk menjurnal transaksi secara otomatis. Pastikan pemetaan ini diisi dengan benar.
                        </p>
                        <dl class="divide-y divide-gray-100 dark:divide-gray-800 text-sm">
                            <div class="py-3 flex items-center justify-between gap-4">
                                <dt class="text-gray-500 shrink-0">Piutang Usaha (AR)</dt>
                                <dd class="font-mono text-right text-indigo-600 dark:text-indigo-400 break-all">{{ settings.acct_default_ar || 'Belum diatur' }}</dd>
                            </div>
                            <div class="py-3 flex items-center justify-between gap-4">
                                <dt class="text-gray-500 shrink-0">Hutang Usaha (AP)</dt>
                                <dd class="font-mono text-right text-indigo-600 dark:text-indigo-400 break-all">{{ settings.acct_default_ap || 'Belum diatur' }}</dd>
                            </div>
                            <div class="py-3 flex items-center justify-between gap-4">
                                <dt class="text-gray-500 shrink-0">Persediaan (Inventory)</dt>
                                <dd class="font-mono text-right text-indigo-600 dark:text-indigo-400 break-all">{{ settings.acct_default_inventory || 'Belum diatur' }}</dd>
                            </div>
                            <div class="py-3 flex items-center justify-between gap-4">
                                <dt class="text-gray-500 shrink-0">Pendapatan Penjualan</dt>
                                <dd class="font-mono text-right text-indigo-600 dark:text-indigo-400 break-all">{{ settings.acct_default_sales_revenue || 'Belum diatur' }}</dd>
                            </div>
                            <div class="py-3 flex items-center justify-between gap-4">
                                <dt class="text-gray-500 shrink-0">Harga Pokok Penjualan (HPP)</dt>
                                <dd class="font-mono text-right text-indigo-600 dark:text-indigo-400 break-all">{{ settings.acct_default_cogs || 'Belum diatur' }}</dd>
                            </div>
                            <div class="py-3 flex items-center justify-between gap-4">
                                <dt class="text-gray-500 shrink-0">Laba Ditahan</dt>
                                <dd class="font-mono text-right text-indigo-600 dark:text-indigo-400 break-all">{{ settings.acct_default_retained_earnings || 'Belum diatur' }}</dd>
                            </div>
                            <div class="py-3 flex items-center justify-between gap-4">
                                <dt class="text-gray-500 shrink-0">Selisih Pembulatan</dt>
                                <dd class="font-mono text-right text-indigo-600 dark:text-indigo-400 break-all">{{ settings.acct_default_rounding_difference || 'Belum diatur' }}</dd>
                            </div>
                            <div class="py-3 flex items-center justify-between gap-4">
                                <dt class="text-gray-500 shrink-0">PPN Masukan (VAT In - PKP)</dt>
                                <dd class="font-mono text-right text-indigo-600 dark:text-indigo-400 break-all">{{ settings.acct_default_vat_in || 'Belum diatur' }}</dd>
                            </div>
                            <div class="py-3 flex items-center justify-between gap-4">
                                <dt class="text-gray-500 shrink-0">PPN Keluaran (VAT Out - PKP)</dt>
                                <dd class="font-mono text-right text-indigo-600 dark:text-indigo-400 break-all">{{ settings.acct_default_vat_out || 'Belum diatur' }}</dd>
                            </div>
                            <div class="py-3 flex items-center justify-between gap-4">
                                <dt class="text-gray-500 shrink-0">Pendapatan Lain-lain</dt>
                                <dd class="font-mono text-right text-indigo-600 dark:text-indigo-400 break-all">{{ settings.acct_default_other_income || 'Belum diatur' }}</dd>
                            </div>
                            <div class="py-3 flex items-center justify-between gap-4">
                                <dt class="text-gray-500 shrink-0">Laba/Rugi Pelepasan Aset</dt>
                                <dd class="font-mono text-right text-indigo-600 dark:text-indigo-400 break-all">{{ settings.acct_default_asset_disposal_gain_loss || 'Belum diatur' }}</dd>
                            </div>
                            <div class="py-3 flex items-center justify-between gap-4">
                                <dt class="text-gray-500 shrink-0">Laba/Rugi Selisih Kurs</dt>
                                <dd class="font-mono text-right text-indigo-600 dark:text-indigo-400 break-all">{{ settings.acct_default_forex_gain_loss || 'Belum diatur' }}</dd>
                            </div>
                        </dl>
                        <div class="mt-4 text-center">
                            <Link :href="route('admin.settings.edit')" class="text-xs font-bold text-blue-600 hover:underline dark:text-blue-400">
                                Lihat / Edit Seluruh Pemetaan COA &rarr;
                            </Link>
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
