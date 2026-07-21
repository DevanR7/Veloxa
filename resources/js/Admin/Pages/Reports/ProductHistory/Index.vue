<script setup>
import { ref, watch, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Column from 'primevue/column';

import { History, ClipboardList, Calendar, RotateCcw, Activity, Edit3, PlusCircle } from 'lucide-vue-next';

const props = defineProps({
    products: Array,
    selectedProduct: Object,
    history: Array,
    stats: Object,
    filters: Object,
    isGlobalUser: Boolean
});

const filterForm = ref({
    product_id: props.filters?.product_id || null,
    action: props.filters?.action || 'all',
});

const productOptions = computed(() => props.products.map(p => ({ label: `[${p.product_code || '-'}] ${p.product_name}`, value: p.product_id })));

const actionOptions = [
    { label: 'Semua Aktivitas', value: 'all' },
    { label: 'Dibuat (Created)', value: 'created' },
    { label: 'Diubah (Updated)', value: 'updated' },
    { label: 'Dihapus (Deleted)', value: 'deleted' },
];

const applyFilter = () => {
    if (!filterForm.value.product_id) return;
    
    router.get(route('admin.reports.product-history'), {
        product_id: filterForm.value.product_id,
        action: filterForm.value.action || 'all',
    }, { preserveState: true, replace: true, preserveScroll: true });
};

const resetFilter = () => {
    filterForm.value.product_id = null;
    filterForm.value.action = 'all';
    
    if (props.selectedProduct) {
        router.get(route('admin.reports.product-history'), {}, { preserveState: true, replace: true });
    }
};

watch(
    () => [filterForm.value.product_id, filterForm.value.action],
    throttle(() => {
        applyFilter();
    }, 400),
    { deep: true }
);

const formatDate = (dateString) => {
    if (!dateString || dateString === '-') return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};
</script>

<template>
    <Head title="Audit Trail Produk" />

    <AuthenticatedLayout>
        <PageHeader title="Master Data Audit Trail Produk" subtitle="Log rekam jejak histori perubahan master data produk (Harga, Nama, Kategori, dll)." />

        <!-- STATS CARDS -->
        <div v-if="selectedProduct && stats" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <!-- Total Aktivitas -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-5 shadow-sm hover:shadow-md transition-all duration-300 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Total Aktivitas</span>
                    <span class="text-2xl font-black text-indigo-600 dark:text-indigo-400 font-mono group-hover:scale-105 transition-transform duration-300 inline-block">{{ stats.totalActivities }}</span>
                    <span class="text-[10px] text-gray-500 block font-mono">Semua log tercatat</span>
                </div>
                <div class="w-12 h-12 rounded-lg bg-indigo-50 dark:bg-indigo-950/20 flex items-center justify-center shrink-0 border border-indigo-100 dark:border-indigo-900/30 text-indigo-500">
                    <ClipboardList :size="22" />
                </div>
            </div>

            <!-- Total Created -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-5 shadow-sm hover:shadow-md transition-all duration-300 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Log Pembuatan</span>
                    <span class="text-2xl font-black text-green-600 dark:text-green-400 font-mono group-hover:scale-105 transition-transform duration-300 inline-block">{{ stats.totalCreated }}</span>
                    <span class="text-[10px] text-gray-500 block font-mono">Aksi created</span>
                </div>
                <div class="w-12 h-12 rounded-lg bg-green-50 dark:bg-green-950/20 flex items-center justify-center shrink-0 border border-green-100 dark:border-green-900/30 text-green-500">
                    <PlusCircle :size="22" />
                </div>
            </div>

            <!-- Total Updated -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-5 shadow-sm hover:shadow-md transition-all duration-300 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Log Perubahan</span>
                    <span class="text-2xl font-black text-blue-600 dark:text-blue-400 font-mono group-hover:scale-105 transition-transform duration-300 inline-block">{{ stats.totalUpdated }}</span>
                    <span class="text-[10px] text-gray-500 block font-mono">Aksi updated</span>
                </div>
                <div class="w-12 h-12 rounded-lg bg-blue-50 dark:bg-blue-950/20 flex items-center justify-center shrink-0 border border-blue-100 dark:border-blue-900/30 text-blue-500">
                    <Edit3 :size="22" />
                </div>
            </div>

            <!-- Aktivitas Terakhir -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-5 shadow-sm hover:shadow-md transition-all duration-300 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Aktivitas Terakhir</span>
                    <span class="text-sm font-black text-gray-950 dark:text-white block pt-1.5">{{ stats.latestActivity }}</span>
                    <span class="text-[10px] text-gray-500 dark:text-gray-400 block font-mono">Timestamp terakhir diubah</span>
                </div>
                <div class="w-12 h-12 rounded-lg bg-gray-50 dark:bg-gray-850 flex items-center justify-center shrink-0 border border-gray-100 dark:border-gray-700 text-gray-450 group-hover:text-gray-600 dark:group-hover:text-gray-200 transition-colors">
                    <Calendar :size="22" />
                </div>
            </div>
        </div>

        <CardWrapper class="mb-20 overflow-hidden">
            <!-- Filter Header -->
            <div class="bg-gray-50/50 dark:bg-gray-800/30 border-b border-gray-100 dark:border-gray-800 rounded-t-2xl">
                <!-- Top Tier: Tab Switcher (Kategori Global) & Reset Button -->
                <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <TabSwitcher v-model="filterForm.action" :options="actionOptions" />
                    <SecondaryButton @click="resetFilter" :icon="RotateCcw" label="Reset Filter" class="shrink-0 text-xs" />
                </div>
                
                <!-- Bottom Tier: Dynamic Filters -->
                <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 border-t border-gray-200 dark:border-gray-700 items-end">
                    <SelectInput v-model="filterForm.product_id" :options="productOptions" label="Pilih Komoditas Produk *" filter placeholder="Ketik nama produk..." class="sm:col-span-2 lg:col-span-12" />
                </div>
            </div>

            <!-- Content Area (Table or Empty State) -->
            <div v-if="!selectedProduct" class="py-20 text-center text-gray-400 bg-white dark:bg-gray-900">
                <Activity :size="48" class="mx-auto mb-3 opacity-20 text-indigo-500" />
                <p class="text-sm font-medium">Silakan pilih produk untuk melihat jejak rekam perubahannya.</p>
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
                        <DataTable :value="history" dataKey="id" :paginator="false" hoverableRows>
                            <Column header="Waktu" style="width: 15%">
                                <template #body="{ data }">
                                    <span class="font-mono text-xs text-gray-600 dark:text-gray-400">{{ formatDate(data.date) }}</span>
                                </template>
                            </Column>

                            <Column header="User" style="width: 15%">
                                <template #body="{ data }">
                                    <span class="font-bold text-gray-900 dark:text-white text-sm">{{ data.user_name }}</span>
                                </template>
                            </Column>

                            <Column header="Aksi" style="width: 12%">
                                <template #body="{ data }">
                                    <span class="text-[9px] tracking-wider font-bold uppercase px-2 py-0.5 rounded border" :class="{
                                        'bg-green-50 text-green-600 border-green-200': data.action === 'created',
                                        'bg-blue-50 text-blue-600 border-blue-200': data.action === 'updated',
                                        'bg-red-50 text-red-600 border-red-200': data.action === 'deleted'
                                    }">
                                        {{ data.action }}
                                    </span>
                                </template>
                            </Column>

                            <Column header="Deskripsi" style="width: 20%">
                                <template #body="{ data }">
                                    <span class="text-xs text-gray-600 dark:text-gray-400">{{ data.description }}</span>
                                </template>
                            </Column>

                            <Column header="Detail Perubahan (Properties)">
                                <template #body="{ data }">
                                    <div v-if="data.properties && Object.keys(data.properties).length > 0" class="flex flex-wrap gap-1">
                                        <span v-for="(value, key) in data.properties" :key="key" class="inline-flex items-center gap-1 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-[10px] px-2 py-1 rounded border border-gray-200 dark:border-gray-700">
                                            <span class="font-bold font-mono">{{ key }}:</span>
                                            <span class="truncate max-w-[150px]" :title="String(value)">{{ String(value) }}</span>
                                        </span>
                                    </div>
                                    <span v-else class="text-gray-300 dark:text-gray-600 text-xs italic">-</span>
                                </template>
                            </Column>
                        </DataTable>
                    </template>

                    <template #mobile="{ item: row }">
                        <div class="p-4 border-b border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 flex flex-col gap-2">
                            <div class="flex justify-between items-center">
                                <span class="text-[10px] font-mono text-gray-400">{{ formatDate(row.date) }}</span>
                                <span class="text-[9px] tracking-wider font-bold uppercase px-2 py-0.5 rounded border" :class="{
                                    'bg-green-50 text-green-600 border-green-200': row.action === 'created',
                                    'bg-blue-50 text-blue-600 border-blue-200': row.action === 'updated',
                                    'bg-red-50 text-red-600 border-red-200': row.action === 'deleted'
                                }">
                                    {{ row.action }}
                                </span>
                            </div>
                            <div class="flex justify-between items-start">
                                <span class="font-bold text-gray-900 dark:text-white text-sm">{{ row.user_name }}</span>
                                <p class="text-xs text-gray-600 dark:text-gray-400 text-right">{{ row.description }}</p>
                            </div>
                            <div v-if="row.properties && Object.keys(row.properties).length > 0" class="pt-2 mt-2 border-t border-gray-50 dark:border-gray-800">
                                <div class="text-[10px] font-bold text-gray-500 mb-1">Perubahan:</div>
                                <div class="flex flex-wrap gap-1">
                                    <span v-for="(value, key) in row.properties" :key="key" class="bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-[9px] px-1.5 py-0.5 rounded border border-gray-200 dark:border-gray-700">
                                        <span class="font-bold font-mono">{{ key }}:</span> {{ String(value) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </template>

                    <template #empty>
                        <div class="py-12 text-center text-gray-400 italic">Belum ada riwayat perubahan tercatat untuk produk ini.</div>
                    </template>
                </ResponsiveTable>
            </div>
        </CardWrapper>

    </AuthenticatedLayout>
</template>

