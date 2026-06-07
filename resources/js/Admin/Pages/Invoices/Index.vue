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
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Column from 'primevue/column';

import { Search, Plus, Eye, Receipt, Banknote, AlertCircle, FileEdit, CheckCircle2, Inbox, Clock, XCircle, Printer, Truck, Ban } from 'lucide-vue-next';

const props = defineProps({
    invoices: Object,
    stats: Object,
    filters: Object,
});

const search = ref(props.filters.search || '');
const start_date = ref(props.filters.start_date ? new Date(props.filters.start_date) : null);
const end_date = ref(props.filters.end_date ? new Date(props.filters.end_date) : null);
const status = ref(props.filters.status || null);
const sort = ref(props.filters.sort || 'terbaru');
const activeTab = ref(props.filters.tab || 'all');

const tabOptions = [
    { label: 'Semua Faktur', value: 'all', icon: Inbox },
    { label: 'Terbit / Aktif', value: 'active', icon: CheckCircle2 },
    { label: 'Draft', value: 'draft', icon: Clock },
    { label: 'Dibatalkan', value: 'cancelled', icon: XCircle },
];

const statusOptions = [
    { label: 'Semua Status', value: null },
    { label: 'Draft (Belum Diposting)', value: 'draft' },
    { label: 'Belum Dibayar (Unpaid)', value: 'unpaid' },
    { label: 'Dibayar Sebagian (Partially)', value: 'partially_paid' },
    { label: 'Lunas (Paid)', value: 'paid' },
    { label: 'Jatuh Tempo (Overdue)', value: 'overdue' },
    { label: 'Dibatalkan (Cancelled)', value: 'cancelled' },
];

const filteredStatusOptions = computed(() => {
    if (activeTab.value === 'active') {
        return [
            { label: 'Semua Status Bayar', value: null },
            { label: 'Belum Dibayar (Unpaid)', value: 'unpaid' },
            { label: 'Cicilan (Partially Paid)', value: 'partially_paid' },
            { label: 'Lunas (Paid)', value: 'paid' },
            { label: 'Jatuh Tempo (Overdue)', value: 'overdue' },
        ];
    }
    return statusOptions;
});

const sortOptions = [
    { label: 'Tanggal: Terbaru', value: 'terbaru' },
    { label: 'Tanggal: Terlama', value: 'terlama' },
    { label: 'Klien: A - Z', value: 'klien_az' },
    { label: 'Klien: Z - A', value: 'klien_za' },
];

const parseDate = (dObj) => {
    if (!dObj) return null;
    const d = new Date(dObj);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

watch(activeTab, () => {
    if (activeTab.value === 'draft' || activeTab.value === 'cancelled') {
        status.value = null;
    }
});

watch([search, start_date, end_date, status, sort, activeTab], throttle(([s, sd, ed, st, srt, tab]) => {
    router.get(route('admin.invoices.index'), {
        search: s, 
        start_date: parseDate(sd), 
        end_date: parseDate(ed), 
        status: st, 
        sort: srt,
        tab: tab
    }, { preserveState: true, replace: true });
}, 300));

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const cancelInvoice = (id) => {
    if (confirm('Apakah Anda yakin ingin membatalkan faktur ini?')) {
        router.post(route('admin.invoices.cancel', id), {}, { preserveScroll: true });
    }
};

const openPdf = (url) => {
    window.open(url, '_blank');
};
</script>

<template>
    <Head title="Faktur Penjualan (Invoices)" />

    <AuthenticatedLayout>
        <PageHeader title="Faktur Penjualan (Invoices)" subtitle="Pusat penagihan, manajemen piutang, dan pencatatan pendapatan perusahaan.">
            <Link :href="route('admin.invoices.create')">
                <PrimaryButton :icon="Plus" label="Terbitkan Faktur Bebas" />
            </Link>
        </PageHeader>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-5 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-green-50 dark:bg-green-900/20 text-green-600 flex items-center justify-center shrink-0">
                    <Banknote :size="24" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Pendapatan Lunas</p>
                    <p class="text-xl font-black text-gray-900 dark:text-white font-mono">{{ formatCurrency(stats.revenue_paid) }}</p>
                </div>
            </div>
            <div class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-5 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-amber-50 dark:bg-amber-900/20 text-amber-600 flex items-center justify-center shrink-0">
                    <Receipt :size="24" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Piutang Tertunda</p>
                    <p class="text-xl font-black text-gray-900 dark:text-white font-mono">{{ formatCurrency(stats.unpaid_amount) }}</p>
                    <p class="text-[10px] text-amber-600 font-bold mt-0.5">Terdapat {{ stats.unpaid_count }} Tagihan Aktif</p>
                </div>
            </div>
            <div class="bg-white dark:bg-gray-900 border border-red-200 dark:border-red-900/50 rounded-2xl p-5 shadow-sm flex items-center gap-4 relative overflow-hidden">
                <div class="absolute right-0 top-0 w-16 h-16 bg-red-500/10 rounded-bl-full"></div>
                <div class="w-12 h-12 rounded-full bg-red-50 dark:bg-red-900/20 text-red-600 flex items-center justify-center shrink-0">
                    <AlertCircle :size="24" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-red-500 uppercase tracking-widest">Jatuh Tempo (Overdue)</p>
                    <p class="text-2xl font-black text-red-600 font-mono">{{ stats.overdue_count }} <span class="text-sm font-bold text-red-400">Berkas</span></p>
                </div>
            </div>
            <div class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-5 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-blue-50 dark:bg-blue-900/20 text-blue-600 flex items-center justify-center shrink-0">
                    <FileEdit :size="24" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Draf Belum Posting</p>
                    <p class="text-2xl font-black text-gray-900 dark:text-white font-mono">{{ stats.draft_count }} <span class="text-sm font-bold text-gray-500">Berkas</span></p>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-2xl">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <div class="text-xs text-gray-500 dark:text-gray-400 hidden sm:block">
                        <span>{{ invoices?.total || 0 }} dokumen ditemukan</span>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari No. Faktur atau Klien..." class="w-full" />
                    <DateInput v-model="start_date" placeholder="Dari Tanggal" class="w-full" />
                    <DateInput v-model="end_date" placeholder="Sampai Tanggal" class="w-full" />
                    <SelectInput v-model="status" :options="filteredStatusOptions" :filter="false" class="w-full" :disabled="activeTab === 'draft' || activeTab === 'cancelled'" />
                    <SelectInput v-model="sort" :options="sortOptions" :filter="false" class="w-full" />
                </div>
            </div>

            <ResponsiveTable :items="invoices.data">
                <template #desktop>
                    <DataTable :value="invoices.data" dataKey="invoice_id" :paginator="false" hoverableRows>
                        <Column field="invoice_number" header="Nomor Faktur & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-black text-gray-900 dark:text-white font-mono tracking-wider text-sm">{{ data.invoice_number }}</span>
                                    <span class="text-[11px] text-gray-500">{{ formatDate(data.order_date) }} <span v-if="data.status !== 'paid' && data.status !== 'cancelled' && data.status !== 'draft'" class="text-red-500 font-bold ml-1 border-l pl-1 border-gray-300">Tempo: {{ formatDate(data.due_date) }}</span></span>
                                </div>
                            </template>
                        </Column>

                        <Column field="client.client_name" header="Ditagihkan Kepada" sortable>
                            <template #body="{ data }">
                                <span class="font-bold text-gray-900 dark:text-white">{{ data.client?.client_name }}</span>
                            </template>
                        </Column>

                        <Column field="status" header="Status" align="center" sortable>
                            <template #body="{ data }">
                                <span v-if="data.status === 'draft'" class="text-[10px] bg-gray-100 text-gray-600 px-2.5 py-1 rounded font-bold uppercase tracking-wider border border-gray-200">Draf / Pending</span>
                                <span v-else-if="data.status === 'paid'" class="text-[10px] bg-green-50 text-green-600 px-2.5 py-1 rounded font-bold uppercase tracking-wider border border-green-200 dark:bg-green-900/30 flex items-center justify-center gap-1 w-fit mx-auto"><CheckCircle2 :size="12"/> Lunas</span>
                                <span v-else-if="data.status === 'unpaid'" class="text-[10px] bg-red-50 text-red-600 px-2.5 py-1 rounded font-bold uppercase tracking-wider border border-red-200 dark:bg-red-900/30">Belum Bayar</span>
                                <span v-else-if="data.status === 'partially_paid'" class="text-[10px] bg-amber-50 text-amber-600 px-2.5 py-1 rounded font-bold uppercase tracking-wider border border-amber-200 dark:bg-amber-900/30">Cicilan</span>
                                <span v-else-if="data.status === 'overdue'" class="text-[10px] bg-red-600 text-white px-2.5 py-1 rounded font-bold uppercase tracking-wider shadow-sm animate-pulse">Jatuh Tempo</span>
                                <span v-else class="text-[10px] bg-gray-800 text-gray-300 px-2.5 py-1 rounded font-bold uppercase tracking-wider line-through">Batal</span>
                                
                                <span v-if="data.status !== 'draft' && data.status !== 'cancelled' && data.delivery_status" class="block mt-1 text-[9px] bg-blue-50 text-blue-600 px-2 py-0.5 rounded font-bold uppercase tracking-wider w-fit mx-auto border border-blue-200">{{ data.delivery_status }}</span>
                            </template>
                        </Column>

                        <Column field="total_amount" header="Total Tagihan" align="right" sortable>
                            <template #body="{ data }">
                                <span class="font-black text-gray-900 dark:text-white text-base font-mono">{{ formatCurrency(data.total_amount) }}</span>
                            </template>
                        </Column>

                        <Column field="amount_paid" header="Telah Dibayar" align="right" sortable>
                            <template #body="{ data }">
                                <span class="font-bold font-mono text-green-600 dark:text-green-400">{{ formatCurrency(data.amount_paid) }}</span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2 gap-1.5">
                                    <TableActionButton v-if="data.status === 'draft'" :icon="FileEdit" :href="route('admin.invoices.edit', data.invoice_id)" title="Edit Faktur" severity="secondary" />
                                    <TableActionButton v-if="data.status !== 'cancelled' && data.status !== 'draft'" :icon="Printer" @click="openPdf(route('admin.invoices.pdf', data.invoice_id))" title="Print Invoice" severity="secondary" />
                                    <TableActionButton v-if="data.status !== 'cancelled' && data.status !== 'draft'" :icon="Truck" @click="openPdf(route('admin.invoices.surat-jalan', data.invoice_id))" title="Print Surat Jalan" severity="secondary" />
                                    <TableActionButton :icon="Eye" :href="route('admin.invoices.show', data.invoice_id)" title="Buka Detail Faktur" severity="info" />
                                    <TableActionButton v-if="data.status !== 'cancelled' && data.status !== 'paid'" :icon="Ban" @click="cancelInvoice(data.invoice_id)" title="Batalkan Faktur" severity="danger" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col">
                                <span class="font-bold font-mono text-gray-900">{{ item.invoice_number }}</span>
                                <span class="text-xs text-gray-500 mt-0.5">{{ item.client?.client_name }}</span>
                            </div>
                            <div class="flex flex-col gap-1 items-end">
                                <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded" :class="item.status === 'paid' ? 'bg-green-50 text-green-600' : (item.status === 'draft' ? 'bg-gray-100 text-gray-600' : 'bg-red-50 text-red-600')">
                                    {{ item.status.replace('_', ' ') }}
                                </span>
                                <span v-if="item.status !== 'draft' && item.status !== 'cancelled' && item.delivery_status" class="text-[8px] font-bold uppercase px-1.5 py-0.5 rounded bg-blue-50 text-blue-600 border border-blue-200">
                                    {{ item.delivery_status }}
                                </span>
                            </div>
                        </div>
                        <div class="flex justify-between items-center pt-2 border-t border-gray-100 dark:border-gray-800">
                            <span class="text-xs text-gray-400 font-mono">{{ formatDate(item.order_date) }}</span>
                            <span class="font-black text-gray-900 dark:text-white font-mono">{{ formatCurrency(item.total_amount) }}</span>
                        </div>
                        <div class="flex justify-end items-center mt-2 gap-2">
                            <TableActionButton v-if="item.status === 'draft'" :icon="FileEdit" :href="route('admin.invoices.edit', item.invoice_id)" title="Edit" severity="secondary" />
                            <TableActionButton v-if="item.status !== 'cancelled' && item.status !== 'draft'" :icon="Printer" @click="openPdf(route('admin.invoices.pdf', item.invoice_id))" title="Invoice" severity="secondary" />
                            <TableActionButton v-if="item.status !== 'cancelled' && item.status !== 'draft'" :icon="Truck" @click="openPdf(route('admin.invoices.surat-jalan', item.invoice_id))" title="Surat Jalan" severity="secondary" />
                            <TableActionButton v-if="item.status !== 'cancelled' && item.status !== 'paid'" :icon="Ban" @click="cancelInvoice(item.invoice_id)" title="Batalkan" severity="danger" />
                            <Link :href="route('admin.invoices.show', item.invoice_id)" class="flex-1">
                                <PrimaryButton label="Kelola Tagihan" :icon="Eye" class="w-full justify-center !py-1.5 !text-xs h-8" />
                            </Link>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="invoices.total" :rows="invoices.per_page" :first="(invoices.current_page - 1) * invoices.per_page" @page="(e) => router.get(route('admin.invoices.index', { page: e.page + 1, ...route().params }), {}, { preserveState: true, preserveScroll: true })" />
        </div>
    </AuthenticatedLayout>
</template>
