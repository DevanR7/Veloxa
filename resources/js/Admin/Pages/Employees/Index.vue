<script setup>
import { ref, computed } from 'vue';
import { router, Link, Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import { usePermissions } from '@/Admin/Composables/usePermissions';
import { 
    Plus, Edit, Trash2, Search, Eye, Users, UserCheck, 
    Briefcase, Building2, Fingerprint, Activity, 
    ArchiveRestore, Clock, UserX, UserMinus, FileText, 
    AlertTriangle, RotateCcw, Building
} from 'lucide-vue-next';
import throttle from 'lodash/throttle';
import dayjs from 'dayjs';

const props = defineProps({
    employees: Object,
    logs: Object,
    filters: Object,
    tab: String,
    counts: {
        type: Object,
        default: () => ({
            all: 0,
            active: 0,
            probation: 0,
            inactive: 0,
            resigned: 0,
            trashed: 0,
            logs: 0
        })
    },
    kpis: {
        type: Object,
        default: () => ({
            total_employees: 0,
            active_employees: 0,
            probation_employees: 0,
            contract_employees: 0
        })
    },
    departments: {
        type: Array,
        default: () => []
    }
});

const { hasPermission } = usePermissions();

const currentTab = ref(props.filters?.tab || props.tab || 'active');
const search = ref(props.filters?.search || '');
const departmentId = ref(props.filters?.department_id || 'all');
const employmentStatus = ref(props.filters?.employment_status || 'all');

const tabOptions = computed(() => [
    { 
        label: 'Semua', 
        value: 'all', 
        count: props.counts?.all ?? 0,
        icon: Users,
        badgeColor: 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300'
    },
    { 
        label: 'Aktif', 
        value: 'active', 
        count: props.counts?.active ?? 0,
        icon: UserCheck,
        badgeColor: 'bg-emerald-600 text-white'
    },
    { 
        label: 'Masa Percobaan', 
        value: 'probation', 
        count: props.counts?.probation ?? 0,
        icon: Clock,
        badgeColor: 'bg-amber-500 text-white',
        pulse: (props.counts?.probation ?? 0) > 0
    },
    { 
        label: 'Non-Aktif', 
        value: 'inactive', 
        count: props.counts?.inactive ?? 0,
        icon: UserX,
        badgeColor: 'bg-slate-500 text-white'
    },
    { 
        label: 'Resign', 
        value: 'resigned', 
        count: props.counts?.resigned ?? 0,
        icon: UserMinus,
        badgeColor: 'bg-rose-600 text-white'
    },
    { 
        label: 'Terhapus', 
        value: 'trashed', 
        count: props.counts?.trashed ?? 0,
        icon: Trash2,
        badgeColor: 'bg-red-600 text-white'
    },
    { 
        label: 'Log Aktivitas', 
        value: 'logs', 
        count: props.counts?.logs ?? 0,
        icon: Activity,
        badgeColor: 'bg-blue-600 text-white'
    }
]);

const departmentOptions = computed(() => [
    { label: 'Semua Departemen', value: 'all' },
    ...(props.departments || []).map(d => ({ label: d.name, value: d.id }))
]);

const employmentStatusOptions = [
    { label: 'Semua Tipe Ikatan', value: 'all' },
    { label: 'Karyawan Tetap (PKWTT)', value: 'permanent' },
    { label: 'Karyawan Kontrak (PKWT)', value: 'contract' },
    { label: 'Masa Percobaan', value: 'probation' },
    { label: 'Magang', value: 'intern' },
    { label: 'Pekerja Lepas', value: 'freelance' },
    { label: 'Paruh Waktu', value: 'part_time' },
    { label: 'Pekerja Harian', value: 'daily' },
];

const hasActiveFilters = computed(() => {
    return Boolean(
        search.value || 
        (departmentId.value && departmentId.value !== 'all') || 
        (employmentStatus.value && employmentStatus.value !== 'all')
    );
});

const applyFilters = () => {
    const params = { tab: currentTab.value };
    if (search.value) params.search = search.value;
    if (departmentId.value && departmentId.value !== 'all') params.department_id = departmentId.value;
    if (employmentStatus.value && employmentStatus.value !== 'all') params.employment_status = employmentStatus.value;

    router.get(route('admin.employees.index'), params, { preserveState: true, replace: true });
};

const switchTab = (tab) => {
    currentTab.value = tab;
    applyFilters();
};

const searchData = throttle(() => {
    applyFilters();
}, 300);

const resetFilters = () => {
    search.value = '';
    departmentId.value = 'all';
    employmentStatus.value = 'all';
    applyFilters();
};

// Modal BottomSheet confirmation states
const deleteModalOpen = ref(false);
const restoreModalOpen = ref(false);
const selectedEmployee = ref(null);

const confirmDelete = (item) => {
    selectedEmployee.value = item;
    deleteModalOpen.value = true;
};

const executeDelete = () => {
    if (!selectedEmployee.value) return;
    router.delete(route('admin.employees.destroy', selectedEmployee.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteModalOpen.value = false;
            selectedEmployee.value = null;
        }
    });
};

const confirmRestore = (item) => {
    selectedEmployee.value = item;
    restoreModalOpen.value = true;
};

const executeRestore = () => {
    if (!selectedEmployee.value) return;
    router.post(route('admin.employees.restore', selectedEmployee.value.id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            restoreModalOpen.value = false;
            selectedEmployee.value = null;
        }
    });
};

const formatTime = (date) => {
    return date ? dayjs(date).format('DD MMM YYYY, HH:mm') : '-';
};

const getStatusColor = (status) => {
    const colors = {
        'active': 'success',
        'inactive': 'secondary',
        'terminated': 'danger',
        'resigned': 'warning',
    };
    return colors[status] || 'secondary';
};

const getStatusLabel = (status) => {
    const labels = {
        'active': 'Aktif',
        'inactive': 'Non-Aktif',
        'terminated': 'Diberhentikan',
        'resigned': 'Resign',
    };
    return labels[status] || status;
};

const getEmploymentStatusLabel = (status) => {
    const labels = {
        'permanent': 'PKWTT (Tetap)',
        'contract': 'PKWT (Kontrak)',
        'intern': 'Magang',
        'probation': 'Masa Percobaan',
        'freelance': 'Pekerja Lepas',
        'part_time': 'Paruh Waktu',
        'daily': 'Pekerja Harian',
    };
    return labels[status] || status;
};
</script>

<template>
    <Head title="Manajemen Karyawan" />

    <AuthenticatedLayout>
        <PageHeader title="Manajemen Karyawan" subtitle="Kelola data induk karyawan, riwayat status, dan informasi personal.">
            <Link :href="route('admin.employees.create')" v-if="hasPermission('create-employees')">
                <PrimaryButton label="Tambah Karyawan" :icon="Plus" />
            </Link>
        </PageHeader>

        <!-- 4 KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <!-- Card 1: Total Karyawan -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Total Karyawan</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-gray-900 dark:text-white">{{ kpis.total_employees || counts.all || 0 }}</span>
                        <span class="text-xs text-gray-400">Orang</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <Users :size="20" />
                </div>
            </div>

            <!-- Card 2: Karyawan Aktif -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Karyawan Aktif</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ kpis.active_employees || counts.active || 0 }}</span>
                        <span class="text-xs text-emerald-500 font-medium">Bekerja</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <UserCheck :size="20" />
                </div>
            </div>

            <!-- Card 3: Masa Percobaan (Clickable to switch tab) -->
            <div 
                @click="switchTab('probation')" 
                class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between cursor-pointer hover:border-amber-300 dark:hover:border-amber-700 transition-colors"
                title="Klik untuk melihat karyawan masa percobaan"
            >
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Masa Percobaan</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-amber-600 dark:text-amber-400">{{ kpis.probation_employees || counts.probation || 0 }}</span>
                        <span class="text-xs text-amber-500 font-medium">Evaluasi</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <Clock :size="20" />
                </div>
            </div>

            <!-- Card 4: Pegawai Kontrak -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Pegawai Kontrak</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-purple-600 dark:text-purple-400">{{ kpis.contract_employees || 0 }}</span>
                        <span class="text-xs text-gray-400">PKWT</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                    <FileText :size="20" />
                </div>
            </div>
        </div>

        <!-- Jendolan Folder Tab: Indikator Data (Melandai di Kiri, Rata Kanan) -->
        <FolderTabCounter 
            v-if="currentTab !== 'logs' && employees"
            :current="employees.data?.length || 0" 
            :total="employees.total || 0" 
            label="Pegawai" 
        />

        <!-- Container Utama Modern Classic ERP -->
        <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none border border-gray-200/90 dark:border-gray-800 shadow-xs relative">
            <!-- 2-Tier Filter Toolbar (Normal/Lama) -->
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 rounded-tl-md space-y-3">
                <!-- Baris 1: TabSwitcher Normal -->
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <TabSwitcher v-model="currentTab" :options="tabOptions" @update:modelValue="switchTab" />
                </div>

                <!-- Divider -->
                <div class="border-t border-gray-200 dark:border-gray-700/60"></div>

                <!-- Baris 2: Search, Department Filter, Employment Status Filter & Reset -->
                <div v-if="currentTab !== 'logs'" class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <div class="w-full sm:w-72 lg:w-80 shrink-0">
                        <TextInput 
                            v-model="search" 
                            :leftIcon="Search" 
                            placeholder="Cari NIK, nama, atau email..." 
                            @input="searchData" 
                        />
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div class="w-full sm:w-48">
                            <SelectInput
                                v-model="departmentId"
                                :options="departmentOptions"
                                optionLabel="label"
                                optionValue="value"
                                placeholder="Departemen..."
                                :showClear="false"
                                :filter="true"
                                @change="applyFilters"
                            />
                        </div>

                        <div class="w-full sm:w-52">
                            <SelectInput
                                v-model="employmentStatus"
                                :options="employmentStatusOptions"
                                optionLabel="label"
                                optionValue="value"
                                placeholder="Tipe Ikatan..."
                                :showClear="false"
                                :filter="false"
                                @change="applyFilters"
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

            <!-- Table Content for Employees -->
            <template v-if="currentTab !== 'logs'">
                <ResponsiveTable :items="employees?.data || []">
                    <template #desktop>
                        <DataTable :value="employees?.data || []" dataKey="id" :paginator="false" hoverableRows>
                            <Column field="employee_code" header="NIK" sortable style="width: 8rem">
                                <template #body="{ data }">
                                    <div class="flex items-center gap-1.5">
                                        <Fingerprint class="w-4 h-4 text-gray-400 shrink-0" />
                                        <span class="font-medium font-mono text-gray-900 dark:text-gray-100 text-xs">{{ data.employee_code }}</span>
                                    </div>
                                </template>
                            </Column>

                            <Column field="first_name" header="Nama Karyawan" sortable>
                                <template #body="{ data }">
                                    <div class="flex items-center gap-3">
                                        <div class="h-9 w-9 rounded-full bg-indigo-100 dark:bg-indigo-900/50 flex items-center justify-center text-indigo-600 dark:text-indigo-400 font-bold shrink-0 text-sm shadow-2xs">
                                            {{ data.first_name ? data.first_name.charAt(0).toUpperCase() : '?' }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-semibold text-gray-900 dark:text-gray-100 truncate">
                                                {{ data.first_name }} {{ data.last_name || '' }}
                                            </div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400 truncate">
                                                {{ data.email || '-' }}
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <Column header="Posisi & Penempatan">
                                <template #body="{ data }">
                                    <div class="flex items-center gap-1.5 text-sm text-gray-900 dark:text-gray-100 font-medium">
                                        <Briefcase class="w-3.5 h-3.5 text-gray-400 shrink-0" />
                                        <span>{{ data.job_title?.name || '-' }}</span>
                                    </div>
                                    <div class="flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400 mt-1">
                                        <Building2 class="w-3.5 h-3.5 text-gray-400 shrink-0" />
                                        <span>{{ data.department?.name || '-' }}</span>
                                    </div>
                                </template>
                            </Column>

                            <Column field="status" header="Status">
                                <template #body="{ data }">
                                    <div class="flex flex-col gap-1 items-start">
                                        <Tag :value="getStatusLabel(data.status)" :severity="getStatusColor(data.status)" />
                                        <span class="text-xs text-gray-500 dark:text-gray-400 font-medium">
                                            {{ getEmploymentStatusLabel(data.employment_status) }}
                                        </span>
                                    </div>
                                </template>
                            </Column>

                            <Column header="Aksi" :exportable="false" style="width: 9rem" alignFrozen="right" frozen>
                                <template #body="{ data }">
                                    <div class="flex items-center justify-end gap-1 pr-2">
                                        <template v-if="currentTab !== 'trashed'">
                                            <Link :href="route('admin.employees.show', data.id)">
                                                <TableActionButton :icon="Eye" title="Detail" severity="secondary" />
                                            </Link>
                                            <Link :href="route('admin.employees.edit', data.id)" v-if="hasPermission('edit-employees')">
                                                <TableActionButton :icon="Edit" title="Edit" severity="info" />
                                            </Link>
                                            <TableActionButton 
                                                v-if="hasPermission('delete-employees')" 
                                                :icon="Trash2" 
                                                @click="confirmDelete(data)" 
                                                title="Hapus" 
                                                severity="danger" 
                                            />
                                        </template>
                                        <template v-else>
                                            <TableActionButton 
                                                v-if="hasPermission('delete-employees')" 
                                                :icon="ArchiveRestore" 
                                                @click="confirmRestore(data)" 
                                                title="Pulihkan" 
                                                severity="warn" 
                                            />
                                        </template>
                                    </div>
                                </template>
                            </Column>

                            <template #empty>
                                <div class="py-12 text-center">
                                    <Users class="mx-auto h-12 w-12 text-gray-300 dark:text-gray-600 mb-3" />
                                    <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Tidak ada data karyawan</h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Coba sesuaikan kata kunci pencarian atau filter Anda.</p>
                                </div>
                            </template>
                        </DataTable>
                    </template>

                    <template #mobile="{ item }">
                        <div class="p-4 space-y-3">
                            <div class="flex items-start gap-3">
                                <div class="h-10 w-10 rounded-full bg-indigo-100 dark:bg-indigo-900/50 flex items-center justify-center text-indigo-600 dark:text-indigo-400 font-bold shrink-0 text-base shadow-2xs">
                                    {{ item.first_name ? item.first_name.charAt(0).toUpperCase() : '?' }}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex justify-between items-start">
                                        <p class="font-semibold text-gray-900 dark:text-white truncate">
                                            {{ item.first_name }} {{ item.last_name || '' }}
                                        </p>
                                        <Tag :value="getStatusLabel(item.status)" :severity="getStatusColor(item.status)" />
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 font-mono">{{ item.employee_code }} &bull; {{ item.email || '-' }}</p>
                                </div>
                            </div>
                            
                            <div class="bg-gray-50 dark:bg-gray-800/50 rounded-lg p-3 text-xs grid grid-cols-2 gap-2 border border-gray-100 dark:border-gray-800">
                                <div>
                                    <span class="text-gray-500 block text-[11px] mb-0.5">Departemen</span>
                                    <span class="font-medium text-gray-900 dark:text-gray-100">{{ item.department?.name || '-' }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-500 block text-[11px] mb-0.5">Jabatan</span>
                                    <span class="font-medium text-gray-900 dark:text-gray-100">{{ item.job_title?.name || '-' }}</span>
                                </div>
                                <div class="col-span-2 pt-1 border-t border-gray-150 dark:border-gray-700/50 flex justify-between items-center">
                                    <span class="text-gray-500 text-[11px]">Tipe Ikatan:</span>
                                    <span class="font-medium text-gray-900 dark:text-gray-100">{{ getEmploymentStatusLabel(item.employment_status) }}</span>
                                </div>
                            </div>

                            <div class="flex gap-2 pt-1">
                                <template v-if="currentTab !== 'trashed'">
                                    <Link :href="route('admin.employees.show', item.id)" class="flex-1">
                                        <TableActionButton :icon="Eye" title="Detail" severity="secondary" class="w-full justify-center" />
                                    </Link>
                                    <Link :href="route('admin.employees.edit', item.id)" class="flex-1" v-if="hasPermission('edit-employees')">
                                        <TableActionButton :icon="Edit" title="Edit" severity="info" class="w-full justify-center" />
                                    </Link>
                                    <TableActionButton 
                                        v-if="hasPermission('delete-employees')" 
                                        :icon="Trash2" 
                                        @click="confirmDelete(item)" 
                                        title="Hapus" 
                                        severity="danger" 
                                        class="flex-1 justify-center" 
                                    />
                                </template>
                                <template v-else>
                                    <TableActionButton 
                                        v-if="hasPermission('delete-employees')" 
                                        :icon="ArchiveRestore" 
                                        @click="confirmRestore(item)" 
                                        title="Pulihkan" 
                                        severity="warn" 
                                        class="flex-1 justify-center" 
                                    />
                                </template>
                            </div>
                        </div>
                    </template>
                </ResponsiveTable>

                <DataTablePaginator
                    v-if="employees && employees.total > 0"
                    :totalRecords="employees.total"
                    :rows="employees.per_page"
                    :first="(employees.current_page - 1) * employees.per_page"
                    @page="(e) => router.get(route('admin.employees.index'), { search: search, tab: currentTab, department_id: departmentId, employment_status: employmentStatus, page: e.page + 1, per_page: e.rows }, { preserveState: true })"
                />
            </template>
            
            <!-- Logs Tab View -->
            <template v-else-if="currentTab === 'logs'">
                <div class="p-4 overflow-x-auto">
                    <DataTable :value="logs?.data || []" dataKey="id" :paginator="false" hoverableRows v-if="logs && logs.data && logs.data.length > 0">
                        <Column field="created_at" header="Waktu" sortable style="width: 12rem">
                            <template #body="{ data }">
                                <div class="text-xs font-mono text-gray-900 dark:text-gray-100">{{ formatTime(data.created_at) }}</div>
                            </template>
                        </Column>
                        <Column field="action" header="Aksi" style="width: 8rem">
                            <template #body="{ data }">
                                <Tag :value="data.action" :severity="data.action === 'created' ? 'success' : (data.action === 'updated' ? 'info' : (data.action === 'deleted' ? 'danger' : 'warning'))" />
                            </template>
                        </Column>
                        <Column header="Pengguna" style="width: 12rem">
                            <template #body="{ data }">
                                <div class="text-xs text-gray-900 dark:text-gray-100 font-medium">{{ data.user?.full_name || 'System' }}</div>
                            </template>
                        </Column>
                        <Column field="description" header="Deskripsi">
                            <template #body="{ data }">
                                <div class="text-xs text-gray-600 dark:text-gray-400 max-w-sm truncate" :title="data.description">{{ data.description }}</div>
                            </template>
                        </Column>
                    </DataTable>
                    <div v-else class="text-center py-12 text-gray-500">
                        <Activity class="mx-auto h-12 w-12 text-gray-300 dark:text-gray-600 mb-3" />
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Belum ada riwayat aktivitas</h3>
                    </div>
                    
                    <DataTablePaginator
                        v-if="logs && logs.total > 0"
                        :totalRecords="logs.total"
                        :rows="logs.per_page"
                        :first="(logs.current_page - 1) * logs.per_page"
                        @page="(e) => router.get(route('admin.employees.index'), { tab: 'logs', page: e.page + 1, per_page: e.rows }, { preserveState: true })"
                    />
                </div>
            </template>
        </div>

        <!-- Modal Konfirmasi Hapus (BottomSheet) -->
        <BottomSheet :show="deleteModalOpen" @update:show="val => deleteModalOpen = val" title="Konfirmasi Hapus Karyawan" maxWidth="32rem">
            <div class="space-y-4">
                <div class="flex items-start gap-3 p-3 bg-red-50 dark:bg-red-950/30 rounded-lg border border-red-200 dark:border-red-900/50">
                    <AlertTriangle class="w-5 h-5 text-red-600 dark:text-red-400 shrink-0 mt-0.5" />
                    <div class="text-sm text-red-800 dark:text-red-300">
                        <p class="font-semibold">Apakah Anda yakin ingin menghapus data karyawan ini?</p>
                        <p class="text-xs mt-1 text-red-600 dark:text-red-400">
                            Data karyawan <strong class="text-gray-900 dark:text-white">{{ selectedEmployee?.first_name }} {{ selectedEmployee?.last_name || '' }} ({{ selectedEmployee?.employee_code }})</strong> akan dipindahkan ke Tempat Sampah.
                        </p>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="deleteModalOpen = false" />
                    <button
                        type="button"
                        @click="executeDelete"
                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-md font-semibold text-xs shadow-xs transition-colors cursor-pointer"
                    >
                        <Trash2 class="w-4 h-4" />
                        Hapus Karyawan
                    </button>
                </div>
            </div>
        </BottomSheet>

        <!-- Modal Konfirmasi Pulihkan (BottomSheet) -->
        <BottomSheet :show="restoreModalOpen" @update:show="val => restoreModalOpen = val" title="Konfirmasi Pemulihan Karyawan" maxWidth="32rem">
            <div class="space-y-4">
                <div class="flex items-start gap-3 p-3 bg-emerald-50 dark:bg-emerald-950/30 rounded-lg border border-emerald-200 dark:border-emerald-900/50">
                    <ArchiveRestore class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" />
                    <div class="text-sm text-emerald-800 dark:text-emerald-300">
                        <p class="font-semibold">Pulihkan data karyawan ini?</p>
                        <p class="text-xs mt-1 text-emerald-700 dark:text-emerald-400">
                            Data karyawan <strong class="text-gray-900 dark:text-white">{{ selectedEmployee?.first_name }} {{ selectedEmployee?.last_name || '' }} ({{ selectedEmployee?.employee_code }})</strong> akan dikembalikan ke daftar aktif.
                        </p>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="restoreModalOpen = false" />
                    <PrimaryButton label="Pulihkan Karyawan" :icon="ArchiveRestore" @click="executeRestore" />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
