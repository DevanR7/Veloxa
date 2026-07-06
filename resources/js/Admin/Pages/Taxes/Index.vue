<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";
import throttle from 'lodash/throttle';

// Komponen Standar
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import Column from 'primevue/column';

// Lucide Icons
import { Receipt, Search, Plus, Trash2, Edit, RefreshCw, XCircle, Archive } from 'lucide-vue-next';

const props = defineProps({
    taxes: Object,
    filters: Object,
});

const confirm = useConfirm();
const search = ref(props.filters.search || '');
const isTrash = ref(props.filters.status === 'trash');

const tabOptions = [
    { label: 'Data Aktif', value: false, icon: Receipt },
    { label: 'Arsip', value: true, icon: Archive }
];

// Fungsi Pencarian
watch(search, throttle((value) => {
    router.get(route('admin.taxes.index'), { 
        search: value, 
        status: isTrash.value ? 'trash' : null 
    }, { preserveState: true, replace: true });
}, 300));

// Pindah Tab
watch(isTrash, (newValue) => {
    router.get(route('admin.taxes.index'), { status: newValue ? 'trash' : null, search: search.value }, { preserveState: true });
});

// Fungsi Paginasi
const onPageChange = (event) => {
    router.get(route('admin.taxes.index'), {
        page: event.page + 1,
        per_page: event.rows,
        search: search.value,
        status: isTrash.value ? 'trash' : null
    }, { preserveState: true, preserveScroll: true });
};

// Konfirmasi Hapus Data
const confirmDelete = (id, isForce = false) => {
    confirm.require({
        message: isForce ? 'Data pajak akan dihapus permanen dan tidak bisa dikembalikan. Lanjutkan?' : 'Arsipkan tarif pajak ini?',
        header: 'Konfirmasi Penghapusan',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => {
            if (isForce) {
                router.delete(route('admin.taxes.force-delete', id));
            } else {
                router.delete(route('admin.taxes.destroy', id));
            }
        }
    });
};

const restoreData = (id) => {
    router.patch(route('admin.taxes.restore', id));
};
</script>

<template>
    <Head title="Manajemen Pajak" />

    <AuthenticatedLayout>
        <PageHeader title="Manajemen Pajak" subtitle="Kelola tarif pajak (PPN, PPh, dll) untuk transaksi sistem.">
            <Link :href="route('admin.taxes.create')" v-if="!isTrash">
                <PrimaryButton :icon="Plus" label="Tambah Pajak" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col md:flex-row gap-4 items-center justify-between rounded-t-2xl">
                <TabSwitcher v-model="isTrash" :options="tabOptions" />
                <div class="w-full md:w-72">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama pajak..." />
                </div>
            </div>

            <ResponsiveTable :items="taxes.data">
                <template #desktop>
                    <DataTable :value="taxes.data" dataKey="id" :paginator="false" hoverableRows>
                        
                        <Column field="name" header="Nama Pajak" sortable>
                            <template #body="{ data }">
                                <span class="font-semibold text-gray-900 dark:text-gray-100">{{ data.name }}</span>
                            </template>
                        </Column>

                        <Column field="rate" header="Tarif (%)" sortable>
                            <template #body="{ data }">
                                <span class="font-mono bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 px-2 py-1 rounded border border-blue-200 dark:border-blue-800">
                                    {{ data.rate }} %
                                </span>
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
                                        <TableActionButton :icon="Edit" :href="route('admin.taxes.edit', data.id)" title="Edit" severity="info" />
                                        <TableActionButton :icon="Archive" @click="confirmDelete(data.id)" title="Arsipkan" severity="warn" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton :icon="RefreshCw" @click="restoreData(data.id)" title="Pulihkan" severity="success" />
                                        <TableActionButton :icon="XCircle" @click="confirmDelete(data.id, true)" title="Hapus Permanen" severity="danger" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                        
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col">
                                <span class="font-bold text-gray-900 dark:text-gray-100">{{ data.name }}</span>
                                <span class="font-mono text-sm text-blue-600 dark:text-blue-400 mt-1">{{ data.rate }} %</span>
                            </div>
                            <span v-if="data.is_active" class="px-2 py-0.5 rounded border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-green-50 text-green-600 border-green-200">Aktif</span>
                            <span v-else class="px-2 py-0.5 rounded border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-gray-50 text-gray-600 border-gray-200">Nonaktif</span>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <template v-if="!isTrash">
                                <SecondaryButton :icon="Edit" label="Edit" :href="route('admin.taxes.edit', data.id)" class="!text-xs" />
                                <SecondaryButton :icon="Archive" label="Arsip" @click="confirmDelete(data.id)" severity="warn" class="!text-xs" />
                            </template>
                            <template v-else>
                                <SecondaryButton :icon="RefreshCw" label="Pulihkan" @click="restoreData(data.id)" class="!text-xs" />
                                <SecondaryButton :icon="XCircle" label="Hapus Permanen" @click="confirmDelete(data.id, true)" severity="danger" class="!text-xs" />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="taxes.total" :rows="taxes.per_page" :first="(taxes.current_page - 1) * taxes.per_page" @page="onPageChange" />
        </div>
    </AuthenticatedLayout>
</template>

