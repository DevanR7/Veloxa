<script setup>
import { ref, watch } from 'vue';
import { Head, router, Link } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader       from '@/Components/UI/PageHeader.vue';
import CardWrapper      from '@/Components/Card/CardWrapper.vue';
import CardHeader       from '@/Components/Card/CardHeader.vue';
import DataTable        from '@/Components/UI/DataTable.vue';
import ResponsiveTable  from '@/Components/UI/ResponsiveTable.vue';
import Pagination       from '@/Components/UI/Pagination.vue';
import PrimaryButton    from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton  from '@/Components/UI/SecondaryButton.vue';
import StatCard         from '@/Components/Dashboard/StatCard.vue';
import TextInput        from '@/Components/Form/TextInput.vue';
import SelectInput      from '@/Components/Form/SelectInput.vue';
import DateInput        from '@/Components/Form/DateInput.vue';
import Column           from 'primevue/column';

import Modal            from '@/Components/UI/Modal.vue';

import { 
    RefreshCw, FileText, Search, BookOpen, Database, AlignLeft, FileDown,
    ListFilter, CalendarDays, SearchCode
} from 'lucide-vue-next';

const props = defineProps({
    journalEntries: Object, // Laravel paginated collection
    accounts: Array,       // Formatted as [{value: 'id', label: '1000 - Aset'}]
    branches: Array,       // Formatted as [{value: 'id', label: 'Cabang'}] (global only)
    filters: Object,
    availableYears: Array,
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
}, 800), { deep: true });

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

const showDownloadModal = ref(false);
const currentYear = new Date().getFullYear();
const currentMonth = new Date().getMonth() + 1;

const downloadForm = ref({
    month: currentMonth,
    year: currentYear,
    branch_id: form.value.branch_id || '',
    account_id: form.value.account_id || '',
});

const openDownloadModal = () => {
    downloadForm.value.branch_id = form.value.branch_id || '';
    downloadForm.value.account_id = form.value.account_id || '';
    showDownloadModal.value = true;
};

const closeDownloadModal = () => {
    showDownloadModal.value = false;
};

const submitDownload = () => {
    // Generate start_date and end_date based on month/year
    const dMonth = String(downloadForm.value.month).padStart(2, '0');
    const start_date = `${downloadForm.value.year}-${dMonth}-01`;
    const lastDay = new Date(downloadForm.value.year, downloadForm.value.month, 0).getDate();
    const end_date = `${downloadForm.value.year}-${dMonth}-${String(lastDay).padStart(2, '0')}`;

    const params = new URLSearchParams();
    params.append('start_date', start_date);
    params.append('end_date', end_date);
    if (downloadForm.value.account_id) params.append('account_id', downloadForm.value.account_id);
    if (downloadForm.value.branch_id) params.append('branch_id', downloadForm.value.branch_id);
    
    window.open(route('admin.reports.general-ledger.pdf') + '?' + params.toString(), '_blank');
    closeDownloadModal();
};

const monthOptions = [
    { label: 'Januari', value: 1 }, { label: 'Februari', value: 2 },
    { label: 'Maret', value: 3 }, { label: 'April', value: 4 },
    { label: 'Mei', value: 5 }, { label: 'Juni', value: 6 },
    { label: 'Juli', value: 7 }, { label: 'Agustus', value: 8 },
    { label: 'September', value: 9 }, { label: 'Oktober', value: 10 },
    { label: 'November', value: 11 }, { label: 'Desember', value: 12 },
];
</script>

<template>
    <Head title="Buku Besar (General Ledger)" />

    <AuthenticatedLayout>
        <!-- Page Header -->
        <PageHeader 
            title="Buku Besar (General Ledger)" 
            subtitle="Laporan komprehensif aliran jurnal akuntansi dan saldo perkiraan COA."
        >
            <SecondaryButton :icon="RefreshCw" label="Reset Filter" @click="resetFilters" />
            <PrimaryButton :icon="FileDown" label="Ekspor PDF" @click="openDownloadModal" />
        </PageHeader>

        <!-- StatCards for Quick Insights -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-4 mb-6">
            <StatCard title="Total Baris Transaksi Ditemukan" :value="journalEntries.total" :icon="AlignLeft" color="blue" />
            <StatCard title="Buku Besar Aktif" :value="journalEntries.total" :icon="Database" color="purple" />
        </div>

        <CardWrapper>
            <!-- Header & Filter Form -->
            <CardHeader title="Penelusuran Jurnal" description="Cari dan filter entri jurnal berdasarkan tanggal, akun, atau nomor referensi.">
                <template #icon><SearchCode :size="20" class="text-indigo-500" /></template>
            </CardHeader>

            <div class="p-5 border-b border-gray-100 dark:border-gray-800 bg-gray-50/30 dark:bg-gray-800/20">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    <DateInput label="Tanggal Mulai" v-model="form.start_date" placeholder="Awal..." />
                    <DateInput label="Tanggal Akhir" v-model="form.end_date" placeholder="Akhir..." />
                    <SelectInput label="Akun COA" v-model="form.account_id" :options="accounts" placeholder="Semua Akun" showClear filter />
                    <TextInput label="Nomor / Ref Jurnal" v-model="form.journal_group_id" placeholder="Cari Jurnal ID..." :leftIcon="Search" />
                    
                    <div v-if="branches && branches.length > 0">
                        <SelectInput label="Cabang" v-model="form.branch_id" :options="branches" placeholder="Semua Cabang" showClear filter />
                    </div>
                </div>
            </div>

            <!-- Table -->
            <ResponsiveTable :items="journalEntries.data">
                <template #desktop>
                    <DataTable :value="journalEntries.data" dataKey="ledger_id" :paginator="false" hoverableRows class="text-sm">
                        <Column header="Tanggal" style="width: 12%">
                            <template #body="{ data }">
                                <span class="text-sm font-medium text-gray-900 dark:text-gray-100 flex items-center gap-1.5">
                                    <CalendarDays :size="14" class="text-gray-400" /> {{ formatDate(data.entry_date) }}
                                </span>
                            </template>
                        </Column>

                        <Column header="Nomor Jurnal" style="width: 15%">
                            <template #body="{ data }">
                                <span class="font-mono bg-gray-100 text-gray-700 px-2 py-0.5 rounded border border-gray-200 text-xs dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 break-all">
                                    {{ data.journal_group_id }}
                                </span>
                            </template>
                        </Column>

                        <Column header="Akun (COA)" style="width: 20%">
                            <template #body="{ data }">
                                <div class="flex flex-col">
                                    <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400 font-mono">{{ data.account?.account_number }}</span>
                                    <span class="text-sm font-medium text-gray-800 dark:text-gray-200 leading-tight">{{ data.account?.account_name }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Keterangan / Uraian">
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
                                <span class="px-2 py-1 rounded text-[10px] font-bold bg-blue-50 text-blue-600 border border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800 whitespace-nowrap">
                                    {{ data.branch?.name || 'Pusat (HQ)' }}
                                </span>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-center border-b border-gray-100 dark:border-gray-800 pb-2 mb-1">
                            <span class="text-xs font-semibold text-gray-500 flex items-center gap-1"><CalendarDays :size="12" /> {{ formatDate(data.entry_date) }}</span>
                            <span class="font-mono bg-gray-100 text-gray-700 px-1.5 py-0.5 rounded border border-gray-200 text-[10px] dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700">
                                {{ data.journal_group_id }}
                            </span>
                        </div>

                        <div class="bg-gray-50 dark:bg-gray-800/50 p-3 rounded-lg border border-gray-100 dark:border-gray-800 flex flex-col gap-2">
                            <div class="flex justify-between">
                                <div class="flex flex-col">
                                    <span class="text-[10px] font-bold text-indigo-500 font-mono">{{ data.account?.account_number }}</span>
                                    <span class="text-xs font-semibold text-gray-800 dark:text-gray-200">{{ data.account?.account_name }}</span>
                                </div>
                                <span v-if="data.branch" class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-blue-50 text-blue-600 border border-blue-100 select-none h-fit">
                                    {{ data.branch.name }}
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed border-t border-gray-100 dark:border-gray-800 pt-2 mt-1">{{ data.description }}</p>
                        </div>

                        <div class="flex justify-between items-center text-xs font-mono bg-white dark:bg-gray-900 p-2 rounded border border-gray-100 dark:border-gray-800">
                            <div class="flex flex-col">
                                <span class="text-[10px] text-gray-400 uppercase font-sans font-bold">Debit</span>
                                <span class="font-bold text-green-600 dark:text-green-400">{{ formatCurrency(data.debit) }}</span>
                            </div>
                            <div class="flex flex-col text-right">
                                <span class="text-[10px] text-gray-400 uppercase font-sans font-bold">Kredit</span>
                                <span class="font-bold text-red-500 dark:text-red-400">{{ formatCurrency(data.credit) }}</span>
                            </div>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <div class="p-4 border-t border-gray-100 dark:border-gray-800">
                <Pagination :meta="journalEntries" />
            </div>
        </CardWrapper>

    </AuthenticatedLayout>

    <Modal :show="showDownloadModal" header="Download Buku Besar (PDF)" maxWidth="sm" @close="closeDownloadModal">
        <div class="p-6">
            <div class="space-y-4">
                <div v-if="branches && branches.length > 0">
                    <SelectInput 
                        label="Cabang" 
                        v-model="downloadForm.branch_id" 
                        :options="[{ value: '', label: 'Semua Cabang (Konsolidasi)' }, ...branches]" 
                        optionValue="value" 
                        optionLabel="label" 
                        placeholder="Semua Cabang (Konsolidasi)" 
                        :filter="true" 
                        :showClear="false" 
                    />
                </div>
                <div>
                    <SelectInput 
                        label="Akun (COA)" 
                        v-model="downloadForm.account_id" 
                        :options="[{ value: '', label: 'Semua Akun' }, ...accounts]" 
                        optionValue="value" 
                        optionLabel="label" 
                        placeholder="Semua Akun" 
                        :filter="true" 
                        :showClear="false" 
                    />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <SelectInput 
                            label="Tahun" 
                            v-model="downloadForm.year" 
                            :options="availableYears" 
                            :filter="false" 
                            :showClear="false" 
                        />
                    </div>
                    <div>
                        <SelectInput 
                            label="Bulan" 
                            v-model="downloadForm.month" 
                            :options="monthOptions" 
                            :filter="false" 
                            :showClear="false" 
                        />
                    </div>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <SecondaryButton @click="closeDownloadModal" label="Batal" />
                <PrimaryButton @click="submitDownload" :icon="FileDown" label="Download PDF" />
            </div>
        </div>
    </Modal>
</template>
