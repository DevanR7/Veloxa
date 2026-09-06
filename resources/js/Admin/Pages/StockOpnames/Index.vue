<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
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
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Badge from '@/Components/Badge.vue';
import Column from 'primevue/column';

import { 
    Search, 
    Plus, 
    Eye, 
    Trash2, 
    DownloadCloud, 
    Store, 
    Filter, 
    Edit, 
    XCircle, 
    ClipboardList, 
    FileEdit, 
    Clock, 
    CheckCircle2, 
    FilterX,
    Calendar,
    User,
    Sigma,
    RefreshCw,
    AlertCircle,
    FileSpreadsheet,
    Settings2
} from 'lucide-vue-next';

const props = defineProps({
    opnames: Object,
    counts: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
    categories: Array, 
    brands: Array,
    branches: Array,
    printTemplates: { type: Array, default: () => [] },
    canApprove: Boolean    
});

// Filter States
const search = ref(props.filters?.search || '');
const statusTab = ref(props.filters?.status || 'all');
const branchId = ref(props.filters?.branch_id || '');
const dateFrom = ref(props.filters?.date_from ? new Date(props.filters.date_from) : null);
const dateTo = ref(props.filters?.date_to ? new Date(props.filters.date_to) : null);

const tabOptions = computed(() => [
    { label: 'Semua Dokumen', value: 'all', count: props.counts?.all || 0, icon: ClipboardList },
    { label: 'Draf', value: 'draft', count: props.counts?.draft || 0, icon: FileEdit, badgeColor: 'bg-slate-600 text-white' },
    { label: 'Menunggu Approval', value: 'pending_approval', count: props.counts?.pending_approval || 0, icon: Clock, badgeColor: 'bg-amber-600 text-white' },
    { label: 'Selesai (Posted)', value: 'completed', count: props.counts?.completed || 0, icon: CheckCircle2, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Dibatalkan (Void)', value: 'cancelled', count: props.counts?.cancelled || 0, icon: XCircle, badgeColor: 'bg-rose-600 text-white' },
]);

const formatDateForApi = (dObj) => {
    if (!dObj) return null;
    const d = new Date(dObj);
    if (isNaN(d.getTime())) return null;
    const yyyy = d.getFullYear();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
};

const hasActiveFilters = computed(() => {
    return search.value || (statusTab.value && statusTab.value !== 'all') || branchId.value || dateFrom.value || dateTo.value;
});

const updateFilters = throttle(() => {
    router.get(route('admin.stock-opnames.index'), {
        search: search.value,
        status: statusTab.value !== 'all' ? statusTab.value : undefined,
        branch_id: branchId.value || undefined,
        date_from: formatDateForApi(dateFrom.value) || undefined,
        date_to: formatDateForApi(dateTo.value) || undefined,
    }, { preserveState: true, replace: true });
}, 300);

watch([search, statusTab, branchId, dateFrom, dateTo], () => {
    updateFilters();
});

const resetFilters = () => {
    search.value = '';
    statusTab.value = 'all';
    branchId.value = '';
    dateFrom.value = null;
    dateTo.value = null;
};

const onPageChange = (event) => {
    router.get(route('admin.stock-opnames.index'), { 
        page: event.page + 1, 
        per_page: event.rows, 
        search: search.value,
        status: statusTab.value !== 'all' ? statusTab.value : undefined,
        branch_id: branchId.value || undefined,
        date_from: formatDateForApi(dateFrom.value) || undefined,
        date_to: formatDateForApi(dateTo.value) || undefined,
    }, { preserveState: true, preserveScroll: true });
};

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => dateString ? new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-';

// Modal Cetak Lembar Kerja
const isPrintModalOpen = ref(false);
const printFilters = ref({
    branch_id: null,
    category_id: null,
    brand_id: null,
    batch_mode: 'all',
    batch_num: 1,
    action: 'I', // 'I' for Inline Preview, 'D' for Direct Download, 'XLSX' for Excel
    template_id: props.printTemplates?.find(t => t.is_default)?.value || props.printTemplates?.[0]?.value || null
});

const openPrintModal = () => {
    isPrintModalOpen.value = true;
};

const executePrint = () => {
    let url = route('admin.stock-opnames.worksheet') + '?';
    if (printFilters.value.branch_id) url += `branch_id=${printFilters.value.branch_id}&`;
    if (printFilters.value.category_id) url += `category_id=${printFilters.value.category_id}&`;
    if (printFilters.value.brand_id) url += `brand_id=${printFilters.value.brand_id}&`;
    if (printFilters.value.action) url += `action=${printFilters.value.action}&`;
    if (printFilters.value.template_id) url += `template_id=${printFilters.value.template_id}&`;
    
    if (printFilters.value.batch_mode !== 'all') {
        const limit = parseInt(printFilters.value.batch_mode);
        const page = Math.max(1, parseInt(printFilters.value.batch_num) || 1);
        const offset = (page - 1) * limit;
        url += `limit=${limit}&offset=${offset}&`;
    }

    url += `_t=${Date.now()}`;

    if (printFilters.value.action === 'D' || printFilters.value.action === 'XLSX') {
        window.location.href = url;
    } else {
        window.open(url, '_blank');
    }
    isPrintModalOpen.value = false;
};

// Modal Cancel / Reversal Dokumen
const showCancelModal = ref(false);
const selectedOpname = ref(null);
const cancelForm = useForm({
    cancel_reason: ''
});

const openCancelModal = (opname) => {
    selectedOpname.value = opname;
    cancelForm.reset();
    showCancelModal.value = true;
};

const executeCancel = () => {
    if (!selectedOpname.value) return;
    cancelForm.delete(route('admin.stock-opnames.destroy', selectedOpname.value.opname_id), {
        preserveScroll: true,
        onSuccess: () => {
            showCancelModal.value = false;
            selectedOpname.value = null;
        }
    });
};

// Modal Reorganize Urutan Dokumen
const showReorganizeModal = ref(false);
const isReorganizing = ref(false);

const executeReorganize = () => {
    isReorganizing.value = true;
    router.post(route('admin.stock-opnames.reorganize'), {}, {
        preserveScroll: true,
        onSuccess: () => {
            showReorganizeModal.value = false;
            isReorganizing.value = false;
        },
        onError: () => {
            isReorganizing.value = false;
        }
    });
};
</script>

<template>
    <Head title="Riwayat Stock Opname" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Stock Opname (Audit Persediaan)" 
            subtitle="Rekonsiliasi stok fisik gudang dengan pencatatan sistem secara berkala dan terstruktur."
        >
            <div class="flex flex-wrap items-center gap-2">
                <SecondaryButton 
                    v-if="$can('reorganize-stock-opnames') || $role('administrator') || $role('executive_admin')"
                    @click="showReorganizeModal = true" 
                    :icon="RefreshCw" 
                    label="Re-organize No" 
                    title="Merapikan / menata ulang urutan nomor dokumen jika ada celah (Gap Organizer)"
                />
                <SecondaryButton :icon="DownloadCloud" label="Cetak Lembar Kerja" @click="openPrintModal" />
                <Link v-if="$can('create-stock-opnames')" :href="route('admin.stock-opnames.create')">
                    <PrimaryButton :icon="Plus" label="Mulai Opname Baru" />
                </Link>
            </div>
        </PageHeader>

        <div class="space-y-6">
            <!-- 4 SUMMARY METRIC CARDS (ERP ANALYTICS) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                
                <!-- Total Dokumen Opname -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-lg border border-gray-150 dark:border-gray-800 shadow-sm flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Dokumen</p>
                        <p class="text-2xl font-black font-mono text-gray-900 dark:text-white">{{ counts?.all || 0 }}</p>
                        <p class="text-[11px] text-gray-400">Semua riwayat opname</p>
                    </div>
                    <div class="w-11 h-11 rounded-lg bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/50 flex items-center justify-center shrink-0">
                        <ClipboardList :size="22" />
                    </div>
                </div>

                <!-- Draf Dalam Pengerjaan -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-lg border border-gray-150 dark:border-gray-800 shadow-sm flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Draf Pengerjaan</p>
                        <p class="text-2xl font-black font-mono text-slate-700 dark:text-slate-300">{{ counts?.draft || 0 }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 font-medium">Hitung fisik / freeze</p>
                    </div>
                    <div class="w-11 h-11 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                        <FileEdit :size="22" />
                    </div>
                </div>

                <!-- Menunggu Approval -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-lg border border-gray-150 dark:border-gray-800 shadow-sm flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Menunggu Approval</p>
                        <p class="text-2xl font-black font-mono text-amber-600 dark:text-amber-400">{{ counts?.pending_approval || 0 }}</p>
                        <p class="text-[11px] text-amber-600 dark:text-amber-400 font-medium">Perlu review manajer</p>
                    </div>
                    <div class="w-11 h-11 rounded-lg bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-900/50 flex items-center justify-center shrink-0">
                        <Clock :size="22" />
                    </div>
                </div>

                <!-- Selesai (Posted) -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-lg border border-gray-150 dark:border-gray-800 shadow-sm flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Selesai Diposting</p>
                        <p class="text-2xl font-black font-mono text-emerald-600 dark:text-emerald-400">{{ counts?.completed || 0 }}</p>
                        <p class="text-[11px] text-emerald-600 dark:text-emerald-400 font-medium">Stok & jurnal tercatat</p>
                    </div>
                    <div class="w-11 h-11 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/50 flex items-center justify-center shrink-0">
                        <CheckCircle2 :size="22" />
                    </div>
                </div>

            </div>

            <!-- CONTAINER TABLE WITH HIERARCHICAL TOOLBAR (RULES 4 & 5 DESIGN.MD) -->
            <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-200 dark:border-gray-800 overflow-hidden">
                
                <!-- HIERARKI TOOLBAR - BARIS 1: TAB SWITCHER (GLOBAL SCOPE FILTER) -->
                <div class="p-4 bg-gray-50/70 dark:bg-gray-800/40">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <TabSwitcher v-model="statusTab" :options="tabOptions" />
                        <div class="text-xs text-gray-500 dark:text-gray-400 font-medium hidden sm:block">
                            Total Dokumen: <strong class="text-gray-900 dark:text-white font-mono">{{ opnames.total || 0 }}</strong>
                        </div>
                    </div>
                </div>

                <!-- DIVIDER LINE BETWEEN FILTER LEVELS (RULES 4 & 5 DESIGN.MD) -->
                <div class="border-t border-gray-200 dark:border-gray-800"></div>

                <!-- HIERARKI TOOLBAR - BARIS 2: SEARCH & ADVANCE FILTERS -->
                <div class="p-4 flex flex-col md:flex-row gap-3 items-center justify-between">
                    <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto flex-1 flex-wrap">
                        <TextInput v-model="search" :leftIcon="Search" placeholder="Cari No. Referensi Opname..." class="w-full sm:max-w-xs" />
                        
                        <div v-if="branches && branches.length > 0" class="w-full sm:w-48">
                            <SelectInput 
                                v-model="branchId" 
                                :options="[{label: 'Semua Gudang / Cabang', value: ''}, ...branches]" 
                                placeholder="Pilih Gudang"
                            />
                        </div>

                        <div class="w-full sm:w-36">
                            <DateInput v-model="dateFrom" placeholder="Tanggal Dari" />
                        </div>

                        <div class="w-full sm:w-36">
                            <DateInput v-model="dateTo" placeholder="Tanggal Sampai" />
                        </div>

                        <SecondaryButton 
                            v-if="hasActiveFilters"
                            @click="resetFilters" 
                            :icon="FilterX" 
                            label="Reset"
                            class="!px-3 text-xs shrink-0" 
                        />
                    </div>
                    <div class="text-xs text-gray-500 font-medium shrink-0 self-end md:self-center">
                        Menampilkan: <span class="font-bold text-gray-900 dark:text-white font-mono">{{ opnames.data?.length || 0 }}</span> dari <span class="font-bold text-gray-900 dark:text-white font-mono">{{ opnames.total || 0 }}</span> Dokumen
                    </div>
                </div>

                <!-- RESPONSIVE DATA TABLE -->
                <ResponsiveTable :items="opnames.data">
                    <template #desktop>
                        <DataTable :value="opnames.data" dataKey="opname_id" :paginator="false" hoverableRows>
                            
                            <!-- Nomor Referensi & Tanggal -->
                            <Column field="opname_number" header="Nomor Referensi & Tanggal" sortable>
                                <template #body="{ data }">
                                    <div class="flex items-center gap-3 py-1">
                                        <div class="w-10 h-10 rounded-lg bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/40 flex items-center justify-center shrink-0 shadow-sm">
                                            <ClipboardList :size="18" />
                                        </div>
                                        <div class="flex flex-col">
                                            <span class="font-bold text-gray-900 dark:text-white font-mono tracking-wide text-sm">{{ data.opname_number }}</span>
                                            <span class="text-[11px] text-gray-400 dark:text-gray-500 font-mono">{{ formatDate(data.opname_date) }}</span>
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <!-- Lokasi & Petugas -->
                            <Column field="branch.name" header="Lokasi Gudang & Petugas" sortable>
                                <template #body="{ data }">
                                    <div class="flex flex-col gap-0.5 text-xs">
                                        <span class="flex items-center gap-1.5 font-semibold text-gray-800 dark:text-gray-200">
                                            <Store :size="13" class="text-sky-500" /> {{ data.branch?.name || 'Kantor Pusat (HQ)' }}
                                        </span>
                                        <span class="text-gray-400 text-[11px] flex items-center gap-1">
                                            <User :size="11" class="text-gray-400" /> Oleh: {{ data.user?.full_name || 'Sistem' }}
                                        </span>
                                    </div>
                                </template>
                            </Column>
                            
                            <!-- Status Dokumen -->
                            <Column field="status" header="Status" align="center" sortable>
                                <template #body="{ data }">
                                    <Badge v-if="data.status === 'draft'" variant="secondary">Draf (Freeze)</Badge>
                                    <Badge v-else-if="data.status === 'pending_approval'" variant="warning">Menunggu Approval</Badge>
                                    <Badge v-else-if="data.status === 'completed'" variant="success">Selesai (Posted)</Badge>
                                    <Badge v-else variant="danger">Dibatalkan (Void)</Badge>
                                </template>
                            </Column>

                            <!-- Hasil Jurnal Penyesuaian -->
                            <Column field="total_adjustment_value" header="Hasil Jurnal Penyesuaian" sortable>
                                <template #body="{ data }">
                                    <div v-if="data.status === 'completed'" class="flex items-center gap-2">
                                        <span v-if="data.total_adjustment_value === 0" class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-gray-100 text-gray-600 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">Balance</span>
                                        <span v-else-if="data.total_adjustment_value > 0" class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:border-emerald-800">Gain (+)</span>
                                        <span v-else class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-red-50 text-red-700 border border-red-200 dark:bg-red-950/40 dark:border-red-800">Loss (-)</span>
                                        
                                        <span v-if="data.total_adjustment_value !== 0" class="font-mono font-bold text-xs" :class="data.total_adjustment_value > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400'">
                                            {{ formatCurrency(Math.abs(data.total_adjustment_value)) }}
                                        </span>
                                    </div>
                                    <div v-else class="text-xs text-gray-400 italic">
                                        -
                                    </div>
                                </template>
                            </Column>

                            <!-- Aksi -->
                            <Column header="Aksi" style="width: 8rem" alignFrozen="right" frozen>
                                <template #body="{ data }">
                                    <div class="flex items-center justify-end gap-1.5 pr-2">
                                        <TableActionButton 
                                            v-if="data.status === 'draft' && ($can('edit-stock-opnames') || $can('create-stock-opnames'))" 
                                            :icon="Edit" 
                                            :href="route('admin.stock-opnames.edit', data.opname_id)" 
                                            title="Lanjutkan Hitung Fisik" 
                                            severity="warn" 
                                        />
                                        <TableActionButton 
                                            v-if="$can('view-stock-opnames')"
                                            :icon="Eye" 
                                            :href="route('admin.stock-opnames.show', data.opname_id)" 
                                            :title="data.status === 'pending_approval' ? 'Review & Approve' : 'Detail Opname'" 
                                            :severity="data.status === 'pending_approval' ? 'warn' : 'info'" 
                                        />
                                        <TableActionButton 
                                            v-if="data.status === 'completed' && ($can('cancel-stock-opnames') || $can('delete-stock-opnames'))" 
                                            :icon="Trash2" 
                                            @click="openCancelModal(data)" 
                                            title="Batalkan / Void Dokumen" 
                                            severity="danger" 
                                        />
                                    </div>
                                </template>
                            </Column>
                        </DataTable>
                    </template>

                    <!-- MOBILE CARD LAYOUT -->
                    <template #mobile="{ item: data }">
                        <div class="p-4 flex flex-col gap-3">
                            <div class="flex justify-between items-start">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-bold font-mono tracking-wider text-gray-900 dark:text-white text-xs">{{ data.opname_number }}</span>
                                    <span class="text-[10px] font-mono text-gray-400">{{ formatDate(data.opname_date) }}</span>
                                </div>
                                <Badge v-if="data.status === 'draft'" variant="secondary">Draf</Badge>
                                <Badge v-else-if="data.status === 'pending_approval'" variant="warning">Pending</Badge>
                                <Badge v-else-if="data.status === 'completed'" variant="success">Posted</Badge>
                                <Badge v-else variant="danger">Void</Badge>
                            </div>
                            
                            <div class="bg-slate-50 dark:bg-slate-800/60 p-3 rounded-md border border-slate-200 dark:border-slate-800 text-xs space-y-2">
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-500">Gudang:</span>
                                    <span class="font-semibold text-gray-800 dark:text-gray-200">{{ data.branch?.name || 'HQ' }}</span>
                                </div>
                                <div class="flex justify-between items-center pt-1.5 border-t border-slate-200 dark:border-slate-700">
                                    <span class="text-gray-500">Petugas:</span>
                                    <span class="text-gray-700 dark:text-gray-300">{{ data.user?.full_name || 'Sistem' }}</span>
                                </div>
                                <div v-if="data.status === 'completed' && data.total_adjustment_value !== 0" class="flex justify-between items-center pt-1.5 border-t border-slate-200 dark:border-slate-700">
                                    <span class="text-gray-500">Nilai Jurnal:</span>
                                    <span class="font-mono font-bold" :class="data.total_adjustment_value > 0 ? 'text-emerald-600' : 'text-red-600'">{{ formatCurrency(Math.abs(data.total_adjustment_value)) }}</span>
                                </div>
                            </div>

                            <div class="flex justify-end gap-2 pt-2 border-t border-gray-150 dark:border-gray-800 mt-1">
                                <SecondaryButton 
                                    v-if="data.status === 'draft' && ($can('edit-stock-opnames') || $can('create-stock-opnames'))" 
                                    :icon="Edit" 
                                    label="Hitung Fisik" 
                                    :href="route('admin.stock-opnames.edit', data.opname_id)" 
                                    class="!text-xs w-full justify-center" 
                                />
                                <SecondaryButton 
                                    v-if="$can('view-stock-opnames')"
                                    :icon="Eye" 
                                    :label="data.status === 'pending_approval' ? 'Review & ACC' : 'Detail'" 
                                    :href="route('admin.stock-opnames.show', data.opname_id)" 
                                    class="!text-xs w-full justify-center" 
                                />
                                <SecondaryButton 
                                    v-if="data.status === 'completed' && ($can('cancel-stock-opnames') || $can('delete-stock-opnames'))" 
                                    :icon="Trash2" 
                                    label="Batalkan" 
                                    @click="openCancelModal(data)" 
                                    class="!text-xs !text-red-600 !border-red-200 hover:!bg-red-50 dark:hover:!bg-red-950/20 w-full justify-center" 
                                />
                            </div>
                        </div>
                    </template>
                </ResponsiveTable>

                <!-- PAGINATOR -->
                <DataTablePaginator 
                    :totalRecords="opnames.total" 
                    :rows="opnames.per_page" 
                    :first="(opnames.current_page - 1) * opnames.per_page" 
                    @page="onPageChange" 
                />
            </div>
        </div>

        <!-- PRINT WORKSHEET BOTTOM SHEET -->
        <BottomSheet 
            :show="isPrintModalOpen" 
            header="Cetak Lembar Kerja Stock Opname" 
            maxWidth="30rem" 
            @close="isPrintModalOpen = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-sky-600 dark:text-sky-400">
                    <div class="w-10 h-10 rounded-full bg-sky-100 dark:bg-sky-900/30 flex items-center justify-center shrink-0">
                        <DownloadCloud :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Cetak Lembar Kerja Fisik</h4>
                        <p class="text-xs text-gray-500">Generate lembar kerja untuk hitung fisik gudang</p>
                    </div>
                </div>

                <div class="p-3.5 bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-900/50 rounded-lg text-xs text-sky-800 dark:text-sky-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <Filter :size="14" class="shrink-0" />
                        Metode Cycle Counting:
                    </p>
                    <p>Pilih Kategori atau Merek jika hanya ingin mencetak bagian tertentu dari persediaan gudang.</p>
                </div>

                <div class="space-y-3">
                    <SelectInput 
                        label="Lokasi Gudang / Cabang" 
                        v-model="printFilters.branch_id" 
                        :options="[{label: 'Pusat / Sesuai Cabang Pengguna', value: null}, ...branches]" 
                    />

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <SelectInput 
                            label="Filter Kategori Produk" 
                            v-model="printFilters.category_id" 
                            :options="[{label: 'Semua Kategori', value: null}, ...categories]" 
                        />
                        <SelectInput 
                            label="Filter Merek (Brand)" 
                            v-model="printFilters.brand_id" 
                            :options="[{label: 'Semua Merek', value: null}, ...brands]" 
                        />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <SelectInput 
                            label="Partisi / Batch Cetak" 
                            v-model="printFilters.batch_mode" 
                            :options="[
                                {label: 'Cetak Semua Data (Penuh)', value: 'all'},
                                {label: 'Bagi per 500 Item (Saran Shared Hosting)', value: '500'},
                                {label: 'Bagi per 1.000 Item', value: '1000'}
                            ]" 
                        />
                        <div v-if="printFilters.batch_mode !== 'all'">
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                Urutan Batch
                            </label>
                            <input 
                                type="number" 
                                min="1" 
                                v-model.number="printFilters.batch_num" 
                                class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-sky-500 focus:outline-none"
                                :placeholder="`Batch ke (1 = item 1-${printFilters.batch_mode})`"
                            />
                            <p class="text-[11px] text-gray-500 mt-1">
                                Rentang: item {{ ((printFilters.batch_num || 1) - 1) * parseInt(printFilters.batch_mode) + 1 }} s/d {{ ((printFilters.batch_num || 1)) * parseInt(printFilters.batch_mode) }}
                            </p>
                        </div>
                    </div>

                    <div v-if="printFilters.action !== 'XLSX' && printTemplates.length > 0" class="pt-1">
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                Varian Format Cetak Dokumen
                            </label>
                            <Link 
                                v-if="$can('view-print-templates')"
                                :href="route('admin.print-templates.index', { module: 'stock_opname' })" 
                                class="text-[11px] font-medium text-sky-600 hover:text-sky-700 dark:text-sky-400 flex items-center gap-1 hover:underline"
                            >
                                <Settings2 :size="12" />
                                Atur Format Cetak
                            </Link>
                        </div>
                        <SelectInput 
                            v-model="printFilters.template_id" 
                            :options="printTemplates" 
                        />
                    </div>

                    <div class="pt-1">
                        <SelectInput 
                            label="Metode Output Lembar Kerja" 
                            v-model="printFilters.action" 
                            :options="[
                                {label: 'Buka Preview PDF di Tab Baru (Inline)', value: 'I'},
                                {label: 'Download Langsung File PDF (Attachment)', value: 'D'},
                                {label: 'Export File Excel (.xlsx)', value: 'XLSX'}
                            ]" 
                        />
                        <p class="text-[11px] text-gray-400 mt-1">
                            Pilih format output: <strong>Preview PDF</strong> untuk melihat langsung di browser, <strong>Download PDF</strong> untuk file siap cetak fisik, atau <strong>Export Excel</strong> untuk pengolahan spreadsheet.
                        </p>
                    </div>

                    <div v-if="printFilters.batch_mode === 'all'" class="p-3 bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-lg text-xs text-amber-800 dark:text-amber-300">
                        <p class="font-medium flex items-center gap-1.5">
                            <AlertCircle :size="13" class="shrink-0" />
                            Katalog Besar (> 6.000 SKU):
                        </p>
                        <p class="mt-0.5 text-[11px] leading-relaxed">
                            Sistem telah dioptimalkan dengan <em>Chunked Rendering</em>. Namun jika hosting Anda memiliki batas RAM rendah (128MB) atau ingin membagi tugas ke beberapa staf, opsi <strong>Bagi per 500 Item</strong> atau metode <strong>Download Langsung / Excel</strong> sangat disarankan.
                        </p>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="isPrintModalOpen = false" />
                    <PrimaryButton 
                        :icon="printFilters.action === 'XLSX' ? FileSpreadsheet : DownloadCloud" 
                        :label="printFilters.action === 'XLSX' ? 'Export ke Excel' : 'Generate & Cetak'" 
                        @click="executePrint" 
                        class="!bg-sky-600 hover:!bg-sky-700 !border-sky-600" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- CANCELLATION (VOID) BOTTOM SHEET -->
        <BottomSheet 
            :show="showCancelModal" 
            header="Batalkan Stock Opname (Void)" 
            maxWidth="30rem" 
            @close="showCancelModal = false"
        >
            <form @submit.prevent="executeCancel" class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-red-600 dark:text-red-400">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center shrink-0">
                        <XCircle :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Batalkan Dokumen Opname (Void)?</h4>
                        <p class="text-xs text-gray-500">Nomor dokumen: #{{ selectedOpname?.opname_number }}</p>
                    </div>
                </div>

                <div class="p-3.5 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800/50 rounded-lg text-xs text-red-800 dark:text-red-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertCircle :size="14" class="shrink-0" />
                        Konsekuensi Pembatalan:
                    </p>
                    <p>
                        Tindakan ini akan membatalkan dokumen <strong>#{{ selectedOpname?.opname_number }}</strong>, mengembalikan kuantitas stok fisik gudang, dan melakukan <strong>Reversal Jurnal Akuntansi</strong> otomatis.
                    </p>
                </div>

                <TextareaInput 
                    v-model="cancelForm.cancel_reason" 
                    label="Alasan Pembatalan *" 
                    placeholder="Contoh: Kesalahan fisik lapangan / dokumen ganda..." 
                    :rows="3" 
                    :errorMessage="cancelForm.errors.cancel_reason" 
                    required 
                />

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showCancelModal = false" :disabled="cancelForm.processing" type="button" />
                    <PrimaryButton 
                        type="submit" 
                        label="Ya, Batalkan Dokumen" 
                        :icon="XCircle" 
                        :isLoading="cancelForm.processing" 
                        severity="danger" 
                    />
                </div>
            </form>
        </BottomSheet>

        <!-- REORGANIZE BOTTOM SHEET -->
        <BottomSheet 
            :show="showReorganizeModal" 
            header="Re-organize Nomor Dokumen (Emergency Gap Filler)" 
            maxWidth="30rem" 
            @close="showReorganizeModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-indigo-600 dark:text-indigo-400">
                    <div class="w-10 h-10 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center shrink-0">
                        <RefreshCw :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Rapikan Urutan Nomor Stock Opname?</h4>
                        <p class="text-xs text-gray-500">Menata ulang urutan 0001, 0002... agar tidak ada celah (gap)</p>
                    </div>
                </div>

                <div class="p-3.5 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50 rounded-lg text-xs text-amber-800 dark:text-amber-300 leading-relaxed space-y-1.5">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertCircle :size="14" class="shrink-0" />
                        Perhatian Penggunaan Fitur:
                    </p>
                    <p>
                        Sistem akan mengurutkan seluruh dokumen Stock Opname resmi aktif berdasarkan tanggal opname dan memberikan nomor urut baru secara rapat mulai dari <strong>0001</strong> per cabang dan per bulan.
                    </p>
                    <p class="text-[11px] text-amber-700/80 dark:text-amber-400/80">
                        *Gunakan fitur ini jika terdapat celah/lompatan nomor akibat pembatalan dokumen dan ingin dirapikan kembali.
                    </p>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showReorganizeModal = false" :disabled="isReorganizing" />
                    <PrimaryButton 
                        label="Ya, Rapikan Urutan Sekarang" 
                        class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600" 
                        :icon="RefreshCw"
                        :isLoading="isReorganizing"
                        @click="executeReorganize" 
                    />
                </div>
            </div>
        </BottomSheet>

    </AuthenticatedLayout>
</template>
