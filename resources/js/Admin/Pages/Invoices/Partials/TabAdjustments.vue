<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { useConfirm } from 'primevue/useconfirm';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import { Plus, Calculator, FileSearch, RotateCcw, Sparkles, FileEdit } from 'lucide-vue-next';
import AdjustmentDetailModal from '@/Admin/Pages/Shared/AdjustmentDetailModal.vue';

const props = defineProps({
    invoice: Object,
    tabData: Array,
    isLoading: Boolean,
});

const confirm = useConfirm();

const formatCurrency = (val, currency = 'IDR') => new Intl.NumberFormat('id-ID', { style: 'currency', currency: currency, minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const showOptionModal = ref(false);

const createManual = () => {
    showOptionModal.value = false;
    router.get(route('admin.invoice-adjustments.create.manual', props.invoice.invoice_id));
};

const createAuto = () => {
    showOptionModal.value = false;
    router.get(route('admin.invoice-adjustments.create.auto', props.invoice.invoice_id));
};

const confirmRollbackAdjustment = (adj) => {
    confirm.require({
        message: 'Apakah Anda yakin ingin membatalkan (Undo) nota penyesuaian ini? Sistem akan mengembalikan saldo, stok (jika ada), dan tagihan faktur ke kondisi sebelum penyesuaian ini dibuat.',
        header: 'Konfirmasi Undo Penyesuaian',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => {
            router.delete(route('admin.invoice-adjustments.destroy', adj.adjustment_id), {
                preserveScroll: true
            });
        }
    });
};

const showDetailModal = ref(false);
const selectedAdjustment = ref(null);

const openDetailModal = (item) => {
    selectedAdjustment.value = item;
    showDetailModal.value = true;
};

const closeDetailModal = () => {
    showDetailModal.value = false;
    setTimeout(() => {
        selectedAdjustment.value = null;
    }, 300); // Wait for modal animation
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-4 mb-4">
            <div>
                <h4 class="font-bold text-gray-900 dark:text-white">Penyesuaian Nilai Faktur (Adjustment)</h4>
                <p class="text-xs text-gray-500 mt-0.5">Nota Debit/Kredit untuk koreksi nilai piutang secara akuntansi.</p>
            </div>
            
            <div v-if="invoice.status !== 'cancelled'" class="flex flex-wrap gap-2 shrink-0">
                <PrimaryButton 
                    :icon="Plus" 
                    label="Buat Penyesuaian" 
                    class="!text-xs !py-1.5 !bg-amber-600 hover:!bg-amber-700 !border-amber-600 justify-center shadow-sm" 
                    @click="showOptionModal = true"
                />
            </div>
        </div>

        <div v-if="tabData.length === 0 && !isLoading" class="text-center py-8 text-gray-500 text-sm italic border border-dashed rounded-lg dark:border-gray-700">
            <Calculator :size="48" class="mx-auto mb-3 opacity-20" />
            <p>Tidak ada rekaman penyesuaian/koreksi.</p>
        </div>
        <div v-else class="space-y-3">
            <div v-for="item in tabData" :key="item.adjustment_id" class="flex flex-col sm:flex-row sm:items-center justify-between p-4 bg-gray-50 dark:bg-gray-800/30 rounded-lg border border-gray-200 dark:border-gray-700 gap-4 shadow-sm transition-colors hover:border-blue-300 dark:hover:border-blue-800">
                <div class="flex items-start gap-4 flex-1">
                    <div class="w-12 h-12 rounded-full flex items-center justify-center shrink-0" :class="item.type === 'debit_note' ? 'bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400' : 'bg-orange-100 text-orange-600 dark:bg-orange-900/30 dark:text-orange-400'">
                        <Calculator :size="20" />
                    </div>
                    <div class="flex flex-col gap-1 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-lg text-gray-900 dark:text-white" :class="item.type === 'debit_note' ? 'text-blue-600 dark:text-blue-400' : 'text-orange-600 dark:text-orange-400'">
                                {{ item.type === 'debit_note' ? '+' : '-' }} {{ formatCurrency(item.amount, 'IDR') }}
                            </span>
                            <span class="text-[9px] px-2 py-0.5 rounded font-bold uppercase" :class="item.type === 'debit_note' ? 'bg-blue-100 text-blue-700 border border-blue-200' : 'bg-orange-100 text-orange-700 border border-orange-200'">
                                {{ item.type.replace('_', ' ') }}
                            </span>
                            <span class="text-[9px] text-gray-500 font-mono flex items-center gap-1">
                                &bull; {{ item.is_calculation_adjustment ? 'MANUAL' : 'SISTEM (AUTO)' }}
                            </span>
                        </div>
                        <span class="text-xs text-gray-600 dark:text-gray-400 mt-1">
                            Tanggal: <strong>{{ formatDate(item.adjustment_date) }}</strong>
                        </span>
                        <span class="text-[10px] text-gray-500 italic mt-0.5 leading-tight">{{ item.reason }}</span>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="flex flex-row sm:flex-col items-center sm:items-end gap-2 sm:shrink-0 w-full sm:w-auto pt-3 sm:pt-0 border-t sm:border-t-0 border-gray-150 dark:border-gray-800">
                    <SecondaryButton 
                        v-if="!item.is_calculation_adjustment"
                        :icon="FileSearch" 
                        title="Lihat Audit Detail" 
                        class="!p-2 w-full sm:w-auto justify-center" 
                        @click="openDetailModal(item)"
                    />
                    <SecondaryButton 
                        v-if="invoice.status !== 'cancelled' && !item.reason?.includes('System: Pindah overpayment')"
                        :icon="RotateCcw" 
                        title="Batalkan / Undo" 
                        class="!p-2 hover:!text-red-650 hover:!border-red-300 dark:hover:!text-red-400 dark:hover:!border-red-900 transition-colors w-full sm:w-auto justify-center" 
                        @click="confirmRollbackAdjustment(item)"
                    />
                </div>
            </div>
        </div>

        <AdjustmentDetailModal 
            :show="showDetailModal" 
            :adjustment="selectedAdjustment" 
            @close="closeDetailModal" 
        />

        <!-- Bottom Sheet Opsi Penyesuaian -->
        <BottomSheet :show="showOptionModal" header="Pilih Jenis Penyesuaian Dokumen" maxWidth="34rem" @close="showOptionModal = false">
            <div class="space-y-4 pt-1 pb-2">
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Pilih metode penyesuaian yang ingin dilakukan pada faktur ini:
                </p>

                <div class="grid grid-cols-1 gap-3">
                    <!-- Opsi 1: Revisi Otomatis -->
                    <button 
                        type="button"
                        @click="createAuto"
                        class="flex items-start gap-4 p-4 rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50/50 dark:bg-amber-950/20 hover:bg-amber-100/70 dark:hover:bg-amber-950/40 text-left transition-all group shadow-xs hover:shadow-md cursor-pointer"
                    >
                        <div class="p-2.5 rounded-lg bg-amber-500 text-white shrink-0 group-hover:scale-105 transition-transform shadow-xs">
                            <Sparkles :size="22" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <h5 class="font-bold text-sm text-gray-900 dark:text-white group-hover:text-amber-700 dark:group-hover:text-amber-400 transition-colors">
                                    Revisi Otomatis (Rincian & Atribut)
                                </h5>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-amber-200/80 text-amber-900 dark:bg-amber-900/60 dark:text-amber-300">
                                    Sistem Auto
                                </span>
                            </div>
                            <p class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed">
                                Edit kuantitas item, harga, diskon, atau atribut faktur. Sistem akan otomatis menghitung selisih dan menerbitkan Debit/Credit Note.
                            </p>
                        </div>
                    </button>

                    <!-- Opsi 2: Revisi Manual -->
                    <button 
                        type="button"
                        @click="createManual"
                        class="flex items-start gap-4 p-4 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/40 hover:bg-gray-50 dark:hover:bg-gray-800/70 text-left transition-all group shadow-xs hover:shadow-md cursor-pointer"
                    >
                        <div class="p-2.5 rounded-lg bg-slate-700 text-white shrink-0 group-hover:scale-105 transition-transform shadow-xs">
                            <FileEdit :size="22" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <h5 class="font-bold text-sm text-gray-900 dark:text-white group-hover:text-gray-700 dark:group-hover:text-gray-300 transition-colors">
                                    Revisi Manual (Jurnal Langsung)
                                </h5>
                                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                    Manual
                                </span>
                            </div>
                            <p class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed">
                                Masukkan nominal Debit Note / Credit Note dan tentukan akun jurnal akuntansi secara langsung.
                            </p>
                        </div>
                    </button>
                </div>

                <div class="pt-3 border-t border-gray-100 dark:border-gray-800 flex justify-end">
                    <SecondaryButton label="Batal" @click="showOptionModal = false" class="text-xs" />
                </div>
            </div>
        </BottomSheet>
    </div>
</template>

