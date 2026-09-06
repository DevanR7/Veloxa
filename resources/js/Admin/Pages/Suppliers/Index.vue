<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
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
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Column from 'primevue/column';

import { Search, Plus, Eye, Edit, Trash2, RotateCcw, Store, Package } from 'lucide-vue-next';

const props = defineProps({
    suppliers: Object,
    filters: Object,
});

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || null);

// BottomSheet Confirmation Modal State
const showConfirmModal = ref(false);
const confirmTitle = ref('');
const confirmMessage = ref('');
const confirmActionType = ref('danger'); // 'danger' | 'success'
const confirmActionHandler = ref(null);

const openConfirm = ({ title, message, type = 'danger', onConfirm }) => {
    confirmTitle.value = title;
    confirmMessage.value = message;
    confirmActionType.value = type;
    confirmActionHandler.value = onConfirm;
    showConfirmModal.value = true;
};

const handleConfirm = () => {
    if (confirmActionHandler.value) {
        confirmActionHandler.value();
    }
    showConfirmModal.value = false;
};

watch([search, status], throttle(([newSearch, newStatus]) => {
    router.get(route('admin.suppliers.index'), { search: newSearch, status: newStatus }, { preserveState: true, replace: true });
}, 300));

const onPageChange = (event) => {
    router.get(route('admin.suppliers.index'), { page: event.page + 1, per_page: event.rows, search: search.value, status: status.value }, { preserveState: true, preserveScroll: true });
};

const deleteSupplier = (supplier) => {
    openConfirm({
        title: 'Nonaktifkan Supplier',
        message: `Apakah Anda yakin ingin menonaktifkan supplier ${supplier.supplier_name}?`,
        type: 'danger',
        onConfirm: () => router.delete(route('admin.suppliers.destroy', supplier.supplier_id))
    });
};

const restoreSupplier = (supplier) => {
    openConfirm({
        title: 'Pulihkan Supplier',
        message: `Apakah Anda yakin ingin memulihkan kembali supplier ${supplier.supplier_name}?`,
        type: 'success',
        onConfirm: () => router.patch(route('admin.suppliers.restore', supplier.supplier_id))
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

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-lg">
                <!-- Baris 1: TabSwitcher cakupan global -->
                <div class="w-full flex justify-start overflow-x-auto pb-1 sm:pb-0">
                    <TabSwitcher v-model="status" :options="statusOptions" />
                </div>

                <!-- Divider -->
                <div class="border-t border-gray-150 dark:border-gray-800 -mx-4"></div>

                <!-- Baris 2: Pencarian -->
                <div class="w-full sm:w-80">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari Nama, Kode, PIC, atau Telp..." />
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
                                    <TableActionButton v-if="data.deleted_at" :icon="RotateCcw" @click="restoreSupplier(data)" title="Pulihkan" severity="success" />
                                    
                                    <TableActionButton :icon="Eye" :href="route('admin.suppliers.show', data.supplier_id)" title="Detail & Ledger" severity="info" />
                                    <TableActionButton v-if="!data.deleted_at" :icon="Edit" :href="route('admin.suppliers.edit', data.supplier_id)" title="Edit" severity="warning" />
                                    <TableActionButton v-if="!data.deleted_at" :icon="Trash2" @click="deleteSupplier(data)" title="Hapus" severity="danger" />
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
                        <div class="flex justify-end items-center gap-1.5 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <TableActionButton v-if="item.deleted_at" :icon="RotateCcw" @click="restoreSupplier(item)" title="Pulihkan" severity="success" />
                            <TableActionButton :icon="Eye" :href="route('admin.suppliers.show', item.supplier_id)" title="Detail" severity="info" />
                            <TableActionButton v-if="!item.deleted_at" :icon="Edit" :href="route('admin.suppliers.edit', item.supplier_id)" severity="warning" />
                            <TableActionButton v-if="!item.deleted_at" :icon="Trash2" @click="deleteSupplier(item)" severity="danger" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="suppliers.total" :rows="suppliers.per_page" :first="(suppliers.current_page - 1) * suppliers.per_page" @page="onPageChange" />
        </div>

        <!-- BottomSheet Modal Konfirmasi Aksi (Desktop Modal / Mobile Bottom Sheet) -->
        <BottomSheet :show="showConfirmModal" :header="confirmTitle" maxWidth="28rem" @close="showConfirmModal = false">
            <div class="space-y-4 pt-1">
                <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">{{ confirmMessage }}</p>
                <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showConfirmModal = false" class="!text-xs" />
                    <PrimaryButton 
                        :label="confirmTitle.includes('Nonaktifkan') ? 'Ya, Lanjutkan' : 'Ya, Pulihkan'" 
                        @click="handleConfirm" 
                        :class="confirmActionType === 'danger' ? '!bg-red-600 hover:!bg-red-700 !border-red-600' : ''"
                        class="!text-xs" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>

