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

import { Building2, Search, Plus, Archive, Edit, RefreshCw, XCircle, MapPin, PackageOpen } from 'lucide-vue-next';

const props = defineProps({
    branches: Object,
    filters: Object,
});

const confirm = useConfirm();
const search = ref(props.filters.search || '');
const isTrash = ref(props.filters.status === 'trash');

const tabOptions = [
    { label: 'Cabang Aktif', value: false, icon: Building2 },
    { label: 'Nonaktif', value: true, icon: Archive }
];

watch(search, throttle((value) => {
    router.get(route('admin.branches.index'), { search: value, status: isTrash.value ? 'trash' : null }, { preserveState: true, replace: true });
}, 300));

watch(isTrash, (newValue) => {
    router.get(route('admin.branches.index'), { status: newValue ? 'trash' : null, search: search.value }, { preserveState: true });
});

const onPageChange = (event) => {
    router.get(route('admin.branches.index'), { page: event.page + 1, per_page: event.rows, search: search.value, status: isTrash.value ? 'trash' : null }, { preserveState: true, preserveScroll: true });
};

const confirmArchive = (id) => {
    confirm.require({
        message: 'Arsipkan cabang ini? Anda tidak akan bisa melakukan transaksi di cabang ini lagi.',
        header: 'Konfirmasi Penonaktifan',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.branches.destroy', id))
    });
};

const confirmForceDelete = (id) => {
    confirm.require({
        message: 'Hapus permanen cabang ini? Tindakan ini tidak dapat dibatalkan.',
        header: 'Konfirmasi Hapus Permanen',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.branches.force-delete', id))
    });
};

const restoreData = (id) => router.patch(route('admin.branches.restore', id));
</script>

<template>
    <Head title="Manajemen Cabang" />

    <AuthenticatedLayout>
        <PageHeader title="Manajemen Cabang" subtitle="Kelola daftar cabang, hierarki inventaris, dan wilayah kerja.">
            <Link :href="route('admin.branches.create')" v-if="!isTrash">
                <PrimaryButton :icon="Plus" label="Tambah Cabang" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col md:flex-row gap-4 items-center justify-between rounded-t-2xl">
                <TabSwitcher v-model="isTrash" :options="tabOptions" />
                <div class="w-full md:w-72">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama atau kode..." />
                </div>
            </div>

            <ResponsiveTable :items="branches.data">
                <template #desktop>
                    <DataTable :value="branches.data" dataKey="id" :paginator="false" hoverableRows>
                        
                        <Column field="name" header="Nama Cabang" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-gray-900 dark:text-gray-100">{{ data.name }}</span>
                                        <span v-if="data.is_hq" class="px-2 py-0.5 rounded border text-[9px] font-bold uppercase tracking-widest shadow-sm bg-blue-50 text-blue-600 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400">Pusat (HQ)</span>
                                    </div>
                                    <span class="text-xs font-mono text-gray-500">{{ data.code }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Sumber Stok Induk">
                            <template #body="{ data }">
                                <div v-if="data.is_hq" class="text-xs text-gray-400 italic">Mandiri (Pusat)</div>
                                <div v-else-if="data.inventory_source" class="flex items-center gap-1.5 text-sm text-gray-700 dark:text-gray-300">
                                    <PackageOpen :size="14" class="text-indigo-500" />
                                    {{ data.inventory_source.name }}
                                </div>
                                <div v-else class="text-xs text-orange-500 bg-orange-50 dark:bg-orange-900/20 px-2 py-1 rounded w-fit border border-orange-200 dark:border-orange-800">
                                    Mandiri (Tanpa Induk)
                                </div>
                            </template>
                        </Column>

                        <Column field="address" header="Kontak & Alamat">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1">
                                    <span class="text-xs text-gray-600 dark:text-gray-300 flex items-center gap-1 truncate max-w-[200px]" v-tooltip.top="data.address"><MapPin :size="12" class="shrink-0" /> {{ data.address || '-' }}</span>
                                    <span class="text-xs font-mono text-gray-500">{{ data.phone || '-' }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <template v-if="!isTrash">
                                        <TableActionButton :icon="Edit" :href="route('admin.branches.edit', data.id)" title="Edit" severity="info" />
                                        <TableActionButton 
                                            :icon="Archive" 
                                            @click="data.is_hq ? null : confirmArchive(data.id)" 
                                            :title="data.is_hq ? 'HQ Tidak Bisa Dihapus' : 'Arsipkan Cabang'" 
                                            :severity="data.is_hq ? 'secondary' : 'warn'" 
                                            :class="{ 'opacity-50 !cursor-not-allowed': data.is_hq }"
                                        />
                                    </template>
                                    <template v-else>
                                        <TableActionButton :icon="RefreshCw" @click="restoreData(data.id)" title="Aktifkan Kembali" severity="success" />
                                        <TableActionButton :icon="XCircle" @click="confirmForceDelete(data.id)" title="Hapus Permanen" severity="danger" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                        
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start gap-2">
                            <div class="flex flex-col">
                                <span class="font-bold text-gray-900 dark:text-gray-100 flex items-center gap-2">{{ data.name }} <span v-if="data.is_hq" class="px-1.5 py-0.5 rounded border text-[8px] bg-blue-50 text-blue-600 border-blue-200">HQ</span></span>
                                <span class="text-xs font-mono text-gray-500 mt-1">{{ data.code }}</span>
                            </div>
                        </div>
                        <div class="text-xs text-gray-600 mt-1 flex flex-col gap-1">
                            <div class="flex items-center gap-1.5"><PackageOpen :size="12"/> Induk: {{ data.inventory_source?.name || 'Mandiri' }}</div>
                            <div class="flex items-center gap-1.5"><MapPin :size="12"/> {{ data.address || '-' }}</div>
                        </div>
                        <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <template v-if="!isTrash">
                                <TableActionButton :icon="Edit" :href="route('admin.branches.edit', data.id)" title="Edit" severity="info" />
                                <TableActionButton 
                                    v-if="!data.is_hq" 
                                    :icon="Archive" 
                                    @click="confirmArchive(data.id)" 
                                    title="Nonaktifkan" 
                                    severity="warn" 
                                />
                            </template>
                            <template v-else>
                                <TableActionButton :icon="RefreshCw" @click="restoreData(data.id)" title="Pulihkan" severity="success" />
                                <TableActionButton :icon="XCircle" @click="confirmForceDelete(data.id)" title="Hapus Permanen" severity="danger" />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="branches.total" :rows="branches.per_page" :first="(branches.current_page - 1) * branches.per_page" @page="onPageChange" />
        </div>
    </AuthenticatedLayout>
</template>

