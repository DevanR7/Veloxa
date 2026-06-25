<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import Column from 'primevue/column';

import { Plus, Eye, Trash2, Landmark, CheckCircle2, FileEdit, AlertTriangle } from 'lucide-vue-next';

const props = defineProps({ reconciliations: Object });
const confirm = useConfirm();

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const deleteDraft = (id) => {
    confirm.require({
        message: 'Batalkan dan hapus kertas kerja draf rekonsiliasi ini?',
        header: 'Hapus Draf Rekonsiliasi',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.bank-reconciliations.destroy', id))
    });
};
</script>

<template>
    <Head title="Rekonsiliasi Bank" />

    <AuthenticatedLayout>
        <PageHeader title="Daftar Rekonsiliasi Bank" subtitle="Pemeliharaan integritas kas/bank melalui validasi silang dengan rekening koran (Bank Statement).">
            <Link :href="route('admin.bank-reconciliations.create')">
                <PrimaryButton :icon="Plus" label="Mulai Rekonsiliasi" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
            <ResponsiveTable :items="reconciliations.data">
                <template #desktop>
                    <DataTable :value="reconciliations.data" dataKey="reconciliation_id" :paginator="false" hoverableRows>
                        
                        <Column field="reconciliation_number" header="No. Kertas Kerja" sortable style="width: 15%">
                            <template #body="{ data }">
                                <span class="font-mono font-bold text-blue-600 dark:text-blue-400 tracking-tight">{{ data.reconciliation_number }}</span>
                            </template>
                        </Column>

                        <Column field="statement_date" header="Tgl. Statement" sortable style="width: 12%">
                            <template #body="{ data }">
                                <span class="text-sm font-bold text-gray-700 dark:text-gray-300">{{ formatDate(data.statement_date) }}</span>
                            </template>
                        </Column>

                        <Column header="Rekening Kas/Bank" style="width: 28%">
                            <template #body="{ data }">
                                <div class="flex items-center gap-2">
                                    <Landmark :size="16" class="text-blue-500 shrink-0" />
                                    <div class="flex flex-col">
                                        <span class="text-sm font-bold text-gray-900 dark:text-white truncate">{{ data.company_bank_account?.account_name }}</span>
                                        <span class="text-xs text-gray-500 font-mono tracking-tight">{{ data.company_bank_account?.bank_name }} - {{ data.company_bank_account?.account_number }}</span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column field="statement_balance" header="Saldo Koran (Fisik)" align="right" sortable style="width: 18%">
                            <template #body="{ data }">
                                <span class="font-black font-mono tracking-tight text-sm text-gray-800 dark:text-gray-200">
                                    {{ formatCurrency(data.statement_balance) }}
                                </span>
                            </template>
                        </Column>

                        <Column field="difference" header="Selisih (Unbalanced)" align="right" sortable style="width: 18%">
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 font-bold font-mono tracking-tight text-sm" :class="Math.abs(data.difference) < 0.01 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'">
                                    <AlertTriangle v-if="Math.abs(data.difference) > 0.01" :size="14" />
                                    <CheckCircle2 v-else :size="14" />
                                    {{ formatCurrency(data.difference) }}
                                </div>
                            </template>
                        </Column>

                        <Column field="status" header="Status" align="center" sortable style="width: 12%">
                            <template #body="{ data }">
                                <span v-if="data.status === 'reconciled'" class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-900/30 dark:border-emerald-800 dark:text-emerald-400 flex items-center gap-1 w-fit mx-auto">
                                    <CheckCircle2 :size="12" /> COCOK
                                </span>
                                <span v-else class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-900/30 dark:border-amber-800 dark:text-amber-400 flex items-center gap-1 w-fit mx-auto">
                                    <FileEdit :size="12" /> DRAF
                                </span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2 gap-1.5">
                                    <TableActionButton :icon="data.status === 'reconciled' ? Eye : FileEdit" :href="route('admin.bank-reconciliations.show', data.reconciliation_id)" :title="data.status === 'reconciled' ? 'Lihat Detail' : 'Lanjutkan Kertas Kerja'" severity="info" />
                                    <TableActionButton v-if="data.status === 'draft'" :icon="Trash2" severity="danger" title="Hapus Draf" @click="deleteDraft(data.reconciliation_id)" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>
            </ResponsiveTable>
            <DataTablePaginator :totalRecords="reconciliations.total" :rows="reconciliations.per_page" :first="(reconciliations.current_page - 1) * reconciliations.per_page" @page="(e) => router.get(route('admin.bank-reconciliations.index', { page: e.page + 1, ...route().params }), {}, { preserveState: true, preserveScroll: true })" />
        </div>
    </AuthenticatedLayout>
</template>