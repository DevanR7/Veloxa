<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';
import { useConfirm } from "primevue/useconfirm";

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import Column from 'primevue/column';

import { Search, Plus, FileEdit, Trash2, Building2, CheckCircle2, XCircle } from 'lucide-vue-next';

const props = defineProps({ costCenters: Object, filters: Object });
const confirm = useConfirm();

const search = ref(props.filters?.search || '');

watch(search, throttle((value) => {
    router.get(route('admin.cost-centers.index'), { search: value }, { preserveState: true, replace: true });
}, 300));

const deleteCostCenter = (id) => {
    confirm.require({
        message: 'Hapus master data Pusat Biaya ini? Tindakan ini hanya diizinkan jika departemen belum memiliki riwayat transaksi.',
        header: 'Hapus Pusat Biaya',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.cost-centers.destroy', id))
    });
};
</script>

<template>
    <Head title="Master Cost Center" />

    <AuthenticatedLayout>
        <PageHeader title="Manajemen Pusat Biaya (Cost Center)" subtitle="Strukturisasi unit organisasi / departemen penyerap anggaran operasional.">
            <Link :href="route('admin.cost-centers.create')">
                <PrimaryButton :icon="Plus" label="Tambah Departemen" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex justify-between items-center rounded-t-2xl">
                <TextInput v-model="search" :leftIcon="Search" placeholder="Cari kode atau nama departemen..." class="w-full md:max-w-md" />
                <span class="text-xs text-gray-500 font-medium hidden md:block">{{ costCenters.total }} Unit Terdaftar</span>
            </div>

            <ResponsiveTable :items="costCenters.data">
                <template #desktop>
                    <DataTable :value="costCenters.data" dataKey="id" :paginator="false" hoverableRows>
                        <Column field="code" header="Kode" sortable style="width: 15%">
                            <template #body="{ data }">
                                <span class="font-mono font-black text-indigo-600 dark:text-indigo-400 tracking-wider text-sm bg-indigo-50/50 dark:bg-indigo-950/30 px-2.5 py-1 rounded-lg border border-indigo-100/50 dark:border-indigo-900/50">{{ data.code }}</span>
                            </template>
                        </Column>

                        <Column field="name" header="Nama Departemen / Unit" sortable style="width: 35%">
                            <template #body="{ data }">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 flex items-center justify-center shrink-0">
                                        <Building2 :size="16" />
                                    </div>
                                    <span class="font-bold text-gray-900 dark:text-white text-sm">{{ data.name }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="description" header="Deskripsi Operasional" style="width: 35%">
                            <template #body="{ data }">
                                <span class="text-xs text-gray-500 block truncate max-w-xs" :title="data.description">{{ data.description || '-' }}</span>
                            </template>
                        </Column>

                        <Column field="is_active" header="Status" align="center" sortable style="width: 10%">
                            <template #body="{ data }">
                                <span v-if="data.is_active" class="text-[10px] bg-green-50 text-green-700 border border-green-200 px-2 py-0.5 rounded-md font-bold uppercase flex items-center gap-1 w-fit mx-auto dark:bg-green-950/30 dark:border-green-900 dark:text-green-400">
                                    <CheckCircle2 :size="12"/> Aktif
                                </span>
                                <span v-else class="text-[10px] bg-gray-50 text-gray-500 border border-gray-200 px-2 py-0.5 rounded-md font-bold uppercase flex items-center gap-1 w-fit mx-auto dark:bg-gray-800/50 dark:border-gray-700 dark:text-gray-400">
                                    <XCircle :size="12"/> Non-Aktif
                                </span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2 gap-1.5">
                                    <TableActionButton :icon="FileEdit" :href="route('admin.cost-centers.edit', data.id)" title="Ubah Data" severity="secondary" />
                                    <TableActionButton :icon="Trash2" severity="danger" title="Hapus Master" @click="deleteCostCenter(data.id)" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>
            </ResponsiveTable>
            <DataTablePaginator :totalRecords="costCenters.total" :rows="costCenters.per_page" :first="(costCenters.current_page - 1) * costCenters.per_page" @page="(e) => router.get(route('admin.cost-centers.index', { ...route().params, page: e.page + 1, per_page: e.rows }), {}, { preserveState: true, preserveScroll: true })" />
        </div>
    </AuthenticatedLayout>
</template>
