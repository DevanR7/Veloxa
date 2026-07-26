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
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import Column from 'primevue/column';

import { Search, Plus, Eye, Edit, Ban, FileText, User } from 'lucide-vue-next';

const props = defineProps({
    orders: Object,
    uniqueDates: Object,
    tab: String,
    filters: Object,
});

const { hasPermission } = usePermissions();

// Filter States
const search = ref(props.filters.search || '');
const date = ref(props.filters.date || null);
const status_filter = ref(props.filters.status_filter || null);
const sort = ref(props.filters.sort || 'terbaru');
const activeTab = ref(props.tab || 'active');

const tabOptions = [
    { label: 'Pesanan Aktif', value: 'active', icon: FileText },
    { label: 'Draf Pesanan', value: 'draft', icon: Edit },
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
    cancelForm.delete(route('admin.client-orders.cancel', selectedCancelOrderId.value), {
        preserveScroll: true,
        onSuccess: () => {
            showCancelModal.value = false;
            selectedCancelOrderId.value = null;
        }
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
            <Link v-if="hasPermission('create-client-orders')" :href="route('admin.client-orders.create')">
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
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 pt-3 border-t border-gray-200/70 dark:border-gray-800">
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
                                    <TableActionButton :icon="Eye" :href="route('admin.client-orders.show', data.order_id)" title="Detail SO" severity="info" />
                                    <TableActionButton v-if="['pending', 'draft', 'pending_review'].includes(data.status) && hasPermission('edit-client-orders')" :icon="Edit" :href="route('admin.client-orders.edit', data.order_id)" title="Ubah SO" severity="warn" />
                                    <TableActionButton v-if="data.status === 'pending' && hasPermission('edit-client-orders')" :icon="Ban" @click="openCancelModal(data.order_id)" title="Batalkan SO" severity="danger" />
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
                            <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-gray-100" :class="item.status === 'draft' ? 'text-purple-600 bg-purple-50' : (item.status === 'pending' ? 'text-amber-600 bg-amber-50' : (item.status === 'approved' ? 'text-green-600 bg-green-50' : 'text-blue-600 bg-blue-50'))">
                                {{ item.status }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center pt-2 border-t border-gray-100 dark:border-gray-800">
                            <span class="text-xs text-gray-400">{{ formatDate(item.order_date) }}</span>
                            <span class="font-black text-gray-900 dark:text-white">{{ formatCurrency(item.total_amount) }}</span>
                        </div>
                        <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <TableActionButton :icon="Eye" :href="route('admin.client-orders.show', item.order_id)" title="Detail SO" severity="info" />
                            <TableActionButton v-if="['pending', 'draft', 'pending_review'].includes(item.status) && hasPermission('edit-client-orders')" :icon="Edit" :href="route('admin.client-orders.edit', item.order_id)" title="Ubah SO" severity="warn" />
                            <TableActionButton v-if="item.status === 'pending' && hasPermission('edit-client-orders')" :icon="Ban" @click="openCancelModal(item.order_id)" title="Batalkan SO" severity="danger" />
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

        <!-- BottomSheet Cancel Order Modal -->
        <BottomSheet :show="showCancelModal" header="Batalkan Client Order" maxWidth="32rem" @close="showCancelModal = false">
            <div class="p-2 space-y-4">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Apakah Anda yakin ingin membatalkan pesanan ini? Dokumen akan dikunci menjadi <span class="font-bold text-red-500">Rejected (Void)</span>.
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
                        <SecondaryButton type="button" @click="showCancelModal = false" label="Tutup" />
                        <PrimaryButton 
                            type="submit" 
                            label="Konfirmasi Batal" 
                            :icon="Ban"
                            :isLoading="cancelForm.processing"
                            class="!bg-red-600 hover:!bg-red-700 !border-red-600"
                        />
                    </div>
                </form>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>

