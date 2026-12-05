<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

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
import { useForm } from '@inertiajs/vue3';
import { 
    Plus, 
    Edit, 
    Trash2, 
    CalendarClock, 
    Search, 
    Archive, 
    ArchiveRestore, 
    FilterX, 
    AlertTriangle 
} from 'lucide-vue-next';

const props = defineProps({
    schedules: Object,
    counts: Object,
    filters: Object,
    branches: Array,
});

const search = ref(props.filters?.search || '');
const activeTab = ref(props.filters?.status === 'archived' ? 'archived' : 'active');
const branchId = ref(props.filters?.branch_id || '');

const tabOptions = computed(() => [
    { label: 'Aktif', value: 'active', count: props.counts?.active ?? 0, icon: CalendarClock, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Diarsipkan', value: 'archived', count: props.counts?.archived ?? 0, icon: Archive, badgeColor: 'bg-slate-600 text-white' },
]);

const branchOptions = computed(() => (props.branches ?? []).map(b => ({ label: b.name, value: b.id })));

const clearFilters = () => {
    search.value = '';
    branchId.value = '';
};

watch(search, throttle((val) => {
    router.get(route('admin.presence-schedules.index'), {
        search: val || undefined,
        status: activeTab.value === 'archived' ? 'archived' : undefined,
        branch_id: branchId.value || undefined,
    }, { preserveState: true, replace: true });
}, 300));

watch(activeTab, (val) => {
    router.get(route('admin.presence-schedules.index'), {
        search: search.value || undefined,
        status: val === 'archived' ? 'archived' : undefined,
        branch_id: branchId.value || undefined,
    }, { preserveState: true });
});

watch(branchId, (val) => {
    router.get(route('admin.presence-schedules.index'), {
        search: search.value || undefined,
        status: activeTab.value === 'archived' ? 'archived' : undefined,
        branch_id: val || undefined,
    }, { preserveState: true });
});

const onPageChange = (event) => {
    router.get(route('admin.presence-schedules.index'), {
        page: event.page + 1,
        per_page: event.rows,
        search: search.value || undefined,
        status: activeTab.value === 'archived' ? 'archived' : undefined,
        branch_id: branchId.value || undefined,
    }, { preserveState: true, preserveScroll: true });
};

const paginatorFirst = computed(() => ((props.schedules?.current_page - 1) * props.schedules?.per_page));

const deleteForm = useForm({});
const showDeleteModal = ref(false);
const itemToDelete = ref(null);

const confirmDelete = (item) => {
    itemToDelete.value = item;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    deleteForm.delete(route('admin.presence-schedules.destroy', itemToDelete.value.id), {
        onSuccess: () => { showDeleteModal.value = false; },
    });
};

const toggleArchive = (item) => {
    router.put(route('admin.presence-schedules.update', item.id), {
        name: item.name,
        day_of_week: item.day_of_week,
        start_time: item.start_time?.substring(0, 5),
        end_time: item.end_time?.substring(0, 5),
        is_auto_close: item.is_auto_close,
        is_active: !item.is_active,
    }, {
        preserveScroll: true,
    });
};

const DAYS = ['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
const getDayName = (day) => DAYS[day] ?? '-';
</script>

<template>
    <Head title="Jadwal Presensi" />

    <AuthenticatedLayout>
        <PageHeader title="Jadwal Presensi" subtitle="Atur jadwal presensi rutin mingguan.">
            <Link v-if="$can('create-presence-schedules')" :href="route('admin.presence-schedules.create')">
                <PrimaryButton label="Tambah Jadwal" :icon="Plus" />
            </Link>
        </PageHeader>

        <!-- Jendolan Folder Tab: Indikator Data (Melandai di Kiri, Rata Kanan) -->
        <FolderTabCounter
            v-if="schedules"
            :current="schedules.data?.length || 0"
            :total="schedules.total || 0"
            label="Jadwal Presensi"
        />

        <!-- Container Utama Modern Classic ERP (rounded-b-md rounded-tl-md rounded-tr-none) -->
        <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none border border-gray-200/90 dark:border-gray-800 shadow-xs relative">
            <!-- Filter Toolbar (Two-tier layout: TabSwitcher on top, Filters on bottom) -->
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 rounded-tl-md space-y-3">
                <!-- Baris 1: Switcher Row -->
                <div class="flex items-center">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                </div>
                
                <!-- Divider tipis memisahkan kategori global & filter kondisional -->
                <div class="border-t border-gray-150 dark:border-gray-800 -mx-4"></div>
                
                <!-- Baris 2: Filters Row (Search, Cabang, Reset) -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full sm:w-auto flex-1">
                        <div class="w-full sm:w-80">
                            <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama jadwal..." />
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
            <ResponsiveTable :items="schedules.data">
                <template #desktop>
                    <DataTable :value="schedules.data" dataKey="id" :paginator="false" hoverableRows>
                        <Column field="name" header="Nama Jadwal" sortable>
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
                        <Column header="Hari">
                            <template #body="{ data }">
                                <span class="font-medium text-gray-700 dark:text-gray-300">{{ getDayName(data.day_of_week) }}</span>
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
                                <span v-if="data.is_active" class="inline-flex items-center px-2.5 py-0.5 rounded text-[11px] font-bold tracking-wide bg-emerald-50 text-emerald-750 border border-emerald-200/60 dark:bg-emerald-950/20 dark:text-emerald-400 dark:border-emerald-900/30">
                                    Aktif
                                </span>
                                <span v-else class="inline-flex items-center px-2.5 py-0.5 rounded text-[11px] font-bold tracking-wide bg-rose-50 text-rose-750 border border-rose-200/60 dark:bg-rose-950/20 dark:text-rose-450 dark:border-rose-900/30">
                                    Nonaktif
                                </span>
                            </template>
                        </Column>
                        <Column header="Aksi" :exportable="false" style="width:10rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <!-- Jika aktif: Tampilkan Arsipkan & Edit -->
                                    <template v-if="data.is_active">
                                        <TableActionButton v-if="$can('edit-presence-schedules')" :icon="Archive" @click="toggleArchive(data)" title="Arsipkan" severity="warn" />
                                        <TableActionButton v-if="$can('edit-presence-schedules')" :icon="Edit" :href="route('admin.presence-schedules.edit', data.id)" title="Edit" severity="info" />
                                    </template>
                                    <!-- Jika diarsipkan: Tampilkan Aktifkan & Hapus Permanen -->
                                    <template v-else>
                                        <TableActionButton v-if="$can('edit-presence-schedules')" :icon="ArchiveRestore" @click="toggleArchive(data)" title="Aktifkan" severity="success" />
                                        <TableActionButton v-if="$can('delete-presence-schedules')" :icon="Trash2" @click="confirmDelete(data)" title="Hapus Permanen" severity="danger" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 space-y-2 border-b border-slate-100 dark:border-slate-800 last:border-0">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <p class="font-bold text-slate-900 dark:text-white">{{ item.name }}</p>
                                <span v-if="branches && branches.length > 0" class="text-[10px] bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 px-1.5 py-0.5 rounded font-medium mt-0.5 inline-block">
                                    Cabang: {{ item.branch?.name ?? 'Global' }}
                                </span>
                            </div>
                            <span v-if="item.is_active" class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-250/50 dark:bg-emerald-950/30 dark:text-emerald-400">
                                Aktif
                            </span>
                            <span v-else class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-250/50 dark:bg-rose-950/30 dark:text-rose-450">
                                Nonaktif
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 flex items-center gap-1">
                            <CalendarClock :size="12" class="text-gray-400" />
                            {{ getDayName(item.day_of_week) }} · {{ item.start_time?.substring(0,5) }} – {{ item.end_time?.substring(0,5) }} WIB
                        </p>
                        <div class="flex items-center justify-between pt-1">
                            <span class="text-[10px] text-slate-400 dark:text-slate-500 font-medium">
                                Auto Close: {{ item.is_auto_close ? 'Ya' : 'Tidak' }}
                            </span>
                            <div class="flex gap-2">
                                <!-- Jika aktif: Tampilkan Arsipkan & Edit -->
                                <template v-if="item.is_active">
                                    <TableActionButton v-if="$can('edit-presence-schedules')" :icon="Archive" @click="toggleArchive(item)" title="Arsipkan" severity="warn" />
                                    <TableActionButton v-if="$can('edit-presence-schedules')" :icon="Edit" :href="route('admin.presence-schedules.edit', item.id)" title="Edit" severity="info" />
                                </template>
                                <!-- Jika diarsipkan: Tampilkan Aktifkan & Hapus Permanen -->
                                <template v-else>
                                    <TableActionButton v-if="$can('edit-presence-schedules')" :icon="ArchiveRestore" @click="toggleArchive(item)" title="Aktifkan" severity="success" />
                                    <TableActionButton v-if="$can('delete-presence-schedules')" :icon="Trash2" @click="confirmDelete(item)" title="Hapus Permanen" severity="danger" />
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <!-- Paginator -->
            <DataTablePaginator
                v-if="schedules && schedules.total > 0"
                :totalRecords="schedules.total"
                :rows="schedules.per_page"
                :first="paginatorFirst"
                @page="onPageChange"
            />
        </div>

        <!-- MODAL KONFIRMASI HAPUS PERMANEN (Rule 7: Red Danger Dialog) -->
        <BottomSheet
            :show="showDeleteModal"
            header="Hapus Jadwal Presensi"
            maxWidth="30rem"
            @close="showDeleteModal = false"
        >
            <div class="p-5 space-y-4">
                <div class="flex items-center gap-3 text-red-600 dark:text-red-400">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center shrink-0">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Hapus Jadwal Permanen?</h4>
                        <p class="text-xs text-gray-500">Tindakan ini permanen dan tidak dapat dibatalkan</p>
                    </div>
                </div>

                <div class="p-3.5 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800/50 rounded-md text-xs text-red-800 dark:text-red-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertTriangle :size="14" class="shrink-0" />
                        Peringatan Berbahaya:
                    </p>
                    <p v-if="itemToDelete">
                        Jadwal presensi <strong>"{{ itemToDelete?.name }}"</strong> ({{ getDayName(itemToDelete?.day_of_week) }}, {{ itemToDelete?.start_time?.substring(0,5) }}–{{ itemToDelete?.end_time?.substring(0,5) }}) akan dihapus permanen. Sesi yang sudah dibuat dari jadwal ini tidak akan terhapus.
                    </p>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" :disabled="deleteForm.processing" />
                    <PrimaryButton
                        label="Ya, Hapus Permanen"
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
