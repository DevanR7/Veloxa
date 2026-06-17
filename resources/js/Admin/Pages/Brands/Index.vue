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

import { ShieldCheck, Search, Plus, Archive, Edit, RefreshCw, XCircle, Award } from 'lucide-vue-next';

const props = defineProps({
    brands: Object,
    filters: Object,
});

const confirm = useConfirm();
const search = ref(props.filters.search || '');
const isTrash = ref(props.filters.status === 'trash');

watch(search, throttle((value) => {
    router.get(route('admin.brands.index'), { search: value, status: isTrash.value ? 'trash' : null }, { preserveState: true, replace: true });
}, 300));

const toggleTrash = () => {
    isTrash.value = !isTrash.value;
    router.get(route('admin.brands.index'), { status: isTrash.value ? 'trash' : null }, { preserveState: true });
};

const onPageChange = (event) => {
    router.get(route('admin.brands.index'), { page: event.page + 1, per_page: event.rows, search: search.value, status: isTrash.value ? 'trash' : null }, { preserveState: true, preserveScroll: true });
};

const confirmArchive = (id) => {
    confirm.require({ message: 'Arsipkan merek ini? Merek tidak akan muncul lagi di formulir produk baru.', header: 'Konfirmasi Arsip', acceptClass: 'p-button-warning', accept: () => router.delete(route('admin.brands.destroy', id)) });
};
const confirmForceDelete = (id) => {
    confirm.require({ message: 'Hapus permanen merek ini beserta file logonya?', header: 'Hapus Permanen', acceptClass: 'p-button-danger', accept: () => router.delete(route('admin.brands.forceDelete', id)) });
};
const restoreData = (id) => router.patch(route('admin.brands.restore', id));
</script>

<template>
    <Head title="Manajemen Merek (Brand)" />

    <AuthenticatedLayout>
        <PageHeader title="Merek / Brand" subtitle="Kelola nama merek dan logo untuk melengkapi identitas produk.">
            <SecondaryButton v-if="!isTrash" :icon="Archive" label="Arsip" @click="toggleTrash" />
            <SecondaryButton v-else :icon="ShieldCheck" label="Merek Aktif" @click="toggleTrash" />
            <Link :href="route('admin.brands.create')" v-if="!isTrash">
                <PrimaryButton :icon="Plus" label="Tambah Merek" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col md:flex-row gap-4 items-center justify-between rounded-t-2xl">
                <div class="w-full md:w-80">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama merek..." />
                </div>
                <div v-if="isTrash" class="text-sm font-semibold text-red-500 bg-red-50 dark:bg-red-900/30 px-3 py-1.5 rounded-lg border border-red-200 dark:border-red-800 flex items-center gap-2">
                    <Archive :size="16" /> Menampilkan Arsip
                </div>
            </div>

            <ResponsiveTable :items="brands.data">
                <template #desktop>
                    <DataTable :value="brands.data" dataKey="brand_id" :paginator="false" hoverableRows>
                        
                        <Column field="name" header="Identitas Merek" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 flex items-center justify-center shrink-0 overflow-hidden shadow-sm">
                                        <img v-if="data.logo_path" :src="'/storage/' + data.logo_path" class="w-full h-full object-contain p-1.5" />
                                        <Award v-else :size="24" class="text-gray-300 dark:text-gray-600" />
                                    </div>
                                    <span class="font-bold text-gray-900 dark:text-white text-base">{{ data.name }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Status" align="center" style="width: 15%">
                            <template #body="{ data }">
                                <span v-if="data.is_active" class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-green-50 text-green-600 border border-green-200">Aktif</span>
                                <span v-else class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-gray-100 text-gray-600 border border-gray-200 dark:bg-gray-800 dark:border-gray-700">Nonaktif</span>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <template v-if="!isTrash">
                                        <TableActionButton :icon="Edit" :href="route('admin.brands.edit', data.brand_id)" title="Edit" severity="info" />
                                        <TableActionButton :icon="Archive" @click="confirmArchive(data.brand_id)" title="Arsipkan" severity="warn" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton :icon="RefreshCw" @click="restoreData(data.brand_id)" title="Pulihkan" severity="success" />
                                        <TableActionButton :icon="XCircle" @click="confirmForceDelete(data.brand_id)" title="Hapus Permanen" severity="danger" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 flex items-center justify-center shrink-0 overflow-hidden shadow-sm">
                                    <img v-if="data.logo_path" :src="'/storage/' + data.logo_path" class="w-full h-full object-contain p-1" />
                                    <Award v-else :size="20" class="text-gray-300 dark:text-gray-600" />
                                </div>
                                <span class="font-bold text-gray-900 dark:text-white">{{ data.name }}</span>
                            </div>
                            <span v-if="data.is_active" class="px-2 py-0.5 rounded text-[9px] font-bold uppercase bg-green-50 text-green-600 border border-green-200 shrink-0">Aktif</span>
                            <span v-else class="px-2 py-0.5 rounded text-[9px] font-bold uppercase bg-gray-100 text-gray-600 shrink-0">Nonaktif</span>
                        </div>
                        
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800 mt-1">
                            <template v-if="!isTrash">
                                <SecondaryButton :icon="Edit" label="Edit" :href="route('admin.brands.edit', data.brand_id)" class="!text-xs" />
                                <SecondaryButton :icon="Archive" label="Arsip" @click="confirmArchive(data.brand_id)" severity="warn" class="!text-xs" />
                            </template>
                            <template v-else>
                                <SecondaryButton :icon="RefreshCw" label="Pulihkan" @click="restoreData(data.brand_id)" severity="success" class="!text-xs" />
                                <SecondaryButton :icon="XCircle" label="Hapus" @click="confirmForceDelete(data.brand_id)" severity="danger" class="!text-xs" />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="brands.total" :rows="brands.per_page" :first="(brands.current_page - 1) * brands.per_page" @page="onPageChange" />
        </div>
    </AuthenticatedLayout>
</template>
