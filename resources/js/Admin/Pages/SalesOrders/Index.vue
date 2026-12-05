<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { usePermissions } from '@/Admin/Composables/usePermissions';
import { useForm } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
import Column from 'primevue/column';

import { 
    Search, 
    Plus, 
    Eye, 
    Edit, 
    Ban, 
    FileText, 
    User, 
    RotateCcw, 
    Inbox, 
    CheckCircle2, 
    Clock, 
    XCircle, 
    Building,
    Calendar,
    Send,
    ShoppingCart
} from 'lucide-vue-next';

const props = defineProps({
    orders: Object,
    uniqueDates: Object,
    tab: String,
    counts: { type: Object, default: () => ({}) },
    metrics: { type: Object, default: () => ({}) },
    clients: Array,
    filters: Object,
});

const { hasPermission } = usePermissions();

// Filter States
const search = ref(props.filters?.search || '');
const client_id = ref(props.filters?.client_id || '');
const date = ref(props.filters?.date || null);
const status_filter = ref(props.filters?.status_filter || null);
const sort = ref(props.filters?.sort || 'terbaru');
const activeTab = ref(props.tab || 'all');

const tabOptions = computed(() => [
    { label: 'Semua Dokumen', value: 'all', count: props.counts?.all || 0, icon: Inbox },
    { label: 'Pesanan Aktif', value: 'active', count: props.counts?.active || 0, icon: CheckCircle2, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Draf Pesanan', value: 'draft', count: props.counts?.draft || 0, icon: Clock, badgeColor: 'bg-purple-600 text-white' },
    { label: 'Riwayat Dibatalkan', value: 'cancelled', count: props.counts?.cancelled || 0, icon: XCircle, badgeColor: 'bg-rose-600 text-white' }
]);

// Format uniqueDates Object ke Options Array untuk SelectInput
const dateOptions = computed(() => [
    { label: 'Semua Periode', value: null },
    ...Object.keys(props.uniqueDates || {}).map(key => ({
        label: props.uniqueDates[key],
        value: key
    }))
]);

const clientOptions = computed(() => [
    { label: 'Semua Klien', value: '' },
    ...(props.clients || []).map(c => ({
        label: c.client_name,
        value: c.client_id
    }))
]);

const statusOptions = computed(() => {
    if (activeTab.value === 'active') {
        return [
            { label: 'Semua Status Aktif', value: null },
            { label: 'Pending Approval', value: 'pending' },
            { label: 'Credit Review', value: 'pending_review' },
            { label: 'Approved (Siap Kirim)', value: 'approved' },
            { label: 'Invoiced (Sudah Ditagih)', value: 'invoiced' },
        ];
    }
    if (activeTab.value === 'draft') {
        return [
            { label: 'Draf Pesanan', value: 'draft' }
        ];
    }
    if (activeTab.value === 'cancelled') {
        return [
            { label: 'Dibatalkan (Rejected)', value: 'rejected' }
        ];
    }
    return [
        { label: 'Semua Status', value: null },
        { label: 'Draf', value: 'draft' },
        { label: 'Pending Approval', value: 'pending' },
        { label: 'Credit Review', value: 'pending_review' },
        { label: 'Approved (Siap Kirim)', value: 'approved' },
        { label: 'Invoiced (Sudah Ditagih)', value: 'invoiced' },
        { label: 'Rejected / Batal', value: 'rejected' },
    ];
});

const sortOptions = [
    { label: 'Urutan: Terbaru', value: 'terbaru' },
    { label: 'Urutan: Terlama', value: 'terlama' },
    { label: 'Klien: A - Z', value: 'klien_az' },
    { label: 'Klien: Z - A', value: 'klien_za' },
];

const fetchOrders = () => {
    router.get(route('admin.sales-orders.index'), {
        tab: activeTab.value,
        search: search.value || undefined,
        client_id: client_id.value || undefined,
        date: date.value || undefined,
        status_filter: status_filter.value || undefined,
        sort: sort.value,
    }, { preserveState: true, replace: true, preserveScroll: true });
};

const resetFilter = () => {
    search.value = '';
    client_id.value = '';
    date.value = null;
    status_filter.value = null;
    sort.value = 'terbaru';
    fetchOrders();
};

watch(activeTab, (newTab) => {
    if (newTab === 'cancelled' || newTab === 'draft') {
        status_filter.value = null;
    } else if (newTab === 'active' && ['draft', 'rejected'].includes(status_filter.value)) {
        status_filter.value = null;
    }
    fetchOrders();
});

watch([search, client_id, date, status_filter, sort], throttle(() => {
    fetchOrders();
}, 300));

const onPageChange = (event) => {
    router.get(route('admin.sales-orders.index'), {
        page: event.page + 1,
        per_page: event.rows,
        tab: activeTab.value,
        search: search.value || undefined,
        client_id: client_id.value || undefined,
        date: date.value || undefined,
        status_filter: status_filter.value || undefined,
        sort: sort.value
    }, { preserveState: true, preserveScroll: true });
};

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => {
    if (!dateString) return '-';
    try {
        const d = new Date(dateString);
        return isNaN(d.getTime()) ? '-' : d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
    } catch {
        return '-';
    }
};

const selectedCancelOrderId = ref(null);
const showCancelModal = ref(false);
const cancelForm = useForm({
    cancel_reason: ''
});

const openCancelModal = (id) => {
    selectedCancelOrderId.value = id;
    cancelForm.reset();
    showCancelModal.value = true;
};

const submitCancel = () => {
    if (!selectedCancelOrderId.value) return;
    cancelForm.delete(route('admin.sales-orders.cancel', selectedCancelOrderId.value), {
        preserveScroll: true,
        onSuccess: () => {
            showCancelModal.value = false;
            selectedCancelOrderId.value = null;
        }
    });
};
</script>

<template>
    <Head title="Client Orders (SO)" />

    <AuthenticatedLayout>
        <PageHeader title="Client Orders (SO)" subtitle="Pantau dan kelola berkas pesanan penjualan masuk dari lapangan beserta status prosesnya.">
            <Link v-if="hasPermission('create-sales-orders')" :href="route('admin.sales-orders.create')">
                <PrimaryButton :icon="Plus" label="Buat Order Baru" />
            </Link>
        </PageHeader>

        <!-- 4 SUMMARY METRIC CARDS (ERP ANALYTICS) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            
            <!-- Total Pesanan -->
            <div class="p-4 sm:p-5 bg-white dark:bg-gray-900 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs relative overflow-hidden transition-all duration-200 hover:shadow-xs flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Pesanan</p>
                    <p class="text-2xl font-black font-mono text-gray-900 dark:text-white">{{ metrics?.totalOrders || 0 }}</p>
                    <p class="text-xs font-mono font-bold text-gray-600 dark:text-gray-300">{{ formatCurrency(metrics?.totalAmount || 0) }}</p>
                </div>
                <div class="w-11 h-11 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                    <FileText :size="22" />
                </div>
            </div>

            <!-- Draft -->
            <div class="p-4 sm:p-5 bg-white dark:bg-gray-900 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs relative overflow-hidden transition-all duration-200 hover:shadow-xs flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">Draf Pesanan</p>
                    <p class="text-2xl font-black font-mono text-amber-600 dark:text-amber-400">{{ metrics?.draftOrders || 0 }}</p>
                    <p class="text-[11px] text-amber-500/80 font-mono">Belum diajukan / proses</p>
                </div>
                <div class="w-11 h-11 rounded-md bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-900/50 flex items-center justify-center shrink-0">
                    <Clock :size="22" />
                </div>
            </div>

            <!-- Menunggu Persetujuan -->
            <div class="p-4 sm:p-5 bg-white dark:bg-gray-900 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs relative overflow-hidden transition-all duration-200 hover:shadow-xs flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-bold uppercase tracking-wider text-sky-600 dark:text-sky-400">Menunggu Persetujuan</p>
                    <p class="text-2xl font-black font-mono text-sky-600 dark:text-sky-400">{{ metrics?.pendingOrders || 0 }}</p>
                    <p class="text-[11px] text-sky-500/80 font-mono">Pending & review kredit</p>
                </div>
                <div class="w-11 h-11 rounded-md bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/50 flex items-center justify-center shrink-0">
                    <Send :size="22" />
                </div>
            </div>

            <!-- Disetujui / Omset -->
            <div class="p-4 sm:p-5 bg-white dark:bg-gray-900 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs relative overflow-hidden transition-all duration-200 hover:shadow-xs flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Pesanan Disetujui</p>
                    <p class="text-2xl font-black font-mono text-emerald-600 dark:text-emerald-400">{{ metrics?.approvedOrders || 0 }}</p>
                    <p class="text-xs font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ formatCurrency(metrics?.approvedAmount || 0) }}</p>
                </div>
                <div class="w-11 h-11 rounded-md bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/50 flex items-center justify-center shrink-0">
                    <CheckCircle2 :size="22" />
                </div>
            </div>

        </div>

        <!-- FolderTabCounter (Rule 8: Flush dengan wrapper tabel) -->
        <div class="flex justify-end -mb-px relative z-10">
            <FolderTabCounter
                :current-count="orders?.data?.length || 0"
                :total-count="orders?.total || 0"
                unit="Pesanan"
            />
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-md shadow-2xs border border-gray-200/80 dark:border-gray-700/60">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-md">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <div class="flex items-center gap-3">
                        <SecondaryButton @click="resetFilter" :icon="RotateCcw" label="Reset Filter" class="shrink-0 !text-xs !px-3 shadow-2xs" />
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4 pt-3 border-t border-gray-200/70 dark:border-gray-800">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari No. Order atau Klien..." />
                    <SelectInput v-model="client_id" :options="clientOptions" placeholder="Semua Klien" :filter="true" />
                    <SelectInput v-model="date" :options="dateOptions" :filter="false" />
                    <SelectInput v-model="status_filter" :options="statusOptions" :filter="false" :disabled="activeTab === 'draft' || activeTab === 'cancelled'" />
                    <SelectInput v-model="sort" :options="sortOptions" :filter="false" />
                </div>
            </div>

            <!-- TABEL DATA RESPONSIVE -->
            <ResponsiveTable :items="orders?.data || []">
                <template #desktop>
                    <DataTable :value="orders?.data || []" dataKey="order_id" :paginator="false" hoverableRows>
                        <Column field="order_number" header="Nomor SO & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5 py-0.5">
                                    <span class="font-black text-gray-900 dark:text-white font-mono tracking-wider">{{ data.order_number }}</span>
                                    <span class="text-xs text-gray-500 flex items-center gap-1">
                                        <Calendar class="w-3 h-3 text-gray-400" /> {{ formatDate(data.order_date) }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column field="client.client_name" header="Pelanggan & Eksekutif Sales" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5 py-0.5">
                                    <span class="font-bold text-gray-900 dark:text-white">{{ data.client?.client_name || '-' }}</span>
                                    <span class="text-xs text-gray-500 flex items-center gap-1">
                                        <User class="w-3 h-3 text-gray-400" /> Sales: {{ data.salesperson ? `${data.salesperson.first_name} ${data.salesperson.last_name || ''}`.trim() : 'Sistem' }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column field="status" header="Status" align="center" sortable>
                            <template #body="{ data }">
                                <span v-if="data.status === 'draft'" class="text-[10px] bg-purple-50 text-purple-600 border border-purple-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-purple-900/20">Draf</span>
                                <span v-else-if="data.status === 'pending'" class="text-[10px] bg-amber-50 text-amber-600 border border-amber-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-amber-900/20">Pending Approval</span>
                                <span v-else-if="data.status === 'pending_review'" class="text-[10px] bg-orange-50 text-orange-600 border border-orange-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-orange-900/20">Credit Review</span>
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
                                    <TableActionButton :icon="Eye" :href="route('admin.sales-orders.show', data.order_id)" title="Detail SO" severity="info" />
                                    <TableActionButton v-if="['pending', 'draft', 'pending_review'].includes(data.status) && hasPermission('edit-sales-orders')" :icon="Edit" :href="route('admin.sales-orders.edit', data.order_id)" title="Ubah SO" severity="warn" />
                                    <TableActionButton v-if="data.status === 'pending' && hasPermission('edit-sales-orders')" :icon="Ban" @click="openCancelModal(data.order_id)" title="Batalkan SO" severity="danger" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col">
                                <span class="font-bold font-mono text-gray-900 dark:text-white">{{ item.order_number }}</span>
                                <span class="text-xs text-gray-500 mt-0.5 flex items-center gap-1">
                                    <Building class="w-3 h-3 text-gray-400" /> {{ item.client?.client_name }}
                                </span>
                            </div>
                            <div>
                                <span v-if="item.status === 'draft'" class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-purple-50 text-purple-600">Draf</span>
                                <span v-else-if="item.status === 'pending'" class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-amber-50 text-amber-600">Pending</span>
                                <span v-else-if="item.status === 'pending_review'" class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-orange-50 text-orange-600">Review</span>
                                <span v-else-if="item.status === 'approved'" class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-green-50 text-green-600">Approved</span>
                                <span v-else-if="item.status === 'invoiced'" class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-blue-50 text-blue-600">Invoiced</span>
                                <span v-else class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-red-50 text-red-600">Rejected</span>
                            </div>
                        </div>
                        <div class="flex justify-between items-center pt-2 border-t border-gray-100 dark:border-gray-800">
                            <span class="text-xs text-gray-400 flex items-center gap-1">
                                <Calendar class="w-3 h-3" /> {{ formatDate(item.order_date) }}
                            </span>
                            <span class="font-black text-gray-900 dark:text-white">{{ formatCurrency(item.total_amount) }}</span>
                        </div>
                        <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <TableActionButton :icon="Eye" :href="route('admin.sales-orders.show', item.order_id)" title="Detail SO" severity="info" />
                            <TableActionButton v-if="['pending', 'draft', 'pending_review'].includes(item.status) && hasPermission('edit-sales-orders')" :icon="Edit" :href="route('admin.sales-orders.edit', item.order_id)" title="Ubah SO" severity="warn" />
                            <TableActionButton v-if="item.status === 'pending' && hasPermission('edit-sales-orders')" :icon="Ban" @click="openCancelModal(item.order_id)" title="Batalkan SO" severity="danger" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator 
                :totalRecords="orders?.total || 0" 
                :rows="orders?.per_page || 15" 
                :first="((orders?.current_page || 1) - 1) * (orders?.per_page || 15)" 
                @page="onPageChange" 
            />
        </div>

        <!-- BottomSheet Cancel Order Modal -->
        <BottomSheet :show="showCancelModal" header="Batalkan Client Order (Void)" maxWidth="32rem" @close="showCancelModal = false">
            <div class="p-2 space-y-4">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Apakah Anda yakin ingin membatalkan pesanan ini? Dokumen akan dikunci menjadi <span class="font-bold text-red-500">Rejected (Void)</span> dan nomor urut transaksi akan dibebaskan kembali (*gapless numbering*).
                </p>

                <form @submit.prevent="submitCancel">
                    <div class="mb-4">
                        <TextareaInput 
                            v-model="cancelForm.cancel_reason" 
                            label="Alasan Pembatalan *" 
                            placeholder="Contoh: Klien batal beli, stok tidak ada..." 
                            :rows="3"
                            :errorMessage="cancelForm.errors.cancel_reason"
                            required
                        />
                    </div>
                    
                    <div class="flex justify-end gap-3 mt-6">
                        <SecondaryButton type="button" @click="showCancelModal = false" label="Tutup" :disabled="cancelForm.processing" />
                        <PrimaryButton 
                            type="submit" 
                            label="Konfirmasi Batal (Void)" 
                            :icon="Ban"
                            :loading="cancelForm.processing"
                            :disabled="cancelForm.processing || !cancelForm.cancel_reason.trim()"
                            class="!bg-red-600 hover:!bg-red-700 !border-red-600 shadow-2xs"
                        />
                    </div>
                </form>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>

