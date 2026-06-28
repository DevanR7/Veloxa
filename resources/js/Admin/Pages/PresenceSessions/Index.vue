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
import Modal from '@/Components/UI/Modal.vue';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import { Plus, Edit, Trash2, CalendarClock, Search } from 'lucide-vue-next';

const props = defineProps({
    sessions: Object,
    filters: Object,
});

const search = ref(props.filters?.search || '');

watch(search, throttle((val) => {
    router.get(route('admin.presence-sessions.index'), { search: val }, { preserveState: true, replace: true });
}, 300));

const onPageChange = (event) => {
    router.get(route('admin.presence-sessions.index'), {
        page: event.page + 1,
        per_page: event.rows,
        search: search.value,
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
                <div class="text-xs text-gray-500 dark:text-gray-400 font-medium">
                    {{ sessions.total ?? 0 }} sesi ditemukan
                </div>
                <div class="w-full sm:w-80 shrink-0">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama sesi..." />
                </div>
            </div>

            <!-- Table -->
            <ResponsiveTable :items="sessions.data">
                <template #desktop>
                    <DataTable :value="sessions.data" dataKey="id" :paginator="false" hoverableRows>
                        <Column field="name" header="Nama Sesi" sortable />
                        <Column header="Tanggal">
                            <template #body="{ data }">{{ formatDate(data.date) }}</template>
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
                                <Tag :value="data.status === 'open' ? 'Buka' : 'Tutup'" :severity="data.status === 'open' ? 'success' : 'danger'" />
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
                    <div class="p-4 space-y-1">
                        <p class="font-semibold text-gray-900 dark:text-white">{{ item.name }}</p>
                        <p class="text-sm text-gray-500">{{ formatDate(item.date) }} · {{ item.start_time?.substring(0,5) }} – {{ item.end_time?.substring(0,5) }}</p>
                        <Tag :value="item.status === 'open' ? 'Buka' : 'Tutup'" :severity="item.status === 'open' ? 'success' : 'danger'" class="mt-1" />
                        <div class="flex gap-2 pt-2">
                            <TableActionButton v-if="$can('manage-presence-sessions')" :icon="Edit" :href="route('admin.presence-sessions.edit', item.id)" title="Edit" severity="info" />
                            <TableActionButton v-if="$can('manage-presence-sessions')" :icon="Trash2" @click="confirmDelete(item)" title="Hapus" severity="danger" />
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
        <Modal :show="showDeleteModal" header="Hapus Sesi Presensi" maxWidth="sm" @close="showDeleteModal = false">
            <p class="text-gray-600 dark:text-gray-400">
                Apakah Anda yakin ingin menghapus sesi <strong>"{{ itemToDelete?.name }}"</strong>?
                Data log presensi yang terkait dengan sesi ini juga akan ikut terhapus.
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
