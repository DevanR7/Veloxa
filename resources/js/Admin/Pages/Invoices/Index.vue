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
import BulkSelectionBar from '@/Components/UI/BulkSelectionBar.vue';
import Column from 'primevue/column';

// Import Modal Pembayaran yang sudah kita buat sebelumnya
import PaymentModal from './Partials/PaymentModal.vue';
import PaymentDetailModal from './Partials/PaymentDetailModal.vue';

import { Search, Plus, Eye, Receipt, Banknote, AlertCircle, FileEdit, CheckCircle2, Inbox, Clock, XCircle, Printer, Truck, Ban, CheckSquare, History } from 'lucide-vue-next';
import { usePermissions } from '@/Admin/Composables/usePermissions';

const props = defineProps({
    invoices: Object,
    bulkPayments: Object,
    stats: Object,
    filters: Object,
    paymentMethods: Array,
    companyBankAccounts: Array,
});

import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';

const { hasPermission } = usePermissions();
const toast = useToast();
const confirmDialog = useConfirm();

const search = ref(props.filters.search || '');
const start_date = ref(props.filters.start_date ? new Date(props.filters.start_date) : null);
const end_date = ref(props.filters.end_date ? new Date(props.filters.end_date) : null);
const status = ref(props.filters.status || null);
const sort = ref(props.filters.sort || 'terbaru');
const activeTab = ref(props.filters.tab || 'all');

const tabOptions = computed(() => {
    const options = [
        { label: 'Semua Faktur', value: 'all', icon: Inbox },
        { label: 'Terbit / Aktif', value: 'active', icon: CheckCircle2 },
        { label: 'Draft', value: 'draft', icon: Clock },
        { label: 'Dibatalkan', value: 'cancelled', icon: XCircle },
    ];
    if (hasPermission('view-bulk-payments')) {
        options.push({ label: 'Riwayat Pembayaran', value: 'payments', icon: History });
    }
    return options;
});

const statusOptions = [
    { label: 'Semua Status', value: null },
    { label: 'Draft (Belum Diposting)', value: 'draft' },
    { label: 'Menunggu Persetujuan', value: 'pending_approval' },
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
    selectedInvoices.value = [];
    if (activeTab.value === 'draft' || activeTab.value === 'cancelled' || activeTab.value === 'payments') {
        status.value = null;
    }
});

// Watch props.filters to sync ref values back when redirected by the server (e.g. after bulk payment submit)
watch(() => props.filters, (newFilters) => {
    if (newFilters) {
        if (newFilters.tab && activeTab.value !== newFilters.tab) {
            activeTab.value = newFilters.tab;
        }
        if (newFilters.search !== undefined && search.value !== (newFilters.search || '')) {
            search.value = newFilters.search || '';
        }
        if (newFilters.status !== undefined && status.value !== (newFilters.status || null)) {
            status.value = newFilters.status || null;
        }
        if (newFilters.sort !== undefined && sort.value !== (newFilters.sort || 'terbaru')) {
            sort.value = newFilters.sort || 'terbaru';
        }
        const newStart = newFilters.start_date ? new Date(newFilters.start_date) : null;
        if (parseDate(start_date.value) !== parseDate(newStart)) {
            start_date.value = newStart;
        }
        const newEnd = newFilters.end_date ? new Date(newFilters.end_date) : null;
        if (parseDate(end_date.value) !== parseDate(newEnd)) {
            end_date.value = newEnd;
        }
    }
}, { deep: true });

watch([search, start_date, end_date, status, sort, activeTab], throttle(([s, sd, ed, st, srt, tab]) => {
    // Avoid double router requests if local ref values already match the current backend filters (e.g. right after a redirect)
    const currentTab = props.filters.tab || 'all';
    const currentSearch = props.filters.search || '';
    const currentStatus = props.filters.status || null;
    const currentSort = props.filters.sort || 'terbaru';
    const currentStartDate = props.filters.start_date || null;
    const currentEndDate = props.filters.end_date || null;

    if (
        s === currentSearch &&
        tab === currentTab &&
        st === currentStatus &&
        srt === currentSort &&
        parseDate(sd) === currentStartDate &&
        parseDate(ed) === currentEndDate
    ) {
        return;
    }

    router.get(route('admin.invoices.index'), {
        search: s, start_date: parseDate(sd), end_date: parseDate(ed), status: st, sort: srt, tab: tab
    }, { preserveState: true, replace: true });
}, 300));

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const cancelInvoice = (id) => {
    confirmDialog.require({
        message: 'Apakah Anda yakin ingin membatalkan faktur ini? Stok akan dikembalikan dan jurnal dibalikkan.',
        header: 'Konfirmasi Pembatalan',
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: 'Ya, Batalkan',
        rejectLabel: 'Tidak',
        acceptClass: 'p-button-danger',
        accept: () => {
            router.post(route('admin.invoices.cancel', id), {}, { preserveScroll: true });
        }
    });
};

const openPdf = (url) => window.open(url, '_blank');

// ==========================================
// BULK PAYMENT (SMART SELECTION LOGIC)
// ==========================================
const selectedInvoices = ref([]);
const isPaymentModalOpen = ref(false);
const selectedBulkPaymentId = ref(null);
const isDetailModalOpen = ref(false);

const openPaymentDetail = (id) => {
    selectedBulkPaymentId.value = id;
    isDetailModalOpen.value = true;
};

const selectedClientId = computed(() => selectedInvoices.value.length > 0 ? selectedInvoices.value[0].client_id : '');
const selectedClientBalance = computed(() => selectedInvoices.value.length > 0 ? (selectedInvoices.value[0].client?.balance || 0) : 0);
const totalSelectedAmount = computed(() => selectedInvoices.value.reduce((sum, inv) => sum + Math.max(0, inv.total_amount - inv.amount_paid), 0));

const canSubmitPayment = computed(() => {
    if (selectedInvoices.value.length === 0) return false;
    const clientId = selectedInvoices.value[0].client_id;
    return selectedInvoices.value.every(i => i.client_id === clientId && ['unpaid', 'partially_paid', 'overdue'].includes(i.status));
});

const isInvoiceSelected = (id) => selectedInvoices.value.some(i => i.invoice_id === id);
const canBeSelected = (invoice) => {
    return invoice.status !== 'cancelled';
};

const toggleSelection = (invoice) => {
    if (!canBeSelected(invoice)) return;

    const idx = selectedInvoices.value.findIndex(i => i.invoice_id === invoice.invoice_id);
    if (idx > -1) {
        selectedInvoices.value.splice(idx, 1);
    } else {
        selectedInvoices.value.push(invoice);
    }
};

const clearSelection = () => {
    selectedInvoices.value = [];
};

const openBulkModal = () => {
    if (!canSubmitPayment.value) {
        toast.add({ 
            severity: 'error', 
            summary: 'Pilihan Tidak Valid', 
            detail: 'Pembayaran Massal hanya bisa dilakukan untuk faktur Belum Lunas dari Pelanggan yang sama.', 
            life: 5000 
        });
        return;
    }
    isPaymentModalOpen.value = true;
};

const submitBulkPrint = async () => {
    if (selectedInvoices.value.length === 0) return;
    
    const invoiceIds = selectedInvoices.value.map(i => i.invoice_id);
    
    try {
        const response = await window.axios.post(route('admin.invoices.bulk-print'), {
            invoice_ids: invoiceIds
        }, {
            responseType: 'blob'
        });
        
        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement('a');
        link.href = url;
        
        let fileName = 'bulk_invoices.pdf';
        const contentDisposition = response.headers['content-disposition'];
        if (contentDisposition) {
            const fileNameMatch = contentDisposition.match(/filename="?([^"]+)"?/);
            if (fileNameMatch && fileNameMatch.length === 2) {
                fileName = fileNameMatch[1];
            }
        }
        
        link.setAttribute('download', fileName);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
        
        clearSelection();
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Gagal', detail: 'Terjadi kesalahan saat mencetak PDF massal', life: 3000 });
    }
};

const reorganizeNumbers = (scope) => {
    confirmDialog.require({
        message: scope === 'all' 
            ? 'PERHATIAN: Anda akan mengatur ulang SEMUA nomor faktur. Ini dapat mengubah nomor faktur yang sudah dicetak/dibayar. Yakin?'
            : 'Faktur Draft, Menunggu Persetujuan, dan Belum Bayar akan diurutkan ulang untuk menutup gap nomor. Lanjutkan?',
        header: 'Konfirmasi Re-organisasi',
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: 'Ya, Lanjutkan',
        rejectLabel: 'Batal',
        acceptClass: scope === 'all' ? 'p-button-danger' : 'p-button-primary',
        accept: () => {
            router.post(route('admin.invoices.reorganize'), { scope: scope }, { preserveScroll: true });
        }
    });
};

const handlePaymentSuccess = () => {
    isPaymentModalOpen.value = false;
    clearSelection();
};
</script>

<template>
    <Head title="Faktur Penjualan (Invoices)" />

    <AuthenticatedLayout>
        <PageHeader title="Faktur Penjualan (Invoices)" subtitle="Pusat penagihan, manajemen piutang, dan pencatatan pendapatan perusahaan.">
            <div class="flex items-center gap-2">
                <div class="flex items-center bg-gray-100 dark:bg-gray-800 rounded-lg p-1">
                    <button @click="reorganizeNumbers('drafts_only')" class="px-3 py-2 text-xs font-bold text-gray-700 dark:text-gray-300 hover:bg-white dark:hover:bg-gray-700 rounded-md transition shadow-sm" title="Reorganize Draft/Unpaid">Re-organize (Draft)</button>
                    <button @click="reorganizeNumbers('all')" class="px-3 py-2 text-xs font-bold text-red-600 dark:text-red-400 hover:bg-white dark:hover:bg-gray-700 rounded-md transition shadow-sm" title="Reorganize Semua (Bahaya)">Re-organize (All)</button>
                </div>
                <Link :href="route('admin.invoices.create')">
                    <PrimaryButton :icon="Plus" label="Terbitkan Faktur" />
                </Link>
            </div>
        </PageHeader>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-lg p-5 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-green-50 dark:bg-green-900/20 text-green-600 flex items-center justify-center shrink-0"><Banknote :size="24" /></div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Pendapatan Lunas</p>
                    <p class="text-xl font-black text-gray-900 dark:text-white font-mono">{{ formatCurrency(stats.revenue_paid) }}</p>
                </div>
            </div>
            <div class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-lg p-5 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-amber-50 dark:bg-amber-900/20 text-amber-600 flex items-center justify-center shrink-0"><Receipt :size="24" /></div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Piutang Tertunda</p>
                    <p class="text-xl font-black text-gray-900 dark:text-white font-mono">{{ formatCurrency(stats.unpaid_amount) }}</p>
                    <p class="text-[10px] text-amber-600 font-bold mt-0.5">Terdapat {{ stats.unpaid_count }} Tagihan Aktif</p>
                </div>
            </div>
            <div class="bg-white dark:bg-gray-900 border border-red-200 dark:border-red-900/50 rounded-lg p-5 shadow-sm flex items-center gap-4 relative overflow-hidden">
                <div class="absolute right-0 top-0 w-16 h-16 bg-red-500/10 rounded-bl-full"></div>
                <div class="w-12 h-12 rounded-full bg-red-50 dark:bg-red-900/20 text-red-600 flex items-center justify-center shrink-0"><AlertCircle :size="24" /></div>
                <div>
                    <p class="text-[10px] font-bold text-red-500 uppercase tracking-widest">Jatuh Tempo (Overdue)</p>
                    <p class="text-2xl font-black text-red-600 font-mono">{{ stats.overdue_count }} <span class="text-sm font-bold text-red-400">Berkas</span></p>
                </div>
            </div>
            <div class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-lg p-5 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-blue-50 dark:bg-blue-900/20 text-blue-600 flex items-center justify-center shrink-0"><FileEdit :size="24" /></div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Draf Belum Posting</p>
                    <p class="text-2xl font-black text-gray-900 dark:text-white font-mono">{{ stats.draft_count }} <span class="text-sm font-bold text-gray-500">Berkas</span></p>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800" :class="{ 'mb-24': selectedInvoices.length > 0 }">
            
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-2xl">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <div class="text-xs text-gray-500 dark:text-gray-400 hidden sm:block">
                        <span v-if="activeTab === 'payments'">{{ bulkPayments?.total || 0 }} pembayaran ditemukan</span>
                        <span v-else-if="invoices?.total">{{ invoices?.total || 0 }} dokumen ditemukan</span>
                    </div>
                </div>
                <div class="border-t border-gray-200 dark:border-gray-700 -mx-4"></div>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari No. Faktur atau Klien..." class="w-full" />
                    <DateInput v-model="start_date" placeholder="Dari Tanggal" class="w-full" />
                    <DateInput v-model="end_date" placeholder="Sampai Tanggal" class="w-full" />
                    <SelectInput v-model="status" :options="filteredStatusOptions" :filter="false" class="w-full" :disabled="activeTab === 'draft' || activeTab === 'cancelled' || activeTab === 'payments'" />
                    <SelectInput v-model="sort" :options="sortOptions" :filter="false" class="w-full" />
                </div>
            </div>

            <ResponsiveTable :items="activeTab === 'payments' ? (bulkPayments?.data || []) : (invoices?.data || [])">
                <template #desktop>
                    <DataTable v-if="activeTab === 'payments'" :value="bulkPayments?.data || []" dataKey="bulk_invoice_payment_id" :paginator="false" hoverableRows>
                        <Column field="payment_number" header="Nomor Bukti & Tanggal">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5 text-left">
                                    <span class="font-bold font-mono tracking-wider text-slate-900 dark:text-white">{{ data.payment_number }}</span>
                                    <span class="text-xs text-gray-500">{{ formatDate(data.payment_date) }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column field="client.client_name" header="Klien">
                            <template #body="{ data }">
                                <span class="font-bold text-gray-900 dark:text-gray-100 flex text-left">{{ data.client?.client_name || 'N/A' }}</span>
                            </template>
                        </Column>
                        <Column field="payment_method.name" header="Metode">
                            <template #body="{ data }">
                                <span class="px-2 py-0.5 text-xs font-semibold rounded bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ data.payment_method?.name || 'Saldo Deposit' }}</span>
                            </template>
                        </Column>
                        <Column field="total_amount" header="Total Bayar" align="right">
                            <template #body="{ data }">
                                <span class="font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ formatCurrency(data.total_amount) }}</span>
                            </template>
                        </Column>
                        <Column header="Status" align="center">
                            <template #body="{ data }">
                                <span v-if="data.status === 'completed' || data.status === 'approved'" class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-green-50 text-green-600 border border-green-200">Berhasil</span>
                                <span v-else class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-600 border border-amber-200">Kliring</span>
                            </template>
                        </Column>
                        <Column header="Aksi" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <TableActionButton :icon="Eye" @click="openPaymentDetail(data.bulk_invoice_payment_id)" title="Detail" severity="info" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>

                    <DataTable v-else :value="invoices?.data || []" dataKey="invoice_id" :paginator="false" hoverableRows>
                        
                        <Column style="width: 3rem" alignFrozen="left" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-center">
                                    <input 
                                        type="checkbox" 
                                        :checked="isInvoiceSelected(data.invoice_id)" 
                                        @change="toggleSelection(data)"
                                        :disabled="!canBeSelected(data)"
                                        class="w-4 h-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer"
                                        title="Centang untuk Pembayaran Massal"
                                    >
                                </div>
                            </template>
                        </Column>

                        <Column field="invoice_number" header="Nomor Faktur & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1" :class="{ 'opacity-50': data.status === 'cancelled' }">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-black text-gray-900 dark:text-white font-mono tracking-wider text-sm">{{ data.invoice_number }}</span>
                                        
                                        <!-- Micro Badges for Document Attributes -->
                                        <span v-if="data.has_adjustment || (data.adjustments && data.adjustments.length > 0)" class="text-[9px] bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300 border border-purple-200 dark:border-purple-800 px-1.5 py-0.2 rounded font-extrabold uppercase tracking-wider whitespace-nowrap shadow-2xs" title="Faktur Memiliki Nota Penyesuaian (Adjustment)">ADJ</span>
                                        
                                        <span v-if="data.returns && data.returns.length > 0" class="text-[9px] bg-orange-50 text-orange-700 dark:bg-orange-900/30 dark:text-orange-300 border border-orange-200 dark:border-orange-800 px-1.5 py-0.2 rounded font-extrabold uppercase tracking-wider whitespace-nowrap shadow-2xs">RETUR</span>
                                    </div>
                                    <span class="text-[11px] text-gray-500">
                                        {{ formatDate(data.order_date) }} 
                                        <span v-if="data.status !== 'paid' && data.status !== 'cancelled' && data.status !== 'draft' && data.status !== 'pending_approval'" class="text-red-500 font-bold ml-1 border-l pl-1 border-gray-300">Tempo: {{ formatDate(data.due_date) }}</span>
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column field="client.client_name" header="Ditagihkan Kepada" sortable>
                            <template #body="{ data }">
                                <span class="font-bold text-gray-900 dark:text-white" :class="{ 'opacity-50': data.status === 'cancelled' }">{{ data.client?.client_name }}</span>
                            </template>
                        </Column>

                        <Column field="status" header="Status" align="center" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col items-center justify-center gap-1 py-0.5">
                                    <!-- Primary Payment Status Badge -->
                                    <span v-if="data.status === 'draft'" class="text-[10px] bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300 px-2.5 py-0.5 rounded-md font-bold uppercase tracking-wider border border-gray-300 dark:border-gray-700 whitespace-nowrap shadow-2xs">Draf</span>
                                    <span v-else-if="data.status === 'pending_approval'" class="text-[10px] bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300 px-2.5 py-0.5 rounded-md font-bold uppercase tracking-wider border border-blue-200 dark:border-blue-800 whitespace-nowrap shadow-2xs">Menunggu Approval</span>
                                    <span v-else-if="data.status === 'paid'" class="text-[10px] bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300 px-2.5 py-0.5 rounded-md font-bold uppercase tracking-wider border border-emerald-200 dark:border-emerald-800 inline-flex items-center gap-1 whitespace-nowrap shadow-2xs"><CheckCircle2 :size="12"/> Lunas</span>
                                    <span v-else-if="data.status === 'unpaid'" class="text-[10px] bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-300 px-2.5 py-0.5 rounded-md font-bold uppercase tracking-wider border border-red-200 dark:border-red-800 whitespace-nowrap shadow-2xs">Belum Bayar</span>
                                    <span v-else-if="data.status === 'partially_paid'" class="text-[10px] bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300 px-2.5 py-0.5 rounded-md font-bold uppercase tracking-wider border border-amber-200 dark:border-amber-800 whitespace-nowrap shadow-2xs">Cicilan</span>
                                    <span v-else-if="data.status === 'overdue'" class="text-[10px] bg-red-600 text-white px-2.5 py-0.5 rounded-md font-bold uppercase tracking-wider shadow-xs animate-pulse whitespace-nowrap">Jatuh Tempo</span>
                                    <span v-else class="text-[10px] bg-gray-800 text-gray-300 px-2.5 py-0.5 rounded-md font-bold uppercase tracking-wider line-through whitespace-nowrap shadow-2xs">Batal</span>
                                    
                                    <!-- Secondary Delivery Status Badge -->
                                    <span v-if="data.status !== 'draft' && data.status !== 'pending_approval' && data.status !== 'cancelled' && data.delivery_status" class="text-[10px] bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 px-2.5 py-0.5 rounded-md font-bold uppercase tracking-wider whitespace-nowrap shadow-2xs">{{ data.delivery_status }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="total_amount" header="Total Tagihan" align="right" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col items-end">
                                    <span class="font-black text-gray-900 dark:text-white text-base font-mono" :class="{ 'opacity-50': data.status === 'cancelled' }">
                                        {{ formatCurrency(data.final_total_amount ?? data.total_amount) }}
                                    </span>
                                    <span v-if="data.final_total_amount !== undefined && Math.abs((data.final_total_amount ?? 0) - data.total_amount) > 0.01" class="text-[10px] text-gray-400 font-mono line-through" title="Total Asli Sebelum Adjustment/Retur">
                                        {{ formatCurrency(data.total_amount) }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column field="amount_paid" header="Sisa Tagihan" align="right" sortable>
                            <template #body="{ data }">
                                <span v-if="['draft', 'pending_approval', 'cancelled', 'paid'].includes(data.status)" class="text-gray-400 font-bold">-</span>
                                <span v-else class="font-bold font-mono text-red-600 dark:text-red-400">
                                    {{ formatCurrency(Math.max(0, data.real_remaining_balance ?? data.remaining_balance ?? 0)) }}
                                </span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2 gap-1.5">
                                    <TableActionButton :icon="Eye" :href="route('admin.invoices.show', data.invoice_id)" title="Buka Detail Faktur" severity="info" />
                                    <TableActionButton v-if="data.status === 'draft' || data.status === 'pending_approval'" :icon="FileEdit" :href="route('admin.invoices.edit', data.invoice_id)" title="Edit Draf" severity="secondary" />
                                    <template v-if="!['draft', 'pending_approval', 'cancelled'].includes(data.status)">
                                        <TableActionButton :icon="Printer" @click="openPdf(route('admin.invoices.pdf', data.invoice_id))" title="Print Invoice" severity="secondary" />
                                        <TableActionButton :icon="Truck" @click="openPdf(route('admin.invoices.surat-jalan', data.invoice_id))" title="Print Surat Jalan" severity="secondary" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <!-- Mobile View for Payments -->
                    <div v-if="activeTab === 'payments'" class="p-4 flex flex-col gap-3">
                        <div class="flex items-start justify-between gap-2 text-left">
                            <div>
                                <p class="font-bold font-mono text-sm tracking-wider text-slate-900 dark:text-white">{{ item.payment_number }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">{{ formatDate(item.payment_date) }} · {{ item.client?.client_name }}</p>
                            </div>
                            <span v-if="item.status === 'completed' || item.status === 'approved'" class="text-[9px] bg-green-50 text-green-600 border border-green-200 px-1.5 py-0.5 rounded font-bold uppercase">Berhasil</span>
                            <span v-else class="text-[9px] bg-amber-50 text-amber-600 border border-amber-200 px-1.5 py-0.5 rounded font-bold uppercase">Kliring</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-base font-black text-emerald-600 dark:text-emerald-400 font-mono">{{ formatCurrency(item.total_amount) }}</span>
                            <TableActionButton :icon="Eye" @click="openPaymentDetail(item.bulk_invoice_payment_id)" title="Detail" severity="info" />
                        </div>
                    </div>

                    <!-- Mobile View for Invoices -->
                    <div v-else class="p-4 flex flex-col gap-3 relative" :class="{ 'opacity-60': item.status === 'cancelled' }">
                        <div v-if="canBeSelected(item)" class="absolute top-4 right-4 z-10">
                            <input type="checkbox" :checked="isInvoiceSelected(item.invoice_id)" @change="toggleSelection(item)" class="w-5 h-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 shadow-sm">
                        </div>

                        <div class="flex justify-between items-start pr-8">
                            <div class="flex flex-col">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-bold font-mono text-gray-900">{{ item.invoice_number }}</span>
                                    <span v-if="item.has_adjustment || (item.adjustments && item.adjustments.length > 0)" class="text-[8px] font-extrabold uppercase px-1.5 py-0.2 rounded bg-purple-50 text-purple-700 border border-purple-200 dark:bg-purple-900/30 dark:text-purple-300">
                                        ADJ
                                    </span>
                                    <span v-if="item.returns && item.returns.length > 0" class="text-[8px] font-extrabold uppercase px-1.5 py-0.2 rounded bg-orange-50 text-orange-700 border border-orange-200">
                                        RETUR
                                    </span>
                                </div>
                                <span class="text-xs text-gray-500 mt-0.5">{{ item.client?.client_name }}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[9px] font-bold uppercase px-2 py-0.5 rounded" :class="item.status === 'paid' ? 'bg-green-50 text-green-700 border border-green-200' : (['draft', 'pending_approval'].includes(item.status) ? 'bg-gray-100 text-gray-600 border border-gray-200' : 'bg-red-50 text-red-700 border border-red-200')">
                                {{ item.status.replace('_', ' ') }}
                            </span>
                            <span v-if="!['draft', 'pending_approval', 'cancelled'].includes(item.status) && item.delivery_status" class="text-[8px] font-bold uppercase px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">
                                {{ item.delivery_status }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center pt-2 border-t border-gray-100 dark:border-gray-800">
                            <div class="flex flex-col">
                                <span class="text-xs text-gray-400 font-mono">{{ formatDate(item.order_date) }}</span>
                                <span class="font-black text-gray-900 dark:text-white font-mono">{{ formatCurrency(item.final_total_amount ?? item.total_amount) }}</span>
                                <span v-if="item.final_total_amount !== undefined && Math.abs((item.final_total_amount ?? 0) - item.total_amount) > 0.01" class="text-[10px] text-gray-400 font-mono line-through">
                                    {{ formatCurrency(item.total_amount) }}
                                </span>
                            </div>
                            <div class="flex items-center justify-end gap-1.5">
                                <TableActionButton :icon="Eye" :href="route('admin.invoices.show', item.invoice_id)" title="Detail" severity="info" />
                            </div>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator 
                :totalRecords="activeTab === 'payments' ? (bulkPayments?.total || 0) : (invoices?.total || 0)" 
                :rows="activeTab === 'payments' ? (bulkPayments?.per_page || 15) : (invoices?.per_page || 15)" 
                :first="activeTab === 'payments' ? ((bulkPayments?.current_page || 1) - 1) * (bulkPayments?.per_page || 15) : ((invoices?.current_page || 1) - 1) * (invoices?.per_page || 15)" 
                @page="(e) => router.get(route('admin.invoices.index', { ...route().params, page: e.page + 1, per_page: e.rows }), {}, { preserveState: true, preserveScroll: true })" 
            />
        </div>

        <BulkSelectionBar 
            :show="selectedInvoices.length > 0"
            :itemCount="selectedInvoices.length"
            itemLabel="Faktur Terpilih"
            :totalAmount="totalSelectedAmount"
            :submitIcon="Banknote"
            @submit="openBulkModal"
            @clear="clearSelection"
        >
            <template #actions>
                <button 
                    @click="submitBulkPrint" 
                    type="button"
                    class="text-xs font-bold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-900/30 dark:text-indigo-300 dark:hover:bg-indigo-800 uppercase px-4 py-2.5 transition-colors rounded-lg flex items-center gap-2 border border-indigo-200 dark:border-indigo-800 mr-2"
                >
                    <Printer :size="16" /> Cetak PDF Massal
                </button>
            </template>
        </BulkSelectionBar>

        <PaymentModal 
            v-model:show="isPaymentModalOpen" 
            :selectedInvoices="selectedInvoices"
            :clientId="selectedClientId"
            :clientBalance="selectedClientBalance"
            :paymentMethods="paymentMethods"
            :companyBankAccounts="companyBankAccounts"
            :isBulkMode="selectedInvoices.length > 1"
            @success="handlePaymentSuccess"
        />

        <PaymentDetailModal 
            v-model:show="isDetailModalOpen"
            :bulkPaymentId="selectedBulkPaymentId"
            @deleted="clearSelection"
        />

    </AuthenticatedLayout>
</template>

