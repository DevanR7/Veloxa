<script setup>
import { ref } from 'vue';
import { router, Link, Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import { Plus, Edit, Trash2, Search, Eye, Users, Briefcase, Building, Fingerprint, Activity, ArchiveRestore, Clock, Filter } from 'lucide-vue-next';
import throttle from 'lodash/throttle';
import dayjs from 'dayjs';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';

const props = defineProps({
    employees: Object,
    logs: Object,
    filters: Object,
    tab: String,
});

const tabOptions = [
    { label: 'Daftar Karyawan', value: 'active', icon: Users },
    { label: 'Tempat Sampah', value: 'trashed', icon: Trash2 },
    { label: 'Riwayat Aktivitas', value: 'logs', icon: Activity }
];

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || 'all');

const statusFilterOptions = [
    { label: 'Semua Status', value: 'all' },
    { label: 'Aktif', value: 'active' },
    { label: 'Non-Aktif', value: 'inactive' },
    { label: 'Resign', value: 'resigned' },
    { label: 'Diberhentikan', value: 'terminated' }
];

const searchData = throttle(() => {
    const params = { search: search.value, tab: currentTab.value };
    if (currentTab.value === 'active') {
        params.status = status.value;
    }
    router.get(route('admin.employees.index'), params, { preserveState: true, replace: true });
}, 300);

const currentTab = ref(props.tab || 'active');

const switchTab = (tab) => {
    const params = { tab: tab };
    if (tab === 'active') {
        params.status = status.value;
    }
    router.get(route('admin.employees.index'), params, { preserveState: true, replace: true });
};

const filterStatus = () => {
    router.get(route('admin.employees.index'), {
        tab: currentTab.value,
        search: search.value,
        status: status.value
    }, { preserveState: true, replace: true });
};

const deleteEmployee = (id) => {
    if (confirm('Apakah Anda yakin ingin menghapus data karyawan ini?')) {
        router.delete(route('admin.employees.destroy', id), {
            preserveScroll: true
        });
    }
};

const restoreEmployee = (id) => {
    if (confirm('Apakah Anda yakin ingin memulihkan data karyawan ini?')) {
        router.post(route('admin.employees.restore', id), {}, {
            preserveScroll: true
        });
    }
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
        'permanent': 'Karyawan Tetap (PKWTT)',
        'contract': 'Karyawan Kontrak (PKWT)',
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
        <PageHeader title="Manajemen Karyawan" subtitle="Kelola data induk karyawan, riwayat, dan informasi personal.">
            <Link :href="route('admin.employees.create')" v-if="$page.props.auth.user?.permissions.includes('create-employees')">
                <PrimaryButton label="Tambah Karyawan" :icon="Plus" />
            </Link>
        </PageHeader>

        <CardWrapper>
            <!-- Tab Switcher -->
            <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30">
                <TabSwitcher
                    v-model="currentTab"
                    :options="tabOptions"
                    @update:modelValue="switchTab"
                />
            </div>

            <!-- Filters & Search Toolbar -->
            <div v-if="currentTab === 'active' || currentTab === 'trashed'" class="p-4 border-b border-gray-150 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center justify-end gap-3 bg-white dark:bg-gray-900">
                <div v-if="currentTab === 'active'" class="w-full sm:w-48 shrink-0">
                    <SelectInput
                        v-model="status"
                        :options="statusFilterOptions"
                        optionLabel="label"
                        optionValue="value"
                        placeholder="Pilih Status..."
                        :showClear="false"
                        :filter="false"
                        @change="filterStatus"
                    />
                </div>
                <div class="w-full sm:w-64 lg:w-80 shrink-0">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari NIK atau Nama..." @input="searchData" />
                </div>
            </div>

            <template v-if="currentTab === 'active' || currentTab === 'trashed'">
            <ResponsiveTable :items="employees?.data || []">
                <template #desktop>
                    <DataTable :value="employees?.data || []" dataKey="id" :paginator="false" hoverableRows>
                        <Column field="employee_code" header="NIK" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-1.5">
                                    <Fingerprint class="w-4 h-4 text-gray-400 shrink-0" />
                                    <span class="font-medium text-gray-900 dark:text-gray-100">{{ data.employee_code }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column field="first_name" header="Nama Karyawan" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-3">
                                    <div class="h-8 w-8 rounded-full bg-indigo-100 dark:bg-indigo-900/50 flex items-center justify-center text-indigo-600 dark:text-indigo-400 font-bold shrink-0">
                                        {{ data.first_name.charAt(0) }}
                                    </div>
                                    <div>
                                        <div class="font-medium text-gray-900 dark:text-gray-100">{{ data.first_name }} {{ data.last_name }}</div>
                                        <div class="text-xs text-gray-500">{{ data.email || '-' }}</div>
                                    </div>
                                </div>
                            </template>
                        </Column>
                        <Column header="Posisi">
                            <template #body="{ data }">
                                <div class="flex items-center gap-1.5 text-sm text-gray-900 dark:text-gray-100 font-medium">
                                    <Briefcase class="w-3.5 h-3.5 text-gray-400 shrink-0" />
                                    <span>{{ data.job_title?.name || '-' }}</span>
                                </div>
                                <div class="flex items-center gap-1.5 text-xs text-gray-500 mt-1">
                                    <Building class="w-3.5 h-3.5 text-gray-400 shrink-0" />
                                    <span>{{ data.department?.name || '-' }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column field="status" header="Status">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1 items-start">
                                    <Tag :value="getStatusLabel(data.status)" :severity="getStatusColor(data.status)" />
                                    <span class="text-xs text-gray-500">{{ getEmploymentStatusLabel(data.employment_status) }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column header="Aksi" :exportable="false" style="width: 10rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <template v-if="currentTab === 'active'">
                                        <Link :href="route('admin.employees.show', data.id)">
                                            <TableActionButton :icon="Eye" title="Detail" severity="secondary" />
                                        </Link>
                                        <Link :href="route('admin.employees.edit', data.id)" v-if="$page.props.auth.user?.permissions.includes('edit-employees')">
                                            <TableActionButton :icon="Edit" title="Edit" severity="info" />
                                        </Link>
                                        <TableActionButton v-if="$page.props.auth.user?.permissions.includes('delete-employees')" :icon="Trash2" @click="deleteEmployee(data.id)" title="Hapus" severity="danger" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton v-if="$page.props.auth.user?.permissions.includes('delete-employees')" :icon="ArchiveRestore" @click="restoreEmployee(data.id)" title="Pulihkan" severity="warn" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 space-y-4">
                        <div class="flex items-start gap-3">
                            <div class="h-10 w-10 rounded-full bg-indigo-100 dark:bg-indigo-900/50 flex items-center justify-center text-indigo-600 dark:text-indigo-400 font-bold shrink-0 text-lg">
                                {{ item.first_name.charAt(0) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex justify-between items-start">
                                    <p class="font-semibold text-gray-900 dark:text-white truncate">{{ item.first_name }} {{ item.last_name }}</p>
                                    <Tag :value="getStatusLabel(item.status)" :severity="getStatusColor(item.status)" />
                                </div>
                                <p class="text-sm text-gray-500">{{ item.employee_code }} &bull; {{ item.email }}</p>
                            </div>
                        </div>
                        
                        <div class="bg-gray-50 dark:bg-gray-800/50 rounded-lg p-3 text-sm grid grid-cols-2 gap-2">
                            <div>
                                <span class="text-gray-500 block text-xs mb-0.5">Departemen</span>
                                <span class="font-medium text-gray-900 dark:text-gray-100">{{ item.department?.name || '-' }}</span>
                            </div>
                            <div>
                                <span class="text-gray-500 block text-xs mb-0.5">Jabatan</span>
                                <span class="font-medium text-gray-900 dark:text-gray-100">{{ item.job_title?.name || '-' }}</span>
                            </div>
                        </div>

                        <div class="flex gap-2">
                            <template v-if="currentTab === 'active'">
                                <Link :href="route('admin.employees.show', item.id)" class="flex-1">
                                    <TableActionButton :icon="Eye" title="Detail" severity="secondary" class="w-full justify-center" />
                                </Link>
                                <Link :href="route('admin.employees.edit', item.id)" class="flex-1" v-if="$page.props.auth.user?.permissions.includes('edit-employees')">
                                    <TableActionButton :icon="Edit" title="Edit" severity="info" class="w-full justify-center" />
                                </Link>
                                <TableActionButton v-if="$page.props.auth.user?.permissions.includes('delete-employees')" :icon="Trash2" @click="deleteEmployee(item.id)" title="Hapus" severity="danger" class="flex-1 justify-center" />
                            </template>
                            <template v-else>
                                <TableActionButton v-if="$page.props.auth.user?.permissions.includes('delete-employees')" :icon="ArchiveRestore" @click="restoreEmployee(item.id)" title="Pulihkan" severity="warn" class="flex-1 justify-center" />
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
                @page="(e) => router.get(route('admin.employees.index'), { search: search.value, tab: currentTab, status: status.value, page: e.page + 1, per_page: e.rows }, { preserveState: true })"
            />
            </template>
            
            <template v-else-if="currentTab === 'logs'">
                <div class="p-4 overflow-x-auto">
                    <DataTable :value="logs.data" dataKey="id" :paginator="false" hoverableRows v-if="logs && logs.data && logs.data.length > 0">
                        <Column field="created_at" header="Waktu" sortable>
                            <template #body="{ data }">
                                <div class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ formatTime(data.created_at) }}</div>
                            </template>
                        </Column>
                        <Column field="action" header="Aksi">
                            <template #body="{ data }">
                                <Tag :value="data.action" :severity="data.action === 'created' ? 'success' : (data.action === 'updated' ? 'info' : (data.action === 'deleted' ? 'danger' : 'warning'))" />
                            </template>
                        </Column>
                        <Column header="Pengguna">
                            <template #body="{ data }">
                                <div class="text-sm text-gray-900 dark:text-gray-100 font-medium">{{ data.user?.full_name || 'System' }}</div>
                            </template>
                        </Column>
                        <Column field="description" header="Deskripsi">
                            <template #body="{ data }">
                                <div class="text-sm text-gray-600 dark:text-gray-400 max-w-sm truncate" :title="data.description">{{ data.description }}</div>
                            </template>
                        </Column>
                    </DataTable>
                    <div v-else class="text-center py-8 text-gray-500">Belum ada riwayat aktivitas.</div>
                    
                    <DataTablePaginator
                        v-if="logs && logs.total > 0"
                        :totalRecords="logs.total"
                        :rows="logs.per_page"
                        :first="(logs.current_page - 1) * logs.per_page"
                        @page="(e) => router.get(route('admin.employees.index'), { tab: 'logs', page: e.page + 1, per_page: e.rows }, { preserveState: true })"
                    />
                </div>
            </template>
        </CardWrapper>
    </AuthenticatedLayout>
</template>
