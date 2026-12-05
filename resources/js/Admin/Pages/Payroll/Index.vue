<script setup>
import { ref, watch, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DangerButton from '@/Components/UI/DangerButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import MonthInput from '@/Components/Form/MonthInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Column from 'primevue/column';
import { usePermissions } from '@/Admin/Composables/usePermissions';

import { 
    Banknote, 
    Search, 
    RefreshCw, 
    CheckCircle2, 
    Clock, 
    HandCoins, 
    XCircle, 
    TrendingUp, 
    TrendingDown, 
    Users, 
    Wallet, 
    Layers, 
    Eye, 
    AlertCircle, 
    CalendarDays,
    ChevronLeft,
    ChevronRight,
    Trash2,
    CheckSquare,
    Square
} from 'lucide-vue-next';

const props = defineProps({
    payrolls: Object,
    period: String,
    employees: Array,
    bankAccounts: {
        type: Array,
        default: () => []
    },
    filters: Object,
    counts: Object,
    summary: Object,
});

const { hasPermission } = usePermissions();

// Filters & State Management
const currentPeriod = ref(props.period || new Date().toISOString().substring(0, 7));
const search = ref(props.filters?.search || '');
const activeTab = ref(props.filters?.tab || 'all');

const tabOptions = computed(() => [
    { label: 'Semua', value: 'all', count: props.counts?.all ?? 0, icon: Layers },
    { label: 'Perlu Approval', value: 'pending', count: props.counts?.pending ?? 0, icon: Clock, pulse: (props.counts?.pending ?? 0) > 0, badgeColor: 'bg-amber-600 text-white' },
    { label: 'Disetujui (Accrual)', value: 'approved', count: props.counts?.approved ?? 0, icon: CheckCircle2, badgeColor: 'bg-sky-600 text-white' },
    { label: 'Terbayar', value: 'paid', count: props.counts?.paid ?? 0, icon: HandCoins, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Batal / Void', value: 'void', count: props.counts?.void ?? 0, icon: XCircle, badgeColor: 'bg-rose-600 text-white' },
]);

const applyFilters = (overrides = {}) => {
    router.get(route('admin.payroll.index'), {
        period: overrides.period ?? currentPeriod.value,
        tab: (overrides.tab ?? activeTab.value) === 'all' ? undefined : (overrides.tab ?? activeTab.value),
        search: (overrides.search ?? search.value) || undefined,
    }, { preserveState: true, preserveScroll: true });
};

watch(currentPeriod, (newPeriod) => {
    applyFilters({ period: newPeriod });
});

watch(activeTab, (newTab) => {
    applyFilters({ tab: newTab });
});

watch(search, throttle((newSearch) => {
    applyFilters({ search: newSearch });
}, 300));

const changeMonth = (offset) => {
    const [year, month] = currentPeriod.value.split('-').map(Number);
    const date = new Date(year, month - 1 + offset, 1);
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    currentPeriod.value = `${y}-${m}`;
};

const onPageChange = (event) => {
    router.get(route('admin.payroll.index'), {
        ...route().params,
        period: currentPeriod.value,
        tab: activeTab.value === 'all' ? undefined : activeTab.value,
        search: search.value || undefined,
        page: event.page + 1,
        per_page: event.rows,
    }, { preserveState: true, preserveScroll: true });
};

// Batch Selection State
const selectedPayrollIds = ref([]);

const selectAll = computed({
    get: () => {
        const data = props.payrolls?.data || [];
        return data.length > 0 && selectedPayrollIds.value.length === data.length;
    },
    set: (val) => {
        const data = props.payrolls?.data || [];
        selectedPayrollIds.value = val ? data.map(p => p.payroll_id) : [];
    }
});

const toggleSelectAll = () => {
    selectAll.value = !selectAll.value;
};

const toggleSelectRow = (id) => {
    const idx = selectedPayrollIds.value.indexOf(id);
    if (idx > -1) {
        selectedPayrollIds.value.splice(idx, 1);
    } else {
        selectedPayrollIds.value.push(id);
    }
};

const selectedItems = computed(() => {
    const data = props.payrolls?.data || [];
    return data.filter(p => selectedPayrollIds.value.includes(p.payroll_id));
});

const approvableSelectedCount = computed(() => {
    return selectedItems.value.filter(p => ['draft', 'calculated', 'pending_approval'].includes(p.status)).length;
});

const payableSelectedCount = computed(() => {
    return selectedItems.value.filter(p => p.status === 'approved').length;
});

// Batch Approve
const isBatchApproving = ref(false);
const executeBatchApprove = () => {
    const approvableIds = selectedItems.value
        .filter(p => ['draft', 'calculated', 'pending_approval'].includes(p.status))
        .map(p => p.payroll_id);

    if (approvableIds.length === 0) return;

    isBatchApproving.value = true;
    router.post(route('admin.payroll.batch-approve'), {
        payroll_ids: approvableIds
    }, {
        preserveScroll: true,
        onSuccess: () => {
            selectedPayrollIds.value = [];
        },
        onFinish: () => {
            isBatchApproving.value = false;
        }
    });
};

// Batch Pay Modal
const showBatchPayModal = ref(false);
const isBatchPaying = ref(false);
const batchPayBankId = ref('');
const batchPayError = ref('');

const bankAccountOptions = computed(() => {
    return (props.bankAccounts || []).map(b => ({
        value: b.company_bank_account_id,
        label: `${b.bank_name} - ${b.account_name} (${b.account_number})`
    }));
});

const openBatchPayModal = () => {
    batchPayBankId.value = props.bankAccounts?.[0]?.company_bank_account_id || '';
    batchPayError.value = '';
    showBatchPayModal.value = true;
};

const executeBatchPay = () => {
    const payableIds = selectedItems.value
        .filter(p => p.status === 'approved')
        .map(p => p.payroll_id);

    if (payableIds.length === 0) return;

    if (!batchPayBankId.value) {
        batchPayError.value = 'Silakan pilih rekening kas/bank pembayaran.';
        return;
    }

    isBatchPaying.value = true;
    router.post(route('admin.payroll.batch-pay'), {
        payroll_ids: payableIds,
        bank_account_id: batchPayBankId.value
    }, {
        preserveScroll: true,
        onSuccess: () => {
            showBatchPayModal.value = false;
            selectedPayrollIds.value = [];
        },
        onError: (err) => {
            batchPayError.value = err.bank_account_id || 'Gagal memproses pembayaran batch.';
        },
        onFinish: () => {
            isBatchPaying.value = false;
        }
    });
};

// Individual Row Actions
const isRecalculatingId = ref(null);
const executeRecalculate = (payrollId) => {
    isRecalculatingId.value = payrollId;
    router.post(route('admin.payroll.recalculate', payrollId), {}, {
        preserveScroll: true,
        onFinish: () => {
            isRecalculatingId.value = null;
        }
    });
};

// Generate Payroll Modal
const showGenerateModal = ref(false);
const isGenerating = ref(false);
const generateTarget = ref('all'); // 'all' | 'specific'
const selectedEmployeeIds = ref([]);
const generatePeriod = ref(currentPeriod.value);

const openGenerateModal = () => {
    generatePeriod.value = currentPeriod.value;
    generateTarget.value = 'all';
    selectedEmployeeIds.value = [];
    showGenerateModal.value = true;
};

const executeGenerate = () => {
    isGenerating.value = true;
    router.post(route('admin.payroll.generate'), {
        period: generatePeriod.value,
        employee_ids: generateTarget.value === 'specific' ? selectedEmployeeIds.value : null
    }, {
        preserveScroll: true,
        onSuccess: () => {
            showGenerateModal.value = false;
            currentPeriod.value = generatePeriod.value;
        },
        onFinish: () => {
            isGenerating.value = false;
        }
    });
};

// Delete Modal State
const showDeleteModal = ref(false);
const payrollToDelete = ref(null);
const isDeleting = ref(false);

const confirmDelete = (payroll) => {
    payrollToDelete.value = payroll;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    if (!payrollToDelete.value) return;

    isDeleting.value = true;
    router.delete(route('admin.payroll.destroy', payrollToDelete.value.payroll_id), {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteModal.value = false;
            payrollToDelete.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        }
    });
};

// Formatters
const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

const getStatusBadge = (status) => {
    switch (status) {
        case 'draft':
            return { label: 'Draf', class: 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' };
        case 'calculated':
        case 'pending_approval':
            return { label: 'Terkalkulasi', class: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800' };
        case 'approved':
            return { label: 'Disetujui', class: 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800' };
        case 'paid':
            return { label: 'Terbayar', class: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800' };
        case 'void':
        case 'rejected':
            return { label: 'Batal / Void', class: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800' };
        default:
            return { label: status, class: 'bg-slate-100 text-slate-700 border-slate-200' };
    }
};

const isDraftNumber = (num) => {
    return !num || num.startsWith('DRAFT-');
};

const formatPeriodLabel = (p) => {
    if (!p) return '-';
    const [year, month] = p.split('-');
    const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const idx = parseInt(month, 10) - 1;
    return `${months[idx] || month} ${year}`;
};
</script>

<template>
    <Head title="Penggajian (Payroll)" />

    <AuthenticatedLayout>
        <!-- PageHeader Bersih Sesuai Design.md -->
        <PageHeader 
            title="Penggajian (Payroll)" 
            subtitle="Kelola kalkulasi gaji bulanan karyawan, persetujuan akrual Buku Besar, dan pelunasan kas/bank."
        >
            <PrimaryButton 
                v-if="hasPermission('generate-payroll')" 
                :icon="RefreshCw" 
                label="Generate Payroll" 
                @click="openGenerateModal" 
            />
        </PageHeader>

        <!-- KPI Finansial Cards Periode (Modern Classic ERP Pattern) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <!-- Card 1: Total Karyawan -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-md bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0 border border-sky-100 dark:border-sky-900/40">
                    <Users :size="22" />
                </div>
                <div class="min-w-0">
                    <span class="text-xs text-slate-500 font-medium block truncate">Total Karyawan Terkalkulasi</span>
                    <span class="text-lg font-bold text-slate-900 dark:text-slate-100 block">
                        {{ summary?.total_employees || 0 }} <span class="text-xs font-normal text-slate-400">orang</span>
                    </span>
                    <span class="text-[11px] text-slate-400 truncate block">Periode {{ formatPeriodLabel(currentPeriod) }}</span>
                </div>
            </div>

            <!-- Card 2: Total Beban Gaji Bruto -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-100 dark:border-emerald-900/40">
                    <TrendingUp :size="22" />
                </div>
                <div class="min-w-0">
                    <span class="text-xs text-slate-500 font-medium block truncate">Total Pendapatan Bruto</span>
                    <span class="text-lg font-bold font-mono text-emerald-600 dark:text-emerald-400 block truncate">
                        {{ formatCurrency(summary?.total_gross) }}
                    </span>
                    <span class="text-[11px] text-slate-400 truncate block">Gaji Pokok & Tunjangan</span>
                </div>
            </div>

            <!-- Card 3: Total Potongan -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-md bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0 border border-rose-100 dark:border-rose-900/40">
                    <TrendingDown :size="22" />
                </div>
                <div class="min-w-0">
                    <span class="text-xs text-slate-500 font-medium block truncate">Total Potongan Gaji</span>
                    <span class="text-lg font-bold font-mono text-rose-600 dark:text-rose-400 block truncate">
                        {{ formatCurrency(summary?.total_deductions) }}
                    </span>
                    <span class="text-[11px] text-slate-400 truncate block">PPh 21, BPJS & Cuti</span>
                </div>
            </div>

            <!-- Card 4: Total THP Bersih -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-md bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 border border-indigo-100 dark:border-indigo-900/40">
                    <Wallet :size="22" />
                </div>
                <div class="min-w-0">
                    <span class="text-xs text-slate-500 font-medium block truncate">Total Bersih (Take Home Pay)</span>
                    <span class="text-lg font-bold font-mono text-indigo-600 dark:text-indigo-400 block truncate">
                        {{ formatCurrency(summary?.total_thp) }}
                    </span>
                    <span class="text-[11px] text-slate-400 truncate block">Kewajiban Pembayaran Bersih</span>
                </div>
            </div>
        </div>

        <!-- Container Utama Modern Classic ERP -->
        <div class="bg-white dark:bg-gray-900 rounded-md shadow-xs border border-gray-150 dark:border-gray-800">
            <!-- Two-Tier Toolbar (Rule 4 & 5) -->
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 rounded-t-md space-y-3">
                <!-- Baris 1: TabSwitcher & Period Selector with Month Stepper -->
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    
                    <div class="w-full sm:w-auto">
                        <MonthInput 
                            v-model="currentPeriod" 
                            :withStepper="true" 
                            class="!w-full sm:!w-64"
                        />
                    </div>
                </div>

                <div class="border-t border-gray-150 dark:border-gray-800 -mx-4"></div>

                <!-- Baris 2: Search Input & Batch Operations Bar -->
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="w-full sm:w-96">
                        <TextInput 
                            v-model="search" 
                            :leftIcon="Search" 
                            placeholder="Cari nama karyawan, NIK, kode, atau no. payroll..." 
                        />
                    </div>

                    <!-- Batch Operations Action Bar -->
                    <div v-if="selectedPayrollIds.length > 0" class="flex items-center gap-2 bg-sky-50 dark:bg-sky-950/40 px-3 py-1.5 rounded-md border border-sky-200 dark:border-sky-800/40 text-xs text-sky-800 dark:text-sky-300 animate-fade-in">
                        <span class="font-bold font-mono">{{ selectedPayrollIds.length }}</span> slip dipilih:
                        
                        <button 
                            v-if="approvableSelectedCount > 0 && hasPermission('approve-payroll')"
                            type="button" 
                            @click="executeBatchApprove" 
                            :disabled="isBatchApproving"
                            class="flex items-center gap-1 bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1 rounded font-semibold transition-colors disabled:opacity-50"
                        >
                            <CheckCircle2 :size="14" />
                            <span>Setujui ({{ approvableSelectedCount }})</span>
                        </button>

                        <button 
                            v-if="payableSelectedCount > 0 && hasPermission('pay-payroll')"
                            type="button" 
                            @click="openBatchPayModal" 
                            class="flex items-center gap-1 bg-sky-600 hover:bg-sky-700 text-white px-2.5 py-1 rounded font-semibold transition-colors"
                        >
                            <HandCoins :size="14" />
                            <span>Bayar ({{ payableSelectedCount }})</span>
                        </button>

                        <button 
                            type="button" 
                            @click="selectedPayrollIds = []" 
                            class="text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 ml-1 underline"
                        >
                            Batal
                        </button>
                    </div>

                    <div v-else class="text-xs text-slate-500 font-medium hidden sm:inline">
                        Menampilkan {{ payrolls.data.length }} dari {{ payrolls.total || 0 }} slip gaji
                    </div>
                </div>
            </div>

            <!-- Responsive Table (Desktop & Mobile) -->
            <ResponsiveTable :items="payrolls.data">
                <!-- Desktop View -->
                <template #desktop>
                    <DataTable :value="payrolls.data" :paginator="false" dataKey="payroll_id" hoverableRows>
                        <!-- Kolom Checkbox Batch -->
                        <Column style="width: 40px;">
                            <template #header>
                                <input 
                                    type="checkbox" 
                                    :checked="selectAll" 
                                    @change="toggleSelectAll" 
                                    class="rounded border-gray-300 text-sky-600 focus:ring-sky-500 cursor-pointer"
                                />
                            </template>
                            <template #body="{ data }">
                                <input 
                                    type="checkbox" 
                                    :checked="selectedPayrollIds.includes(data.payroll_id)" 
                                    @change="toggleSelectRow(data.payroll_id)" 
                                    class="rounded border-gray-300 text-sky-600 focus:ring-sky-500 cursor-pointer"
                                />
                            </template>
                        </Column>

                        <!-- Kolom Karyawan -->
                        <Column header="Karyawan">
                            <template #body="{ data }">
                                <div class="flex flex-col py-0.5">
                                    <span class="font-semibold text-slate-900 dark:text-slate-100 text-sm">
                                        {{ data.employee?.first_name }} {{ data.employee?.last_name || '' }}
                                    </span>
                                    <div class="flex items-center gap-1.5 text-xs text-slate-500 mt-0.5 font-mono">
                                        <span>{{ data.employee?.employee_code }}</span>
                                        <span v-if="data.employee?.nik">• NIK: {{ data.employee?.nik }}</span>
                                    </div>
                                    <div class="flex items-center gap-2 text-[11px] text-slate-400 mt-0.5">
                                        <span v-if="data.employee?.department?.name">
                                            {{ data.employee.department.name }}
                                        </span>
                                        <span v-if="data.employee?.job_title?.name">
                                            • {{ data.employee.job_title.name }}
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom No. Payroll & Periode -->
                        <Column header="No. Dokumen & Periode" style="width: 190px;">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1">
                                    <div class="flex items-center gap-1.5">
                                        <span 
                                            class="font-mono font-bold text-xs px-2 py-0.5 rounded border w-fit"
                                            :class="isDraftNumber(data.payroll_number) 
                                                ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/30 dark:text-amber-300 dark:border-amber-800' 
                                                : 'bg-slate-100 text-slate-800 border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700'"
                                        >
                                            {{ data.payroll_number || '#' + data.payroll_id }}
                                        </span>
                                    </div>
                                    <span class="text-xs text-slate-500 font-medium">
                                        {{ formatPeriodLabel(data.period) }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Gaji Pokok -->
                        <Column header="Gaji Pokok" style="width: 130px;">
                            <template #body="{ data }">
                                <span class="font-mono text-xs text-slate-700 dark:text-slate-300">
                                    {{ formatCurrency(data.basic_salary) }}
                                </span>
                            </template>
                        </Column>

                        <!-- Kolom Total Pendapatan -->
                        <Column header="Pendapatan (+)" style="width: 140px;">
                            <template #body="{ data }">
                                <span class="font-mono text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                    + {{ formatCurrency(data.total_earnings) }}
                                </span>
                            </template>
                        </Column>

                        <!-- Kolom Total Potongan -->
                        <Column header="Potongan (-)" style="width: 140px;">
                            <template #body="{ data }">
                                <span class="font-mono text-xs font-semibold text-rose-600 dark:text-rose-400">
                                    - {{ formatCurrency(data.total_deductions) }}
                                </span>
                            </template>
                        </Column>

                        <!-- Kolom Take Home Pay (THP) -->
                        <Column header="Take Home Pay (THP)" style="width: 160px;">
                            <template #body="{ data }">
                                <div class="flex flex-col">
                                    <span class="font-mono font-bold text-sm text-slate-900 dark:text-slate-100">
                                        {{ formatCurrency(data.take_home_pay) }}
                                    </span>
                                    <span v-if="data.payment_date" class="text-[10px] text-slate-400 font-mono">
                                        Dibayar: {{ data.payment_date.substring(0, 10) }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Status -->
                        <Column header="Status" style="width: 120px;">
                            <template #body="{ data }">
                                <span 
                                    class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold border"
                                    :class="getStatusBadge(data.status).class"
                                >
                                    {{ getStatusBadge(data.status).label }}
                                </span>
                            </template>
                        </Column>

                        <!-- Kolom Aksi -->
                        <Column header="Aksi" style="width: 110px; text-align: right;" headerClass="text-right">
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1">
                                    <!-- Recalculate Button for draft/calculated -->
                                    <TableActionButton 
                                        v-if="['draft', 'calculated', 'pending_approval'].includes(data.status) && hasPermission('generate-payroll')"
                                        :icon="RefreshCw" 
                                        title="Hitung Ulang Gaji (Recalculate)" 
                                        :class="isRecalculatingId === data.payroll_id ? 'animate-spin text-sky-600' : ''"
                                        @click="executeRecalculate(data.payroll_id)" 
                                    />
                                    
                                    <!-- Delete Draft Button -->
                                    <TableActionButton 
                                        v-if="['draft', 'calculated'].includes(data.status) && hasPermission('generate-payroll')"
                                        :icon="Trash2" 
                                        title="Hapus Draf" 
                                        severity="danger"
                                        @click="confirmDelete(data)" 
                                    />

                                    <!-- View Detail -->
                                    <TableActionButton 
                                        :icon="Eye" 
                                        title="Lihat Detail Slip Gaji" 
                                        severity="info"
                                        @click="router.visit(route('admin.payroll.show', data.payroll_id))" 
                                    />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <!-- Mobile View -->
                <template #mobile="{ item }">
                    <div class="p-4 space-y-3 bg-white dark:bg-gray-900 border-b border-gray-100 dark:border-gray-800">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-start gap-2.5">
                                <input 
                                    type="checkbox" 
                                    :checked="selectedPayrollIds.includes(item.payroll_id)" 
                                    @change="toggleSelectRow(item.payroll_id)" 
                                    class="rounded border-gray-300 text-sky-600 focus:ring-sky-500 mt-1 cursor-pointer"
                                />
                                <div>
                                    <span class="font-bold text-slate-900 dark:text-slate-100 text-sm">
                                        {{ item.employee?.first_name }} {{ item.employee?.last_name || '' }}
                                    </span>
                                    <div class="text-xs text-slate-500 font-mono mt-0.5">
                                        {{ item.employee?.employee_code }} • {{ item.payroll_number || '#' + item.payroll_id }}
                                    </div>
                                </div>
                            </div>
                            <span 
                                class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold border"
                                :class="getStatusBadge(item.status).class"
                            >
                                {{ getStatusBadge(item.status).label }}
                            </span>
                        </div>

                        <!-- Card Values -->
                        <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50 dark:bg-slate-800/40 p-2.5 rounded-md border border-slate-150 dark:border-slate-800">
                            <div>
                                <span class="text-slate-400 block text-[10px] uppercase font-bold">Pendapatan Bruto</span>
                                <span class="font-mono text-emerald-600 dark:text-emerald-400 font-semibold">
                                    + {{ formatCurrency(item.total_earnings) }}
                                </span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[10px] uppercase font-bold">Total Potongan</span>
                                <span class="font-mono text-rose-600 dark:text-rose-400 font-semibold">
                                    - {{ formatCurrency(item.total_deductions) }}
                                </span>
                            </div>
                            <div class="col-span-2 pt-1 border-t border-slate-200 dark:border-slate-700 flex justify-between items-center">
                                <span class="text-slate-500 font-medium">Take Home Pay:</span>
                                <span class="font-mono font-bold text-sm text-slate-900 dark:text-slate-100">
                                    {{ formatCurrency(item.take_home_pay) }}
                                </span>
                            </div>
                        </div>

                        <!-- Mobile Footer Action -->
                        <div class="flex items-center justify-between pt-1">
                            <span class="text-[11px] text-slate-400 font-medium">
                                Periode: {{ formatPeriodLabel(item.period) }}
                            </span>
                            <div class="flex items-center gap-1.5">
                                <TableActionButton
                                    v-if="['draft', 'calculated', 'pending_approval'].includes(item.status) && hasPermission('generate-payroll')"
                                    :icon="RefreshCw"
                                    title="Hitung Ulang"
                                    :class="isRecalculatingId === item.payroll_id ? 'animate-spin' : ''"
                                    @click="executeRecalculate(item.payroll_id)"
                                />
                                <SecondaryButton 
                                    :icon="Eye" 
                                    label="Lihat Slip" 
                                    class="!py-1 !px-2.5 !text-xs" 
                                    @click="router.visit(route('admin.payroll.show', item.payroll_id))" 
                                />
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Empty State -->
                <template #empty>
                    <div class="p-12 text-center">
                        <div class="w-12 h-12 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mx-auto mb-3">
                            <Banknote :size="24" />
                        </div>
                        <h4 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Belum ada data payroll periode {{ formatPeriodLabel(currentPeriod) }}</h4>
                        <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                            Klik tombol di bawah untuk mengkalkulasi slip gaji karyawan secara otomatis berdasarkan kontrak dan presensi.
                        </p>
                        <div class="mt-4" v-if="hasPermission('generate-payroll')">
                            <PrimaryButton :icon="RefreshCw" label="Generate Payroll Periode Ini" @click="openGenerateModal" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <!-- Paginator -->
            <DataTablePaginator 
                :rows="payrolls.per_page" 
                :totalRecords="payrolls.total" 
                :first="(payrolls.current_page - 1) * payrolls.per_page" 
                @page="onPageChange" 
            />
        </div>

        <!-- ========================================================================= -->
        <!-- MODAL GENERATE PAYROLL (BOTTOMSHEET RESPONSIVE)                           -->
        <!-- ========================================================================= -->
        <BottomSheet 
            :show="showGenerateModal" 
            @close="showGenerateModal = false" 
            title="Generate Payroll Karyawan" 
            maxWidth="32rem"
        >
            <form @submit.prevent="executeGenerate" class="space-y-4 text-left">
                <!-- Periode Payroll -->
                <div>
                    <MonthInput 
                        v-model="generatePeriod" 
                        label="Periode Penggajian" 
                        :required="true"
                    />
                </div>

                <!-- Opsi Target Karyawan -->
                <div>
                    <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 block mb-1.5">
                        Target Pemrosesan Gaji
                    </label>
                    <div class="space-y-2">
                        <label class="flex items-center gap-2.5 p-2.5 rounded-md border border-gray-200 dark:border-gray-700 cursor-pointer transition-colors" :class="generateTarget === 'all' ? 'bg-sky-50/70 border-sky-300 dark:bg-sky-950/30' : ''">
                            <input type="radio" v-model="generateTarget" value="all" class="text-sky-600 focus:ring-sky-500" />
                            <div>
                                <span class="text-xs font-bold text-slate-900 dark:text-slate-100 block">Semua Karyawan Aktif</span>
                                <span class="text-[11px] text-slate-500 block">Kalkulasi gaji seluruh karyawan yang aktif pada periode ini</span>
                            </div>
                        </label>

                        <label class="flex items-center gap-2.5 p-2.5 rounded-md border border-gray-200 dark:border-gray-700 cursor-pointer transition-colors" :class="generateTarget === 'specific' ? 'bg-sky-50/70 border-sky-300 dark:bg-sky-950/30' : ''">
                            <input type="radio" v-model="generateTarget" value="specific" class="text-sky-600 focus:ring-sky-500" />
                            <div>
                                <span class="text-xs font-bold text-slate-900 dark:text-slate-100 block">Pilih Karyawan Tertentu</span>
                                <span class="text-[11px] text-slate-500 block">Kalkulasi ulang hanya untuk pegawai yang dipilih</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Daftar Karyawan Spesifik jika dipilih -->
                <div v-if="generateTarget === 'specific'" class="space-y-1.5">
                    <label class="text-xs font-medium text-slate-700 dark:text-slate-300 block">
                        Pilih Karyawan:
                    </label>
                    <div class="max-h-48 overflow-y-auto rounded-md border border-gray-200 dark:border-gray-700 p-2 space-y-1 divide-y divide-gray-100 dark:divide-gray-800">
                        <label 
                            v-for="emp in employees" 
                            :key="emp.id" 
                            class="flex items-center gap-2 py-1.5 px-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer rounded text-xs"
                        >
                            <input 
                                type="checkbox" 
                                :value="emp.id" 
                                v-model="selectedEmployeeIds" 
                                class="rounded border-gray-300 text-sky-600 focus:ring-sky-500" 
                            />
                            <span class="font-medium text-slate-800 dark:text-slate-200">
                                {{ emp.first_name }} {{ emp.last_name || '' }}
                            </span>
                            <span class="text-[11px] text-slate-400 font-mono ml-auto">
                                {{ emp.employee_code }}
                            </span>
                        </label>
                    </div>
                </div>

                <!-- Info Banner Edukasi -->
                <div class="text-xs text-sky-700 dark:text-sky-300 bg-sky-50/70 dark:bg-sky-950/30 p-3 rounded-md border border-sky-200/60 dark:border-sky-900/40 space-y-1">
                    <div class="flex items-center gap-1.5 font-bold">
                        <AlertCircle :size="14" /> Sistem Kalkulasi Otomatis (SAP Standard)
                    </div>
                    <p class="leading-relaxed text-[11px]">
                        Sistem mengkalkulasi gaji pokok prorata, pemotongan cuti tidak dibayar (unpaid leave), uang lembur terverifikasi, serta komponen tunjangan dan potongan aktif. Nomor draf sementara diberikan hingga persetujuan resmi.
                    </p>
                </div>

                <!-- Footer Modal -->
                <div class="pt-4 flex items-center justify-end gap-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton type="button" @click="showGenerateModal = false">
                        Batal
                    </SecondaryButton>
                    <PrimaryButton 
                        type="submit" 
                        :loading="isGenerating"
                        :icon="RefreshCw"
                        label="Kalkulasi Payroll Sekarang" 
                    />
                </div>
            </form>
        </BottomSheet>

        <!-- ========================================================================= -->
        <!-- MODAL BATCH PAYMENT (BOTTOMSHEET RESPONSIVE)                              -->
        <!-- ========================================================================= -->
        <BottomSheet 
            :show="showBatchPayModal" 
            @close="showBatchPayModal = false" 
            title="Pelunasan Kas/Bank Massal (Batch Pay)" 
            maxWidth="32rem"
        >
            <div class="space-y-4 text-left">
                <div class="flex items-center gap-3 p-3 rounded-md bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800/40">
                    <div class="w-10 h-10 rounded-md bg-sky-600 text-white flex items-center justify-center shrink-0">
                        <HandCoins :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                            Bayar {{ payableSelectedCount }} Slip Gaji
                        </h4>
                        <p class="text-xs text-slate-500">
                            Pelunasan serentak untuk seluruh slip gaji berstatus Disetujui (Approved).
                        </p>
                    </div>
                </div>

                <!-- Rekening Bank Pengeluar -->
                <div>
                    <SelectInput 
                        v-model="batchPayBankId"
                        label="Rekening Kas / Bank Pengeluar"
                        :options="bankAccountOptions"
                        placeholder="Pilih Rekening Kas / Bank..."
                        :required="true"
                        :errorMessage="batchPayError"
                    />
                    <p class="text-[11px] text-slate-400 mt-1.5 flex items-center gap-1">
                        <AlertCircle :size="12" class="shrink-0" />
                        <span>Sistem akan mendebit Hutang Gaji dan mengkredit rekening Kas/Bank terpilih pada Buku Besar.</span>
                    </p>
                </div>

                <div class="pt-4 flex items-center justify-end gap-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton type="button" @click="showBatchPayModal = false" :disabled="isBatchPaying">
                        Batal
                    </SecondaryButton>
                    <PrimaryButton 
                        type="button" 
                        :loading="isBatchPaying"
                        :icon="HandCoins"
                        label="Bayar Sekarang" 
                        @click="executeBatchPay"
                        class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 text-white"
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- ========================================================================= -->
        <!-- MODAL DELETE DRAFT (SEMANTIC DANGER MODAL)                                 -->
        <!-- ========================================================================= -->
        <BottomSheet 
            :show="showDeleteModal" 
            @close="showDeleteModal = false" 
            title="Hapus Draf Payroll" 
            maxWidth="28rem"
        >
            <div class="text-center p-2">
                <div class="w-12 h-12 rounded-full bg-rose-50 dark:bg-rose-950/40 text-rose-600 flex items-center justify-center mx-auto mb-3">
                    <Trash2 :size="24" />
                </div>
                <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                    Hapus Draf Slip Gaji?
                </h4>
                <p class="text-xs text-slate-500 mt-1.5 max-w-xs mx-auto leading-relaxed">
                    Draf slip gaji <span class="font-mono font-bold">{{ payrollToDelete?.payroll_number }}</span> untuk <span class="font-semibold">{{ payrollToDelete?.employee?.first_name }}</span> akan dihapus permanen.
                </p>

                <div class="mt-5 flex items-center justify-center gap-2">
                    <SecondaryButton @click="showDeleteModal = false" :disabled="isDeleting">
                        Batal
                    </SecondaryButton>
                    <DangerButton 
                        :loading="isDeleting" 
                        label="Ya, Hapus Draf" 
                        @click="executeDelete" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
