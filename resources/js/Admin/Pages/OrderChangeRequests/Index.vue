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
import Column from 'primevue/column';

import { Search, Eye, ArrowRightLeft, FileWarning, Inbox, History } from 'lucide-vue-next';

const props = defineProps({
    changeRequests: Object,
    uniqueDates: Object,
    viewTab: String,
    filters: Object,
});

const search = ref(props.filters.search || '');
const date_filter = ref(props.filters.date_filter || null);
const type_filter = ref(props.filters.type_filter || null);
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
        view: props.viewTab, search: s, date_filter: d, type_filter: tf, sort: st
    }, { preserveState: true, replace: true });
}, 300));

const tabOptions = [
    { label: 'Menunggu Persetujuan', value: 'pending', icon: Inbox },
    { label: 'Riwayat Diproses', value: 'history', icon: History }
];

const changeTab = (targetTab) => {
    router.get(route('admin.order-change-requests.index'), { view: targetTab }, { preserveScroll: true });
};

const formatReqId = (id) => `REQ-${String(id).padStart(4, '0')}`;
const formatDate = (dateString) => new Date(dateString).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
</script>

<template>
    <Head title="Ajuan Perubahan (Change Request)" />

    <AuthenticatedLayout>
        <PageHeader title="Ajuan Perubahan Order Klien" subtitle="Kelola dan berikan persetujuan untuk permintaan revisi atau pembatalan SO dari klien." />

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <!-- TOOLBAR & FILTERS BAR -->
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-2xl">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <TabSwitcher :modelValue="viewTab" @update:modelValue="changeTab" :options="tabOptions" />
                    <div class="text-xs text-gray-500 dark:text-gray-400 hidden sm:block">
                        <span>{{ changeRequests?.total || 0 }} ajuan ditemukan</span>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 pt-2 border-t border-gray-150 dark:border-gray-800">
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
                                    <span class="font-black text-gray-900 dark:text-white font-mono tracking-wider">{{ formatReqId(data.request_id) }}</span>
                                    <span class="text-xs text-gray-500">{{ formatDate(data.created_at) }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="client.client_name" header="Terkait Klien & Nomor SO" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-bold text-gray-900 dark:text-white">{{ data.client?.client_name }}</span>
                                    <span class="text-xs text-gray-500 font-mono">SO: {{ data.order?.order_number }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="request_type" header="Tipe Permintaan" sortable>
                            <template #body="{ data }">
                                <span v-if="data.request_type === 'cancel'" class="inline-flex items-center gap-1 text-[10px] bg-red-50 text-red-600 border border-red-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-red-900/30">
                                    <FileWarning :size="12"/> Batal Order
                                </span>
                                <span v-else class="inline-flex items-center gap-1 text-[10px] bg-blue-50 text-blue-600 border border-blue-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-blue-900/30">
                                    <ArrowRightLeft :size="12"/> Revisi Item
                                </span>
                            </template>
                        </Column>

                        <Column field="status" header="Status" align="center" sortable>
                            <template #body="{ data }">
                                <span v-if="data.status === 'pending'" class="text-[10px] text-amber-500 font-bold uppercase tracking-wider"><span class="w-2 h-2 inline-block rounded-full bg-amber-500 mr-1 animate-pulse"></span> Pending</span>
                                <span v-else-if="data.status === 'approved'" class="text-[10px] text-green-600 font-bold uppercase tracking-wider">Disetujui</span>
                                <span v-else class="text-[10px] text-red-600 font-bold uppercase tracking-wider">Ditolak</span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2">
                                    <TableActionButton :icon="Eye" :href="route('admin.order-change-requests.show', data.request_id)" title="Tinjau Ajuan" severity="info" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col">
                                <span class="font-bold font-mono text-gray-900">{{ formatReqId(item.request_id) }}</span>
                                <span class="text-xs text-gray-500">{{ item.client?.client_name }}</span>
                            </div>
                            <span v-if="item.request_type === 'cancel'" class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-red-50 text-red-600">Batal Order</span>
                            <span v-else class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-blue-50 text-blue-600">Revisi Item</span>
                        </div>
                        <div class="flex justify-between items-center pt-2 border-t border-gray-100 dark:border-gray-800">
                            <span class="text-xs text-gray-400">{{ formatDate(item.created_at) }}</span>
                            <span class="text-[10px] font-bold uppercase" :class="item.status === 'pending' ? 'text-amber-500' : (item.status === 'approved' ? 'text-green-600' : 'text-red-600')">
                                {{ item.status }}
                            </span>
                        </div>
                        <div class="flex items-center justify-end pt-2 border-t border-gray-100 dark:border-gray-800">
                            <TableActionButton :icon="Eye" :href="route('admin.order-change-requests.show', item.request_id)" title="Tinjau Ajuan" severity="info" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="changeRequests.total" :rows="changeRequests.per_page" :first="(changeRequests.current_page - 1) * changeRequests.per_page" @page="(e) => router.get(route('admin.order-change-requests.index', { page: e.page + 1, ...route().params }), {}, { preserveState: true, preserveScroll: true })" />
        </div>
    </AuthenticatedLayout>
</template>

