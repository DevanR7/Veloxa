<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import Modal from '@/Components/UI/Modal.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';

import { 
    ArrowRightLeft, FileText, Package, Trash2, Wallet, 
    Contact, Stamp, Calendar, Calculator, Printer, CheckCircle2,
    ArrowRight, XCircle
} from 'lucide-vue-next';

const props = defineProps({
    invoiceReturn: Object,
});

const confirm = useConfirm();

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const isCancelled = computed(() => props.invoiceReturn.status === 'cancelled');

const cancelForm = useForm({
    cancel_reason: ''
});
const isCancelModalVisible = ref(false);

const openCancelModal = () => {
    cancelForm.reset();
    isCancelModalVisible.value = true;
};

const submitCancel = () => {
    cancelForm.delete(route('admin.invoice-returns.destroy', props.invoiceReturn.return_id), {
        preserveScroll: true,
        onSuccess: () => {
            isCancelModalVisible.value = false;
        }
    });
};

const forceDeleteReturn = () => {
    confirm.require({
        message: 'HAPUS PERMANEN Retur ini? Data retur dan log pembatalannya akan dihapus secara fisik dari database. Tindakan ini tidak dapat dibatalkan.',
        header: 'Force Delete Retur Penjualan',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.invoice-returns.forceDelete', props.invoiceReturn.return_id))
    });
};

const actionMenuItems = computed(() => {
    const items = [
        { label: 'Cetak Nota Retur', icon: Printer, command: () => alert('Fitur Cetak PDF sedang dibangun.') }
    ];

    if (isCancelled.value) {
        items.push({
            label: 'Hapus Permanen',
            icon: Trash2,
            command: forceDeleteReturn,
            class: 'text-red-600 dark:text-red-400 font-bold'
        });
    } else {
        items.push({
            label: 'Batalkan Retur (Undo)',
            icon: XCircle,
            class: 'text-red-600 dark:text-red-400',
            command: openCancelModal
        });
    }

    return items;
});
</script>

<template>
    <Head :title="`Retur: ${invoiceReturn.return_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Dokumen Retur: ${invoiceReturn.return_number}`" subtitle="Bukti pengembalian fisik barang dan pemotongan finansial piutang.">
            <div class="flex items-center gap-2">
                <ActionMenu :items="actionMenuItems" label="Opsi" />
                <BackButton :href="route('admin.invoice-returns.index')" />
            </div>
        </PageHeader>

        <div v-if="isCancelled" class="mb-6 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 p-4 rounded-lg flex flex-col md:flex-row items-start gap-4">
            <div class="flex items-start gap-3 flex-1">
                <XCircle class="text-red-500 shrink-0 mt-0.5" />
                <div>
                    <h4 class="font-bold text-red-800 dark:text-red-400">Retur Penjualan Dibatalkan</h4>
                    <p class="text-xs text-red-700 dark:text-red-300 mt-0.5">Dokumen ini telah divoid. Stok barang telah dikembalikan dan jurnal terkait telah di-reverse otomatis.</p>
                    
                    <div v-if="invoiceReturn.cancellation_log" class="mt-3 bg-white/60 dark:bg-gray-800/60 p-3 rounded border border-red-100 dark:border-red-900/50 text-sm">
                        <div class="grid grid-cols-[100px_1fr] gap-1">
                            <span class="text-red-800/70 dark:text-red-400/70 font-medium">Dibatalkan Oleh:</span>
                            <span class="text-red-900 dark:text-red-300 font-bold">{{ invoiceReturn.cancellation_log.user?.full_name || 'Sistem' }}</span>
                            
                            <span class="text-red-800/70 dark:text-red-400/70 font-medium">Tanggal Batal:</span>
                            <span class="text-red-900 dark:text-red-300">{{ new Date(invoiceReturn.cancellation_log.created_at).toLocaleString('id-ID') }}</span>
                            
                            <span class="text-red-800/70 dark:text-red-400/70 font-medium">Alasan:</span>
                            <span class="text-red-900 dark:text-red-300 italic">"{{ invoiceReturn.cancellation_log.cancel_reason }}"</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            
            <CardWrapper class="lg:col-span-2">
                <CardSection title="Informasi Relasi Dokumen" :icon="FileText">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
                        <div class="space-y-3">
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <span class="text-gray-500">Nomor Retur Sistem:</span>
                                <span class="font-bold font-mono text-gray-900 dark:text-white">{{ invoiceReturn.return_number }}</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <span class="text-gray-500">Tanggal Retur Klien:</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ formatDate(invoiceReturn.return_date) }}</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <span class="text-gray-500">Dibuat Oleh:</span>
                                <span class="font-medium text-gray-900 dark:text-white">{{ invoiceReturn.user?.full_name || 'System' }}</span>
                            </div>
                        </div>
                        
                        <div class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700">
                            <div class="flex items-start gap-3 mb-3">
                                <Contact class="text-red-500 shrink-0 mt-0.5" :size="20"/>
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500">Klien Pembeli</p>
                                    <p class="font-bold text-base text-gray-900 dark:text-white">{{ invoiceReturn.client?.client_name }}</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3 pt-3 border-t border-gray-200 dark:border-gray-700">
                                <FileText class="text-blue-500 shrink-0 mt-0.5" :size="20"/>
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500">Referensi Faktur Asal</p>
                                    <Link :href="route('admin.invoices.show', invoiceReturn.invoice_id)" class="font-bold text-blue-600 hover:underline flex items-center gap-1">
                                        {{ invoiceReturn.invoice?.invoice_number }}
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
                    <div class="p-4 bg-red-50 dark:bg-red-900/10 border border-red-200 dark:border-red-800/50 rounded-lg mb-4">
                        <p class="text-xs text-red-700 dark:text-red-400 font-bold uppercase tracking-widest mb-1 flex items-center gap-1.5"><CheckCircle2 :size="14"/> Total Pengurang Tagihan</p>
                        <h3 class="text-3xl font-black text-red-600 dark:text-red-500">{{ formatCurrency(invoiceReturn.total_amount) }}</h3>
                    </div>

                    <div class="space-y-1 text-sm">
                        <p class="text-gray-500 text-xs">Penanganan Uang Retur:</p>
                        <div class="p-2 bg-gray-100 dark:bg-gray-800 rounded border border-gray-200 dark:border-gray-700 font-bold text-gray-800 dark:text-gray-200 text-center">
                            {{ invoiceReturn.return_handling_type === 'deduct_invoice' ? 'Potong Sisa Tagihan Faktur (-)' : 'Dititip ke Deposit Klien (+)' }}
                        </div>
                    </div>
                </CardSection>
            </CardWrapper>
        </div>

        <CardWrapper class="mb-6">
            <CardSection title="Rincian Barang Fisik yang Dikembalikan" :icon="Package">
                <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg mt-2 custom-scrollbar">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
                        <thead class="text-[11px] text-gray-700 uppercase bg-gray-100 dark:bg-gray-800 dark:text-gray-300">
                            <tr>
                                <th class="px-4 py-3 border-b dark:border-gray-700 w-10 text-center">#</th>
                                <th class="px-4 py-3 border-b dark:border-gray-700">Produk</th>
                                <th class="px-4 py-3 border-b dark:border-gray-700 text-center border-x border-gray-200 dark:border-gray-700 bg-red-50 dark:bg-red-900/10">Qty Kembali</th>
                                <th class="px-4 py-3 border-b dark:border-gray-700 text-right">Nilai / Unit (Netto)</th>
                                <th class="px-4 py-3 border-b dark:border-gray-700 text-right font-bold text-gray-900 dark:text-gray-200">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                            <tr v-for="(item, index) in invoiceReturn.items" :key="item.item_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                                <td class="px-4 py-3 text-center text-xs font-bold text-gray-400">{{ index + 1 }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-gray-900 dark:text-white">{{ item.product?.product_name }}</div>
                                    <div class="text-[10px] font-mono text-gray-500 mt-0.5">{{ item.product?.product_code }}</div>
                                </td>
                                <td class="px-4 py-3 text-center font-bold text-red-700 dark:text-red-500 border-x border-gray-100 dark:border-gray-800 bg-red-50/50 dark:bg-red-900/5">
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
                <div class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300 min-h-[100px] whitespace-pre-wrap">
                    {{ invoiceReturn.notes || 'Tidak ada catatan retur yang dilampirkan.' }}
                </div>
            </CardSection>
        </CardWrapper>

        <Modal :show="isCancelModalVisible" @close="isCancelModalVisible = false" maxWidth="md">
            <div class="p-6">
                <div class="flex items-center gap-3 mb-4 text-red-600">
                    <XCircle class="w-8 h-8" />
                    <h2 class="text-lg font-bold">Batalkan Retur Penjualan</h2>
                </div>
                
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                    Tindakan ini akan membatalkan retur, menarik kembali stok yang sudah ditambah, dan membalikkan (reverse) jurnal akuntansi terkait.
                </p>

                <form @submit.prevent="submitCancel">
                    <div class="mb-4">
                        <TextareaInput 
                            v-model="cancelForm.cancel_reason" 
                            label="Alasan Pembatalan *" 
                            placeholder="Contoh: Salah input barang retur, salah invoice..." 
                            :rows="3"
                            :errorMessage="cancelForm.errors.cancel_reason"
                            required
                        />
                    </div>
                    
                    <div class="flex justify-end gap-3 mt-6">
                        <SecondaryButton type="button" @click="isCancelModalVisible = false" label="Tutup" />
                        <PrimaryButton 
                            type="submit" 
                            label="Konfirmasi Batal" 
                            :icon="XCircle"
                            :isLoading="cancelForm.processing"
                            class="!bg-red-600 hover:!bg-red-700 !border-red-600"
                        />
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
