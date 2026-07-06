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
import { Banknote, Search, Plus, Trash2, Edit, RefreshCw, XCircle, Archive, ShieldCheck, Ban } from 'lucide-vue-next';

const props = defineProps({
    currencies: Object,
    filters: Object,
});

const confirm = useConfirm();
const search = ref(props.filters.search || '');
const isInactive = ref(props.filters.status === 'inactive');

const tabOptions = [
    { label: 'Data Aktif', value: false, icon: Banknote },
    { label: 'Nonaktif', value: true, icon: Ban }
];

// Fungsi Pencarian
watch(search, throttle((value) => {
    router.get(route('admin.currencies.index'), { 
        search: value, 
        status: isInactive.value ? 'inactive' : 'active' 
    }, { preserveState: true, replace: true });
}, 300));

// Pindah Tab
watch(isInactive, (newValue) => {
    router.get(route('admin.currencies.index'), { status: newValue ? 'inactive' : 'active', search: search.value }, { preserveState: true });
});

// Fungsi Paginasi
const onPageChange = (event) => {
    router.get(route('admin.currencies.index'), {
        page: event.page + 1,
        per_page: event.rows,
        search: search.value,
        status: isInactive.value ? 'inactive' : 'active'
    }, { preserveState: true, preserveScroll: true });
};

// Konfirmasi Hapus Data
const confirmDelete = (currency) => {
    if (currency.is_base) return;

    confirm.require({
        message: 'Hapus data mata uang ini? Jika sudah terpakai di transaksi, statusnya hanya akan dinonaktifkan.',
        header: 'Konfirmasi Penghapusan',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => {
            router.delete(route('admin.currencies.destroy', currency.code));
        }
    });
};
</script>

<template>
    <Head title="Manajemen Mata Uang" />

    <AuthenticatedLayout>
        <PageHeader title="Manajemen Mata Uang" subtitle="Kelola daftar mata uang dan kurs tukar yang digunakan di sistem.">
            <Link :href="route('admin.currencies.create')" v-if="!isInactive">
                <PrimaryButton :icon="Plus" label="Tambah Mata Uang" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-2xl">
                <div class="w-full overflow-x-auto pb-1">
                    <TabSwitcher v-model="isInactive" :options="tabOptions" />
                </div>
                <div class="w-full sm:max-w-md">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari kode atau nama..." />
                </div>
            </div>

            <ResponsiveTable :items="currencies.data">
                <template #desktop>
                    <DataTable :value="currencies.data" dataKey="code" :paginator="false" hoverableRows>
                        
                        <Column field="code" header="Kode" sortable>
                            <template #body="{ data }">
                                <span class="font-bold text-gray-900 dark:text-gray-100 uppercase tracking-widest">{{ data.code }}</span>
                                <span v-if="data.is_base" class="ml-2 px-1.5 py-0.5 rounded text-[9px] uppercase font-bold bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-400" title="Mata Uang Dasar">BASE</span>
                            </template>
                        </Column>

                        <Column field="name" header="Nama Mata Uang" sortable>
                            <template #body="{ data }">
                                <span class="text-gray-700 dark:text-gray-300">{{ data.name }}</span>
                            </template>
                        </Column>

                        <Column field="symbol" header="Simbol">
                            <template #body="{ data }">
                                <span class="font-mono bg-gray-100 dark:bg-gray-800 px-2 py-1 rounded text-sm text-gray-600 dark:text-gray-400">
                                    {{ data.symbol }}
                                </span>
                            </template>
                        </Column>

                        <Column field="exchange_rate" header="Kurs (ke Base)" sortable>
                            <template #body="{ data }">
                                <span class="font-mono bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 px-2 py-1 rounded border border-blue-200 dark:border-blue-800">
                                    {{ data.exchange_rate }}
                                </span>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <TableActionButton :icon="Edit" :href="route('admin.currencies.edit', data.code)" title="Edit" severity="info" />
                                    <TableActionButton v-if="!data.is_base" :icon="Trash2" @click="confirmDelete(data)" title="Hapus" severity="danger" />
                                </div>
                            </template>
                        </Column>
                        
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-gray-900 dark:text-gray-100 uppercase tracking-widest">{{ data.code }}</span>
                                    <span v-if="data.is_base" class="px-1.5 py-0.5 rounded text-[9px] uppercase font-bold bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-400">BASE</span>
                                </div>
                                <span class="text-sm text-gray-600 dark:text-gray-400 mt-1">{{ data.name }} ({{ data.symbol }})</span>
                            </div>
                            <span class="font-mono text-xs bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 px-2 py-1 rounded border border-blue-200 dark:border-blue-800">{{ data.exchange_rate }}</span>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <SecondaryButton :icon="Edit" label="Edit" :href="route('admin.currencies.edit', data.code)" class="!text-xs" />
                            <SecondaryButton v-if="!data.is_base" :icon="Trash2" label="Hapus" @click="confirmDelete(data)" severity="danger" class="!text-xs" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="currencies.total" :rows="currencies.per_page" :first="(currencies.current_page - 1) * currencies.per_page" @page="onPageChange" />
        </div>
    </AuthenticatedLayout>
</template>

