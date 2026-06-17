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

import { Package, Search, Plus, Archive, Edit, RefreshCw, XCircle, Eye, Tag, MapPin } from 'lucide-vue-next';

const props = defineProps({ products: Object, filters: Object });

const confirm = useConfirm();
const search = ref(props.filters.search || '');
const isTrash = ref(props.filters.status === 'trash');

const tabOptions = [
    { label: 'Produk Aktif', value: false, icon: Package },
    { label: 'Arsip / Sampah', value: true, icon: Archive }
];

watch(search, throttle((value) => {
    router.get(route('admin.products.index'), { search: value, status: isTrash.value ? 'trash' : null }, { preserveState: true, replace: true });
}, 300));

watch(isTrash, (newValue) => {
    router.get(route('admin.products.index'), { status: newValue ? 'trash' : null, search: search.value }, { preserveState: true });
});

const onPageChange = (event) => {
    router.get(route('admin.products.index'), { page: event.page + 1, per_page: event.rows, search: search.value, status: isTrash.value ? 'trash' : null }, { preserveState: true, preserveScroll: true });
};

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);

const confirmArchive = (id) => confirm.require({ message: 'Arsipkan produk ini?', header: 'Konfirmasi', acceptClass: 'p-button-warning', accept: () => router.delete(route('admin.products.destroy', id)) });
const confirmForceDelete = (id) => confirm.require({ message: 'Hapus permanen produk ini beserta gambarnya?', header: 'Hapus Permanen', acceptClass: 'p-button-danger', accept: () => router.delete(route('admin.products.forceDelete', id)) });
const restoreData = (id) => router.patch(route('admin.products.restore', id));
</script>

<template>
    <Head title="Katalog Produk" />

    <AuthenticatedLayout>
        <PageHeader title="Katalog Produk" subtitle="Manajemen master data barang, harga, dan ketersediaan stok.">
            <Link :href="route('admin.products.create')" v-if="!isTrash">
                <PrimaryButton :icon="Plus" label="Tambah Produk" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col md:flex-row gap-4 items-center justify-between rounded-t-2xl">
                <TabSwitcher v-model="isTrash" :options="tabOptions" />
                <div class="w-full md:w-80">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama atau SKU..." />
                </div>
            </div>

            <ResponsiveTable :items="products.data">
                <template #desktop>
                    <DataTable :value="products.data" dataKey="product_id" :paginator="false" hoverableRows>
                        
                        <Column header="Produk" style="width: 35%">
                            <template #body="{ data }">
                                <div class="flex items-center gap-3">
                                    <div class="w-12 h-12 rounded-lg bg-gray-100 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 flex shrink-0 items-center justify-center overflow-hidden">
                                        <img v-if="data.image_path" :src="'/storage/' + data.image_path" class="w-full h-full object-cover" />
                                        <Package v-else :size="24" class="text-gray-400" />
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="font-bold text-gray-900 dark:text-white line-clamp-1">{{ data.product_name }}</span>
                                        <span class="text-xs font-mono text-gray-500">{{ data.product_code }}</span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column header="Kategori & Brand">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1 text-[11px]">
                                    <span class="bg-blue-50 text-blue-600 px-2 py-0.5 rounded border border-blue-200 w-fit flex items-center gap-1 dark:bg-blue-900/30"><Tag :size="10"/> {{ data.category?.name || 'Tanpa Kategori' }}</span>
                                    <span class="bg-indigo-50 text-indigo-600 px-2 py-0.5 rounded border border-indigo-200 w-fit flex items-center gap-1 dark:bg-indigo-900/30"><MapPin :size="10"/> {{ data.brand?.name || 'No Brand' }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Harga Jual & Stok">
                            <template #body="{ data }">
                                <div class="flex flex-col">
                                    <span class="font-black text-green-600 dark:text-green-400">{{ formatCurrency(data.selling_price) }}</span>
                                    <span class="text-xs font-semibold text-gray-600 dark:text-gray-400 mt-1">Stok: {{ data.stock_quantity }} {{ data.unit?.name }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Status" align="center">
                            <template #body="{ data }">
                                <span v-if="data.is_active" class="px-2 py-1 rounded text-[10px] font-bold uppercase bg-green-50 text-green-600 border border-green-200">Aktif</span>
                                <span v-else class="px-2 py-1 rounded text-[10px] font-bold uppercase bg-red-50 text-red-600 border border-red-200">Nonaktif</span>
                            </template>
                        </Column>

                        <Column header="Aksi" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <template v-if="!isTrash">
                                        <TableActionButton :icon="Eye" :href="route('admin.products.show', data.product_id)" title="Detail" severity="success" />
                                        <TableActionButton :icon="Edit" :href="route('admin.products.edit', data.product_id)" title="Edit" severity="info" />
                                        <TableActionButton :icon="Archive" @click="confirmArchive(data.product_id)" title="Arsipkan" severity="warn" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton :icon="RefreshCw" @click="restoreData(data.product_id)" title="Pulihkan" severity="success" />
                                        <TableActionButton :icon="XCircle" @click="confirmForceDelete(data.product_id)" title="Hapus Permanen" severity="danger" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start gap-2">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-lg bg-gray-100 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 flex shrink-0 items-center justify-center overflow-hidden">
                                    <img v-if="data.image_path" :src="'/storage/' + data.image_path" class="w-full h-full object-cover" />
                                    <Package v-else :size="24" class="text-gray-400" />
                                </div>
                                <div class="flex flex-col">
                                    <span class="font-bold text-gray-900 dark:text-white">{{ data.product_name }}</span>
                                    <span class="text-xs font-mono text-gray-500">{{ data.product_code }}</span>
                                </div>
                            </div>
                            <span v-if="data.is_active" class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-green-50 text-green-600 border border-green-200">Aktif</span>
                            <span v-else class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-red-50 text-red-600 border border-red-200">Nonaktif</span>
                        </div>
                        <div class="flex flex-wrap gap-2 text-[10px] bg-gray-50 dark:bg-gray-800/50 p-2 rounded-lg border border-gray-100 dark:border-gray-800 justify-between items-center">
                            <div class="flex flex-col gap-1">
                                <span class="bg-blue-50 text-blue-600 px-2 py-0.5 rounded border border-blue-200 w-fit flex items-center gap-1 dark:bg-blue-900/30"><Tag :size="10"/> {{ data.category?.name || 'Tanpa Kategori' }}</span>
                                <span class="bg-indigo-50 text-indigo-600 px-2 py-0.5 rounded border border-indigo-200 w-fit flex items-center gap-1 dark:bg-indigo-900/30"><MapPin :size="10"/> {{ data.brand?.name || 'No Brand' }}</span>
                            </div>
                            <div class="text-right">
                                <div class="font-black text-green-600 dark:text-green-400 text-sm">{{ formatCurrency(data.selling_price) }}</div>
                                <div class="text-gray-500 font-semibold">Stok: {{ data.stock_quantity }} {{ data.unit?.name }}</div>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <template v-if="!isTrash">
                                <SecondaryButton :icon="Eye" label="Detail" :href="route('admin.products.show', data.product_id)" class="!text-xs" severity="success" />
                                <SecondaryButton :icon="Edit" label="Edit" :href="route('admin.products.edit', data.product_id)" class="!text-xs" />
                                <SecondaryButton :icon="Archive" label="Arsipkan" @click="confirmArchive(data.product_id)" severity="warn" class="!text-xs" />
                            </template>
                            <template v-else>
                                <SecondaryButton :icon="RefreshCw" label="Pulihkan" @click="restoreData(data.product_id)" class="!text-xs" severity="success" />
                                <SecondaryButton :icon="XCircle" label="Hapus" @click="confirmForceDelete(data.product_id)" severity="danger" class="!text-xs" />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="products.total" :rows="products.per_page" :first="(products.current_page - 1) * products.per_page" @page="onPageChange" />
        </div>
    </AuthenticatedLayout>
</template>
