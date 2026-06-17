<script setup>
import { ref, watch, computed } from 'vue';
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
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import Column from 'primevue/column';

import PaymentModal from './Partials/PaymentModal.vue';
import PaymentDetailModal from './Partials/PaymentDetailModal.vue';

import { 
    ShoppingCart, Search, Plus, Eye, FileText, Banknote, Edit, Printer,
    XCircle, CheckCircle2, Inbox, Clock, AlertCircle, History, Receipt,
    CheckSquare
} from 'lucide-vue-next';
import { usePermissions } from '@/Admin/Composables/usePermissions';

const props = defineProps({
    purchaseOrders: Object,
    bulkPayments: Object,
    suppliers: Array,
    filters: Object,
    paymentMethods: Array,
    companyBankAccounts: Array,
    stats: Object
});

const { hasPermission } = usePermissions();

const confirm = useConfirm();

const search = ref(props.filters.search || '');
const paymentStatus = ref(props.filters.payment_status || null);
const activeTab = ref(props.filters.tab || 'all');
const start_date = ref(props.filters.start_date ? new Date(props.filters.start_date) : null);
const end_date = ref(props.filters.end_date ? new Date(props.filters.end_date) : null);
const sort = ref(props.filters.sort || 'terbaru');

const sortOptions = [
    { label: 'Tanggal: Terbaru', value: 'terbaru' },
    { label: 'Tanggal: Terlama', value: 'terlama' },
    { label: 'Supplier: A - Z', value: 'supplier_az' },
    { label: 'Supplier: Z - A', value: 'supplier_za' },
];

const parseDate = (dObj) => {
    if (!dObj) return null;
    const d = new Date(dObj);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

const tabOptions = computed(() => {
    const options = [
        { label: 'Semua PO', value: 'all', icon: Inbox },
        { label: 'Terbit', value: 'active', icon: CheckCircle2 },
        { label: 'Draft', value: 'draft', icon: Clock },
        { label: 'Dibatalkan', value: 'cancelled', icon: XCircle },
    ];
    if (hasPermission('view-bulk-payments')) {
        options.push({ label: 'Riwayat Pembayaran', value: 'payments', icon: History });
    }
    return options;
});

const selectedPOs = ref([]);
const isPaymentModalOpen = ref(false);
const isDetailModalOpen = ref(false);
const selectedBulkPaymentId = ref(null);

const openPaymentDetail = (id) => {
    selectedBulkPaymentId.value = id;
    isDetailModalOpen.value = true;
};

watch([activeTab, paymentStatus], () => { selectedPOs.value = []; });

watch([search, activeTab, paymentStatus, start_date, end_date, sort], throttle(([newSearch, newTab, newPayment, sd, ed, srt]) => {
    const params = { 
        search: newSearch, 
        tab: newTab,
        start_date: parseDate(sd),
        end_date: parseDate(ed),
        sort: srt
    };
    if (newTab !== 'payments') {
        params.payment_status = newPayment;
    }
    router.get(route('admin.purchase-orders.index'), params, { preserveState: true, replace: true });
}, 300));

const onPageChange = (event) => {
    const params = { 
        page: event.page + 1, 
        per_page: event.rows, 
        search: search.value, 
        tab: activeTab.value,
        start_date: parseDate(start_date.value),
        end_date: parseDate(end_date.value),
        sort: sort.value
    };
    if (activeTab.value !== 'payments') {
        params.payment_status = paymentStatus.value;
    }
    router.get(route('admin.purchase-orders.index'), params, { preserveState: true, preserveScroll: true });
};

const cancelOrder = (poId) => {
    confirm.require({
        message: 'Batalkan Purchase Order ini? Sistem akan memeriksa dan melakukan reversal jika diperlukan.',
        header: 'Konfirmasi Pembatalan',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.post(route('admin.purchase-orders.cancel', poId))
    });
};

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const paymentOptions = [
    { label: 'Semua Status Bayar', value: null },
    { label: 'Belum Dibayar', value: 'unpaid' },
    { label: 'Dibayar Sebagian', value: 'partially_paid' },
    { label: 'Lunas', value: 'paid' },
];

// FIX: PrimeVue Native Selectable Logic (Hanya boleh jika Completed & Belum Lunas)
const isRowSelectable = (event) => {
    return event.data.status === 'completed' && event.data.payment_status !== 'paid';
};

const totalSelectedAmount = computed(() => {
    return selectedPOs.value.reduce((sum, po) => {
        const sisa = po.sisa_tagihan !== undefined ? po.sisa_tagihan : Math.max(0, po.grand_total - po.amount_paid);
        return sum + sisa;
    }, 0);
});

const canPayBulk = computed(() => {
    if (selectedPOs.value.length === 0) return false;
    const firstSupplierId = selectedPOs.value[0].supplier_id;
    return selectedPOs.value.every(po => 
        po.supplier_id === firstSupplierId && 
        po.status === 'completed' && 
        po.payment_status !== 'paid'
    );
});

const bulkPaymentError = computed(() => {
    if (selectedPOs.value.length === 0) return null;
    const suppliers = [...new Set(selectedPOs.value.map(po => po.supplier_id))];
    if (suppliers.length > 1) return 'Pilih PO dari satu supplier yang sama.';
    return null;
});

const openBulkPayment = () => {
    if (!canPayBulk.value) return;
    isPaymentModalOpen.value = true;
};

const clearSelection = () => {
    selectedPOs.value = [];
};

const handlePaymentSuccess = () => {
    isPaymentModalOpen.value = false;
    clearSelection();
    router.reload();
};
</script>

<template>
    <Head title="Purchase Orders" />

    <AuthenticatedLayout>
        <PageHeader title="Purchase Order (PO)" subtitle="Kelola pesanan pembelian dan tagihan hutang.">
            <Link :href="route('admin.purchase-orders.create')">
                <PrimaryButton :icon="Plus" label="Buat PO Baru" />
            </Link>
        </PageHeader>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-5 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-green-50 dark:bg-green-900/20 text-green-600 flex items-center justify-center shrink-0">
                    <Banknote :size="24" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Pembelian Lunas</p>
                    <p class="text-xl font-black text-gray-900 dark:text-white font-mono">{{ formatCurrency(stats.purchase_paid) }}</p>
                </div>
            </div>
            <div class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-5 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-amber-50 dark:bg-amber-900/20 text-amber-600 flex items-center justify-center shrink-0">
                    <Receipt :size="24" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Hutang Dagang Aktif</p>
                    <p class="text-xl font-black text-gray-900 dark:text-white font-mono">{{ formatCurrency(stats.unpaid_amount) }}</p>
                    <p class="text-[10px] text-amber-600 font-bold mt-0.5">Terdapat {{ stats.unpaid_count }} PO Aktif</p>
                </div>
            </div>
            <div class="bg-white dark:bg-gray-900 border border-red-200 dark:border-red-900/50 rounded-2xl p-5 shadow-sm flex items-center gap-4 relative overflow-hidden">
                <div class="absolute right-0 top-0 w-16 h-16 bg-red-500/10 rounded-bl-full"></div>
                <div class="w-12 h-12 rounded-full bg-red-50 dark:bg-red-900/20 text-red-600 flex items-center justify-center shrink-0">
                    <AlertCircle :size="24" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-red-500 uppercase tracking-widest">Hutang Jatuh Tempo</p>
                    <p class="text-2xl font-black text-red-600 font-mono">{{ stats.overdue_count }} <span class="text-sm font-bold text-red-400">Berkas</span></p>
                </div>
            </div>
            <div class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-5 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-blue-50 dark:bg-blue-900/20 text-blue-600 flex items-center justify-center shrink-0">
                    <Clock :size="24" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Draft PO</p>
                    <p class="text-2xl font-black text-gray-900 dark:text-white font-mono">{{ stats.draft_count }} <span class="text-sm font-bold text-gray-500">Berkas</span></p>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800" :class="{ 'mb-24': selectedPOs.length > 0 }">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-2xl">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <div class="text-xs text-gray-500 dark:text-gray-400 hidden sm:block">
                        <span v-if="activeTab === 'payments'">{{ bulkPayments?.total || 0 }} pembayaran ditemukan</span>
                        <span v-else-if="purchaseOrders?.total">{{ purchaseOrders.total }} dokumen ditemukan</span>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4">
                    <TextInput v-model="search" :leftIcon="Search" :placeholder="activeTab === 'payments' ? 'Cari No. Bukti Kas, Ref, atau Supplier...' : 'Cari No. PO, Faktur Vendor, atau Supplier...'" class="w-full" />
                    <DateInput v-model="start_date" placeholder="Dari Tanggal" class="w-full" />
                    <DateInput v-model="end_date" placeholder="Sampai Tanggal" class="w-full" />
                    <SelectInput v-if="activeTab !== 'payments'" v-model="paymentStatus" :options="paymentOptions" :filter="false" class="w-full" />
                    <div v-else class="hidden md:block"></div>
                    <SelectInput v-model="sort" :options="sortOptions" :filter="false" class="w-full" />
                </div>
            </div>


            <ResponsiveTable :items="activeTab === 'payments' ? bulkPayments.data : purchaseOrders.data">
                <template #desktop>
                    <DataTable v-if="activeTab === 'payments'" :value="bulkPayments.data" dataKey="bulk_purchase_payment_id" :paginator="false" hoverableRows>
                        <Column field="payment_number" header="Nomor Bukti & Tanggal">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5 text-left">
                                    <span class="font-bold font-mono tracking-wider text-slate-900 dark:text-white">{{ data.payment_number }}</span>
                                    <span class="text-xs text-gray-500">{{ formatDate(data.payment_date) }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column field="supplier.supplier_name" header="Supplier">
                            <template #body="{ data }">
                                <span class="font-bold text-gray-900 dark:text-gray-100 flex text-left">{{ data.supplier?.supplier_name || 'N/A' }}</span>
                            </template>
                        </Column>
                        <Column field="payment_method.name" header="Metode">
                            <template #body="{ data }">
                                <span class="px-2 py-0.5 text-xs font-semibold rounded bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ data.payment_method?.name || 'N/A' }}</span>
                            </template>
                        </Column>
                        <Column field="total_amount" header="Total Bayar" align="right">
                            <template #body="{ data }">
                                <span class="font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ formatCurrency(data.total_amount) }}</span>
                            </template>
                        </Column>
                        <Column header="Status" align="center">
                            <template #body="{ data }">
                                <span v-if="data.status === 'completed'" class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-green-50 text-green-600 border border-green-200">Berhasil</span>
                                <span v-else class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-600 border border-amber-200">Kliring</span>
                            </template>
                        </Column>
                        <Column header="Aksi" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <TableActionButton :icon="Eye" @click="openPaymentDetail(data.bulk_purchase_payment_id)" title="Detail" severity="info" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>

                    <DataTable v-else v-model:selection="selectedPOs" :value="purchaseOrders.data" dataKey="po_id" :paginator="false" hoverableRows :isDataSelectable="isRowSelectable">
                        
                        <Column selectionMode="multiple" headerStyle="width: 3rem"></Column>

                        <Column field="po_number" header="Nomor PO & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1 text-left">
                                    <span class="font-bold font-mono tracking-wider" :class="data.status === 'draft' ? 'text-gray-400' : 'text-gray-900 dark:text-white'">{{ data.po_number }}</span>
                                    <span class="text-xs text-gray-500">{{ formatDate(data.order_date) }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="supplier.supplier_name" header="Supplier" sortable>
                            <template #body="{ data }"><span class="font-bold flex text-left" :class="data.status === 'draft' ? 'text-gray-400' : 'text-gray-900 dark:text-white'">{{ data.supplier?.supplier_name }}</span></template>
                        </Column>

                        <Column field="grand_total" header="Total Nilai" sortable align="right">
                            <template #body="{ data }"><span class="font-bold" :class="data.status === 'draft' ? 'text-gray-400' : 'text-gray-900 dark:text-white'">{{ formatCurrency(data.grand_total) }}</span></template>
                        </Column>

                        <Column header="Status" align="center">
                            <template #body="{ data }">
                                <span v-if="data.status === 'draft'" class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase bg-gray-100 text-gray-500 border border-gray-200 dark:bg-gray-800 dark:border-gray-700">Draft</span>
                                <span v-else-if="data.status === 'ordered'" class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase bg-blue-50 text-blue-600 border border-blue-200 dark:bg-blue-900/30 dark:border-blue-800">Dipesan</span>
                                <span v-else-if="data.status === 'completed'" class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase bg-green-50 text-green-600 border border-green-200 dark:bg-green-900/30 dark:border-green-800">Diterima</span>
                                <span v-else class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase bg-red-50 text-red-600 border border-red-200 dark:bg-red-900/30 dark:border-red-800">Batal</span>
                            </template>
                        </Column>

                        <Column header="Bayar" align="center">
                            <template #body="{ data }">
                                <span v-if="data.status === 'draft'" class="text-gray-400 text-xs">—</span>
                                <template v-else>
                                    <span v-if="data.payment_status === 'paid'" class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase bg-green-100 text-green-700">Lunas</span>
                                    <span v-else-if="data.payment_status === 'partially_paid'" class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase bg-yellow-100 text-yellow-700">Sebagian</span>
                                    <span v-else class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase bg-red-100 text-red-700">Belum</span>
                                </template>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 11rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <a :href="route('admin.purchase-orders.print', data.po_id)" target="_blank"><TableActionButton :icon="Printer" title="PDF" severity="secondary" /></a>
                                    <TableActionButton v-if="data.status === 'draft' || data.status === 'ordered'" :icon="Edit" :href="route('admin.purchase-orders.edit', data.po_id)" title="Edit" severity="secondary" />
                                    <TableActionButton :icon="Eye" :href="route('admin.purchase-orders.show', data.po_id)" title="Detail" severity="info" />
                                    <TableActionButton v-if="data.status !== 'cancelled'" :icon="XCircle" @click="cancelOrder(data.po_id)" title="Batal" severity="danger" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <!-- Mobile View for Payments -->
                    <div v-if="activeTab === 'payments'" class="p-4 flex flex-col gap-3">
                        <div class="flex items-start justify-between gap-2 text-left">
                            <div>
                                <p class="font-bold font-mono text-sm tracking-wider text-slate-900 dark:text-white">{{ data.payment_number }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">{{ formatDate(data.payment_date) }} · {{ data.supplier?.supplier_name }}</p>
                            </div>
                            <span v-if="data.status === 'completed'" class="text-[9px] bg-green-50 text-green-600 border border-green-200 px-1.5 py-0.5 rounded font-bold uppercase">Berhasil</span>
                            <span v-else class="text-[9px] bg-amber-50 text-amber-600 border border-amber-200 px-1.5 py-0.5 rounded font-bold uppercase">Kliring</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-base font-black text-emerald-600 dark:text-emerald-400 font-mono">{{ formatCurrency(data.total_amount) }}</span>
                            <TableActionButton :icon="Eye" @click="openPaymentDetail(data.bulk_purchase_payment_id)" title="Detail" severity="info" />
                        </div>
                    </div>

                    <!-- Mobile View for POs -->
                    <div v-else class="p-4 flex flex-col gap-3" :class="data.status === 'draft' ? 'opacity-60' : ''">
                        <div class="flex items-start justify-between gap-2 text-left">
                            <div>
                                <p class="font-bold font-mono text-sm tracking-wider" :class="data.status === 'draft' ? 'text-gray-400' : 'text-gray-900 dark:text-white'">{{ data.po_number }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">{{ formatDate(data.order_date) }} · {{ data.supplier?.supplier_name }}</p>
                            </div>
                            <div class="flex flex-col items-end gap-1.5 shrink-0">
                                <span v-if="data.status === 'draft'" class="text-[9px] bg-gray-100 text-gray-500 border border-gray-200 px-1.5 py-0.5 rounded font-bold uppercase">Draft</span>
                                <span v-else-if="data.status === 'ordered'" class="text-[9px] bg-blue-50 text-blue-600 border border-blue-200 px-1.5 py-0.5 rounded font-bold uppercase">Dipesan</span>
                                <span v-else-if="data.status === 'completed'" class="text-[9px] bg-green-50 text-green-600 border border-green-200 px-1.5 py-0.5 rounded font-bold uppercase">Diterima</span>
                                <span v-else class="text-[9px] bg-red-50 text-red-600 border border-red-200 px-1.5 py-0.5 rounded font-bold uppercase">Batal</span>
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-base font-black" :class="data.status === 'draft' ? 'text-gray-400' : 'text-gray-900 dark:text-white'">{{ formatCurrency(data.grand_total) }}</span>
                            <div class="flex items-center gap-1.5">
                                <a :href="route('admin.purchase-orders.print', data.po_id)" target="_blank"><TableActionButton :icon="Printer" severity="secondary" title="PDF" /></a>
                                <TableActionButton v-if="data.status === 'draft' || data.status === 'ordered'" :icon="Edit" :href="route('admin.purchase-orders.edit', data.po_id)" title="Edit" severity="secondary" />
                                <TableActionButton :icon="Eye" :href="route('admin.purchase-orders.show', data.po_id)" title="Detail" severity="info" />
                            </div>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator 
                :totalRecords="activeTab === 'payments' ? bulkPayments.total : purchaseOrders.total" 
                :rows="activeTab === 'payments' ? bulkPayments.per_page : purchaseOrders.per_page" 
                :first="activeTab === 'payments' ? (bulkPayments.current_page - 1) * bulkPayments.per_page : (purchaseOrders.current_page - 1) * purchaseOrders.per_page" 
                @page="onPageChange" 
            />
        </div>
        
        <transition 
            enter-active-class="transition ease-out duration-300 transform" 
            enter-from-class="translate-y-full opacity-0" 
            enter-to-class="translate-y-0 opacity-100" 
            leave-active-class="transition ease-in duration-200 transform" 
            leave-from-class="translate-y-0 opacity-100" 
            leave-to-class="translate-y-full opacity-0"
        >
            <div v-if="selectedPOs.length > 0" class="fixed bottom-0 left-0 lg:left-64 right-0 z-50 p-4 md:p-6 pointer-events-none">
                <div class="max-w-4xl mx-auto bg-slate-900 text-white rounded-2xl shadow-2xl p-4 md:p-5 flex flex-col md:flex-row items-center justify-between gap-4 pointer-events-auto border border-slate-700 relative overflow-hidden">
                    <div class="absolute right-0 top-0 w-32 h-32 bg-indigo-500/10 rounded-bl-full blur-2xl"></div>
                    <div class="flex items-center gap-4 relative z-10 w-full md:w-auto">
                        <div v-if="bulkPaymentError" class="w-12 h-12 rounded-full bg-rose-500/20 text-rose-400 flex items-center justify-center shrink-0 border border-rose-500/30">
                            <AlertCircle :size="24" />
                        </div>
                        <div v-else class="w-12 h-12 rounded-full bg-indigo-500/20 text-indigo-400 flex items-center justify-center shrink-0 border border-indigo-500/30">
                            <CheckSquare :size="24" />
                        </div>
                        <div class="text-left">
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-0.5">{{ selectedPOs.length }} PO Terpilih</p>
                            <p v-if="bulkPaymentError" class="text-sm font-semibold text-rose-400 leading-tight">{{ bulkPaymentError }}</p>
                            <p v-else class="text-xl font-black font-mono text-indigo-300 tracking-tight">{{ formatCurrency(totalSelectedAmount) }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 w-full md:w-auto relative z-10">
                        <button @click="clearSelection" class="text-xs font-bold text-slate-400 hover:text-white uppercase px-3 py-2 transition-colors">Batal</button>
                        <button @click="openBulkPayment" :disabled="!canPayBulk" class="flex-1 md:flex-none bg-indigo-600 hover:bg-indigo-500 disabled:bg-slate-700 disabled:text-slate-400 disabled:cursor-not-allowed text-white font-bold py-3 px-6 rounded-xl shadow-lg shadow-indigo-600/30 disabled:shadow-none flex items-center justify-center gap-2 transition-all hover:scale-105 active:scale-95 disabled:hover:scale-100">
                            <Banknote :size="18" /> Bayar Sekaligus
                        </button>
                    </div>
                </div>
            </div>
        </transition>

        <PaymentModal 
            v-if="selectedPOs.length > 0"
            v-model:show="isPaymentModalOpen" 
            :selectedPOs="selectedPOs"
            :supplierId="selectedPOs[0]?.supplier_id"
            :supplierBalance="selectedPOs[0]?.supplier?.balance || 0"
            :paymentMethods="paymentMethods"
            :companyBankAccounts="companyBankAccounts"
            @success="handlePaymentSuccess"
        />

        <PaymentDetailModal 
            v-model:show="isDetailModalOpen"
            :bulkPaymentId="selectedBulkPaymentId"
            @deleted="router.reload({ only: ['bulkPayments'] })"
        />
        
    </AuthenticatedLayout>
</template>
