<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { 
    Search, 
    Plus, 
    Eye, 
    Edit, 
    FileText, 
    Calendar, 
    Clock, 
    Send, 
    CheckCircle2, 
    XCircle,
    RotateCcw,
    ShoppingCart,
    User,
    Building,
    AlertCircle,
    Ban
} from 'lucide-vue-next';
import { debounce } from 'lodash';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import { usePermissions } from '@/Admin/Composables/usePermissions';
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
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
import { useConfirm } from 'primevue/useconfirm';

const props = defineProps({
    quotations: Object,
    filters: Object,
    counts: { type: Object, default: () => ({}) },
    metrics: { type: Object, default: () => ({}) },
    clients: Array,
});

const { hasPermission } = usePermissions();
const confirmDialog = useConfirm();

const search = ref(props.filters?.search || '');
const currentStatus = ref(props.filters?.status || '');
const sort = ref(props.filters?.sort || 'terbaru');
const date = ref(props.filters?.date || 'all');
const client_id = ref(props.filters?.client_id || '');

const statusOptions = computed(() => [
    { label: 'Semua', value: '', count: props.counts?.all || 0, icon: FileText },
    { label: 'Draft', value: 'draft', count: props.counts?.draft || 0, icon: Clock, badgeColor: 'bg-slate-600 text-white' },
    { label: 'Menunggu Internal', value: 'pending_internal_approval', count: props.counts?.pending_internal || props.counts?.pending_internal_approval || 0, icon: Clock, badgeColor: 'bg-indigo-600 text-white' },
    { label: 'Disetujui Internal', value: 'approved_internal', count: props.counts?.approved_internal || 0, icon: CheckCircle2, badgeColor: 'bg-sky-600 text-white' },
    { label: 'Terkirim ke Klien', value: 'sent', count: props.counts?.sent || 0, icon: Send, badgeColor: 'bg-sky-600 text-white' },
    { label: 'Permintaan Revisi', value: 'revision_requested', count: props.counts?.revision_requested || 0, icon: AlertCircle, badgeColor: 'bg-amber-600 text-white' },
    { label: 'Disetujui Klien', value: 'accepted', count: props.counts?.accepted || 0, icon: CheckCircle2, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Ditolak', value: 'rejected', count: props.counts?.rejected || 0, icon: XCircle, badgeColor: 'bg-rose-600 text-white' },
    { label: 'Batal / Void', value: 'cancelled', count: props.counts?.cancelled || 0, icon: Ban, badgeColor: 'bg-rose-700 text-white' },
]);

const sortOptions = [
    { label: 'Urutan: Terbaru', value: 'terbaru' },
    { label: 'Urutan: Terlama', value: 'terlama' },
    { label: 'Klien: A - Z', value: 'klien_az' },
    { label: 'Klien: Z - A', value: 'klien_za' },
];

const dateOptions = [
    { label: 'Tanggal: Semua Waktu', value: 'all' },
    { label: 'Tanggal: Hari Ini', value: 'today' },
    { label: 'Tanggal: Minggu Ini', value: 'this_week' },
    { label: 'Tanggal: Bulan Ini', value: 'this_month' },
    { label: 'Tanggal: Bulan Lalu', value: 'last_month' },
    { label: 'Tanggal: Tahun Ini', value: 'this_year' },
];

const clientOptions = computed(() => [
    { label: 'Semua Klien', value: '' },
    ...(props.clients || []).map(c => ({ label: c.client_name, value: c.client_id }))
]);

const fetchQuotations = () => {
    router.get(route('admin.sales-quotations.index'), {
        search: search.value,
        status: currentStatus.value,
        sort: sort.value,
        date: date.value,
        client_id: client_id.value,
    }, { preserveState: true, replace: true });
};

const resetFilter = () => {
    search.value = '';
    currentStatus.value = '';
    sort.value = 'terbaru';
    date.value = 'all';
    client_id.value = '';
    fetchQuotations();
};

watch(search, debounce(fetchQuotations, 300));
watch([currentStatus, sort, date, client_id], fetchQuotations);

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

const formatDate = (val) => {
    if (!val) return '-';
    try {
        const d = new Date(val);
        return isNaN(d.getTime()) ? '-' : d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
    } catch {
        return '-';
    }
};

const showReorganizeModal = ref(false);
const reorganizeScope = ref('drafts_only');
const isReorganizing = ref(false);

const openReorganizeModal = (scope) => {
    reorganizeScope.value = scope;
    showReorganizeModal.value = true;
};

const executeReorganize = () => {
    isReorganizing.value = true;
    router.post(route('admin.sales-quotations.reorganize'), { scope: reorganizeScope.value }, {
        preserveScroll: true,
        onFinish: () => {
            isReorganizing.value = false;
            showReorganizeModal.value = false;
        }
    });
};
</script>

<template>
    <Head title="Sales Quotations" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Sales Quotations" 
            subtitle="Kelola dan pantau seluruh penawaran harga kepada klien beserta status persetujuan & konversinya."
        >
            <div class="flex items-center gap-2">
                <div class="flex items-center bg-gray-100 dark:bg-gray-800 rounded-md p-1">
                    <button @click="openReorganizeModal('drafts_only')" class="px-3 py-2 text-xs font-bold text-gray-700 dark:text-gray-300 hover:bg-white dark:hover:bg-gray-700 rounded-md transition shadow-2xs" title="Reorganize Draft">Re-organize (Draft)</button>
                    <button @click="openReorganizeModal('all')" class="px-3 py-2 text-xs font-bold text-red-600 dark:text-red-400 hover:bg-white dark:hover:bg-gray-700 rounded-md transition shadow-2xs" title="Reorganize Semua (Bahaya)">Re-organize (All)</button>
                </div>
                <Link v-if="hasPermission('create-sales-orders')" :href="route('admin.sales-quotations.create')">
                    <PrimaryButton :icon="Plus" label="Buat Penawaran" />
                </Link>
            </div>
        </PageHeader>

        <!-- 4 SUMMARY METRIC CARDS (ERP ANALYTICS) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            
            <!-- Total Penawaran -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Penawaran</p>
                    <p class="text-2xl font-bold font-mono text-gray-900 dark:text-white">{{ metrics?.totalQuotations || 0 }}</p>
                    <p class="text-xs font-mono font-bold text-gray-600 dark:text-gray-300">{{ formatCurrency(metrics?.totalAmount || 0) }}</p>
                </div>
                <div class="w-10 h-10 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0 shadow-2xs">
                    <FileText :size="20" />
                </div>
            </div>

            <!-- Draft -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">Draf / Menunggu</p>
                    <p class="text-2xl font-bold font-mono text-amber-600 dark:text-amber-400">{{ metrics?.draftQuotations || 0 }}</p>
                    <p class="text-[11px] text-amber-500/80 font-mono">Belum dikirim ke klien</p>
                </div>
                <div class="w-10 h-10 rounded-md bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-900/50 flex items-center justify-center shrink-0 shadow-2xs">
                    <Clock :size="20" />
                </div>
            </div>

            <!-- Sent -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Terkirim ke Klien</p>
                    <p class="text-2xl font-bold font-mono text-sky-600 dark:text-sky-400">{{ metrics?.sentQuotations || 0 }}</p>
                    <p class="text-[11px] text-sky-500/80 font-mono">Menunggu persetujuan klien</p>
                </div>
                <div class="w-10 h-10 rounded-md bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/50 flex items-center justify-center shrink-0 shadow-2xs">
                    <Send :size="20" />
                </div>
            </div>

            <!-- Accepted / Omset Potensial -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Penawaran Disetujui</p>
                    <p class="text-2xl font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ metrics?.acceptedQuotations || 0 }}</p>
                    <p class="text-xs font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ formatCurrency(metrics?.acceptedAmount || 0) }}</p>
                </div>
                <div class="w-10 h-10 rounded-md bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/50 flex items-center justify-center shrink-0 shadow-2xs">
                    <CheckCircle2 :size="20" />
                </div>
            </div>

        </div>

        <!-- TABLE SECTION WITH FLUSH FOLDER TAB COUNTER -->
        <div>
            <!-- TAB COUNTER FLUSH (RULE 8 DESIGN.MD) -->
            <div class="flex justify-end -mb-px relative z-10">
                <FolderTabCounter 
                    :current="quotations?.data?.length || 0" 
                    :total="quotations?.total || 0" 
                    unit="Penawaran" 
                />
            </div>

            <!-- MAIN TABLE CONTAINER WITH HIERARCHICAL TOOLBAR (RULES 4 & 5 DESIGN.MD) -->
            <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none shadow-2xs border border-gray-200/90 dark:border-gray-800 overflow-hidden">
                
                <!-- HIERARKI TOOLBAR - BARIS 1: TAB SWITCHER (STATUS FILTER) -->
                <div class="p-4 bg-gray-50/70 dark:bg-gray-800/40">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <TabSwitcher v-model="currentStatus" :options="statusOptions" />
                        <SecondaryButton @click="resetFilter" :icon="RotateCcw" label="Reset Filter" class="shrink-0 !text-xs !px-3" />
                    </div>
                </div>

                <!-- DIVIDER PEMBATAS LEVEL TOOLBAR -->
                <div class="border-t border-gray-200 dark:border-gray-800"></div>
                
                <!-- HIERARKI TOOLBAR - BARIS 2: SEARCH, CLIENT, DATE, SORT -->
                <div class="p-4 flex flex-col md:flex-row gap-3 items-center justify-between">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 w-full md:w-auto flex-1">
                        <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nomor / klien..." />
                        <SelectInput v-model="client_id" :options="clientOptions" placeholder="Semua Klien" :filter="true" />
                        <SelectInput v-model="date" :options="dateOptions" :filter="false" />
                        <SelectInput v-model="sort" :options="sortOptions" :filter="false" />
                    </div>
                </div>

            <!-- TABEL DATA RESPONSIVE -->
            <ResponsiveTable :items="quotations?.data || []">
                <template #desktop>
                    <DataTable :value="quotations?.data || []" dataKey="quotation_id" :paginator="false" hoverableRows>
                        <template #empty>
                            <div class="p-12 text-center flex flex-col items-center justify-center">
                                <FileText class="w-12 h-12 text-gray-300 dark:text-gray-600 mb-3" />
                                <span class="text-gray-500 font-medium">Belum ada data penawaran harga yang sesuai filter.</span>
                            </div>
                        </template>

                        <Column field="quotation_number" header="No. Penawaran & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5 py-0.5">
                                    <div class="flex items-center gap-1.5">
                                        <span :class="[
                                            'font-black font-mono tracking-wider',
                                            data.status === 'cancelled' || data.is_cancelled 
                                                ? 'line-through text-gray-400 dark:text-gray-500 text-xs' 
                                                : 'text-gray-900 dark:text-white'
                                        ]">
                                            {{ data.quotation_number }}
                                        </span>
                                        <span v-if="data.status === 'cancelled' || data.is_cancelled" class="px-1.5 py-0.2 text-[10px] font-extrabold uppercase rounded bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                                            VOID
                                        </span>
                                    </div>
                                    <span class="text-xs text-gray-500 flex items-center gap-1">
                                        <Calendar class="w-3 h-3 text-gray-400" /> {{ formatDate(data.quotation_date) }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column field="client.client_name" header="Klien & Pembuat" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5 py-0.5">
                                    <span class="font-bold text-gray-900 dark:text-white flex items-center gap-1">
                                        <Building class="w-3 h-3 text-gray-400" /> {{ data.client?.client_name || '-' }}
                                    </span>
                                    <span class="text-xs text-gray-500 flex items-center gap-1">
                                        <User class="w-3 h-3 text-gray-400" /> {{ data.creator?.full_name || data.creator?.name || 'Sistem' }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column field="status" header="Status" align="center" sortable>
                            <template #body="{ data }">
                                <Badge v-if="data.status === 'cancelled' || data.is_cancelled" variant="danger">Batal (Void)</Badge>
                                <Badge v-else-if="data.order" variant="info">Dikonversi SO</Badge>
                                <Badge v-else-if="data.status === 'draft'" variant="secondary">Draft</Badge>
                                <Badge v-else-if="data.status === 'pending_internal_approval'" variant="warning">Menunggu Internal</Badge>
                                <Badge v-else-if="data.status === 'approved_internal'" variant="info">Disetujui Internal</Badge>
                                <Badge v-else-if="data.status === 'sent'" variant="info">Terkirim ke Klien</Badge>
                                <Badge v-else-if="data.status === 'revision_requested'" variant="warning">Permintaan Revisi</Badge>
                                <Badge v-else-if="data.status === 'accepted'" variant="success">Disetujui Klien</Badge>
                                <Badge v-else-if="data.status === 'rejected'" variant="danger">Ditolak</Badge>
                                <Badge v-else-if="data.status === 'expired'" variant="warning">Kadaluarsa</Badge>
                                <Badge v-else variant="secondary">{{ data.status }}</Badge>
                            </template>
                        </Column>

                        <Column field="total_amount" header="Total Nilai" align="right" sortable>
                            <template #body="{ data }">
                                <span class="font-black text-gray-900 dark:text-white text-base font-mono">{{ formatCurrency(data.total_amount) }}</span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 8.5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <TableActionButton v-if="data.order" :icon="ShoppingCart" :href="route('admin.sales-orders.show', data.order.order_id)" title="Buka Sales Order" severity="secondary" />
                                    <TableActionButton :icon="Eye" :href="route('admin.sales-quotations.show', data.quotation_id)" title="Detail" severity="info" />
                                    <TableActionButton v-if="['draft', 'revision_requested'].includes(data.status) && !data.order && hasPermission('edit-sales-orders')" :icon="Edit" :href="route('admin.sales-quotations.edit', data.quotation_id)" title="Ubah / Revisi" severity="warn" />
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
                                <div class="flex items-center gap-1.5">
                                    <h4 :class="[
                                        'font-black font-mono text-sm',
                                        item.status === 'cancelled' || item.is_cancelled 
                                            ? 'line-through text-gray-400 dark:text-gray-500' 
                                            : 'text-gray-900 dark:text-white'
                                    ]">
                                        {{ item.quotation_number }}
                                    </h4>
                                    <span v-if="item.status === 'cancelled' || item.is_cancelled" class="px-1.5 py-0.2 text-[10px] font-extrabold uppercase rounded bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                                        VOID
                                    </span>
                                </div>
                                <div class="text-xs text-gray-500 flex items-center gap-1 mt-1">
                                    <Calendar class="w-3 h-3" /> {{ formatDate(item.quotation_date) }}
                                </div>
                            </div>
                            <Badge v-if="item.status === 'cancelled' || item.is_cancelled" variant="danger">Batal (Void)</Badge>
                            <Badge v-else-if="item.order" variant="info">Dikonversi SO</Badge>
                            <Badge v-else-if="item.status === 'draft'" variant="secondary">Draft</Badge>
                            <Badge v-else-if="item.status === 'pending_internal_approval'" variant="warning">Menunggu Internal</Badge>
                            <Badge v-else-if="item.status === 'approved_internal'" variant="info">Disetujui Internal</Badge>
                            <Badge v-else-if="item.status === 'sent'" variant="info">Terkirim ke Klien</Badge>
                            <Badge v-else-if="item.status === 'revision_requested'" variant="warning">Permintaan Revisi</Badge>
                            <Badge v-else-if="item.status === 'accepted'" variant="success">Disetujui Klien</Badge>
                            <Badge v-else-if="item.status === 'rejected'" variant="danger">Ditolak</Badge>
                            <Badge v-else-if="item.status === 'expired'" variant="warning">Kadaluarsa</Badge>
                            <Badge v-else variant="secondary">{{ item.status }}</Badge>
                        </div>
                        <div class="flex justify-between items-end border-t border-gray-100 dark:border-gray-800 pt-3">
                            <div class="flex flex-col">
                                <span class="text-[11px] text-gray-400">Klien</span>
                                <span class="font-bold text-gray-900 dark:text-white text-xs">{{ item.client?.client_name || '-' }}</span>
                            </div>
                            <div class="flex flex-col items-end">
                                <span class="text-[11px] text-gray-400">Total Nilai</span>
                                <span class="font-black text-gray-900 dark:text-white font-mono text-sm">{{ formatCurrency(item.total_amount) }}</span>
                            </div>
                        </div>
                        <div class="flex gap-2 w-full mt-1">
                            <Link v-if="item.order" :href="route('admin.sales-orders.show', item.order.order_id)" class="flex-1">
                                <SecondaryButton :icon="ShoppingCart" label="Buka SO" class="w-full justify-center !text-xs !py-2" />
                            </Link>
                            <Link :href="route('admin.sales-quotations.show', item.quotation_id)" class="flex-1">
                                <PrimaryButton :icon="Eye" label="Lihat Detail" class="w-full justify-center !text-xs !py-2" />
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
                @page="(e) => router.get(route('admin.sales-quotations.index', { ...route().params, page: e.page + 1, per_page: e.rows }), {}, { preserveState: true, preserveScroll: true })" 
            />
        </div>
    </div>

        <!-- REORGANIZE CONFIRMATION BOTTOM SHEET (DESKTOP MODAL / MOBILE BOTTOMSHEET) -->
        <BottomSheet 
            :show="showReorganizeModal" 
            :header="reorganizeScope === 'all' ? 'Peringatan Reorganisasi Semua!' : 'Konfirmasi Reorganize'" 
            maxWidth="32rem" 
            @close="showReorganizeModal = false"
        >
            <div class="space-y-4 py-2">
                <div v-if="reorganizeScope === 'all'" class="p-4 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 rounded-md space-y-2.5 shadow-2xs">
                    <div class="flex items-center gap-2 text-rose-700 dark:text-rose-300 font-bold text-sm">
                        <AlertCircle class="w-5 h-5 shrink-0" />
                        <span>PERINGATAN KERAS! Ruang Lingkup Semua (All)</span>
                    </div>
                    <p class="text-xs text-rose-800 dark:text-rose-200 leading-relaxed font-medium">
                        Fitur ini akan mengurutkan ulang <strong>SELURUH nomor dokumen Sales Quotation yang aktif</strong> (kecuali Batal/Ditolak).
                    </p>
                    <div class="text-xs font-bold text-rose-800 dark:text-rose-200 bg-rose-100 dark:bg-rose-900/60 p-2.5 rounded-md border border-rose-200 dark:border-rose-700">
                        ⚠️ Dokumen yang sudah DISETUJUI atau DIKIRIM ke Klien juga akan berubah nomornya!
                    </div>
                    <p class="text-[11px] text-rose-600 dark:text-rose-400">
                        Pastikan tim operasional dan klien mengetahui perubahan nomor dokumen ini jika dokumen sudah terlanjur dicetak atau dikirim.
                    </p>
                </div>
                <div v-else class="p-4 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 rounded-md space-y-2 shadow-2xs">
                    <div class="flex items-center gap-2 text-amber-700 dark:text-amber-300 font-bold text-sm">
                        <RotateCcw class="w-5 h-5 shrink-0" />
                        <span>Reorganisasi Penomoran Draf</span>
                    </div>
                    <p class="text-xs text-amber-800 dark:text-amber-200 leading-relaxed font-medium">
                        Penawaran berstatus <strong>Draft, Menunggu Persetujuan Internal, dan Permintaan Revisi</strong> akan diurutkan ulang untuk menutup gap nomor (*gapless numbering*).
                    </p>
                </div>
            </div>
            <template #footer>
                <SecondaryButton 
                    label="Batal" 
                    :disabled="isReorganizing"
                    @click="showReorganizeModal = false" 
                />
                <button
                    type="button"
                    :disabled="isReorganizing"
                    @click="executeReorganize"
                    class="px-4 py-2 text-sm font-semibold rounded-md transition-colors flex items-center justify-center gap-2 shadow-2xs text-white disabled:opacity-50"
                    :class="reorganizeScope === 'all' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-slate-900 hover:bg-slate-800 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white'"
                >
                    <component :is="reorganizeScope === 'all' ? AlertCircle : CheckCircle2" class="w-4 h-4" />
                    {{ isReorganizing ? 'Memproses...' : (reorganizeScope === 'all' ? 'Ya, Saya Paham & Lanjutkan!' : 'Ya, Lanjutkan') }}
                </button>
            </template>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
