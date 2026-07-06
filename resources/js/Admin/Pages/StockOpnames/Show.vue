<script setup>
import { ref, computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import Column from 'primevue/column';
import BackButton from '@/Components/UI/BackButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import Modal from '@/Components/UI/Modal.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';

import { ClipboardCheck, Store, Calendar, User, Sigma, DownloadCloud, AlertTriangle, Info, Trash2, XCircle } from 'lucide-vue-next';

const props = defineProps({
    stockOpname: Object
});

const confirm = useConfirm();

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

// Memfilter hanya item yang ada perbedaan stok agar tabel tidak penuh dengan data yang sama
const discrepancyItems = props.stockOpname.items.filter(i => Math.abs(i.difference) > 0);

const isCancelled = computed(() => props.stockOpname.status === 'cancelled');

const cancelForm = useForm({
    cancel_reason: ''
});
const isCancelModalVisible = ref(false);

const openCancelModal = () => {
    cancelForm.reset();
    isCancelModalVisible.value = true;
};

const submitCancel = () => {
    cancelForm.delete(route('admin.stock-opnames.destroy', props.stockOpname.opname_id), {
        preserveScroll: true,
        onSuccess: () => {
            isCancelModalVisible.value = false;
        }
    });
};

const forceDeleteOpname = () => {
    confirm.require({
        message: 'HAPUS PERMANEN Stock Opname ini? Data opname dan log pembatalannya akan dihapus secara fisik dari database. Tindakan ini tidak dapat dibatalkan.',
        header: 'Force Delete Stock Opname',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.stock-opnames.forceDelete', props.stockOpname.opname_id))
    });
};

const actionMenuItems = computed(() => {
    const items = [];

    if (isCancelled.value) {
        items.push({
            label: 'Hapus Permanen',
            icon: Trash2,
            command: forceDeleteOpname,
            class: 'text-red-600 dark:text-red-400 font-bold'
        });
    } else {
        items.push({
            label: 'Batalkan/Reversal',
            icon: XCircle,
            class: 'text-red-600 dark:text-red-400',
            command: openCancelModal
        });
    }

    return items;
});
</script>

<template>
    <Head :title="`Detail Opname ${stockOpname.opname_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Lembar Opname: ${stockOpname.opname_number}`" subtitle="Rincian penyesuaian stok dan nilai jurnal akuntansi yang tercipta.">
            <div class="flex items-center gap-2">
                <ActionMenu :items="actionMenuItems" label="Opsi" />
                <BackButton :href="route('admin.stock-opnames.index')" label="Kembali ke Riwayat" />
            </div>
        </PageHeader>

        <div v-if="isCancelled" class="mb-6 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 p-4 rounded-lg flex flex-col md:flex-row items-start gap-4">
            <div class="flex items-start gap-3 flex-1">
                <XCircle class="text-red-500 shrink-0 mt-0.5" />
                <div>
                    <h4 class="font-bold text-red-800 dark:text-red-400">Stock Opname Dibatalkan</h4>
                    <p class="text-xs text-red-700 dark:text-red-300 mt-0.5">Dokumen ini telah divoid. Penyesuaian stok telah dikembalikan dan jurnal terkait telah di-reverse otomatis.</p>
                    
                    <div v-if="stockOpname.cancellation_log" class="mt-3 bg-white/60 dark:bg-gray-800/60 p-3 rounded border border-red-100 dark:border-red-900/50 text-sm">
                        <div class="grid grid-cols-[100px_1fr] gap-1">
                            <span class="text-red-800/70 dark:text-red-400/70 font-medium">Dibatalkan Oleh:</span>
                            <span class="text-red-900 dark:text-red-300 font-bold">{{ stockOpname.cancellation_log.user?.full_name || 'Sistem' }}</span>
                            
                            <span class="text-red-800/70 dark:text-red-400/70 font-medium">Tanggal Batal:</span>
                            <span class="text-red-900 dark:text-red-300">{{ new Date(stockOpname.cancellation_log.created_at).toLocaleString('id-ID') }}</span>
                            
                            <span class="text-red-800/70 dark:text-red-400/70 font-medium">Alasan:</span>
                            <span class="text-red-900 dark:text-red-300 italic">"{{ stockOpname.cancellation_log.cancel_reason }}"</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            
            <div class="lg:col-span-1 space-y-6">
                
                <div class="p-4 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg flex items-start gap-3 shadow-sm">
                    <Info class="text-blue-500 shrink-0 mt-0.5" :size="20" />
                    <div>
                        <h4 class="text-sm font-bold text-blue-800 dark:text-blue-400">Informasi Jurnal Otomatis</h4>
                        <p class="text-xs text-blue-700 dark:text-blue-300 mt-1 leading-relaxed">
                            Pencatatan opname ini telah mengunci (lock) data persediaan. Selisih lebih akan dicatat sebagai pendapatan lain-lain, sedangkan selisih kurang akan dibebankan sebagai kerugian selisih stok sesuai metode <strong>Average Cost</strong> saat opname dilakukan.
                        </p>
                    </div>
                </div>
                <CardWrapper class="p-6">
                    <div class="flex items-center gap-2 mb-6 border-b pb-3 dark:border-gray-700">
                        <ClipboardCheck class="text-blue-500" :size="20"/>
                        <h3 class="font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider text-sm">Header Dokumen</h3>
                    </div>

                    <div class="space-y-5 text-sm">
                        <div class="flex items-start gap-3">
                            <Calendar class="text-gray-400 mt-0.5" :size="16" />
                            <div>
                                <p class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-0.5">Tanggal Pelaksanaan</p>
                                <p class="font-semibold text-gray-900 dark:text-white">{{ formatDate(stockOpname.opname_date) }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <Store class="text-gray-400 mt-0.5" :size="16" />
                            <div>
                                <p class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-0.5">Lokasi Gudang</p>
                                <p class="font-semibold text-gray-900 dark:text-white">{{ stockOpname.branch?.name || 'Kantor Pusat (HQ)' }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <User class="text-gray-400 mt-0.5" :size="16" />
                            <div>
                                <p class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-0.5">Petugas Input</p>
                                <p class="font-semibold text-gray-900 dark:text-white">{{ stockOpname.user?.full_name || 'Sistem' }}</p>
                            </div>
                        </div>
                    </div>
                </CardWrapper>

                <CardWrapper class="p-6" :class="stockOpname.total_adjustment_value === 0 ? 'bg-gray-50 dark:bg-gray-800/50' : (stockOpname.total_adjustment_value > 0 ? 'bg-green-50 border-green-200 dark:bg-green-900/10' : 'bg-red-50 border-red-200 dark:bg-red-900/10')">
                    <div class="flex items-center gap-2 mb-2">
                        <Sigma :size="20" :class="stockOpname.total_adjustment_value === 0 ? 'text-gray-500' : (stockOpname.total_adjustment_value > 0 ? 'text-green-500' : 'text-red-500')" />
                        <h3 class="font-bold uppercase tracking-wider text-sm" :class="stockOpname.total_adjustment_value === 0 ? 'text-gray-700 dark:text-gray-300' : (stockOpname.total_adjustment_value > 0 ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400')">
                            Nilai Penyesuaian (Jurnal)
                        </h3>
                    </div>
                    <p class="text-3xl font-black mt-2" :class="stockOpname.total_adjustment_value === 0 ? 'text-gray-900 dark:text-white' : (stockOpname.total_adjustment_value > 0 ? 'text-green-700 dark:text-green-500' : 'text-red-700 dark:text-red-500')">
                        {{ formatCurrency(Math.abs(stockOpname.total_adjustment_value)) }}
                    </p>
                    <p class="text-xs font-semibold mt-2 px-2 py-1 rounded w-fit uppercase" :class="stockOpname.total_adjustment_value === 0 ? 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300' : (stockOpname.total_adjustment_value > 0 ? 'bg-green-200 text-green-800 dark:bg-green-900/50 dark:text-green-300' : 'bg-red-200 text-red-800 dark:bg-red-900/50 dark:text-red-300')">
                        {{ stockOpname.total_adjustment_value === 0 ? 'Balance' : (stockOpname.total_adjustment_value > 0 ? 'SURPLUS / GAIN' : 'DEFISIT / LOSS') }}
                    </p>
                </CardWrapper>

                <div v-if="stockOpname.notes" class="p-4 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg">
                    <p class="text-xs font-bold text-yellow-700 dark:text-yellow-500 uppercase tracking-widest mb-1 flex items-center gap-1.5"><AlertTriangle :size="14" /> Catatan Auditor</p>
                    <p class="text-sm text-yellow-800 dark:text-yellow-400 leading-relaxed">{{ stockOpname.notes }}</p>
                </div>
            </div>

            <div class="lg:col-span-2">
                <CardWrapper class="p-6 h-full">
                    <div class="flex items-center justify-between mb-4 border-b pb-3 dark:border-gray-700">
                        <h3 class="font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider text-sm flex items-center gap-2">
                            <AlertTriangle class="text-orange-500" :size="18" /> Rincian Ketidaksesuaian Fisik (Discrepancy)
                        </h3>
                    </div>

                    <div v-if="discrepancyItems.length === 0" class="flex flex-col items-center justify-center py-16 text-center border border-dashed rounded-lg border-green-300 bg-green-50 dark:bg-green-900/10 dark:border-green-800">
                        <ClipboardCheck :size="48" class="text-green-400 mb-3" />
                        <h4 class="font-bold text-green-700 dark:text-green-400">Pengecekan Sempurna!</h4>
                        <p class="text-sm text-green-600 dark:text-green-500 mt-1">Tidak ditemukan selisih barang pada proses opname ini.</p>
                    </div>

                    <DataTable v-else :value="discrepancyItems" dataKey="opname_item_id" :paginator="false" class="text-sm">
                        <Column header="Produk">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-bold text-gray-900 dark:text-gray-100">{{ data.product?.product_name }}</span>
                                    <span class="text-[10px] font-mono text-gray-500">{{ data.product?.product_code }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column header="Sistem" align="center">
                            <template #body="{ data }"><span class="text-gray-500 font-medium">{{ data.system_qty }}</span></template>
                        </Column>
                        <Column header="Fisik" align="center">
                            <template #body="{ data }"><span class="font-bold text-gray-900 dark:text-white">{{ data.physical_qty }}</span></template>
                        </Column>
                        <Column header="Selisih Qty" align="center">
                            <template #body="{ data }">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold" :class="data.difference < 0 ? 'text-red-600 bg-red-50' : 'text-green-600 bg-green-50'">
                                    {{ data.difference > 0 ? '+' : '' }}{{ data.difference }} {{ data.product?.unit?.name }}
                                </span>
                            </template>
                        </Column>
                        <Column header="HPP/Unit" align="right">
                            <template #body="{ data }"><span class="text-gray-500 text-[11px]">{{ formatCurrency(data.cost_per_unit) }}</span></template>
                        </Column>
                        <Column header="Nilai Selisih" align="right">
                            <template #body="{ data }">
                                <span class="font-bold" :class="data.adjustment_value < 0 ? 'text-red-600' : 'text-green-600'">
                                    {{ data.adjustment_value > 0 ? '+' : '' }}{{ formatCurrency(data.adjustment_value) }}
                                </span>
                            </template>
                        </Column>
                    </DataTable>

                </CardWrapper>
            </div>

        </div>
        
        <Modal :show="isCancelModalVisible" @close="isCancelModalVisible = false" maxWidth="md">
            <div class="p-6">
                <div class="flex items-center gap-3 mb-4 text-red-600">
                    <XCircle class="w-8 h-8" />
                    <h2 class="text-lg font-bold">Batalkan Stock Opname</h2>
                </div>
                
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                    Tindakan ini akan mengembalikan stok fisik dan me-reversal jurnal akuntansi yang telah dibuat.
                </p>

                <form @submit.prevent="submitCancel">
                    <div class="mb-4">
                        <TextareaInput 
                            v-model="cancelForm.cancel_reason" 
                            label="Alasan Pembatalan *" 
                            placeholder="Contoh: Kesalahan input qty fisik, salah tanggal..." 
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

