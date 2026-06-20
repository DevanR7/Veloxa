<script setup>
import { ref, watch, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import { useToast } from 'primevue/usetoast';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import Modal from '@/Components/UI/Modal.vue';
import Column from 'primevue/column';

import { 
    Search, Eye, CheckCircle2, XCircle, Inbox, History, 
    Calendar, User, CreditCard, Banknote, FileText, ZoomIn, X, Loader2
} from 'lucide-vue-next';

const props = defineProps({
    pendingPayments: Array,
    viewMode: String,
    companyBankAccounts: Array
});

const toast = useToast();

const search = ref('');
const typeFilter = ref(null);

const typeOptions = [
    { label: 'Semua Tipe', value: null },
    { label: 'Piutang (Single)', value: 'single_invoice' },
    { label: 'Piutang Massal (Bulk)', value: 'bulk_invoice' },
    { label: 'Hutang (Purchase)', value: 'purchase_order' }
];

const filteredPayments = computed(() => {
    let result = props.pendingPayments || [];
    
    if (search.value) {
        const query = search.value.toLowerCase();
        result = result.filter(p => 
            p.payment_number?.toLowerCase().includes(query) ||
            p.party_name?.toLowerCase().includes(query) ||
            p.reference_number?.toLowerCase().includes(query)
        );
    }
    
    if (typeFilter.value) {
        result = result.filter(p => p.type === typeFilter.value);
    }
    
    return result;
});

const tabOptions = [
    { label: 'Menunggu Verifikasi', value: 'pending', icon: Inbox },
    { label: 'Riwayat Verifikasi', value: 'history', icon: History }
];

const changeTab = (targetTab) => {
    router.get(route('admin.payment-clearance.index'), { view: targetTab }, { preserveScroll: true });
};

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => dateString ? new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-';

// Detail Modal State
const isDetailModalOpen = ref(false);
const selectedPayment = ref(null);
const bulkDetailData = ref(null);
const isBulkDetailLoading = ref(false);
const isZoomed = ref(false);

const openDetails = async (payment) => {
    selectedPayment.value = payment;
    isDetailModalOpen.value = true;
    
    if (payment.type === 'bulk_invoice') {
        isBulkDetailLoading.value = true;
        bulkDetailData.value = null;
        try {
            const response = await axios.get(route('admin.bulk-invoice-payments.details-api', payment.id));
            bulkDetailData.value = response.data;
        } catch (error) {
            console.error("Gagal mengambil detail bulk payment:", error);
            toast.add({ severity: 'error', summary: 'Gagal', detail: 'Gagal mengambil detail alokasi faktur.', life: 4000 });
        } finally {
            isBulkDetailLoading.value = false;
        }
    }
};

// Rejection Dialog State
const isRejectDialogOpen = ref(false);
const rejectReason = ref('');
const activeRejectPayment = ref(null);

const openRejectDialog = (payment) => {
    activeRejectPayment.value = payment;
    rejectReason.value = '';
    isRejectDialogOpen.value = true;
};

const submitRejection = () => {
    if (!rejectReason.value.trim()) {
        toast.add({ severity: 'warn', summary: 'Peringatan', detail: 'Alasan penolakan harus diisi.', life: 3000 });
        return;
    }
    
    let rejectRoute = '';
    if (activeRejectPayment.value.type === 'single_invoice') {
        rejectRoute = route('admin.payment-clearance.invoice-payments.reject', activeRejectPayment.value.id);
    } else if (activeRejectPayment.value.type === 'bulk_invoice') {
        rejectRoute = route('admin.payment-clearance.bulk-payments.reject', activeRejectPayment.value.id);
    } else if (activeRejectPayment.value.type === 'purchase_order') {
        rejectRoute = route('admin.payment-clearance.purchase.reject', activeRejectPayment.value.id);
    }
    
    router.post(rejectRoute, { reason: rejectReason.value }, {
        preserveScroll: true,
        onSuccess: () => {
            isRejectDialogOpen.value = false;
            isDetailModalOpen.value = false;
            toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Pembayaran berhasil ditolak.', life: 4000 });
        }
    });
};

// Approval Dialog State
const isApproveDialogOpen = ref(false);
const activeApprovePayment = ref(null);
const selectedBankId = ref(null);

const openApproveDialog = (payment) => {
    activeApprovePayment.value = payment;
    selectedBankId.value = null;
    isApproveDialogOpen.value = true;
};

const submitApproval = () => {
    let approveRoute = '';
    let data = {};
    
    if (activeApprovePayment.value.type === 'single_invoice') {
        approveRoute = route('admin.payment-clearance.invoice-payments.approve', activeApprovePayment.value.id);
    } else if (activeApprovePayment.value.type === 'bulk_invoice') {
        if (!selectedBankId.value) {
            toast.add({ severity: 'warn', summary: 'Peringatan', detail: 'Akun Kas/Bank wajib dipilih.', life: 3000 });
            return;
        }
        approveRoute = route('admin.payment-clearance.bulk-payments.approve', activeApprovePayment.value.id);
        data = { company_bank_account_id: selectedBankId.value };
    } else if (activeApprovePayment.value.type === 'purchase_order') {
        approveRoute = route('admin.payment-clearance.purchase.approve', activeApprovePayment.value.id);
    }
    
    router.post(approveRoute, data, {
        preserveScroll: true,
        onSuccess: () => {
            isApproveDialogOpen.value = false;
            isDetailModalOpen.value = false;
            toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Pembayaran berhasil disetujui.', life: 4000 });
        }
    });
};
</script>

<template>
    <Head title="Verifikasi Pembayaran" />

    <AuthenticatedLayout>
        <PageHeader title="Verifikasi & Kliring Pembayaran" subtitle="Validasi transfer masuk, pembayaran massal klien, dan persetujuan pengeluaran hutang po." />

        <div class="mb-5">
            <TabSwitcher :modelValue="viewMode" @update:modelValue="changeTab" :options="tabOptions" />
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
            <!-- FILTERS BAR -->
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 grid grid-cols-1 md:grid-cols-3 gap-4 rounded-t-2xl">
                <TextInput v-model="search" :leftIcon="Search" placeholder="Cari No. Bukti, Pelanggan, atau Ref..." />
                <SelectInput v-model="typeFilter" :options="typeOptions" :filter="false" placeholder="Filter Jenis Transaksi" />
                <div class="text-right flex items-center justify-end text-xs text-gray-500 pr-2">
                    Total: {{ filteredPayments.length }} transaksi pending
                </div>
            </div>

            <ResponsiveTable :items="filteredPayments">
                <template #desktop>
                    <DataTable :value="filteredPayments" dataKey="id" :paginator="true" :rows="15" hoverableRows>
                        <Column field="payment_number" header="Nomor Bukti & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5 text-left">
                                    <span class="font-black text-gray-900 dark:text-white font-mono tracking-wider">{{ data.payment_number }}</span>
                                    <span class="text-xs text-gray-500">{{ formatDate(data.date) }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="type_label" header="Jenis" sortable>
                            <template #body="{ data }">
                                <span class="px-2 py-0.5 text-xs font-semibold rounded" :class="{
                                    'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400': data.type === 'single_invoice',
                                    'bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400': data.type === 'bulk_invoice',
                                    'bg-orange-50 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400': data.type === 'purchase_order'
                                }">
                                    {{ data.type_label }}
                                </span>
                            </template>
                        </Column>

                        <Column field="party_name" header="Pelanggan / Supplier" sortable>
                            <template #body="{ data }">
                                <span class="font-bold text-gray-900 dark:text-white flex text-left">{{ data.party_name }}</span>
                            </template>
                        </Column>

                        <Column field="payment_method" header="Metode & Bank">
                            <template #body="{ data }">
                                <div class="flex flex-col text-left text-xs gap-0.5">
                                    <span class="font-semibold text-gray-800 dark:text-gray-200">{{ data.payment_method }}</span>
                                    <span class="text-gray-500 truncate max-w-[12rem]">{{ data.company_bank_account }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="amount" header="Total Jumlah" align="right" sortable>
                            <template #body="{ data }">
                                <span class="font-black text-emerald-600 dark:text-emerald-400 font-mono text-base">{{ formatCurrency(data.amount) }}</span>
                            </template>
                        </Column>

                        <Column header="Status" align="center">
                            <template #body="{ data }">
                                <span v-if="data.status === 'completed' || data.status === 'approved'" class="text-[9px] bg-green-50 text-green-600 border border-green-200 px-2 py-0.5 rounded font-bold uppercase tracking-wider">Berhasil</span>
                                <span v-else-if="data.status === 'failed' || data.status === 'rejected'" class="text-[9px] bg-red-50 text-red-600 border border-red-200 px-2 py-0.5 rounded font-bold uppercase tracking-wider">Ditolak</span>
                                <span v-else class="inline-flex items-center gap-1 text-[9px] bg-amber-50 text-amber-600 border border-amber-200 px-2 py-0.5 rounded font-bold uppercase tracking-wider dark:bg-amber-900/30">
                                    <span class="w-1.5 h-1.5 bg-amber-500 rounded-full animate-pulse"></span> Verifikasi
                                </span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <TableActionButton :icon="Eye" @click="openDetails(data)" title="Rincian" severity="info" />
                                    <template v-if="viewMode === 'pending'">
                                        <TableActionButton :icon="CheckCircle2" @click="openApproveDialog(data)" title="Setujui" severity="success" />
                                        <TableActionButton :icon="XCircle" @click="openRejectDialog(data)" title="Tolak" severity="danger" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start gap-2 text-left">
                            <div>
                                <p class="font-bold font-mono text-sm tracking-wider text-slate-900 dark:text-white">{{ item.payment_number }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">{{ formatDate(item.date) }} · {{ item.party_name }}</p>
                            </div>
                            <span class="px-2 py-0.5 text-[9px] font-bold uppercase rounded" :class="{
                                'bg-indigo-50 text-indigo-700': item.type === 'single_invoice',
                                'bg-purple-50 text-purple-700': item.type === 'bulk_invoice',
                                'bg-orange-50 text-orange-700': item.type === 'purchase_order'
                            }">
                                {{ item.type_label }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between border-t border-gray-100 dark:border-gray-800 pt-2">
                            <span class="text-base font-black text-emerald-600 dark:text-emerald-400 font-mono">{{ formatCurrency(item.amount) }}</span>
                            <div class="flex items-center gap-1.5">
                                <TableActionButton :icon="Eye" @click="openDetails(item)" title="Rincian" severity="info" />
                                <template v-if="viewMode === 'pending'">
                                    <TableActionButton :icon="CheckCircle2" @click="openApproveDialog(item)" title="Setujui" severity="success" />
                                    <TableActionButton :icon="XCircle" @click="openRejectDialog(item)" title="Tolak" severity="danger" />
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>
        </div>

        <!-- DETAIL MODAL -->
        <Modal :show="isDetailModalOpen" header="Detail Rincian Pembayaran" maxWidth="42rem" @close="isDetailModalOpen = false">
            <div v-if="selectedPayment" class="p-6 space-y-6 text-left">
                <!-- Header Summary Card -->
                <div class="bg-slate-950 text-white rounded-2xl p-5 shadow-lg relative overflow-hidden flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border border-slate-800">
                    <div class="absolute inset-0 bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 z-0"></div>
                    <div class="relative z-10 flex flex-col">
                        <span class="text-xs text-slate-400 font-mono tracking-wider uppercase">Nomor Bukti Transaksi</span>
                        <span class="text-xl font-black tracking-tight mt-0.5">{{ selectedPayment.payment_number }}</span>
                    </div>
                    <div class="relative z-10 flex flex-col items-start sm:items-end">
                        <span class="text-xs text-slate-400 font-mono tracking-wider uppercase">Total Nilai Bayar</span>
                        <span class="text-2xl font-black text-amber-400 tracking-tight mt-0.5">{{ formatCurrency(selectedPayment.amount) }}</span>
                    </div>
                </div>

                <!-- Detail Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Data Transaksi -->
                    <div class="border border-gray-150 dark:border-gray-800 rounded-xl p-4 space-y-3 bg-gray-50/50 dark:bg-gray-800/10">
                        <h4 class="text-xs font-bold uppercase tracking-widest text-gray-400 dark:text-gray-500 flex items-center gap-2">
                            <FileText :size="14" /> Informasi Transaksi
                        </h4>
                        <div class="space-y-2 text-sm">
                            <div class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                                <Calendar :size="16" class="text-gray-400" />
                                <span>{{ formatDate(selectedPayment.date) }}</span>
                            </div>
                            <div class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                                <User :size="16" class="text-gray-400" />
                                <span>Klien/Relasi: <strong class="font-semibold text-gray-800 dark:text-gray-200">{{ selectedPayment.party_name }}</strong></span>
                            </div>
                            <div class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                                <FileText :size="16" class="text-gray-400" />
                                <span v-if="selectedPayment.type === 'single_invoice'">No. Invoice: <strong class="font-mono text-indigo-600 dark:text-indigo-400">{{ selectedPayment.details?.invoice_number }}</strong></span>
                                <span v-else-if="selectedPayment.type === 'purchase_order'">No. PO: <strong class="font-mono text-orange-600 dark:text-orange-400">{{ selectedPayment.details?.po_number }}</strong></span>
                                <span v-else>Alokasi Massal</span>
                            </div>
                        </div>
                    </div>

                    <!-- Metode & Akun -->
                    <div class="border border-gray-150 dark:border-gray-800 rounded-xl p-4 space-y-3 bg-gray-50/50 dark:bg-gray-800/10">
                        <h4 class="text-xs font-bold uppercase tracking-widest text-gray-400 dark:text-gray-500 flex items-center gap-2">
                            <CreditCard :size="14" /> Metode & Rekening
                        </h4>
                        <div class="space-y-2 text-sm">
                            <div class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                                <Banknote :size="16" class="text-gray-400" />
                                <span>Metode: <strong class="font-semibold text-gray-800 dark:text-gray-200">{{ selectedPayment.payment_method }}</strong></span>
                            </div>
                            <div v-if="selectedPayment.reference_number || bulkDetailData?.reference_number" class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                                <FileText :size="16" class="text-gray-400" />
                                <span>No. Referensi: <strong class="font-semibold text-gray-800 dark:text-gray-200 font-mono">{{ selectedPayment.reference_number || bulkDetailData?.reference_number }}</strong></span>
                            </div>
                            <div class="flex flex-col gap-0.5 text-gray-600 dark:text-gray-400">
                                <span class="text-xs text-gray-400 uppercase tracking-wider font-mono">Kas/Bank Penerima</span>
                                <span class="font-semibold text-gray-800 dark:text-gray-200 leading-tight">
                                    {{ selectedPayment.company_bank_account }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Alokasi Pembayaran Faktur (Khusus Bulk) -->
                <div v-if="selectedPayment.type === 'bulk_invoice'" class="space-y-2.5">
                    <h4 class="text-xs font-bold uppercase tracking-widest text-gray-400 dark:text-gray-500 flex items-center gap-2">
                        <FileText :size="14" /> Alokasi Pembayaran Faktur
                    </h4>
                    
                    <div v-if="isBulkDetailLoading" class="py-10 flex flex-col items-center justify-center gap-2 border border-dashed rounded-xl dark:border-gray-800">
                        <Loader2 class="w-8 h-8 text-indigo-600 animate-spin" />
                        <span class="text-xs text-gray-500">Mengambil alokasi faktur...</span>
                    </div>

                    <div v-else-if="bulkDetailData" class="border border-gray-150 dark:border-gray-800 rounded-xl overflow-hidden shadow-sm">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-500 dark:text-gray-400 font-semibold border-b border-gray-150 dark:border-gray-800">
                                <tr>
                                    <th class="py-2.5 px-4 text-left">Nomor Faktur</th>
                                    <th class="py-2.5 px-4 text-right">Jumlah Alokasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-150 dark:divide-gray-800/50">
                                <tr v-for="item in bulkDetailData.payments" :key="item.payment_id" class="text-gray-700 dark:text-gray-300">
                                    <td class="py-3 px-4 font-mono font-bold text-gray-900 dark:text-gray-100">
                                        {{ item.invoice?.invoice_number || 'N/A' }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-semibold font-mono text-indigo-600 dark:text-indigo-400">
                                        {{ formatCurrency(item.amount) }}
                                    </td>
                                </tr>
                                <tr v-if="bulkDetailData.details?.credit_amount_to_use > 0" class="text-gray-600 dark:text-gray-400 bg-orange-50/20">
                                    <td class="py-2.5 px-4 font-medium italic">Potong dari Deposit Klien</td>
                                    <td class="py-2.5 px-4 text-right font-mono text-orange-600">-{{ formatCurrency(bulkDetailData.details.credit_amount_to_use) }}</td>
                                </tr>
                                <tr v-if="(bulkDetailData.total_amount - bulkDetailData.details?.cash_amount_allocated) > 0" class="text-gray-600 dark:text-gray-400 bg-amber-50/20">
                                    <td class="py-2.5 px-4 font-medium italic">Disimpan ke Deposit (Kelebihan)</td>
                                    <td class="py-2.5 px-4 text-right font-mono text-amber-600">+{{ formatCurrency(bulkDetailData.total_amount - bulkDetailData.details.cash_amount_allocated) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Notes / Keterangan -->
                <div v-if="selectedPayment.notes" class="bg-gray-50 dark:bg-gray-800/40 p-4 rounded-xl border border-gray-150 dark:border-gray-800 text-sm">
                    <span class="text-xs uppercase font-bold tracking-widest text-gray-400 dark:text-gray-500 block mb-1">Catatan User</span>
                    <p class="text-gray-700 dark:text-gray-300 leading-relaxed">{{ selectedPayment.notes }}</p>
                </div>

                <!-- Bukti Pembayaran -->
                <div v-if="selectedPayment.proof_of_payment_url || bulkDetailData?.proof_of_payment_url" class="space-y-2">
                    <span class="text-xs uppercase font-bold tracking-widest text-gray-400 dark:text-gray-500 block">Bukti Transfer</span>
                    <div class="relative group cursor-pointer border border-gray-150 dark:border-gray-800 rounded-2xl overflow-hidden bg-gray-50 dark:bg-gray-800/50 flex items-center justify-center p-2 max-h-48" @click="isZoomed = true">
                        <img :src="selectedPayment.proof_of_payment_url || bulkDetailData?.proof_of_payment_url" class="h-44 max-w-full rounded-lg object-contain transition-transform duration-300 group-hover:scale-105" alt="Bukti Transfer">
                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white gap-2 font-bold text-sm rounded-2xl">
                            <ZoomIn :size="20" /> Zoom Bukti
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="pt-4 border-t border-gray-150 dark:border-gray-800 flex justify-end gap-2">
                    <SecondaryButton label="Tutup" @click="isDetailModalOpen = false" />
                    <template v-if="viewMode === 'pending'">
                        <PrimaryButton label="Setujui" :icon="CheckCircle2" class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600" @click="openApproveDialog(selectedPayment)" />
                        <PrimaryButton label="Tolak" :icon="XCircle" severity="danger" @click="openRejectDialog(selectedPayment)" />
                    </template>
                </div>
            </div>
        </Modal>

        <!-- LIGHTBOX IMAGE ZOOM -->
        <div v-if="isZoomed && (selectedPayment?.proof_of_payment_url || bulkDetailData?.proof_of_payment_url)" class="fixed inset-0 z-[9999] bg-black/95 backdrop-blur-sm flex items-center justify-center p-4 animate-fade-in" @click="isZoomed = false">
            <button class="absolute top-4 right-4 bg-white/10 text-white rounded-full p-2.5 hover:bg-white/20 transition-colors focus:outline-none z-[10000]" @click.stop="isZoomed = false">
                <X :size="24" />
            </button>
            <img :src="selectedPayment?.proof_of_payment_url || bulkDetailData?.proof_of_payment_url" class="max-h-full max-w-full rounded-2xl object-contain shadow-2xl animate-scale-up" alt="Bukti Transfer Zoomed" @click.stop>
        </div>

        <!-- REJECT DIALOG -->
        <Modal :show="isRejectDialogOpen" header="Konfirmasi Penolakan Pembayaran" maxWidth="30rem" @close="isRejectDialogOpen = false">
            <div v-if="activeRejectPayment" class="p-6 space-y-4 text-left">
                <p class="text-sm text-gray-600 dark:text-gray-400">Silakan masukkan alasan menolak pembayaran bukti <strong class="font-mono">{{ activeRejectPayment.payment_number }}</strong>. Alasan ini akan tercatat dalam sistem.</p>
                
                <TextInput 
                    label="Alasan Penolakan *" 
                    v-model="rejectReason" 
                    placeholder="Contoh: Bukti transfer palsu, nominal tidak sesuai bank" 
                    required 
                />

                <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex justify-end gap-2">
                    <SecondaryButton label="Batal" @click="isRejectDialogOpen = false" />
                    <PrimaryButton label="Tolak Pembayaran" severity="danger" @click="submitRejection" />
                </div>
            </div>
        </Modal>

        <!-- APPROVE DIALOG -->
        <Modal :show="isApproveDialogOpen" header="Persetujuan Pembayaran" maxWidth="32rem" @close="isApproveDialogOpen = false">
            <div v-if="activeApprovePayment" class="p-6 space-y-5 text-left">
                <div class="flex items-start gap-3 text-xs bg-emerald-50 text-emerald-800 border border-emerald-200 rounded-xl p-3.5 dark:bg-emerald-950/20 dark:border-emerald-900 dark:text-emerald-400">
                    <CheckCircle2 :size="18" class="shrink-0 text-emerald-600 dark:text-emerald-400 mt-0.5" />
                    <div>
                        <p class="font-bold text-sm mb-0.5">Konfirmasi Approval</p>
                        <p class="leading-relaxed">Apakah Anda yakin menyetujui verifikasi pembayaran <strong class="font-mono">{{ activeApprovePayment.payment_number }}</strong> sebesar <strong class="font-mono text-emerald-700 dark:text-emerald-300 font-black">{{ formatCurrency(activeApprovePayment.amount) }}</strong>?</p>
                    </div>
                </div>

                <!-- Input Kas/Bank Khusus Bulk Jual -->
                <div v-if="activeApprovePayment.type === 'bulk_invoice'" class="space-y-1.5">
                    <label class="text-sm font-semibold text-gray-700 dark:text-gray-300">Pilih Rekening Penerimaan (Bank) *</label>
                    <SelectInput 
                        v-model="selectedBankId" 
                        :options="companyBankAccounts" 
                        optionLabel="display_label" 
                        optionValue="company_bank_account_id" 
                        placeholder="Pilih rekening bank..." 
                        required 
                    />
                    <p class="text-[10px] text-gray-400">Akun bank wajib didefinisikan sebelum menyetujui transaksi massal.</p>
                </div>

                <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex justify-end gap-2">
                    <SecondaryButton label="Batal" @click="isApproveDialogOpen = false" />
                    <PrimaryButton label="Ya, Setujui" class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600" @click="submitApproval" />
                </div>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>

<style scoped>
.animate-fade-in {
    animation: fadeIn 0.2s ease-out forwards;
}
.animate-scale-up {
    animation: scaleUp 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
@keyframes scaleUp {
    from { transform: scale(0.95); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}
</style>
