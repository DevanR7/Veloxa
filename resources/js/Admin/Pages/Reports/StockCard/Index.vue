<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Badge from '@/Components/Badge.vue';

import { 
    Printer, 
    Download,
    Package, 
    Layers, 
    TrendingUp, 
    TrendingDown, 
    CheckCircle2, 
    AlertTriangle,
    FilterX,
    ShoppingCart,
    FileText,
    RefreshCw,
    ClipboardCheck,
    Truck,
    ArrowRightLeft,
    Wrench,
    Building2,
    Calendar,
    Settings2
} from 'lucide-vue-next';

const props = defineProps({
    products: Array,
    selectedProduct: Object,
    stockCardData: Array,
    typeCounts: { type: Object, default: () => ({}) },
    openingStock: Number,
    endingStock: Number,
    openingValue: Number,
    endingValue: Number,
    totalIn: Number,
    totalOut: Number,
    totalInValue: Number,
    totalOutValue: Number,
    currentPhysicalStock: { type: Number, default: 0 },
    reconciliation: { type: Object, default: () => ({ isReconciled: true, difference: 0 }) },
    filters: Object,
    branches: Array,
    isGlobalUser: Boolean,
    printTemplates: { type: Array, default: () => [] }
});

const filterForm = ref({
    product_id: props.filters?.product_id || null,
    branch_id: props.filters?.branch_id || null,
    type: props.filters?.type || 'all',
    start_date: props.filters?.start_date ? new Date(props.filters.start_date) : new Date(),
    end_date: props.filters?.end_date ? new Date(props.filters.end_date) : new Date(),
});

// Freeze array product options untuk performa render 6.000+ item tanpa reactive overhead
const productOptions = computed(() => Object.freeze(
    (props.products || []).map(p => ({ 
        label: `[${p.product_code || '-'}] ${p.product_name}`, 
        value: p.product_id 
    }))
));

const branchOptions = computed(() => {
    let opts = [{ label: 'Konsolidasi Semua Cabang (Pusat)', value: null }];
    (props.branches || []).forEach(b => opts.push({ label: b.name, value: b.id }));
    return opts;
});

const typeOptions = computed(() => [
    { label: 'Semua Mutasi', value: 'all', count: props.typeCounts?.all || 0, icon: Layers },
    { label: 'Pembelian (PO)', value: 'purchase_order', count: props.typeCounts?.purchase_order || 0, icon: ShoppingCart, badgeColor: 'bg-indigo-600 text-white' },
    { label: 'Penjualan (Inv)', value: 'invoice', count: props.typeCounts?.invoice || 0, icon: FileText, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Transfer Gudang', value: 'stock_transfer', count: props.typeCounts?.stock_transfer || 0, icon: ArrowRightLeft, badgeColor: 'bg-sky-600 text-white' },
    { label: 'Stock Opname', value: 'stock_opname', count: props.typeCounts?.stock_opname || 0, icon: ClipboardCheck, badgeColor: 'bg-violet-600 text-white' },
    { label: 'Retur Jual', value: 'invoice_return', count: props.typeCounts?.invoice_return || 0, icon: RefreshCw, badgeColor: 'bg-amber-600 text-white' },
    { label: 'Retur Beli', value: 'purchase_return', count: props.typeCounts?.purchase_return || 0, icon: RefreshCw, badgeColor: 'bg-orange-600 text-white' },
    { label: 'Surat Jalan (DO)', value: 'delivery_order', count: props.typeCounts?.delivery_order || 0, icon: Truck, badgeColor: 'bg-blue-600 text-white' },
    { label: 'Produksi SPK', value: 'production_order', count: props.typeCounts?.production_order || 0, icon: Wrench, badgeColor: 'bg-teal-600 text-white' },
]);

const formatDateString = (dObj) => {
    if (!dObj) return null;
    const d = new Date(dObj);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

const formatDate = (dateString) => dateString ? new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-';

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(val || 0);
};

// OPTIMASI INERTIA: Partial reload agar 6.000+ produk TIDAK dikirim ulang di setiap filter
const partialReloadOnly = [
    'stockCardData', 
    'typeCounts', 
    'openingStock', 
    'endingStock', 
    'openingValue', 
    'endingValue', 
    'totalIn', 
    'totalOut', 
    'totalInValue', 
    'totalOutValue', 
    'currentPhysicalStock',
    'reconciliation',
    'filters', 
    'selectedProduct'
];

const applyFilter = () => {
    router.get(route('admin.reports.stock-card'), {
        product_id: filterForm.value.product_id || '',
        branch_id: filterForm.value.branch_id || '',
        type: filterForm.value.type || 'all',
        start_date: formatDateString(filterForm.value.start_date),
        end_date: formatDateString(filterForm.value.end_date),
    }, { 
        preserveState: true, 
        replace: true, 
        preserveScroll: true,
        only: partialReloadOnly
    });
};

const resetFilter = () => {
    const now = new Date();
    filterForm.value.product_id = null;
    filterForm.value.branch_id = null;
    filterForm.value.type = 'all';
    filterForm.value.start_date = new Date(now.getFullYear(), now.getMonth(), 1);
    filterForm.value.end_date = new Date(now.getFullYear(), now.getMonth() + 1, 0);
    applyFilter();
};

watch(
    () => [filterForm.value.product_id, filterForm.value.branch_id, filterForm.value.type, filterForm.value.start_date, filterForm.value.end_date],
    throttle(() => {
        applyFilter();
    }, 400),
    { deep: true }
);

const isPrintModalOpen = ref(false);
const printForm = ref({
    template_id: props.printTemplates?.find(t => t.is_default)?.value || props.printTemplates?.[0]?.value || null,
    action: 'I',
});

watch(() => props.printTemplates, (newTemplates) => {
    if (newTemplates && newTemplates.length > 0 && !printForm.value.template_id) {
        printForm.value.template_id = newTemplates.find(t => t.is_default)?.value || newTemplates[0]?.value;
    }
}, { immediate: true });

const openPrintModal = () => {
    if (!props.selectedProduct) return;
    isPrintModalOpen.value = true;
};

const executePrintPdf = () => {
    if (!props.selectedProduct) return;
    
    const params = {
        print: 1,
        product_id: props.filters?.product_id,
        branch_id: props.filters?.branch_id,
        type: props.filters?.type,
        start_date: props.filters?.start_date,
        end_date: props.filters?.end_date,
        action: printForm.value.action || 'I',
    };
    if (printForm.value.template_id) {
        params.template_id = printForm.value.template_id;
    }
    
    const url = route('admin.reports.stock-card', params);
    window.open(url, '_blank');
    isPrintModalOpen.value = false;
};

const exportExcel = () => {
    if (!props.selectedProduct) return;
    
    const url = route('admin.reports.stock-card', {
        export: 'excel',
        product_id: props.filters?.product_id,
        branch_id: props.filters?.branch_id,
        type: props.filters?.type,
        start_date: props.filters?.start_date,
        end_date: props.filters?.end_date,
    });
    window.open(url, '_blank');
};
</script>

<template>
    <Head title="Laporan Kartu Stok" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Kartu Stok (Stock Card)" 
            subtitle="Lacak riwayat mutasi pergerakan barang keluar masuk beserta saldo akhir & valuasi HPP secara kronologis."
        >
            <div v-if="selectedProduct" class="flex items-center gap-2 flex-wrap">
                <SecondaryButton @click="exportExcel" :icon="Download" label="Ekspor Excel (.xlsx)" class="!text-xs" />
                <SecondaryButton @click="openPrintModal" :icon="Printer" label="Cetak Laporan PDF" class="!text-xs" />
            </div>
        </PageHeader>

        <!-- 4 SUMMARY METRIC CARDS (ERP ANALYTICS SESUAI DESIGN.MD) -->
        <div v-if="selectedProduct" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            
            <!-- Saldo Awal -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-lg border border-gray-150 dark:border-gray-800 shadow-sm flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Saldo Awal</p>
                    <p class="text-2xl font-black font-mono text-gray-900 dark:text-white">{{ openingStock }}</p>
                    <p class="text-xs font-mono font-bold text-gray-600 dark:text-gray-300">{{ formatCurrency(openingValue) }}</p>
                    <p class="text-[10px] text-gray-400 font-mono">Per {{ formatDate(filters.start_date) }}</p>
                </div>
                <div class="w-11 h-11 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                    <Layers :size="22" />
                </div>
            </div>

            <!-- Total Masuk -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-lg border border-gray-150 dark:border-gray-800 shadow-sm flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Total Masuk (In)</p>
                    <p class="text-2xl font-black font-mono text-emerald-600 dark:text-emerald-400">+{{ totalIn }}</p>
                    <p class="text-xs font-mono font-bold text-emerald-600 dark:text-emerald-400">+{{ formatCurrency(totalInValue) }}</p>
                    <p class="text-[10px] text-emerald-500/80 font-mono">Periode terpilih</p>
                </div>
                <div class="w-11 h-11 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/50 flex items-center justify-center shrink-0">
                    <TrendingUp :size="22" />
                </div>
            </div>

            <!-- Total Keluar -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-lg border border-gray-150 dark:border-gray-800 shadow-sm flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">Total Keluar (Out)</p>
                    <p class="text-2xl font-black font-mono text-rose-600 dark:text-rose-400">-{{ totalOut }}</p>
                    <p class="text-xs font-mono font-bold text-rose-600 dark:text-rose-400">-{{ formatCurrency(totalOutValue) }}</p>
                    <p class="text-[10px] text-rose-500/80 font-mono">Periode terpilih</p>
                </div>
                <div class="w-11 h-11 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 border border-rose-100 dark:border-rose-900/50 flex items-center justify-center shrink-0">
                    <TrendingDown :size="22" />
                </div>
            </div>

            <!-- Saldo Akhir & Status Rekonsiliasi -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-lg border border-gray-150 dark:border-gray-800 shadow-sm flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Saldo Akhir Buku</p>
                    <p class="text-2xl font-black font-mono text-sky-600 dark:text-sky-400">{{ endingStock }}</p>
                    <p class="text-xs font-mono font-bold text-sky-600 dark:text-sky-400">{{ formatCurrency(endingValue) }}</p>
                    
                    <div class="pt-0.5">
                        <span v-if="reconciliation?.isReconciled" class="inline-flex items-center gap-1 text-[10px] font-medium text-emerald-600 dark:text-emerald-400">
                            <CheckCircle2 :size="12" /> Fisik Sesuai ({{ currentPhysicalStock }})
                        </span>
                        <span v-else class="inline-flex items-center gap-1 text-[10px] font-medium text-amber-600 dark:text-amber-400" :title="`Selisih: ${reconciliation.difference} unit`">
                            <AlertTriangle :size="12" /> Selisih Fisik: {{ currentPhysicalStock }}
                        </span>
                    </div>
                </div>
                <div class="w-11 h-11 rounded-lg bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/50 flex items-center justify-center shrink-0">
                    <CheckCircle2 :size="22" />
                </div>
            </div>

        </div>

        <!-- MAIN CONTAINER & HIERARCHICAL TOOLBAR (RULES 4 & 5 DESIGN.MD) -->
        <CardWrapper class="mb-20 overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg shadow-sm">
            
            <!-- HIERARKI TOOLBAR - BARIS 1: TAB SWITCHER (FILTER TIPE MUTASI) -->
            <div class="p-4 bg-gray-50/70 dark:bg-gray-800/40">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <TabSwitcher v-model="filterForm.type" :options="typeOptions" />
                    <SecondaryButton @click="resetFilter" :icon="FilterX" label="Reset Filter" class="shrink-0 !text-xs !px-3" />
                </div>
            </div>

            <!-- DIVIDER PEMBATAS LEVEL TOOLBAR -->
            <div class="border-t border-gray-200 dark:border-gray-800"></div>

            <!-- HIERARKI TOOLBAR - BARIS 2: PRODUCT, BRANCH, DATES -->
            <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <SelectInput 
                    v-model="filterForm.product_id" 
                    :options="productOptions" 
                    label="Pilih Komoditas Produk *" 
                    filter 
                    placeholder="Ketik kode SKU atau nama barang..." 
                    :class="isGlobalUser ? 'sm:col-span-2 lg:col-span-4' : 'sm:col-span-2 lg:col-span-6'" 
                />
                
                <SelectInput 
                    v-if="isGlobalUser" 
                    v-model="filterForm.branch_id" 
                    :options="branchOptions" 
                    label="Lokasi Gudang / Cabang" 
                    class="sm:col-span-2 lg:col-span-4" 
                />

                <DateInput 
                    v-model="filterForm.start_date" 
                    label="Dari Tanggal" 
                    class="sm:col-span-1 lg:col-span-2" 
                />
                
                <DateInput 
                    v-model="filterForm.end_date" 
                    label="Sampai Tanggal" 
                    class="sm:col-span-1 lg:col-span-2" 
                />
            </div>

            <!-- CONTENT AREA: EMPTY STATE OR DATA TABLE -->
            <div v-if="!selectedProduct" class="py-20 text-center text-gray-400 bg-white dark:bg-gray-900">
                <div class="w-16 h-16 rounded-full bg-sky-50 dark:bg-sky-950/30 text-sky-500 mx-auto flex items-center justify-center mb-3">
                    <Package :size="32" />
                </div>
                <h4 class="text-sm font-bold text-gray-800 dark:text-gray-200 mb-1">Belum Ada Produk Dipilih</h4>
                <p class="text-xs text-gray-500 max-w-sm mx-auto">Silakan pilih salah satu komoditas produk di atas untuk melihat riwayat arus keluar masuk barang dan kalkulasi saldo akhir.</p>
            </div>

            <div v-else>
                <!-- SELECTED PRODUCT BANNER -->
                <div class="p-5 border-t border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-black text-gray-900 dark:text-white uppercase tracking-wide">{{ selectedProduct.product_name }}</h3>
                        <p class="text-xs text-gray-500 font-mono mt-0.5">
                            KODE: <strong class="text-sky-600 dark:text-sky-400">{{ selectedProduct.product_code || '-' }}</strong> | 
                            SATUAN: {{ selectedProduct.unit?.name || 'Pcs' }} | 
                            KATEGORI: {{ selectedProduct.category?.category_name || '-' }}
                        </p>
                    </div>
                    <div class="text-xs text-gray-500 font-medium">
                        Total Baris Mutasi: <strong class="text-gray-900 dark:text-white font-mono">{{ stockCardData.length }}</strong>
                    </div>
                </div>

                <!-- RESPONSIVE DATA TABLE -->
                <ResponsiveTable :items="stockCardData">
                    <template #desktop>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-left whitespace-nowrap">
                                <thead class="text-xs uppercase bg-gray-50 dark:bg-gray-800/80 text-gray-500 tracking-wider font-bold border-b border-gray-200 dark:border-gray-700">
                                    <tr>
                                        <th class="px-4 py-3">Tanggal</th>
                                        <th class="px-4 py-3">No. Referensi</th>
                                        <th class="px-4 py-3">Tipe Mutasi</th>
                                        <th class="px-4 py-3">Gudang / Cabang</th>
                                        <th class="px-4 py-3 text-center text-emerald-600 border-l border-gray-200 dark:border-gray-700">Masuk</th>
                                        <th class="px-4 py-3 text-center text-rose-600">Keluar</th>
                                        <th class="px-4 py-3 text-right text-sky-600 bg-gray-50 dark:bg-gray-900/50">Saldo Qty</th>
                                        <th class="px-4 py-3 text-right border-l border-gray-200 dark:border-gray-700">Unit Cost</th>
                                        <th class="px-4 py-3 text-right">Nilai Mutasi</th>
                                        <th class="px-4 py-3 text-right text-sky-600 bg-gray-50 dark:bg-gray-900/50">Saldo Valuasi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                    <!-- SALDO AWAL ROW -->
                                    <tr class="bg-amber-50/60 dark:bg-amber-950/20 font-bold text-gray-800 dark:text-gray-200">
                                        <td colspan="4" class="px-4 py-3 text-right uppercase tracking-wider text-[11px] text-amber-900 dark:text-amber-300">
                                            Saldo Awal (Per {{ formatDate(filters.start_date) }})
                                        </td>
                                        <td class="px-4 py-3 text-center text-gray-400 font-mono">-</td>
                                        <td class="px-4 py-3 text-center text-gray-400 font-mono">-</td>
                                        <td class="px-4 py-3 text-right font-mono font-black text-gray-900 dark:text-white bg-amber-100/50 dark:bg-amber-900/30">
                                            {{ openingStock }}
                                        </td>
                                        <td colspan="2" class="px-4 py-3 border-l border-gray-200/50 dark:border-gray-700/50"></td>
                                        <td class="px-4 py-3 text-right font-mono font-black text-gray-900 dark:text-white bg-amber-100/50 dark:bg-amber-900/30">
                                            {{ formatCurrency(openingValue) }}
                                        </td>
                                    </tr>

                                    <!-- TRANSACTIONS ROWS -->
                                    <tr v-for="(row, idx) in stockCardData" :key="idx" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                                        <td class="px-4 py-3 font-mono text-xs whitespace-nowrap text-gray-600 dark:text-gray-400">
                                            {{ formatDate(row.date) }}
                                        </td>
                                        <td class="px-4 py-3 font-mono font-bold text-xs text-gray-900 dark:text-white">
                                            {{ row.reference }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="text-xs text-gray-700 dark:text-gray-300">{{ row.type }}</span>
                                            <div v-if="row.description && row.description !== '-'" class="text-[10px] text-gray-400 truncate max-w-[200px]" :title="row.description">
                                                {{ row.description }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center gap-1 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-[11px] px-2 py-0.5 rounded border border-gray-200 dark:border-gray-700 font-medium">
                                                <Building2 :size="11" class="text-gray-400" />
                                                {{ row.branch_name }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-center font-bold text-emerald-600 font-mono border-l border-gray-100 dark:border-gray-800">
                                            {{ row.in > 0 ? '+' + row.in : '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-center font-bold text-rose-600 font-mono">
                                            {{ row.out > 0 ? '-' + row.out : '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-black text-gray-900 dark:text-white font-mono bg-gray-50/50 dark:bg-gray-900/30">
                                            {{ row.balance }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-mono text-xs border-l border-gray-100 dark:border-gray-800 text-gray-600 dark:text-gray-400">
                                            {{ formatCurrency(row.unit_cost) }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-mono text-xs font-semibold" :class="row.in > 0 ? 'text-emerald-600' : (row.out > 0 ? 'text-rose-600' : 'text-gray-400')">
                                            {{ row.in > 0 ? '+' : (row.out > 0 ? '-' : '') }}{{ formatCurrency(row.tx_value) }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-bold text-sky-600 dark:text-sky-400 font-mono bg-gray-50/50 dark:bg-gray-900/30">
                                            {{ formatCurrency(row.balance_value) }}
                                        </td>
                                    </tr>

                                    <tr v-if="stockCardData.length === 0">
                                        <td colspan="10" class="py-12 text-center text-gray-400 italic">Tidak ada mutasi pergerakan barang pada rentang tanggal dan tipe filter ini.</td>
                                    </tr>

                                    <!-- SALDO AKHIR ROW -->
                                    <tr class="bg-sky-50/60 dark:bg-sky-950/20 font-black text-gray-900 dark:text-white border-t-2 border-sky-200 dark:border-sky-800">
                                        <td colspan="4" class="px-4 py-3 text-right uppercase tracking-wider text-xs text-sky-800 dark:text-sky-300">
                                            Saldo Akhir (Per {{ formatDate(filters.end_date) }})
                                        </td>
                                        <td class="px-4 py-3 text-center text-emerald-700 dark:text-emerald-400 font-mono text-xs">
                                            +{{ totalIn }}
                                        </td>
                                        <td class="px-4 py-3 text-center text-rose-700 dark:text-rose-400 font-mono text-xs">
                                            -{{ totalOut }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-mono text-base text-sky-700 dark:text-sky-300 bg-sky-100/50 dark:bg-sky-900/30">
                                            {{ endingStock }}
                                        </td>
                                        <td colspan="2" class="px-4 py-3 border-l border-sky-200/50 dark:border-sky-800/50"></td>
                                        <td class="px-4 py-3 text-right font-mono text-base text-sky-700 dark:text-sky-300 bg-sky-100/50 dark:bg-sky-900/30">
                                            {{ formatCurrency(endingValue) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </template>

                    <!-- MOBILE CARD LAYOUT -->
                    <template #mobile="{ item: row }">
                        <div class="p-4 border-b border-gray-150 dark:border-gray-800 bg-white dark:bg-gray-900 flex flex-col gap-2">
                            <div class="flex justify-between items-start">
                                <div>
                                    <span class="font-bold text-gray-900 dark:text-white font-mono text-xs bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded">{{ row.reference }}</span>
                                    <div class="text-[10px] text-gray-400 mt-1 uppercase">{{ row.type }}</div>
                                </div>
                                <div class="text-right">
                                    <span class="text-[10px] font-mono text-gray-400 block">{{ formatDate(row.date) }}</span>
                                    <span class="text-[10px] font-medium text-gray-500">{{ row.branch_name }}</span>
                                </div>
                            </div>
                            <p v-if="row.description && row.description !== '-'" class="text-xs text-gray-600 dark:text-gray-400">{{ row.description }}</p>
                            
                            <div class="grid grid-cols-2 gap-2 mt-2 pt-2 border-t border-gray-100 dark:border-gray-800 text-xs">
                                <div>
                                    <div class="text-[10px] text-gray-400 uppercase mb-1">Mutasi Qty</div>
                                    <div class="flex gap-2 items-center">
                                        <span v-if="row.in > 0" class="text-emerald-600 font-bold font-mono">+{{ row.in }}</span>
                                        <span v-if="row.out > 0" class="text-rose-600 font-bold font-mono">-{{ row.out }}</span>
                                        <span v-if="row.in == 0 && row.out == 0" class="text-gray-400 font-mono">-</span>
                                        <span class="text-gray-300">|</span>
                                        <span class="font-bold font-mono">Saldo: {{ row.balance }}</span>
                                    </div>
                                </div>
                                <div>
                                    <div class="text-[10px] text-gray-400 uppercase mb-1">Valuasi ({{ formatCurrency(row.unit_cost) }})</div>
                                    <div class="flex flex-col gap-1">
                                        <span :class="row.in > 0 ? 'text-emerald-600' : (row.out > 0 ? 'text-rose-600' : 'text-gray-400')" class="font-mono">
                                            {{ row.in > 0 ? '+' : (row.out > 0 ? '-' : '') }}{{ formatCurrency(row.tx_value) }}
                                        </span>
                                        <span class="font-bold text-sky-600 dark:text-sky-400 border-t border-gray-100 dark:border-gray-700 pt-1 font-mono">
                                            {{ formatCurrency(row.balance_value) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>

                    <template #empty>
                        <div class="py-12 text-center text-gray-400 italic">Tidak ada mutasi pergerakan barang pada rentang tanggal ini.</div>
                    </template>
                </ResponsiveTable>
            </div>
        </CardWrapper>

        <!-- PRINT STOCK CARD MODAL / BOTTOM SHEET -->
        <BottomSheet 
            :show="isPrintModalOpen" 
            header="Cetak Kartu Stok (PDF)" 
            maxWidth="30rem" 
            @close="isPrintModalOpen = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-sky-600 dark:text-sky-400">
                    <div class="w-10 h-10 rounded-full bg-sky-100 dark:bg-sky-900/30 flex items-center justify-center shrink-0">
                        <Printer :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Cetak Dokumen Kartu Stok</h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Pilih format tata letak & varian cetak</p>
                    </div>
                </div>

                <div v-if="selectedProduct" class="p-3.5 bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700/60 rounded-lg text-xs space-y-1">
                    <div class="font-bold text-gray-900 dark:text-white truncate">
                        [{{ selectedProduct.product_code || '-' }}] {{ selectedProduct.product_name }}
                    </div>
                    <div class="text-gray-500 dark:text-gray-400 text-[11px]">
                        Periode: {{ formatDate(filters?.start_date) }} s/d {{ formatDate(filters?.end_date) }}
                    </div>
                </div>

                <!-- Template Selector -->
                <div v-if="printTemplates && printTemplates.length > 0" class="pt-1">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Varian Format Cetak Dokumen
                        </label>
                        <Link 
                            v-if="$can('view-print-templates')"
                            :href="route('admin.print-templates.index', { module: 'stock_card' })" 
                            class="text-[11px] font-medium text-sky-600 hover:text-sky-700 dark:text-sky-400 flex items-center gap-1 hover:underline"
                        >
                            <Settings2 :size="12" />
                            Atur Format Cetak
                        </Link>
                    </div>
                    <SelectInput 
                        v-model="printForm.template_id" 
                        :options="printTemplates" 
                    />
                    <p class="text-[11px] text-gray-400 mt-1">
                        Format menentukan kolom (dengan/tanpa valuasi HPP), orientasi, tanda tangan, dan cap perusahaan.
                    </p>
                </div>

                <div class="pt-1">
                    <SelectInput 
                        label="Metode Output Dokumen" 
                        v-model="printForm.action" 
                        :options="[
                            { label: 'Buka Preview PDF di Tab Baru (Inline)', value: 'I' },
                            { label: 'Download Langsung File PDF (Attachment)', value: 'D' }
                        ]" 
                    />
                </div>

                <div class="pt-3 border-t border-gray-200 dark:border-gray-800 flex justify-end gap-2">
                    <SecondaryButton @click="isPrintModalOpen = false" label="Batal" class="!text-xs" />
                    <PrimaryButton @click="executePrintPdf" :icon="Printer" label="Cetak Dokumen" class="!text-xs" />
                </div>
            </div>
        </BottomSheet>

    </AuthenticatedLayout>
</template>
