<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { debounce } from 'lodash';
import { 
    FileText, Eye, Printer, Clock, CheckCircle2, 
    XCircle, AlertCircle, Calendar, RotateCcw, 
    Search, ShoppingBag, ShoppingCart, Send, Ban
} from 'lucide-vue-next';

import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import Column from 'primevue/column';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import Badge from '@/Components/Badge.vue';

const props = defineProps({
    quotations: Object,
    counts: { type: Object, default: () => ({}) },
    metrics: { type: Object, default: () => ({}) },
    filters: Object
});

const search = ref(props.filters?.search || '');
const currentStatus = ref(props.filters?.status || '');
const date = ref(props.filters?.date || 'all');
const sort = ref(props.filters?.sort || 'terbaru');
const sortField = ref(props.filters?.sort_field || '');
const sortOrder = ref(props.filters?.sort_order ? Number(props.filters.sort_order) : 1);

const statusOptions = computed(() => [
    { label: 'Semua', value: '', count: props.counts?.all || 0, icon: FileText },
    { label: 'Menunggu Tanggapan', value: 'sent', count: props.counts?.sent || 0, icon: Clock, badgeColor: 'bg-amber-600 text-white' },
    { label: 'Disetujui', value: 'accepted', count: props.counts?.accepted || 0, icon: CheckCircle2, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Permintaan Revisi', value: 'revision_requested', count: props.counts?.revision_requested || 0, icon: AlertCircle, badgeColor: 'bg-sky-600 text-white' },
    { label: 'Ditolak', value: 'rejected', count: props.counts?.rejected || 0, icon: XCircle, badgeColor: 'bg-rose-600 text-white' },
    { label: 'Batal / Void', value: 'cancelled', count: props.counts?.cancelled || 0, icon: Ban, badgeColor: 'bg-rose-700 text-white' },
]);

const sortOptions = [
    { label: 'Urutan: Terbaru', value: 'terbaru' },
    { label: 'Urutan: Terlama', value: 'terlama' },
    { label: 'Total: Tertinggi', value: 'total_tinggi' },
    { label: 'Total: Terendah', value: 'total_rendah' },
    { label: 'Masa Berlaku: Terdekat', value: 'berlaku_terdekat' },
    { label: 'No. Penawaran: A - Z', value: 'nomor_az' },
    { label: 'No. Penawaran: Z - A', value: 'nomor_za' },
];

const dateOptions = [
    { label: 'Tanggal: Semua Waktu', value: 'all' },
    { label: 'Tanggal: Hari Ini', value: 'today' },
    { label: 'Tanggal: Minggu Ini', value: 'this_week' },
    { label: 'Tanggal: Bulan Ini', value: 'this_month' },
    { label: 'Tanggal: Bulan Lalu', value: 'last_month' },
    { label: 'Tanggal: Tahun Ini', value: 'this_year' },
];

const fetchQuotations = () => {
    router.get(route('client.sales-quotations.index'), {
        search: search.value,
        status: currentStatus.value,
        date: date.value,
        sort: sort.value,
        sort_field: sortField.value,
        sort_order: sortOrder.value,
    }, { preserveState: true, replace: true });
};

const resetFilter = () => {
    search.value = '';
    currentStatus.value = '';
    date.value = 'all';
    sort.value = 'terbaru';
    sortField.value = '';
    sortOrder.value = 1;
    fetchQuotations();
};

watch(search, debounce(fetchQuotations, 300));
watch([currentStatus, date, sort], fetchQuotations);

const onSort = (event) => {
    sortField.value = event.sortField;
    sortOrder.value = event.sortOrder;
    fetchQuotations();
};

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { 
        style: 'currency', 
        currency: 'IDR', 
        minimumFractionDigits: 0 
    }).format(val || 0);
};

const formatDate = (val) => {
    if (!val) return '-';
    try {
        const d = new Date(val);
        return isNaN(d.getTime()) ? '-' : d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
    } catch {
        return '-';
    }
};

const isExpired = (validUntil, status) => {
    if (!validUntil || status === 'accepted') return false;
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    return new Date(validUntil) < today;
};

const openPrint = (id) => {
    window.open(route('client.sales-quotations.print', id), '_blank');
};
</script>

<template>
    <Head title="Penawaran Harga (Sales Quotation)" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Penawaran Harga" 
            subtitle="Tinjau, tanggapi persetujuan, atau cetak dokumen penawaran harga resmi dari tim penjualan."
            :icon="FileText"
        />

        <!-- 4 SUMMARY METRIC CARDS (ERP ANALYTICS) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <!-- Total Penawaran -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-lg border border-gray-150 dark:border-gray-800 shadow-sm flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Penawaran</p>
                    <p class="text-2xl font-black font-mono text-gray-900 dark:text-white">{{ metrics?.totalQuotations || 0 }}</p>
                    <p class="text-xs font-mono font-bold text-gray-600 dark:text-gray-300">{{ formatCurrency(metrics?.totalAmount || 0) }}</p>
                </div>
                <div class="w-11 h-11 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                    <FileText :size="22" />
                </div>
            </div>

            <!-- Menunggu Tanggapan -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-lg border border-gray-150 dark:border-gray-800 shadow-sm flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">Menunggu Tanggapan</p>
                    <p class="text-2xl font-black font-mono text-amber-600 dark:text-amber-400">{{ metrics?.sentQuotations || 0 }}</p>
                    <p class="text-[11px] text-amber-500/80 font-mono">Perlu konfirmasi Anda</p>
                </div>
                <div class="w-11 h-11 rounded-lg bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-900/50 flex items-center justify-center shrink-0">
                    <Clock :size="22" />
                </div>
            </div>

            <!-- Permintaan Revisi -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-lg border border-gray-150 dark:border-gray-800 shadow-sm flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Permintaan Revisi</p>
                    <p class="text-2xl font-black font-mono text-sky-600 dark:text-sky-400">{{ metrics?.revisionQuotations || 0 }}</p>
                    <p class="text-[11px] text-sky-500/80 font-mono">Sedang ditinjau tim sales</p>
                </div>
                <div class="w-11 h-11 rounded-lg bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/50 flex items-center justify-center shrink-0">
                    <AlertCircle :size="22" />
                </div>
            </div>

            <!-- Disetujui -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-lg border border-gray-150 dark:border-gray-800 shadow-sm flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Penawaran Disetujui</p>
                    <p class="text-2xl font-black font-mono text-emerald-600 dark:text-emerald-400">{{ metrics?.acceptedQuotations || 0 }}</p>
                    <p class="text-xs font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ formatCurrency(metrics?.acceptedAmount || 0) }}</p>
                </div>
                <div class="w-11 h-11 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/50 flex items-center justify-center shrink-0">
                    <CheckCircle2 :size="22" />
                </div>
            </div>
        </div>

        <!-- MAIN TABLE CONTAINER WITH HIERARCHICAL TOOLBAR (RULES 4 & 5 DESIGN.MD) -->
        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-200 dark:border-gray-800 overflow-hidden">
            
            <!-- HIERARKI TOOLBAR - BARIS 1: TAB SWITCHER (STATUS FILTER) -->
            <div class="p-4 bg-gray-50/70 dark:bg-gray-800/40">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <TabSwitcher v-model="currentStatus" :options="statusOptions" />
                    <SecondaryButton @click="resetFilter" :icon="RotateCcw" label="Reset Filter" class="shrink-0 !text-xs !px-3" />
                </div>
            </div>

            <!-- DIVIDER PEMBATAS LEVEL TOOLBAR -->
            <div class="border-t border-gray-200 dark:border-gray-800"></div>
            
            <!-- HIERARKI TOOLBAR - BARIS 2: SEARCH, DATE, SORT -->
            <div class="p-4 flex flex-col md:flex-row gap-3 items-center justify-between">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 w-full md:w-auto flex-1">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nomor penawaran / catatan..." />
                    <SelectInput v-model="date" :options="dateOptions" :filter="false" />
                    <SelectInput v-model="sort" :options="sortOptions" :filter="false" />
                </div>
                <div class="text-xs text-gray-500 font-medium shrink-0 self-end md:self-center">
                    Menampilkan: <span class="font-bold text-gray-900 dark:text-white font-mono">{{ quotations?.data?.length || 0 }}</span> dari <span class="font-bold text-gray-900 dark:text-white font-mono">{{ quotations?.total || 0 }}</span> Dokumen
                </div>
            </div>

            <!-- TABEL DATA RESPONSIVE (UKURAN & ROW SPACING KONSISTEN DENGAN ADMIN) -->
            <ResponsiveTable :items="quotations?.data || []">
                <template #desktop>
                    <DataTable 
                        :value="quotations?.data || []" 
                        dataKey="quotation_id" 
                        :paginator="false" 
                        hoverableRows 
                        @sort="onSort"
                    >
                        <template #empty>
                            <div class="p-12 text-center flex flex-col items-center justify-center">
                                <FileText class="w-12 h-12 text-gray-300 dark:text-gray-600 mb-3" />
                                <span class="text-gray-500 font-medium">Belum ada data penawaran harga yang sesuai filter.</span>
                            </div>
                        </template>

                        <Column field="quotation_number" header="No. Penawaran & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5 py-0.5">
                                    <Link 
                                        :href="route('client.sales-quotations.show', data.quotation_id)"
                                        class="font-black text-gray-900 dark:text-white font-mono tracking-wider hover:text-sky-600 dark:hover:text-sky-400 transition-colors"
                                    >
                                        {{ data.quotation_number }}
                                    </Link>
                                    <span class="text-xs text-gray-500 flex items-center gap-1">
                                        <Calendar class="w-3 h-3 text-gray-400" /> {{ formatDate(data.quotation_date) }}
                                    </span>
                                    <div v-if="data.order" class="mt-0.5">
                                        <span class="inline-flex items-center text-[11px] font-medium text-gray-600 dark:text-gray-400 bg-gray-100 dark:bg-gray-800 px-1.5 py-0.2 rounded font-mono">
                                            <ShoppingBag class="w-3 h-3 mr-1 text-gray-400" /> Pesanan: #{{ data.order.order_number }}
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column field="valid_until" header="Masa Berlaku" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5 py-0.5">
                                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ formatDate(data.valid_until) }}
                                    </span>
                                    <span v-if="isExpired(data.valid_until, data.status)" class="text-[11px] text-rose-600 dark:text-rose-400 font-semibold">
                                        Telah berakhir
                                    </span>
                                    <span v-else-if="data.valid_until" class="text-[11px] text-gray-400">
                                        Hingga batas waktu
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column field="status" header="Status" align="center" sortable>
                            <template #body="{ data }">
                                <Badge v-if="data.order" variant="info">Dikonversi SO</Badge>
                                <Badge v-else-if="data.status === 'sent'" variant="warning">Menunggu Tanggapan</Badge>
                                <Badge v-else-if="data.status === 'accepted'" variant="success">Disetujui</Badge>
                                <Badge v-else-if="data.status === 'revision_requested'" variant="info">Permintaan Revisi</Badge>
                                <Badge v-else-if="data.status === 'rejected'" variant="danger">Ditolak</Badge>
                                <Badge v-else-if="data.status === 'expired'" variant="secondary">Kadaluarsa</Badge>
                                <Badge v-else variant="secondary">{{ data.status }}</Badge>
                            </template>
                        </Column>

                        <Column field="total_amount" header="Total Nilai" align="right" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col items-end gap-0.5 py-0.5">
                                    <span class="font-black text-gray-900 dark:text-white text-base font-mono">{{ formatCurrency(data.total_amount) }}</span>
                                    <span v-if="data.discount_amount > 0" class="text-[11px] text-emerald-600 dark:text-emerald-400 font-medium">
                                        Hemat {{ formatCurrency(data.discount_amount) }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 7.5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <TableActionButton 
                                        :icon="Eye" 
                                        :href="route('client.sales-quotations.show', data.quotation_id)" 
                                        title="Buka Detail" 
                                        severity="info" 
                                    />
                                    <TableActionButton 
                                        :icon="Printer" 
                                        title="Cetak PDF" 
                                        severity="secondary" 
                                        @click="openPrint(data.quotation_id)" 
                                    />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <!-- Mobile View -->
                <template #mobile="{ item }">
                    <div class="p-4 border-b border-gray-150 dark:border-gray-800 bg-white dark:bg-gray-900 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div>
                                <h4 class="font-black text-gray-900 dark:text-white font-mono text-sm">{{ item.quotation_number }}</h4>
                                <div class="text-xs text-gray-500 flex items-center gap-1 mt-1">
                                    <Calendar class="w-3 h-3" /> {{ formatDate(item.quotation_date) }}
                                </div>
                            </div>
                            <Badge v-if="item.order" variant="info">Dikonversi SO</Badge>
                            <Badge v-else-if="item.status === 'sent'" variant="warning">Menunggu Tanggapan</Badge>
                            <Badge v-else-if="item.status === 'accepted'" variant="success">Disetujui</Badge>
                            <Badge v-else-if="item.status === 'revision_requested'" variant="info">Permintaan Revisi</Badge>
                            <Badge v-else-if="item.status === 'rejected'" variant="danger">Ditolak</Badge>
                            <Badge v-else-if="item.status === 'expired'" variant="secondary">Kadaluarsa</Badge>
                            <Badge v-else variant="secondary">{{ item.status }}</Badge>
                        </div>
                        <div class="flex justify-between items-end border-t border-gray-100 dark:border-gray-800 pt-3">
                            <div class="flex flex-col">
                                <span class="text-[11px] text-gray-400">Masa Berlaku</span>
                                <span class="font-bold text-gray-900 dark:text-white text-xs" :class="{'text-rose-600': isExpired(item.valid_until, item.status)}">
                                    {{ formatDate(item.valid_until) }}
                                </span>
                            </div>
                            <div class="flex flex-col items-end">
                                <span class="text-[11px] text-gray-400">Total Nilai</span>
                                <span class="font-black text-gray-900 dark:text-white font-mono text-sm">{{ formatCurrency(item.total_amount) }}</span>
                            </div>
                        </div>
                        <div class="flex gap-2 w-full mt-1">
                            <SecondaryButton 
                                :icon="Printer" 
                                label="Cetak PDF" 
                                class="flex-1 justify-center !text-xs !py-2" 
                                @click="openPrint(item.quotation_id)" 
                            />
                            <Link :href="route('client.sales-quotations.show', item.quotation_id)" class="flex-1">
                                <PrimaryButton 
                                    :icon="Eye" 
                                    label="Lihat Detail" 
                                    class="w-full justify-center !text-xs !py-2" 
                                />
                            </Link>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <!-- PAGINATOR COMPONENT DARI COMPONENTS/UI -->
            <DataTablePaginator 
                v-if="quotations && quotations.total > 0"
                :totalRecords="quotations.total" 
                :rows="quotations.per_page" 
                :first="(quotations.current_page - 1) * quotations.per_page" 
                @page="(e) => router.get(route('client.sales-quotations.index', { ...route().params, page: e.page + 1, per_page: e.rows }), {}, { preserveState: true, preserveScroll: true })" 
            />
        </div>
    </AuthenticatedLayout>
</template>
