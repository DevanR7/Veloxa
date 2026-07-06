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

import { Landmark, Search, Plus, Archive, Edit, RefreshCw, XCircle, CreditCard, Building2, Eye, FileText, ShoppingCart } from 'lucide-vue-next';

const props = defineProps({
    accounts: Object,
    filters: Object,
});

const confirm = useConfirm();
const search = ref(props.filters.search || '');
const isTrash = ref(props.filters.status === 'trash');

const tabOptions = [
    { label: 'Rekening Aktif', value: false, icon: Landmark },
    { label: 'Arsip', value: true, icon: Archive }
];

watch(search, throttle((value) => {
    router.get(route('admin.company-bank-accounts.index'), { search: value, status: isTrash.value ? 'trash' : null }, { preserveState: true, replace: true });
}, 300));

watch(isTrash, (newValue) => {
    router.get(route('admin.company-bank-accounts.index'), { status: newValue ? 'trash' : null, search: search.value }, { preserveState: true });
});

const onPageChange = (event) => {
    router.get(route('admin.company-bank-accounts.index'), { page: event.page + 1, per_page: event.rows, search: search.value, status: isTrash.value ? 'trash' : null }, { preserveState: true, preserveScroll: true });
};

const confirmArchive = (id) => {
    confirm.require({
        message: 'Arsipkan rekening ini? Rekening tidak akan muncul di form transaksi lagi.',
        header: 'Konfirmasi Penonaktifan',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.company-bank-accounts.destroy', id))
    });
};

const confirmForceDelete = (id) => {
    confirm.require({
        message: 'Hapus permanen rekening ini? Data transaksi yang terhubung mungkin terdampak.',
        header: 'Konfirmasi Hapus Permanen',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.company-bank-accounts.force-delete', id))
    });
};

const restoreData = (id) => router.patch(route('admin.company-bank-accounts.restore', id));
</script>

<template>
    <Head title="Akun Bank Perusahaan" />

    <AuthenticatedLayout>
        <PageHeader title="Akun Bank Perusahaan" subtitle="Kelola rekening penerimaan dan pengeluaran bisnis.">
            <Link :href="route('admin.company-bank-accounts.create')" v-if="!isTrash">
                <PrimaryButton :icon="Plus" label="Tambah Rekening" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col md:flex-row gap-4 items-center justify-between rounded-t-2xl">
                <TabSwitcher v-model="isTrash" :options="tabOptions" />
                <div class="w-full md:w-80">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari bank, nomor, atau atas nama..." />
                </div>
            </div>

            <ResponsiveTable :items="accounts.data">
                <template #desktop>
                    <DataTable :value="accounts.data" dataKey="company_bank_account_id" :paginator="false" hoverableRows>
                        
                        <Column field="bank_name" header="Informasi Bank">
                            <template #body="{ data }">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-400 flex items-center justify-center shrink-0 border border-indigo-100 dark:border-indigo-800">
                                        <Landmark :size="20" />
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="font-bold text-gray-900 dark:text-gray-100">{{ data.bank_name }}</span>
                                        <span class="text-sm font-mono text-gray-600 dark:text-gray-400">{{ data.account_number || '-' }}</span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column header="Pemilik & Cabang">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1">
                                    <span class="font-semibold text-sm text-gray-800 dark:text-gray-200">{{ data.account_name }}</span>
                                    <span class="text-[11px] flex items-center gap-1 text-gray-500">
                                        <Building2 :size="12" />
                                        {{ data.branch_id ? data.branch.name : 'Pusat (HQ)' }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Visibilitas" style="width: 15%">
                            <template #body="{ data }">
                                <div class="flex gap-2">
                                    <span v-tooltip.top="'Tampil di Invoice Penjualan'" :class="data.show_in_invoice ? 'text-blue-500' : 'text-gray-300 dark:text-gray-700'">
                                        <CreditCard :size="16" />
                                    </span>
            
                                    <span v-tooltip.top="'Tampil di Purchase Order'" :class="data.show_in_purchase_order ? 'text-purple-500' : 'text-gray-300 dark:text-gray-700'">
                                        <ShoppingCart :size="16" />
                                    </span>
            
                                    <span v-tooltip.top="'Tampil di PDF Ekspor'" :class="data.show_in_pdf ? 'text-orange-500' : 'text-gray-300 dark:text-gray-700'">
                                        <FileText :size="16" />
                                    </span>

                                    <span v-tooltip.top="'Tampil di Client Portal'" :class="data.show_in_client_portal ? 'text-green-500' : 'text-gray-300 dark:text-gray-700'">
                                        <Eye :size="16" />
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Status" style="width: 10%">
                            <template #body="{ data }">
                                <span v-if="data.is_active" class="px-2.5 py-1 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-green-50 text-green-600 border-green-200">Aktif</span>
                                <span v-else class="px-2.5 py-1 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-gray-50 text-gray-600 border-gray-200">Nonaktif</span>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <template v-if="!isTrash">
                                        <TableActionButton :icon="Edit" :href="route('admin.company-bank-accounts.edit', data.company_bank_account_id)" title="Edit" severity="info" />
                                        <TableActionButton :icon="Archive" @click="confirmArchive(data.company_bank_account_id)" title="Arsipkan" severity="warn" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton :icon="RefreshCw" @click="restoreData(data.company_bank_account_id)" title="Pulihkan" severity="success" />
                                        <TableActionButton :icon="XCircle" @click="confirmForceDelete(data.company_bank_account_id)" title="Hapus Permanen" severity="danger" />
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
                                <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center shrink-0">
                                    <Landmark :size="20" />
                                </div>
                                <div class="flex flex-col">
                                    <span class="font-bold text-gray-900 dark:text-gray-100">{{ data.bank_name }}</span>
                                    <span class="text-xs font-mono text-gray-600 dark:text-gray-400">{{ data.account_number || '-' }}</span>
                                </div>
                            </div>
                            <span v-if="data.is_active" class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase bg-green-50 text-green-600 border-green-200">Aktif</span>
                            <span v-else class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase bg-gray-50 text-gray-600 border-gray-200">Nonaktif</span>
                        </div>
                        <div class="text-xs text-gray-600 mt-1 flex flex-col gap-1 bg-gray-50 dark:bg-gray-800/50 p-2 rounded-lg border border-gray-100 dark:border-gray-800">
                            <div class="font-semibold">{{ data.account_name }}</div>
                            <div class="flex items-center gap-1.5"><Building2 :size="12"/> Cabang: {{ data.branch_id ? data.branch.name : 'Pusat (HQ)' }}</div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <template v-if="!isTrash">
                                <SecondaryButton :icon="Edit" label="Edit" :href="route('admin.company-bank-accounts.edit', data.company_bank_account_id)" class="!text-xs" />
                                <SecondaryButton :icon="Archive" label="Arsip" @click="confirmArchive(data.company_bank_account_id)" severity="warn" class="!text-xs" />
                            </template>
                            <template v-else>
                                <SecondaryButton :icon="RefreshCw" label="Pulihkan" @click="restoreData(data.company_bank_account_id)" class="!text-xs" severity="success" />
                                <SecondaryButton :icon="XCircle" label="Hapus" @click="confirmForceDelete(data.company_bank_account_id)" severity="danger" class="!text-xs" />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="accounts.total" :rows="accounts.per_page" :first="(accounts.current_page - 1) * accounts.per_page" @page="onPageChange" />
        </div>
    </AuthenticatedLayout>
</template>

