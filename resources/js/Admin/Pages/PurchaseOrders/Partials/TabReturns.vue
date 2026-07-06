<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import { Plus, ChevronDown, ChevronUp, Package, RotateCcw } from 'lucide-vue-next';

const props = defineProps({
    purchaseOrder: Object,
    isCompleted: Boolean,
    isCancelled: Boolean,
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const confirm = useConfirm();

const expandedReturns = ref({});
const toggleReturn = (id) => {
    expandedReturns.value[id] = !expandedReturns.value[id];
};

const createReturn = () => {
    router.get(route('admin.purchase-returns.create', { purchase_order_id: props.purchaseOrder.po_id }));
};

const confirmRollbackReturn = (ret) => {
    confirm.require({
        message: `Batalkan dokumen retur #${ret.return_number} ini? Sistem akan membalikkan stok fisik barang ke gudang dan mereversal seluruh jurnal akuntansi persediaan serta sisa tagihan terkait secara otomatis.`,
        header: 'Reversal/Rollback Retur',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => {
            router.delete(route('admin.purchase-returns.destroy', ret.return_id), {
                preserveScroll: true
            });
        }
    });
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex justify-between items-center mb-4">
            <div>
                <h4 class="font-bold text-gray-900 dark:text-white">Daftar Retur Pembelian</h4>
                <p class="text-xs text-gray-500 mt-0.5">Barang yang dikembalikan ke supplier karena rusak, cacat, atau tidak sesuai.</p>
            </div>
            <PrimaryButton v-if="isCompleted && !isCancelled" :icon="Plus" label="Buat Retur" class="!text-xs !py-1.5" @click="createReturn" />
        </div>

        <div v-if="purchaseOrder.returns && purchaseOrder.returns.length > 0" class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg custom-scrollbar">
            <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
                <thead class="text-[11px] text-gray-700 uppercase bg-gray-100 dark:bg-gray-800 dark:text-gray-300">
                    <tr>
                        <th class="px-4 py-3 border-b dark:border-gray-700">Nomor Retur</th>
                        <th class="px-4 py-3 border-b dark:border-gray-700">Tanggal Retur</th>
                        <th class="px-4 py-3 border-b dark:border-gray-700 text-center">Tipe Penanganan</th>
                        <th class="px-4 py-3 border-b dark:border-gray-700 text-right">Total Nilai</th>
                        <th class="px-4 py-3 border-b dark:border-gray-700 w-16 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                    <template v-for="ret in purchaseOrder.returns" :key="ret.return_id">
                        <tr class="hover:bg-gray-55/50 dark:hover:bg-gray-800/30 transition-colors align-middle">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="toggleReturn(ret.return_id)" class="p-1 hover:bg-gray-100 dark:hover:bg-gray-850 rounded text-gray-400 hover:text-gray-600 transition-colors">
                                        <ChevronDown v-if="!expandedReturns[ret.return_id]" :size="14" />
                                        <ChevronUp v-else :size="14" />
                                    </button>
                                    <span class="font-mono font-bold text-blue-600 dark:text-blue-400 cursor-pointer" @click="toggleReturn(ret.return_id)">
                                        {{ ret.return_number }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3">{{ formatDate(ret.return_date) }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="text-[10px] px-2.5 py-1 rounded-md font-bold uppercase" :class="ret.return_handling_type === 'deduct_invoice' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-900/30 dark:border-indigo-800 dark:text-indigo-400' : 'bg-green-50 text-green-700 border border-green-200 dark:bg-green-900/30 dark:border-green-800 dark:text-green-400'">
                                    {{ ret.return_handling_type === 'deduct_invoice' ? 'Potong Tagihan' : 'Refund Tunai' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-gray-900 dark:text-white">{{ formatCurrency(ret.total_amount) }}</td>
                            <td class="px-4 py-3 text-center">
                                <button 
                                    v-if="!isCancelled" 
                                    @click="confirmRollbackReturn(ret)" 
                                    type="button" 
                                    class="inline-flex items-center gap-1.5 text-[10px] font-bold text-red-600 hover:text-red-800 bg-red-50 hover:bg-red-100 border border-red-200 px-2 py-1 rounded transition-colors dark:bg-red-900/30 dark:border-red-800 dark:text-red-400 dark:hover:bg-red-900/50"
                                    title="Batalkan Retur & Reversal Jurnal"
                                >
                                    <RotateCcw :size="12" /> Reversal
                                </button>
                                <span v-else class="text-xs text-gray-400 italic">Batal</span>
                            </td>
                        </tr>
 
                        <!-- Collapsible Detail Section for Return Items -->
                        <tr v-if="expandedReturns[ret.return_id]" class="bg-gray-50/40 dark:bg-gray-800/10">
                            <td colspan="5" class="px-6 py-4 border-b dark:border-gray-800">
                                <div class="bg-white dark:bg-gray-950 rounded-lg border border-gray-100 dark:border-gray-850 p-4 shadow-sm space-y-3 whitespace-normal">
                                    <div class="flex items-center gap-1.5 text-xs font-bold text-gray-400 uppercase tracking-widest">
                                        <Package :size="14" class="text-blue-500" /> Rincian Barang Diretur:
                                    </div>
                                    <div class="overflow-x-auto border border-gray-100 dark:border-gray-800 rounded-lg">
                                        <table class="w-full text-left text-xs text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                            <thead class="bg-gray-50 dark:bg-gray-900 text-gray-500 uppercase text-[10px] tracking-wider">
                                                <tr>
                                                    <th class="px-3 py-2.5">Nama Produk</th>
                                                    <th class="px-3 py-2.5 text-center">Kuantitas</th>
                                                    <th class="px-3 py-2.5 text-right">Harga Satuan</th>
                                                    <th class="px-3 py-2.5 text-right">Subtotal</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-gray-50 dark:divide-gray-900 bg-white dark:bg-gray-950">
                                                <tr v-for="item in ret.items" :key="item.item_id" class="hover:bg-gray-55/35 dark:hover:bg-gray-800/20">
                                                    <td class="px-3 py-2">
                                                        <div class="font-bold text-gray-800 dark:text-gray-200">{{ item.product?.product_name }}</div>
                                                        <div class="text-[9px] font-mono text-gray-400 mt-0.5">{{ item.product?.product_code }}</div>
                                                    </td>
                                                    <td class="px-3 py-2 text-center font-bold text-gray-850 dark:text-gray-100">
                                                        {{ item.quantity }} <span class="text-[9px] text-gray-400 font-normal uppercase ml-0.5">{{ item.product?.unit?.name || 'Unit' }}</span>
                                                    </td>
                                                    <td class="px-3 py-2 text-right">{{ formatCurrency(item.price_per_unit) }}</td>
                                                    <td class="px-3 py-2 text-right font-bold text-gray-900 dark:text-white">{{ formatCurrency(item.subtotal) }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div v-if="ret.notes" class="mt-3 p-3 bg-gray-50 dark:bg-gray-950/80 rounded-lg border border-gray-100 dark:border-gray-800 text-xs">
                                        <span class="font-bold text-gray-500 block uppercase text-[10px] mb-1">Catatan / Keterangan:</span>
                                        <p class="italic text-gray-700 dark:text-gray-300 leading-relaxed">{{ ret.notes }}</p>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <div v-else class="text-center py-8 text-gray-500 text-sm italic border border-dashed rounded-lg dark:border-gray-700">
            <RotateCcw :size="48" class="mx-auto mb-3 opacity-20" />
            <p>Belum ada dokumen retur pembelian untuk PO ini.</p>
        </div>
    </div>
</template>

