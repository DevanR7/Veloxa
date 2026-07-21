<script setup>
import { ref, watch, computed } from 'vue';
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
import Column from 'primevue/column';
import SelectInput from '@/Components/Form/SelectInput.vue';
import { Search, Plus, Eye, Truck, ArrowRightLeft, FileEdit, CheckCircle2, Clock, XCircle, Edit, FilterX } from 'lucide-vue-next';

const props = defineProps({ transfers: Object, filters: Object, branches: Array });

const search = ref(props.filters?.search || '');
const activeTab = ref(props.filters?.tab || 'all');
const originBranchId = ref(props.filters?.origin_branch_id || null);
const destBranchId = ref(props.filters?.destination_branch_id || null);

const branchOptions = computed(() => {
    return props.branches ? props.branches.map(b => ({ label: b.name, value: b.id })) : [];
});

const tabOptions = [
    { label: 'Semua Mutasi', value: 'all', icon: ArrowRightLeft },
    { label: 'Draf', value: 'draft', icon: FileEdit },
    { label: 'Dikirim', value: 'in_transit', icon: Truck },
    { label: 'Selesai', value: 'completed', icon: CheckCircle2 },
    { label: 'Batal', value: 'cancelled', icon: XCircle },
];

watch([search, activeTab, originBranchId, destBranchId], throttle(([s, tab, orig, dest]) => {
    router.get(route('admin.stock-transfers.index'), { 
        search: s, tab: tab, 
        origin_branch_id: orig, destination_branch_id: dest 
    }, { preserveState: true, replace: true });
}, 300));

const clearFilters = () => {
    originBranchId.value = null;
    destBranchId.value = null;
};

const formatDate = (dateString) => dateString ? new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-';
</script>

<template>
    <Head title="Mutasi Stok Antar Cabang" />

    <AuthenticatedLayout>
        <PageHeader title="Mutasi Stok (Stock Transfers)" subtitle="Manajemen perpindahan barang antar gudang pusat dan cabang-cabang.">
            <Link :href="route('admin.stock-transfers.create')">
                <PrimaryButton :icon="Plus" label="Buat Mutasi Baru" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-2xl">
                <div class="flex justify-between items-center gap-4 flex-wrap">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <span class="text-xs text-gray-500 font-medium hidden md:block">{{ transfers.total }} Dokumen Ditemukan</span>
                </div>
                <div class="pt-3 border-t border-gray-200 dark:border-gray-700/60 flex flex-col md:flex-row gap-3">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari No. Dokumen Mutasi..." class="w-full md:max-w-xs" />
                    <SelectInput v-model="originBranchId" :options="branchOptions" placeholder="Semua Gudang Asal" class="w-full md:w-48" />
                    <SelectInput v-model="destBranchId" :options="branchOptions" placeholder="Semua Gudang Tujuan" class="w-full md:w-48" />
                    <SecondaryButton v-if="originBranchId || destBranchId" @click="clearFilters" :icon="FilterX" label="Reset" class="!px-3" />
                </div>
            </div>

            <ResponsiveTable :items="transfers.data">
                <template #desktop>
                    <DataTable :value="transfers.data" dataKey="transfer_id" :paginator="false" hoverableRows>
                        <Column field="transfer_number" header="Nomor Mutasi & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 flex items-center justify-center shrink-0">
                                        <ArrowRightLeft :size="20" />
                                    </div>
                                    <div class="flex flex-col gap-0.5">
                                        <span class="font-bold text-gray-900 dark:text-white font-mono tracking-wider">{{ data.transfer_number }}</span>
                                        <span class="text-[11px] text-gray-500">{{ formatDate(data.transfer_date) }}</span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column header="Rute Perpindahan">
                            <template #body="{ data }">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300">{{ data.origin_branch?.name || 'Kantor Pusat (HQ)' }}</span>
                                    <ArrowRightLeft :size="12" class="text-gray-400" />
                                    <span class="text-xs font-bold text-indigo-700 dark:text-indigo-400">{{ data.destination_branch?.name || 'Kantor Pusat (HQ)' }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="status" header="Status" align="center" sortable>
                            <template #body="{ data }">
                                <div class="flex justify-center">
                                    <span v-if="data.status === 'draft'" class="text-[10px] bg-gray-100 text-gray-600 px-2.5 py-1 rounded font-bold uppercase tracking-wider border border-gray-200 flex items-center gap-1 w-fit">
                                        <Clock :size="12"/> Draf
                                    </span>
                                    <span v-else-if="data.status === 'in_transit'" class="text-[10px] bg-blue-50 text-blue-600 px-2.5 py-1 rounded font-bold uppercase tracking-wider border border-blue-200 dark:bg-blue-900/30 flex items-center gap-1 w-fit">
                                        <Truck :size="12"/> Dikirim
                                    </span>
                                    <span v-else-if="data.status === 'completed'" class="text-[10px] bg-green-50 text-green-600 px-2.5 py-1 rounded font-bold uppercase tracking-wider border border-green-200 dark:bg-green-900/30 flex items-center gap-1 w-fit">
                                        <CheckCircle2 :size="12"/> Diterima
                                    </span>
                                    <span v-else class="text-[10px] bg-red-50 text-red-600 px-2.5 py-1 rounded font-bold uppercase tracking-wider border border-red-200 dark:bg-red-900/30 flex items-center gap-1 w-fit">
                                        <XCircle :size="12"/> Batal
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Dibuat Oleh">
                            <template #body="{ data }">
                                <span class="text-xs text-gray-600 dark:text-gray-400">{{ data.creator?.full_name || 'System' }}</span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 7rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <TableActionButton v-if="data.status === 'draft'" :icon="Edit" :href="route('admin.stock-transfers.edit', data.transfer_id)" title="Edit Mutasi" severity="warning" />
                                    <TableActionButton :icon="Eye" :href="route('admin.stock-transfers.show', data.transfer_id)" title="Detail Mutasi" severity="info" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col gap-1">
                                <span class="font-bold text-gray-900 dark:text-white font-mono text-sm tracking-wider">{{ data.transfer_number }}</span>
                                <span class="text-[10px] text-gray-500">{{ formatDate(data.transfer_date) }}</span>
                            </div>
                            <span v-if="data.status === 'draft'" class="text-[9px] bg-gray-100 text-gray-600 px-2 py-0.5 rounded font-bold uppercase tracking-wider border border-gray-200">Draf</span>
                            <span v-else-if="data.status === 'in_transit'" class="text-[9px] bg-blue-50 text-blue-600 px-2 py-0.5 rounded font-bold uppercase tracking-wider border border-blue-200 dark:bg-blue-900/30 flex items-center gap-1"><Truck :size="10"/> Dikirim</span>
                            <span v-else-if="data.status === 'completed'" class="text-[9px] bg-green-50 text-green-600 px-2 py-0.5 rounded font-bold uppercase tracking-wider border border-green-200 dark:bg-green-900/30 flex items-center gap-1"><CheckCircle2 :size="10"/> Diterima</span>
                            <span v-else class="text-[9px] bg-red-50 text-red-600 px-2 py-0.5 rounded font-bold uppercase tracking-wider border border-red-200 dark:bg-red-900/30">Dibatalkan</span>
                        </div>
                        
                        <div class="bg-gray-50 dark:bg-gray-800/50 p-3 rounded-lg border border-gray-100 dark:border-gray-700 text-xs space-y-1.5">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-500">Gudang Asal:</span>
                                <span class="font-semibold text-gray-800 dark:text-gray-200">{{ data.origin_branch?.name || 'Kantor Pusat (HQ)' }}</span>
                            </div>
                            <div class="flex justify-between items-center pt-1.5 border-t border-gray-200 dark:border-gray-700">
                                <span class="text-gray-500">Gudang Tujuan:</span>
                                <span class="font-semibold text-indigo-700 dark:text-indigo-400">{{ data.destination_branch?.name || 'Kantor Pusat (HQ)' }}</span>
                            </div>
                            <div class="flex justify-between items-center pt-1.5 border-t border-gray-200 dark:border-gray-700">
                                <span class="text-gray-500">Dibuat Oleh:</span>
                                <span class="text-gray-700 dark:text-gray-300">{{ data.creator?.full_name || 'System' }}</span>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800 mt-1">
                            <SecondaryButton v-if="data.status === 'draft'" :icon="Edit" label="Edit" :href="route('admin.stock-transfers.edit', data.transfer_id)" class="!text-xs w-full justify-center !border-yellow-200 !text-yellow-600 hover:!bg-yellow-50 dark:!border-yellow-800 dark:!text-yellow-500 dark:hover:!bg-yellow-900/30" />
                            <SecondaryButton :icon="Eye" label="Detail" :href="route('admin.stock-transfers.show', data.transfer_id)" class="!text-xs w-full justify-center" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>
            <DataTablePaginator :totalRecords="transfers.total" :rows="transfers.per_page" :first="(transfers.current_page - 1) * transfers.per_page" @page="(e) => router.get(route('admin.stock-transfers.index', { page: e.page + 1, ...route().params }), {}, { preserveState: true, preserveScroll: true })" />
        </div>
    </AuthenticatedLayout>
</template>
