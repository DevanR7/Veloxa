<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Column from 'primevue/column';

import { Ruler, Search, Plus, Archive, Edit, RefreshCw, XCircle } from 'lucide-vue-next';

const props = defineProps({
    units: Object,
    filters: Object,
});

const confirm = useConfirm();
const search = ref(props.filters.search || '');
const isTrash = ref(props.filters.status === 'trash');

const tabOptions = [
    { label: 'Satuan Aktif', value: false, icon: Ruler },
    { label: 'Arsip', value: true, icon: Archive }
];

watch(search, throttle((value) => {
    router.get(route('admin.units.index'), { 
        search: value, 
        status: isTrash.value ? 'trash' : null 
    }, { preserveState: true, replace: true });
}, 300));

watch(isTrash, (newValue) => {
    router.get(route('admin.units.index'), { status: newValue ? 'trash' : null, search: search.value }, { preserveState: true });
});

const onPageChange = (event) => {
    router.get(route('admin.units.index'), {
        page: event.page + 1,
        per_page: event.rows,
        search: search.value,
        status: isTrash.value ? 'trash' : null
    }, { preserveState: true, preserveScroll: true });
};

const confirmArchive = (id) => {
    confirm.require({
        message: 'Arsipkan satuan ini? Satuan tidak akan bisa dipilih lagi saat menambah produk baru.',
        header: 'Konfirmasi Arsip',
        icon: 'pi pi-info-circle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.units.destroy', id))
    });
};

const confirmForceDelete = (id) => {
    confirm.require({
        message: 'Hapus permanen satuan ini? Tindakan ini tidak dapat dibatalkan.',
        header: 'Konfirmasi Hapus Permanen',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.units.force-delete', id))
    });
};

const restoreData = (id) => {
    router.patch(route('admin.units.restore', id));
};
</script>

<template>
    <Head title="Manajemen Satuan" />

    <AuthenticatedLayout>
        <PageHeader title="Manajemen Satuan" subtitle="Kelola unit pengukuran produk (contoh: Pcs, Kg, Box, Liter).">
            <Link :href="route('admin.units.create')" v-if="!isTrash">
                <PrimaryButton :icon="Plus" label="Tambah Satuan" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col md:flex-row gap-4 items-center justify-between rounded-t-2xl">
                <TabSwitcher v-model="isTrash" :options="tabOptions" />
                <div class="w-full md:w-72">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama satuan..." />
                </div>
            </div>

            <ResponsiveTable :items="units.data">
                <template #desktop>
                    <DataTable :value="units.data" dataKey="unit_id" :paginator="false" hoverableRows>
                        
                        <Column field="name" header="Nama Satuan" sortable>
                            <template #body="{ data }">
                                <span class="font-bold text-gray-900 dark:text-gray-100">{{ data.name }}</span>
                            </template>
                        </Column>

                        <Column field="is_active" header="Status">
                            <template #body="{ data }">
                                <span v-if="data.is_active" class="px-2.5 py-1 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-green-50 text-green-600 border-green-200 dark:bg-green-900/30 dark:text-green-400 dark:border-green-800">Aktif</span>
                                <span v-else class="px-2.5 py-1 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-gray-50 text-gray-600 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700">Nonaktif</span>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <template v-if="!isTrash">
                                        <TableActionButton :icon="Edit" :href="route('admin.units.edit', data.unit_id)" title="Edit" severity="info" />
                                        <TableActionButton :icon="Archive" @click="confirmArchive(data.unit_id)" title="Arsipkan" severity="warn" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton :icon="RefreshCw" @click="restoreData(data.unit_id)" title="Pulihkan" severity="success" />
                                        <TableActionButton :icon="XCircle" @click="confirmForceDelete(data.unit_id)" title="Hapus Permanen" severity="danger" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                        
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-center">
                            <span class="font-bold text-gray-900 dark:text-gray-100">{{ data.name }}</span>
                            <span v-if="data.is_active" class="px-2 py-0.5 rounded border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-green-50 text-green-600 border-green-200">Aktif</span>
                            <span v-else class="px-2 py-0.5 rounded border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-gray-50 text-gray-600 border-gray-200">Nonaktif</span>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <template v-if="!isTrash">
                                <SecondaryButton :icon="Edit" label="Edit" :href="route('admin.units.edit', data.unit_id)" class="!text-xs" />
                                <SecondaryButton :icon="Archive" label="Arsip" @click="confirmArchive(data.unit_id)" severity="warn" class="!text-xs" />
                            </template>
                            <template v-else>
                                <SecondaryButton :icon="RefreshCw" label="Pulihkan" @click="restoreData(data.unit_id)" class="!text-xs" severity="success" />
                                <SecondaryButton :icon="XCircle" label="Hapus Permanen" @click="confirmForceDelete(data.unit_id)" severity="danger" class="!text-xs" />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="units.total" :rows="units.per_page" :first="(units.current_page - 1) * units.per_page" @page="onPageChange" />
        </div>
    </AuthenticatedLayout>
</template>

