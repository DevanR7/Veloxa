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

import { Printer, Package, Layers, TrendingUp, TrendingDown, CheckCircle2 } from 'lucide-vue-next';

const props = defineProps({
    products: Array,
    selectedProduct: Object,
    stockCardData: Array,
    openingStock: Number,
    endingStock: Number,
    totalIn: Number,
    totalOut: Number,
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

const applyFilter = () => {
    if (!filterForm.value.product_id) return;
    
    router.get(route('admin.reports.stock-card'), {
        product_id: filterForm.value.product_id,
        branch_id: filterForm.value.branch_id,
        type: filterForm.value.type,
        start_date: formatDateString(filterForm.value.start_date),
        end_date: formatDateString(filterForm.value.end_date),
    }, { preserveState: true, replace: true, preserveScroll: true });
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
            <div class="relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 shadow-sm hover:shadow-md transition-all duration-300 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Saldo Awal</span>
                    <span class="text-2xl font-black text-gray-900 dark:text-white font-mono group-hover:scale-105 transition-transform duration-300 inline-block">{{ openingStock }}</span>
                    <span class="text-[10px] text-gray-500 dark:text-gray-400 block font-mono">Per {{ formatDate(filters.start_date) }}</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-gray-50 dark:bg-gray-850 flex items-center justify-center shrink-0 border border-gray-100 dark:border-gray-700 text-gray-450 group-hover:text-gray-600 dark:group-hover:text-gray-200 transition-colors">
                    <Layers :size="22" />
                </div>
            </div>

            <!-- Total Masuk -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 shadow-sm hover:shadow-md transition-all duration-300 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Total Masuk (In)</span>
                    <span class="text-2xl font-black text-green-600 dark:text-green-400 font-mono group-hover:scale-105 transition-transform duration-300 inline-block">+{{ totalIn }}</span>
                    <span class="text-[10px] text-green-500/80 block font-mono">Periode ini</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-green-50 dark:bg-green-950/20 flex items-center justify-center shrink-0 border border-green-100 dark:border-green-900/30 text-green-500">
                    <TrendingUp :size="22" />
                </div>
            </div>

            <!-- Total Keluar -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 shadow-sm hover:shadow-md transition-all duration-300 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Total Keluar (Out)</span>
                    <span class="text-2xl font-black text-red-500 dark:text-red-400 font-mono group-hover:scale-105 transition-transform duration-300 inline-block">-{{ totalOut }}</span>
                    <span class="text-[10px] text-red-500/80 block font-mono">Periode ini</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-red-50 dark:bg-red-950/20 flex items-center justify-center shrink-0 border border-red-100 dark:border-red-900/30 text-red-500">
                    <TrendingDown :size="22" />
                </div>
            </div>

            <!-- Saldo Akhir -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 shadow-sm hover:shadow-md transition-all duration-300 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Saldo Akhir</span>
                    <span class="text-2xl font-black text-indigo-600 dark:text-indigo-400 font-mono group-hover:scale-105 transition-transform duration-300 inline-block">{{ endingStock }}</span>
                    <span class="text-[10px] text-gray-500 dark:text-gray-400 block font-mono">Per {{ formatDate(filters.end_date) }}</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-indigo-50 dark:bg-indigo-950/20 flex items-center justify-center shrink-0 border border-indigo-100 dark:border-indigo-900/30 text-indigo-500">
                    <CheckCircle2 :size="22" />
                </div>
            </div>
        </div>

        <CardWrapper class="mb-20 overflow-hidden">
            <!-- Filter Header -->
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 border-b border-gray-100 dark:border-gray-800 items-end rounded-t-2xl">
                <SelectInput v-model="filterForm.product_id" :options="productOptions" label="Pilih Komoditas Produk *" filter placeholder="Ketik nama produk..." :class="isGlobalUser ? 'sm:col-span-2 lg:col-span-4' : 'sm:col-span-2 lg:col-span-6'" />
                <SelectInput v-if="isGlobalUser" v-model="filterForm.branch_id" :options="branchOptions" label="Lokasi Gudang" class="sm:col-span-1 lg:col-span-2" />
                <SelectInput v-model="filterForm.type" :options="typeOptions" label="Tipe Transaksi" class="sm:col-span-1 lg:col-span-2" />
                <DateInput v-model="filterForm.start_date" label="Dari Tanggal" class="sm:col-span-1 lg:col-span-2" />
                <DateInput v-model="filterForm.end_date" label="Sampai Tanggal" class="sm:col-span-1 lg:col-span-2" />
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
                                        <th class="px-6 py-4 w-32">Tanggal</th>
                                        <th class="px-6 py-4">Nomor Bukti / Referensi</th>
                                        <th class="px-6 py-4">Keterangan Transaksi</th>
                                        <th class="px-6 py-4 text-center text-green-600 w-32 border-l border-gray-200 dark:border-gray-700">Masuk (In)</th>
                                        <th class="px-6 py-4 text-center text-red-600 w-32">Keluar (Out)</th>
                                        <th class="px-6 py-4 text-right text-indigo-600 w-36 bg-gray-50 dark:bg-gray-900/50">Saldo (Balance)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                    <tr class="bg-amber-50/50 dark:bg-amber-900/10 font-bold text-gray-700 dark:text-gray-300">
                                        <td colspan="5" class="px-6 py-4 text-right uppercase tracking-wider text-[10px]">Saldo Awal (Per {{ formatDate(filters.start_date) }})</td>
                                        <td class="px-6 py-4 text-right font-mono">{{ openingStock }}</td>
                                    </tr>

                                    <tr v-for="(row, idx) in stockCardData" :key="idx" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                                        <td class="px-6 py-3.5 font-mono text-xs">{{ formatDate(row.date) }}</td>
                                        <td class="px-6 py-3.5 font-bold text-gray-900 dark:text-white tracking-wide">{{ row.reference }}</td>
                                        <td class="px-6 py-3.5 text-xs text-gray-500 leading-relaxed">{{ row.description }}</td>
                                        <td class="px-6 py-3.5 text-center font-bold text-green-600 border-l border-gray-100 dark:border-gray-800">{{ row.in > 0 ? '+' + row.in : '-' }}</td>
                                        <td class="px-6 py-3.5 text-center font-bold text-red-500">{{ row.out > 0 ? '-' + row.out : '-' }}</td>
                                        <td class="px-6 py-3.5 text-right font-black text-gray-900 dark:text-white font-mono bg-gray-50/50 dark:bg-gray-900/30">{{ row.balance }}</td>
                                    </tr>

                                    <tr v-if="stockCardData.length === 0">
                                        <td colspan="6" class="py-12 text-center text-gray-400 italic">Tidak ada mutasi pergerakan barang pada rentang tanggal ini.</td>
                                    </tr>

                                    <tr class="bg-indigo-50/50 dark:bg-indigo-900/20 font-black text-gray-900 dark:text-white border-t-2 border-indigo-200 dark:border-indigo-800">
                                        <td colspan="5" class="px-6 py-4 text-right uppercase tracking-wider text-xs text-indigo-800 dark:text-indigo-400">Saldo Akhir (Per {{ formatDate(filters.end_date) }})</td>
                                        <td class="px-6 py-4 text-right font-mono text-lg text-indigo-700 dark:text-indigo-400">{{ endingStock }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </template>

                    <template #mobile="{ item: row }">
                        <div class="p-4 border-b border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 flex flex-col gap-2">
                            <div class="flex justify-between items-center">
                                <span class="text-[10px] font-mono text-gray-400">{{ formatDate(row.date) }}</span>
                                <span class="font-bold text-gray-900 dark:text-white text-xs bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded">{{ row.reference }}</span>
                            </div>
                            <p class="text-xs text-gray-600 dark:text-gray-400">{{ row.description }}</p>
                            <div class="flex justify-between items-center pt-2 border-t border-gray-50 dark:border-gray-800 text-xs">
                                <div class="flex gap-3">
                                    <span v-if="row.in > 0" class="text-green-600 font-bold">+{{ row.in }}</span>
                                    <span v-if="row.out > 0" class="text-red-500 font-bold">-{{ row.out }}</span>
                                </div>
                                <span class="font-bold text-indigo-600 dark:text-indigo-400">Saldo: {{ row.balance }}</span>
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