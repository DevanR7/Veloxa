<script setup>
import { ref, watch } from 'vue';
import { Head, router, Link } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import Pagination from '@/Components/UI/Pagination.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import Column from 'primevue/column';

import { RefreshCw, FileText, Search, BookOpen, User } from 'lucide-vue-next';

const props = defineProps({
    journalEntries: Object, // Laravel paginated collection
    accounts: Array,       // Formatted as [{value: 'id', label: '1000 - Aset'}]
    branches: Array,       // Formatted as [{value: 'id', label: 'Cabang'}] (global only)
    filters: Object,
});

const form = ref({
    start_date: props.filters.start_date || '',
    end_date: props.filters.end_date || '',
    account_id: props.filters.account_id || null,
    journal_group_id: props.filters.journal_group_id || '',
    branch_id: props.filters.branch_id || null,
});

const applyFilters = () => {
    router.get(route('admin.reports.general-ledger'), {
        start_date: form.value.start_date,
        end_date: form.value.end_date,
        account_id: form.value.account_id,
        journal_group_id: form.value.journal_group_id,
        branch_id: form.value.branch_id,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

watch(form, throttle(() => {
    applyFilters();
}, 400), { deep: true });

const resetFilters = () => {
    form.value = {
        start_date: '',
        end_date: '',
        account_id: null,
        journal_group_id: '',
        branch_id: null,
    };
};

const formatCurrency = (value) => {
    if (!value || Number(value) === 0) return '-';
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(value);
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
    });
};

const getExportUrl = () => {
    const params = new URLSearchParams();
    if (form.value.start_date) params.append('start_date', form.value.start_date);
    if (form.value.end_date) params.append('end_date', form.value.end_date);
    if (form.value.account_id) params.append('account_id', form.value.account_id);
    if (form.value.journal_group_id) params.append('journal_group_id', form.value.journal_group_id);
    if (form.value.branch_id) params.append('branch_id', form.value.branch_id);
    return route('admin.reports.general-ledger.pdf') + '?' + params.toString();
};
</script>

<template>
    <Head title="Buku Besar (General Ledger)" />

    <AuthenticatedLayout>
        <PageHeader title="Buku Besar (General Ledger)" subtitle="Laporan komprehensif aliran jurnal akuntansi dan saldo perkiraan COA.">
            <a :href="getExportUrl()" target="_blank">
                <PrimaryButton :icon="FileText" label="Ekspor PDF" severity="info" />
            </a>
        </PageHeader>

        <div class="space-y-6 w-full">
            <CardWrapper>
                <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 rounded-t-2xl border-b border-gray-100 dark:border-gray-800">
                    <TextInput label="Tanggal Mulai" type="date" v-model="form.start_date" />
                    <TextInput label="Tanggal Akhir" type="date" v-model="form.end_date" />
                    <SelectInput label="Akun COA" v-model="form.account_id" :options="accounts" placeholder="Semua Akun" showClear filter />
                    <TextInput label="Ref. Jurnal (Group ID)" v-model="form.journal_group_id" placeholder="Cari PO-, dll..." :leftIcon="Search" />
                    
                    <div v-if="branches && branches.length > 0" class="flex flex-col gap-1.5 justify-end">
                        <SelectInput label="Cabang / Gudang" v-model="form.branch_id" :options="branches" placeholder="Semua Cabang" showClear filter />
                    </div>
                    <div v-else class="flex items-end justify-end">
                        <PrimaryButton @click="resetFilters" severity="secondary" outlined :icon="RefreshCw" label="Reset Filter" class="w-full sm:w-auto h-10" />
                    </div>
                </div>

                <div v-if="branches && branches.length > 0" class="px-4 py-2 border-b border-gray-100 dark:border-gray-800 bg-gray-50/30 flex justify-end">
                    <PrimaryButton @click="resetFilters" severity="secondary" outlined :icon="RefreshCw" label="Reset Filter" class="h-8 !text-xs" />
                </div>

                <ResponsiveTable :items="journalEntries.data">
                    <template #desktop>
                        <DataTable :value="journalEntries.data" dataKey="ledger_id" :paginator="false" hoverableRows>
                            <Column header="Tanggal" style="width: 10%">
                                <template #body="{ data }">
                                    <span class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ formatDate(data.entry_date) }}</span>
                                </template>
                            </Column>

                            <Column header="Nomor Jurnal" style="width: 15%">
                                <template #body="{ data }">
                                    <span class="font-mono bg-gray-100 text-gray-700 px-2 py-0.5 rounded border border-gray-200 text-xs dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 break-all">
                                        {{ data.journal_group_id }}
                                    </span>
                                </template>
                            </Column>

                            <Column header="Akun" style="width: 15%">
                                <template #body="{ data }">
                                    <div class="flex flex-col">
                                        <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400 font-mono">{{ data.account?.account_number }}</span>
                                        <span class="text-sm font-medium text-gray-800 dark:text-gray-200 leading-tight">{{ data.account?.account_name }}</span>
                                    </div>
                                </template>
                            </Column>

                            <Column header="Keterangan">
                                <template #body="{ data }">
                                    <span class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed">{{ data.description }}</span>
                                </template>
                            </Column>

                            <Column header="Debit" style="width: 12%" class="text-right">
                                <template #body="{ data }">
                                    <span class="font-mono text-sm font-bold text-green-600 dark:text-green-400">{{ formatCurrency(data.debit) }}</span>
                                </template>
                            </Column>

                            <Column header="Kredit" style="width: 12%" class="text-right">
                                <template #body="{ data }">
                                    <span class="font-mono text-sm font-bold text-red-500 dark:text-red-400">{{ formatCurrency(data.credit) }}</span>
                                </template>
                            </Column>

                            <Column v-if="branches && branches.length > 0" header="Cabang" style="width: 10%">
                                <template #body="{ data }">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-600 border border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800">
                                        {{ data.branch?.name || 'Pusat (HQ)' }}
                                    </span>
                                </template>
                            </Column>
                        </DataTable>
                    </template>

                    <template #mobile="{ item: data }">
                        <div class="p-4 flex flex-col gap-3">
                            <div class="flex justify-between items-center">
                                <span class="text-xs font-semibold text-gray-500">{{ formatDate(data.entry_date) }}</span>
                                <span class="font-mono bg-gray-100 text-gray-700 px-1.5 py-0.5 rounded border border-gray-200 text-[10px] dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700">
                                    {{ data.journal_group_id }}
                                </span>
                            </div>

                            <div class="bg-gray-50 dark:bg-gray-800/50 p-2.5 rounded-lg border border-gray-100 dark:border-gray-800 flex flex-col gap-2">
                                <div class="flex justify-between">
                                    <div class="flex flex-col">
                                        <span class="text-[10px] font-bold text-indigo-500 font-mono">{{ data.account?.account_number }}</span>
                                        <span class="text-xs font-semibold text-gray-800 dark:text-gray-200">{{ data.account?.account_name }}</span>
                                    </div>
                                    <span v-if="data.branch" class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-blue-50 text-blue-600 border border-blue-100 select-none h-fit">
                                        {{ data.branch.name }}
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed border-t border-gray-100 dark:border-gray-800 pt-1.5 mt-0.5">{{ data.description }}</p>
                            </div>

                            <div class="flex justify-between items-center text-xs font-mono">
                                <div class="flex flex-col">
                                    <span class="text-[10px] text-gray-400 uppercase">Debit</span>
                                    <span class="font-bold text-green-600 dark:text-green-400">{{ formatCurrency(data.debit) }}</span>
                                </div>
                                <div class="flex flex-col text-right">
                                    <span class="text-[10px] text-gray-400 uppercase">Kredit</span>
                                    <span class="font-bold text-red-500 dark:text-red-400">{{ formatCurrency(data.credit) }}</span>
                                </div>
                            </div>
                        </div>
                    </template>
                </ResponsiveTable>

                <Pagination :meta="journalEntries" />
            </CardWrapper>
        </div>
    </AuthenticatedLayout>
</template>
