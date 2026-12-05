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
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import ViewModeSwitcher from '@/Components/UI/ViewModeSwitcher.vue';
import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Column from 'primevue/column';
import DepartmentTreeNode from './Partials/DepartmentTreeNode.vue';
import { usePermissions } from '@/Admin/Composables/usePermissions';

import { 
    Building2, 
    Layers, 
    FolderTree, 
    Users, 
    CheckCircle2, 
    XCircle, 
    Plus, 
    Edit, 
    Eye,
    Trash2, 
    Search, 
    List, 
    Network, 
    AlertTriangle 
} from 'lucide-vue-next';

const props = defineProps({
    departments: Object,
    departmentTree: {
        type: Array,
        default: () => []
    },
    counts: {
        type: Object,
        default: () => ({ all: 0, active: 0, inactive: 0 })
    },
    kpis: {
        type: Object,
        default: () => ({ total_departments: 0, active_departments: 0, root_departments: 0, total_employees: 0 })
    },
    filters: {
        type: Object,
        default: () => ({ search: '', tab: 'all' })
    },
});

const { hasPermission } = usePermissions();

// Filter & Tab Management
const search = ref(props.filters?.search || '');
const activeTab = ref(props.filters?.tab || 'all');
const viewMode = ref('table'); // 'table' | 'tree'

const tabOptions = computed(() => [
    { label: 'Semua', value: 'all', count: props.counts?.all ?? 0, icon: Layers },
    { label: 'Aktif', value: 'active', count: props.counts?.active ?? 0, icon: CheckCircle2, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Non-aktif', value: 'inactive', count: props.counts?.inactive ?? 0, icon: XCircle, badgeColor: 'bg-slate-500 text-white' },
]);

const viewOptions = [
    { label: 'Daftar Tabel', value: 'table', icon: List },
    { label: 'Struktur Organisasi', value: 'tree', icon: Network },
];

watch(activeTab, (newVal) => {
    router.get(route('admin.departments.index'), {
        tab: newVal === 'all' ? undefined : newVal,
        search: search.value || undefined
    }, { preserveState: true });
});

watch(search, throttle((value) => {
    router.get(route('admin.departments.index'), { 
        search: value || undefined, 
        tab: activeTab.value === 'all' ? undefined : activeTab.value 
    }, { preserveState: true, replace: true });
}, 300));

const onPageChange = (event) => {
    router.get(route('admin.departments.index'), { 
        ...route().params,
        page: event.page + 1, 
        per_page: event.rows, 
        search: search.value || undefined, 
        tab: activeTab.value === 'all' ? undefined : activeTab.value 
    }, { preserveState: true, preserveScroll: true });
};

// Tree handlers
const handleTreeEdit = (node) => {
    router.visit(route('admin.departments.edit', node.id));
};

const handleTreeAddChild = (parent) => {
    router.visit(route('admin.departments.create', { parent_id: parent.id }));
};

// Delete Confirmation Modal State
const showDeleteModal = ref(false);
const deletingDepartment = ref(null);
const isDeleting = ref(false);

const openDeleteModal = (department) => {
    deletingDepartment.value = department;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    if (!deletingDepartment.value) return;
    isDeleting.value = true;

    router.delete(route('admin.departments.destroy', deletingDepartment.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteModal.value = false;
            deletingDepartment.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        }
    });
};

const toggleDepartmentStatus = (department) => {
    router.patch(route('admin.departments.toggle-status', department.id), {}, {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Manajemen Departemen" />

    <AuthenticatedLayout>
        <!-- Page Header -->
        <PageHeader 
            title="Manajemen Departemen" 
            subtitle="Kelola struktur hierarki divisi, unit kerja, dan departemen operasional korporat."
        >
            <Link :href="route('admin.departments.create')" v-if="hasPermission('create-departments')">
                <PrimaryButton :icon="Plus" label="Tambah Departemen" />
            </Link>
        </PageHeader>

        <!-- 4 KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Total Departemen</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-gray-900 dark:text-white">{{ kpis.total_departments || 0 }}</span>
                        <span class="text-xs text-gray-400">Unit</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <Building2 :size="20" />
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Unit Aktif</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ kpis.active_departments || 0 }}</span>
                        <span class="text-xs text-emerald-500 font-medium">Beroperasi</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <CheckCircle2 :size="20" />
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Direktorat / Induk</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-sky-600 dark:text-sky-400">{{ kpis.root_departments || 0 }}</span>
                        <span class="text-xs text-gray-400">Level 0</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-sky-50 dark:bg-sky-900/30 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                    <FolderTree :size="20" />
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Total Karyawan</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-purple-600 dark:text-purple-400">{{ kpis.total_employees || 0 }}</span>
                        <span class="text-xs text-gray-400">Staf Terdata</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                    <Users :size="20" />
                </div>
            </div>
        </div>

        <!-- Jendolan Folder Tab: Indikator Data (Melandai di Kiri, Rata Kanan) -->
        <FolderTabCounter>
            <span v-if="viewMode === 'table'" class="inline-flex items-center leading-normal">Menampilkan: <span class="font-bold text-gray-900 dark:text-white font-mono mx-1">{{ departments.data?.length || 0 }}</span> dari <span class="font-bold text-gray-900 dark:text-white font-mono mx-1">{{ departments.total || 0 }}</span> Departemen</span>
            <span v-else class="inline-flex items-center leading-normal">Total: <span class="font-bold text-gray-900 dark:text-white font-mono mx-1">{{ departments.total || 0 }}</span> Departemen</span>
        </FolderTabCounter>

        <!-- Container Utama Modern Classic ERP -->
        <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none border border-gray-200/90 dark:border-gray-800 shadow-xs relative">
            <!-- Filter Toolbar (Two-tier layout normal/lama) -->
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 rounded-tl-md space-y-3">
                <!-- Baris 1: TabSwitcher & ViewModeSwitcher -->
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <ViewModeSwitcher v-model="viewMode" :options="viewOptions" />
                </div>

                <div class="border-t border-gray-200 dark:border-gray-700/60"></div>

                <!-- Baris 2: Search Input -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4">
                    <div class="w-full sm:w-80">
                        <TextInput 
                            v-model="search" 
                            :leftIcon="Search" 
                            placeholder="Cari nama atau kode departemen..." 
                        />
                    </div>
                </div>
            </div>

            <!-- VIEW MODE 1: Tabel Standar -->
            <div v-if="viewMode === 'table'">
                <ResponsiveTable :items="departments.data || []">
                    <template #desktop>
                        <DataTable :value="departments.data || []" dataKey="id" :paginator="false" hoverableRows>
                            <!-- Kolom Nama Departemen & Hierarki Induk -->
                            <Column field="name" header="Nama Departemen" sortable style="min-width: 16rem">
                                <template #body="{ data }">
                                    <div class="flex items-start gap-2.5">
                                        <div 
                                            class="w-8 h-8 rounded-md flex items-center justify-center shrink-0 mt-0.5"
                                            :class="data.level === 0 ? 'bg-indigo-50 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400' : 'bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400'"
                                        >
                                            <Building2 :size="16" v-if="data.level === 0" />
                                            <Layers :size="16" v-else />
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <Link 
                                                    :href="route('admin.departments.show', data.id)"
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
                                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 flex items-center gap-1.5">
                                                <span v-if="data.parent" class="flex items-center gap-1">
                                                    <span class="text-gray-400">Induk:</span> 
                                                    <span class="font-medium text-gray-700 dark:text-gray-300">{{ data.parent.name }}</span>
                                                </span>
                                                <span v-else class="text-indigo-600 dark:text-indigo-400 font-medium">
                                                    Direktorat Induk (Level 0)
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <!-- Kolom Level Kedalaman -->
                            <Column field="level" header="Tingkat" style="width: 7rem">
                                <template #body="{ data }">
                                    <span 
                                        class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold"
                                        :class="[
                                            data.level === 0 ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300' :
                                            data.level === 1 ? 'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300' :
                                            'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'
                                        ]"
                                    >
                                        Level {{ data.level }}
                                    </span>
                                </template>
                            </Column>

                            <!-- Kolom Karyawan Terdaftar -->
                            <Column field="employees_count" header="Karyawan" style="width: 8rem">
                                <template #body="{ data }">
                                    <div class="flex items-center gap-1.5 text-xs text-gray-700 dark:text-gray-300">
                                        <Users :size="14" class="text-gray-400" />
                                        <span class="font-mono font-bold">{{ data.employees_count || 0 }}</span> Orang
                                    </div>
                                </template>
                            </Column>

                            <!-- Kolom Status Aktif/Nonaktif -->
                            <Column field="is_active" header="Status" style="width: 7rem">
                                <template #body="{ data }">
                                    <button
                                        v-if="hasPermission('edit-departments')"
                                        type="button"
                                        @click="toggleDepartmentStatus(data)"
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
                                        <Link :href="route('admin.departments.show', data.id)">
                                            <TableActionButton :icon="Eye" title="Detail Departemen" severity="secondary" />
                                        </Link>
                                        <Link :href="route('admin.departments.edit', data.id)" v-if="hasPermission('edit-departments')">
                                            <TableActionButton :icon="Edit" title="Edit Departemen" severity="info" />
                                        </Link>
                                        <TableActionButton 
                                            v-if="hasPermission('delete-departments')"
                                            :icon="Trash2" 
                                            @click="openDeleteModal(data)" 
                                            title="Hapus Departemen" 
                                            severity="danger" 
                                        />
                                    </div>
                                </template>
                            </Column>

                            <template #empty>
                                <div class="py-12 text-center">
                                    <Building2 class="mx-auto h-12 w-12 text-gray-300 dark:text-gray-600 mb-3" />
                                    <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Tidak ada departemen ditemukan</h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Coba ubah kata kunci pencarian atau tab filter Anda.</p>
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
                                        <Link :href="route('admin.departments.show', item.id)" class="font-bold text-gray-900 dark:text-white">
                                            {{ item.name }}
                                        </Link>
                                        <span v-if="item.code" class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300">
                                            {{ item.code }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-gray-500 mt-0.5">
                                        {{ item.parent ? `Induk: ${item.parent.name}` : 'Direktorat Utama (Level 0)' }}
                                    </div>
                                </div>
                                <span 
                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold"
                                    :class="item.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                                >
                                    {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between pt-2 border-t border-gray-100 dark:border-gray-800 text-xs text-gray-500">
                                <span>Level: <strong>{{ item.level }}</strong></span>
                                <span>Karyawan: <strong>{{ item.employees_count || 0 }} Orang</strong></span>
                            </div>

                            <div class="flex gap-2 pt-2">
                                <Link :href="route('admin.departments.show', item.id)" class="flex-1">
                                    <TableActionButton :icon="Eye" title="Detail" severity="secondary" class="w-full justify-center" />
                                </Link>
                                <Link :href="route('admin.departments.edit', item.id)" class="flex-1" v-if="hasPermission('edit-departments')">
                                    <TableActionButton :icon="Edit" title="Edit" severity="info" class="w-full justify-center" />
                                </Link>
                                <TableActionButton 
                                    v-if="hasPermission('delete-departments')"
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
                    v-if="departments && departments.total > 0"
                    :totalRecords="departments.total"
                    :rows="departments.per_page"
                    :first="(departments.current_page - 1) * departments.per_page"
                    @page="onPageChange"
                />
            </div>

            <!-- VIEW MODE 2: Bagan Struktur Organisasi (Tree) -->
            <div v-else-if="viewMode === 'tree'" class="p-6">
                <div v-if="departmentTree && departmentTree.length > 0" class="space-y-4">
                    <div class="p-3 bg-blue-50 dark:bg-blue-950/30 rounded-lg border border-blue-200 dark:border-blue-900/50 flex items-center justify-between text-xs text-blue-800 dark:text-blue-300">
                        <span>Pohon struktur organisasi menampilkan unit aktif berjenjang. Klik tanda panah untuk melipat cabang.</span>
                        <Link :href="route('admin.departments.create')" v-if="hasPermission('create-departments')">
                            <span class="font-semibold text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer">+ Tambah Unit Induk</span>
                        </Link>
                    </div>

                    <div class="border border-gray-200 dark:border-gray-800 rounded-md p-4 bg-gray-50/30 dark:bg-gray-900/50 space-y-3">
                        <DepartmentTreeNode 
                            v-for="rootNode in departmentTree" 
                            :key="rootNode.id" 
                            :node="rootNode"
                            :canCreate="hasPermission('create-departments')"
                            :canEdit="hasPermission('edit-departments')"
                            :canDelete="hasPermission('delete-departments')"
                            @edit="handleTreeEdit"
                            @delete="openDeleteModal"
                            @addChild="handleTreeAddChild"
                            @toggleStatus="toggleDepartmentStatus"
                        />
                    </div>
                </div>
                <div v-else class="py-12 text-center">
                    <FolderTree class="mx-auto h-12 w-12 text-gray-300 dark:text-gray-600 mb-3" />
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Belum ada struktur organisasi</h3>
                </div>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus (BottomSheet) -->
        <BottomSheet 
            :show="showDeleteModal" 
            @update:show="val => showDeleteModal = val" 
            title="Konfirmasi Hapus Departemen" 
            maxWidth="32rem"
        >
            <div class="space-y-4">
                <div class="flex items-start gap-3 p-3 bg-red-50 dark:bg-red-950/30 rounded-lg border border-red-200 dark:border-red-900/50">
                    <AlertTriangle class="w-5 h-5 text-red-600 dark:text-red-400 shrink-0 mt-0.5" />
                    <div class="text-sm text-red-800 dark:text-red-300">
                        <p class="font-semibold">Hapus departemen {{ deletingDepartment?.name }}?</p>
                        <p class="text-xs mt-1 text-red-600 dark:text-red-400">
                            Penghapusan hanya diperbolehkan jika unit ini tidak membawahi sub-departemen turunan dan tidak memiliki karyawan aktif.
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
                        <span>{{ isDeleting ? 'Menghapus...' : 'Hapus Departemen' }}</span>
                    </button>
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
