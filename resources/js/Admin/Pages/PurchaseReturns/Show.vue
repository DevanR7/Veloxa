<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';

import { 
    RotateCcw, Store, FileText, Calendar, 
    Calculator, Trash2, Printer, CheckCircle2 
} from 'lucide-vue-next';

const props = defineProps({
    purchaseReturn: Object
});

const confirm = useConfirm();

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const deleteReturn = () => {
    confirm.require({
        message: 'Batal dan Hapus Surat Jalan Retur ini? Stok barang yang dikembalikan akan masuk kembali ke sistem dan hutang dikembalikan seperti semula.',
        header: 'Hapus Dokumen Retur',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.purchase-returns.destroy', props.purchaseReturn.return_id))
    });
};

const actionMenuItems = [
    { label: 'Cetak Surat Jalan Retur', icon: Printer, command: () => alert('Fitur Cetak PDF sedang dibangun.') },
    { label: 'Batal & Hapus', icon: Trash2, class: 'text-red-600 dark:text-red-400', command: () => deleteReturn() }
];
</script>

<template>
    <Head :title="`Retur PO: ${purchaseReturn.return_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Surat Jalan Retur: ${purchaseReturn.return_number}`" subtitle="Dokumen pengembalian fisik barang ke pihak vendor.">
            <div class="flex items-center gap-2">
                <ActionMenu :items="actionMenuItems" label="Opsi" />
                <BackButton :href="route('admin.purchase-returns.index')" />
            </div>
        </PageHeader>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            
            <CardWrapper class="lg:col-span-2">
                <CardSection title="Informasi Relasi Dokumen" :icon="FileText">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
                        <div class="space-y-3">
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <span class="text-gray-500">Nomor Retur Sistem:</span>
                                <span class="font-bold font-mono text-gray-900 dark:text-white">{{ purchaseReturn.return_number }}</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <span class="text-gray-500">Tanggal Pengembalian:</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ formatDate(purchaseReturn.return_date) }}</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <span class="text-gray-500">Dibuat Oleh:</span>
                                <span class="font-medium">{{ purchaseReturn.user?.full_name || 'Admin' }}</span>
                            </div>
                        </div>
                        
                        <div class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-xl border border-gray-200 dark:border-gray-700">
                            <div class="flex items-start gap-3 mb-3">
                                <Store class="text-indigo-500 shrink-0 mt-0.5" :size="20"/>
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500">Supplier Vendor</p>
                                    <p class="font-bold text-base text-gray-900 dark:text-white">{{ purchaseReturn.supplier?.supplier_name }}</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3 pt-3 border-t border-gray-200 dark:border-gray-700">
                                <FileText class="text-blue-500 shrink-0 mt-0.5" :size="20"/>
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500">Referensi PO Asal</p>
                                    <Link :href="route('admin.purchase-orders.show', purchaseReturn.purchase_order_id)" class="font-bold text-blue-600 hover:underline flex items-center gap-1">
                                        {{ purchaseReturn.purchaseOrder?.po_number }}
                                        <ArrowRight :size="12" />
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </CardSection>
            </CardWrapper>

            <CardWrapper class="h-fit">
                <CardSection title="Kalkulasi Dana Retur" :icon="Calculator" class="h-full">
                    <div class="p-4 bg-green-50 dark:bg-green-900/10 border border-green-200 dark:border-green-800/50 rounded-xl mb-4">
                        <p class="text-xs text-green-700 dark:text-green-400 font-bold uppercase tracking-widest mb-1 flex items-center gap-1.5"><CheckCircle2 :size="14"/> Nilai Barang Dikembalikan</p>
                        <h3 class="text-3xl font-black text-green-600 dark:text-green-500">{{ formatCurrency(purchaseReturn.total_amount) }}</h3>
                    </div>

                    <div class="space-y-1 text-sm">
                        <p class="text-gray-500 text-xs">Penanganan Uang Retur:</p>
                        <div class="p-2 bg-gray-100 dark:bg-gray-800 rounded border border-gray-200 dark:border-gray-700 font-bold text-gray-800 dark:text-gray-200 text-center">
                            {{ purchaseReturn.return_handling_type === 'deduct_invoice' ? 'Potong Sisa Tagihan PO (-)' : 'Dititip ke Deposit Supplier (+)' }}
                        </div>
                    </div>
                </CardSection>
            </CardWrapper>
        </div>

        <CardWrapper class="mb-6">
            <CardSection title="Rincian Barang yang Diretur" :icon="RotateCcw">
                <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-xl mt-2 custom-scrollbar">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
                        <thead class="text-[11px] text-gray-700 uppercase bg-gray-100 dark:bg-gray-800 dark:text-gray-300">
                            <tr>
                                <th class="px-4 py-3 border-b dark:border-gray-700 w-10 text-center">#</th>
                                <th class="px-4 py-3 border-b dark:border-gray-700">Produk</th>
                                <th class="px-4 py-3 border-b dark:border-gray-700 text-center border-x border-gray-200 dark:border-gray-700 bg-amber-50 dark:bg-amber-900/10">Qty Keluar</th>
                                <th class="px-4 py-3 border-b dark:border-gray-700 text-right">Nilai / Unit (Netto)</th>
                                <th class="px-4 py-3 border-b dark:border-gray-700 text-right font-bold text-gray-900 dark:text-gray-200">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                            <tr v-for="(item, index) in purchaseReturn.items" :key="item.item_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                                <td class="px-4 py-3 text-center text-xs font-bold text-gray-400">{{ index + 1 }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-gray-900 dark:text-white">{{ item.product?.product_name }}</div>
                                    <div class="text-[10px] font-mono text-gray-500 mt-0.5">{{ item.product?.product_code }}</div>
                                </td>
                                <td class="px-4 py-3 text-center font-bold text-amber-700 dark:text-amber-500 border-x border-gray-100 dark:border-gray-800 bg-amber-50/50 dark:bg-amber-900/5">
                                    {{ item.quantity }} <span class="text-[10px] font-normal ml-0.5 uppercase">{{ item.product?.unit?.name || 'Unit' }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">{{ formatCurrency(item.price_per_unit) }}</td>
                                <td class="px-4 py-3 text-right font-black text-gray-900 dark:text-white text-base">{{ formatCurrency(item.subtotal) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardSection>
        </CardWrapper>

        <CardWrapper>
            <CardSection title="Catatan & Alasan Retur" :icon="FileText">
                <div class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-xl border border-gray-200 dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300 min-h-[100px] whitespace-pre-wrap">
                    {{ purchaseReturn.notes || 'Tidak ada catatan retur yang dilampirkan.' }}
                </div>
            </CardSection>
        </CardWrapper>

    </AuthenticatedLayout>
</template>
