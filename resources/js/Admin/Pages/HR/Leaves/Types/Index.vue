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
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Column from 'primevue/column';
import { usePermissions } from '@/Admin/Composables/usePermissions';

import { 
    CalendarDays, 
    Search, 
    Plus, 
    Edit, 
    Archive, 
    RotateCcw, 
    Trash2, 
    AlertTriangle, 
    Clock, 
    DollarSign, 
    CheckCircle2, 
    XCircle,
    Info
} from 'lucide-vue-next';

const props = defineProps({
    leaveTypes: Object,
    filters: Object,
    counts: {
        type: Object,
        default: () => ({ active: 0, trash: 0 })
    }
});

const { hasPermission } = usePermissions();

// Filter & Tab Management (Rule 4 & 5)
const search = ref(props.filters?.search || '');
const activeTab = ref(props.filters?.status === 'trash' ? 'trash' : 'active');
const isTrash = computed(() => activeTab.value === 'trash');

const tabOptions = computed(() => [
    { label: 'Tipe Cuti Aktif', value: 'active', count: props.counts?.active ?? 0, icon: CalendarDays },
    { label: 'Arsip / Nonaktif', value: 'trash', count: props.counts?.trash ?? 0, icon: Archive }
]);

watch(activeTab, (newVal) => {
    router.get(route('admin.leaves.types.index'), {
        status: newVal === 'trash' ? 'trash' : null,
        search: search.value || undefined
    }, { preserveState: true });
});

watch(() => props.filters?.status, (newStatus) => {
    activeTab.value = newStatus === 'trash' ? 'trash' : 'active';
});

watch(search, throttle((value) => {
    router.get(route('admin.leaves.types.index'), { 
        search: value || undefined, 
        status: isTrash.value ? 'trash' : undefined 
    }, { preserveState: true, replace: true });
}, 300));

const onPageChange = (event) => {
    router.get(route('admin.leaves.types.index'), { 
        ...route().params,
        page: event.page + 1, 
        per_page: event.rows, 
        search: search.value || undefined, 
        status: isTrash.value ? 'trash' : undefined 
    }, { preserveState: true, preserveScroll: true });
};

// Form Modal State (Create & Edit)
const showFormModal = ref(false);
const isEditing = ref(false);
const editingItem = ref(null);

const form = useForm({
    name: '',
    code: '',
    is_paid: true,
    is_half_day_allowed: true,
    accrual_type: 'yearly_upfront',
    accrual_rate: 12,
    max_balance: 12,
    is_active: true,
});

const accrualOptions = [
    { label: 'Diberikan Penuh di Awal Tahun (Yearly Upfront)', value: 'yearly_upfront' },
    { label: 'Di-generate Bulanan Pro-rata (Monthly Accrual)', value: 'monthly_accrual' },
    { label: 'Tanpa Saldo / Sesuai Kebijakan (Unlimited / None)', value: 'none' },
];

const openCreateModal = () => {
    form.reset();
    form.clearErrors();
    form.is_paid = true;
    form.is_half_day_allowed = true;
    form.accrual_type = 'yearly_upfront';
    form.accrual_rate = 12;
    form.max_balance = 12;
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
    form.code = item.code;
    form.is_paid = Boolean(item.is_paid);
    form.is_half_day_allowed = Boolean(item.is_half_day_allowed);
    form.accrual_type = item.accrual_type;
    form.accrual_rate = item.accrual_rate ?? 0;
    form.max_balance = item.max_balance ?? null;
    form.is_active = Boolean(item.is_active);
    showFormModal.value = true;
};

const submitForm = () => {
    if (isEditing.value && editingItem.value) {
        form.put(route('admin.leaves.types.update', editingItem.value.leave_type_id), {
            preserveScroll: true,
            onSuccess: () => {
                showFormModal.value = false;
                form.reset();
            }
        });
    } else {
        form.post(route('admin.leaves.types.store'), {
            preserveScroll: true,
            onSuccess: () => {
                showFormModal.value = false;
                form.reset();
            }
        });
    }
};

// Toggle status langsung dari tabel
const toggleStatus = (item) => {
    if (!hasPermission('edit-leaves')) return;
    router.patch(route('admin.leaves.types.toggle-status', item.leave_type_id), {}, {
        preserveScroll: true
    });
};

// Semantic Confirmation Modals State (Rule 7)
// 1. Archive Modal (Amber Warning)
const showArchiveModal = ref(false);
const itemToArchive = ref(null);
const isArchiving = ref(false);

const requestArchive = (item) => {
    itemToArchive.value = item;
    showArchiveModal.value = true;
};

const executeArchive = () => {
    if (!itemToArchive.value) return;
    isArchiving.value = true;
    router.delete(route('admin.leaves.types.destroy', itemToArchive.value.leave_type_id), {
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

// 2. Restore Modal (Emerald Success)
const showRestoreModal = ref(false);
const itemToRestore = ref(null);
const isRestoring = ref(false);

const requestRestore = (item) => {
    itemToRestore.value = item;
    showRestoreModal.value = true;
};

const executeRestore = () => {
    if (!itemToRestore.value) return;
    isRestoring.value = true;
    router.patch(route('admin.leaves.types.restore', itemToRestore.value.leave_type_id), {}, {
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

// 3. Force Delete Modal (Red Danger)
const showForceDeleteModal = ref(false);
const itemToForceDelete = ref(null);
const isForceDeleting = ref(false);

const requestForceDelete = (item) => {
    itemToForceDelete.value = item;
    showForceDeleteModal.value = true;
};

const executeForceDelete = () => {
    if (!itemToForceDelete.value) return;
    isForceDeleting.value = true;
    router.delete(route('admin.leaves.types.force-delete', itemToForceDelete.value.leave_type_id), {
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

// Helper visual untuk badge tipe accrual
const getAccrualBadgeClass = (type) => {
    switch (type) {
        case 'yearly_upfront':
            return 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800';
        case 'monthly_accrual':
            return 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800';
        default:
            return 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700';
    }
};

const getAccrualLabel = (type) => {
    switch (type) {
        case 'yearly_upfront': return 'Tahunan di Awal';
        case 'monthly_accrual': return 'Bulanan Pro-rata';
        case 'none': return 'Tanpa Batas / Unlimited';
        default: return type;
    }
};
</script>

<template>
    <Head title="Master Tipe Cuti" />

    <AuthenticatedLayout>
        <!-- PageHeader Bersih Sesuai Design.md (Tanpa Tombol Panduan/Help) -->
        <PageHeader 
            title="Master Tipe Cuti" 
            subtitle="Kelola ragam hak cuti karyawan, konfigurasi kompensasi gaji, dan formula accrual saldo."
        >
            <PrimaryButton 
                v-if="!isTrash && hasPermission('create-leaves')" 
                :icon="Plus" 
                label="Tambah Tipe Cuti" 
                @click="openCreateModal" 
            />
        </PageHeader>

        <!-- Container Utama Modern Classic ERP -->
        <div class="bg-white dark:bg-gray-900 rounded-md shadow-sm border border-gray-150 dark:border-gray-800">
            <!-- Filter Toolbar (Rule 4 & 5: Two-tier layout separated by divider) -->
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 rounded-t-md space-y-3">
                <div class="flex items-center justify-between">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <span class="text-xs text-gray-500 font-medium hidden sm:inline">
                        Total: {{ leaveTypes.total || 0 }} Tipe Cuti Terdaftar
                    </span>
                </div>

                <div class="border-t border-gray-150 dark:border-gray-800 -mx-4"></div>

                <div class="flex items-center justify-between gap-4">
                    <div class="w-full sm:w-80">
                        <TextInput 
                            v-model="search" 
                            :leftIcon="Search" 
                            placeholder="Cari kode atau nama cuti..." 
                        />
                    </div>
                </div>
            </div>

            <!-- Responsive Table (Desktop & Mobile) -->
            <ResponsiveTable :items="leaveTypes.data">
                <!-- Desktop View -->
                <template #desktop>
                    <DataTable 
                        :value="leaveTypes.data" 
                        :paginator="false" 
                        dataKey="leave_type_id"
                        hoverableRows
                    >
                        <!-- Kolom Kode Cuti -->
                        <Column field="code" header="Kode" style="width: 110px;">
                            <template #body="{ data }">
                                <span class="font-mono font-bold text-xs px-2.5 py-1 bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 rounded border border-slate-200 dark:border-slate-700">
                                    {{ data.code }}
                                </span>
                            </template>
                        </Column>

                        <!-- Kolom Nama Tipe Cuti -->
                        <Column field="name" header="Nama Tipe Cuti">
                            <template #body="{ data }">
                                <div class="flex flex-col py-0.5">
                                    <span class="font-semibold text-slate-900 dark:text-slate-100 text-sm">
                                        {{ data.name }}
                                    </span>
                                    <div class="flex items-center gap-2 mt-1">
                                        <span v-if="data.is_half_day_allowed" class="inline-flex items-center gap-1 text-[11px] text-sky-600 dark:text-sky-400 font-medium">
                                            <Clock :size="12" /> 1/2 Hari Diizinkan
                                        </span>
                                        <span v-else class="text-[11px] text-slate-400">
                                            Hanya Hari Penuh
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Skema Accrual -->
                        <Column field="accrual_type" header="Skema Accrual" style="width: 200px;">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold border w-fit" :class="getAccrualBadgeClass(data.accrual_type)">
                                        {{ getAccrualLabel(data.accrual_type) }}
                                    </span>
                                    <span class="text-xs text-slate-500 font-mono" v-if="data.accrual_type !== 'none'">
                                        Rate: <span class="font-bold text-slate-700 dark:text-slate-300">{{ data.accrual_rate }}</span> hr
                                        <template v-if="data.max_balance"> (Cap: {{ data.max_balance }})</template>
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Hak Gaji (Paid / Unpaid) -->
                        <Column field="is_paid" header="Kompensasi" style="width: 140px;">
                            <template #body="{ data }">
                                <span v-if="data.is_paid" class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800">
                                    <CheckCircle2 :size="12" /> Paid Leave
                                </span>
                                <span v-else class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800">
                                    <XCircle :size="12" /> Unpaid Leave
                                </span>
                            </template>
                        </Column>

                        <!-- Kolom Status Aktif -->
                        <Column field="is_active" header="Status" style="width: 120px;">
                            <template #body="{ data }">
                                <button 
                                    type="button"
                                    @click="toggleStatus(data)"
                                    :disabled="!hasPermission('edit-leaves') || isTrash"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded text-xs font-semibold border transition-all cursor-pointer disabled:cursor-not-allowed"
                                    :class="[
                                        data.is_active 
                                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800' 
                                            : 'bg-slate-100 text-slate-500 border-slate-200 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'
                                    ]"
                                    :title="hasPermission('edit-leaves') && !isTrash ? 'Klik untuk mengubah status' : ''"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full" :class="data.is_active ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                                    {{ data.is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </template>
                        </Column>

                        <!-- Kolom Aksi -->
                        <Column header="Aksi" style="width: 130px;" headerClass="text-right" bodyClass="text-right">
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5">
                                    <template v-if="!isTrash">
                                        <TableActionButton 
                                            v-if="hasPermission('edit-leaves')" 
                                            :icon="Edit" 
                                            @click="openEditModal(data)" 
                                            title="Ubah Tipe Cuti" 
                                            severity="info" 
                                        />
                                        <TableActionButton 
                                            v-if="hasPermission('delete-leaves')" 
                                            :icon="Archive" 
                                            @click="requestArchive(data)" 
                                            title="Arsipkan Tipe Cuti" 
                                            severity="warn" 
                                        />
                                    </template>
                                    <template v-else>
                                        <TableActionButton 
                                            v-if="hasPermission('delete-leaves')" 
                                            :icon="RotateCcw" 
                                            @click="requestRestore(data)" 
                                            title="Pulihkan Tipe Cuti" 
                                            severity="success" 
                                        />
                                        <TableActionButton 
                                            v-if="hasPermission('delete-leaves')" 
                                            :icon="Trash2" 
                                            @click="requestForceDelete(data)" 
                                            title="Hapus Permanen" 
                                            severity="danger" 
                                        />
                                    </template>
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <!-- Mobile View (Card Responsif) -->
                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col gap-1">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-bold text-xs px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 rounded border border-slate-200 dark:border-slate-700">
                                        {{ data.code }}
                                    </span>
                                    <span class="font-bold text-slate-900 dark:text-slate-100 text-sm">
                                        {{ data.name }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-2 mt-1 flex-wrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold border" :class="getAccrualBadgeClass(data.accrual_type)">
                                        {{ getAccrualLabel(data.accrual_type) }}
                                    </span>
                                    <span v-if="data.is_paid" class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Paid
                                    </span>
                                    <span v-else class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        Unpaid
                                    </span>
                                </div>
                            </div>
                            <button 
                                type="button"
                                @click="toggleStatus(data)"
                                :disabled="!hasPermission('edit-leaves') || isTrash"
                                class="px-2 py-0.5 rounded text-[11px] font-bold uppercase border"
                                :class="data.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200'"
                            >
                                {{ data.is_active ? 'Aktif' : 'Nonaktif' }}
                            </button>
                        </div>

                        <div class="text-xs text-slate-600 dark:text-slate-400 font-mono bg-slate-50 dark:bg-slate-800/50 p-2.5 rounded border border-slate-100 dark:border-slate-800 flex justify-between">
                            <span>Kuota: {{ data.accrual_rate || 0 }} hari</span>
                            <span>Cap: {{ data.max_balance ?? 'Tidak Ada' }}</span>
                        </div>

                        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <template v-if="!isTrash">
                                <SecondaryButton 
                                    v-if="hasPermission('edit-leaves')" 
                                    :icon="Edit" 
                                    label="Ubah" 
                                    @click="openEditModal(data)" 
                                    class="!text-xs" 
                                />
                                <SecondaryButton 
                                    v-if="hasPermission('delete-leaves')" 
                                    :icon="Archive" 
                                    label="Arsip" 
                                    @click="requestArchive(data)" 
                                    severity="warn" 
                                    class="!text-xs" 
                                />
                            </template>
                            <template v-else>
                                <SecondaryButton 
                                    v-if="hasPermission('delete-leaves')" 
                                    :icon="RotateCcw" 
                                    label="Pulihkan" 
                                    @click="requestRestore(data)" 
                                    severity="success" 
                                    class="!text-xs" 
                                />
                                <SecondaryButton 
                                    v-if="hasPermission('delete-leaves')" 
                                    :icon="Trash2" 
                                    label="Hapus Permanen" 
                                    @click="requestForceDelete(data)" 
                                    severity="danger" 
                                    class="!text-xs" 
                                />
                            </template>
                        </div>
                    </div>
                </template>

                <template #empty>
                    <div class="p-8 text-center text-slate-500 dark:text-slate-400 text-sm">
                        Belum ada data tipe cuti yang terdaftar.
                    </div>
                </template>
            </ResponsiveTable>

            <!-- Paginator -->
            <DataTablePaginator 
                :totalRecords="leaveTypes.total" 
                :rows="leaveTypes.per_page" 
                :first="(leaveTypes.current_page - 1) * leaveTypes.per_page" 
                @page="onPageChange" 
            />
        </div>

        <!-- =========================================================
             FORM MODAL: CREATE & EDIT (BottomSheet Responsive)
        ========================================================== -->
        <BottomSheet 
            v-model:visible="showFormModal" 
            :title="isEditing ? 'Ubah Tipe Cuti' : 'Tambah Tipe Cuti'"
            maxWidth="38rem"
        >
            <form @submit.prevent="submitForm" class="space-y-4 pt-1">
                <!-- Info Header Box -->
                <div class="p-3 bg-sky-50 dark:bg-sky-950/30 border border-sky-100 dark:border-sky-900/40 rounded-md flex items-start gap-2.5 text-xs text-sky-800 dark:text-sky-300">
                    <Info :size="16" class="shrink-0 mt-0.5 text-sky-600 dark:text-sky-400" />
                    <span>Konfigurasikan kode singkatan cuti, aturan penghitungan hak hari kerja, serta formula accrual saldo cuti karyawan.</span>
                </div>

                <!-- Baris 1: Kode & Nama -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-1">
                        <TextInput 
                            label="Kode Cuti" 
                            v-model="form.code" 
                            placeholder="Cth: CT" 
                            :required="true"
                            :errorMessage="form.errors.code"
                            class="uppercase font-mono font-bold"
                        />
                    </div>
                    <div class="sm:col-span-2">
                        <TextInput 
                            label="Nama Tipe Cuti" 
                            v-model="form.name" 
                            placeholder="Cth: Cuti Tahunan" 
                            :required="true"
                            :errorMessage="form.errors.name"
                        />
                    </div>
                </div>

                <!-- Baris 2: Skema Accrual -->
                <div>
                    <SelectInput 
                        label="Skema Accrual (Metode Alokasi Saldo)" 
                        v-model="form.accrual_type" 
                        :options="accrualOptions"
                        optionLabel="label"
                        optionValue="value"
                        :showClear="false"
                        :required="true"
                        :errorMessage="form.errors.accrual_type"
                    />
                </div>

                <!-- Baris 3: Rate & Cap (Kondisional jika bukan 'none') -->
                <div v-if="form.accrual_type !== 'none'" class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 rounded-md">
                    <div>
                        <TextInput 
                            :label="form.accrual_type === 'monthly_accrual' ? 'Alokasi Bulanan (Hari/Bln)' : 'Alokasi Tahunan (Hari/Thn)'" 
                            type="number"
                            step="0.5"
                            v-model="form.accrual_rate" 
                            placeholder="Cth: 12" 
                            :required="true"
                            :errorMessage="form.errors.accrual_rate"
                        />
                        <span class="text-[11px] text-slate-500 mt-1 block">
                            *Jumlah hari hak cuti yang di-generate per periode.
                        </span>
                    </div>
                    <div>
                        <TextInput 
                            label="Batas Maksimal Saldo / Cap (Hari)" 
                            type="number"
                            step="0.5"
                            v-model="form.max_balance" 
                            placeholder="Cth: 12 (Opsional)" 
                            :errorMessage="form.errors.max_balance"
                        />
                        <span class="text-[11px] text-slate-500 mt-1 block">
                            *Saldo maksimal yang dapat diakumulasikan.
                        </span>
                    </div>
                </div>

                <!-- Baris 4: Aturan & Checklist -->
                <div class="space-y-2 pt-2 border-t border-slate-150 dark:border-slate-800">
                    <label class="flex items-center gap-2.5 p-2 rounded hover:bg-slate-50 dark:hover:bg-slate-800/50 cursor-pointer">
                        <input 
                            type="checkbox" 
                            v-model="form.is_paid" 
                            class="w-4 h-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500 dark:border-slate-700 dark:bg-slate-900"
                        />
                        <div class="flex flex-col">
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-200">Paid Leave (Kompensasi Penuh)</span>
                            <span class="text-[11px] text-slate-500">Gaji dan tunjangan pokok karyawan tidak dipotong saat mengambil cuti ini.</span>
                        </div>
                    </label>

                    <label class="flex items-center gap-2.5 p-2 rounded hover:bg-slate-50 dark:hover:bg-slate-800/50 cursor-pointer">
                        <input 
                            type="checkbox" 
                            v-model="form.is_half_day_allowed" 
                            class="w-4 h-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500 dark:border-slate-700 dark:bg-slate-900"
                        />
                        <div class="flex flex-col">
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-200">Izinkan Cuti Setengah Hari</span>
                            <span class="text-[11px] text-slate-500">Karyawan dapat mengajukan durasi cuti 0.5 hari (pagi atau siang).</span>
                        </div>
                    </label>

                    <label class="flex items-center gap-2.5 p-2 rounded hover:bg-slate-50 dark:hover:bg-slate-800/50 cursor-pointer">
                        <input 
                            type="checkbox" 
                            v-model="form.is_active" 
                            class="w-4 h-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500 dark:border-slate-700 dark:bg-slate-900"
                        />
                        <div class="flex flex-col">
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-200">Status Aktif</span>
                            <span class="text-[11px] text-slate-500">Tipe cuti ini dapat dipilih pada form pengajuan cuti karyawan.</span>
                        </div>
                    </label>
                </div>

                <!-- Footer Form -->
                <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-150 dark:border-slate-800">
                    <SecondaryButton 
                        type="button" 
                        label="Batal" 
                        @click="showFormModal = false" 
                        :disabled="form.processing" 
                    />
                    <PrimaryButton 
                        type="submit" 
                        :label="isEditing ? 'Simpan Perubahan' : 'Simpan Tipe Cuti'" 
                        :isLoading="form.processing" 
                    />
                </div>
            </form>
        </BottomSheet>

        <!-- =========================================================
             SEMANTIC CONFIRMATION MODALS (Rule 7)
        ========================================================== -->

        <!-- 1. Archive Modal (Rule 7: Amber Warning) -->
        <BottomSheet v-model:visible="showArchiveModal" title="Arsipkan Tipe Cuti">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-4 ring-8 ring-amber-50/50 dark:ring-amber-950/20">
                    <Archive :size="28" />
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-2">
                    Arsipkan Tipe Cuti?
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm leading-relaxed">
                    Tipe cuti <span class="font-semibold text-slate-800 dark:text-slate-200">"{{ itemToArchive?.name }}" ({{ itemToArchive?.code }})</span> akan dipindahkan ke arsip dan dinonaktifkan dari pilihan pengajuan cuti baru.
                </p>
                <div class="flex items-center justify-center gap-3 mt-6 w-full">
                    <SecondaryButton label="Batal" @click="showArchiveModal = false" :disabled="isArchiving" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Ya, Arsipkan" 
                        :icon="Archive" 
                        severity="warn" 
                        @click="executeArchive" 
                        :isLoading="isArchiving" 
                        class="w-full sm:w-auto !bg-amber-600 hover:!bg-amber-700 !border-amber-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- 2. Restore Modal (Rule 7: Emerald Success) -->
        <BottomSheet v-model:visible="showRestoreModal" title="Pulihkan Tipe Cuti">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-4 ring-8 ring-emerald-50/50 dark:ring-emerald-950/20">
                    <RotateCcw :size="28" />
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-2">
                    Pulihkan Tipe Cuti?
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm leading-relaxed">
                    Tipe cuti <span class="font-semibold text-slate-800 dark:text-slate-200">"{{ itemToRestore?.name }}" ({{ itemToRestore?.code }})</span> akan diaktifkan kembali ke daftar utama.
                </p>
                <div class="flex items-center justify-center gap-3 mt-6 w-full">
                    <SecondaryButton label="Batal" @click="showRestoreModal = false" :disabled="isRestoring" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Ya, Pulihkan" 
                        :icon="RotateCcw" 
                        severity="success" 
                        @click="executeRestore" 
                        :isLoading="isRestoring" 
                        class="w-full sm:w-auto !bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- 3. Force Delete Modal (Rule 7: Red Danger) -->
        <BottomSheet v-model:visible="showForceDeleteModal" title="Hapus Permanen">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center mb-4 ring-8 ring-red-50/50 dark:ring-red-950/20">
                    <AlertTriangle :size="28" />
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-2">
                    Hapus Tipe Cuti Permanen?
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm leading-relaxed">
                    Tipe cuti <span class="font-semibold text-slate-800 dark:text-slate-200">"{{ itemToForceDelete?.name }}" ({{ itemToForceDelete?.code }})</span> akan dihapus selamanya dari database. Tindakan ini tidak dapat dibatalkan.
                </p>
                <div class="flex items-center justify-center gap-3 mt-6 w-full">
                    <SecondaryButton label="Batal" @click="showForceDeleteModal = false" :disabled="isForceDeleting" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Hapus Permanen" 
                        :icon="Trash2" 
                        severity="danger" 
                        @click="executeForceDelete" 
                        :isLoading="isForceDeleting" 
                        class="w-full sm:w-auto !bg-red-600 hover:!bg-red-700 !border-red-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>

