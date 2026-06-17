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
import Column from 'primevue/column';

import { Tags, Search, Plus, Archive, Edit, RefreshCw, XCircle, Package } from 'lucide-vue-next';
import * as LucideIcons from 'lucide-vue-next';

const props = defineProps({
    categories: Object,
    filters: Object,
});

const confirm = useConfirm();
const search = ref(props.filters.search || '');
const isTrash = ref(props.filters.status === 'trash');

watch(search, throttle((value) => {
    router.get(route('admin.categories.index'), { search: value, status: isTrash.value ? 'trash' : null }, { preserveState: true, replace: true });
}, 300));

const toggleTrash = () => {
    isTrash.value = !isTrash.value;
    router.get(route('admin.categories.index'), { status: isTrash.value ? 'trash' : null }, { preserveState: true });
};

const onPageChange = (event) => {
    router.get(route('admin.categories.index'), { page: event.page + 1, per_page: event.rows, search: search.value, status: isTrash.value ? 'trash' : null }, { preserveState: true, preserveScroll: true });
};

const confirmArchive = (id) => {
    confirm.require({ message: 'Arsipkan kategori ini? Kategori tidak akan muncul di opsi penambahan produk baru.', header: 'Konfirmasi Arsip', acceptClass: 'p-button-warning', accept: () => router.delete(route('admin.categories.destroy', id)) });
};
const confirmForceDelete = (id) => {
    confirm.require({ message: 'Hapus permanen kategori ini? Pastikan tidak ada produk yang masih menggunakan kategori ini.', header: 'Hapus Permanen', acceptClass: 'p-button-danger', accept: () => router.delete(route('admin.categories.forceDelete', id)) });
};
const restoreData = (id) => router.patch(route('admin.categories.restore', id));

// Fungsi pemanggil Icon Dinamis
const getIcon = (iconName) => {
    if (!iconName) return LucideIcons.Tag;
    const pascalName = iconName.charAt(0).toUpperCase() + iconName.slice(1);
    return LucideIcons[pascalName] || LucideIcons.Tag;
};
</script>

<template>
    <Head title="Kategori Produk" />

    <AuthenticatedLayout>
        <PageHeader title="Kategori Produk" subtitle="Kelola klasifikasi dan pengelompokan barang untuk katalog.">
            <SecondaryButton v-if="!isTrash" :icon="Archive" label="Arsip" @click="toggleTrash" />
            <SecondaryButton v-else :icon="Tags" label="Kategori Aktif" @click="toggleTrash" />
            <Link :href="route('admin.categories.create')" v-if="!isTrash">
                <PrimaryButton :icon="Plus" label="Tambah Kategori" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col md:flex-row gap-4 items-center justify-between rounded-t-2xl">
                <div class="w-full md:w-80">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama kategori..." />
                </div>
                <div v-if="isTrash" class="text-sm font-semibold text-red-500 bg-red-50 dark:bg-red-900/30 px-3 py-1.5 rounded-lg border border-red-200 dark:border-red-800 flex items-center gap-2">
                    <Archive :size="16" /> Menampilkan Arsip
                </div>
            </div>

            <ResponsiveTable :items="categories.data">
                <template #desktop>
                    <DataTable :value="categories.data" dataKey="category_id" :paginator="false" hoverableRows>
                        
                        <Column field="name" header="Nama Kategori" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800 flex items-center justify-center shrink-0">
                                        <component :is="getIcon(data.icon)" :size="20" />
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="font-bold text-gray-900 dark:text-white">{{ data.name }}</span>
                                        <span class="text-[11px] font-mono text-gray-500">{{ data.slug }}</span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column field="description" header="Deskripsi">
                            <template #body="{ data }">
                                <span class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2 w-full max-w-sm">{{ data.description || '-' }}</span>
                            </template>
                        </Column>

                        <Column field="products_count" header="Total Produk" sortable align="center">
                            <template #body="{ data }">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400 border border-blue-200 dark:border-blue-800">
                                    <Package :size="12" /> {{ data.products_count }} Item
                                </span>
                            </template>
                        </Column>

                        <Column header="Status" align="center">
                            <template #body="{ data }">
                                <span v-if="data.is_active" class="px-2 py-1 rounded text-[10px] font-bold uppercase tracking-wider bg-green-50 text-green-600 border border-green-200">Aktif</span>
                                <span v-else class="px-2 py-1 rounded text-[10px] font-bold uppercase tracking-wider bg-gray-100 text-gray-600 border border-gray-200 dark:bg-gray-800 dark:border-gray-700">Nonaktif</span>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <template v-if="!isTrash">
                                        <TableActionButton :icon="Edit" :href="route('admin.categories.edit', data.category_id)" title="Edit" severity="info" />
                                        <TableActionButton :icon="Archive" @click="confirmArchive(data.category_id)" title="Arsipkan" severity="warn" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton :icon="RefreshCw" @click="restoreData(data.category_id)" title="Pulihkan" severity="success" />
                                        <TableActionButton :icon="XCircle" @click="confirmForceDelete(data.category_id)" title="Hapus Permanen" severity="danger" />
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
                                <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                                    <component :is="getIcon(data.icon)" :size="20" />
                                </div>
                                <div class="flex flex-col">
                                    <span class="font-bold text-gray-900 dark:text-white">{{ data.name }}</span>
                                    <span class="text-[10px] font-mono text-gray-500">{{ data.slug }}</span>
                                </div>
                            </div>
                            <span v-if="data.is_active" class="px-2 py-0.5 rounded text-[9px] font-bold uppercase bg-green-50 text-green-600 border border-green-200">Aktif</span>
                            <span v-else class="px-2 py-0.5 rounded text-[9px] font-bold uppercase bg-gray-100 text-gray-600">Nonaktif</span>
                        </div>
                        
                        <div class="flex items-center justify-between text-xs mt-1 bg-gray-50 dark:bg-gray-800 p-2 rounded-lg border border-gray-100 dark:border-gray-700">
                            <span class="text-gray-500">Jumlah Produk:</span>
                            <span class="font-bold flex items-center gap-1"><Package :size="14" class="text-blue-500"/> {{ data.products_count }} Item</span>
                        </div>

                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <template v-if="!isTrash">
                                <SecondaryButton :icon="Edit" label="Edit" :href="route('admin.categories.edit', data.category_id)" class="!text-xs" />
                                <SecondaryButton :icon="Archive" label="Arsip" @click="confirmArchive(data.category_id)" severity="warn" class="!text-xs" />
                            </template>
                            <template v-else>
                                <SecondaryButton :icon="RefreshCw" label="Pulihkan" @click="restoreData(data.category_id)" severity="success" class="!text-xs" />
                                <SecondaryButton :icon="XCircle" label="Hapus" @click="confirmForceDelete(data.category_id)" severity="danger" class="!text-xs" />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="categories.total" :rows="categories.per_page" :first="(categories.current_page - 1) * categories.per_page" @page="onPageChange" />
        </div>
    </AuthenticatedLayout>
</template>
