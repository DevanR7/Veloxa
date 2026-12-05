<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';
import { useForm } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Column from 'primevue/column';
import { 
    Plus, 
    Edit, 
    Trash2, 
    CalendarClock, 
    Search, 
    CheckCircle2, 
    XCircle, 
    FilterX, 
    AlertTriangle 
} from 'lucide-vue-next';

const props = defineProps({
    sessions: Object,
    counts: Object,
    filters: Object,
    branches: Array,
});

const search = ref(props.filters?.search || '');
const branchId = ref(props.filters?.branch_id || '');
const statusFilter = ref(props.filters?.status || null);

const tabOptions = computed(() => [
    { label: 'Semua Sesi', value: null, count: props.counts?.all ?? 0 },
    { label: 'Sesi Buka', value: 'open', count: props.counts?.open ?? 0, icon: CheckCircle2, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Sesi Tutup', value: 'closed', count: props.counts?.closed ?? 0, icon: XCircle, badgeColor: 'bg-slate-600 text-white' },
]);

const branchOptions = computed(() => (props.branches ?? []).map(b => ({ label: b.name, value: b.id })));

const clearFilters = () => {
    search.value = '';
    branchId.value = '';
};

watch(search, throttle((val) => {
    router.get(route('admin.presence-sessions.index'), {
        search: val || undefined,
        branch_id: branchId.value || undefined,
        status: statusFilter.value || undefined,
    }, { preserveState: true, replace: true });
}, 300));

watch(branchId, (val) => {
    router.get(route('admin.presence-sessions.index'), {
        search: search.value || undefined,
        branch_id: val || undefined,
        status: statusFilter.value || undefined,
    }, { preserveState: true });
});

watch(statusFilter, (val) => {
    router.get(route('admin.presence-sessions.index'), {
        search: search.value || undefined,
        branch_id: branchId.value || undefined,
        status: val || undefined,
    }, { preserveState: true });
});

const onPageChange = (event) => {
    router.get(route('admin.presence-sessions.index'), {
        page: event.page + 1,
        per_page: event.rows,
        search: search.value || undefined,
        branch_id: branchId.value || undefined,
        status: statusFilter.value || undefined,
    }, { preserveState: true, preserveScroll: true });
};

const paginatorFirst = computed(() => ((props.sessions?.current_page - 1) * props.sessions?.per_page));

const deleteForm = useForm({});
const showDeleteModal = ref(false);
const itemToDelete = ref(null);

const confirmDelete = (item) => {
    itemToDelete.value = item;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    deleteForm.delete(route('admin.presence-sessions.destroy', itemToDelete.value.id), {
        onSuccess: () => { showDeleteModal.value = false; },
    });
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Intl.DateTimeFormat('id-ID', { dateStyle: 'long' }).format(new Date(dateStr));
};
</script>

<template>
    <Head title="Sesi Presensi" />

    <AuthenticatedLayout>
        <PageHeader title="Sesi Presensi" subtitle="Kelola sesi presensi aktif atau buat sesi manual.">
            <Link v-if="$can('manage-presence-sessions')" :href="route('admin.presence-sessions.create')">
                <PrimaryButton label="Tambah Sesi Manual" :icon="Plus" />
            </Link>
        </PageHeader>

        <!-- Jendolan Folder Tab: Indikator Data (Melandai di Kiri, Rata Kanan) -->
        <FolderTabCounter
            v-if="sessions"
            :current="sessions.data?.length || 0"
            :total="sessions.total || 0"
            label="Sesi Presensi"
        />

        <!-- Container Utama Modern Classic ERP (rounded-b-md rounded-tl-md rounded-tr-none) -->
        <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none border border-gray-200/90 dark:border-gray-800 shadow-xs relative">
            <!-- Filter Toolbar (Two-tier layout: TabSwitcher on top, Filters on bottom) -->
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 rounded-tl-md space-y-3">
                <!-- Baris 1: Switcher Status Row -->
                <div class="flex items-center">
                    <TabSwitcher v-model="statusFilter" :options="tabOptions" />
                </div>
                
                <!-- Divider tipis memisahkan kategori global & filter kondisional -->
                <div class="border-t border-gray-150 dark:border-gray-800 -mx-4"></div>
                
                <!-- Baris 2: Filters Row (Search, Cabang, Reset) -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full sm:w-auto flex-1">
                        <div class="w-full sm:w-80">
                            <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama sesi..." />
                        </div>
                        <div v-if="branches && branches.length > 0" class="w-full sm:w-48">
                            <SelectInput
                                v-model="branchId"
                                :options="branchOptions"
                                placeholder="Semua Cabang"
                                showClear
                                filter
                            />
                        </div>
                        <SecondaryButton
                            v-if="branchId || search"
                            @click="clearFilters"
                            :icon="FilterX"
                            label="Reset"
                            class="!px-3 text-xs shrink-0"
                        />
                    </div>
                </div>
            </div>

            <!-- Table -->
            <ResponsiveTable :items="sessions.data">
                <template #desktop>
                    <DataTable :value="sessions.data" dataKey="id" :paginator="false" hoverableRows>
                        <Column field="name" header="Nama Sesi" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-2.5 font-medium text-gray-955 dark:text-gray-100">
                                    <div class="w-7 h-7 rounded bg-indigo-50 dark:bg-indigo-950/20 flex items-center justify-center border border-indigo-100/50 dark:border-indigo-900/30">
                                        <CalendarClock :size="14" class="text-indigo-600 dark:text-indigo-400" />
                                    </div>
                                    <span class="font-semibold">{{ data.name }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column v-if="branches && branches.length > 0" header="Cabang">
                            <template #body="{ data }">
                                <span class="font-medium text-slate-750 dark:text-slate-350 bg-slate-50 dark:bg-slate-900/50 px-2 py-0.5 rounded border border-slate-100 dark:border-slate-800 text-xs whitespace-nowrap">
                                    {{ data.branch?.name ?? 'Global' }}
                                </span>
                            </template>
                        </Column>
                        <Column header="Tanggal">
                            <template #body="{ data }">
                                <span class="font-medium text-gray-700 dark:text-gray-300">{{ formatDate(data.date) }}</span>
                            </template>
                        </Column>
                        <Column header="Waktu">
                            <template #body="{ data }">
                                <span class="font-mono text-xs bg-gray-50 dark:bg-gray-900 px-2 py-1 rounded text-gray-600 dark:text-gray-400 border border-gray-100 dark:border-gray-800">
                                    {{ data.start_time?.substring(0, 5) }} – {{ data.end_time?.substring(0, 5) }}
                                </span>
                            </template>
                        </Column>
                        <Column header="Tutup Otomatis" style="width:10rem">
                            <template #body="{ data }">
                                <span v-if="data.is_auto_close" class="inline-flex items-center px-2.5 py-0.5 rounded text-[11px] font-bold tracking-wide bg-sky-50 text-sky-750 border border-sky-200/60 dark:bg-sky-950/20 dark:text-sky-400 dark:border-sky-900/30">
                                    Ya
                                </span>
                                <span v-else class="inline-flex items-center px-2.5 py-0.5 rounded text-[11px] font-bold tracking-wide bg-gray-50 text-gray-600 border border-gray-250/50 dark:bg-gray-800/40 dark:text-gray-450 dark:border-gray-700/50">
                                    Tidak
                                </span>
                            </template>
                        </Column>
                        <Column header="Status" style="width:8rem">
                            <template #body="{ data }">
                                <span v-if="data.status === 'open'" class="inline-flex items-center px-2.5 py-0.5 rounded text-[11px] font-bold tracking-wide bg-emerald-50 text-emerald-750 border border-emerald-200/60 dark:bg-emerald-950/20 dark:text-emerald-400 dark:border-emerald-900/30">
                                    Buka
                                </span>
                                <span v-else class="inline-flex items-center px-2.5 py-0.5 rounded text-[11px] font-bold tracking-wide bg-rose-50 text-rose-750 border border-rose-200/60 dark:bg-rose-950/20 dark:text-rose-450 dark:border-rose-900/30">
                                    Tutup
                                </span>
                            </template>
                        </Column>
                        <Column header="Aksi" :exportable="false" style="width:8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <TableActionButton v-if="$can('manage-presence-sessions')" :icon="Edit" :href="route('admin.presence-sessions.edit', data.id)" title="Edit" severity="info" />
                                    <TableActionButton v-if="$can('manage-presence-sessions')" :icon="Trash2" @click="confirmDelete(data)" title="Hapus" severity="danger" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 space-y-2 border-b border-gray-100 dark:border-gray-800 last:border-0">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <p class="font-bold text-slate-900 dark:text-white">{{ item.name }}</p>
                                <span v-if="branches && branches.length > 0" class="text-[10px] bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 px-1.5 py-0.5 rounded font-medium mt-0.5 inline-block">
                                    Cabang: {{ item.branch?.name ?? 'Global' }}
                                </span>
                            </div>
                            <span v-if="item.status === 'open'" class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-250/50 dark:bg-emerald-950/30 dark:text-emerald-400">
                                Buka
                            </span>
                            <span v-else class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-250/50 dark:bg-rose-950/30 dark:text-rose-400">
                                Tutup
                            </span>
                        </div>
                        <p class="text-xs text-gray-550 dark:text-gray-400 flex items-center gap-1">
                            <CalendarClock :size="12" class="text-gray-400" />
                            {{ formatDate(item.date) }} · {{ item.start_time?.substring(0,5) }} – {{ item.end_time?.substring(0,5) }} WIB
                        </p>
                        <div class="flex items-center justify-between pt-1">
                            <span class="text-[10px] text-gray-450 dark:text-gray-500 font-medium">
                                Auto Close: {{ item.is_auto_close ? 'Ya' : 'Tidak' }}
                            </span>
                            <div class="flex gap-2">
                                <TableActionButton v-if="$can('manage-presence-sessions')" :icon="Edit" :href="route('admin.presence-sessions.edit', item.id)" title="Edit" severity="info" />
                                <TableActionButton v-if="$can('manage-presence-sessions')" :icon="Trash2" @click="confirmDelete(item)" title="Hapus" severity="danger" />
                            </div>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <!-- Paginator -->
            <DataTablePaginator
                v-if="sessions && sessions.total > 0"
                :totalRecords="sessions.total"
                :rows="sessions.per_page"
                :first="paginatorFirst"
                @page="onPageChange"
            />
        </div>

        <!-- MODAL KONFIRMASI HAPUS PERMANEN (Rule 7: Red Danger Dialog) -->
        <BottomSheet
            :show="showDeleteModal"
            header="Hapus Sesi Presensi"
            maxWidth="30rem"
            @close="showDeleteModal = false"
        >
            <div class="p-5 space-y-4">
                <div class="flex items-center gap-3 text-red-600 dark:text-red-400">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center shrink-0">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Hapus Sesi Presensi?</h4>
                        <p class="text-xs text-gray-500">Tindakan ini permanen dan tidak dapat dibatalkan</p>
                    </div>
                </div>

                <div class="p-3.5 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800/50 rounded-md text-xs text-red-800 dark:text-red-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertTriangle :size="14" class="shrink-0" />
                        Peringatan Berbahaya:
                    </p>
                    <p v-if="itemToDelete">
                        Sesi presensi <strong>"{{ itemToDelete?.name }}"</strong> ({{ formatDate(itemToDelete?.date) }}, {{ itemToDelete?.start_time?.substring(0,5) }}–{{ itemToDelete?.end_time?.substring(0,5) }}) akan dihapus. Seluruh data log kehadiran yang terhubung dengan sesi ini akan ikut terhapus dari sistem.
                    </p>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" :disabled="deleteForm.processing" />
                    <PrimaryButton
                        label="Ya, Hapus Sesi"
                        :icon="Trash2"
                        severity="danger"
                        :isLoading="deleteForm.processing"
                        @click="executeDelete"
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
