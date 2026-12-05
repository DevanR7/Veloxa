<script setup>
import { ref, watch, computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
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
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Column from 'primevue/column';
import { usePermissions } from '@/Admin/Composables/usePermissions';

import { 
    Coins, 
    Search, 
    Plus, 
    Edit, 
    Archive, 
    RotateCcw, 
    Trash2, 
    AlertTriangle, 
    TrendingUp, 
    TrendingDown, 
    Layers, 
    CheckCircle2, 
    XCircle,
    Calendar,
    BookOpen,
    AlertCircle
} from 'lucide-vue-next';

const props = defineProps({
    components: Object,
    accounts: Array,
    filters: Object,
    counts: Object,
});

const { hasPermission } = usePermissions();

// Filter & Tab Management (Rule 4 & 5)
const search = ref(props.filters?.search || '');
const activeTab = ref(props.filters?.tab || 'all');
const isTrash = computed(() => activeTab.value === 'trash');

const tabOptions = computed(() => [
    { label: 'Semua', value: 'all', count: props.counts?.all ?? 0, icon: Layers },
    { label: 'Pendapatan', value: 'earning', count: props.counts?.earning ?? 0, icon: TrendingUp },
    { label: 'Potongan', value: 'deduction', count: props.counts?.deduction ?? 0, icon: TrendingDown },
    { label: 'Arsip', value: 'trash', count: props.counts?.trash ?? 0, icon: Archive },
]);

watch(activeTab, (newVal) => {
    router.get(route('admin.payroll.components.index'), {
        tab: newVal === 'all' ? undefined : newVal,
        search: search.value || undefined,
    }, { preserveState: true });
});

watch(() => props.filters?.tab, (newTab) => {
    activeTab.value = newTab || 'all';
});

watch(search, throttle((value) => {
    router.get(route('admin.payroll.components.index'), { 
        search: value || undefined, 
        tab: activeTab.value === 'all' ? undefined : activeTab.value,
    }, { preserveState: true, replace: true });
}, 300));

const onPageChange = (event) => {
    router.get(route('admin.payroll.components.index'), { 
        ...route().params,
        page: event.page + 1, 
        per_page: event.rows, 
        search: search.value || undefined, 
        tab: activeTab.value === 'all' ? undefined : activeTab.value,
    }, { preserveState: true, preserveScroll: true });
};

// Form Modal State (Create & Edit)
const showFormModal = ref(false);
const isEditing = ref(false);
const editingItem = ref(null);

const form = useForm({
    name: '',
    type: 'earning',
    amount_type: 'fixed',
    default_amount: null,
    formula: '',
    prorate_method: 'working_days',
    effective_date: '',
    is_taxable: true,
    account_id: null,
    is_active: true,
});

const typeOptions = [
    { label: 'Pendapatan (Tunjangan / Earning)', value: 'earning' },
    { label: 'Potongan (Pengurang / Deduction)', value: 'deduction' },
];

const amountTypeOptions = [
    { label: 'Nominal Tetap (Fixed)', value: 'fixed' },
    { label: 'Persentase (%)', value: 'percentage' },
    { label: 'Formula Rumus Dinamis', value: 'formula' },
];

const prorateOptions = [
    { label: 'Berdasarkan Hari Kerja (Working Days)', value: 'working_days' },
    { label: 'Berdasarkan Hari Kalender (Calendar Days)', value: 'calendar_days' },
    { label: 'Kehadiran Aktual Presensi (Actual Attendance)', value: 'actual_attendance' },
    { label: 'Sebulan Penuh / Tanpa Prorata (Full Month)', value: 'full_month' },
];

const accountOptions = computed(() => {
    const opts = [{ label: '-- Tanpa Pemetaan Akun GL Khusus --', value: null }];
    if (props.accounts && props.accounts.length) {
        props.accounts.forEach(acc => {
            opts.push({
                label: `${acc.account_number} - ${acc.account_name} (${acc.account_type})`,
                value: acc.account_id
            });
        });
    }
    return opts;
});

const openCreateModal = () => {
    form.reset();
    form.clearErrors();
    form.name = '';
    form.type = 'earning';
    form.amount_type = 'fixed';
    form.default_amount = null;
    form.formula = '';
    form.prorate_method = 'working_days';
    form.effective_date = null;
    form.is_taxable = true;
    form.account_id = null;
    form.is_active = true;
    isEditing.value = false;
    editingItem.value = null;
    showFormModal.value = true;
};

const openEditModal = (item) => {
    form.clearErrors();
    isEditing.value = true;
    editingItem.value = item;
    form.name = item.name;
    form.type = item.type;
    form.amount_type = item.amount_type;
    form.default_amount = item.default_amount !== null ? Number(item.default_amount) : null;
    form.formula = item.formula || '';
    form.prorate_method = item.prorate_method;
    form.effective_date = item.effective_date ? new Date(item.effective_date) : null;
    form.is_taxable = Boolean(item.is_taxable);
    form.account_id = item.account_id || null;
    form.is_active = Boolean(item.is_active);
    showFormModal.value = true;
};

const toLocalDate = (dateVal) => {
    if (!dateVal) return null;
    if (typeof dateVal === 'string' && dateVal.length === 10) return dateVal;
    const d = new Date(dateVal);
    if (isNaN(d.getTime())) return null;
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

const submitForm = () => {
    form.transform((data) => ({
        ...data,
        effective_date: toLocalDate(data.effective_date),
    }));

    if (isEditing.value) {
        form.put(route('admin.payroll.components.update', editingItem.value.component_id), {
            preserveScroll: true,
            onSuccess: () => {
                showFormModal.value = false;
                form.reset();
            }
        });
    } else {
        form.post(route('admin.payroll.components.store'), {
            preserveScroll: true,
            onSuccess: () => {
                showFormModal.value = false;
                form.reset();
            }
        });
    }
};

// Status Toggle
const togglingId = ref(null);
const toggleStatus = (item) => {
    togglingId.value = item.component_id;
    router.patch(route('admin.payroll.components.toggle-status', item.component_id), {}, {
        preserveScroll: true,
        onFinish: () => {
            togglingId.value = null;
        }
    });
};

// Semantic Confirmation Dialogs (Rule 7)
// 1. Archive Modal
const showArchiveModal = ref(false);
const itemToArchive = ref(null);
const isArchiving = ref(false);

const openArchiveConfirm = (item) => {
    itemToArchive.value = item;
    showArchiveModal.value = true;
};

const confirmArchive = () => {
    if (!itemToArchive.value) return;
    isArchiving.value = true;
    router.delete(route('admin.payroll.components.destroy', itemToArchive.value.component_id), {
        preserveScroll: true,
        onSuccess: () => {
            showArchiveModal.value = false;
            itemToArchive.value = null;
        },
        onFinish: () => {
            isArchiving.value = false;
        }
    });
};

// 2. Restore Modal
const showRestoreModal = ref(false);
const itemToRestore = ref(null);
const isRestoring = ref(false);

const openRestoreConfirm = (item) => {
    itemToRestore.value = item;
    showRestoreModal.value = true;
};

const confirmRestore = () => {
    if (!itemToRestore.value) return;
    isRestoring.value = true;
    router.patch(route('admin.payroll.components.restore', itemToRestore.value.component_id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            showRestoreModal.value = false;
            itemToRestore.value = null;
        },
        onFinish: () => {
            isRestoring.value = false;
        }
    });
};

// 3. Force Delete Modal
const showForceDeleteModal = ref(false);
const itemToForceDelete = ref(null);
const isForceDeleting = ref(false);

const openForceDeleteConfirm = (item) => {
    itemToForceDelete.value = item;
    showForceDeleteModal.value = true;
};

const canForceDelete = computed(() => {
    if (!itemToForceDelete.value) return false;
    const details = itemToForceDelete.value.payroll_details_count || 0;
    const emps = itemToForceDelete.value.employee_payroll_components_count || 0;
    return details === 0 && emps === 0;
});

const confirmForceDelete = () => {
    if (!itemToForceDelete.value || !canForceDelete.value) return;
    isForceDeleting.value = true;
    router.delete(route('admin.payroll.components.force-delete', itemToForceDelete.value.component_id), {
        preserveScroll: true,
        onSuccess: () => {
            showForceDeleteModal.value = false;
            itemToForceDelete.value = null;
        },
        onFinish: () => {
            isForceDeleting.value = false;
        }
    });
};

// Formatters
const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

const getProrateLabel = (method) => {
    switch (method) {
        case 'working_days': return 'Hari Kerja';
        case 'calendar_days': return 'Hari Kalender';
        case 'actual_attendance': return 'Kehadiran Aktual';
        case 'full_month': return 'Sebulan Penuh';
        default: return method;
    }
};
</script>

<template>
    <Head title="Master Komponen Gaji" />

    <AuthenticatedLayout>
        <!-- PageHeader Bersih Sesuai Design.md (Tanpa Tombol Panduan/Help) -->
        <PageHeader 
            title="Master Komponen Gaji" 
            subtitle="Kelola formula tunjangan, potongan gaji, metode prorata, dan integrasi pemetaan akun buku besar (GL)."
        >
            <PrimaryButton 
                v-if="!isTrash && hasPermission('create-payroll')" 
                :icon="Plus" 
                label="Tambah Komponen" 
                @click="openCreateModal" 
            />
        </PageHeader>

        <!-- KPI Summary Cards (Modern Classic ERP Pattern) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <!-- Card 1: Total Komponen -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-md bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0 border border-sky-100 dark:border-sky-900/40">
                    <Layers :size="22" />
                </div>
                <div class="min-w-0">
                    <span class="text-xs text-slate-500 font-medium block truncate">Total Komponen Gaji</span>
                    <span class="text-lg font-bold text-slate-900 dark:text-slate-100 block">
                        {{ counts?.all ?? 0 }} <span class="text-xs font-normal text-slate-400">item</span>
                    </span>
                    <span class="text-[11px] text-slate-400 truncate block">Master Penggajian Aktif</span>
                </div>
            </div>

            <!-- Card 2: Komponen Pendapatan -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-100 dark:border-emerald-900/40">
                    <TrendingUp :size="22" />
                </div>
                <div class="min-w-0">
                    <span class="text-xs text-slate-500 font-medium block truncate">Komponen Pendapatan</span>
                    <span class="text-lg font-bold font-mono text-emerald-600 dark:text-emerald-400 block">
                        {{ counts?.earning ?? 0 }} <span class="text-xs font-normal text-slate-400">item</span>
                    </span>
                    <span class="text-[11px] text-slate-400 truncate block">Gaji Pokok, Tunjangan & Bonus</span>
                </div>
            </div>

            <!-- Card 3: Komponen Potongan -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-md bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0 border border-rose-100 dark:border-rose-900/40">
                    <TrendingDown :size="22" />
                </div>
                <div class="min-w-0">
                    <span class="text-xs text-slate-500 font-medium block truncate">Komponen Potongan</span>
                    <span class="text-lg font-bold font-mono text-rose-600 dark:text-rose-400 block">
                        {{ counts?.deduction ?? 0 }} <span class="text-xs font-normal text-slate-400">item</span>
                    </span>
                    <span class="text-[11px] text-slate-400 truncate block">PPh 21, BPJS & Potongan Lain</span>
                </div>
            </div>

            <!-- Card 4: Komponen Arsip -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-100 dark:border-amber-900/40">
                    <Archive :size="22" />
                </div>
                <div class="min-w-0">
                    <span class="text-xs text-slate-500 font-medium block truncate">Komponen Diarsipkan</span>
                    <span class="text-lg font-bold text-slate-900 dark:text-slate-100 block">
                        {{ counts?.trash ?? 0 }} <span class="text-xs font-normal text-slate-400">item</span>
                    </span>
                    <span class="text-[11px] text-slate-400 truncate block">Dapat Dipulihkan (Trash)</span>
                </div>
            </div>
        </div>

        <!-- Container Utama Modern Classic ERP -->
        <div class="bg-white dark:bg-gray-900 rounded-md shadow-sm border border-gray-150 dark:border-gray-800">
            <!-- Filter Toolbar (Rule 4 & 5: Two-tier layout separated by divider) -->
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 rounded-t-md space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <span class="text-xs text-gray-500 font-medium hidden sm:inline">
                        Total: {{ components.total || 0 }} Komponen Terdaftar
                    </span>
                </div>

                <div class="border-t border-gray-150 dark:border-gray-800 -mx-4"></div>

                <div class="flex items-center justify-between gap-4">
                    <div class="w-full sm:w-80">
                        <TextInput 
                            v-model="search" 
                            :leftIcon="Search" 
                            placeholder="Cari nama komponen, formula, atau akun GL..." 
                        />
                    </div>
                </div>
            </div>

            <!-- Responsive Table (Desktop & Mobile) -->
            <ResponsiveTable :items="components.data">
                <!-- Desktop View -->
                <template #desktop>
                    <DataTable :value="components.data" :paginator="false" dataKey="component_id" hoverableRows>
                        <!-- Kolom Nama Komponen & Pajak -->
                        <Column field="name" header="Nama Komponen">
                            <template #body="{ data }">
                                <div class="flex flex-col py-0.5">
                                    <span class="font-semibold text-slate-900 dark:text-slate-100 text-sm">
                                        {{ data.name }}
                                    </span>
                                    <div class="flex items-center gap-1.5 mt-1">
                                        <span v-if="data.is_taxable" class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800">
                                            Taxable (PPh 21)
                                        </span>
                                        <span v-else class="text-[11px] text-slate-400">
                                            Non-Pajak
                                        </span>
                                        <span v-if="data.effective_date" class="text-[11px] text-slate-400 font-mono">
                                            • Efektif: {{ data.effective_date.substring(0, 10) }}
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Tipe (Earning / Deduction) -->
                        <Column field="type" header="Tipe" style="width: 140px;">
                            <template #body="{ data }">
                                <span v-if="data.type === 'earning'" class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800">
                                    <TrendingUp :size="13" /> Pendapatan
                                </span>
                                <span v-else class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800">
                                    <TrendingDown :size="13" /> Potongan
                                </span>
                            </template>
                        </Column>

                        <!-- Kolom Nilai & Kalkulasi -->
                        <Column header="Nilai & Kalkulasi" style="width: 180px;">
                            <template #body="{ data }">
                                <div class="flex flex-col">
                                    <div v-if="data.amount_type === 'fixed'" class="font-mono font-bold text-sm text-slate-900 dark:text-slate-100">
                                        {{ formatCurrency(data.default_amount) }}
                                    </div>
                                    <div v-else-if="data.amount_type === 'percentage'" class="font-mono font-bold text-sm text-sky-600 dark:text-sky-400">
                                        {{ data.default_amount }}%
                                    </div>
                                    <div v-else-if="data.amount_type === 'formula'" class="font-mono text-xs text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/40 px-2 py-0.5 rounded border border-indigo-200 dark:border-indigo-800 w-fit">
                                        {{ data.formula || 'Formula Khusus' }}
                                    </div>
                                    <span class="text-[11px] text-slate-500 capitalize mt-0.5">
                                        {{ data.amount_type === 'fixed' ? 'Nominal Tetap' : (data.amount_type === 'percentage' ? 'Persentase Gaji' : 'Formula Logika') }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Metode Prorata -->
                        <Column field="prorate_method" header="Metode Prorata" style="width: 150px;">
                            <template #body="{ data }">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                                    {{ getProrateLabel(data.prorate_method) }}
                                </span>
                            </template>
                        </Column>

                        <!-- Kolom Pemetaan Akun GL -->
                        <Column header="Akun Buku Besar (GL)">
                            <template #body="{ data }">
                                <div v-if="data.account" class="flex flex-col">
                                    <span class="font-mono text-xs font-semibold text-slate-800 dark:text-slate-200">
                                        {{ data.account.account_number }}
                                    </span>
                                    <span class="text-xs text-slate-500 truncate max-w-[200px]" :title="data.account.account_name">
                                        {{ data.account.account_name }}
                                    </span>
                                </div>
                                <span v-else class="text-xs text-slate-400 italic">
                                    Default Kas/Bank Payroll
                                </span>
                            </template>
                        </Column>

                        <!-- Kolom Status -->
                        <Column field="is_active" header="Status" style="width: 120px;">
                            <template #body="{ data }">
                                <div v-if="isTrash">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800">
                                        Diarsipkan
                                    </span>
                                </div>
                                <div v-else>
                                    <button 
                                        v-if="hasPermission('edit-payroll')"
                                        @click="toggleStatus(data)"
                                        :disabled="togglingId === data.component_id"
                                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-xs font-semibold transition-colors duration-150 border cursor-pointer"
                                        :class="data.is_active 
                                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800' 
                                            : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'"
                                        :title="'Klik untuk ' + (data.is_active ? 'menonaktifkan' : 'mengaktifkan')"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full" :class="data.is_active ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                                        {{ data.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                    <span v-else class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-xs font-semibold border"
                                        :class="data.is_active 
                                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200' 
                                            : 'bg-slate-100 text-slate-600 border-slate-200'"
                                    >
                                        {{ data.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Aksi -->
                        <Column header="Aksi" style="width: 100px; text-align: right;" headerClass="text-right">
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1">
                                    <!-- Mode Aktif -->
                                    <template v-if="!isTrash">
                                        <TableActionButton 
                                            v-if="hasPermission('edit-payroll')"
                                            :icon="Edit" 
                                            title="Ubah Komponen" 
                                            severity="secondary"
                                            @click="openEditModal(data)" 
                                        />
                                        <TableActionButton 
                                            v-if="hasPermission('delete-payroll')"
                                            :icon="Archive" 
                                            title="Arsipkan" 
                                            severity="warn" 
                                            @click="openArchiveConfirm(data)" 
                                        />
                                    </template>

                                    <!-- Mode Sampah / Arsip -->
                                    <template v-else>
                                        <TableActionButton 
                                            v-if="hasPermission('delete-payroll')"
                                            :icon="RotateCcw" 
                                            title="Pulihkan dari Arsip" 
                                            severity="success" 
                                            @click="openRestoreConfirm(data)" 
                                        />
                                        <TableActionButton 
                                            v-if="hasPermission('delete-payroll')"
                                            :icon="Trash2" 
                                            title="Hapus Permanen" 
                                            severity="danger" 
                                            @click="openForceDeleteConfirm(data)" 
                                        />
                                    </template>
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <!-- Mobile View -->
                <template #mobile="{ item }">
                    <div class="p-4 space-y-3 bg-white dark:bg-gray-900 border-b border-gray-100 dark:border-gray-800">
                        <!-- Baris Atas: Nama & Tipe -->
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex flex-col">
                                <span class="font-bold text-slate-900 dark:text-slate-100 text-sm">
                                    {{ item.name }}
                                </span>
                                <div class="flex items-center gap-1.5 mt-1">
                                    <span v-if="item.is_taxable" class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                        Taxable
                                    </span>
                                    <span v-if="item.effective_date" class="text-[11px] text-slate-400 font-mono">
                                        {{ item.effective_date.substring(0, 10) }}
                                    </span>
                                </div>
                            </div>
                            <span v-if="item.type === 'earning'" class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <TrendingUp :size="12" /> Pendapatan
                            </span>
                            <span v-else class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                <TrendingDown :size="12" /> Potongan
                            </span>
                        </div>

                        <!-- Baris Nilai & Metode -->
                        <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50 dark:bg-slate-800/40 p-2.5 rounded-md border border-slate-150 dark:border-slate-800">
                            <div>
                                <span class="text-slate-400 block text-[10px] uppercase font-bold">Nilai Default</span>
                                <span v-if="item.amount_type === 'fixed'" class="font-mono font-bold text-slate-800 dark:text-slate-200">
                                    {{ formatCurrency(item.default_amount) }}
                                </span>
                                <span v-else-if="item.amount_type === 'percentage'" class="font-mono font-bold text-sky-600">
                                    {{ item.default_amount }}%
                                </span>
                                <span v-else class="font-mono text-[11px] text-indigo-600">
                                    {{ item.formula }}
                                </span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[10px] uppercase font-bold">Prorata</span>
                                <span class="text-slate-700 dark:text-slate-300 font-medium">
                                    {{ getProrateLabel(item.prorate_method) }}
                                </span>
                            </div>
                        </div>

                        <!-- Baris Akun GL -->
                        <div class="text-xs flex items-center gap-1.5 text-slate-500">
                            <BookOpen :size="13" class="shrink-0 text-slate-400" />
                            <span v-if="item.account" class="truncate font-mono">
                                {{ item.account.account_number }} - {{ item.account.account_name }}
                            </span>
                            <span v-else class="italic text-slate-400">
                                Akun Default Payroll
                            </span>
                        </div>

                        <!-- Baris Bawah: Status & Aksi -->
                        <div class="flex items-center justify-between pt-2 border-t border-gray-100 dark:border-gray-800">
                            <div v-if="isTrash">
                                <span class="px-2 py-0.5 rounded text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                    Diarsipkan
                                </span>
                            </div>
                            <div v-else>
                                <button 
                                    v-if="hasPermission('edit-payroll')"
                                    @click="toggleStatus(item)"
                                    :disabled="togglingId === item.component_id"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded text-xs font-semibold border"
                                    :class="item.is_active 
                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200' 
                                        : 'bg-slate-100 text-slate-600 border-slate-200'"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full" :class="item.is_active ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                                    {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                                <span v-else class="text-xs font-semibold px-2 py-0.5 rounded border"
                                    :class="item.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'"
                                >
                                    {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>

                            <div class="flex items-center gap-1">
                                <template v-if="!isTrash">
                                    <TableActionButton 
                                        v-if="hasPermission('edit-payroll')"
                                        :icon="Edit" 
                                        title="Ubah" 
                                        @click="openEditModal(item)" 
                                    />
                                    <TableActionButton 
                                        v-if="hasPermission('delete-payroll')"
                                        :icon="Archive" 
                                        title="Arsipkan" 
                                        variant="warning" 
                                        @click="openArchiveConfirm(item)" 
                                    />
                                </template>
                                <template v-else>
                                    <TableActionButton 
                                        v-if="hasPermission('delete-payroll')"
                                        :icon="RotateCcw" 
                                        title="Pulihkan" 
                                        variant="success" 
                                        @click="openRestoreConfirm(item)" 
                                    />
                                    <TableActionButton 
                                        v-if="hasPermission('delete-payroll')"
                                        :icon="Trash2" 
                                        title="Hapus Permanen" 
                                        variant="danger" 
                                        @click="openForceDeleteConfirm(item)" 
                                    />
                                </template>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Empty State -->
                <template #empty>
                    <div class="p-12 text-center">
                        <div class="w-12 h-12 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mx-auto mb-3">
                            <Coins :size="24" />
                        </div>
                        <h4 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Tidak ada komponen gaji</h4>
                        <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                            {{ isTrash ? 'Tidak ada komponen yang sedang diarsipkan.' : 'Belum ada data komponen gaji yang sesuai dengan kriteria filter.' }}
                        </p>
                        <div class="mt-4" v-if="!isTrash && hasPermission('create-payroll')">
                            <PrimaryButton :icon="Plus" label="Tambah Komponen Pertama" @click="openCreateModal" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <!-- Paginator -->
            <DataTablePaginator 
                :rows="components.per_page" 
                :totalRecords="components.total" 
                :first="(components.current_page - 1) * components.per_page" 
                @page="onPageChange" 
            />
        </div>

        <!-- ========================================================================= -->
        <!-- FORM MODAL (CREATE & EDIT) MENGGUNAKAN BOTTOMSHEET RESPONSIVE             -->
        <!-- ========================================================================= -->
        <BottomSheet 
            :show="showFormModal" 
            @close="showFormModal = false" 
            :title="isEditing ? 'Ubah Komponen Gaji' : 'Tambah Komponen Gaji Baru'"
            maxWidth="40rem"
        >
            <form @submit.prevent="submitForm" class="space-y-4 text-left">
                <!-- Nama Komponen -->
                <TextInput 
                    v-model="form.name" 
                    label="Nama Komponen Gaji" 
                    placeholder="Contoh: Tunjangan Transportasi, BPJS Ketenagakerjaan" 
                    :errorMessage="form.errors.name" 
                    required 
                />

                <!-- Grid Tipe & Tipe Nilai -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <SelectInput 
                        v-model="form.type" 
                        label="Tipe Komponen" 
                        :options="typeOptions" 
                        :errorMessage="form.errors.type" 
                        required 
                    />

                    <SelectInput 
                        v-model="form.amount_type" 
                        label="Tipe Nilai Perhitungan" 
                        :options="amountTypeOptions" 
                        :errorMessage="form.errors.amount_type" 
                        required 
                    />
                </div>

                <!-- Input Nilai Kondisional -->
                <div v-if="form.amount_type === 'fixed'">
                    <CurrencyInput 
                        v-model="form.default_amount" 
                        label="Nominal Default (Rp)" 
                        placeholder="0" 
                        :errorMessage="form.errors.default_amount" 
                    />
                </div>

                <div v-else-if="form.amount_type === 'percentage'">
                    <TextInput 
                        v-model="form.default_amount" 
                        type="number" 
                        step="0.01" 
                        label="Persentase Default (%)" 
                        placeholder="Contoh: 5" 
                        :errorMessage="form.errors.default_amount" 
                    />
                </div>

                <div v-else-if="form.amount_type === 'formula'">
                    <TextInput 
                        v-model="form.formula" 
                        label="Formula Rumus Matematika" 
                        placeholder="Contoh: basic_salary * 0.05" 
                        :errorMessage="form.errors.formula" 
                    />
                    <p class="text-[11px] text-slate-500 mt-1">
                        Variabel dasar yang didukung: <code class="bg-slate-100 dark:bg-slate-800 px-1 py-0.5 rounded font-mono">basic_salary</code>, <code class="bg-slate-100 dark:bg-slate-800 px-1 py-0.5 rounded font-mono">overtime_total</code>.
                    </p>
                </div>

                <!-- Metode Prorata -->
                <SelectInput 
                    v-model="form.prorate_method" 
                    label="Metode Prorata Masuk/Keluar" 
                    :options="prorateOptions" 
                    :errorMessage="form.errors.prorate_method" 
                    required 
                />

                <!-- Pemetaan Akun GL -->
                <SelectInput 
                    v-model="form.account_id" 
                    label="Pemetaan Akun Buku Besar (GL)" 
                    :options="accountOptions" 
                    :errorMessage="form.errors.account_id" 
                />

                <!-- Tanggal Efektif -->
                <DateInput 
                    v-model="form.effective_date" 
                    label="Tanggal Efektif Berlaku (Opsional)" 
                    placeholder="Pilih tanggal efektif..."
                    :errorMessage="form.errors.effective_date" 
                />

                <!-- Checkbox Opsi Tambahan -->
                <div class="pt-2 border-t border-gray-100 dark:border-gray-800 space-y-2">
                    <label class="flex items-center gap-2.5 cursor-pointer">
                        <input 
                            type="checkbox" 
                            v-model="form.is_taxable" 
                            class="rounded border-gray-300 text-skybrand-600 focus:ring-skybrand-500 dark:border-gray-700 dark:bg-gray-800" 
                        />
                        <span class="text-xs font-medium text-slate-700 dark:text-slate-300">
                            Dikenakan Pajak Penghasilan (Taxable PPh 21)
                        </span>
                    </label>

                    <label class="flex items-center gap-2.5 cursor-pointer" v-if="isEditing">
                        <input 
                            type="checkbox" 
                            v-model="form.is_active" 
                            class="rounded border-gray-300 text-skybrand-600 focus:ring-skybrand-500 dark:border-gray-700 dark:bg-gray-800" 
                        />
                        <span class="text-xs font-medium text-slate-700 dark:text-slate-300">
                            Status Aktif (Tersedia untuk kalkulasi payroll)
                        </span>
                    </label>
                </div>

                <!-- Footer Form -->
                <div class="pt-4 flex items-center justify-end gap-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton type="button" @click="showFormModal = false">
                        Batal
                    </SecondaryButton>
                    <PrimaryButton type="submit" :loading="form.processing">
                        {{ isEditing ? 'Perbarui Komponen' : 'Simpan Komponen' }}
                    </PrimaryButton>
                </div>
            </form>
        </BottomSheet>

        <!-- ========================================================================= -->
        <!-- DIALOG KONFIRMASI SEMANTIK (RULE 7)                                       -->
        <!-- ========================================================================= -->

        <!-- 1. Arsipkan (🟠 Warning) -->
        <BottomSheet 
            :show="showArchiveModal" 
            @close="showArchiveModal = false" 
            title="Konfirmasi Pengarsipan" 
            maxWidth="28rem"
        >
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-amber-100 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                        <Archive :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">Arsipkan Komponen Gaji?</h4>
                        <p class="text-xs text-slate-500">Data akan disembunyikan dari daftar komponen aktif.</p>
                    </div>
                </div>

                <div class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed bg-amber-50/60 dark:bg-amber-950/20 p-3 rounded-md border border-amber-200/60 dark:border-amber-900/40">
                    Komponen <strong>{{ itemToArchive?.name }}</strong> akan dipindahkan ke tab arsip dan tidak akan otomatis diterapkan saat proses generate payroll berikutnya.
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton @click="showArchiveModal = false">
                        Batal
                    </SecondaryButton>
                    <PrimaryButton 
                        @click="confirmArchive" 
                        :loading="isArchiving" 
                        class="!bg-amber-600 hover:!bg-amber-700 !border-amber-600"
                    >
                        Ya, Arsipkan
                    </PrimaryButton>
                </div>
            </div>
        </BottomSheet>

        <!-- 2. Pulihkan (🟢 Success) -->
        <BottomSheet 
            :show="showRestoreModal" 
            @close="showRestoreModal = false" 
            title="Konfirmasi Pemulihan" 
            maxWidth="28rem"
        >
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <RotateCcw :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">Pulihkan Komponen Gaji?</h4>
                        <p class="text-xs text-slate-500">Komponen akan dikembalikan ke daftar aktif.</p>
                    </div>
                </div>

                <div class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed bg-emerald-50/60 dark:bg-emerald-950/20 p-3 rounded-md border border-emerald-200/60 dark:border-emerald-900/40">
                    Komponen <strong>{{ itemToRestore?.name }}</strong> akan dipulihkan dari arsip dan dapat dikonfigurasi kembali untuk karyawan.
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton @click="showRestoreModal = false">
                        Batal
                    </SecondaryButton>
                    <PrimaryButton 
                        @click="confirmRestore" 
                        :loading="isRestoring" 
                        class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600"
                    >
                        Ya, Pulihkan
                    </PrimaryButton>
                </div>
            </div>
        </BottomSheet>

        <!-- 3. Hapus Permanen (🔴 Danger) -->
        <BottomSheet 
            :show="showForceDeleteModal" 
            @close="showForceDeleteModal = false" 
            title="Hapus Permanen Komponen" 
            maxWidth="30rem"
        >
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">Hapus Permanen Komponen?</h4>
                        <p class="text-xs text-slate-500">Tindakan ini permanen dan tidak dapat dibatalkan.</p>
                    </div>
                </div>

                <div v-if="!canForceDelete" class="text-xs text-red-700 dark:text-red-300 bg-red-50 dark:bg-red-950/30 p-3 rounded-md border border-red-200 dark:border-red-800 space-y-1">
                    <div class="flex items-center gap-1.5 font-bold">
                        <AlertTriangle :size="14" /> Komponen Tidak Dapat Dihapus Permanen
                    </div>
                    <p>
                        Komponen <strong>{{ itemToForceDelete?.name }}</strong> telah tercatat pada riwayat slip gaji historis atau penugasan komponen karyawan. Demi integritas audit trail akuntansi, komponen hanya boleh diarsipkan.
                    </p>
                </div>

                <div v-else class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed bg-red-50/50 dark:bg-red-950/20 p-3 rounded-md border border-red-200/50 dark:border-red-900/30">
                    Anda yakin ingin menghapus komponen <strong>{{ itemToForceDelete?.name }}</strong> secara permanen dari basis data? Seluruh konfigurasi komponen ini akan dimusnahkan.
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton @click="showForceDeleteModal = false">
                        Batal
                    </SecondaryButton>
                    <PrimaryButton 
                        v-if="canForceDelete"
                        @click="confirmForceDelete" 
                        :loading="isForceDeleting" 
                        class="!bg-red-600 hover:!bg-red-700 !border-red-600"
                    >
                        Ya, Hapus Permanen
                    </PrimaryButton>
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>

