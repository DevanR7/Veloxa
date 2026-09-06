<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Column from 'primevue/column';

import { Search, Plus, Eye, Truck, CheckCircle2, Clock, XCircle, FileEdit, Inbox, Calendar, User, FileText } from 'lucide-vue-next';
import { usePermissions } from '@/Admin/Composables/usePermissions';

const props = defineProps({
    deliveryOrders: Object,
    filters: Object,
});

const { hasPermission } = usePermissions();

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || null);
const activeTab = ref(props.filters.tab || 'all');
const sort = ref(props.filters.sort || 'terbaru');

const tabOptions = [
    { label: 'Semua Surat Jalan', value: 'all', icon: Inbox },
    { label: 'Pengajuan', value: 'pending_approval', icon: Clock },
    { label: 'Dikirim', value: 'shipped', icon: Truck },
    { label: 'Terkirim', value: 'delivered', icon: CheckCircle2 },
    { label: 'Draft', value: 'draft', icon: FileEdit },
    { label: 'Dibatalkan', value: 'cancelled', icon: XCircle },
];

const statusOptions = [
    { label: 'Semua Status', value: null },
    { label: 'Draft (Pembuatan)', value: 'draft' },
    { label: 'Pengajuan (Pending Approval)', value: 'pending_approval' },
    { label: 'Dikirim / Posted (Shipped)', value: 'shipped' },
    { label: 'Terkirim (Delivered)', value: 'delivered' },
    { label: 'Dibatalkan (Cancelled)', value: 'cancelled' },
];

const sortOptions = [
    { label: 'Urutkan: Terbaru', value: 'terbaru' },
    { label: 'Urutkan: Terlama', value: 'terlama' },
    { label: 'Klien (A - Z)', value: 'klien_az' },
    { label: 'Klien (Z - A)', value: 'klien_za' },
    { label: 'No. SJ (A - Z)', value: 'number_az' },
    { label: 'No. SJ (Z - A)', value: 'number_za' },
];

watch([search, status, activeTab, sort], throttle(function () {
    router.get(route('admin.delivery-orders.index'), {
        search: search.value,
        status: status.value,
        tab: activeTab.value,
        sort: sort.value,
    }, { preserveState: true, preserveScroll: true, replace: true });
}, 300));

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const getStatusBadgeClass = (statusStr) => {
    switch (statusStr) {
        case 'draft': return 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700';
        case 'pending_approval':
        case 'pending': return 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400 border border-amber-200 dark:border-amber-900';
        case 'shipped': return 'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-400 border border-sky-200 dark:border-sky-900';
        case 'delivered': return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900';
        case 'cancelled': return 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400 border border-rose-200 dark:border-rose-900';
        default: return 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border border-slate-200';
    }
};

const getStatusLabel = (statusStr) => {
    switch (statusStr) {
        case 'draft': return 'Draft';
        case 'pending_approval':
        case 'pending': return 'Pengajuan';
        case 'shipped': return 'Dikirim';
        case 'delivered': return 'Terkirim';
        case 'cancelled': return 'Dibatalkan';
        default: return statusStr;
    }
};
</script>

<template>
    <Head title="Surat Jalan" />
    <AuthenticatedLayout>
        <PageHeader title="Surat Jalan" subtitle="Kelola pengiriman barang dan dokumen surat jalan ke klien.">
            <Link v-if="hasPermission('create-delivery-orders')" :href="route('admin.delivery-orders.create')">
                <PrimaryButton :icon="Plus" label="Buat Surat Jalan" />
            </Link>
        </PageHeader>

        <!-- Main Card Container -->
        <CardWrapper class="p-6 space-y-6">
            <!-- Top Row: TabSwitcher -->
            <div>
                <TabSwitcher v-model="activeTab" :options="tabOptions" />
            </div>

            <!-- Divider line according to design.md Rule 4 -->
            <div class="border-t border-slate-100 dark:border-slate-800 -mx-6"></div>

            <!-- Filter Bar: Conditional Filters -->
            <div class="flex flex-col sm:flex-row gap-4 items-center justify-between">
                <div class="flex flex-col sm:flex-row gap-3 items-center w-full sm:w-auto">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari No. SJ / Klien..." class="w-full sm:w-72" />
                    <SelectInput v-model="status" :options="statusOptions" :filter="false" class="w-full sm:w-48" />
                    <SelectInput v-model="sort" :options="sortOptions" :filter="false" class="w-full sm:w-48" />
                </div>
                <div class="text-xs text-slate-500 font-medium self-end sm:self-auto">
                    Total: <span class="font-bold text-slate-900 dark:text-white">{{ deliveryOrders.total || 0 }}</span> Dokumen
                </div>
            </div>

            <!-- Responsive Table Wrapper with items prop passed -->
            <ResponsiveTable :items="deliveryOrders.data || []" class="border border-slate-200 dark:border-slate-800 rounded-lg overflow-hidden">
                <template #desktop>
                    <DataTable :value="deliveryOrders.data" dataKey="delivery_order_id" hoverableRows>
                        <Column field="delivery_order_number" header="No. Surat Jalan & Tanggal" sortable class="w-64">
                            <template #body="{ data }">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0 border border-sky-100 dark:border-sky-900">
                                        <Truck :size="20" />
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="font-bold text-slate-900 dark:text-white font-mono text-sm tracking-wide">{{ data.delivery_order_number }}</span>
                                        <span class="text-xs text-slate-500 flex items-center gap-1 mt-0.5">
                                            <Calendar :size="12" /> {{ formatDate(data.delivery_date) }}
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column field="client.client_name" header="Klien & Pengirim" sortable>
                            <template #body="{ data }">
                                <div class="font-semibold text-slate-800 dark:text-slate-200">{{ data.client?.client_name || '-' }}</div>
                                <div v-if="data.driver_name" class="text-xs text-slate-500 flex items-center gap-1 mt-0.5">
                                    <User :size="12" /> Supir: {{ data.driver_name }} {{ data.license_plate ? `(${data.license_plate})` : '' }}
                                </div>
                            </template>
                        </Column>

                        <Column field="invoice.invoice_number" header="Ref. Invoice" sortable>
                            <template #body="{ data }">
                                <Link v-if="data.invoice" :href="route('admin.invoices.show', data.invoice_id)" class="text-xs font-mono font-bold text-sky-600 dark:text-sky-400 hover:underline inline-flex items-center gap-1 bg-sky-50 dark:bg-sky-950/50 px-2 py-0.5 rounded border border-sky-100 dark:border-sky-900">
                                    {{ data.invoice.invoice_number }}
                                </Link>
                                <span v-else class="text-xs text-slate-400 italic">Manual (Tanpa Invoice)</span>
                            </template>
                        </Column>

                        <Column field="status" header="Status" sortable class="w-36 text-center">
                            <template #body="{ data }">
                                <span class="inline-flex px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider rounded-md" :class="getStatusBadgeClass(data.status)">
                                    {{ getStatusLabel(data.status) }}
                                </span>
                            </template>
                        </Column>

                        <Column header="Aksi" class="w-28 text-right">
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <TableActionButton
                                        :icon="Eye"
                                        :href="route('admin.delivery-orders.show', data.delivery_order_id)"
                                        title="Buka Detail Surat Jalan"
                                        severity="info"
                                    />
                                    <TableActionButton
                                        v-if="data.status === 'draft' && hasPermission('edit-delivery-orders')"
                                        :icon="FileEdit"
                                        :href="route('admin.delivery-orders.edit', data.delivery_order_id)"
                                        title="Edit Draft"
                                        severity="secondary"
                                    />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-900 dark:text-white font-mono text-sm">{{ item.delivery_order_number }}</span>
                            <span class="inline-flex px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded" :class="getStatusBadgeClass(item.status)">
                                {{ getStatusLabel(item.status) }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-600 dark:text-slate-300">
                            <div class="font-semibold">{{ item.client?.client_name || '-' }}</div>
                            <div class="text-slate-400 text-[11px] mt-0.5">{{ formatDate(item.delivery_date) }}</div>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-800 text-xs">
                            <Link v-if="item.invoice" :href="route('admin.invoices.show', item.invoice_id)" class="font-mono text-sky-600 font-bold">
                                {{ item.invoice.invoice_number }}
                            </Link>
                            <span v-else class="text-slate-400 italic">Manual</span>

                            <TableActionButton
                                :icon="Eye"
                                :href="route('admin.delivery-orders.show', item.delivery_order_id)"
                                title="Detail"
                                severity="info"
                            />
                        </div>
                    </div>
                </template>

                <template #pagination>
                    <DataTablePaginator :paginator="deliveryOrders" />
                </template>
            </ResponsiveTable>
        </CardWrapper>
    </AuthenticatedLayout>
</template>