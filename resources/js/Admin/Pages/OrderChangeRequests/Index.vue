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
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
import Column from 'primevue/column';

import { Search, Eye, ArrowRightLeft, FileWarning, Inbox, History, CheckCircle2, XCircle, AlertCircle, Clock } from 'lucide-vue-next';

const props = defineProps({
    changeRequests: Object,
    uniqueDates: Object,
    viewTab: String,
    counts: Object,
    metrics: Object,
    filters: Object,
});

const search = ref(props.filters.search || '');
const date_filter = ref(props.filters.date_filter || null);
const type_filter = ref(props.filters.type_filter || null);
const sort = ref(props.filters.sort || 'terbaru');

const dateOptions = computed(() => {
    return [
        { label: 'Semua Periode', value: null },
        ...Object.keys(props.uniqueDates || {}).map(key => ({
            label: props.uniqueDates[key],
            value: key
        }))
    ];
});

const typeOptions = [
    { label: 'Semua Tipe Ajuan', value: null },
    { label: 'Revisi / Modifikasi Item', value: 'modify' },
    { label: 'Pembatalan Total (Cancel)', value: 'cancel' },
];

const sortOptions = [
    { label: 'Paling Baru Masuk', value: 'terbaru' },
    { label: 'Paling Lama Masuk', value: 'terlama' },
];

watch([search, date_filter, type_filter, sort], throttle(([s, d, tf, st]) => {
    router.get(route('admin.order-change-requests.index'), {
        view: props.viewTab, search: s, date_filter: d, type_filter: tf, sort: st, source: props.filters?.source
    }, { preserveState: true, replace: true });
}, 300));

const tabOptions = computed(() => [
    { label: 'Menunggu Persetujuan', value: 'pending', icon: Inbox, count: props.counts?.pending || 0, pulse: true, badgeColor: 'bg-amber-500 text-white' },
    { label: 'Riwayat Diproses', value: 'history', icon: History, count: props.counts?.history || 0, badgeColor: 'bg-gray-400 text-white' }
]);

const changeTab = (targetTab) => {
    router.get(route('admin.order-change-requests.index'), { view: targetTab, source: props.filters?.source }, { preserveScroll: true });
};

const formatReqId = (req) => req.request_number || `REQ-${String(req.request_id).padStart(4, '0')}`;
const formatDate = (dateString) => new Date(dateString).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
</script>

<template>
    <Head title="Ajuan Perubahan (Change Request)" />

    <AuthenticatedLayout>
        <PageHeader title="Ajuan Perubahan Order Klien" subtitle="Kelola dan berikan persetujuan untuk permintaan revisi atau pembatalan SO dari klien." />

        <!-- 4 KPI SUMMARY CARDS (RULE 10) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
            <!-- 1. Total Ajuan -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider block mb-1">Total Ajuan</span>
                    <span class="text-2xl font-black font-mono text-gray-900 dark:text-white">{{ metrics?.total || 0 }}</span>
                </div>
                <div class="w-10 h-10 rounded-md bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <Inbox :size="20" />
                </div>
            </div>

            <!-- 2. Menunggu Review -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-amber-600 dark:text-amber-400 uppercase tracking-wider block mb-1">Menunggu Review</span>
                    <span class="text-2xl font-black font-mono text-amber-600 dark:text-amber-400">{{ metrics?.pending || 0 }}</span>
                </div>
                <div class="w-10 h-10 rounded-md bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <Clock :size="20" />
                </div>
            </div>

            <!-- 3. Disetujui -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider block mb-1">Disetujui</span>
                    <span class="text-2xl font-black font-mono text-emerald-600 dark:text-emerald-400">{{ metrics?.approved || 0 }}</span>
                </div>
                <div class="w-10 h-10 rounded-md bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <CheckCircle2 :size="20" />
                </div>
            </div>

            <!-- 4. Ditolak -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-rose-600 dark:text-rose-400 uppercase tracking-wider block mb-1">Ditolak</span>
                    <span class="text-2xl font-black font-mono text-rose-600 dark:text-rose-400">{{ metrics?.rejected || 0 }}</span>
                </div>
                <div class="w-10 h-10 rounded-md bg-rose-50 dark:bg-rose-900/30 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                    <XCircle :size="20" />
                </div>
            </div>
        </div>

        <!-- FOLDER TAB COUNTER (RULE 8: FLUSH DENGAN WRAPPER TABEL) -->
        <div class="flex justify-end -mb-px relative z-10">
            <FolderTabCounter
                :current-count="changeRequests.data?.length || 0"
                :total-count="changeRequests.total || 0"
                unit="Ajuan"
            />
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-md shadow-2xs border border-gray-200/80 dark:border-gray-700/60 overflow-hidden">
            <!-- TOOLBAR & FILTERS BAR (HIERARKI 2 BARIS SESUAI DESIGN.MD RULE 4) -->
            <div class="p-4 bg-gray-50/60 dark:bg-gray-800/40 rounded-t-md space-y-3">
                <!-- BARIS 1: TAB SWITCHER UTAMA -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <TabSwitcher :modelValue="viewTab" @update:modelValue="changeTab" :options="tabOptions" />
                </div>

                <!-- DIVIDER BARIS BARIS 1 & BARIS 2 -->
                <div class="-mx-4 border-t border-gray-200/80 dark:border-gray-700/60"></div>

                <!-- BARIS 2: FILTER KONDISIONAL DINAMIS -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-1">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari Kode REQ / No. SO / Klien..." />
                    <SelectInput v-model="date_filter" :options="dateOptions" :filter="false" />
                    <SelectInput v-model="type_filter" :options="typeOptions" :filter="false" />
                    <SelectInput v-model="sort" :options="sortOptions" :filter="false" />
                </div>
            </div>

            <ResponsiveTable :items="changeRequests.data">
                <template #desktop>
                    <DataTable :value="changeRequests.data" dataKey="request_id" :paginator="false" hoverableRows>
                        <Column field="request_id" header="Kode REQ & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-black text-gray-900 dark:text-white font-mono tracking-wider">{{ formatReqId(data) }}</span>
                                    <span class="text-[11px] text-gray-500 font-mono">{{ formatDate(data.created_at) }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="client.client_name" header="Terkait Klien & Nomor SO" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-bold text-gray-900 dark:text-white text-sm">{{ data.client?.client_name }}</span>
                                    <span class="text-xs text-gray-500 font-mono flex items-center gap-1">
                                        <span class="text-gray-400">Target SO:</span> 
                                        <strong class="text-indigo-600 dark:text-indigo-400">{{ data.order?.order_number }}</strong>
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column field="request_type" header="Tipe Permintaan" sortable>
                            <template #body="{ data }">
                                <span v-if="data.request_type === 'cancel'" class="inline-flex items-center gap-1 text-[10px] bg-rose-50 text-rose-700 border border-rose-200/80 px-2 py-0.5 rounded-md font-black uppercase dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-900/60">
                                    <FileWarning :size="12"/> Batal Order Total
                                </span>
                                <span v-else class="inline-flex items-center gap-1 text-[10px] bg-blue-50 text-blue-700 border border-blue-200/80 px-2 py-0.5 rounded-md font-black uppercase dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-900/60">
                                    <ArrowRightLeft :size="12"/> Revisi Item
                                </span>
                            </template>
                        </Column>

                        <Column field="status" header="Status Keputusan" align="center" sortable>
                            <template #body="{ data }">
                                <span v-if="data.status === 'pending'" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wide bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-900/60">
                                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                                    Menunggu Review
                                </span>
                                <span v-else-if="data.status === 'approved'" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wide bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-900/60">
                                    <CheckCircle2 :size="12"/> Disetujui
                                </span>
                                <span v-else class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wide bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-900/60">
                                    <XCircle :size="12"/> Ditolak
                                </span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2">
                                    <TableActionButton :icon="Eye" :href="route('admin.order-change-requests.show', data.request_id)" title="Tinjau & Proses Ajuan" severity="info" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 flex flex-col gap-3 border-b border-gray-150 dark:border-gray-800 last:border-0">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col">
                                <span class="font-black font-mono text-gray-900 dark:text-white text-base">{{ formatReqId(item) }}</span>
                                <span class="text-xs font-bold text-gray-800 dark:text-gray-200 mt-0.5">{{ item.client?.client_name }}</span>
                                <span class="text-[11px] text-gray-500 font-mono">SO: {{ item.order?.order_number }}</span>
                            </div>
                            <span v-if="item.request_type === 'cancel'" class="text-[10px] font-black uppercase px-2 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300">Batal Order</span>
                            <span v-else class="text-[10px] font-black uppercase px-2 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300">Revisi Item</span>
                        </div>
                        <div class="flex justify-between items-center pt-2 border-t border-dashed border-gray-150 dark:border-gray-800">
                            <span class="text-xs text-gray-400 font-mono">{{ formatDate(item.created_at) }}</span>
                            <span v-if="item.status === 'pending'" class="text-[10px] font-bold text-amber-600 uppercase">Menunggu Review</span>
                            <span v-else-if="item.status === 'approved'" class="text-[10px] font-bold text-emerald-600 uppercase">Disetujui</span>
                            <span v-else class="text-[10px] font-bold text-rose-600 uppercase">Ditolak</span>
                        </div>
                        <div class="flex items-center justify-end pt-2 border-t border-gray-100 dark:border-gray-800">
                            <TableActionButton :icon="Eye" :href="route('admin.order-change-requests.show', item.request_id)" title="Tinjau & Proses Ajuan" severity="info" />
                        </div>
                    </div>
                </template>

                <template #empty>
                    <div class="text-center py-12 text-gray-400 dark:text-gray-500">
                        <AlertCircle class="w-10 h-10 mx-auto mb-2 opacity-40" />
                        <p class="text-sm font-semibold text-gray-600 dark:text-gray-400">Tidak ada ajuan perubahan order yang ditemukan.</p>
                        <p class="text-xs text-gray-400 mt-1">Coba sesuaikan pencarian atau kata kunci filter Anda.</p>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="changeRequests.total" :rows="changeRequests.per_page" :first="(changeRequests.current_page - 1) * changeRequests.per_page" @page="(e) => router.get(route('admin.order-change-requests.index', { ...route().params, page: e.page + 1, per_page: e.rows }), {}, { preserveState: true, preserveScroll: true })" />
        </div>
    </AuthenticatedLayout>
</template>

