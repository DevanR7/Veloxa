<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';
import { useConfirm } from "primevue/useconfirm";

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Column from 'primevue/column';
import StatCard from '@/Components/Dashboard/StatCard.vue';

import { Plus, XCircle, CheckCircle2, Eye, FilePlus, Search, CalendarDays, ArrowRightLeft, BookCheck, ShieldAlert } from 'lucide-vue-next';

const props = defineProps({ 
    reconciliations: Object, 
    stats: Object,
    filters: Object 
});
const confirm = useConfirm();

const activeTab = ref(props.filters?.tab || 'all');

const tabOptions = [
    { label: 'Semua', value: 'all', icon: BookCheck },
    { label: 'Draf', value: 'draft', icon: FilePlus },
    { label: 'Selesai (Reconciled)', value: 'reconciled', icon: CheckCircle2 },
    { label: 'Dibatalkan (Void)', value: 'cancelled', icon: XCircle },
];

watch([activeTab], throttle(([tab]) => {
    router.get(route('admin.bank-reconciliations.index'), { tab: tab }, { preserveState: true, replace: true });
}, 300));

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const forceDestroy = (id) => {
    confirm.require({
        message: 'Hapus data rekonsiliasi ini secara permanen dari database? Nomor dokumen akan dibebaskan sepenuhnya.',
        header: 'Hapus Permanen',
        icon: 'pi pi-trash',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.bank-reconciliations.forceDelete', id), { preserveScroll: true })
    });
};
</script>

<template>
    <Head title="Rekonsiliasi Bank" />

    <AuthenticatedLayout>
        <PageHeader title="Rekonsiliasi Bank" subtitle="Cocokkan saldo catatan sistem Buku Besar dengan fisik Rekening Koran (Statement) dari Bank Anda.">
            <Link :href="route('admin.bank-reconciliations.create')">
                <PrimaryButton :icon="Plus" label="Buat Lembar Kerja Baru" />
            </Link>
        </PageHeader>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-6">
            <StatCard title="Selesai (Reconciled)" :value="(stats?.totalReconciled || 0) + ' Dokumen'" :icon="CheckCircle2" color="green" />
            <StatCard title="Draf Kertas Kerja" :value="(stats?.totalDrafts || 0) + ' Dokumen'" :icon="FilePlus" color="orange" />
            <StatCard title="Dibatalkan (Void)" :value="(stats?.totalVoid || 0) + ' Dokumen'" :icon="ShieldAlert" color="red" />
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 rounded-t-2xl">
                <div class="w-full overflow-x-auto">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                </div>
            </div>

            <ResponsiveTable :items="reconciliations.data">
                <template #desktop>
                    <DataTable :value="reconciliations.data" dataKey="reconciliation_id" :paginator="false" hoverableRows>
                        <Column header="No. Dokumen" sortable field="reconciliation_number">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5" :class="{'opacity-50 grayscale': data.status === 'cancelled'}">
                                    <span class="font-bold text-gray-900 dark:text-white font-mono tracking-wider">{{ data.reconciliation_number }}</span>
                                    <span class="text-[11px] font-bold text-gray-500 flex items-center gap-1">
                                        <CalendarDays :size="10"/> Stmt: {{ formatDate(data.statement_date) }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Rekening Kas Bank" sortable field="companyBankAccount.bank_name">
                            <template #body="{ data }">
                                <div class="flex flex-col items-start gap-1" :class="{'opacity-50 grayscale': data.status === 'cancelled'}">
                                    <span class="font-bold text-sm text-gray-800 dark:text-gray-200">{{ data.company_bank_account?.bank_name || data.companyBankAccount?.bank_name || '-' }}</span>
                                    <span class="text-xs text-gray-500 font-mono">{{ data.company_bank_account?.account_number || data.companyBankAccount?.account_number || '-' }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Status" align="center" sortable field="status">
                            <template #body="{ data }">
                                <span v-if="data.status === 'draft'" class="text-[10px] bg-orange-50 text-orange-600 px-2 py-1 rounded font-bold uppercase border border-orange-200">Draft</span>
                                <span v-else-if="data.status === 'reconciled'" class="text-[10px] bg-green-50 text-green-600 px-2 py-1 rounded font-bold uppercase border border-green-200 flex items-center gap-1 w-fit mx-auto"><CheckCircle2 :size="12"/> Reconciled</span>
                                <span v-else class="text-[10px] bg-red-50 text-red-600 px-2 py-1 rounded font-bold uppercase border border-red-200 flex items-center gap-1 w-fit mx-auto"><XCircle :size="12"/> Void</span>
                            </template>
                        </Column>

                        <Column header="Selisih (Difference)" align="right" sortable field="difference">
                            <template #body="{ data }">
                                <span class="font-black font-mono text-sm" :class="data.status === 'cancelled' ? 'opacity-50 line-through grayscale text-gray-500' : (Math.abs(data.difference) < 0.01 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400')">
                                    {{ formatCurrency(data.difference) }}
                                </span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2 gap-1.5">
                                    <TableActionButton :icon="Eye" :href="route('admin.bank-reconciliations.show', data.reconciliation_id)" title="Buka Worksheet" severity="info" />
                                    
                                    <TableActionButton v-if="data.status === 'cancelled'" :icon="Trash2" severity="danger" title="Hapus Permanen" @click="forceDestroy(data.reconciliation_id)" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-3">
                        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-100 dark:border-gray-700 shadow-sm flex flex-col gap-3 relative overflow-hidden" :class="{'opacity-60': data.status === 'cancelled'}">
                            <div class="flex justify-between items-start">
                                <div class="flex flex-col">
                                    <span class="font-bold text-sm text-gray-900 dark:text-white font-mono">{{ data.reconciliation_number }}</span>
                                    <span class="text-[10px] text-gray-500">Tgl: {{ formatDate(data.statement_date) }}</span>
                                </div>
                                <span v-if="data.status === 'draft'" class="text-[9px] bg-orange-50 text-orange-600 border border-orange-200 px-2 py-0.5 rounded font-bold uppercase">Draft</span>
                                <span v-else-if="data.status === 'reconciled'" class="text-[9px] bg-green-50 text-green-600 border border-green-200 px-2 py-0.5 rounded font-bold uppercase">Reconciled</span>
                                <span v-else class="text-[9px] bg-red-50 text-red-600 border border-red-200 px-2 py-0.5 rounded font-bold uppercase">Void</span>
                            </div>
                            
                            <div class="flex flex-col text-sm bg-gray-50 dark:bg-gray-900/50 p-2 rounded-lg border border-gray-100 dark:border-gray-800">
                                <span class="text-xs text-gray-700 dark:text-gray-300 font-medium mb-1">Bank: {{ data.company_bank_account?.bank_name || data.companyBankAccount?.bank_name || '-' }}</span>
                                <span class="text-[10px] font-mono text-gray-500">{{ data.company_bank_account?.account_number || data.companyBankAccount?.account_number || '-' }}</span>
                            </div>
                            
                            <div class="flex justify-between items-end mt-1">
                                <div class="flex flex-col">
                                    <span class="text-[10px] text-gray-500 uppercase tracking-widest font-bold">Selisih (Difference)</span>
                                    <span class="font-black text-base font-mono leading-none" :class="Math.abs(data.difference) < 0.01 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'">
                                        {{ formatCurrency(data.difference) }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <Link :href="route('admin.bank-reconciliations.show', data.reconciliation_id)" class="w-8 h-8 rounded bg-blue-50 hover:bg-blue-100 dark:bg-blue-900/30 text-blue-600 flex items-center justify-center transition-colors">
                                        <Eye :size="14" />
                                    </Link>
                                    <button v-if="data.status === 'cancelled'" @click="forceDestroy(data.reconciliation_id)" class="w-8 h-8 rounded bg-red-600 hover:bg-red-700 text-white flex items-center justify-center transition-colors">
                                        <Trash2 :size="14" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="reconciliations.total" :rows="reconciliations.per_page" :first="(reconciliations.current_page - 1) * reconciliations.per_page" @page="(e) => router.get(route('admin.bank-reconciliations.index', { ...route().params, page: e.page + 1, per_page: e.rows }), {}, { preserveState: true, preserveScroll: true })" />
        </div>
    </AuthenticatedLayout>
</template>
