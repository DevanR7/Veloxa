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
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Column from 'primevue/column';

import { Search, Plus, FileEdit, Trash2, Building2, Calculator, ArrowDownRight, Eye, Layers, CheckCircle, Ban, Edit3 } from 'lucide-vue-next';

const props = defineProps({
    fixedAssets: Object,
    currentTab: String,
});

const search = ref(new URLSearchParams(window.location.search).get('search') || '');
const currentTab = ref(props.currentTab || 'active');
const confirm = useConfirm();

const tabOptions = [
    { label: 'Semua', value: 'all', icon: Layers },
    { label: 'Aktif', value: 'active', icon: CheckCircle },
    { label: 'Draft', value: 'draft', icon: Edit3 },
    { label: 'Dihapus/Batal', value: 'cancelled', icon: Ban },
];

watch([search, currentTab], throttle(([newSearch, newTab]) => {
    router.get(route('admin.fixed-assets.index'), { search: newSearch, status: newTab }, { preserveState: true, replace: true });
}, 300));

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const deleteAsset = (id, name) => {
    confirm.require({
        message: `Hapus aset "${name}"? Jurnal pembelian aset ini akan dibalikkan (Reversal) secara otomatis. Aset yang sudah disusutkan tidak dapat dihapus.`,
        header: 'Konfirmasi Penghapusan',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.fixed-assets.destroy', id), { preserveScroll: true })
    });
};
</script>

<template>
    <Head title="Aset Tetap (Fixed Assets)" />

    <AuthenticatedLayout>
        <PageHeader title="Aset Tetap (Fixed Assets)" subtitle="Manajemen pembelian, nilai buku, dan penyusutan aset inventaris perusahaan.">
            <div class="flex items-center gap-3">
                <Link :href="route('admin.fixed-assets.depreciation.review')">
                    <PrimaryButton :icon="Calculator" label="Review Penyusutan Aset" class="!bg-indigo-600 hover:!bg-indigo-700 focus:!ring-indigo-500" />
                </Link>
                <Link :href="route('admin.fixed-assets.create')">
                    <PrimaryButton :icon="Plus" label="Beli / Catat Aset Baru" />
                </Link>
            </div>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-2xl">
                <div class="w-full overflow-x-auto pb-1">
                    <TabSwitcher v-model="currentTab" :options="tabOptions" />
                </div>
                <div class="flex flex-col sm:flex-row gap-3 w-full items-center justify-between">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama aset..." class="w-full sm:max-w-md" />
                    <span class="text-xs text-gray-500 font-medium hidden md:block whitespace-nowrap">{{ fixedAssets.total }} Aset</span>
                </div>
            </div>

            <ResponsiveTable :items="fixedAssets.data">
                <template #desktop>
                    <DataTable :value="fixedAssets.data" dataKey="asset_id" :paginator="false" hoverableRows>
                        <Column field="asset_name" header="Nama Aset & Tanggal Beli" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 flex items-center justify-center shrink-0">
                                        <Building2 :size="20" />
                                    </div>
                                    <div class="flex flex-col gap-0.5">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-gray-900 dark:text-white">{{ data.asset_name }}</span>
                                            <span v-if="data.status === 'draft'" class="px-2 py-0.5 rounded text-[10px] font-bold bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400">DRAFT</span>
                                            <span v-else-if="data.status === 'active'" class="px-2 py-0.5 rounded text-[10px] font-bold bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400">AKTIF</span>
                                            <span v-else-if="data.status === 'sold'" class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">DIJUAL</span>
                                            <span v-else-if="data.status === 'written_off'" class="px-2 py-0.5 rounded text-[10px] font-bold bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400">DIHAPUSBUKUKAN</span>
                                            <span v-else-if="data.status === 'cancelled'" class="px-2 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400">BATAL</span>
                                        </div>
                                        <div class="flex items-center gap-2 text-[11px] text-gray-500 font-mono">
                                            <span>{{ data.asset_number }}</span>
                                            <span>&bull;</span>
                                            <span>{{ formatDate(data.purchase_date) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column header="Metode Penyusutan">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1">
                                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded border w-fit" :class="data.depreciation_method === 'straight_line' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-amber-50 text-amber-700 border-amber-200'">
                                        {{ data.depreciation_method === 'straight_line' ? 'Garis Lurus' : 'Saldo Menurun' }}
                                    </span>
                                    <span class="text-[10px] text-gray-500">Masa Pakai: <strong>{{ data.useful_life_months }} Bulan</strong></span>
                                </div>
                            </template>
                        </Column>

                        <Column field="purchase_cost" header="Harga Perolehan" align="right" sortable>
                            <template #body="{ data }">
                                <span class="font-bold text-gray-900 dark:text-gray-300 font-mono text-sm">{{ formatCurrency(data.purchase_cost) }}</span>
                            </template>
                        </Column>

                        <Column field="current_book_value" header="Nilai Buku Saat Ini" align="right" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 text-indigo-600 dark:text-indigo-400">
                                    <ArrowDownRight v-if="data.current_book_value < data.purchase_cost" :size="14" class="text-red-500" title="Telah Disusutkan" />
                                    <span class="font-black font-mono text-base">{{ formatCurrency(data.current_book_value) }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2 gap-1.5">
                                    <TableActionButton :icon="Eye" :href="route('admin.fixed-assets.show', data.asset_id)" title="Lihat Detail Aset" severity="info" />
                                    <TableActionButton :icon="FileEdit" :href="route('admin.fixed-assets.edit', data.asset_id)" title="Edit Aset" severity="secondary" />
                                    <TableActionButton :icon="Trash2" severity="danger" title="Hapus Aset" @click="deleteAsset(data.asset_id, data.asset_name)" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>
                <template #mobile>
                    <div class="p-4 space-y-4">
                        <div v-for="data in fixedAssets.data" :key="data.asset_id" class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-100 dark:border-gray-700 shadow-sm flex flex-col gap-3">
                            <div class="flex justify-between items-start">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 flex items-center justify-center shrink-0">
                                        <Building2 :size="20" />
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="font-bold text-gray-900 dark:text-white">{{ data.asset_name }}</span>
                                        <span class="text-[11px] text-gray-500 font-mono">{{ formatDate(data.purchase_date) }}</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-2 text-sm bg-gray-50 dark:bg-gray-900/50 p-2.5 rounded-lg border border-gray-100 dark:border-gray-800">
                                <div class="flex flex-col">
                                    <span class="text-[10px] text-gray-500 uppercase tracking-widest font-semibold">Metode Penyusutan</span>
                                    <span class="font-medium text-gray-900 dark:text-gray-300 truncate">
                                        {{ data.depreciation_method === 'straight_line' ? 'Garis Lurus' : 'Saldo Menurun' }}
                                    </span>
                                </div>
                                <div class="flex flex-col text-right">
                                    <span class="text-[10px] text-gray-500 uppercase tracking-widest font-semibold">Masa Pakai</span>
                                    <span class="font-medium text-gray-900 dark:text-gray-300">{{ data.useful_life_months }} Bulan</span>
                                </div>
                            </div>

                            <div class="flex justify-between items-end mt-1">
                                <div class="flex flex-col">
                                    <span class="text-[10px] text-gray-500 uppercase tracking-widest font-semibold">Nilai Buku Saat Ini</span>
                                    <span class="font-bold text-indigo-600 dark:text-indigo-400 font-mono">{{ formatCurrency(data.current_book_value) }}</span>
                                </div>
                                <div class="flex gap-2">
                                    <TableActionButton :icon="Eye" :href="route('admin.fixed-assets.show', data.asset_id)" title="Lihat Detail" severity="info" />
                                    <TableActionButton :icon="FileEdit" :href="route('admin.fixed-assets.edit', data.asset_id)" title="Edit Aset" severity="secondary" />
                                    <TableActionButton :icon="Trash2" severity="danger" title="Hapus Aset" @click="deleteAsset(data.asset_id, data.asset_name)" />
                                </div>
                            </div>
                        </div>
                        
                        <div v-if="fixedAssets.data.length === 0" class="text-center py-8 text-gray-500">
                            Tidak ada data aset tetap.
                        </div>
                    </div>
                </template>
            </ResponsiveTable>
            <DataTablePaginator :totalRecords="fixedAssets.total" :rows="fixedAssets.per_page" :first="(fixedAssets.current_page - 1) * fixedAssets.per_page" @page="(e) => router.get(route('admin.fixed-assets.index', { ...route().params, page: e.page + 1, per_page: e.rows }), {}, { preserveState: true, preserveScroll: true })" />
        </div>
    </AuthenticatedLayout>
</template>
