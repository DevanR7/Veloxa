<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import Pagination from '@/Components/UI/Pagination.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import Column from 'primevue/column';
import { 
    ShoppingCart, Plus, Eye, Search, Filter, Calendar, 
    Clock, CheckCircle2, XCircle, Info, Tag, ArrowRight, RotateCcw
} from 'lucide-vue-next';

const props = defineProps({
    myOrders: Object, // Paginated orders
    uniqueDates: Object,
    filters: Object
});

const search = ref(props.filters?.search || '');
const dateFilter = ref(props.filters?.date_filter || '');
const statusFilter = ref(props.filters?.status_filter || '');
const sourceFilter = ref(props.filters?.source_filter || '');
const sort = ref(props.filters?.sort || 'terbaru');

const handleSearch = () => {
    router.get(route('client.client-orders.index'), {
        search: search.value,
        date_filter: dateFilter.value,
        status_filter: statusFilter.value,
        source_filter: sourceFilter.value,
        sort: sort.value
    }, { preserveState: true, replace: true });
};

const resetFilters = () => {
    search.value = '';
    dateFilter.value = '';
    statusFilter.value = '';
    sourceFilter.value = '';
    sort.value = 'terbaru';
    handleSearch();
};

// Watchers for instant filter triggering
watch([statusFilter, dateFilter, sourceFilter, sort], () => {
    handleSearch();
});

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' });
};

const getStatusBadge = (status) => {
    switch (status) {
        case 'pending_review':
            return { label: 'Menunggu Ulasan', color: 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60', icon: Clock };
        case 'approved':
            return { label: 'Disetujui', color: 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60', icon: CheckCircle2 };
        case 'processing':
            return { label: 'Sedang Diproses', color: 'bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/60', icon: Clock };
        case 'completed':
            return { label: 'Selesai', color: 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60', icon: CheckCircle2 };
        case 'cancelled':
        case 'rejected':
            return { label: 'Dibatalkan', color: 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60', icon: XCircle };
        default:
            return { label: status, color: 'bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700', icon: Info };
    }
};

const tabOptions = [
    { label: 'Semua Status', value: '' },
    { label: 'Menunggu Ulasan', value: 'pending_review' },
    { label: 'Disetujui', value: 'approved' },
    { label: 'Diproses', value: 'processing' },
    { label: 'Selesai', value: 'completed' },
    { label: 'Dibatalkan', value: 'cancelled' }
];

const dateOptions = computed(() => {
    const list = [{ label: 'Semua Bulan', value: '' }];
    if (props.uniqueDates) {
        Object.entries(props.uniqueDates).forEach(([key, val]) => {
            list.push({ label: val, value: key });
        });
    }
    return list;
});

const sourceOptions = [
    { label: 'Semua Sumber', value: '' },
    { label: 'Mandiri (Online)', value: 'client' },
    { label: 'Dari Tim Sales', value: 'sales' }
];
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Riwayat Pesanan" />

        <!-- Header Utama ERP -->
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                    Riwayat Pesanan B2B
                </h1>
                <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">Daftar seluruh pesanan online yang pernah Anda ajukan ke sistem.</p>
            </div>
            
            <Link :href="route('client.client-orders.create')">
                <PrimaryButton label="Buat Pesanan Baru" :icon="Plus" />
            </Link>
        </div>

        <!-- Toolbar Filter & Search Sesuai design.md (Hierarki Filter & TabSwitcher) -->
        <CardWrapper class="p-4 mb-6 space-y-4">
            <!-- Baris Atas: TabSwitcher (Filter Cakupan Status Global) -->
            <div class="pb-2">
                <TabSwitcher v-model="statusFilter" :options="tabOptions" />
            </div>

            <!-- Garis Pembatas Tipis (Divider) -->
            <div class="-mx-4 border-t border-gray-150 dark:border-gray-800"></div>

            <!-- Baris Bawah: Filter Kondisional Dinamis & Kotak Pencarian -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-2">
                <!-- Search Input -->
                <TextInput 
                    v-model="search" 
                    placeholder="Cari Nomor Pesanan..." 
                    leftIcon="search" 
                    @keyup.enter="handleSearch"
                />

                <!-- Date Filter Dropdown -->
                <SelectInput
                    v-model="dateFilter"
                    :options="dateOptions"
                    optionLabel="label"
                    optionValue="value"
                    placeholder="Pilih Bulan..."
                    :showClear="false"
                    :filter="false"
                />

                <!-- Source Filter Dropdown -->
                <SelectInput
                    v-model="sourceFilter"
                    :options="sourceOptions"
                    optionLabel="label"
                    optionValue="value"
                    placeholder="Pilih Sumber..."
                    :showClear="false"
                    :filter="false"
                />

                <!-- Reset & Action Buttons -->
                <div class="flex gap-2">
                    <PrimaryButton 
                        label="Cari"
                        @click="handleSearch"
                        class="flex-1"
                    />
                    <SecondaryButton 
                        label="Reset"
                        :icon="RotateCcw"
                        @click="resetFilters"
                        class="shrink-0"
                    />
                </div>
            </div>
        </CardWrapper>

        <!-- Main Orders List Table Card (ResponsiveTable & DataTable) -->
        <CardWrapper class="overflow-hidden">
            <ResponsiveTable :items="myOrders?.data || []">
                <!-- Desktop View: Menggunakan DataTable Project -->
                <template #desktop>
                    <DataTable :value="myOrders?.data || []" :paginator="false" hoverableRows dataKey="order_id">
                        
                        <Column field="order_number" header="No. Pesanan">
                            <template #body="{ data }">
                                <span class="font-mono font-bold text-primary-600 dark:text-primary-400">
                                    {{ data.order_number }}
                                </span>
                            </template>
                        </Column>

                        <Column field="order_date" header="Tanggal Pesanan">
                            <template #body="{ data }">
                                <span class="text-gray-700 dark:text-gray-300">
                                    {{ formatDate(data.order_date) }}
                                </span>
                            </template>
                        </Column>

                        <Column field="order_source" header="Sumber" class="text-center" headerClass="justify-center">
                            <template #body="{ data }">
                                <span 
                                    class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold border shadow-xs"
                                    :class="data.order_source === 'sales' ? 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800/60' : 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60'"
                                >
                                    {{ data.order_source === 'sales' ? 'Sales Rep' : 'Online' }}
                                </span>
                            </template>
                        </Column>

                        <Column field="status" header="Status" class="text-center" headerClass="justify-center">
                            <template #body="{ data }">
                                <span 
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border"
                                    :class="getStatusBadge(data.status).color"
                                >
                                    <component :is="getStatusBadge(data.status).icon" class="w-3 h-3" />
                                    {{ getStatusBadge(data.status).label }}
                                </span>
                            </template>
                        </Column>

                        <Column field="total_amount" header="Total Nilai Tagihan" class="text-right" headerClass="justify-end">
                            <template #body="{ data }">
                                <span class="font-mono font-bold text-gray-950 dark:text-white">
                                    {{ formatCurrency(data.total_amount) }}
                                </span>
                            </template>
                        </Column>

                        <Column header="Aksi" class="text-center" headerClass="justify-center" style="width: 6rem">
                            <template #body="{ data }">
                                <div class="flex items-center justify-center gap-2">
                                    <TableActionButton 
                                        :icon="Eye" 
                                        :href="route('client.client-orders.show', data.order_id)" 
                                        title="Lihat Detail" 
                                        severity="info" 
                                    />
                                </div>
                            </template>
                        </Column>

                    </DataTable>
                </template>

                <!-- Mobile Card View -->
                <template #mobile="{ item }">
                    <div class="p-4 space-y-3">
                        <div class="flex justify-between items-center">
                            <span class="font-mono font-bold text-sm text-primary-600 dark:text-primary-400">
                                {{ item.order_number }}
                            </span>
                            <span 
                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase border"
                                :class="getStatusBadge(item.status).color"
                            >
                                {{ getStatusBadge(item.status).label }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-xs text-gray-600 dark:text-gray-400">
                            <div>
                                <span class="text-gray-400 block">Tanggal:</span>
                                {{ formatDate(item.order_date) }}
                            </div>
                            <div>
                                <span class="text-gray-400 block">Sumber:</span>
                                <span 
                                    class="inline-block px-1.5 py-0.5 rounded text-[10px] font-semibold border mt-0.5"
                                    :class="item.order_source === 'sales' ? 'bg-purple-50 text-purple-700 border-purple-200' : 'bg-blue-50 text-blue-700 border-blue-200'"
                                >
                                    {{ item.order_source === 'sales' ? 'Sales Rep' : 'Online' }}
                                </span>
                            </div>
                        </div>

                        <div class="flex justify-between items-center pt-2.5 border-t border-dashed border-gray-150 dark:border-gray-800">
                            <div>
                                <span class="text-[10px] text-gray-400 block">Total Tagihan:</span>
                                <span class="font-mono font-bold text-gray-900 dark:text-white text-base">
                                    {{ formatCurrency(item.total_amount) }}
                                </span>
                            </div>
                            <Link 
                                :href="route('client.client-orders.show', item.order_id)"
                                class="inline-flex items-center gap-1 text-xs text-primary-600 font-semibold py-1 px-3 border border-primary-200 rounded-md hover:bg-primary-50 transition-colors"
                            >
                                <Eye class="w-3.5 h-3.5" /> Lihat Detail
                            </Link>
                        </div>
                    </div>
                </template>

                <!-- Empty State Fallback -->
                <template #empty>
                    <div class="text-center py-16 bg-gray-50/30 dark:bg-gray-900/30">
                        <ShoppingCart class="w-12 h-12 mx-auto text-gray-400 mb-3" />
                        <p class="text-base font-semibold text-gray-700 dark:text-gray-300">Belum Ada Pesanan</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1 max-w-md mx-auto">
                            Anda belum memiliki riwayat transaksi pesanan online atau kriteria filter Anda tidak menemukan hasil.
                        </p>
                        <div class="mt-4" v-if="search || dateFilter || statusFilter || sourceFilter">
                            <button @click="resetFilters" class="inline-flex items-center gap-1.5 px-4 py-2 bg-gray-200 dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-semibold text-xs rounded-md hover:bg-gray-300 transition-colors">
                                <RotateCcw class="w-4 h-4" /> Reset Filter
                            </button>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <!-- Paginated Navigation -->
            <Pagination :meta="myOrders" />
        </CardWrapper>
    </AuthenticatedLayout>
</template>
