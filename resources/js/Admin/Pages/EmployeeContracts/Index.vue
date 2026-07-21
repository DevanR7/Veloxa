<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useForm } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import Modal from '@/Components/UI/Modal.vue';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import { Plus, Edit, Trash2, Search, FileText, Download, CheckCircle, AlertTriangle, ListFilter, Fingerprint, Calendar, Eye, Clock, XCircle, FileSignature, RotateCcw } from 'lucide-vue-next';

const props = defineProps({
    contracts: Object,
    filters: Object,
    expiringContracts: { type: Array, default: () => [] }
});

const statusOptions = [
    { label: 'Semua', value: 'all', icon: ListFilter },
    { label: 'Draft', value: 'draft', icon: FileSignature },
    { label: 'Pending', value: 'pending', icon: Clock },
    { label: 'Aktif', value: 'active', icon: CheckCircle },
    { label: 'Ditolak', value: 'rejected', icon: XCircle },
    { label: 'Kedaluwarsa', value: 'expired', icon: AlertTriangle },
    { label: 'Sampah', value: 'trashed', icon: Trash2 },
];

const search = ref(props.filters?.search || '');
const statusFilter = ref(props.filters?.status || 'all');
const typeFilter = ref(props.filters?.type || 'all');

const typeOptions = [
    { label: 'Semua Tipe', value: 'all' },
    { label: 'PKWT (Kontrak)', value: 'pkwt' },
    { label: 'PKWTT (Tetap)', value: 'pkwtt' },
    { label: 'Magang (Internship)', value: 'internship' },
    { label: 'Harian (Daily)', value: 'daily' },
    { label: 'Freelance', value: 'freelance' }
];

watch(search, throttle((val) => {
    router.get(route('admin.employee-contracts.index'), {
        search: val,
        status: statusFilter.value,
        type: typeFilter.value,
    }, { preserveState: true, replace: true });
}, 300));

watch([statusFilter, typeFilter], () => {
    router.get(route('admin.employee-contracts.index'), {
        search: search.value,
        status: statusFilter.value,
        type: typeFilter.value,
    }, { preserveState: true });
});

const onPageChange = (event) => {
    router.get(route('admin.employee-contracts.index'), {
        page: event.page + 1,
        per_page: event.rows,
        search: search.value,
        status: statusFilter.value,
        type: typeFilter.value,
    }, { preserveState: true, preserveScroll: true });
};

const paginatorFirst = computed(() => ((props.contracts.current_page - 1) * props.contracts.per_page));

const deleteForm = useForm({});
const showDeleteModal = ref(false);
const itemToDelete = ref(null);

const confirmDelete = (item) => {
    itemToDelete.value = item;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    deleteForm.delete(route('admin.employee-contracts.destroy', itemToDelete.value.contract_id), {
        onSuccess: () => { showDeleteModal.value = false; },
    });
};

const showForceDeleteModal = ref(false);
const confirmForceDelete = (item) => {
    itemToDelete.value = item;
    showForceDeleteModal.value = true;
};
const executeForceDelete = () => {
    deleteForm.delete(route('admin.employee-contracts.force-delete', itemToDelete.value.contract_id), {
        onSuccess: () => { showForceDeleteModal.value = false; },
    });
};

const restoreForm = useForm({});
const executeRestore = (item) => {
    restoreForm.patch(route('admin.employee-contracts.restore', item.contract_id));
};

const formatDateTime = (date) => {
    if (!date) return '-';
    return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(new Date(date));
};

const getStatusSeverity = (status) => {
    if (!status) return 'danger';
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
    if (!status) return 'Dihapus';
    switch (status) {
        case 'active': return 'Aktif';
        case 'pending': return 'Pending';
        case 'draft': return 'Draft';
        case 'rejected': return 'Ditolak';
        case 'expired': return 'Kedaluwarsa';
        case 'terminated': return 'Dihentikan';
        default: return status;
    }
};

const getTypeLabel = (type) => {
    switch(type) {
        case 'pkwt': return 'PKWT';
        case 'pkwtt': return 'PKWTT';
        case 'internship': return 'Magang';
        case 'daily': return 'Harian';
        case 'freelance': return 'Freelance';
        default: return type.toUpperCase();
    }
}
</script>

<template>
    <Head title="Manajemen Kontrak Kerja" />

    <AuthenticatedLayout>
        <PageHeader title="Kontrak Kerja" subtitle="Kelola data kontrak karyawan dan batas masa berlakunya.">
            <Link v-if="$can('create-employee-contracts')" :href="route('admin.employee-contracts.create')">
                <PrimaryButton label="Tambah Kontrak" :icon="Plus" />
            </Link>
        </PageHeader>

        <!-- Alert Kontrak Akan Habis -->
        <div v-if="expiringContracts && expiringContracts.length > 0" class="mb-6 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/50 rounded-xl p-4">
            <div class="flex items-start gap-3">
                <div class="p-2 bg-amber-100 dark:bg-amber-800/50 rounded-lg shrink-0">
                    <AlertTriangle class="w-5 h-5 text-amber-600 dark:text-amber-400" />
                </div>
                <div class="flex-1">
                    <h3 class="text-sm font-semibold text-amber-800 dark:text-amber-400 mb-2">
                        Perhatian: Terdapat {{ expiringContracts.length }} kontrak yang akan berakhir dalam 30 hari!
                    </h3>
                    <ul class="text-xs text-amber-700 dark:text-amber-500/80 space-y-1 pl-4 list-disc">
                        <li v-for="c in expiringContracts" :key="c.contract_id">
                            <strong>{{ c.employee ? `${c.employee.first_name} ${c.employee.last_name || ''}`.trim() : 'Unknown' }}</strong> 
                            (No: {{ c.contract_number }}) - Berakhir pada {{ formatDateTime(c.end_date) }}
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <CardWrapper>
            <!-- Status Switcher -->
            <div class="px-4 py-3 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 rounded-t-2xl overflow-x-auto">
                <TabSwitcher v-model="statusFilter" :options="statusOptions" />
            </div>

            <!-- Filters & Search Toolbar -->
            <div class="p-4 border-b border-gray-150 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center justify-end gap-3 bg-white dark:bg-gray-900">
                <div class="w-full sm:w-48 shrink-0">
                    <SelectInput
                        v-model="typeFilter"
                        :options="typeOptions"
                        optionLabel="label"
                        optionValue="value"
                        :filter="false"
                        :showClear="false"
                    />
                </div>
                <div class="w-full sm:w-64 lg:w-80 shrink-0">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari no. kontrak, nama/kode karyawan..." />
                </div>
            </div>

            <ResponsiveTable :items="contracts.data">
                <template #desktop>
                    <DataTable :value="contracts.data" dataKey="contract_id" :paginator="false" hoverableRows>
                        <Column header="Karyawan">
                            <template #body="{ data }">
                                <div class="flex items-center gap-2">
                                    <div class="h-8 w-8 rounded-full bg-skybrand-100 dark:bg-skybrand-900/50 flex items-center justify-center text-skybrand-600 dark:text-skybrand-400 font-bold shrink-0">
                                        {{ data.employee ? data.employee.first_name.charAt(0) : '?' }}
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="font-medium text-gray-900 dark:text-gray-100">{{ data.employee ? `${data.employee.first_name} ${data.employee.last_name || ''}`.trim() : 'Unknown' }}</span>
                                        <span class="text-xs text-gray-500 flex items-center gap-1">
                                            <Fingerprint class="w-3.5 h-3.5 text-gray-400" />
                                            {{ data.employee?.employee_code }}
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </Column>
                        <Column header="No. Kontrak & Tipe">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1">
                                    <div class="flex items-center gap-1.5 text-sm text-gray-800 dark:text-gray-200 font-medium">
                                        <FileText class="w-4 h-4 text-gray-400" />
                                        <span>{{ data.contract_number }}</span>
                                    </div>
                                    <Tag :value="getTypeLabel(data.contract_type)" severity="info" class="w-max" />
                                </div>
                            </template>
                        </Column>
                        <Column header="Masa Berlaku">
                            <template #body="{ data }">
                                <div class="text-sm space-y-1">
                                    <div class="flex items-center gap-1.5 text-gray-600 dark:text-gray-400">
                                        <Calendar class="w-3.5 h-3.5 text-gray-400" />
                                        <span>{{ formatDateTime(data.start_date) }} s/d</span>
                                    </div>
                                    <p class="font-medium pl-5" :class="{'text-rose-600': data.status === 'expired'}">
                                        {{ data.end_date ? formatDateTime(data.end_date) : 'Selamanya (PKWTT)' }}
                                    </p>
                                </div>
                            </template>
                        </Column>
                        <Column header="Status" style="width:10rem">
                            <template #body="{ data }">
                                <Tag :value="getStatusLabel(data.status)" :severity="getStatusSeverity(data.status)" />
                            </template>
                        </Column>
                        <Column header="Aksi" :exportable="false" style="width:11rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <template v-if="statusFilter === 'trashed'">
                                        <TableActionButton v-if="$can('delete-employee-contracts')" :icon="RotateCcw" @click="executeRestore(data)" title="Pulihkan" severity="success" />
                                        <TableActionButton v-if="$can('delete-employee-contracts')" :icon="Trash2" @click="confirmForceDelete(data)" title="Hapus Permanen" severity="danger" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton :icon="Eye" :href="route('admin.employee-contracts.show', data.contract_id)" title="Detail" severity="secondary" />
                                        <TableActionButton v-if="$can('edit-employee-contracts')" :icon="Edit" :href="route('admin.employee-contracts.edit', data.contract_id)" title="Edit" severity="info" />
                                        <TableActionButton v-if="$can('delete-employee-contracts')" :icon="Trash2" @click="confirmDelete(data)" title="Hapus" severity="danger" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 space-y-2">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-white">{{ item.employee ? `${item.employee.first_name} ${item.employee.last_name || ''}`.trim() : 'Unknown' }}</p>
                                <p class="text-xs text-gray-500">{{ item.contract_number }} - {{ getTypeLabel(item.contract_type) }}</p>
                            </div>
                            <Tag :value="getStatusLabel(item.status)" :severity="getStatusSeverity(item.status)" />
                        </div>
                        <div class="text-sm bg-gray-50 dark:bg-gray-800/50 p-2 rounded-lg">
                            <span class="text-gray-500">Masa Berlaku:</span>
                            <span class="block font-medium mt-0.5">
                                {{ formatDateTime(item.start_date) }} - {{ item.end_date ? formatDateTime(item.end_date) : 'PKWTT' }}
                            </span>
                        </div>
                        <div class="flex gap-2 pt-2">
                            <template v-if="statusFilter === 'trashed'">
                                <TableActionButton v-if="$can('delete-employee-contracts')" :icon="RotateCcw" @click="executeRestore(item)" title="Pulihkan" severity="success" class="flex-1 justify-center" />
                                <TableActionButton v-if="$can('delete-employee-contracts')" :icon="Trash2" @click="confirmForceDelete(item)" title="Hapus Permanen" severity="danger" class="flex-1 justify-center" />
                            </template>
                            <template v-else>
                                <TableActionButton :icon="Eye" :href="route('admin.employee-contracts.show', item.contract_id)" title="Detail" severity="secondary" class="flex-1 justify-center" />
                                <TableActionButton v-if="$can('edit-employee-contracts')" :icon="Edit" :href="route('admin.employee-contracts.edit', item.contract_id)" title="Edit" severity="info" class="flex-1 justify-center" />
                                <TableActionButton v-if="$can('delete-employee-contracts')" :icon="Trash2" @click="confirmDelete(item)" title="Hapus" severity="danger" class="flex-1 justify-center" />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator
                v-if="contracts.total > 0"
                :totalRecords="contracts.total"
                :rows="contracts.per_page"
                :first="paginatorFirst"
                @page="onPageChange"
            />
        </CardWrapper>

        <Modal :show="showDeleteModal" header="Hapus Kontrak" maxWidth="sm" @close="showDeleteModal = false">
            <p class="text-gray-600 dark:text-gray-400">
                Apakah Anda yakin ingin menghapus data kontrak ini? Data akan dipindahkan ke tempat sampah (Trash).
            </p>
            <template #footer>
                <div class="flex justify-end gap-3">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" />
                    <PrimaryButton label="Hapus" :isLoading="deleteForm.processing" @click="executeDelete" severity="danger" />
                </div>
            </template>
        </Modal>

        <!-- Force Delete Modal -->
        <Modal :show="showForceDeleteModal" header="Hapus Permanen" maxWidth="sm" @close="showForceDeleteModal = false">
            <p class="text-gray-600 dark:text-gray-400">
                Apakah Anda yakin ingin menghapus data kontrak ini SECARA PERMANEN? File dokumen (jika ada) juga akan dihapus. Tindakan ini tidak dapat dibatalkan.
            </p>
            <template #footer>
                <div class="flex justify-end gap-3">
                    <SecondaryButton label="Batal" @click="showForceDeleteModal = false" />
                    <PrimaryButton label="Hapus Permanen" :isLoading="deleteForm.processing" @click="executeForceDelete" severity="danger" />
                </div>
            </template>
        </Modal>
    </AuthenticatedLayout>
</template>
