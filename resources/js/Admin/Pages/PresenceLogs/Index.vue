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
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Modal from '@/Components/UI/Modal.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Column from 'primevue/column';
import { Plus, Edit, Trash2, Ban, Search, FileText, Globe, MapPin, CheckCircle, Clock, Eye } from 'lucide-vue-next';

const props = defineProps({
    logs: Object,
    sessions: Array,
    filters: Object,
    branches: Array,
});

const search = ref(props.filters?.search || '');
const sessionFilter = ref(props.filters?.session_id || null);
const statusFilter = ref(props.filters?.status || null);
const branchId = ref(props.filters?.branch_id || '');

const showDetailModal = ref(false);
const selectedItem = ref(null);

const viewDetail = (item) => {
    selectedItem.value = item;
    showDetailModal.value = true;
};

const statusOptions = [
    { label: 'Semua', value: null, icon: FileText },
    { label: 'Tepat Waktu', value: 'on_time', icon: CheckCircle },
    { label: 'Terlambat', value: 'late', icon: Clock },
    { label: 'Dibatalkan', value: 'cancelled', icon: Ban },
];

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
        branch_id: branchId.value || null,
    }, { preserveState: true, replace: true });
}, 300));

watch(sessionFilter, (val) => {
    router.get(route('admin.presence-logs.index'), {
        search: search.value,
        session_id: val,
        status: statusFilter.value,
        branch_id: branchId.value || null,
    }, { preserveState: true });
});

watch(statusFilter, (val) => {
    router.get(route('admin.presence-logs.index'), {
        search: search.value,
        session_id: sessionFilter.value,
        status: val,
        branch_id: branchId.value || null,
    }, { preserveState: true });
});

watch(branchId, (val) => {
    router.get(route('admin.presence-logs.index'), {
        search: search.value,
        session_id: sessionFilter.value,
        status: statusFilter.value,
        branch_id: val || null,
    }, { preserveState: true });
});

const onPageChange = (event) => {
    router.get(route('admin.presence-logs.index'), {
        page: event.page + 1,
        per_page: event.rows,
        search: search.value,
        session_id: sessionFilter.value,
        status: statusFilter.value,
        branch_id: branchId.value || null,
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
const showCancelModal = ref(false);
const itemToCancel = ref(null);

const confirmCancel = (item) => {
    itemToCancel.value = item;
    showCancelModal.value = true;
};

const executeCancel = () => {
    cancelForm.patch(route('admin.presence-logs.cancel', itemToCancel.value.id), {
        preserveScroll: true,
        onSuccess: () => { showCancelModal.value = false; }
    });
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
            <div class="p-4 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 space-y-4 rounded-t-2xl">
                <!-- Switcher Row -->
                <div class="flex items-center">
                    <TabSwitcher v-model="statusFilter" :options="statusOptions" />
                </div>
                
                <!-- Divider -->
                <div class="border-t border-gray-150 dark:border-gray-850/60 -mx-4"></div>
                
                <!-- Filters Row -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 pt-1">
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full sm:w-auto">
                        <SelectInput
                            v-if="branches && branches.length > 0"
                            v-model="branchId"
                            :options="branches"
                            optionLabel="name"
                            optionValue="id"
                            placeholder="Semua Cabang"
                            class="!w-full sm:!w-44 text-xs"
                            showClear
                            filter
                        />
                        <div class="w-full sm:w-64 shrink-0">
                            <SelectInput
                                v-model="sessionFilter"
                                :options="sessionOptions"
                                optionLabel="label"
                                optionValue="value"
                                placeholder="Filter Sesi..."
                            />
                        </div>
                    </div>
                    <div class="w-full sm:w-80 shrink-0">
                        <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama karyawan..." />
                    </div>
                </div>
            </div>

            <!-- Table -->
            <ResponsiveTable :items="logs.data">
                <template #desktop>
                    <DataTable :value="logs.data" dataKey="id" :paginator="false" hoverableRows>
                        <Column header="Karyawan / Staf">
                            <template #body="{ data }">
                                <div class="font-semibold text-gray-950 dark:text-gray-100">{{ data.employee ? `${data.employee.first_name} ${data.employee.last_name || ''}`.trim() : 'Unknown' }}</div>
                            </template>
                        </Column>
                        <Column v-if="branches && branches.length > 0" header="Cabang" style="min-width: 10rem">
                            <template #body="{ data }">
                                <span class="font-medium text-slate-750 dark:text-slate-350 bg-slate-50 dark:bg-slate-900/50 px-2 py-0.5 rounded border border-slate-100 dark:border-slate-800 text-xs whitespace-nowrap">
                                    {{ data.branch?.name ?? 'Global' }}
                                </span>
                            </template>
                        </Column>
                        <Column header="Sesi" style="min-width: 12rem">
                            <template #body="{ data }">
                                <span class="text-sm text-gray-700 dark:text-gray-300 font-medium whitespace-nowrap">{{ data.session?.name ?? 'Unknown' }}</span>
                            </template>
                        </Column>
                        <Column header="Waktu Presensi" style="min-width: 11rem">
                            <template #body="{ data }">
                                <span class="font-mono text-xs text-gray-750 dark:text-gray-300 bg-gray-50 dark:bg-gray-900/50 px-2.5 py-1 rounded border border-gray-100 dark:border-gray-800 whitespace-nowrap">
                                    {{ formatDateTime(data.attended_at) }}
                                </span>
                            </template>
                        </Column>
                        <Column header="IP Address">
                            <template #body="{ data }">
                                <div class="flex items-center gap-1.5 text-xs text-gray-600 dark:text-gray-400 font-mono">
                                    <Globe :size="12" class="text-gray-450" />
                                    <span>{{ data.ip_address ?? '-' }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column header="Lokasi (GPS)">
                            <template #body="{ data }">
                                <div v-if="data.latitude && data.longitude" class="flex items-center gap-1.5">
                                    <MapPin :size="12" class="text-indigo-500 dark:text-indigo-400" />
                                    <a
                                        :href="`https://www.google.com/maps/search/?api=1&query=${data.latitude},${data.longitude}`"
                                        target="_blank"
                                        class="text-xs text-indigo-650 hover:text-indigo-755 dark:text-indigo-400 dark:hover:text-indigo-300 font-medium underline"
                                        title="Buka di Google Maps"
                                    >
                                        {{ parseFloat(data.latitude).toFixed(4) }}, {{ parseFloat(data.longitude).toFixed(4) }}
                                    </a>
                                </div>
                                <span v-else class="text-xs text-gray-400 dark:text-gray-500 font-medium">-</span>
                            </template>
                        </Column>
                        <Column header="Status" style="width:10rem">
                            <template #body="{ data }">
                                <span v-if="data.status === 'on_time'" class="inline-flex items-center px-2.5 py-0.5 rounded text-[11px] font-bold tracking-wide bg-emerald-50 text-emerald-700 border border-emerald-250/50 dark:bg-emerald-950/20 dark:text-emerald-400 dark:border-emerald-900/30">
                                    Tepat Waktu
                                </span>
                                <span v-else-if="data.status === 'late'" class="inline-flex items-center px-2.5 py-0.5 rounded text-[11px] font-bold tracking-wide bg-amber-50 text-amber-700 border border-amber-250/50 dark:bg-amber-950/20 dark:text-amber-400 dark:border-amber-900/30">
                                    Terlambat
                                </span>
                                <span v-else class="inline-flex items-center px-2.5 py-0.5 rounded text-[11px] font-bold tracking-wide bg-rose-50 text-rose-700 border border-rose-250/50 dark:bg-rose-950/20 dark:text-rose-450 dark:border-rose-900/30">
                                    Dibatalkan
                                </span>
                            </template>
                        </Column>
                        <Column header="Aksi" :exportable="false" style="width:9rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <TableActionButton
                                        v-if="$can('manage-presence-logs') && data.status !== 'cancelled'"
                                        :icon="Ban"
                                        @click="confirmCancel(data)"
                                        title="Batalkan Presensi"
                                        severity="warn"
                                    />
                                    <TableActionButton :icon="Eye" @click="viewDetail(data)" title="Detail Presensi" severity="secondary" />
                                    <TableActionButton v-if="$can('manage-presence-logs')" :icon="Edit" :href="route('admin.presence-logs.edit', data.id)" title="Edit" severity="info" />
                                    <TableActionButton v-if="$can('manage-presence-logs') && data.status === 'cancelled'" :icon="Trash2" @click="confirmDelete(data)" title="Hapus Permanen" severity="danger" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 space-y-2 border-b border-gray-100 dark:border-gray-800 last:border-0">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-bold text-slate-900 dark:text-white">{{ item.employee ? `${item.employee.first_name} ${item.employee.last_name || ''}`.trim() : 'Unknown' }}</p>
                                <span v-if="branches && branches.length > 0" class="text-[10px] bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 px-1.5 py-0.5 rounded font-medium mt-0.5 inline-block">
                                    Cabang: {{ item.branch?.name ?? 'Global' }}
                                </span>
                            </div>
                            <span v-if="item.status === 'on_time'" class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-250/50 dark:bg-emerald-950/30 dark:text-emerald-400">
                                Tepat Waktu
                            </span>
                            <span v-else-if="item.status === 'late'" class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-250/50 dark:bg-amber-950/30 dark:text-amber-450">
                                Terlambat
                            </span>
                            <span v-else class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-250/50 dark:bg-rose-950/30 dark:text-rose-400">
                                Dibatalkan
                            </span>
                        </div>
                        <p class="text-xs text-gray-600 dark:text-gray-400 font-medium">{{ item.session?.name ?? '-' }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-500 font-mono">{{ formatDateTime(item.attended_at) }}</p>
                        <div class="flex items-center justify-between pt-2 border-t border-gray-100 dark:border-gray-800/40">
                            <div class="flex flex-col gap-0.5">
                                <span v-if="item.ip_address" class="text-[10px] text-gray-450 dark:text-gray-400 font-mono flex items-center gap-1">
                                    <Globe :size="10" /> {{ item.ip_address }}
                                </span>
                                <span v-if="item.latitude && item.longitude" class="text-[10px] text-indigo-650 dark:text-indigo-400 font-semibold flex items-center gap-1">
                                    <MapPin :size="10" /> {{ parseFloat(item.latitude).toFixed(4) }}, {{ parseFloat(item.longitude).toFixed(4) }}
                                </span>
                            </div>
                            <div class="flex gap-2">
                                <TableActionButton v-if="$can('manage-presence-logs') && item.status !== 'cancelled'" :icon="Ban" @click="confirmCancel(item)" title="Batalkan" severity="warn" />
                                <TableActionButton :icon="Eye" @click="viewDetail(item)" title="Detail Presensi" severity="secondary" />
                                <TableActionButton v-if="$can('manage-presence-logs')" :icon="Edit" :href="route('admin.presence-logs.edit', item.id)" title="Edit" severity="info" />
                                <TableActionButton v-if="$can('manage-presence-logs') && item.status === 'cancelled'" :icon="Trash2" @click="confirmDelete(item)" title="Hapus Permanen" severity="danger" />
                            </div>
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
        <BottomSheet :show="showDeleteModal" header="Hapus Data Presensi" maxWidth="32rem" @close="showDeleteModal = false">
            <p class="text-slate-600 dark:text-slate-400 text-sm">
                Apakah Anda yakin ingin menghapus data presensi ini secara permanen?
                Tindakan ini tidak dapat dibatalkan.
            </p>
            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" />
                    <PrimaryButton label="Hapus Permanen" :isLoading="deleteForm.processing" @click="executeDelete" severity="danger" />
                </div>
            </template>
        </BottomSheet>

        <!-- Cancel Modal -->
        <BottomSheet :show="showCancelModal" header="Batalkan Presensi" maxWidth="32rem" @close="showCancelModal = false">
            <div class="space-y-3 text-left">
                <p class="text-sm text-gray-650 dark:text-gray-400">
                    Apakah Anda yakin ingin membatalkan data kehadiran staf ini?
                </p>
                <div v-if="itemToCancel" class="p-3 bg-gray-50 dark:bg-gray-800/40 rounded-lg border border-gray-150 dark:border-gray-800 text-xs">
                    <p class="font-semibold text-gray-955 dark:text-white">
                        {{ itemToCancel.employee ? `${itemToCancel.employee.first_name} ${itemToCancel.employee.last_name || ''}`.trim() : 'Unknown' }}
                    </p>
                    <p class="text-gray-550 dark:text-gray-400 mt-1">
                        Sesi: {{ itemToCancel.session?.name ?? '-' }}
                    </p>
                    <p class="text-gray-550 dark:text-gray-550 font-mono mt-0.5">
                        Waktu: {{ formatDateTime(itemToCancel.attended_at) }}
                    </p>
                </div>
            </div>
            <template #footer>
                <div class="flex justify-end gap-3">
                    <SecondaryButton label="Batal" @click="showCancelModal = false" />
                    <PrimaryButton label="Ya, Batalkan" :isLoading="cancelForm.processing" @click="executeCancel" severity="warn" />
                </div>
            </template>
        </BottomSheet>

        <!-- Detail Modal -->
        <BottomSheet :show="showDetailModal" header="Detail Presensi Staf" maxWidth="38rem" @close="showDetailModal = false">
            <div class="space-y-4 text-left text-sm" v-if="selectedItem">
                <!-- Info Section -->
                <div class="grid grid-cols-2 gap-4 pb-4 border-b border-gray-100 dark:border-gray-850/60">
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 font-medium">Karyawan / Staf</p>
                        <p class="text-sm font-semibold text-gray-955 dark:text-white mt-1">
                            {{ selectedItem.employee ? `${selectedItem.employee.first_name} ${selectedItem.employee.last_name || ''}`.trim() : '-' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 font-medium">Sesi Presensi</p>
                        <p class="text-sm font-semibold text-gray-955 dark:text-white mt-1">
                            {{ selectedItem.session?.name ?? '-' }}
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 pb-4 border-b border-gray-100 dark:border-gray-850/60">
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 font-medium">Waktu Kehadiran</p>
                        <p class="text-sm font-semibold text-gray-955 dark:text-white font-mono mt-1">
                            {{ formatDateTime(selectedItem.attended_at) }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 font-medium">Status</p>
                        <div class="mt-1">
                            <span v-if="selectedItem.status === 'on_time'" class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-250/50 dark:bg-emerald-950/30 dark:text-emerald-400">
                                Tepat Waktu
                            </span>
                            <span v-else-if="selectedItem.status === 'late'" class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-250/50 dark:bg-amber-950/30 dark:text-amber-450">
                                Terlambat
                            </span>
                            <span v-else class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-250/50 dark:bg-rose-950/30 dark:text-rose-450">
                                Dibatalkan
                            </span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 pb-4 border-b border-gray-100 dark:border-gray-850/60">
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 font-medium">Alamat IP</p>
                        <p class="text-sm font-semibold text-gray-955 dark:text-white font-mono mt-1 flex items-center gap-1.5">
                            <Globe :size="14" class="text-gray-400" /> {{ selectedItem.ip_address ?? '-' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 font-medium">Koordinat Lokasi</p>
                        <p v-if="selectedItem.latitude && selectedItem.longitude" class="text-sm font-semibold text-sky-650 dark:text-sky-400 font-mono mt-1 flex items-center gap-1.5">
                            <MapPin :size="14" class="text-sky-500" />
                            <a :href="`https://www.google.com/maps/search/?api=1&query=${selectedItem.latitude},${selectedItem.longitude}`" target="_blank" class="hover:underline">
                                {{ parseFloat(selectedItem.latitude).toFixed(6) }}, {{ parseFloat(selectedItem.longitude).toFixed(6) }}
                            </a>
                        </p>
                        <p v-else class="text-sm font-semibold text-gray-900 dark:text-white mt-1">-</p>
                    </div>
                </div>

                <!-- Notes Section -->
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 font-medium">Catatan / Keterangan</p>
                    <div class="mt-1.5 p-3 bg-gray-50 dark:bg-gray-800/40 rounded-lg border border-gray-150 dark:border-gray-800 text-xs text-gray-700 dark:text-gray-300 whitespace-pre-wrap leading-relaxed">
                        {{ selectedItem.notes || 'Tidak ada catatan tambahan.' }}
                    </div>
                </div>
            </div>
            <template #footer>
                <div class="flex justify-end">
                    <SecondaryButton label="Tutup" @click="showDetailModal = false" />
                </div>
            </template>
        </BottomSheet>
    </AuthenticatedLayout>
</template>

