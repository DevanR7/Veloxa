<script setup>
import { ref, watch, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';

import { Printer, Package, Layers, TrendingUp, TrendingDown, CheckCircle2, RotateCcw } from 'lucide-vue-next';

const props = defineProps({
    products: Array,
    selectedProduct: Object,
    stockCardData: Array,
    openingStock: Number,
    endingStock: Number,
    openingValue: Number,
    endingValue: Number,
    totalIn: Number,
    totalOut: Number,
    totalInValue: Number,
    totalOutValue: Number,
    filters: Object,
    branches: Array,
    isGlobalUser: Boolean
});

const filterForm = ref({
    product_id: props.filters.product_id || null,
    branch_id: props.filters.branch_id || null,
    type: props.filters.type || 'all',
    start_date: props.filters.start_date ? new Date(props.filters.start_date) : new Date(),
    end_date: props.filters.end_date ? new Date(props.filters.end_date) : new Date(),
});

const productOptions = computed(() => props.products.map(p => ({ label: `[${p.product_code || '-'}] ${p.product_name}`, value: p.product_id })));
const branchOptions = computed(() => {
    let opts = [{ label: 'Konsolidasi Semua Cabang (Pusat)', value: null }];
    props.branches.forEach(b => opts.push({ label: b.name, value: b.id }));
    return opts;
});

const typeOptions = [
    { label: 'Semua Transaksi', value: 'all' },
    { label: 'Pembelian (PO)', value: 'purchase_order' },
    { label: 'Penjualan (Invoice)', value: 'invoice' },
    { label: 'Retur Penjualan', value: 'invoice_return' },
    { label: 'Retur Pembelian', value: 'purchase_return' },
    { label: 'Stock Opname', value: 'stock_opname' },
];

const formatDateString = (dObj) => {
    if (!dObj) return null;
    const d = new Date(dObj);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(val || 0);
};

const applyFilter = () => {
    router.get(route('admin.reports.stock-card'), {
        product_id: filterForm.value.product_id || '',
        branch_id: filterForm.value.branch_id || '',
        type: filterForm.value.type || 'all',
        start_date: formatDateString(filterForm.value.start_date),
        end_date: formatDateString(filterForm.value.end_date),
    }, { preserveState: true, replace: true, preserveScroll: true });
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

// Auto-apply filters when any form value changes
watch(
    () => [filterForm.value.product_id, filterForm.value.branch_id, filterForm.value.type, filterForm.value.start_date, filterForm.value.end_date],
    throttle(() => {
        applyFilter();
    }, 400),
    { deep: true }
);

const printPdf = () => {
    if (!props.selectedProduct) return;
    
    const url = route('admin.reports.stock-card', {
        print: 1,
        product_id: props.filters.product_id,
        branch_id: props.filters.branch_id,
        type: props.filters.type,
        start_date: props.filters.start_date,
        end_date: props.filters.end_date,
    });
    window.open(url, '_blank');
};
</script>

<template>
    <Head title="Laporan Kartu Stok" />

    <AuthenticatedLayout>
        <PageHeader title="Kartu Stok (Stock Card)" subtitle="Lacak riwayat pergerakan keluar masuk barang beserta saldo akhirnya secara terperinci.">
            <SecondaryButton v-if="selectedProduct" @click="printPdf" :icon="Printer" label="Cetak PDF" />
        </PageHeader>

        <!-- STATS CARDS -->
        <div v-if="selectedProduct" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <!-- Saldo Awal -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-5 shadow-sm hover:shadow-md transition-all duration-300 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Saldo Awal</span>
                    <span class="text-2xl font-black text-gray-900 dark:text-white font-mono group-hover:scale-105 transition-transform duration-300 inline-block">{{ openingStock }}</span>
                    <span class="text-xs text-gray-600 dark:text-gray-400 font-mono font-bold block">{{ formatCurrency(openingValue) }}</span>
                    <span class="text-[10px] text-gray-500 dark:text-gray-400 block font-mono">Per {{ formatDate(filters.start_date) }}</span>
                </div>
                <div class="w-12 h-12 rounded-lg bg-gray-50 dark:bg-gray-850 flex items-center justify-center shrink-0 border border-gray-100 dark:border-gray-700 text-gray-450 group-hover:text-gray-600 dark:group-hover:text-gray-200 transition-colors">
                    <Layers :size="22" />
                </div>
            </div>

            <!-- Total Masuk -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-5 shadow-sm hover:shadow-md transition-all duration-300 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Total Masuk (In)</span>
                    <span class="text-2xl font-black text-green-600 dark:text-green-400 font-mono group-hover:scale-105 transition-transform duration-300 inline-block">+{{ totalIn }}</span>
                    <span class="text-xs text-green-600/80 font-mono font-bold block">+{{ formatCurrency(totalInValue) }}</span>
                    <span class="text-[10px] text-green-500/80 block font-mono">Periode ini</span>
                </div>
                <div class="w-12 h-12 rounded-lg bg-green-50 dark:bg-green-950/20 flex items-center justify-center shrink-0 border border-green-100 dark:border-green-900/30 text-green-500">
                    <TrendingUp :size="22" />
                </div>
            </div>

            <!-- Total Keluar -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-5 shadow-sm hover:shadow-md transition-all duration-300 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Total Keluar (Out)</span>
                    <span class="text-2xl font-black text-red-500 dark:text-red-400 font-mono group-hover:scale-105 transition-transform duration-300 inline-block">-{{ totalOut }}</span>
                    <span class="text-xs text-red-500/80 font-mono font-bold block">-{{ formatCurrency(totalOutValue) }}</span>
                    <span class="text-[10px] text-red-500/80 block font-mono">Periode ini</span>
                </div>
                <div class="w-12 h-12 rounded-lg bg-red-50 dark:bg-red-950/20 flex items-center justify-center shrink-0 border border-red-100 dark:border-red-900/30 text-red-500">
                    <TrendingDown :size="22" />
                </div>
            </div>

            <!-- Saldo Akhir -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-5 shadow-sm hover:shadow-md transition-all duration-300 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Saldo Akhir</span>
                    <span class="text-2xl font-black text-indigo-600 dark:text-indigo-400 font-mono group-hover:scale-105 transition-transform duration-300 inline-block">{{ endingStock }}</span>
                    <span class="text-xs text-indigo-600/80 font-mono font-bold block">{{ formatCurrency(endingValue) }}</span>
                    <span class="text-[10px] text-gray-500 dark:text-gray-400 block font-mono">Per {{ formatDate(filters.end_date) }}</span>
                </div>
                <div class="w-12 h-12 rounded-lg bg-indigo-50 dark:bg-indigo-950/20 flex items-center justify-center shrink-0 border border-indigo-100 dark:border-indigo-900/30 text-indigo-500">
                    <CheckCircle2 :size="22" />
                </div>
            </div>
        </div>

        <CardWrapper class="mb-20 overflow-hidden">
            <!-- Filter Header -->
            <div class="bg-gray-50/50 dark:bg-gray-800/30 border-b border-gray-100 dark:border-gray-800 rounded-t-2xl">
                <!-- Top Tier: Tab Switcher (Kategori Global) & Reset Button -->
                <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <TabSwitcher v-model="filterForm.type" :options="typeOptions" />
                    <SecondaryButton @click="resetFilter" :icon="RotateCcw" label="Reset Filter" class="shrink-0 text-xs" />
                </div>
                
                <!-- Bottom Tier: Dynamic Filters -->
                <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 border-t border-gray-200 dark:border-gray-700 items-end">
                    <SelectInput v-model="filterForm.product_id" :options="productOptions" label="Pilih Komoditas Produk *" filter placeholder="Ketik nama produk..." :class="isGlobalUser ? 'sm:col-span-2 lg:col-span-4' : 'sm:col-span-2 lg:col-span-6'" />
                    <SelectInput v-if="isGlobalUser" v-model="filterForm.branch_id" :options="branchOptions" label="Lokasi Gudang" :class="isGlobalUser ? 'sm:col-span-2 lg:col-span-4' : 'sm:col-span-1 lg:col-span-2'" />
                    <DateInput v-model="filterForm.start_date" label="Dari Tanggal" class="sm:col-span-1 lg:col-span-2" />
                    <DateInput v-model="filterForm.end_date" label="Sampai Tanggal" class="sm:col-span-1 lg:col-span-2" />
                </div>
            </div>

            <!-- Content Area (Table or Empty State) -->
            <div v-if="!selectedProduct" class="py-20 text-center text-gray-400 bg-white dark:bg-gray-900">
                <Package :size="48" class="mx-auto mb-3 opacity-20 text-indigo-500" />
                <p class="text-sm font-medium">Silakan pilih produk untuk melihat mutasi kartu stok.</p>
            </div>

            <div v-else>
                <div class="p-6 border-b border-gray-100 dark:border-gray-800 bg-white dark:bg-gray-900">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white uppercase">{{ selectedProduct.product_name }}</h3>
                    <p class="text-xs text-gray-500 font-mono mt-0.5">KODE: {{ selectedProduct.product_code || '-' }} | UNIT: {{ selectedProduct.unit?.name || 'Pcs' }}</p>
                </div>

                <ResponsiveTable :items="stockCardData">
                    <template #desktop>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-left whitespace-nowrap">
                                <thead class="text-xs uppercase bg-gray-50 dark:bg-gray-800 text-gray-500 tracking-wider font-bold">
                                    <tr>
                                        <th class="px-4 py-3">Tanggal</th>
                                        <th class="px-4 py-3">Referensi & Tipe</th>
                                        <th class="px-4 py-3 text-center text-green-600 border-l border-gray-200 dark:border-gray-700">Masuk</th>
                                        <th class="px-4 py-3 text-center text-red-600">Keluar</th>
                                        <th class="px-4 py-3 text-right text-indigo-600 bg-gray-50 dark:bg-gray-900/50">Saldo Qty</th>
                                        <th class="px-4 py-3 text-right border-l border-gray-200 dark:border-gray-700">Unit Cost</th>
                                        <th class="px-4 py-3 text-right">Total Value</th>
                                        <th class="px-4 py-3 text-right text-indigo-600 bg-gray-50 dark:bg-gray-900/50">Saldo Value</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                    <tr class="bg-amber-50/50 dark:bg-amber-900/10 font-bold text-gray-700 dark:text-gray-300">
                                        <td colspan="4" class="px-4 py-3 text-right uppercase tracking-wider text-[10px]">Saldo Awal (Per {{ formatDate(filters.start_date) }})</td>
                                        <td class="px-4 py-3 text-right font-mono">{{ openingStock }}</td>
                                        <td colspan="2" class="px-4 py-3 border-l border-gray-200/50 dark:border-gray-700/50"></td>
                                        <td class="px-4 py-3 text-right font-mono">{{ formatCurrency(openingValue) }}</td>
                                    </tr>

                                    <tr v-for="(row, idx) in stockCardData" :key="idx" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                                        <td class="px-4 py-3 font-mono text-xs whitespace-nowrap">{{ formatDate(row.date) }}</td>
                                        <td class="px-4 py-3">
                                            <div class="font-bold text-gray-900 dark:text-white tracking-wide">{{ row.reference }}</div>
                                            <div class="text-[10px] text-gray-500 mt-0.5 uppercase tracking-wider">{{ row.type }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-center font-bold text-green-600 border-l border-gray-100 dark:border-gray-800">{{ row.in > 0 ? '+' + row.in : '-' }}</td>
                                        <td class="px-4 py-3 text-center font-bold text-red-500">{{ row.out > 0 ? '-' + row.out : '-' }}</td>
                                        <td class="px-4 py-3 text-right font-black text-gray-900 dark:text-white font-mono bg-gray-50/50 dark:bg-gray-900/30">{{ row.balance }}</td>
                                        <td class="px-4 py-3 text-right font-mono text-xs border-l border-gray-100 dark:border-gray-800">{{ formatCurrency(row.unit_cost) }}</td>
                                        <td class="px-4 py-3 text-right font-mono text-xs" :class="row.in > 0 ? 'text-green-600' : (row.out > 0 ? 'text-red-500' : '')">{{ row.in > 0 ? '+' : (row.out > 0 ? '-' : '') }}{{ formatCurrency(row.tx_value) }}</td>
                                        <td class="px-4 py-3 text-right font-bold text-indigo-600 dark:text-indigo-400 font-mono bg-gray-50/50 dark:bg-gray-900/30">{{ formatCurrency(row.balance_value) }}</td>
                                    </tr>

                                    <tr v-if="stockCardData.length === 0">
                                        <td colspan="8" class="py-12 text-center text-gray-400 italic">Tidak ada mutasi pergerakan barang pada rentang tanggal ini.</td>
                                    </tr>

                                    <tr class="bg-indigo-50/50 dark:bg-indigo-900/20 font-black text-gray-900 dark:text-white border-t-2 border-indigo-200 dark:border-indigo-800">
                                        <td colspan="4" class="px-4 py-3 text-right uppercase tracking-wider text-xs text-indigo-800 dark:text-indigo-400">Saldo Akhir (Per {{ formatDate(filters.end_date) }})</td>
                                        <td class="px-4 py-3 text-right font-mono text-lg text-indigo-700 dark:text-indigo-400">{{ endingStock }}</td>
                                        <td colspan="2" class="px-4 py-3 border-l border-indigo-200/50 dark:border-indigo-800/50"></td>
                                        <td class="px-4 py-3 text-right font-mono text-lg text-indigo-700 dark:text-indigo-400">{{ formatCurrency(endingValue) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </template>

                    <template #mobile="{ item: row }">
                        <div class="p-4 border-b border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 flex flex-col gap-2">
                            <div class="flex justify-between items-start">
                                <div>
                                    <span class="font-bold text-gray-900 dark:text-white text-sm bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded">{{ row.reference }}</span>
                                    <div class="text-[10px] text-gray-500 mt-1 uppercase">{{ row.type }}</div>
                                </div>
                                <span class="text-[10px] font-mono text-gray-400 text-right">{{ formatDate(row.date) }}</span>
                            </div>
                            <p class="text-xs text-gray-600 dark:text-gray-400">{{ row.description }}</p>
                            
                            <div class="grid grid-cols-2 gap-2 mt-2 pt-2 border-t border-gray-50 dark:border-gray-800 text-xs">
                                <div>
                                    <div class="text-[10px] text-gray-400 uppercase mb-1">Mutasi Qty</div>
                                    <div class="flex gap-2 items-center">
                                        <span v-if="row.in > 0" class="text-green-600 font-bold">+{{ row.in }}</span>
                                        <span v-if="row.out > 0" class="text-red-500 font-bold">-{{ row.out }}</span>
                                        <span v-if="row.in == 0 && row.out == 0" class="text-gray-400">-</span>
                                        <span class="text-gray-300">|</span>
                                        <span class="font-bold">Saldo: {{ row.balance }}</span>
                                    </div>
                                </div>
                                <div>
                                    <div class="text-[10px] text-gray-400 uppercase mb-1">Valuasi ({{ formatCurrency(row.unit_cost) }})</div>
                                    <div class="flex flex-col gap-1">
                                        <span :class="row.in > 0 ? 'text-green-600' : (row.out > 0 ? 'text-red-500' : 'text-gray-400')">{{ row.in > 0 ? '+' : (row.out > 0 ? '-' : '') }}{{ formatCurrency(row.tx_value) }}</span>
                                        <span class="font-bold text-indigo-600 dark:text-indigo-400 border-t border-gray-100 dark:border-gray-700 pt-1">{{ formatCurrency(row.balance_value) }}</span>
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

    </AuthenticatedLayout>
</template>
