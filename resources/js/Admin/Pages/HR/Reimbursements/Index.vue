<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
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
import MonthInput from '@/Components/Form/MonthInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Badge from '@/Components/Badge.vue';
import Column from 'primevue/column';
import { usePermissions } from '@/Admin/Composables/usePermissions';

import { 
    CreditCard, 
    Plus, 
    Search, 
    CalendarDays, 
    FileText, 
    Clock, 
    CheckCircle2, 
    HandCoins, 
    XCircle, 
    AlertCircle, 
    Trash2, 
    Edit, 
    Eye,
    Receipt,
    Building2,
    DollarSign,
    Layers,
    RotateCcw
} from 'lucide-vue-next';

const props = defineProps({
    reimbursements: {
        type: Object,
        required: true
    },
    filters: {
        type: Object,
        default: () => ({ tab: 'all', search: '', month: '', expense_account_id: '' })
    },
    tabCounts: {
        type: Object,
        default: () => ({ all: 0, draft: 0, pending: 0, approved: 0, paid: 0, rejected: 0, void: 0 })
    },
    kpis: {
        type: Object,
        default: () => ({
            total_claims: { count: 0, amount: 0 },
            pending_approval: { count: 0, amount: 0 },
            approved_ready: { count: 0, amount: 0 },
            paid: { count: 0, amount: 0 }
        })
    },
    expenseAccounts: {
        type: Array,
        default: () => []
    }
});

const { hasPermission } = usePermissions();

// Filters State
const activeTab = ref(props.filters.tab || 'all');
const search = ref(props.filters.search || '');
const currentMonth = ref(props.filters.month || new Date().toISOString().substring(0, 7));
const selectedExpenseAccount = ref(props.filters.expense_account_id || '');

// Delete Modal State
const showDeleteModal = ref(false);
const reimbursementToDelete = ref(null);
const isDeleting = ref(false);

// Formatters
const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
    });
};

const getStatusBadge = (status) => {
    const badges = {
        'draft': { variant: 'secondary', label: 'Draf' },
        'submitted': { variant: 'warning', label: 'Diajukan' },
        'pending_approval': { variant: 'warning', label: 'Menunggu Approval' },
        'approved': { variant: 'primary', label: 'Disetujui' },
        'paid': { variant: 'success', label: 'Terbayar' },
        'rejected': { variant: 'danger', label: 'Ditolak' },
        'void': { variant: 'danger', label: 'Dibatalkan (Void)' },
    };
    return badges[status] || { variant: 'secondary', label: status };
};

// Tab Options (Using count for TabSwitcher numbering badge & icons)
const tabOptions = computed(() => [
    { label: 'Semua', value: 'all', count: props.tabCounts?.all || 0, icon: Receipt },
    { label: 'Menunggu Approval', value: 'pending', count: props.tabCounts?.pending || 0, icon: Clock, pulse: (props.tabCounts?.pending || 0) > 0, badgeColor: 'bg-amber-600 text-white' },
    { label: 'Disetujui', value: 'approved', count: props.tabCounts?.approved || 0, icon: CheckCircle2, badgeColor: 'bg-indigo-600 text-white' },
    { label: 'Terbayar', value: 'paid', count: props.tabCounts?.paid || 0, icon: HandCoins, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Draf', value: 'draft', count: props.tabCounts?.draft || 0, icon: FileText, badgeColor: 'bg-slate-600 text-white' },
    { label: 'Ditolak', value: 'rejected', count: props.tabCounts?.rejected || 0, icon: XCircle, badgeColor: 'bg-rose-600 text-white' },
    { label: 'Void', value: 'void', count: props.tabCounts?.void || 0, icon: AlertCircle, badgeColor: 'bg-rose-600 text-white' },
]);

const expenseAccountOptions = computed(() => {
    return [
        { label: 'Semua Akun Beban', value: '' },
        ...props.expenseAccounts.map(acc => ({
            label: `${acc.account_number} - ${acc.account_name}`,
            value: acc.account_id
        }))
    ];
});

// Pagination Handler
const onPageChange = (event) => {
    router.get(route('admin.reimbursements.index'), {
        ...route().params,
        page: event.page + 1,
        per_page: event.rows,
        tab: activeTab.value,
        search: search.value || undefined,
        month: currentMonth.value || undefined,
        expense_account_id: selectedExpenseAccount.value || undefined
    }, { preserveState: true, preserveScroll: true });
};

// Navigation Handler
const triggerFilter = throttle(() => {
    router.get(route('admin.reimbursements.index'), {
        tab: activeTab.value,
        search: search.value,
        month: currentMonth.value || undefined,
        expense_account_id: selectedExpenseAccount.value
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true
    });
}, 300);

watch([activeTab, currentMonth, selectedExpenseAccount], () => {
    triggerFilter();
});

watch(search, () => {
    triggerFilter();
});

const defaultMonth = new Date().toISOString().substring(0, 7);

const hasActiveFilters = computed(() => {
    return Boolean(
        search.value ||
        selectedExpenseAccount.value ||
        activeTab.value !== 'all' ||
        (currentMonth.value && currentMonth.value !== defaultMonth)
    );
});

const resetFilters = () => {
    search.value = '';
    selectedExpenseAccount.value = '';
    activeTab.value = 'all';
    currentMonth.value = defaultMonth;
};

// Delete Actions
const confirmDelete = (reim) => {
    reimbursementToDelete.value = reim;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    if (!reimbursementToDelete.value) return;
    isDeleting.value = true;

    router.delete(route('admin.reimbursements.destroy', reimbursementToDelete.value.reimbursement_id), {
        onSuccess: () => {
            showDeleteModal.value = false;
            reimbursementToDelete.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        }
    });
};
</script>

<template>
    <Head title="Klaim Reimbursement Pegawai" />

    <AuthenticatedLayout>
        <!-- PageHeader Modern Classic ERP: Action in default slot, no #actions template, no help button -->
        <PageHeader 
            title="Klaim Reimbursement" 
            subtitle="Kelola pengajuan biaya operasional, alur persetujuan, dan pencairan klaim pegawai"
        >
            <PrimaryButton 
                v-if="hasPermission('create-reimbursements')"
                @click="router.visit(route('admin.reimbursements.create'))"
                :icon="Plus"
                label="Buat Reimbursement"
            />
        </PageHeader>

        <!-- 4 Metric KPI Summary Cards (design.md Poin 10) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
            <!-- Card 1: Total Klaim Periode -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider block">Total Klaim Bulan Ini</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-gray-900 dark:text-white">{{ formatCurrency(kpis.total_claims.amount) }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-xs text-gray-500">
                        <span class="font-semibold text-gray-700 dark:text-gray-300 font-mono">{{ kpis.total_claims.count }}</span>
                        <span>dokumen klaim</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <Receipt :size="20" />
                </div>
            </div>

            <!-- Card 2: Menunggu Approval -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-[11px] font-semibold text-amber-600 dark:text-amber-400 uppercase tracking-wider block">Menunggu Approval</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-amber-600 dark:text-amber-400">{{ formatCurrency(kpis.pending_approval.amount) }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-xs text-amber-600 dark:text-amber-400 font-medium">
                        <span class="font-bold font-mono">{{ kpis.pending_approval.count }}</span>
                        <span>klaim perlu tindakan</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <Clock :size="20" />
                </div>
            </div>

            <!-- Card 3: Disetujui & Siap Bayar -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-[11px] font-semibold text-sky-600 dark:text-sky-400 uppercase tracking-wider block">Siap Dibayar (Approved)</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-sky-600 dark:text-sky-400">{{ formatCurrency(kpis.approved_ready.amount) }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-xs text-sky-600 dark:text-sky-400 font-medium">
                        <span class="font-bold font-mono">{{ kpis.approved_ready.count }}</span>
                        <span>dokumen siap cair</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-sky-50 dark:bg-sky-900/30 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                    <CheckCircle2 :size="20" />
                </div>
            </div>

            <!-- Card 4: Terbayar -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider block">Klaim Terbayar (Lunas)</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ formatCurrency(kpis.paid.amount) }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-xs text-emerald-600 dark:text-emerald-400 font-medium">
                        <span class="font-bold font-mono">{{ kpis.paid.count }}</span>
                        <span>telah ditransfer</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <HandCoins :size="20" />
                </div>
            </div>
        </div>

        <!-- Jendolan Folder Tab: Indikator Data (Melandai di Kiri, Rata Kanan - design.md Poin 8) -->
        <FolderTabCounter 
            :current="reimbursements.data?.length || 0" 
            :total="reimbursements.total || 0" 
            label="Klaim Reimbursement" 
        />

        <!-- Container Utama Modern Classic ERP (Sudut Kanan Atas Siku-siku) -->
        <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none border border-gray-200/90 dark:border-gray-800 shadow-2xs relative">
            <!-- Filter Toolbar (Rule 4: Two-tier layout separated by divider) -->
            <div class="bg-gray-50/50 dark:bg-gray-800/30 rounded-tl-md">
                <!-- Baris 1: TabSwitcher & Period Selector with Month Stepper -->
                <div class="p-4 flex flex-wrap items-center justify-between gap-3">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    
                    <div class="w-full sm:w-auto">
                        <MonthInput 
                            v-model="currentMonth" 
                            :withStepper="true" 
                            class="!w-full sm:!w-64"
                        />
                    </div>
                </div>

                <div class="border-t border-gray-200 dark:border-gray-800"></div>

                <!-- Baris 2: Search Input, Filter Akun Beban & Reset Filter -->
                <div class="p-4 flex flex-col sm:flex-row gap-3 items-center justify-between">
                    <div class="w-full sm:w-80">
                        <TextInput 
                            v-model="search" 
                            :leftIcon="Search" 
                            placeholder="Cari no. klaim, pegawai, keterangan..." 
                        />
                    </div>

                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <div class="w-full sm:w-64" v-if="expenseAccounts.length > 0">
                            <SelectInput 
                                v-model="selectedExpenseAccount" 
                                :options="expenseAccountOptions" 
                                placeholder="Semua Akun Beban" 
                                :filter="true" 
                            />
                        </div>

                        <SecondaryButton 
                            v-if="hasActiveFilters"
                            @click="resetFilters"
                            :icon="RotateCcw"
                            label="Reset"
                            title="Reset Semua Filter"
                            class="!text-xs shrink-0"
                        />
                    </div>
                </div>
            </div>

            <!-- Responsive Table (Desktop & Mobile) -->
            <ResponsiveTable :items="reimbursements.data">
                <!-- Desktop View: PrimeVue DataTable with hoverableRows and standard row padding -->
                <template #desktop>
                    <DataTable :value="reimbursements.data" dataKey="reimbursement_id" :paginator="false" hoverableRows>
                        <!-- Kolom No. Dokumen & Tanggal -->
                        <Column header="No. Dokumen & Tanggal" style="width: 220px;">
                            <template #body="{ data }">
                                <div class="flex flex-col py-0.5">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <Link 
                                            :href="route('admin.reimbursements.show', data.reimbursement_id)"
                                            class="font-mono font-bold text-xs text-primary hover:underline"
                                        >
                                            {{ data.reimbursement_number }}
                                        </Link>
                                        <span 
                                            v-if="data.reimbursement_number?.startsWith('DRAFT-')"
                                            class="px-1.5 py-0.2 text-[9px] font-semibold rounded bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300 uppercase"
                                        >
                                            Draft
                                        </span>
                                    </div>
                                    <span class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-1">
                                        <CalendarDays :size="12" class="text-slate-400" />
                                        {{ formatDate(data.date) }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Pegawai -->
                        <Column header="Pegawai Pengaju">
                            <template #body="{ data }">
                                <div class="flex flex-col py-0.5">
                                    <span class="font-semibold text-slate-900 dark:text-slate-100 text-sm">
                                        {{ data.employee?.first_name }} {{ data.employee?.last_name || '' }}
                                    </span>
                                    <span class="text-xs text-slate-500 font-mono mt-0.5">
                                        {{ data.employee?.employee_code || '-' }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Akun Beban -->
                        <Column header="Akun Beban (COA)">
                            <template #body="{ data }">
                                <div class="flex flex-col py-0.5">
                                    <span class="text-xs font-semibold text-slate-800 dark:text-slate-200">
                                        {{ data.expense_account?.account_name || '-' }}
                                    </span>
                                    <span class="text-[11px] font-mono text-slate-500">
                                        {{ data.expense_account?.account_number }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Keterangan -->
                        <Column header="Keterangan">
                            <template #body="{ data }">
                                <span class="text-xs text-slate-600 dark:text-slate-400 truncate max-w-xs block" :title="data.description">
                                    {{ data.description }}
                                </span>
                            </template>
                        </Column>

                        <!-- Kolom Nominal -->
                        <Column header="Nominal Klaim" style="width: 160px;">
                            <template #body="{ data }">
                                <span class="font-mono font-bold text-sm text-slate-900 dark:text-slate-100">
                                    {{ formatCurrency(data.amount) }}
                                </span>
                            </template>
                        </Column>

                        <!-- Kolom Status -->
                        <Column header="Status" style="width: 150px;">
                            <template #body="{ data }">
                                <Badge :variant="getStatusBadge(data.status).variant" class="uppercase text-[10px] tracking-wider font-semibold">
                                    {{ getStatusBadge(data.status).label }}
                                </Badge>
                            </template>
                        </Column>

                        <!-- Kolom Aksi (TableActionButton) -->
                        <Column header="Aksi" style="width: 120px;" headerClass="text-right" bodyClass="text-right">
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5">
                                    <TableActionButton 
                                        :icon="Eye" 
                                        :href="route('admin.reimbursements.show', data.reimbursement_id)" 
                                        title="Lihat Detail" 
                                        severity="info" 
                                    />
                                    <TableActionButton 
                                        v-if="['draft', 'rejected'].includes(data.status) && hasPermission('edit-reimbursements')" 
                                        :icon="Edit" 
                                        :href="route('admin.reimbursements.edit', data.reimbursement_id)" 
                                        title="Edit Draf" 
                                        severity="secondary" 
                                    />
                                    <TableActionButton 
                                        v-if="data.status === 'draft' && hasPermission('delete-reimbursements')" 
                                        :icon="Trash2" 
                                        @click="confirmDelete(data)" 
                                        title="Hapus Draf" 
                                        severity="danger" 
                                    />
                                </div>
                            </template>
                        </Column>

                        <template #empty>
                            <div class="text-center py-12">
                                <Receipt class="mx-auto h-12 w-12 text-slate-300 dark:text-slate-600 mb-3" />
                                <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-200">Tidak ada data reimbursement</h3>
                                <p class="text-xs text-slate-500 mt-1">Belum ada pengajuan klaim biaya untuk kriteria filter ini.</p>
                            </div>
                        </template>
                    </DataTable>
                </template>

                <!-- Mobile View: Thumb Zone Card Cards -->
                <template #mobile>
                    <div class="divide-y divide-gray-200 dark:divide-gray-700">
                        <div 
                            v-for="item in reimbursements.data" 
                            :key="item.reimbursement_id"
                            class="p-4 space-y-3 hover:bg-slate-50 dark:hover:bg-gray-900/40 transition"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <Link 
                                            :href="route('admin.reimbursements.show', item.reimbursement_id)"
                                            class="font-mono font-bold text-xs text-primary hover:underline"
                                        >
                                            {{ item.reimbursement_number }}
                                        </Link>
                                        <span 
                                            v-if="item.reimbursement_number?.startsWith('DRAFT-')"
                                            class="px-1.5 py-0.2 text-[9px] font-semibold rounded bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300 uppercase"
                                        >
                                            Draft
                                        </span>
                                    </div>
                                    <p class="text-sm font-semibold text-slate-900 dark:text-slate-100 mt-0.5">
                                        {{ item.employee?.first_name }} {{ item.employee?.last_name || '' }}
                                    </p>
                                    <p class="text-xs text-slate-500 font-mono">{{ item.employee?.employee_code }}</p>
                                </div>
                                <Badge :variant="getStatusBadge(item.status).variant" class="uppercase text-[10px]">
                                    {{ getStatusBadge(item.status).label }}
                                </Badge>
                            </div>

                            <p class="text-xs text-slate-600 dark:text-slate-300 line-clamp-2 bg-slate-50 dark:bg-gray-800/50 p-2 rounded border border-gray-150 dark:border-gray-800">
                                {{ item.description }}
                            </p>

                            <div class="flex items-center justify-between text-xs pt-1">
                                <span class="text-slate-500">Tanggal: {{ formatDate(item.date) }}</span>
                                <span class="font-mono font-bold text-sm text-slate-900 dark:text-slate-100">
                                    {{ formatCurrency(item.amount) }}
                                </span>
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                                <SecondaryButton 
                                    :icon="Eye" 
                                    label="Detail" 
                                    :href="route('admin.reimbursements.show', item.reimbursement_id)" 
                                    class="!text-xs" 
                                    severity="info" 
                                />
                                <SecondaryButton 
                                    v-if="['draft', 'rejected'].includes(item.status) && hasPermission('edit-reimbursements')" 
                                    :icon="Edit" 
                                    label="Edit" 
                                    :href="route('admin.reimbursements.edit', item.reimbursement_id)" 
                                    class="!text-xs" 
                                    severity="secondary" 
                                />
                                <SecondaryButton 
                                    v-if="item.status === 'draft' && hasPermission('delete-reimbursements')" 
                                    :icon="Trash2" 
                                    label="Hapus" 
                                    @click="confirmDelete(item)" 
                                    class="!text-xs" 
                                    severity="danger" 
                                />
                            </div>
                        </div>

                        <div v-if="reimbursements.data.length === 0" class="text-center py-10 text-slate-500 text-xs">
                            Tidak ada data reimbursement yang ditemukan.
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <!-- Bottom Pagination (Standard TDS) -->
            <DataTablePaginator 
                :totalRecords="reimbursements.total || 0" 
                :rows="reimbursements.per_page || 10" 
                :first="((reimbursements.current_page || 1) - 1) * (reimbursements.per_page || 10)" 
                @page="onPageChange" 
            />
        </div>

        <!-- Semantic Modal: Hapus Draf (🔴 Danger Modal - Rule 7) -->
        <BottomSheet 
            v-model:visible="showDeleteModal" 
            title="Hapus Draf Reimbursement"
            maxWidth="28rem"
        >
            <div class="p-4 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-950/50 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0 mt-0.5">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">
                            Hapus Dokumen Draf?
                        </h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            Tindakan ini permanen dan berkas draf tidak dapat dipulihkan kembali.
                        </p>
                    </div>
                </div>

                <div class="p-3 bg-gray-50 dark:bg-gray-800/60 rounded-md border border-gray-200 dark:border-gray-700 text-xs space-y-1">
                    <div class="flex justify-between">
                        <span class="text-gray-500">No. Draf:</span>
                        <span class="font-mono font-bold text-gray-900 dark:text-white">{{ reimbursementToDelete?.reimbursement_number }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Nominal:</span>
                        <span class="font-mono font-bold text-gray-900 dark:text-white">{{ formatCurrency(reimbursementToDelete?.amount) }}</span>
                    </div>
                    <div class="flex justify-between" v-if="reimbursementToDelete?.employee">
                        <span class="text-gray-500">Pegawai:</span>
                        <span class="font-medium text-gray-700 dark:text-gray-300">{{ reimbursementToDelete.employee?.first_name }} {{ reimbursementToDelete.employee?.last_name || '' }}</span>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton 
                        label="Batal" 
                        @click="showDeleteModal = false" 
                        :disabled="isDeleting" 
                    />
                    <PrimaryButton 
                        label="Ya, Hapus Draf" 
                        :icon="Trash2" 
                        severity="danger" 
                        @click="executeDelete" 
                        :isLoading="isDeleting" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>

