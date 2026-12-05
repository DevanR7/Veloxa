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
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import { usePermissions } from '@/Admin/Composables/usePermissions';

import { 
    Plus, 
    Edit, 
    Trash2, 
    Search, 
    FileText, 
    CheckCircle2, 
    AlertTriangle, 
    Layers, 
    Fingerprint, 
    Calendar, 
    Eye, 
    Clock, 
    XCircle, 
    FileSignature, 
    RotateCcw, 
    AlertCircle,
    Building2,
    ArrowRight
} from 'lucide-vue-next';

const props = defineProps({
    contracts: Object,
    filters: {
        type: Object,
        default: () => ({ search: '', status: 'all', type: 'all' })
    },
    counts: {
        type: Object,
        default: () => ({ all: 0, active: 0, expiring: 0, pending: 0, draft: 0, expired: 0, trashed: 0 })
    },
    kpis: {
        type: Object,
        default: () => ({ total_contracts: 0, active_contracts: 0, expiring_contracts: 0, pending_approval: 0, new_this_month: 0 })
    },
    expiringContracts: { 
        type: Array, 
        default: () => [] 
    }
});

const { hasPermission } = usePermissions();

// Filters & State Management
const search = ref(props.filters?.search || '');
const statusFilter = ref(props.filters?.status || 'all');
const typeFilter = ref(props.filters?.type || 'all');

const typeOptions = [
    { label: 'Semua Tipe Kontrak', value: 'all' },
    { label: 'PKWT (Kontrak Waktu Tertentu)', value: 'pkwt' },
    { label: 'PKWTT (Pegawai Tetap)', value: 'pkwtt' },
    { label: 'Magang (Internship)', value: 'internship' },
    { label: 'Harian Lepas (Daily)', value: 'daily' },
    { label: 'Freelance / Mitra', value: 'freelance' }
];

const tabOptions = computed(() => [
    { label: 'Semua', value: 'all', count: props.counts?.all ?? 0, icon: Layers },
    { label: 'Aktif', value: 'active', count: props.counts?.active ?? 0, icon: CheckCircle2, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Segera Berakhir', value: 'expiring', count: props.counts?.expiring ?? 0, icon: AlertTriangle, badgeColor: 'bg-amber-500 text-white' },
    { label: 'Pending Approval', value: 'pending', count: props.counts?.pending ?? 0, icon: Clock, badgeColor: 'bg-skybrand-600 text-white' },
    { label: 'Draft', value: 'draft', count: props.counts?.draft ?? 0, icon: FileSignature, badgeColor: 'bg-slate-500 text-white' },
    { label: 'Kedaluwarsa', value: 'expired', count: props.counts?.expired ?? 0, icon: AlertCircle, badgeColor: 'bg-rose-600 text-white' },
    { label: 'Sampah', value: 'trashed', count: props.counts?.trashed ?? 0, icon: Trash2, badgeColor: 'bg-rose-600 text-white' },
]);

const triggerFilter = throttle(() => {
    router.get(route('admin.employee-contracts.index'), {
        search: search.value || undefined,
        status: statusFilter.value === 'all' ? undefined : statusFilter.value,
        type: typeFilter.value === 'all' ? undefined : typeFilter.value,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true
    });
}, 300);

watch([statusFilter, typeFilter], () => {
    triggerFilter();
});

watch(search, () => {
    triggerFilter();
});

const onPageChange = (event) => {
    router.get(route('admin.employee-contracts.index'), {
        page: event.page + 1,
        per_page: event.rows,
        search: search.value || undefined,
        status: statusFilter.value === 'all' ? undefined : statusFilter.value,
        type: typeFilter.value === 'all' ? undefined : typeFilter.value,
    }, { preserveState: true, preserveScroll: true });
};

const paginatorFirst = computed(() => ((props.contracts.current_page - 1) * props.contracts.per_page));

// Delete & Action Modals
const deleteForm = useForm({});
const restoreForm = useForm({});
const showDeleteModal = ref(false);
const showForceDeleteModal = ref(false);
const contractToDelete = ref(null);

const requestDelete = (item) => {
    contractToDelete.value = item;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    if (!contractToDelete.value) return;
    deleteForm.delete(route('admin.employee-contracts.destroy', contractToDelete.value.contract_id), {
        preserveScroll: true,
        onSuccess: () => { 
            showDeleteModal.value = false;
            contractToDelete.value = null;
        },
    });
};

const requestForceDelete = (item) => {
    contractToDelete.value = item;
    showForceDeleteModal.value = true;
};

const executeForceDelete = () => {
    if (!contractToDelete.value) return;
    deleteForm.delete(route('admin.employee-contracts.force-delete', contractToDelete.value.contract_id), {
        preserveScroll: true,
        onSuccess: () => { 
            showForceDeleteModal.value = false;
            contractToDelete.value = null;
        },
    });
};

const executeRestore = (item) => {
    restoreForm.patch(route('admin.employee-contracts.restore', item.contract_id), {
        preserveScroll: true
    });
};

// Formatters & Labels
const formatDateTime = (date) => {
    if (!date) return '-';
    return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(new Date(date));
};

const getStatusSeverity = (status) => {
    switch (status) {
        case 'active': return 'success';
        case 'pending': return 'warning';
        case 'draft': return 'secondary';
        case 'rejected': return 'danger';
        case 'expired': return 'danger';
        case 'terminated': return 'secondary';
        default: return 'info';
    }
};

const getStatusLabel = (status) => {
    switch (status) {
        case 'active': return 'Aktif';
        case 'pending': return 'Pending Approval';
        case 'draft': return 'Draft';
        case 'rejected': return 'Ditolak';
        case 'expired': return 'Kedaluwarsa';
        case 'terminated': return 'Dihentikan';
        default: return status || 'Unknown';
    }
};

const getTypeLabel = (type) => {
    switch (type) {
        case 'pkwt': return 'PKWT';
        case 'pkwtt': return 'PKWTT';
        case 'internship': return 'Magang';
        case 'daily': return 'Harian';
        case 'freelance': return 'Freelance';
        default: return (type || '').toUpperCase();
    }
};

const getCategoryLabel = (category) => {
    switch (category) {
        case 'new': return 'Baru';
        case 'renewal': return 'Perpanjangan';
        case 'addendum': return 'Addendum';
        case 'amendment': return 'Amandemen';
        default: return (category || '').toUpperCase();
    }
};
</script>

<template>
    <Head title="Manajemen Kontrak Kerja" />

    <AuthenticatedLayout>
        <PageHeader title="Kontrak Kerja" subtitle="Kelola data kontrak perjanjian kerja karyawan, addendum, dan status masa berlakunya.">
            <Link v-if="hasPermission('create-employee-contracts')" :href="route('admin.employee-contracts.create')">
                <PrimaryButton label="Tambah Kontrak" :icon="Plus" />
            </Link>
        </PageHeader>

        <!-- 4 KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <!-- Card 1: Total Kontrak -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Total Kontrak</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-gray-900 dark:text-white">{{ kpis.total_contracts || 0 }}</span>
                        <span class="text-xs text-gray-400">Berkas</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <FileSignature :size="20" />
                </div>
            </div>

            <!-- Card 2: Kontrak Aktif -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Kontrak Aktif</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ kpis.active_contracts || 0 }}</span>
                        <span class="text-xs text-emerald-500 font-medium">Berlaku</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <CheckCircle2 :size="20" />
                </div>
            </div>

            <!-- Card 3: Segera Berakhir (Clickable) -->
            <div 
                @click="statusFilter = 'expiring'"
                class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between cursor-pointer hover:border-amber-300 dark:hover:border-amber-700 transition-colors group"
                title="Klik untuk melihat kontrak yang segera berakhir"
            >
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block group-hover:text-amber-600 dark:group-hover:text-amber-400">Segera Berakhir</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-amber-600 dark:text-amber-400">{{ kpis.expiring_contracts || 0 }}</span>
                        <span class="text-xs text-amber-500 font-medium">&le; 30 Hari</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                    <AlertTriangle :size="20" />
                </div>
            </div>

            <!-- Card 4: Perlu Tindakan (Pending & Draft) -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Perlu Tindakan</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-sky-600 dark:text-sky-400">{{ kpis.pending_approval || 0 }}</span>
                        <span class="text-xs text-gray-400">Draft & Pending</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-sky-50 dark:bg-sky-900/30 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                    <Clock :size="20" />
                </div>
            </div>
        </div>

        <!-- Sleek Expiring Reminder Banner -->
        <div 
            v-if="expiringContracts && expiringContracts.length > 0 && statusFilter !== 'expiring'" 
            class="mb-6 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/50 rounded-md p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        >
            <div class="flex items-center gap-3">
                <div class="p-2 bg-amber-100 dark:bg-amber-800/50 rounded-md shrink-0">
                    <AlertTriangle class="w-4 h-4 text-amber-600 dark:text-amber-400" />
                </div>
                <div>
                    <h3 class="text-xs font-bold text-amber-900 dark:text-amber-300">
                        Perhatian: Terdapat {{ expiringContracts.length }} kontrak kerja aktif yang akan berakhir dalam 30 hari ke depan!
                    </h3>
                    <p class="text-[11px] text-amber-700 dark:text-amber-400 mt-0.5">
                        Segera tinjau untuk mempersiapkan evaluasi kerja, pembuatan addendum, atau perpanjangan kontrak karyawan.
                    </p>
                </div>
            </div>
            <button 
                type="button" 
                @click="statusFilter = 'expiring'"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-md bg-amber-600 hover:bg-amber-700 text-white shrink-0 transition-colors self-start sm:self-auto shadow-2xs"
            >
                <span>Lihat Daftar Kontrak</span>
                <ArrowRight :size="14" />
            </button>
        </div>

        <!-- Jendolan Folder Tab: Indikator Data (Melandai di Kiri, Rata Kanan) -->
        <FolderTabCounter 
            v-if="contracts"
            :current="contracts.data?.length || 0" 
            :total="contracts.total || 0" 
            label="Kontrak" 
        />

        <!-- Container Utama Modern Classic ERP -->
        <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none border border-gray-200/90 dark:border-gray-800 shadow-xs relative">
            <!-- 2-Tier Filter Toolbar (Normal/Lama) -->
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 rounded-tl-md space-y-3">
                <!-- Row 1: TabSwitcher Normal -->
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <TabSwitcher v-model="statusFilter" :options="tabOptions" />
                </div>

                <div class="border-t border-gray-150 dark:border-gray-800 -mx-4"></div>

                <!-- Row 2: Search Input & Contract Type Filter -->
                <div class="flex flex-col sm:flex-row gap-3 items-center justify-between">
                    <div class="w-full sm:w-80">
                        <TextInput 
                            v-model="search" 
                            :leftIcon="Search" 
                            placeholder="Cari no. kontrak, nama, atau NIK..." 
                        />
                    </div>

                    <div class="w-full sm:w-64 shrink-0">
                        <SelectInput
                            v-model="typeFilter"
                            :options="typeOptions"
                            optionLabel="label"
                            optionValue="value"
                            :filter="false"
                            :showClear="false"
                        />
                    </div>
                </div>
            </div>

            <!-- Responsive Table -->
            <ResponsiveTable :items="contracts.data">
                <template #desktop>
                    <DataTable :value="contracts.data" dataKey="contract_id" :paginator="false" hoverableRows>
                        <!-- Karyawan -->
                        <Column header="Karyawan">
                            <template #body="{ data }">
                                <div class="flex items-center gap-3 py-1">
                                    <div class="h-9 w-9 rounded-md bg-skybrand-50 border border-skybrand-200 dark:bg-skybrand-900/40 dark:border-skybrand-800 flex items-center justify-center text-skybrand-600 dark:text-skybrand-400 font-bold shrink-0 text-xs">
                                        {{ data.employee ? data.employee.first_name.charAt(0) : '?' }}
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="font-semibold text-gray-900 dark:text-gray-100 text-sm leading-tight">
                                            {{ data.employee ? `${data.employee.first_name} ${data.employee.last_name || ''}`.trim() : 'Unknown' }}
                                        </span>
                                        <span class="text-xs text-gray-500 font-mono flex items-center gap-1 mt-0.5">
                                            <Fingerprint class="w-3.5 h-3.5 text-gray-400" />
                                            {{ data.employee?.employee_code || '-' }}
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <!-- No. Kontrak & Tipe -->
                        <Column header="No. Kontrak & Tipe">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1 py-1">
                                    <div class="flex items-center gap-1.5 text-sm text-gray-900 dark:text-gray-100 font-medium font-mono">
                                        <FileText class="w-4 h-4 text-skybrand-500 shrink-0" />
                                        <span>{{ data.contract_number }}</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <Tag :value="getTypeLabel(data.contract_type)" severity="info" class="w-max !text-[10px] !px-1.5 !py-0.5" />
                                        <Tag :value="getCategoryLabel(data.contract_category)" severity="secondary" class="w-max !text-[10px] !px-1.5 !py-0.5" />
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <!-- Masa Berlaku -->
                        <Column header="Masa Berlaku">
                            <template #body="{ data }">
                                <div class="text-xs space-y-1 py-1">
                                    <div class="flex items-center gap-1.5 text-gray-600 dark:text-gray-400">
                                        <Calendar class="w-3.5 h-3.5 text-gray-400 shrink-0" />
                                        <span>{{ formatDateTime(data.start_date) }} s/d</span>
                                    </div>
                                    <p class="font-semibold pl-5 text-sm" :class="{'text-rose-600 dark:text-rose-400': data.status === 'expired'}">
                                        {{ data.end_date ? formatDateTime(data.end_date) : 'Selamanya (PKWTT)' }}
                                    </p>
                                </div>
                            </template>
                        </Column>

                        <!-- Status -->
                        <Column header="Status" style="width:11rem">
                            <template #body="{ data }">
                                <Tag :value="getStatusLabel(data.status)" :severity="getStatusSeverity(data.status)" class="!text-xs font-semibold px-2.5 py-1" />
                            </template>
                        </Column>

                        <!-- Aksi -->
                        <Column header="Aksi" :exportable="false" style="width:10rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1 pr-1">
                                    <template v-if="statusFilter === 'trashed'">
                                        <TableActionButton 
                                            v-if="hasPermission('delete-employee-contracts')" 
                                            :icon="RotateCcw" 
                                            @click="executeRestore(data)" 
                                            title="Pulihkan Kontrak" 
                                            severity="success" 
                                        />
                                        <TableActionButton 
                                            v-if="hasPermission('delete-employee-contracts')" 
                                            :icon="Trash2" 
                                            @click="requestForceDelete(data)" 
                                            title="Hapus Permanen" 
                                            severity="danger" 
                                        />
                                    </template>
                                    <template v-else>
                                        <TableActionButton 
                                            :icon="Eye" 
                                            :href="route('admin.employee-contracts.show', data.contract_id)" 
                                            title="Detail Kontrak" 
                                            severity="secondary" 
                                        />
                                        <TableActionButton 
                                            v-if="hasPermission('edit-employee-contracts')" 
                                            :icon="Edit" 
                                            :href="route('admin.employee-contracts.edit', data.contract_id)" 
                                            title="Edit Kontrak" 
                                            severity="info" 
                                        />
                                        <TableActionButton 
                                            v-if="hasPermission('delete-employee-contracts')" 
                                            :icon="Trash2" 
                                            @click="requestDelete(data)" 
                                            title="Pindahkan ke Tempat Sampah" 
                                            severity="danger" 
                                        />
                                    </template>
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <!-- Mobile Card View -->
                <template #mobile="{ item }">
                    <div class="p-4 space-y-3">
                        <div class="flex justify-between items-start gap-2">
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-white text-sm">
                                    {{ item.employee ? `${item.employee.first_name} ${item.employee.last_name || ''}`.trim() : 'Unknown' }}
                                </p>
                                <p class="text-xs text-gray-500 font-mono mt-0.5">
                                    {{ item.contract_number }} - {{ getTypeLabel(item.contract_type) }}
                                </p>
                            </div>
                            <Tag :value="getStatusLabel(item.status)" :severity="getStatusSeverity(item.status)" class="!text-[10px]" />
                        </div>

                        <div class="text-xs bg-gray-50 dark:bg-gray-800/50 p-2.5 rounded-md border border-gray-150 dark:border-gray-800">
                            <span class="text-gray-500">Masa Berlaku:</span>
                            <span class="block font-semibold mt-0.5 text-gray-800 dark:text-gray-200">
                                {{ formatDateTime(item.start_date) }} - {{ item.end_date ? formatDateTime(item.end_date) : 'Selamanya (PKWTT)' }}
                            </span>
                        </div>

                        <div class="flex gap-2 pt-1 border-t border-gray-100 dark:border-gray-800">
                            <template v-if="statusFilter === 'trashed'">
                                <TableActionButton 
                                    v-if="hasPermission('delete-employee-contracts')" 
                                    :icon="RotateCcw" 
                                    @click="executeRestore(item)" 
                                    title="Pulihkan" 
                                    severity="success" 
                                    class="flex-1 justify-center" 
                                />
                                <TableActionButton 
                                    v-if="hasPermission('delete-employee-contracts')" 
                                    :icon="Trash2" 
                                    @click="requestForceDelete(item)" 
                                    title="Hapus Permanen" 
                                    severity="danger" 
                                    class="flex-1 justify-center" 
                                />
                            </template>
                            <template v-else>
                                <TableActionButton 
                                    :icon="Eye" 
                                    :href="route('admin.employee-contracts.show', item.contract_id)" 
                                    title="Detail" 
                                    severity="secondary" 
                                    class="flex-1 justify-center" 
                                />
                                <TableActionButton 
                                    v-if="hasPermission('edit-employee-contracts')" 
                                    :icon="Edit" 
                                    :href="route('admin.employee-contracts.edit', item.contract_id)" 
                                    title="Edit" 
                                    severity="info" 
                                    class="flex-1 justify-center" 
                                />
                                <TableActionButton 
                                    v-if="hasPermission('delete-employee-contracts')" 
                                    :icon="Trash2" 
                                    @click="requestDelete(item)" 
                                    title="Hapus" 
                                    severity="danger" 
                                    class="flex-1 justify-center" 
                                />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <!-- Paginator -->
            <DataTablePaginator
                v-if="contracts.total > 0"
                :totalRecords="contracts.total"
                :rows="contracts.per_page"
                :first="paginatorFirst"
                @page="onPageChange"
            />
        </div>

        <!-- =========================================================
             SEMANTIC CONFIRMATION BOTTOM SHEET: SOFT DELETE
        ========================================================== -->
        <BottomSheet v-model:visible="showDeleteModal" title="Pindahkan ke Tempat Sampah">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center mb-4 ring-8 ring-red-50/50 dark:ring-red-950/20">
                    <Trash2 :size="28" />
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-2">
                    Pindahkan Kontrak ke Sampah?
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm leading-relaxed mb-4">
                    Apakah Anda yakin ingin memindahkan kontrak <span class="font-semibold text-slate-800 dark:text-slate-200">"{{ contractToDelete?.contract_number }}"</span> ke tempat sampah? Anda dapat memulihkannya kembali kapan saja.
                </p>

                <div class="flex items-center justify-center gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" :disabled="deleteForm.processing" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Ya, Pindahkan ke Sampah" 
                        :icon="Trash2" 
                        severity="danger" 
                        @click="executeDelete" 
                        :isLoading="deleteForm.processing" 
                        class="w-full sm:w-auto !bg-red-600 hover:!bg-red-700 !border-red-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- =========================================================
             SEMANTIC CONFIRMATION BOTTOM SHEET: FORCE DELETE
        ========================================================== -->
        <BottomSheet v-model:visible="showForceDeleteModal" title="Hapus Kontrak Permanen">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center mb-4 ring-8 ring-red-50/50 dark:ring-red-950/20">
                    <AlertTriangle :size="28" />
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-2">
                    Hapus Kontrak Secara Permanen?
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm leading-relaxed mb-2">
                    Apakah Anda yakin ingin menghapus data kontrak <span class="font-semibold text-slate-800 dark:text-slate-200">"{{ contractToDelete?.contract_number }}"</span> secara permanen?
                </p>
                <p class="text-xs text-rose-600 dark:text-rose-400 font-medium mb-4">
                    Semua file dokumen lampiran yang terkait juga akan dihapus. Tindakan ini tidak dapat dibatalkan!
                </p>

                <div class="flex items-center justify-center gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showForceDeleteModal = false" :disabled="deleteForm.processing" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Ya, Hapus Permanen" 
                        :icon="Trash2" 
                        severity="danger" 
                        @click="executeForceDelete" 
                        :isLoading="deleteForm.processing" 
                        class="w-full sm:w-auto !bg-red-600 hover:!bg-red-700 !border-red-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
