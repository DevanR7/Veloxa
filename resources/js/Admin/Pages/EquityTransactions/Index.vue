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
import StatCard from '@/Components/Dashboard/StatCard.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import Column from 'primevue/column';

import { Plus, FileEdit, Trash2, TrendingUp, TrendingDown, Wallet, Filter, SearchX, LineChart } from 'lucide-vue-next';

const props = defineProps({ 
    transactions: Object, 
    totalInvestment: Number, 
    totalDrawing: Number, 
    netModal: Number,
    filters: Object 
});

const confirm = useConfirm();

// State Filter
const filterForm = ref({
    start_date: props.filters?.start_date ? new Date(props.filters.start_date) : null,
    end_date: props.filters?.end_date ? new Date(props.filters.end_date) : null,
    type: props.filters?.type || null
});

const typeOptions = [
    { label: 'Semua Transaksi', value: null },
    { label: 'Setoran Modal (Investasi)', value: 'investment' },
    { label: 'Penarikan (Prive / Dividen)', value: 'drawing' }
];

const parseDate = (dObj) => {
    if (!dObj) return null;
    const target = new Date(dObj);
    return `${target.getFullYear()}-${String(target.getMonth() + 1).padStart(2, '0')}-${String(target.getDate()).padStart(2, '0')}`;
};

const applyFilter = () => {
    router.get(route('admin.equity-transactions.index'), { 
        start_date: parseDate(filterForm.value.start_date),
        end_date: parseDate(filterForm.value.end_date),
        type: filterForm.value.type
    }, { preserveState: true, replace: true });
};

const resetFilter = () => {
    filterForm.value = { start_date: null, end_date: null, type: null };
    applyFilter();
};

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const deleteTransaction = (id) => {
    confirm.require({
        message: 'Hapus transaksi ekuitas ini? Sistem akan membuat jurnal pembalik (reversal) secara otomatis untuk menjaga integritas buku besar.',
        header: 'Hapus Transaksi Modal',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.equity-transactions.destroy', id))
    });
};
</script>

<template>
    <Head title="Transaksi Ekuitas" />

    <AuthenticatedLayout>
        <PageHeader title="Transaksi Ekuitas (Modal)" subtitle="Pencatatan setoran investasi pemilik, penarikan prive, dan pembagian dividen.">
            <Link :href="route('admin.equity-transactions.create')">
                <PrimaryButton :icon="Plus" label="Catat Ekuitas Baru" />
            </Link>
        </PageHeader>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <StatCard 
                title="Total Setoran Modal" 
                :value="totalInvestment" 
                :icon="TrendingUp" 
                color="green" 
                isCurrency 
                :trendUp="true"
            />
            <StatCard 
                title="Total Penarikan (Prive)" 
                :value="totalDrawing" 
                :icon="TrendingDown" 
                color="red" 
                isCurrency 
                :trendUp="false"
            />
            <StatCard 
                title="Posisi Modal Bersih (Net)" 
                :value="netModal" 
                :icon="Wallet" 
                color="blue" 
                isCurrency 
                :trendUp="netModal >= 0"
            />
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 rounded-t-2xl">
                <div class="flex flex-col md:flex-row items-end gap-4">
                    <div class="w-full md:w-1/4">
                        <DateInput v-model="filterForm.start_date" label="Dari Tanggal" placeholder="Pilih..." />
                    </div>
                    <div class="w-full md:w-1/4">
                        <DateInput v-model="filterForm.end_date" label="Sampai Tanggal" placeholder="Pilih..." />
                    </div>
                    <div class="w-full md:w-1/3">
                        <SelectInput v-model="filterForm.type" :options="typeOptions" label="Jenis Transaksi" :filter="false" :showClear="false" />
                    </div>
                    <div class="w-full md:w-auto flex gap-2 shrink-0">
                        <PrimaryButton @click="applyFilter" :icon="Filter" label="Filter" class="w-full md:w-auto justify-center" />
                        <button @click="resetFilter" v-tooltip.top="'Reset Filter'" class="px-3 border border-gray-200 dark:border-gray-700 rounded-lg text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors h-11 shrink-0 flex items-center justify-center">
                            <SearchX :size="18" />
                        </button>
                    </div>
                </div>
            </div>

            <ResponsiveTable :items="transactions.data">
                <template #desktop>
                    
                    <DataTable :value="transactions.data" dataKey="transaction_id" :paginator="false" hoverableRows>
                        
                        <Column field="transaction_number" header="No. Dokumen" sortable style="width: 15%">
                            <template #body="{ data }">
                                <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400 tracking-tight">{{ data.transaction_number }}</span>
                            </template>
                        </Column>
                        
                        <Column field="transaction_date" header="Tgl. Transaksi" sortable style="width: 10%">
                            <template #body="{ data }">
                                <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">{{ formatDate(data.transaction_date) }}</span>
                            </template>
                        </Column>

                        <Column header="Jenis Transaksi" style="width: 15%">
                            <template #body="{ data }">
                                <span v-if="data.type === 'investment'" class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-green-50 text-green-700 border border-green-200 dark:bg-green-900/30 dark:border-green-800 dark:text-green-400 flex items-center gap-1.5 w-fit">
                                    <TrendingUp :size="14" /> SETORAN MODAL
                                </span>
                                <span v-else class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-red-50 text-red-700 border border-red-200 dark:bg-red-900/30 dark:border-red-800 dark:text-red-400 flex items-center gap-1.5 w-fit">
                                    <TrendingDown :size="14" /> PRIVE / PENARIKAN
                                </span>
                            </template>
                        </Column>

                        <Column header="Akun Pemetaan" style="width: 25%">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="text-sm font-bold text-gray-900 dark:text-white truncate" :title="data.equity_account?.account_name">
                                        {{ data.equity_account?.account_name }}
                                    </span>
                                    <span class="text-xs text-gray-500 font-mono tracking-tight flex items-center gap-1 truncate" :title="data.cash_bank_account?.account_name">
                                        <Wallet :size="12" /> {{ data.cash_bank_account?.account_name }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column field="description" header="Keterangan" style="width: 25%">
                            <template #body="{ data }">
                                <span class="text-sm text-gray-600 dark:text-gray-400 block truncate max-w-[200px]" :title="data.description">
                                    {{ data.description }}
                                </span>
                            </template>
                        </Column>

                        <Column field="amount" header="Nominal (IDR)" align="right" sortable style="width: 15%">
                            <template #body="{ data }">
                                <span class="font-black font-mono tracking-tight text-sm" :class="data.type === 'investment' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'">
                                    {{ data.type === 'investment' ? '+' : '-' }} {{ formatCurrency(data.amount) }}
                                </span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2 gap-1.5">
                                    <TableActionButton :icon="FileEdit" :href="route('admin.equity-transactions.edit', data.transaction_id)" title="Ubah Data" severity="secondary" />
                                    <TableActionButton :icon="Trash2" severity="danger" title="Void Transaksi" @click="deleteTransaction(data.transaction_id)" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>
            </ResponsiveTable>
            <DataTablePaginator :totalRecords="transactions.total" :rows="transactions.per_page" :first="(transactions.current_page - 1) * transactions.per_page" @page="(e) => router.get(route('admin.equity-transactions.index', { page: e.page + 1, ...route().params }), {}, { preserveState: true, preserveScroll: true })" />
        </div>
    </AuthenticatedLayout>
</template>