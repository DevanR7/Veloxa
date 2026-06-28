<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Modal from '@/Components/UI/Modal.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import { useForm } from '@inertiajs/vue3';
import { Plus, Edit, Trash2, CalendarClock, Search, Archive } from 'lucide-vue-next';

const props = defineProps({
    schedules: Object,
    filters: Object,
});

const search = ref(props.filters?.search || '');
const activeTab = ref(props.filters?.status === 'archived' ? 'archived' : 'active');

const tabOptions = [
    { label: 'Aktif', value: 'active', icon: CalendarClock },
    { label: 'Diarsipkan', value: 'archived', icon: Archive },
];

watch(search, throttle((val) => {
    router.get(route('admin.presence-schedules.index'), {
        search: val,
        status: activeTab.value === 'archived' ? 'archived' : null,
    }, { preserveState: true, replace: true });
}, 300));

watch(activeTab, (val) => {
    router.get(route('admin.presence-schedules.index'), {
        search: search.value,
        status: val === 'archived' ? 'archived' : null,
    }, { preserveState: true });
});

const onPageChange = (event) => {
    router.get(route('admin.presence-schedules.index'), {
        page: event.page + 1,
        per_page: event.rows,
        search: search.value,
        status: activeTab.value === 'archived' ? 'archived' : null,
    }, { preserveState: true, preserveScroll: true });
};

const paginatorFirst = computed(() => ((props.schedules.current_page - 1) * props.schedules.per_page));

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

        <CardWrapper>
            <!-- Toolbar -->
            <div class="p-4 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-t-2xl">
                <div class="flex items-center gap-4">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <div class="text-xs text-gray-500 dark:text-gray-400 hidden lg:block font-medium">
                        {{ schedules.total ?? 0 }} jadwal ditemukan
                    </div>
                </div>
                <div class="w-full sm:w-80 shrink-0">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama jadwal..." />
                </div>
            </div>

            <!-- Table -->
            <ResponsiveTable :items="schedules.data">
                <template #desktop>
                    <DataTable :value="schedules.data" dataKey="id" :paginator="false" hoverableRows>
                        <Column field="name" header="Nama Jadwal" sortable />
                        <Column header="Hari">
                            <template #body="{ data }">{{ getDayName(data.day_of_week) }}</template>
                        </Column>
                        <Column header="Waktu">
                            <template #body="{ data }">
                                {{ data.start_time?.substring(0, 5) }} – {{ data.end_time?.substring(0, 5) }}
                            </template>
                        </Column>
                        <Column header="Tutup Otomatis" style="width:12rem">
                            <template #body="{ data }">
                                <Tag :value="data.is_auto_close ? 'Ya' : 'Tidak'" :severity="data.is_auto_close ? 'info' : 'secondary'" />
                            </template>
                        </Column>
                        <Column header="Status" style="width:8rem">
                            <template #body="{ data }">
                                <Tag :value="data.is_active ? 'Aktif' : 'Nonaktif'" :severity="data.is_active ? 'success' : 'danger'" />
                            </template>
                        </Column>
                        <Column header="Aksi" :exportable="false" style="width:8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <TableActionButton v-if="$can('edit-presence-schedules')" :icon="Edit" :href="route('admin.presence-schedules.edit', data.id)" title="Edit" severity="info" />
                                    <TableActionButton v-if="$can('delete-presence-schedules')" :icon="Trash2" @click="confirmDelete(data)" title="Hapus" severity="danger" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 space-y-1">
                        <p class="font-semibold text-gray-900 dark:text-white">{{ item.name }}</p>
                        <p class="text-sm text-gray-500">{{ getDayName(item.day_of_week) }} · {{ item.start_time?.substring(0,5) }} – {{ item.end_time?.substring(0,5) }}</p>
                        <Tag :value="item.is_active ? 'Aktif' : 'Nonaktif'" :severity="item.is_active ? 'success' : 'danger'" class="mt-1" />
                        <div class="flex gap-2 pt-2">
                            <TableActionButton v-if="$can('edit-presence-schedules')" :icon="Edit" :href="route('admin.presence-schedules.edit', item.id)" title="Edit" severity="info" />
                            <TableActionButton v-if="$can('delete-presence-schedules')" :icon="Trash2" @click="confirmDelete(item)" title="Hapus" severity="danger" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <!-- Paginator -->
            <DataTablePaginator
                v-if="schedules.total > 0"
                :totalRecords="schedules.total"
                :rows="schedules.per_page"
                :first="paginatorFirst"
                @page="onPageChange"
            />
        </CardWrapper>

        <!-- Delete Modal -->
        <Modal :show="showDeleteModal" header="Hapus Jadwal" maxWidth="sm" @close="showDeleteModal = false">
            <p class="text-gray-600 dark:text-gray-400">
                Apakah Anda yakin ingin menghapus jadwal <strong>"{{ itemToDelete?.name }}"</strong>? Sesi yang sudah dibuat dari jadwal ini tidak akan terhapus.
            </p>
            <template #footer>
                <div class="flex justify-end gap-3">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" />
                    <PrimaryButton label="Hapus" :isLoading="deleteForm.processing" @click="executeDelete" severity="danger" />
                </div>
            </template>
        </Modal>
    </AuthenticatedLayout>
</template>
