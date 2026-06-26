<script setup>
import { ref, watch, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import Column from 'primevue/column';

import { History, Package, ArrowDownRight, ArrowUpRight, TrendingUp, TrendingDown, ClipboardList, Calendar } from 'lucide-vue-next';

const props = defineProps({
    products: Array,
    selectedProduct: Object,
    history: Array,
    totalIn: Number,
    totalOut: Number,
    totalTransactions: Number,
    latestActivity: String,
    filters: Object,
    branches: Array,
    isGlobalUser: Boolean
});

const filterForm = ref({
    product_id: props.filters.product_id || null,
    branch_id: props.filters.branch_id || null,
    type: props.filters.type || 'all',
});

const productOptions = computed(() => props.products.map(p => ({ label: `[${p.product_code || '-'}] ${p.product_name}`, value: p.product_id })));
const branchOptions = computed(() => {
    let opts = [{ label: 'Konsolidasi Semua Cabang (Pusat)', value: null }];
    props.branches.forEach(b => opts.push({ label: b.name, value: b.id }));
    return opts;
});

const typeOptions = [
    { label: 'Semua Tipe Dokumen', value: 'all' },
    { label: 'Pembelian (Purchase)', value: 'purchase' },
    { label: 'Penjualan (Sales)', value: 'sale' },
    { label: 'Stock Opname', value: 'opname' },
    { label: 'Retur (Beli & Jual)', value: 'return' },
];

const applyFilter = () => {
    if (!filterForm.value.product_id) return;
    
    router.get(route('admin.reports.product-history'), {
        product_id: filterForm.value.product_id,
        branch_id: filterForm.value.branch_id,
        type: filterForm.value.type,
    }, { preserveState: true, replace: true, preserveScroll: true });
};

// Auto-apply filters when any form value changes
watch(
    () => [filterForm.value.product_id, filterForm.value.branch_id, filterForm.value.type],
    throttle(() => {
        applyFilter();
    }, 400),
    { deep: true }
);

const formatDate = (dateString) => {
    if (!dateString || dateString === '-') return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};
</script>

<template>
    <Head title="Riwayat Global Produk" />

    <AuthenticatedLayout>
        <PageHeader title="Riwayat Global Transaksi Produk" subtitle="Log audit seluruh transaksi dokumen (Beli, Jual, Retur, Opname) yang melibatkan produk ini sepanjang masa." />

        <!-- STATS CARDS -->
        <div v-if="selectedProduct" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <!-- Total Masuk -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 shadow-sm hover:shadow-md transition-all duration-300 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Total Qty Masuk (In)</span>
                    <span class="text-2xl font-black text-green-600 dark:text-green-400 font-mono group-hover:scale-105 transition-transform duration-300 inline-block">+{{ totalIn }}</span>
                    <span class="text-[10px] text-green-500/80 block font-mono">Semua dokumen masuk</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-green-50 dark:bg-green-950/20 flex items-center justify-center shrink-0 border border-green-100 dark:border-green-900/30 text-green-500">
                    <TrendingUp :size="22" />
                </div>
            </div>

            <!-- Total Keluar -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 shadow-sm hover:shadow-md transition-all duration-300 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Total Qty Keluar (Out)</span>
                    <span class="text-2xl font-black text-red-500 dark:text-red-400 font-mono group-hover:scale-105 transition-transform duration-300 inline-block">-{{ totalOut }}</span>
                    <span class="text-[10px] text-red-500/80 block font-mono">Semua dokumen keluar</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-red-50 dark:bg-red-950/20 flex items-center justify-center shrink-0 border border-red-100 dark:border-red-900/30 text-red-500">
                    <TrendingDown :size="22" />
                </div>
            </div>

            <!-- Total Transaksi -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 shadow-sm hover:shadow-md transition-all duration-300 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Frekuensi Dokumen</span>
                    <span class="text-2xl font-black text-blue-600 dark:text-blue-400 font-mono group-hover:scale-105 transition-transform duration-300 inline-block">{{ totalTransactions }}</span>
                    <span class="text-[10px] text-gray-500 dark:text-gray-400 block font-mono">Total mutasi transaksi</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-950/20 flex items-center justify-center shrink-0 border border-blue-100 dark:border-blue-900/30 text-blue-500">
                    <ClipboardList :size="22" />
                </div>
            </div>

            <!-- Aktivitas Terakhir -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 shadow-sm hover:shadow-md transition-all duration-300 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Aktivitas Terakhir</span>
                    <span class="text-sm font-black text-gray-950 dark:text-white block pt-1.5">{{ formatDate(latestActivity) }}</span>
                    <span class="text-[10px] text-gray-500 dark:text-gray-400 block font-mono">Tanggal entri terakhir</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-gray-50 dark:bg-gray-850 flex items-center justify-center shrink-0 border border-gray-100 dark:border-gray-700 text-gray-450 group-hover:text-gray-600 dark:group-hover:text-gray-200 transition-colors">
                    <Calendar :size="22" />
                </div>
            </div>
        </div>

        <CardWrapper class="mb-20 overflow-hidden">
            <!-- Filter Header -->
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 border-b border-gray-100 dark:border-gray-800 items-end rounded-t-2xl">
                <SelectInput v-model="filterForm.product_id" :options="productOptions" label="Pilih Komoditas Produk *" filter placeholder="Ketik nama produk..." :class="isGlobalUser ? 'sm:col-span-2 lg:col-span-6' : 'sm:col-span-2 lg:col-span-8'" />
                <SelectInput v-if="isGlobalUser" v-model="filterForm.branch_id" :options="branchOptions" label="Lokasi Gudang" class="sm:col-span-1 lg:col-span-3" />
                <SelectInput v-model="filterForm.type" :options="typeOptions" label="Filter Sifat Transaksi" :class="isGlobalUser ? 'sm:col-span-1 lg:col-span-3' : 'sm:col-span-1 lg:col-span-4'" />
            </div>

            <!-- Content Area (Table or Empty State) -->
            <div v-if="!selectedProduct" class="py-20 text-center text-gray-400 bg-white dark:bg-gray-900">
                <History :size="48" class="mx-auto mb-3 opacity-20 text-blue-500" />
                <p class="text-sm font-medium">Silakan pilih produk untuk melihat jejak rekam transaksinya.</p>
            </div>

            <div v-else>
                <div class="p-6 border-b border-gray-100 dark:border-gray-800 bg-white dark:bg-gray-900 flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white uppercase">{{ selectedProduct.product_name }}</h3>
                        <p class="text-xs text-gray-500 font-mono mt-0.5">KODE: {{ selectedProduct.product_code || '-' }}</p>
                    </div>
                </div>

                <ResponsiveTable :items="history">
                    <template #desktop>
                        <DataTable :value="history" dataKey="reference" :paginator="false" hoverableRows>
                            <Column header="Waktu Dokumen" style="width: 15%">
                                <template #body="{ data }">
                                    <span class="font-mono text-xs text-gray-600 dark:text-gray-400">{{ formatDate(data.date) }}</span>
                                </template>
                            </Column>

                            <Column header="Sifat Transaksi" style="width: 18%">
                                <template #body="{ data }">
                                    <span class="text-[9px] tracking-wider font-bold uppercase px-2 py-0.5 rounded border" :class="{
                                        'bg-blue-50 text-blue-600 border-blue-200 dark:bg-blue-950/20 dark:text-blue-400 dark:border-blue-800': data.type === 'Pembelian' || data.type === 'Retur Beli',
                                        'bg-indigo-50 text-indigo-600 border-indigo-200 dark:bg-indigo-950/20 dark:text-indigo-400 dark:border-indigo-800': data.type === 'Penjualan' || data.type === 'Retur Jual',
                                        'bg-amber-50 text-amber-600 border-amber-200 dark:bg-amber-950/20 dark:text-amber-400 dark:border-amber-800': data.type === 'Stock Opname'
                                    }">
                                        {{ data.type }}
                                    </span>
                                </template>
                            </Column>

                            <Column header="No. Bukti / Referensi" style="width: 22%">
                                <template #body="{ data }">
                                    <span class="font-bold text-gray-900 dark:text-white tracking-wide">{{ data.reference }}</span>
                                </template>
                            </Column>

                            <Column header="Keterangan">
                                <template #body="{ data }">
                                    <span class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed">{{ data.description }}</span>
                                </template>
                            </Column>

                            <Column header="In (Masuk)" style="width: 12%" class="text-center">
                                <template #body="{ data }">
                                    <span v-if="data.qty_in > 0" class="font-bold text-green-600 flex items-center justify-center gap-1">
                                        <ArrowDownRight :size="14"/> {{ data.qty_in }}
                                    </span>
                                    <span v-else class="text-gray-300 dark:text-gray-700">-</span>
                                </template>
                            </Column>

                            <Column header="Out (Keluar)" style="width: 12%" class="text-center">
                                <template #body="{ data }">
                                    <span v-if="data.qty_out > 0" class="font-bold text-red-500 flex items-center justify-center gap-1">
                                        <ArrowUpRight :size="14"/> {{ data.qty_out }}
                                    </span>
                                    <span v-else class="text-gray-300 dark:text-gray-700">-</span>
                                </template>
                            </Column>
                        </DataTable>
                    </template>

                    <template #mobile="{ item: row }">
                        <div class="p-4 border-b border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 flex flex-col gap-2">
                            <div class="flex justify-between items-center">
                                <span class="text-[10px] font-mono text-gray-400">{{ formatDate(row.date) }}</span>
                                <span class="text-[9px] tracking-wider font-bold uppercase px-2 py-0.5 rounded border" :class="{
                                    'bg-blue-50 text-blue-600 border-blue-200': row.type === 'Pembelian' || row.type === 'Retur Beli',
                                    'bg-indigo-50 text-indigo-600 border-indigo-200': row.type === 'Penjualan' || row.type === 'Retur Jual',
                                    'bg-amber-50 text-amber-600 border-amber-200': row.type === 'Stock Opname'
                                }">
                                    {{ row.type }}
                                </span>
                            </div>
                            <div class="flex justify-between items-start">
                                <span class="font-bold text-gray-900 dark:text-white text-xs bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded">{{ row.reference }}</span>
                                <p class="text-xs text-gray-600 dark:text-gray-400 text-right">{{ row.description }}</p>
                            </div>
                            <div class="flex justify-end gap-3 pt-2 border-t border-gray-50 dark:border-gray-800 text-xs">
                                <span v-if="row.qty_in > 0" class="text-green-600 font-bold flex items-center gap-0.5"><ArrowDownRight :size="12"/> Masuk: {{ row.qty_in }}</span>
                                <span v-if="row.qty_out > 0" class="text-red-500 font-bold flex items-center gap-0.5"><ArrowUpRight :size="12"/> Keluar: {{ row.qty_out }}</span>
                            </div>
                        </div>
                    </template>

                    <template #empty>
                        <div class="py-12 text-center text-gray-400 italic">Belum ada riwayat transaksi tercatat untuk produk ini.</div>
                    </template>
                </ResponsiveTable>
            </div>
        </CardWrapper>

    </AuthenticatedLayout>
</template>