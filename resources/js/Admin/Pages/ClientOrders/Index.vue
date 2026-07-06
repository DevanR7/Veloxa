<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Column from 'primevue/column';

import { Search, Plus, Eye, Edit, Ban, FileText, User } from 'lucide-vue-next';

const props = defineProps({
    orders: Object,
    uniqueDates: Object,
    tab: String,
    filters: Object,
});

const confirm = useConfirm();

// Filter States
const search = ref(props.filters.search || '');
const date = ref(props.filters.date || null);
const status_filter = ref(props.filters.status_filter || null);
const sort = ref(props.filters.sort || 'terbaru');
const activeTab = ref(props.tab || 'active');

const tabOptions = [
    { label: 'Pesanan Aktif', value: 'active', icon: FileText },
    { label: 'Riwayat Dibatalkan', value: 'cancelled', icon: Ban }
];

// Format uniqueDates Object ke Options Array untuk SelectInput
const dateOptions = computed(() => {
    return [
        { label: 'Semua Periode', value: null },
        ...Object.keys(props.uniqueDates).map(key => ({
            label: props.uniqueDates[key],
            value: key
        }))
    ];
});

watch(activeTab, (newTab) => {
    router.get(route('admin.client-orders.index'), {
        tab: newTab,
        search: search.value,
        date: date.value,
        status_filter: status_filter.value,
        sort: sort.value
    }, { preserveState: true });
});

watch([search, date, status_filter, sort], throttle(([s, d, sf, st]) => {
    router.get(route('admin.client-orders.index'), {
        tab: activeTab.value, search: s, date: d, status_filter: sf, sort: st
    }, { preserveState: true, replace: true });
}, 300));

const onPageChange = (event) => {
    router.get(route('admin.client-orders.index'), {
        page: event.page + 1,
        per_page: event.rows,
        tab: activeTab.value,
        search: search.value,
        date: date.value,
        status_filter: status_filter.value,
        sort: sort.value
    }, { preserveState: true, preserveScroll: true });
};

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const cancelOrder = (id) => {
    confirm.require({
        message: 'Apakah Anda yakin ingin membatalkan Client Order ini? Tindakan ini tidak bisa dibatalkan.',
        header: 'Batalkan Pesanan',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.post(route('admin.client-orders.cancel', id))
    });
};

const statusOptions = [
    { label: 'Semua Status', value: null },
    { label: 'Pending Approval', value: 'pending' },
    { label: 'Approved (Siap Kirim)', value: 'approved' },
    { label: 'Invoiced (Sudah Ditagih)', value: 'invoiced' },
];

const sortOptions = [
    { label: 'Urutan: Terbaru', value: 'terbaru' },
    { label: 'Urutan: Terlama', value: 'terlama' },
    { label: 'Klien: A - Z', value: 'klien_az' },
    { label: 'Klien: Z - A', value: 'klien_za' },
];
</script>

<template>
    <Head title="Client Orders (SO)" />

    <AuthenticatedLayout>
        <PageHeader title="Client Orders (SO)" subtitle="Pantau dan kelola berkas pesanan penjualan masuk dari lapangan.">
            <Link :href="route('admin.client-orders.create')">
                <PrimaryButton :icon="Plus" label="Buat Order Baru" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-2xl">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <div class="text-xs text-gray-500 dark:text-gray-400 hidden sm:block">
                        <span>{{ orders?.total || 0 }} dokumen ditemukan</span>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari No. Order atau Klien..." />
                    <SelectInput v-model="date" :options="dateOptions" :filter="false" />
                    <SelectInput v-model="status_filter" :options="statusOptions" :filter="false" :disabled="activeTab === 'cancelled'" />
                    <SelectInput v-model="sort" :options="sortOptions" :filter="false" />
                </div>
            </div>

            <ResponsiveTable :items="orders.data">
                <template #desktop>
                    <DataTable :value="orders.data" dataKey="order_id" :paginator="false" hoverableRows>
                        <Column field="order_number" header="Nomor SO & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-black text-gray-900 dark:text-white font-mono tracking-wider">{{ data.order_number }}</span>
                                    <span class="text-xs text-gray-500">{{ formatDate(data.order_date) }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="client.client_name" header="Pelanggan & Eksekutif Sales" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-bold text-gray-900 dark:text-white">{{ data.client?.client_name }}</span>
                                     <span class="text-xs text-gray-500 flex items-center gap-1"><User :size="12"/> Sales: {{ data.salesperson ? `${data.salesperson.first_name} ${data.salesperson.last_name || ''}`.trim() : 'Sistem' }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="status" header="Status" align="center" sortable>
                            <template #body="{ data }">
                                <span v-if="data.status === 'pending'" class="text-[10px] bg-amber-50 text-amber-600 border border-amber-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-amber-900/20">Pending Approval</span>
                                <span v-else-if="data.status === 'approved'" class="text-[10px] bg-green-50 text-green-600 border border-green-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-green-900/20">Approved</span>
                                <span v-else-if="data.status === 'invoiced'" class="text-[10px] bg-blue-50 text-blue-600 border border-blue-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-blue-900/20">Invoiced</span>
                                <span v-else class="text-[10px] bg-red-50 text-red-600 border border-red-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-red-900/20">Rejected / Batal</span>
                            </template>
                        </Column>

                        <Column field="total_amount" header="Total Nilai" align="right" sortable>
                            <template #body="{ data }">
                                <span class="font-black text-gray-900 dark:text-white text-base">{{ formatCurrency(data.total_amount) }}</span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <TableActionButton :icon="Eye" :href="route('admin.client-orders.show', data.order_id)" title="Detail SO" severity="info" />
                                    <TableActionButton v-if="data.status === 'pending'" :icon="Edit" :href="route('admin.client-orders.edit', data.order_id)" title="Ubah SO" severity="warn" />
                                    <TableActionButton v-if="data.status === 'pending'" :icon="Ban" @click="cancelOrder(data.order_id)" title="Batalkan SO" severity="danger" />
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
                            <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-gray-100" :class="item.status === 'pending' ? 'text-amber-600 bg-amber-50' : (item.status === 'approved' ? 'text-green-600 bg-green-50' : 'text-blue-600 bg-blue-50')">
                                {{ item.status }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center pt-2 border-t border-gray-100 dark:border-gray-800">
                            <span class="text-xs text-gray-400">{{ formatDate(item.order_date) }}</span>
                            <span class="font-black text-gray-900 dark:text-white">{{ formatCurrency(item.total_amount) }}</span>
                        </div>
                        <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <TableActionButton :icon="Eye" :href="route('admin.client-orders.show', item.order_id)" title="Detail SO" severity="info" />
                            <TableActionButton v-if="item.status === 'pending'" :icon="Edit" :href="route('admin.client-orders.edit', item.order_id)" title="Ubah SO" severity="warn" />
                            <TableActionButton v-if="item.status === 'pending'" :icon="Ban" @click="cancelOrder(item.order_id)" title="Batalkan SO" severity="danger" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator 
                :totalRecords="orders.total" 
                :rows="orders.per_page" 
                :first="(orders.current_page - 1) * orders.per_page" 
                @page="onPageChange" 
            />
        </div>
    </AuthenticatedLayout>
</template>

