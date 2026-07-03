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
import { Plus, Edit, Trash2, Ban, Search, FileText } from 'lucide-vue-next';

const props = defineProps({
    logs: Object,
    sessions: Array,
    filters: Object,
});

const search = ref(props.filters?.search || '');
const sessionFilter = ref(props.filters?.session_id || null);
const statusFilter = ref(props.filters?.status || null);

// Build session options for SelectInput
const sessionOptions = computed(() => [
    { label: 'Semua Sesi', value: null },
    ...(props.sessions ?? []).map(s => ({ label: s.name, value: s.id })),
]);

watch(search, throttle((val) => {
    router.get(route('admin.presence-logs.index'), {
        search: val,
        session_id: sessionFilter.value,
        status: statusFilter.value,
    }, { preserveState: true, replace: true });
}, 300));

watch(sessionFilter, (val) => {
    router.get(route('admin.presence-logs.index'), {
        search: search.value,
        session_id: val,
        status: statusFilter.value,
    }, { preserveState: true });
});

watch(statusFilter, (val) => {
    router.get(route('admin.presence-logs.index'), {
        search: search.value,
        session_id: sessionFilter.value,
        status: val,
    }, { preserveState: true });
});

const onPageChange = (event) => {
    router.get(route('admin.presence-logs.index'), {
        page: event.page + 1,
        per_page: event.rows,
        search: search.value,
        session_id: sessionFilter.value,
        status: statusFilter.value,
    }, { preserveState: true, preserveScroll: true });
};

const paginatorFirst = computed(() => ((props.logs.current_page - 1) * props.logs.per_page));

const deleteForm = useForm({});
const showDeleteModal = ref(false);
const itemToDelete = ref(null);

const confirmDelete = (item) => {
    itemToDelete.value = item;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    deleteForm.delete(route('admin.presence-logs.destroy', itemToDelete.value.id), {
        onSuccess: () => { showDeleteModal.value = false; },
    });
};

const cancelForm = useForm({});
const executeCancel = (item) => {
    cancelForm.patch(route('admin.presence-logs.cancel', item.id), { preserveScroll: true });
};

const formatDateTime = (date) => {
    if (!date) return '-';
    return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(date));
};

const getLogStatusSeverity = (status) => {
    switch (status) {
        case 'on_time': return 'success';
        case 'late': return 'warn';
        case 'cancelled': return 'danger';
        default: return 'secondary';
    }
};

const getLogStatusLabel = (status) => {
    switch (status) {
        case 'on_time': return 'Tepat Waktu';
        case 'late': return 'Terlambat';
        case 'cancelled': return 'Dibatalkan';
        default: return status;
    }
};
</script>

<template>
    <Head title="Data Presensi" />

    <AuthenticatedLayout>
        <PageHeader title="Data Presensi" subtitle="Kelola seluruh catatan kehadiran staf.">
            <Link v-if="$can('manage-presence-logs')" :href="route('admin.presence-logs.create')">
                <PrimaryButton label="Tambah Manual" :icon="Plus" />
            </Link>
        </PageHeader>

        <CardWrapper>
            <!-- Toolbar -->
            <div class="p-4 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-t-2xl">
                <div class="flex items-center gap-3 w-full sm:w-auto">
                    <div class="flex bg-gray-200/50 dark:bg-gray-800/50 p-1 rounded-lg shrink-0 overflow-x-auto">
                        <button type="button" @click="statusFilter = null" :class="['px-3 py-1.5 text-xs font-medium rounded-md transition-colors', statusFilter === null ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300']">Semua</button>
                        <button type="button" @click="statusFilter = 'on_time'" :class="['px-3 py-1.5 text-xs font-medium rounded-md transition-colors', statusFilter === 'on_time' ? 'bg-white dark:bg-gray-700 text-emerald-600 dark:text-emerald-400 shadow-sm' : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300']">Tepat Waktu</button>
                        <button type="button" @click="statusFilter = 'late'" :class="['px-3 py-1.5 text-xs font-medium rounded-md transition-colors', statusFilter === 'late' ? 'bg-white dark:bg-gray-700 text-amber-600 dark:text-amber-400 shadow-sm' : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300']">Terlambat</button>
                        <button type="button" @click="statusFilter = 'cancelled'" :class="['px-3 py-1.5 text-xs font-medium rounded-md transition-colors', statusFilter === 'cancelled' ? 'bg-white dark:bg-gray-700 text-rose-600 dark:text-rose-400 shadow-sm' : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300']">Dibatalkan</button>
                    </div>
                    <div class="w-full sm:w-56">
                        <SelectInput
                            v-model="sessionFilter"
                            :options="sessionOptions"
                            optionLabel="label"
                            optionValue="value"
                            placeholder="Filter Sesi..."
                            :filter="false"
                            :showClear="false"
                        />
                    </div>
                </div>
                <div class="w-full sm:w-80 shrink-0">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama karyawan..." />
                </div>
            </div>

            <!-- Table -->
            <ResponsiveTable :items="logs.data">
                <template #desktop>
                    <DataTable :value="logs.data" dataKey="id" :paginator="false" hoverableRows>
                        <Column header="Karyawan / Staf">
                            <template #body="{ data }">
                                <div class="font-medium text-gray-900 dark:text-gray-100">{{ data.employee ? `${data.employee.first_name} ${data.employee.last_name || ''}`.trim() : 'Unknown' }}</div>
                            </template>
                        </Column>
                        <Column header="Sesi">
                            <template #body="{ data }">{{ data.session?.name ?? 'Unknown' }}</template>
                        </Column>
                        <Column header="Waktu Presensi">
                            <template #body="{ data }">{{ formatDateTime(data.attended_at) }}</template>
                        </Column>
                        <Column header="Status" style="width:12rem">
                            <template #body="{ data }">
                                <Tag :value="getLogStatusLabel(data.status)" :severity="getLogStatusSeverity(data.status)" />
                            </template>
                        </Column>
                        <Column header="Aksi" :exportable="false" style="width:9rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <TableActionButton
                                        v-if="$can('manage-presence-logs') && data.status !== 'cancelled'"
                                        :icon="Ban"
                                        @click="executeCancel(data)"
                                        title="Batalkan Presensi"
                                        severity="warn"
                                    />
                                    <TableActionButton v-if="$can('manage-presence-logs')" :icon="Edit" :href="route('admin.presence-logs.edit', data.id)" title="Edit" severity="info" />
                                    <TableActionButton v-if="$can('manage-presence-logs') && data.status === 'cancelled'" :icon="Trash2" @click="confirmDelete(data)" title="Hapus Permanen" severity="danger" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 space-y-1">
                        <p class="font-semibold text-gray-900 dark:text-white">{{ item.employee ? `${item.employee.first_name} ${item.employee.last_name || ''}`.trim() : 'Unknown' }}</p>
                        <p class="text-sm text-gray-500">{{ item.session?.name ?? '-' }}</p>
                        <p class="text-xs text-gray-400">{{ formatDateTime(item.attended_at) }}</p>
                        <Tag :value="getLogStatusLabel(item.status)" :severity="getLogStatusSeverity(item.status)" class="mt-1" />
                        <div class="flex gap-2 pt-2">
                            <TableActionButton v-if="$can('manage-presence-logs') && item.status !== 'cancelled'" :icon="Ban" @click="executeCancel(item)" title="Batalkan" severity="warn" />
                            <TableActionButton v-if="$can('manage-presence-logs')" :icon="Edit" :href="route('admin.presence-logs.edit', item.id)" title="Edit" severity="info" />
                            <TableActionButton v-if="$can('manage-presence-logs') && item.status === 'cancelled'" :icon="Trash2" @click="confirmDelete(item)" title="Hapus Permanen" severity="danger" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <!-- Paginator -->
            <DataTablePaginator
                v-if="logs.total > 0"
                :totalRecords="logs.total"
                :rows="logs.per_page"
                :first="paginatorFirst"
                @page="onPageChange"
            />
        </CardWrapper>

        <!-- Delete Modal -->
        <Modal :show="showDeleteModal" header="Hapus Data Presensi" maxWidth="sm" @close="showDeleteModal = false">
            <p class="text-gray-600 dark:text-gray-400">
                Apakah Anda yakin ingin menghapus data presensi ini secara permanen?
                Tindakan ini tidak dapat dibatalkan.
            </p>
            <template #footer>
                <div class="flex justify-end gap-3">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" />
                    <PrimaryButton label="Hapus Permanen" :isLoading="deleteForm.processing" @click="executeDelete" severity="danger" />
                </div>
            </template>
        </Modal>
    </AuthenticatedLayout>
</template>

