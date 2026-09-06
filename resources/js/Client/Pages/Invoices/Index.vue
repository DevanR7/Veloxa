<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import Column from 'primevue/column';
import Pagination from '@/Components/UI/Pagination.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import { 
    FileText, Eye, CreditCard, RotateCcw,
    Clock, CheckCircle2, AlertCircle, XCircle, ShieldCheck
} from 'lucide-vue-next';
import BulkPaymentModal from './Partials/BulkPaymentModal.vue';

const props = defineProps({
    invoices: Object,
    uniqueOrderDates: Array,
    uniqueDueDates: Array,
    filters: Object,
    paymentMethods: { type: Array, default: () => [] },
    companyBankAccounts: { type: Array, default: () => [] },
    gatewayMethod: Object,
    availableBalance: { type: Number, default: 0 },
    pendingBalance: { type: Number, default: 0 },
    allowDepositUsage: { type: Boolean, default: true },
    clientId: [Number, String]
});

const search = ref(props.filters?.search || '');
const statusFilter = ref(props.filters?.status || '');
const selectedInvoices = ref([]);
const showBulkModal = ref(false);

const handleSearch = () => {
    router.get(route('client.invoices.index'), {
        search: search.value,
        status: statusFilter.value
    }, { preserveState: true, replace: true });
};

const resetFilters = () => {
    search.value = '';
    statusFilter.value = '';
    handleSearch();
};

watch(statusFilter, () => {
    handleSearch();
});

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', { year: 'numeric', month: 'short', day: 'numeric' });
};

const getStatusBadge = (status, dueDate) => {
    const isOverdue = dueDate && new Date(dueDate) < new Date() && status !== 'paid';
    if (isOverdue) {
        return { 
            label: 'Jatuh Tempo', 
            color: 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60',
            icon: AlertCircle
        };
    }
    switch (status) {
        case 'unpaid':
            return { 
                label: 'Belum Dibayar', 
                color: 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60',
                icon: Clock
            };
        case 'partially_paid':
            return { 
                label: 'Dibayar Sebagian', 
                color: 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60',
                icon: Clock
            };
        case 'paid':
            return { 
                label: 'Lunas', 
                color: 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60',
                icon: CheckCircle2
            };
        case 'pending_verification':
            return { 
                label: 'Verifikasi Pembayaran', 
                color: 'bg-purple-50 dark:bg-purple-950/40 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-800/60',
                icon: ShieldCheck
            };
        case 'cancelled':
            return { 
                label: 'Dibatalkan', 
                color: 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700',
                icon: XCircle
            };
        default:
            return { 
                label: status, 
                color: 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700',
                icon: Clock
            };
    }
};

const tabOptions = [
    { label: 'Semua Status', value: '' },
    { label: 'Belum Dibayar', value: 'unpaid' },
    { label: 'Dibayar Sebagian', value: 'partially_paid' },
    { label: 'Lunas', value: 'paid' },
    { label: 'Verifikasi Pembayaran', value: 'pending_verification' }
];

const openBulkPaymentModal = () => {
    if (selectedInvoices.value.length === 0) {
        // Jika tidak ada yang dicentang secara manual, pilih semua yang belum lunas di halaman ini
        const unpaidInvoices = (props.invoices?.data || []).filter(i => ['unpaid', 'partially_paid'].includes(i.status));
        if (unpaidInvoices.length > 0) {
            selectedInvoices.value = [...unpaidInvoices];
        }
    }
    showBulkModal.value = true;
};

const handlePaymentSuccess = () => {
    selectedInvoices.value = [];
    router.reload({ preserveScroll: true });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Daftar Tagihan (Invoice)" />

        <!-- Header Utama Portal Client -->
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <FileText class="w-6 h-6 text-primary-600 dark:text-primary-400" />
                    Daftar Tagihan (Invoice)
                </h1>
                <p class="text-slate-500 dark:text-slate-400 text-sm mt-1">Kelola dan bayar tagihan faktur penjualan perusahaan Anda.</p>
            </div>
            
            <PrimaryButton 
                :label="selectedInvoices.length > 0 ? (selectedInvoices.length === 1 ? 'Bayar Tagihan Terpilih' : `Bayar Sekaligus (${selectedInvoices.length})`) : 'Bayar Sekaligus'" 
                :icon="CreditCard" 
                @click="openBulkPaymentModal"
            />
        </div>

        <!-- Toolbar Filter & Search Sesuai design.md (Hierarki Filter & TabSwitcher) -->
        <CardWrapper class="p-4 mb-6 space-y-4">
            <!-- Baris Atas: TabSwitcher (Filter Cakupan Status Global) -->
            <div class="pb-2">
                <TabSwitcher v-model="statusFilter" :options="tabOptions" />
            </div>

            <!-- Garis Pembatas Tipis (Divider Border) -->
            <div class="-mx-4 border-t border-slate-150 dark:border-slate-800"></div>

            <!-- Baris Bawah: Kotak Pencarian & Tombol Aksi -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                <div class="sm:col-span-2">
                    <TextInput 
                        v-model="search" 
                        placeholder="Cari Nomor Invoice..." 
                        leftIcon="search" 
                        @keyup.enter="handleSearch"
                    />
                </div>

                <div class="flex gap-2">
                    <PrimaryButton 
                        label="Cari"
                        @click="handleSearch"
                        class="flex-1"
                    />
                    <SecondaryButton 
                        label="Reset"
                        :icon="RotateCcw"
                        @click="resetFilters"
                        class="shrink-0"
                    />
                </div>
            </div>
        </CardWrapper>

        <!-- Main Invoices List Table Card (ResponsiveTable & DataTable) -->
        <CardWrapper class="overflow-hidden">
            <ResponsiveTable :items="invoices?.data || []">
                <!-- Desktop View: Menggunakan DataTable Project -->
                <template #desktop>
                    <DataTable :value="invoices?.data || []" v-model:selection="selectedInvoices" dataKey="invoice_id" :paginator="false" hoverableRows>
                        
                        <Column selectionMode="multiple" headerStyle="width: 3rem"></Column>

                        <Column field="invoice_number" header="No. Invoice">
                            <template #body="{ data }">
                                <Link 
                                    :href="route('client.invoices.show', data.invoice_id)"
                                    class="font-mono font-bold text-primary-600 hover:text-primary-700 dark:text-primary-400 dark:hover:text-primary-300 transition-colors"
                                >
                                    {{ data.invoice_number }}
                                </Link>
                            </template>
                        </Column>

                        <Column field="order_date" header="Tgl Order">
                            <template #body="{ data }">
                                <span class="text-slate-700 dark:text-slate-300">
                                    {{ formatDate(data.order_date) }}
                                </span>
                            </template>
                        </Column>

                        <Column field="due_date" header="Jatuh Tempo">
                            <template #body="{ data }">
                                <span class="text-slate-700 dark:text-slate-300">
                                    {{ formatDate(data.due_date) }}
                                </span>
                            </template>
                        </Column>

                        <Column field="status" header="Status" class="text-center" headerClass="justify-center">
                            <template #body="{ data }">
                                <span 
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold"
                                    :class="getStatusBadge(data.status, data.due_date).color"
                                >
                                    <component :is="getStatusBadge(data.status, data.due_date).icon" class="w-3.5 h-3.5" />
                                    {{ getStatusBadge(data.status, data.due_date).label }}
                                </span>
                            </template>
                        </Column>

                        <Column field="total_amount" header="Total Tagihan" class="text-right" headerClass="justify-end">
                            <template #body="{ data }">
                                <span class="font-mono font-bold text-slate-900 dark:text-white">
                                    {{ formatCurrency(data.total_amount) }}
                                </span>
                            </template>
                        </Column>

                        <Column field="remaining_balance" header="Sisa Tagihan" class="text-right" headerClass="justify-end">
                            <template #body="{ data }">
                                <span 
                                    class="font-mono font-bold"
                                    :class="data.remaining_balance > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400'"
                                >
                                    {{ formatCurrency(data.remaining_balance || (data.status === 'paid' ? 0 : data.total_amount)) }}
                                </span>
                            </template>
                        </Column>

                        <Column header="Aksi" class="text-center" headerClass="justify-center">
                            <template #body="{ data }">
                                <TableActionButton 
                                    :icon="Eye" 
                                    :href="route('client.invoices.show', data.invoice_id)"
                                    severity="info" 
                                    title="Detail & Bayar"
                                />
                            </template>
                        </Column>

                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 space-y-3 border-b border-slate-150 dark:border-slate-800 last:border-0 relative">
                        <!-- Checkbox Overlay for Mobile Selection -->
                        <div class="absolute top-4 right-4 z-10 flex flex-col items-end gap-2">
                            <span 
                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold shrink-0"
                                :class="getStatusBadge(item.status, item.due_date).color"
                            >
                                <component :is="getStatusBadge(item.status, item.due_date).icon" class="w-3 h-3" />
                                {{ getStatusBadge(item.status, item.due_date).label }}
                            </span>
                        </div>
                        
                        <div class="flex items-start gap-3 w-10/12">
                            <div class="pt-1">
                                <input 
                                    type="checkbox" 
                                    :value="item" 
                                    v-model="selectedInvoices"
                                    class="w-4 h-4 text-primary-600 border-gray-300 rounded focus:ring-primary-500 cursor-pointer"
                                />
                            </div>
                            <div>
                                <Link 
                                    :href="route('client.invoices.show', item.invoice_id)"
                                    class="font-mono font-bold text-primary-600 dark:text-primary-400 text-base"
                                >
                                    {{ item.invoice_number }}
                                </Link>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    Jatuh Tempo: {{ formatDate(item.due_date) }}
                                </p>
                            </div>
                        </div>

                        <div class="flex justify-between items-center text-xs pt-1 border-t border-slate-100 dark:border-slate-800/60">
                            <div class="flex flex-col">
                                <span class="text-slate-400">Total Tagihan</span>
                                <span class="font-mono font-semibold text-slate-800 dark:text-slate-200">
                                    {{ formatCurrency(item.total_amount) }}
                                </span>
                            </div>
                            <div class="flex flex-col text-right">
                                <span class="text-slate-400">Sisa Tagihan</span>
                                <span 
                                    class="font-mono font-bold"
                                    :class="item.remaining_balance > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400'"
                                >
                                    {{ formatCurrency(item.remaining_balance || (item.status === 'paid' ? 0 : item.total_amount)) }}
                                </span>
                            </div>
                        </div>

                        <div class="pt-1">
                            <Link 
                                :href="route('client.invoices.show', item.invoice_id)"
                                class="w-full flex items-center justify-center gap-1.5 py-2 px-3 bg-primary-50 dark:bg-primary-950/40 text-primary-700 dark:text-primary-300 rounded-md text-xs font-medium hover:bg-primary-100 transition-colors"
                            >
                                <Eye class="w-3.5 h-3.5" /> Detail & Bayar
                            </Link>
                        </div>
                    </div>
                </template>

                <!-- Empty State -->
                <template #empty>
                    <div class="text-center py-12 text-slate-400 dark:text-slate-500">
                        <FileText class="w-12 h-12 mx-auto mb-3 opacity-40" />
                        <p class="text-base font-semibold text-slate-700 dark:text-slate-300">Tidak ada tagihan faktur</p>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">Tidak ada data tagihan yang sesuai dengan kriteria filter Anda.</p>
                    </div>
                </template>
            </ResponsiveTable>

            <!-- Pagination -->
            <Pagination v-if="invoices" :meta="invoices" />
        </CardWrapper>

        <!-- Bulk Payment Modal Pop-up -->
        <BulkPaymentModal 
            v-model:show="showBulkModal"
            :selectedInvoices="selectedInvoices"
            :paymentMethods="paymentMethods"
            :companyBankAccounts="companyBankAccounts"
            :gatewayMethod="gatewayMethod"
            :availableBalance="availableBalance"
            :pendingBalance="pendingBalance"
            :allowDepositUsage="allowDepositUsage"
            @success="handlePaymentSuccess"
        />

    </AuthenticatedLayout>
</template>
