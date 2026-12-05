<script setup>
import { ref, computed, watch } from 'vue';
import { router, Link, Head } from '@inertiajs/vue3';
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
import { usePermissions } from '@/Admin/Composables/usePermissions';

import { 
    Briefcase, 
    Layers, 
    Award, 
    Users, 
    CheckCircle2, 
    XCircle, 
    Plus, 
    Edit, 
    Eye,
    Trash2, 
    Search, 
    RotateCcw,
    Coins, 
    AlertTriangle 
} from 'lucide-vue-next';

const props = defineProps({
    jobTitles: Object,
    counts: {
        type: Object,
        default: () => ({ all: 0, active: 0, inactive: 0 })
    },
    kpis: {
        type: Object,
        default: () => ({ total_job_titles: 0, active_job_titles: 0, managerial_titles: 0, total_employees: 0 })
    },
    filters: {
        type: Object,
        default: () => ({ search: '', tab: 'all', level: '' })
    },
    levelFilterOptions: {
        type: Array,
        default: () => []
    },
});

const { hasPermission } = usePermissions();

// Filter & Tab Management
const search = ref(props.filters?.search || '');
const activeTab = ref(props.filters?.tab || 'all');
const selectedLevel = ref(props.filters?.level || '');

const tabOptions = computed(() => [
    { label: 'Semua', value: 'all', count: props.counts?.all ?? 0, icon: Layers },
    { label: 'Aktif', value: 'active', count: props.counts?.active ?? 0, icon: CheckCircle2, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Non-aktif', value: 'inactive', count: props.counts?.inactive ?? 0, icon: XCircle, badgeColor: 'bg-slate-500 text-white' },
]);

const hasActiveFilters = computed(() => {
    return Boolean(search.value || selectedLevel.value);
});

const triggerFilter = throttle(() => {
    router.get(route('admin.job-titles.index'), {
        tab: activeTab.value === 'all' ? undefined : activeTab.value,
        search: search.value || undefined,
        level: selectedLevel.value || undefined
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true
    });
}, 300);

watch([activeTab, selectedLevel], () => {
    triggerFilter();
});

watch(search, () => {
    triggerFilter();
});

const resetFilters = () => {
    search.value = '';
    selectedLevel.value = '';
    triggerFilter();
};

const onPageChange = (event) => {
    router.get(route('admin.job-titles.index'), { 
        ...route().params,
        page: event.page + 1, 
        per_page: event.rows, 
        search: search.value || undefined, 
        tab: activeTab.value === 'all' ? undefined : activeTab.value,
        level: selectedLevel.value || undefined 
    }, { preserveState: true, preserveScroll: true });
};

// Delete Confirmation Modal State
const showDeleteModal = ref(false);
const deletingJobTitle = ref(null);
const isDeleting = ref(false);

const openDeleteModal = (jobTitle) => {
    deletingJobTitle.value = jobTitle;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    if (!deletingJobTitle.value) return;
    isDeleting.value = true;

    router.delete(route('admin.job-titles.destroy', deletingJobTitle.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteModal.value = false;
            deletingJobTitle.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        }
    });
};

const toggleJobTitleStatus = (jobTitle) => {
    router.patch(route('admin.job-titles.toggle-status', jobTitle.id), {}, {
        preserveScroll: true,
    });
};

const getLevelBadge = (level) => {
    switch (level) {
        case 5:
            return { label: 'Level 5: Direktur', class: 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300' };
        case 4:
            return { label: 'Level 4: Manajer', class: 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300' };
        case 3:
            return { label: 'Level 3: Supervisor', class: 'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300' };
        case 2:
            return { label: 'Level 2: Senior Staff', class: 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300' };
        default:
            return { label: 'Level 1: Staff', class: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' };
    }
};

const formatCurrency = (val) => {
    if (!val || val == 0) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);
};
</script>

<template>
    <Head title="Manajemen Jabatan" />

    <AuthenticatedLayout>
        <!-- Page Header -->
        <PageHeader 
            title="Manajemen Jabatan" 
            subtitle="Kelola data posisi kerja, grading tingkatan level, dan standar rentang kompensasi gaji."
        >
            <Link :href="route('admin.job-titles.create')" v-if="hasPermission('create-job-titles')">
                <PrimaryButton :icon="Plus" label="Tambah Jabatan" />
            </Link>
        </PageHeader>

        <!-- 4 KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Total Jabatan</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-gray-900 dark:text-white">{{ kpis.total_job_titles || 0 }}</span>
                        <span class="text-xs text-gray-400">Posisi</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <Briefcase :size="20" />
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Jabatan Aktif</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ kpis.active_job_titles || 0 }}</span>
                        <span class="text-xs text-emerald-500 font-medium">Tersedia</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <CheckCircle2 :size="20" />
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Level Manajerial</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-amber-600 dark:text-amber-400">{{ kpis.managerial_titles || 0 }}</span>
                        <span class="text-xs text-gray-400">Level 4-5</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <Award :size="20" />
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Karyawan Terikat</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-purple-600 dark:text-purple-400">{{ kpis.total_employees || 0 }}</span>
                        <span class="text-xs text-gray-400">Orang</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                    <Users :size="20" />
                </div>
            </div>
        </div>

        <!-- Jendolan Folder Tab: Indikator Data (Melandai di Kiri, Rata Kanan) -->
        <FolderTabCounter 
            :current="jobTitles.data?.length || 0" 
            :total="jobTitles.total || 0" 
            label="Jabatan" 
        />

        <!-- Container Utama Modern Classic ERP -->
        <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none border border-gray-200/90 dark:border-gray-800 shadow-xs relative">
            <!-- Filter Toolbar (Two-tier layout normal/lama) -->
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 rounded-tl-md space-y-3">
                <!-- Baris 1: TabSwitcher Normal -->
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                </div>

                <div class="border-t border-gray-200 dark:border-gray-700/60"></div>

                <!-- Baris 2: Search, Level Select Filter & Reset -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <div class="w-full sm:w-80">
                        <TextInput 
                            v-model="search" 
                            :leftIcon="Search" 
                            placeholder="Cari nama atau kode jabatan..." 
                        />
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="w-full sm:w-64">
                            <SelectInput
                                v-model="selectedLevel"
                                :options="levelFilterOptions"
                                optionLabel="label"
                                optionValue="value"
                                placeholder="Filter Level..."
                                :showClear="false"
                                :filter="false"
                            />
                        </div>

                        <button
                            v-if="hasActiveFilters"
                            type="button"
                            @click="resetFilters"
                            class="inline-flex items-center gap-1 px-3 py-2 text-xs font-semibold text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-md shadow-2xs hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors cursor-pointer"
                            title="Reset Filter"
                        >
                            <RotateCcw :size="14" />
                            <span>Reset</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tabel Standar -->
            <ResponsiveTable :items="jobTitles.data || []">
                <template #desktop>
                    <DataTable :value="jobTitles.data || []" dataKey="id" :paginator="false" hoverableRows>
                        <!-- Kolom Nama Jabatan & Kode -->
                        <Column field="name" header="Nama Posisi Jabatan" sortable style="min-width: 16rem">
                            <template #body="{ data }">
                                <div class="flex items-start gap-2.5">
                                    <div class="w-8 h-8 rounded-md bg-indigo-50 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 mt-0.5">
                                        <Briefcase :size="16" />
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <Link 
                                                :href="route('admin.job-titles.show', data.id)"
                                                class="font-semibold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors"
                                            >
                                                {{ data.name }}
                                            </Link>
                                            <span 
                                                v-if="data.code" 
                                                class="inline-block px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700"
                                            >
                                                {{ data.code }}
                                            </span>
                                        </div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 line-clamp-1">
                                            {{ data.description || 'Tidak ada deskripsi' }}
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Level / Grade -->
                        <Column field="level" header="Level Grade" sortable style="width: 10rem">
                            <template #body="{ data }">
                                <span 
                                    class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold"
                                    :class="getLevelBadge(data.level).class"
                                >
                                    {{ getLevelBadge(data.level).label }}
                                </span>
                            </template>
                        </Column>

                        <!-- Kolom Standar Rentang Gaji -->
                        <Column header="Standar Rentang Gaji" style="min-width: 13rem">
                            <template #body="{ data }">
                                <div class="text-xs font-mono font-semibold text-gray-900 dark:text-white">
                                    {{ data.salary_range || (formatCurrency(data.min_salary) + ' - ' + formatCurrency(data.max_salary)) }}
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Karyawan Terkait -->
                        <Column field="employees_count" header="Karyawan" style="width: 8rem">
                            <template #body="{ data }">
                                <div class="flex items-center gap-1.5 text-xs text-gray-700 dark:text-gray-300">
                                    <Users :size="14" class="text-gray-400" />
                                    <span class="font-mono font-bold">{{ data.employees_count || 0 }}</span> Orang
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Status Aktif -->
                        <Column field="is_active" header="Status" style="width: 7rem">
                            <template #body="{ data }">
                                <button
                                    v-if="hasPermission('edit-job-titles')"
                                    type="button"
                                    @click="toggleJobTitleStatus(data)"
                                    class="cursor-pointer transition-transform active:scale-95"
                                    :title="data.is_active ? 'Klik untuk nonaktifkan' : 'Klik untuk aktifkan'"
                                >
                                    <span 
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold"
                                        :class="data.is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400'"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full" :class="data.is_active ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                                        {{ data.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </button>
                                <span 
                                    v-else
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold"
                                    :class="data.is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400'"
                                >
                                    {{ data.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </template>
                        </Column>

                        <!-- Kolom Aksi -->
                        <Column header="Aksi" style="width: 9rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5">
                                    <Link :href="route('admin.job-titles.show', data.id)">
                                        <TableActionButton :icon="Eye" title="Detail Jabatan" severity="secondary" />
                                    </Link>
                                    <Link :href="route('admin.job-titles.edit', data.id)" v-if="hasPermission('edit-job-titles')">
                                        <TableActionButton :icon="Edit" title="Edit Jabatan" severity="info" />
                                    </Link>
                                    <TableActionButton 
                                        v-if="hasPermission('delete-job-titles')"
                                        :icon="Trash2" 
                                        @click="openDeleteModal(data)" 
                                        title="Hapus Jabatan" 
                                        severity="danger" 
                                    />
                                </div>
                            </template>
                        </Column>

                        <template #empty>
                            <div class="py-12 text-center">
                                <Briefcase class="mx-auto h-12 w-12 text-gray-300 dark:text-gray-600 mb-3" />
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Tidak ada jabatan ditemukan</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Coba ubah kata kunci pencarian atau filter level Anda.</p>
                            </div>
                        </template>
                    </DataTable>
                </template>

                <!-- Mobile Card View -->
                <template #mobile="{ item }">
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <Link :href="route('admin.job-titles.show', item.id)" class="font-bold text-gray-900 dark:text-white">
                                        {{ item.name }}
                                    </Link>
                                    <span v-if="item.code" class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300">
                                        {{ item.code }}
                                    </span>
                                </div>
                                <div class="text-xs text-gray-500 mt-1">
                                    <span :class="getLevelBadge(item.level).class" class="px-1.5 py-0.5 rounded font-semibold text-[11px]">
                                        {{ getLevelBadge(item.level).label }}
                                    </span>
                                </div>
                            </div>
                            <span 
                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold"
                                :class="item.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                            >
                                {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>

                        <div class="pt-2 border-t border-gray-100 dark:border-gray-800 text-xs text-gray-500 flex justify-between items-center">
                            <span>Gaji: <strong class="font-mono text-gray-800 dark:text-gray-200">{{ item.salary_range }}</strong></span>
                            <span>Staf: <strong>{{ item.employees_count || 0 }} Orang</strong></span>
                        </div>

                        <div class="flex gap-2 pt-2">
                            <Link :href="route('admin.job-titles.show', item.id)" class="flex-1">
                                <TableActionButton :icon="Eye" title="Detail" severity="secondary" class="w-full justify-center" />
                            </Link>
                            <Link :href="route('admin.job-titles.edit', item.id)" class="flex-1" v-if="hasPermission('edit-job-titles')">
                                <TableActionButton :icon="Edit" title="Edit" severity="info" class="w-full justify-center" />
                            </Link>
                            <TableActionButton 
                                v-if="hasPermission('delete-job-titles')"
                                :icon="Trash2" 
                                @click="openDeleteModal(item)" 
                                title="Hapus" 
                                severity="danger" 
                                class="flex-1 justify-center" 
                            />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator
                v-if="jobTitles && jobTitles.total > 0"
                :totalRecords="jobTitles.total"
                :rows="jobTitles.per_page"
                :first="(jobTitles.current_page - 1) * jobTitles.per_page"
                @page="onPageChange"
            />
        </div>

        <!-- Modal Konfirmasi Hapus (BottomSheet) -->
        <BottomSheet 
            :show="showDeleteModal" 
            @update:show="val => showDeleteModal = val" 
            title="Konfirmasi Hapus Jabatan" 
            maxWidth="32rem"
        >
            <div class="space-y-4">
                <div class="flex items-start gap-3 p-3 bg-red-50 dark:bg-red-950/30 rounded-lg border border-red-200 dark:border-red-900/50">
                    <AlertTriangle class="w-5 h-5 text-red-600 dark:text-red-400 shrink-0 mt-0.5" />
                    <div class="text-sm text-red-800 dark:text-red-300">
                        <p class="font-semibold">Hapus jabatan {{ deletingJobTitle?.name }}?</p>
                        <p class="text-xs mt-1 text-red-600 dark:text-red-400">
                            Penghapusan hanya diperbolehkan jika posisi ini tidak sedang dipegang oleh karyawan aktif.
                        </p>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" :disabled="isDeleting" />
                    <button
                        type="button"
                        @click="executeDelete"
                        :disabled="isDeleting"
                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-md font-semibold text-xs shadow-xs transition-colors cursor-pointer disabled:opacity-50"
                    >
                        <Trash2 class="w-4 h-4" />
                        <span>{{ isDeleting ? 'Menghapus...' : 'Hapus Jabatan' }}</span>
                    </button>
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
