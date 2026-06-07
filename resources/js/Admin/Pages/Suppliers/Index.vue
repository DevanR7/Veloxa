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
import TextInput from '@/Components/Form/TextInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Column from 'primevue/column';

import { Search, Plus, Eye, Edit, Trash2, RotateCcw, Store, Package } from 'lucide-vue-next';

const props = defineProps({
    suppliers: Object,
    filters: Object,
});

const confirm = useConfirm();
const search = ref(props.filters.search || '');
const status = ref(props.filters.status || null);

watch([search, status], throttle(([newSearch, newStatus]) => {
    router.get(route('admin.suppliers.index'), { search: newSearch, status: newStatus }, { preserveState: true, replace: true });
}, 300));

const onPageChange = (event) => {
    router.get(route('admin.suppliers.index'), { page: event.page + 1, per_page: event.rows, search: search.value, status: status.value }, { preserveState: true, preserveScroll: true });
};

const deleteSupplier = (id) => {
    confirm.require({
        message: 'Apakah Anda yakin ingin menonaktifkan supplier ini?',
        header: 'Hapus Supplier',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.suppliers.destroy', id))
    });
};

const statusOptions = [
    { label: 'Aktif', value: null, icon: Store },
    { label: 'Dihapus (Archived)', value: 'deleted', icon: Trash2 },
];
</script>

<template>
    <Head title="Manajemen Supplier" />

    <AuthenticatedLayout>
        <PageHeader title="Database Supplier" subtitle="Kelola data vendor, rekening pembayaran, dan saldo deposit.">
            <Link :href="route('admin.suppliers.create')">
                <PrimaryButton :icon="Plus" label="Tambah Supplier" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col md:flex-row gap-4 items-center justify-between rounded-t-2xl">
                <div class="w-full md:w-1/2">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari Nama, Kode, PIC, atau Telp..." />
                </div>
                <div class="w-full md:w-auto flex justify-start md:justify-end">
                    <TabSwitcher v-model="status" :options="statusOptions" />
                </div>
            </div>

            <ResponsiveTable :items="suppliers.data">
                <template #desktop>
                    <DataTable :value="suppliers.data" dataKey="supplier_id" :paginator="false" hoverableRows>
                        
                        <Column field="supplier_code" header="Kode" sortable>
                            <template #body="{ data }">
                                <span class="font-bold font-mono tracking-wider text-gray-900 dark:text-white">{{ data.supplier_code }}</span>
                            </template>
                        </Column>

                        <Column field="supplier_name" header="Nama Supplier & PIC" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1">
                                    <span class="font-bold text-gray-900 dark:text-white flex items-center gap-1.5"><Store :size="14" class="text-indigo-500" /> {{ data.supplier_name }}</span>
                                    <span class="text-xs text-gray-500">{{ data.person_in_charge || 'Tanpa PIC' }} &bull; {{ data.phone_number || '-' }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="products_count" header="Total Produk" align="center">
                            <template #body="{ data }">
                                <span class="inline-flex items-center gap-1.5 bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300 px-2.5 py-1 rounded font-bold text-xs">
                                    <Package :size="12" /> {{ data.products_count }} item
                                </span>
                            </template>
                        </Column>

                        <Column header="Status" align="center">
                            <template #body="{ data }">
                                <span v-if="!data.deleted_at" class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-green-50 text-green-600 border border-green-200">Aktif</span>
                                <span v-else class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-red-50 text-red-600 border border-red-200">Dihapus</span>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 10rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <TableActionButton v-if="data.deleted_at" :icon="RotateCcw" @click="router.patch(route('admin.suppliers.restore', data.supplier_id))" title="Pulihkan" severity="success" />
                                    
                                    <TableActionButton :icon="Eye" :href="route('admin.suppliers.show', data.supplier_id)" title="Detail & Ledger" severity="info" />
                                    <TableActionButton v-if="!data.deleted_at" :icon="Edit" :href="route('admin.suppliers.edit', data.supplier_id)" title="Edit" severity="warning" />
                                    <TableActionButton v-if="!data.deleted_at" :icon="Trash2" @click="deleteSupplier(data.supplier_id)" title="Hapus" severity="danger" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 flex flex-col gap-3" :class="item.deleted_at ? 'opacity-60' : ''">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col gap-1">
                                <span class="font-bold font-mono tracking-wider text-sm">{{ item.supplier_code }}</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ item.supplier_name }}</span>
                                <span class="text-xs text-gray-500">{{ item.phone_number }}</span>
                            </div>
                            <span v-if="!item.deleted_at" class="px-2 py-0.5 rounded text-[9px] font-bold uppercase bg-green-50 text-green-600">Aktif</span>
                            <span v-else class="px-2 py-0.5 rounded text-[9px] font-bold uppercase bg-red-50 text-red-600">Dihapus</span>
                        </div>
                        <div class="flex justify-end gap-1.5 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <Link :href="route('admin.suppliers.show', item.supplier_id)" class="flex-1 max-w-[120px]">
                                <PrimaryButton :icon="Eye" label="Detail" class="w-full justify-center !py-1.5 !text-xs h-8" />
                            </Link>
                            <TableActionButton v-if="!item.deleted_at" :icon="Edit" :href="route('admin.suppliers.edit', item.supplier_id)" severity="warning" />
                            <TableActionButton v-if="!item.deleted_at" :icon="Trash2" @click="deleteSupplier(item.supplier_id)" severity="danger" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="suppliers.total" :rows="suppliers.per_page" :first="(suppliers.current_page - 1) * suppliers.per_page" @page="onPageChange" />
        </div>
    </AuthenticatedLayout>
</template>