<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useConfirm } from 'primevue/useconfirm';
import throttle from 'lodash/throttle';
import { useForm } from '@inertiajs/vue3';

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
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Column from 'primevue/column';
import { Plus, Edit, Trash2, CalendarClock, Search } from 'lucide-vue-next';

const props = defineProps({
    sessions: Object,
    filters: Object,
    branches: Array,
});

const search = ref(props.filters?.search || '');
const branchId = ref(props.filters?.branch_id || '');

watch(search, throttle((val) => {
    router.get(route('admin.presence-sessions.index'), {
        search: val,
        branch_id: branchId.value || null,
    }, { preserveState: true, replace: true });
}, 300));

watch(branchId, (val) => {
    router.get(route('admin.presence-sessions.index'), {
        search: search.value,
        branch_id: val || null,
    }, { preserveState: true });
});

const onPageChange = (event) => {
    router.get(route('admin.presence-sessions.index'), {
        page: event.page + 1,
        per_page: event.rows,
        search: search.value,
        branch_id: branchId.value || null,
    }, { preserveState: true, preserveScroll: true });
};

const paginatorFirst = computed(() => ((props.sessions.current_page - 1) * props.sessions.per_page));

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

        <CardWrapper>
            <!-- Toolbar -->
            <div class="p-4 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-t-2xl">
                <div class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                    {{ sessions.total ?? 0 }} sesi ditemukan
                </div>
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full sm:w-auto">
                    <SelectInput
                        v-if="branches && branches.length > 0"
                        v-model="branchId"
                        :options="branches"
                        optionLabel="name"
                        optionValue="id"
                        placeholder="Semua Cabang"
                        class="!w-full sm:!w-48 text-xs"
                        showClear
                        filter
                    />
                    <div class="w-full sm:w-80 shrink-0">
                        <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama sesi..." />
                    </div>
                </div>
            </div>

            <!-- Table -->
            <ResponsiveTable :items="sessions.data">
                <template #desktop>
                    <DataTable :value="sessions.data" dataKey="id" :paginator="false" hoverableRows>
                        <Column field="name" header="Nama Sesi" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-2.5 font-medium text-gray-950 dark:text-gray-100">
                                    <div class="w-7 h-7 rounded bg-indigo-50 dark:bg-indigo-950/20 flex items-center justify-center border border-indigo-100/50 dark:border-indigo-900/30">
                                        <CalendarClock :size="14" class="text-indigo-600 dark:text-indigo-400" />
                                    </div>
                                    <span>{{ data.name }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column v-if="branches && branches.length > 0" header="Cabang">
                            <template #body="{ data }">
                                <span class="font-medium text-slate-700 dark:text-slate-300">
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
                v-if="sessions.total > 0"
                :totalRecords="sessions.total"
                :rows="sessions.per_page"
                :first="paginatorFirst"
                @page="onPageChange"
            />
        </CardWrapper>

        <!-- Delete Modal -->
        <BottomSheet :show="showDeleteModal" header="Hapus Sesi Presensi" maxWidth="32rem" @close="showDeleteModal = false">
            <p class="text-slate-650 dark:text-slate-400 text-sm">
                Apakah Anda yakin ingin menghapus sesi <strong>"{{ itemToDelete?.name }}"</strong>?
                Data log presensi yang terkait dengan sesi ini juga akan ikut terhapus.
            </p>
            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" />
                    <PrimaryButton label="Hapus" :isLoading="deleteForm.processing" @click="executeDelete" severity="danger" />
                </div>
            </template>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
