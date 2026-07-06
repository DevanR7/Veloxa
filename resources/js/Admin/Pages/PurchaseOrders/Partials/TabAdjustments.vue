<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import { Plus, Settings2, ChevronDown, ChevronUp, Package, Truck, RotateCcw, Lock, Calculator, FileSearch } from 'lucide-vue-next';
import AdjustmentDetailModal from '@/Admin/Pages/Shared/AdjustmentDetailModal.vue';

const props = defineProps({
    purchaseOrder: Object,
    isCancelled: Boolean,
});

const formatCurrency = (val, currency = 'IDR') => new Intl.NumberFormat('id-ID', { style: 'currency', currency: currency, minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const confirm = useConfirm();

const expandedAdjustments = ref({});
const toggleAdjustment = (id) => {
    expandedAdjustments.value[id] = !expandedAdjustments.value[id];
};

const createManual = () => {
    router.get(route('admin.purchase-order-adjustments.create.manual', props.purchaseOrder.po_id));
};

const createAuto = () => {
    router.get(route('admin.purchase-order-adjustments.create.auto', props.purchaseOrder.po_id));
};

const confirmRollbackAdjustment = (adj) => {
    confirm.require({
        message: `Batalkan penyesuaian koreksi ini? Sistem akan mengembalikan jumlah stok fisik barang, harga barang di PO, serta membalikkan seluruh jurnal akuntansi persediaan dan hutang dagang ke posisi semula.`,
        header: 'Reversal/Rollback Koreksi',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => {
            router.delete(route('admin.purchase-order-adjustments.destroy', adj.adjustment_id), {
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
    }, 300);
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-4 mb-4">
            <div>
                <h4 class="font-bold text-gray-900 dark:text-white">Penyesuaian Nilai PO (Adjustment)</h4>
                <p class="text-xs text-gray-500 mt-0.5">Nota Debit/Kredit untuk koreksi nilai hutang secara akuntansi.</p>
            </div>
            
            <div v-if="!isCancelled" class="flex flex-wrap gap-2 shrink-0">
                <PrimaryButton 
                    :icon="Plus" 
                    label="Revisi Otomatis (Fisik & Harga)" 
                    class="!text-xs !py-1.5 !bg-amber-600 hover:!bg-amber-700 !border-amber-600 justify-center" 
                    @click="createAuto"
                />
                <SecondaryButton 
                    :icon="Plus" 
                    label="Revisi Manual (Debit/Kredit)" 
                    class="!text-xs !py-1.5 justify-center" 
                    @click="createManual"
                />
            </div>
        </div>

        <div v-if="purchaseOrder.adjustments && purchaseOrder.adjustments.length > 0" class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg custom-scrollbar">
            <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
                <thead class="text-[11px] text-gray-700 uppercase bg-gray-100 dark:bg-gray-800 dark:text-gray-300">
                    <tr>
                        <th class="px-4 py-3 border-b dark:border-gray-700">Tanggal</th>
                        <th class="px-4 py-3 border-b dark:border-gray-700">Tipe</th>
                        <th class="px-4 py-3 border-b dark:border-gray-700">Alasan / Keterangan</th>
                        <th class="px-4 py-3 border-b dark:border-gray-700 text-right">Nominal</th>
                        <th class="px-4 py-3 border-b dark:border-gray-700 w-16 text-center">Audit</th>
                        <th class="px-4 py-3 border-b dark:border-gray-700 w-16 text-center">Reversal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                    <template v-for="adj in purchaseOrder.adjustments" :key="adj.adjustment_id">
                        <tr class="hover:bg-gray-55/50 dark:hover:bg-gray-800/30 transition-colors align-middle">
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">
                                <div class="flex items-center gap-2">
                                    <button 
                                        v-if="adj.details && adj.details.items && adj.details.items.length > 0"
                                        type="button" 
                                        @click="toggleAdjustment(adj.adjustment_id)" 
                                        class="p-1 hover:bg-gray-100 dark:hover:bg-gray-850 rounded text-gray-400 hover:text-gray-600 transition-colors shrink-0"
                                    >
                                        <ChevronDown v-if="!expandedAdjustments[adj.adjustment_id]" :size="14" />
                                        <ChevronUp v-else :size="14" />
                                    </button>
                                    <span>{{ formatDate(adj.adjustment_date) }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-[10px] px-2.5 py-1 rounded-md font-bold uppercase" :class="adj.type === 'debit_note' ? 'bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-900/30 dark:border-blue-800 dark:text-blue-400' : 'bg-red-50 text-red-700 border border-red-200 dark:bg-red-900/30 dark:border-red-800 dark:text-red-400'">
                                    {{ adj.type === 'debit_note' ? 'Debit Note (+)' : 'Credit Note (-)' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-gray-900 dark:text-white">{{ adj.reason }}</div>
                                <div v-if="!adj.is_calculation_adjustment" class="text-[9px] text-amber-600 bg-amber-50 dark:bg-amber-900/20 px-1.5 py-0.5 rounded w-fit font-mono mt-1 font-bold flex items-center gap-1">
                                    <Settings2 :size="10"/> Otomatis Sistem
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right" :class="adj.type === 'debit_note' ? 'text-blue-600 dark:text-blue-400' : 'text-red-650 dark:text-red-400'">
                                <div class="font-bold">
                                    {{ adj.type === 'debit_note' ? '+' : '-' }} {{ formatCurrency(adj.amount, adj.currency_code || 'IDR') }}
                                </div>
                                <div class="text-[10px] text-gray-500 font-normal mt-0.5">
                                    Kurs: {{ Number(adj.exchange_rate || 1).toLocaleString('id-ID') }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <button 
                                    v-if="!adj.is_calculation_adjustment"
                                    @click="openDetailModal(adj)"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 text-[10px] font-bold text-emerald-600 hover:text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 px-2 py-1 rounded transition-colors dark:bg-emerald-900/30 dark:border-emerald-800 dark:text-emerald-400 dark:hover:bg-emerald-900/50 w-20 justify-center"
                                    title="Lihat Detail Audit & Pajak"
                                >
                                    <FileSearch :size="12" /> Audit
                                </button>
                                <span v-else class="text-xs text-gray-400 italic">-</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <button 
                                    v-if="!isCancelled && !adj.reason?.includes('System: Pindah overpayment')" 
                                    @click="confirmRollbackAdjustment(adj)" 
                                    type="button" 
                                    class="inline-flex items-center gap-1.5 text-[10px] font-bold text-red-600 hover:text-red-800 bg-red-50 hover:bg-red-100 border border-red-200 px-2 py-1 rounded transition-colors dark:bg-red-900/30 dark:border-red-800 dark:text-red-400 dark:hover:bg-red-900/50 w-20 justify-center"
                                    title="Batalkan Koreksi & Reversal Jurnal"
                                >
                                    <RotateCcw :size="12" /> Reversal
                                </button>
                                <span v-else class="text-xs text-gray-400 italic font-mono">-</span>
                            </td>
                        </tr>
 
                        <!-- Collapsible Detail Section for Adjustment Items -->
                        <tr v-if="expandedAdjustments[adj.adjustment_id]" class="bg-gray-50/40 dark:bg-gray-800/10">
                            <td colspan="6" class="px-6 py-4 border-b dark:border-gray-800">
                                <div class="bg-white dark:bg-gray-950 rounded-lg border border-gray-100 dark:border-gray-850 p-4 shadow-sm space-y-4 whitespace-normal">
                                    
                                    <!-- SUMMARY GRID -->
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 border-b border-gray-150 dark:border-gray-850 pb-3 text-xs">
                                        <div class="p-2.5 bg-gray-50 dark:bg-gray-900 rounded-lg">
                                            <span class="text-[10px] text-gray-500 font-bold block uppercase tracking-wider mb-0.5">Lama (Sebelum Koreksi)</span>
                                            <span class="font-bold text-gray-700 dark:text-gray-300 font-mono">{{ formatCurrency(adj.details.calculation?.original_grand_total || (purchaseOrder.grand_total - (adj.type === 'debit_note' ? adj.amount : -adj.amount))) }}</span>
                                        </div>
                                        <div class="p-2.5 bg-gray-50 dark:bg-gray-900 rounded-lg">
                                            <span class="text-[10px] text-gray-500 font-bold block uppercase tracking-wider mb-0.5">Baru (Setelah Koreksi)</span>
                                            <span class="font-bold text-blue-600 dark:text-blue-400 font-mono">{{ formatCurrency(adj.details.calculation?.grand_total || purchaseOrder.grand_total) }}</span>
                                        </div>
                                        <div class="p-2.5 bg-gray-50 dark:bg-gray-900 rounded-lg">
                                            <span class="text-[10px] text-gray-500 font-bold block uppercase tracking-wider mb-0.5">Selisih Koreksi (Delta)</span>
                                            <span class="font-black font-mono" :class="adj.type === 'debit_note' ? 'text-blue-600 dark:text-blue-400' : 'text-red-650 dark:text-red-400'">
                                                {{ adj.type === 'debit_note' ? '+' : '-' }} {{ formatCurrency(adj.amount) }}
                                            </span>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1.5 text-xs font-bold text-gray-400 uppercase tracking-widest">
                                        <Package :size="14" class="text-blue-500" /> Detail Perubahan Fisik Barang:
                                    </div>
                                    
                                    <div class="overflow-x-auto border border-gray-100 dark:border-gray-800 rounded-lg">
                                        <table class="w-full text-left text-xs text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                            <thead class="bg-gray-50 dark:bg-gray-900 text-gray-500 uppercase text-[10px] tracking-wider">
                                                <tr>
                                                    <th class="px-3 py-2.5">Barang</th>
                                                    <th class="px-3 py-2.5 text-center">Kuantitas</th>
                                                    <th class="px-3 py-2.5 text-right">Harga Satuan</th>
                                                    <th class="px-3 py-2.5">Catatan Perubahan</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-gray-50 dark:divide-gray-900 bg-white dark:bg-gray-950">
                                                <tr v-for="item in adj.details.items" :key="item.product_id" class="hover:bg-gray-55/35 dark:hover:bg-gray-800/20 align-top">
                                                    <td class="px-3 py-3">
                                                        <div class="font-bold text-gray-850 dark:text-gray-200">{{ item.product_name }}</div>
                                                        <div class="text-[9px] font-mono text-gray-400 mt-0.5">{{ item.product_code }}</div>
                                                    </td>
                                                    <td class="px-3 py-3 text-center">
                                                        <div class="font-bold text-gray-850 dark:text-gray-100">{{ item.quantity }} <span class="text-[9px] text-gray-400 font-normal uppercase ml-0.5">{{ item.unit_name || 'Unit' }}</span></div>
                                                        <div v-if="item.old_quantity !== item.quantity" class="text-[9px] text-gray-400 mt-0.5 line-through">Semula: {{ item.old_quantity }}</div>
                                                    </td>
                                                    <td class="px-3 py-3 text-right">
                                                        <div class="font-medium text-gray-850 dark:text-gray-250">{{ formatCurrency(item.net_price) }}</div>
                                                        <div v-if="item.old_price !== item.price" class="text-[9px] text-gray-400 mt-0.5 line-through">Semula: {{ formatCurrency(item.old_price) }}</div>
                                                    </td>
                                                    <td class="px-3 py-3">
                                                        <div class="flex flex-wrap gap-1">
                                                            <span v-for="(log, lIdx) in item.change_logs" :key="lIdx" class="text-[9px] bg-blue-50 text-blue-600 border border-blue-200 px-1.5 py-0.5 rounded font-bold dark:bg-blue-900/30 dark:border-blue-800 dark:text-blue-400">
                                                                {{ log }}
                                                            </span>
                                                            <span v-if="!item.change_logs || item.change_logs.length === 0" class="text-gray-400 italic text-[10px]">Tidak ada perubahan fisik</span>
                                                        </div>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <div v-else class="text-center py-8 text-gray-500 text-sm italic border border-dashed rounded-lg dark:border-gray-700">
            <Calculator :size="48" class="mx-auto mb-3 opacity-20" />
            <p>Belum ada data penyesuaian (adjustment) untuk PO ini.</p>
        </div>

        <AdjustmentDetailModal 
            :show="showDetailModal" 
            :adjustment="selectedAdjustment" 
            @close="closeDetailModal" 
        />
    </div>
</template>

