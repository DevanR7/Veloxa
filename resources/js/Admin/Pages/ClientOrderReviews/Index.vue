<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
import Column from 'primevue/column';

import { Search, Eye, ShoppingCart, Inbox, History, AlertCircle, FileCheck, RefreshCw, Clock } from 'lucide-vue-next';

const props = defineProps({
    clientOrders: Object,
    viewTab: String,
    uniqueDates: Object,
    counts: Object,
    metrics: Object,
    filters: Object,
});

const search = ref(props.filters.search || '');
const date_filter = ref(props.filters.date_filter || null);
const status_filter = ref(props.filters.status_filter || null);
const sort = ref(props.filters.sort || 'terbaru');

const dateOptions = computed(() => {
    return [
        { label: 'Semua Periode', value: null },
        ...Object.keys(props.uniqueDates).map(key => ({
            label: props.uniqueDates[key],
            value: key
        }))
    ];
});

const statusOptions = [
    { label: 'Semua Status Riwayat', value: null },
    { label: 'Sudah Invoiced', value: 'invoiced' },
    { label: 'Ditolak (Rejected)', value: 'rejected' },
    { label: 'Dibatalkan (Cancelled)', value: 'cancelled' },
];

const sortOptions = [
    { label: 'Terbaru', value: 'terbaru' },
    { label: 'Terlama', value: 'terlama' },
];

watch([search, date_filter, status_filter, sort], throttle(([s, d, sf, st]) => {
    router.get(route('admin.client-order-reviews.index'), {
        view: props.viewTab, search: s, date_filter: d, status_filter: sf, sort: st
    }, { preserveState: true, replace: true });
}, 300));

const tabOptions = computed(() => [
    { label: 'Menunggu Tinjauan', value: 'pending', icon: Inbox, count: props.counts?.pending || 0, pulse: true, badgeColor: 'bg-amber-500 text-white' },
    { label: 'Siap ke Invoice', value: 'approved', icon: FileCheck, count: props.counts?.approved || 0, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Tahap Revisi Klien', value: 'revision_requested', icon: RefreshCw, count: props.counts?.revision_requested || 0, pulse: true, badgeColor: 'bg-orange-500 text-white' },
    { label: 'Blokir Limit Kredit', value: 'credit_limit_block', icon: AlertCircle, count: props.counts?.credit_limit_block || 0, pulse: true, badgeColor: 'bg-rose-600 text-white' },
    { label: 'Riwayat Selesai', value: 'history', icon: History, count: props.counts?.history || 0, badgeColor: 'bg-gray-400 text-white' }
]);

const changeTab = (targetTab) => {
    router.get(route('admin.client-order-reviews.index'), { view: targetTab }, { preserveScroll: true });
};

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
</script>

<template>
    <Head title="Tinjauan Pesanan Klien" />

    <AuthenticatedLayout>
        <PageHeader title="Tinjauan Pesanan Portal Klien" subtitle="Verifikasi ketersediaan stok dan validasi pesanan masuk dari portal klien." />

        <!-- 4 KPI SUMMARY CARDS (RULE 10) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
            <!-- 1. Total Pesanan Klien -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider block mb-1">Total Pesanan Klien</span>
                    <span class="text-2xl font-black font-mono text-gray-900 dark:text-white">{{ metrics?.total || 0 }}</span>
                </div>
                <div class="w-10 h-10 rounded-md bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <ShoppingCart :size="20" />
                </div>
            </div>

            <!-- 2. Menunggu Tinjauan -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-amber-600 dark:text-amber-400 uppercase tracking-wider block mb-1">Menunggu Tinjauan</span>
                    <span class="text-2xl font-black font-mono text-amber-600 dark:text-amber-400">{{ metrics?.pending || 0 }}</span>
                </div>
                <div class="w-10 h-10 rounded-md bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <Clock :size="20" />
                </div>
            </div>

            <!-- 3. Siap ke Invoice -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider block mb-1">Siap ke Invoice</span>
                    <span class="text-2xl font-black font-mono text-emerald-600 dark:text-emerald-400">{{ metrics?.approved || 0 }}</span>
                </div>
                <div class="w-10 h-10 rounded-md bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <FileCheck :size="20" />
                </div>
            </div>

            <!-- 4. Butuh Tindakan / Revisi -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-rose-600 dark:text-rose-400 uppercase tracking-wider block mb-1">Butuh Tindakan</span>
                    <span class="text-2xl font-black font-mono text-rose-600 dark:text-rose-400">{{ metrics?.action_needed || 0 }}</span>
                </div>
                <div class="w-10 h-10 rounded-md bg-rose-50 dark:bg-rose-900/30 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                    <AlertCircle :size="20" />
                </div>
            </div>
        </div>

        <!-- FOLDER TAB COUNTER (RULE 8: FLUSH DENGAN WRAPPER TABEL) -->
        <div class="flex justify-end -mb-px relative z-10">
            <FolderTabCounter
                :current-count="clientOrders.data?.length || 0"
                :total-count="clientOrders.total || 0"
                unit="Pesanan"
            />
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-md shadow-2xs border border-gray-200/80 dark:border-gray-700/60 overflow-hidden">
            <!-- TOOLBAR & FILTERS BAR (HIERARKI 2 BARIS SESUAI DESIGN.MD RULE 4) -->
            <div class="p-4 bg-gray-50/60 dark:bg-gray-800/40 rounded-t-md space-y-3">
                <!-- BARIS 1: TAB SWITCHER UTAMA -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <TabSwitcher :modelValue="viewTab" @update:modelValue="changeTab" :options="tabOptions" />
                </div>

                <!-- DIVIDER BARIS 1 & BARIS 2 -->
                <div class="-mx-4 border-t border-gray-200/80 dark:border-gray-700/60"></div>

                <!-- BARIS 2: FILTER KONDISIONAL DINAMIS -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-1">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari No. Order atau Klien..." />
                    <SelectInput v-model="date_filter" :options="dateOptions" :filter="false" />
                    <SelectInput v-model="status_filter" :options="statusOptions" :filter="false" :disabled="viewTab !== 'history'" />
                    <SelectInput v-model="sort" :options="sortOptions" :filter="false" />
                </div>
            </div>

            <ResponsiveTable :items="clientOrders.data">
                <template #desktop>
                    <DataTable :value="clientOrders.data" dataKey="order_id" :paginator="false" hoverableRows>
                        <Column field="order_number" header="Nomor SO & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-black text-gray-900 dark:text-white font-mono tracking-wider">{{ data.order_number }}</span>
                                    <span class="text-xs text-gray-500">{{ formatDate(data.order_date) }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="client.client_name" header="Pelanggan (Klien)" sortable>
                            <template #body="{ data }">
                                <span class="font-bold text-gray-900 dark:text-white">{{ data.client?.client_name }}</span>
                            </template>
                        </Column>

                        <Column field="status" header="Status" align="center" sortable>
                            <template #body="{ data }">
                                <span v-if="data.status === 'pending_review' && viewTab === 'credit_limit_block'" class="inline-flex items-center gap-1.5 text-[10px] bg-red-50 text-red-600 border border-red-200 px-2.5 py-1 rounded-md font-bold uppercase tracking-wider dark:bg-red-900/30 dark:border-red-800">
                                    <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span> Terblokir Limit
                                </span>
                                <span v-else-if="data.status === 'pending_review'" class="inline-flex items-center gap-1.5 text-[10px] bg-amber-50 text-amber-600 border border-amber-200 px-2.5 py-1 rounded-md font-bold uppercase tracking-wider dark:bg-amber-900/30 dark:border-amber-800">
                                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span> Perlu Ditinjau
                                </span>
                                <span v-else-if="data.status === 'approved'" class="inline-flex items-center gap-1.5 text-[10px] bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 rounded-md font-bold uppercase tracking-wider dark:bg-emerald-900/30 dark:border-emerald-800">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Disetujui (Siap Invoice)
                                </span>
                                <span v-else-if="data.status === 'revision_requested'" class="inline-flex items-center gap-1.5 text-[10px] bg-orange-50 text-orange-700 border border-orange-200 px-2.5 py-1 rounded-md font-bold uppercase tracking-wider dark:bg-orange-900/30 dark:border-orange-800">
                                    <span class="w-2 h-2 rounded-full bg-orange-500 animate-pulse"></span> Tahap Revisi Klien
                                </span>
                                <span v-else-if="data.status === 'invoiced'" class="text-[10px] bg-blue-50 text-blue-600 border border-blue-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-blue-900/30 dark:border-blue-800">
                                    Sudah Invoiced
                                </span>
                                <span v-else-if="data.status === 'cancelled'" class="text-[10px] bg-gray-100 text-gray-600 border border-gray-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-gray-800 dark:border-gray-700">
                                    Dibatalkan
                                </span>
                                <span v-else class="text-[10px] bg-red-50 text-red-600 border border-red-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-red-900/30 dark:border-red-800">
                                    Ditolak
                                </span>
                            </template>
                        </Column>

                        <Column field="total_amount" header="Total Nilai" align="right" sortable>
                            <template #body="{ data }">
                                <span class="font-black text-gray-900 dark:text-white text-base">{{ formatCurrency(data.total_amount) }}</span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2">
                                    <TableActionButton :icon="Eye" :href="route('admin.client-order-reviews.show', data.order_id)" title="Tinjau Detail" severity="info" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col">
                                <span class="font-bold font-mono text-gray-900">{{ item.order_number }}</span>
                                <span class="text-xs text-gray-500 mt-0.5">{{ item.client?.client_name }}</span>
                            </div>
                            <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded" :class="item.status === 'pending_review' ? 'text-amber-600 bg-amber-50' : (item.status === 'invoiced' ? 'text-blue-600 bg-blue-50' : 'text-red-600 bg-red-50')">
                                {{ item.status === 'pending_review' ? 'Perlu Ditinjau' : item.status }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center pt-2 border-t border-gray-100 dark:border-gray-800">
                            <span class="text-xs text-gray-400">{{ formatDate(item.order_date) }}</span>
                            <span class="font-black text-gray-900 dark:text-white">{{ formatCurrency(item.total_amount) }}</span>
                        </div>
                        <div class="flex items-center justify-end pt-2 border-t border-gray-100 dark:border-gray-800">
                            <TableActionButton :icon="Eye" :href="route('admin.client-order-reviews.show', item.order_id)" title="Tinjau Detail" severity="info" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="clientOrders.total" :rows="clientOrders.per_page" :first="(clientOrders.current_page - 1) * clientOrders.per_page" @page="(e) => router.get(route('admin.client-order-reviews.index', { ...route().params, page: e.page + 1, per_page: e.rows }), {}, { preserveState: true, preserveScroll: true })" />
        </div>
    </AuthenticatedLayout>
</template>

