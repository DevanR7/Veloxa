<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";
import axios from 'axios';

// Layout & UI Components
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import InvoiceStatusTracker from '@/Components/UI/InvoiceStatusTracker.vue';
import WorkflowActionCard from '@/Components/UI/WorkflowActionCard.vue';

// Import Partials
import TabHistory from './Partials/TabHistory.vue';
import TabReturns from './Partials/TabReturns.vue';
import TabAdjustments from './Partials/TabAdjustments.vue';
import PaymentModal from './Partials/PaymentModal.vue';
import RefundModal from './Partials/RefundModal.vue';

// Form Components
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import FileInput from '@/Components/Form/FileInput.vue';

import { 
    FileText, FileSignature, Truck, Wallet, 
    Calculator, CheckCircle2, Ban, XCircle,
    Activity, ArrowRightLeft, CreditCard, Banknote, QrCode, Mail, Trash2,
    ShieldCheck, ShieldAlert, Stamp, Undo2, Clock, Plus
} from 'lucide-vue-next';

const confirm = useConfirm();

const props = defineProps({
    invoice: Object,
    paymentMethods: Array,
    companyBankAccounts: Array,
    gatewayMethod: Object,
    refunds: Array,
    cancelledPayments: Array,
    creatorName: String
});

const documentTitle = ref('INVOICE');
const showDeliveryOrdersModal = ref(false);

const allDeliveryOrders = computed(() => {
    if (props.invoice?.delivery_orders && Array.isArray(props.invoice.delivery_orders)) {
        return props.invoice.delivery_orders;
    }
    if (props.invoice?.deliveryOrders && Array.isArray(props.invoice.deliveryOrders)) {
        return props.invoice.deliveryOrders;
    }
    if (props.invoice?.delivery_order) {
        return [props.invoice.delivery_order];
    }
    if (props.invoice?.deliveryOrder) {
        return [props.invoice.deliveryOrder];
    }
    return [];
});

const page = usePage();
const hasPostPermission = computed(() => page.props.auth?.user?.permissions?.includes('post-invoices') || page.props.auth?.user?.roles?.includes('administrator'));
const hasRequestPermission = computed(() => 
    page.props.auth?.user?.permissions?.includes('request-approval-invoices') || 
    page.props.auth?.user?.permissions?.includes('create-invoices') ||
    page.props.auth?.user?.permissions?.includes('edit-invoices') ||
    page.props.auth?.user?.permissions?.includes('post-invoices') ||
    page.props.auth?.user?.roles?.includes('administrator')
);
const hasCancelApprovalPermission = computed(() => page.props.auth?.user?.permissions?.includes('cancel-approval-invoices') || hasRequestPermission.value || hasPostPermission.value);

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

// Mesin Reverse-Engineering Desimal ke Pecahan untuk DPP
const decimalToFraction = (decimalValue) => {
    if (!decimalValue && decimalValue !== 0) return '';
    const dec = parseFloat(decimalValue);
    if (isNaN(dec) || dec <= 0) return '';
    
    // Quick check untuk rasio standar 11/12 (~0.91666667)
    if (Math.abs(dec - (11/12)) < 0.0005) {
        return `11/12 (${dec.toFixed(5)})`;
    }

    const tolerance = 1.0E-6;
    let h1 = 1, h2 = 0, k1 = 0, k2 = 1;
    let b = dec;
    
    do {
        let a = Math.floor(b);
        let aux = h1; h1 = a * h1 + h2; h2 = aux;
        aux = k1; k1 = a * k1 + k2; k2 = aux;
        if (Math.abs(b - a) < tolerance) break;
        b = 1 / (b - a);
    } while (Math.abs(dec - h1 / k1) > tolerance && k1 <= 1000);

    if (k1 > 1 && k1 <= 1000) {
        return `${h1}/${k1} (${dec.toFixed(5)})`;
    }
    return dec.toFixed(5);
};

const dppFactorInfo = computed(() => {
    // 1. Jika invoice tidak menggunakan pajak (tax_id null/empty), tidak ada faktor DPP
    if (!props.invoice?.tax_id) {
        return null;
    }
    // 2. Jika override faktor DPP diaktifkan dan ada nilainya
    if (props.invoice?.use_custom_dpp_factor && props.invoice?.custom_dpp_factor) {
        return decimalToFraction(props.invoice.custom_dpp_factor);
    }
    // 3. Jika override faktor DPP diaktifkan
    if (props.invoice?.use_custom_dpp_factor) {
        return decimalToFraction(11/12);
    }
    // 4. Jika DPP dihitung secara presisi dan berbeda dari taxable_amount
    if (props.invoice?.dpp && props.invoice?.taxable_amount && props.invoice.taxable_amount > 0) {
        const ratio = props.invoice.dpp / props.invoice.taxable_amount;
        if (Math.abs(ratio - 1) > 0.001) {
            return decimalToFraction(ratio);
        }
    }
    return null;
});

// ==========================================
// STATUS & PERHITUNGAN DASAR
// ==========================================
const isDraft = computed(() => props.invoice.status === 'draft');
const isPendingApproval = computed(() => props.invoice.status === 'pending_approval');
const isCancelled = computed(() => props.invoice.status === 'cancelled');
const isPaid = computed(() => props.invoice.status === 'paid');
const sisaTagihan = computed(() => Math.max(0, props.invoice.real_remaining_balance || 0));

// Retur Penjualan yang VALID & RESMI hanya yang ber-status POSTED
const postedReturns = computed(() => {
    if (!props.invoice.returns || !Array.isArray(props.invoice.returns)) return [];
    return props.invoice.returns.filter(r => r.status === 'posted');
});

const hasPostedReturns = computed(() => postedReturns.value.length > 0);

const isFullyReturned = computed(() => {
    if (!props.invoice.items || props.invoice.items.length === 0) return false;
    return hasPostedReturns.value && props.invoice.items.every(item => (item.quantity_returned || 0) >= item.quantity);
});

const cancelForm = useForm({
    cancel_reason: ''
});
const isCancelModalVisible = ref(false);

const openCancelModal = () => {
    cancelForm.reset();
    isCancelModalVisible.value = true;
};

const submitCancel = () => {
    cancelForm.delete(route('admin.invoices.destroy', props.invoice.invoice_id), {
        preserveScroll: true,
        onSuccess: () => {
            isCancelModalVisible.value = false;
        }
    });
};

const forceDeleteInvoice = () => {
    confirm.require({
        message: 'HAPUS PERMANEN Faktur ini? Data faktur dan log pembatalannya akan dihapus secara fisik dari database. Tindakan ini tidak dapat dibatalkan.',
        header: 'Force Delete Faktur',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.invoices.forceDelete', props.invoice.invoice_id))
    });
};

const showPrintOptionsModal = ref(false);
const printDocumentType = ref('invoice'); // 'invoice' or 'surat_jalan'
const selectedPaperSize = ref('faktur_half'); // 'A4', 'faktur_full', 'faktur_half'

const openPrintModal = (type = 'invoice') => {
    printDocumentType.value = type;
    selectedPaperSize.value = 'faktur_half'; 
    showPrintOptionsModal.value = true;
};

const executePrint = () => {
    window.open(route('admin.invoices.pdf', { 
        invoice: props.invoice.invoice_id, 
        title: documentTitle.value,
        paper_size: selectedPaperSize.value
    }), '_blank');
    showPrintOptionsModal.value = false;
};

const actionMenuItems = computed(() => {
    const items = [];
    items.push({ label: 'Cetak PDF', icon: FileText, command: () => openPrintModal('invoice') });
    
    if (allDeliveryOrders.value.length > 1) {
        items.push({ 
            label: `Lihat Surat Jalan (${allDeliveryOrders.value.length})`, 
            icon: Truck, 
            command: () => showDeliveryOrdersModal.value = true 
        });
        items.push({ 
            label: 'Buat Surat Jalan Baru', 
            icon: Plus, 
            command: () => router.get(route('admin.delivery-orders.create', { invoice_id: props.invoice.invoice_id, direct: 1 })) 
        });
    } else if (allDeliveryOrders.value.length === 1) {
        items.push({ 
            label: 'Lihat Surat Jalan', 
            icon: Truck, 
            command: () => router.get(route('admin.delivery-orders.show', allDeliveryOrders.value[0].delivery_order_id)) 
        });
        items.push({ 
            label: 'Buat Surat Jalan Baru', 
            icon: Plus, 
            command: () => router.get(route('admin.delivery-orders.create', { invoice_id: props.invoice.invoice_id, direct: 1 })) 
        });
    } else {
        items.push({ 
            label: 'Buat Surat Jalan', 
            icon: Truck, 
            command: () => router.get(route('admin.delivery-orders.create', { invoice_id: props.invoice.invoice_id, direct: 1 })) 
        });
    }
    
    if (['unpaid', 'partially_paid', 'paid'].includes(props.invoice.status)) {
        items.push({ label: 'Kirim ke Email', icon: Mail, command: () => showEmailModal.value = true });
    }

    if (isDraft.value || isPendingApproval.value) {
        items.push({
            label: 'Ubah Dokumen',
            icon: FileSignature,
            command: () => router.get(route('admin.invoices.edit', props.invoice.invoice_id))
        });
    }
    if (isPendingApproval.value && hasCancelApprovalPermission.value) {
        items.push({
            label: 'Batalkan Pengajuan (Tarik ke Draft)',
            icon: Undo2,
            command: () => { showCancelRequestModal.value = true; }
        });
    }
    if (isCancelled.value) {
        items.push({
            label: 'Hapus Permanen',
            icon: Trash2,
            command: forceDeleteInvoice,
            class: 'text-red-600 dark:text-red-400 font-bold'
        });
    } else {
        items.push({
            label: 'Batalkan Faktur',
            icon: XCircle,
            command: openCancelModal,
            class: 'text-red-600 dark:text-red-400'
        });
    }
    return items;
});

// ==========================================
// MODAL STATES & FUNGSI AKSI UTAMA
// ==========================================
const showPostModal = ref(false);
const showRequestModal = ref(false);
const showCancelRequestModal = ref(false);
const showEmailModal = ref(false);

const handleActionClick = () => {
    if (hasPostPermission.value) {
        showPostModal.value = true;
    } else if (hasRequestPermission.value) {
        showRequestModal.value = true;
    }
};

const confirmInvoice = () => {
    router.post(route('admin.invoices.confirm', props.invoice.invoice_id), {}, {
        onSuccess: () => { showPostModal.value = false; }
    });
};

const requestApproval = () => {
    router.post(route('admin.invoices.requestApproval', props.invoice.invoice_id), {}, {
        onSuccess: () => { showRequestModal.value = false; }
    });
};

const cancelApproval = () => {
    router.post(route('admin.invoices.cancelApproval', props.invoice.invoice_id), {}, {
        onSuccess: () => { showCancelRequestModal.value = false; }
    });
};

const executeSendEmail = () => {
    router.post(route('admin.invoices.send-email', props.invoice.invoice_id), {}, {
        preserveScroll: true,
        onSuccess: () => { showEmailModal.value = false; }
    });
};

const showRejectModal = ref(false);
const rejectForm = useForm({ reject_notes: '' });

const executeRejectApproval = () => {
    rejectForm.post(route('admin.invoices.rejectApproval', props.invoice.invoice_id), {
        onSuccess: () => { showRejectModal.value = false; rejectForm.reset(); }
    });
};

// ==========================================
// MODAL PEMBAYARAN MANUAL & REFUND
// ==========================================
const isPaymentModalOpen = ref(false);
const isRefundModalOpen = ref(false);

const handlePaymentSuccess = () => {
    isPaymentModalOpen.value = false;
    isRefundModalOpen.value = false;
    router.reload();
};

const updateDeliveryStatus = (statusValue) => {
    router.patch(route('admin.invoices.update-delivery-status', props.invoice.invoice_id), {
        delivery_status: statusValue
    }, {
        preserveScroll: true
    });
};

const customerNotes = computed(() => {
    return props.invoice?.notes || '';
});

const systemAuditLogs = computed(() => {
    if (!props.invoice?.system_notes) return [];
    return props.invoice.system_notes.split('\n\n').map(block => block.trim()).filter(block => block.length > 0);
});

// ==========================================
// TABS LOGIC
// ==========================================
const activeTab = ref('history');

const tabs = computed(() => [
    { value: 'history', label: 'Pembayaran & Refund', icon: Banknote },
    { value: 'returns', label: `Retur Penjualan (${props.invoice.returns?.length || 0})`, icon: ArrowRightLeft },
    { value: 'adjustments', label: `Penyesuaian (${props.invoice.adjustments?.length || 0})`, icon: Calculator },
]);


</script>

<template>
    <Head :title="`Invoice: ${invoice.invoice_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Faktur Penjualan: ${invoice.invoice_number}`" subtitle="Dokumen tagihan klien dan rekaman piutang penjualan.">
            <div class="flex flex-wrap items-center gap-2">
                <ActionMenu v-if="actionMenuItems.length > 0" :items="actionMenuItems" label="Opsi Dokumen" />
                <BackButton :href="route('admin.invoices.index')" />
            </div>
        </PageHeader>

        <InvoiceStatusTracker :status="invoice.status" class="mb-6" />

        <!-- Workflow Action Card Banner -->
        <WorkflowActionCard
            v-if="isDraft"
            variant="draft"
            :icon="FileText"
            title="Dokumen Faktur Berstatus Draft"
            description="Faktur belum diposting. Stok barang belum dikurangi dan jurnal pendapatan belum dicatat."
        >
            <template #actions>
                <PrimaryButton 
                    v-if="hasRequestPermission"
                    @click="showRequestModal = true" 
                    :icon="FileSignature" 
                    label="Ajukan Persetujuan" 
                    class="w-full sm:w-auto justify-center"
                />
            </template>
        </WorkflowActionCard>

        <WorkflowActionCard
            v-if="isPendingApproval"
            variant="amber"
            :icon="Clock"
            title="Menunggu Persetujuan (Pending Approval)"
            description="Faktur telah diajukan dan sedang menunggu verifikasi/persetujuan oleh wewenang yang sesuai."
        >
            <template #actions>
                <div class="w-full md:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <PrimaryButton 
                        v-if="hasPostPermission" 
                        @click="showPostModal = true" 
                        :icon="CheckCircle2" 
                        label="Setujui & Posting" 
                        class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-sm w-full sm:w-auto justify-center" 
                    />
                    <SecondaryButton 
                        v-if="hasPostPermission" 
                        @click="showRejectModal = true" 
                        :icon="XCircle" 
                        label="Tolak Ajuan" 
                        class="!border-rose-200 dark:!border-rose-900 !text-rose-600 dark:!text-rose-400 hover:!bg-rose-50 dark:hover:!bg-rose-950/50 w-full sm:w-auto justify-center" 
                    />
                </div>
            </template>
        </WorkflowActionCard>

        <div v-if="isCancelled" class="mb-6 bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900 p-4 rounded-xl flex flex-col md:flex-row items-start gap-4">
            <div class="flex items-start gap-3 flex-1">
                <XCircle class="text-rose-600 dark:text-rose-400 shrink-0 mt-0.5" />
                <div>
                    <h4 class="font-bold text-rose-900 dark:text-rose-300 text-sm">Faktur Dibatalkan (Void)</h4>
                    <p class="text-xs text-rose-700 dark:text-rose-400 mt-0.5">Faktur ini telah dibatalkan. Stok barang telah dikembalikan ke gudang.</p>
                    
                    <div v-if="invoice.cancellation_log" class="mt-3 bg-white/70 dark:bg-slate-900/70 p-3 rounded-lg border border-rose-100 dark:border-rose-900/50 text-xs">
                        <div class="grid grid-cols-[100px_1fr] gap-1">
                            <span class="text-rose-800/70 dark:text-rose-400/70 font-medium">Dibatalkan Oleh:</span>
                            <span class="text-rose-900 dark:text-rose-200 font-bold">{{ invoice.cancellation_log.user?.full_name || 'Sistem' }}</span>
                            
                            <span class="text-rose-800/70 dark:text-rose-400/70 font-medium">Tanggal Batal:</span>
                            <span class="text-rose-900 dark:text-rose-200">{{ new Date(invoice.cancellation_log.created_at).toLocaleString('id-ID') }}</span>
                            
                            <span class="text-rose-800/70 dark:text-rose-400/70 font-medium">Alasan:</span>
                            <span class="text-rose-900 dark:text-rose-200 italic">"{{ invoice.cancellation_log.cancel_reason }}"</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <BottomSheet :show="isCancelModalVisible" header="Batalkan Faktur Penjualan" maxWidth="28rem" @close="isCancelModalVisible = false">
            <div class="space-y-4">
                <div class="flex items-center gap-3 text-rose-600 dark:text-rose-400">
                    <XCircle class="w-7 h-7 shrink-0" />
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Tindakan ini akan melepaskan nomor seri dokumen untuk dapat digunakan kembali, mengembalikan stok barang, dan membalikkan (reverse) jurnal akuntansi terkait.
                    </p>
                </div>
                
                <form @submit.prevent="submitCancel" id="cancel-invoice-form">
                    <TextareaInput 
                        v-model="cancelForm.cancel_reason" 
                        label="Alasan Pembatalan *" 
                        placeholder="Contoh: Salah input data klien, dobel input..." 
                        :rows="3"
                        :errorMessage="cancelForm.errors.cancel_reason"
                        required
                    />
                </form>
            </div>

            <template #footer>
                <SecondaryButton type="button" @click="isCancelModalVisible = false" label="Batal" />
                <PrimaryButton 
                    type="submit" 
                    form="cancel-invoice-form"
                    label="Konfirmasi Batal" 
                    :icon="XCircle"
                    :isLoading="cancelForm.processing"
                    class="!bg-rose-600 hover:!bg-rose-700 !border-rose-600"
                />
            </template>
        </BottomSheet>

        <CardWrapper class="mb-6 relative overflow-hidden">
            <!-- Watermark Stamp: Hanya tampil jika PAID atau ada retur yang POSTED -->
            <div v-if="isPaid && !hasPostedReturns" class="absolute top-1/3 left-1/2 -translate-x-1/2 -translate-y-1/2 -rotate-12 opacity-10 pointer-events-none select-none flex flex-col items-center justify-center">
                <Stamp :size="200" class="text-green-600" />
                <span class="text-6xl font-black text-green-600 tracking-widest mt-4">PAID</span>
            </div>
            <div v-else-if="hasPostedReturns" class="absolute top-1/3 left-1/2 -translate-x-1/2 -translate-y-1/2 -rotate-12 opacity-10 pointer-events-none select-none flex flex-col items-center justify-center">
                <Stamp :size="200" :class="isPaid ? 'text-teal-600' : 'text-orange-600'" />
                <span class="text-4xl sm:text-5xl font-black tracking-widest mt-4 text-center leading-tight" :class="isPaid ? 'text-teal-600' : 'text-orange-600'">
                    {{ isPaid ? (isFullyReturned ? 'PAID & RETURNED' : 'PAID & PARTIAL RETURN') : (isFullyReturned ? 'RETURNED' : 'PARTIALLY RETURNED') }}
                </span>
            </div>
            
            <div class="p-0">
                <div class="flex flex-col md:flex-row justify-between p-6 md:p-8 border-b border-gray-200 dark:border-gray-800 gap-8 bg-white dark:bg-gray-900">
                    
                    <div class="flex-1 space-y-6">
                        <div>
                            <input 
                                v-model="documentTitle" 
                                class="text-3xl font-black text-gray-900 dark:text-white uppercase tracking-widest bg-transparent border-none p-0 focus:ring-0 w-full m-0"
                                title="Klik untuk mengubah judul dokumen sebelum dicetak"
                            />
                            <p v-if="invoice.tax_id" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 mt-1 uppercase tracking-wider">Faktur Pajak Standar (PKP)</p>
                            <p v-else class="text-xs font-bold text-gray-500 mt-1 uppercase tracking-wider">Faktur Non-Pajak (Komersial)</p>
                        </div>
                        
                        <div class="mt-4">
                            <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest mb-2 border-b border-gray-100 dark:border-gray-800 pb-1 w-fit">Ditagihkan Kepada (Bill To):</p>
                            <h3 class="text-lg font-bold text-gray-900 dark:text-white">{{ invoice.client?.client_name }}</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1 leading-relaxed max-w-sm">{{ invoice.client?.address || 'Alamat tidak diatur' }}</p>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mt-2">U.p. (PIC): <strong>{{ invoice.client?.person_in_charge }}</strong> ({{ invoice.client?.phone_number || '-' }})</p>
                        </div>
                    </div>

                    <div class="md:w-80 space-y-4">
                        <div class="text-left md:text-right">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Nomor Faktur</p>
                            <p class="text-xl font-black text-blue-600 dark:text-blue-400 font-mono">{{ invoice.invoice_number }}</p>
                        </div>
                        
                        <div class="w-full border-t border-gray-100 dark:border-gray-800 my-2"></div>
                        
                        <div class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm text-left w-full bg-gray-50/50 dark:bg-gray-800/30 p-4 rounded-lg border border-gray-100 dark:border-gray-800">
                            <span class="text-gray-500">Tgl. Terbit:</span>
                            <span class="font-bold text-gray-900 dark:text-white text-right">{{ formatDate(invoice.order_date) }}</span>
                            
                            <span class="text-gray-500">Jatuh Tempo:</span>
                            <span class="font-bold text-red-600 text-right">{{ formatDate(invoice.due_date) }}</span>

                            <span class="text-gray-500">Dibuat Oleh:</span>
                            <span class="font-bold text-gray-900 dark:text-white text-right truncate">{{ creatorName || 'Sistem' }}</span>

                            <span class="text-gray-500">Salesman:</span>
                            <span class="font-bold text-gray-900 dark:text-white text-right truncate">{{ invoice.salesperson ? `${invoice.salesperson.first_name} ${invoice.salesperson.last_name || ''}`.trim() : 'Sistem' }}</span>
                            
                            <span class="text-gray-500">Pengiriman:</span>
                            <span class="font-bold text-gray-900 dark:text-white text-right">{{ invoice.total_coly }} Koli</span>

                            <span class="text-gray-500">Status Kirim:</span>
                            <span class="text-right">
                                <span v-if="isDraft || isPendingApproval || isCancelled" class="font-bold text-gray-400 capitalize">{{ invoice.delivery_status }}</span>
                                <select 
                                    v-else 
                                    :value="invoice.delivery_status" 
                                    @change="updateDeliveryStatus($event.target.value)"
                                    class="text-xs bg-indigo-50 border border-indigo-200 text-indigo-700 font-bold rounded px-2 py-0.5 focus:ring-1 focus:ring-indigo-500 outline-none cursor-pointer dark:bg-indigo-950/20 dark:border-indigo-900 dark:text-indigo-400"
                                >
                                    <option value="pending">PENDING</option>
                                    <option value="processing">PROCESSING</option>
                                    <option value="packing">PACKING</option>
                                    <option value="shipping">SHIPPING</option>
                                    <option value="delivered">DELIVERED</option>
                                    <option value="returned">RETURNED</option>
                                </select>
                            </span>

                            <span class="text-gray-500">Surat Jalan:</span>
                            <span class="text-right">
                                <button 
                                    v-if="allDeliveryOrders.length > 1" 
                                    @click="showDeliveryOrdersModal = true"
                                    class="inline-flex items-center gap-1 text-xs font-bold text-sky-600 dark:text-sky-400 hover:underline"
                                    type="button"
                                >
                                    <Truck :size="12" /> {{ allDeliveryOrders.length }} Dokumen
                                </button>
                                <Link 
                                    v-else-if="allDeliveryOrders.length === 1" 
                                    :href="route('admin.delivery-orders.show', allDeliveryOrders[0].delivery_order_id)"
                                    class="inline-flex items-center gap-1 text-xs font-bold text-sky-600 dark:text-sky-400 hover:underline font-mono"
                                >
                                    <Truck :size="12" /> {{ allDeliveryOrders[0].delivery_order_number }}
                                </Link>
                                <Link 
                                    v-else 
                                    :href="route('admin.delivery-orders.create', { invoice_id: invoice.invoice_id, direct: 1 })"
                                    class="inline-flex items-center gap-1 text-xs font-medium text-gray-400 hover:text-sky-600 dark:hover:text-sky-400"
                                >
                                    + Buat Surat Jalan
                                </Link>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="p-6 md:p-8 bg-white dark:bg-gray-900">
                    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                        <table class="w-full text-left text-sm text-gray-600 whitespace-nowrap">
                            <thead class="text-[11px] text-gray-700 uppercase bg-gray-100 dark:bg-gray-800 dark:text-gray-300">
                                <tr>
                                    <th class="p-3 border-b dark:border-gray-700 w-10 text-center">#</th>
                                    <th class="p-3 border-b dark:border-gray-700">Deskripsi Produk</th>
                                    <th class="p-3 border-b dark:border-gray-700 text-center w-32">Qty</th>
                                    <th class="p-3 border-b dark:border-gray-700 text-right w-40">Harga Jual</th>
                                    <th class="p-3 border-b dark:border-gray-700 text-center w-32">Diskon</th>
                                    <th class="p-3 border-b dark:border-gray-700 text-right w-44 font-bold text-gray-900 dark:text-white">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="(item, idx) in invoice.items" :key="item.item_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                                    <td class="p-3 text-center font-bold text-gray-400">{{ idx + 1 }}</td>
                                    <td class="p-3">
                                        <div class="font-bold text-gray-900 dark:text-white">{{ item.product?.product_name }}</div>
                                        <div class="text-[10px] font-mono text-gray-500 mt-0.5">{{ item.product?.product_code || '-' }}</div>
                                    </td>
                                    <td class="p-3 text-center font-black text-gray-800 dark:text-gray-200 bg-gray-50/50 dark:bg-gray-800/20 border-x border-gray-100 dark:border-gray-800">
                                        {{ item.quantity }} <span class="text-[10px] font-normal uppercase ml-0.5 text-gray-400">{{ item.product?.unit?.name || 'Unit' }}</span>
                                    </td>
                                    <td class="p-3 text-right font-mono">{{ formatCurrency(item.price_per_unit) }}</td>
                                    <td class="p-3 text-center">
                                        <span v-if="item.discounts && item.discounts.length > 0" class="text-xs bg-blue-50 text-blue-600 border border-blue-200 px-2 py-0.5 rounded font-bold dark:bg-blue-900/30 dark:border-blue-800">
                                            {{ item.discounts.join('% + ') }}%
                                        </span>
                                        <span v-else class="text-gray-400">-</span>
                                    </td>
                                    <td class="p-3 text-right font-black text-gray-900 dark:text-white font-mono text-base">{{ formatCurrency(item.subtotal) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="flex flex-col lg:flex-row justify-between p-6 md:p-8 bg-gray-50/80 dark:bg-gray-800/20 gap-8 border-t border-gray-200 dark:border-gray-800">
                    
                    <div class="flex-1 space-y-6">
                        <div v-if="invoice.additional_costs && invoice.additional_costs.length > 0" class="border border-blue-100 dark:border-blue-900/50 rounded-lg bg-white dark:bg-gray-900 p-4 shadow-sm">
                            <h4 class="text-xs font-bold text-blue-800 dark:text-blue-400 uppercase tracking-widest mb-3 flex items-center gap-1.5 border-b border-blue-50 dark:border-blue-900/30 pb-2"><Truck :size="14"/> Biaya Tambahan Faktur</h4>
                            <div class="space-y-2">
                                <div v-for="cost in invoice.additional_costs" :key="cost.id" class="flex justify-between items-center text-sm text-gray-700 dark:text-gray-300">
                                    <span>{{ cost.description }}</span>
                                    <span class="font-bold font-mono">{{ formatCurrency(cost.amount) }}</span>
                                </div>
                            </div>
                        </div>
                        
                        <div v-if="customerNotes">
                            <h4 class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 border-b border-gray-200 dark:border-gray-700 pb-1 w-fit">Catatan / Instruksi (Tampil di PDF):</h4>
                            <div class="text-sm text-gray-700 dark:text-gray-400 whitespace-pre-wrap leading-relaxed">{{ customerNotes }}</div>
                        </div>

                        <div v-if="systemAuditLogs.length > 0" class="mt-4">
                            <div class="flex items-center justify-between mb-2">
                                <h4 class="text-[10px] font-bold text-slate-500 uppercase tracking-widest flex items-center gap-1.5 border-b border-slate-200 dark:border-slate-700 pb-1">
                                    <ShieldCheck :size="14" class="text-slate-400" /> Log Audit & Catatan Internal Sistem
                                </h4>
                                <span class="text-[9px] font-bold text-slate-500 bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded border border-slate-200 dark:border-slate-700">
                                    Internal System (Tidak dicetak di PDF)
                                </span>
                            </div>
                            <div class="p-3 bg-slate-50 dark:bg-slate-900/40 border border-slate-200 dark:border-slate-800 rounded-lg space-y-1.5 text-xs font-mono text-slate-700 dark:text-slate-300 shadow-sm">
                                <div v-for="(log, lIdx) in systemAuditLogs" :key="lIdx" class="flex items-start gap-2">
                                    <span class="text-slate-400 select-none">•</span>
                                    <span>{{ log }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="lg:w-[420px] space-y-3">
                        <div class="flex justify-between text-sm text-gray-600 dark:text-gray-400">
                            <span>Subtotal Barang (Gross)</span>
                            <span class="font-bold">{{ formatCurrency(invoice.subtotal) }}</span>
                        </div>
                        
                        <div class="flex justify-between text-sm text-red-600 dark:text-red-400">
                            <span>Diskon Dokumen</span>
                            <span class="font-bold">- {{ formatCurrency(invoice.discount_amount) }}</span>
                        </div>
                        
                        <div class="flex justify-between text-sm text-orange-600 dark:text-orange-400">
                            <span>Pembulatan</span>
                            <span class="font-bold">- {{ formatCurrency(invoice.rounding_discount_amount) }}</span>
                        </div>
                        
                        <div class="flex justify-between items-center gap-4 text-sm font-bold text-gray-900 dark:text-white pt-2 border-t border-gray-200 dark:border-gray-700">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="break-words">Dasar Pengenaan Pajak (DPP) / Netto</span>
                                <span v-if="dppFactorInfo" class="bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400 text-[10px] px-2 py-0.5 rounded font-mono font-bold normal-case tracking-normal">
                                    Faktor: {{ dppFactorInfo }}
                                </span>
                            </div>
                            <span class="whitespace-nowrap text-right font-mono text-base">{{ formatCurrency(invoice.dpp || invoice.taxable_amount) }}</span>
                        </div>
                        <div class="flex justify-between text-sm text-indigo-600 dark:text-indigo-400 mt-1">
                            <span>PPN {{ invoice.tax?.rate ? '(' + invoice.tax.rate + '%)' : '(0%)' }}</span>
                            <span class="font-bold">+ {{ formatCurrency(invoice.ppn || 0) }}</span>
                        </div>

                        <div class="flex justify-between text-sm text-blue-600 dark:text-blue-400 mt-1">
                            <span>Total Biaya Tambahan</span>
                            <span class="font-bold">+ {{ formatCurrency(invoice.additional_costs ? invoice.additional_costs.reduce((sum, c) => sum + parseFloat(c.amount), 0) : 0) }}</span>
                        </div>

                        <div class="pt-4 mt-2 border-t-2 border-gray-900 dark:border-gray-500">
                            <div class="flex justify-between items-end mb-1">
                                <span class="text-base font-black text-gray-900 dark:text-white uppercase tracking-widest">Grand Total</span>
                                <span class="text-3xl font-black text-blue-600 dark:text-blue-400 tracking-tight">{{ formatCurrency(invoice.total_amount) }}</span>
                            </div>
                        </div>

                        <div class="pt-4 space-y-2 mt-4 bg-white dark:bg-gray-900 p-4 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm">
                            <div class="flex justify-between items-center text-sm font-bold text-gray-700 dark:text-gray-300">
                                <span>Telah Dibayar</span>
                                <span class="text-green-600">{{ formatCurrency(invoice.amount_paid) }}</span>
                            </div>
                            <div v-if="invoice.total_amount - invoice.amount_paid - sisaTagihan > 0" class="flex justify-between items-center text-sm font-bold text-gray-700 dark:text-gray-300">
                                <span>Potongan (Retur/Koreksi)</span>
                                <span class="text-amber-600">{{ formatCurrency(invoice.total_amount - invoice.amount_paid - sisaTagihan) }}</span>
                            </div>
                            <div class="flex justify-between items-center pt-2 border-t border-gray-200 dark:border-gray-700">
                                <span class="text-xs font-bold text-gray-500 uppercase tracking-widest">Sisa Piutang</span>
                                <span class="font-black text-lg" :class="sisaTagihan <= 0 ? 'text-green-500' : 'text-red-600'">{{ formatCurrency(sisaTagihan) }}</span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </CardWrapper>

        <CardWrapper v-if="!isDraft && !isPendingApproval" class="min-h-[300px] relative mb-20">
            <div class="p-6">
                <div class="flex justify-between items-center border-b border-gray-100 dark:border-gray-800 pb-4 mb-6">
                    <TabSwitcher v-model="activeTab" :options="tabs" />
                </div>

                <div>
                    <TabHistory 
                        v-if="activeTab === 'history'" 
                        :invoice="invoice" 
                        :refunds="refunds"
                        :cancelledPayments="cancelledPayments"
                        :sisaTagihan="sisaTagihan"
                        :isDraft="isDraft"
                        :isPendingApproval="isPendingApproval"
                        :isCancelled="isCancelled"
                        @openPayment="isPaymentModalOpen = true"
                        @openRefund="isRefundModalOpen = true"
                    />
                    <TabReturns v-else-if="activeTab === 'returns'" :invoice="invoice" :tabData="invoice.returns" />
                    <TabAdjustments v-else-if="activeTab === 'adjustments'" :invoice="invoice" :tabData="invoice.adjustments" />
                </div>
            </div>
        </CardWrapper>

        <PaymentModal 
            v-model:show="isPaymentModalOpen" 
            :selectedInvoices="[invoice]"
            :clientId="invoice.client_id"
            :clientBalance="invoice.client?.balance || 0"
            :paymentMethods="paymentMethods"
            :companyBankAccounts="companyBankAccounts"
            @success="handlePaymentSuccess"
        />

        <RefundModal 
            v-model:show="isRefundModalOpen"
            :invoiceId="invoice.invoice_id"
            :availableOverpayment="invoice.available_overpayment"
            :companyBankAccounts="companyBankAccounts"
            @success="handlePaymentSuccess"
        />

        <BottomSheet :show="showRejectModal" header="Tolak Ajuan Faktur" maxWidth="md" @close="showRejectModal = false">
            <form @submit.prevent="executeRejectApproval" class="p-2">
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Silakan masukkan alasan mengapa Anda menolak ajuan faktur ini. Faktur akan dikembalikan ke status Draf untuk direvisi oleh pembuatnya.</p>
                <TextareaInput v-model="rejectForm.reject_notes" label="Alasan Penolakan *" required />
                <div class="mt-6 flex justify-end gap-2">
                    <SecondaryButton label="Batal" @click="showRejectModal = false" type="button" />
                    <PrimaryButton type="submit" :icon="XCircle" label="Konfirmasi Tolak" :isLoading="rejectForm.processing" class="!bg-red-600 hover:!bg-red-700 !border-red-600" />
                </div>
            </form>
        </BottomSheet>

        <!-- Modals for Workflow Actions -->
        <BottomSheet :show="showPostModal" header="Posting Invoice (Finalisasi)" maxWidth="md" @close="showPostModal = false">
            <div class="p-2">
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Konfirmasi Invoice akan MENGURANGI STOK GUDANG dan mencatat Jurnal Piutang & Pendapatan secara permanen. Lanjutkan?</p>
                <div class="mt-6 flex justify-end gap-2">
                    <SecondaryButton label="Batal" @click="showPostModal = false" />
                    <PrimaryButton @click="confirmInvoice" :icon="CheckCircle2" label="Posting Invoice" class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600" />
                </div>
            </div>
        </BottomSheet>

        <BottomSheet :show="showRequestModal" header="Ajukan Persetujuan" maxWidth="md" @close="showRequestModal = false">
            <div class="p-2">
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Ajukan faktur ini ke Manajer untuk disetujui. Setelah diajukan, faktur tidak dapat diubah kecuali ditolak atau Anda membatalkan pengajuan.</p>
                <div class="mt-6 flex justify-end gap-2">
                    <SecondaryButton label="Batal" @click="showRequestModal = false" />
                    <PrimaryButton @click="requestApproval" :icon="FileSignature" label="Ajukan Sekarang" class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600" />
                </div>
            </div>
        </BottomSheet>

        <BottomSheet :show="showCancelRequestModal" header="Batalkan Pengajuan" maxWidth="md" @close="showCancelRequestModal = false">
            <div class="p-2">
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Tarik kembali ajuan faktur ini? Statusnya akan kembali menjadi Draf dan dapat Anda revisi.</p>
                <div class="mt-6 flex justify-end gap-2">
                    <SecondaryButton label="Tutup" @click="showCancelRequestModal = false" />
                    <PrimaryButton @click="cancelApproval" :icon="Undo2" label="Ya, Batalkan" class="!bg-amber-600 hover:!bg-amber-700 !border-amber-600" />
                </div>
            </div>
        </BottomSheet>

        <BottomSheet :show="showEmailModal" header="Kirim Email Invoice" maxWidth="md" @close="showEmailModal = false">
            <div class="p-2">
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Sistem akan memproses (generate) PDF dan mengirimkannya ke email klien secara otomatis di latar belakang. Lanjutkan?</p>
                <div class="mt-6 flex justify-end gap-2">
                    <SecondaryButton label="Batal" @click="showEmailModal = false" />
                    <PrimaryButton @click="executeSendEmail" :icon="Mail" label="Kirim Email" />
                </div>
            </div>
        </BottomSheet>

        <!-- Print Options Modal -->
        <BottomSheet :show="showPrintOptionsModal" :header="printDocumentType === 'invoice' ? 'Opsi Cetak Faktur Penjualan' : 'Opsi Cetak Surat Jalan'" maxWidth="md" @close="showPrintOptionsModal = false">
            <div class="p-2 space-y-4">
                <p class="text-sm text-gray-600 dark:text-gray-400">Pilih ukuran kertas untuk dokumen cetak Anda:</p>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <label class="relative flex flex-col p-4 cursor-pointer border rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-all"
                           :class="selectedPaperSize === 'A4' ? 'border-indigo-600 bg-indigo-50/30 dark:bg-indigo-900/10 dark:border-indigo-500' : 'border-gray-200 dark:border-gray-700'">
                        <input type="radio" name="paper_size" value="A4" v-model="selectedPaperSize" class="absolute opacity-0">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-gray-900 dark:text-white">A4 Standar</span>
                            <CheckCircle2 v-if="selectedPaperSize === 'A4'" class="w-5 h-5 text-indigo-600 dark:text-indigo-400" />
                        </div>
                        <span class="text-xs text-gray-500">210 x 297 mm (Header Standar ERP)</span>
                    </label>

                    <label class="relative flex flex-col p-4 cursor-pointer border rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-all"
                           :class="selectedPaperSize === 'faktur_full' ? 'border-indigo-600 bg-indigo-50/30 dark:bg-indigo-900/10 dark:border-indigo-500' : 'border-gray-200 dark:border-gray-700'">
                        <input type="radio" name="paper_size" value="faktur_full" v-model="selectedPaperSize" class="absolute opacity-0">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-gray-900 dark:text-white">Faktur Penuh</span>
                            <CheckCircle2 v-if="selectedPaperSize === 'faktur_full'" class="w-5 h-5 text-indigo-600 dark:text-indigo-400" />
                        </div>
                        <span class="text-xs text-gray-500">9.5 x 11 Inci (Dot Matrix / Continuous)</span>
                    </label>

                    <label class="relative flex flex-col p-4 cursor-pointer border rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-all"
                           :class="selectedPaperSize === 'faktur_half' ? 'border-indigo-600 bg-indigo-50/30 dark:bg-indigo-900/10 dark:border-indigo-500' : 'border-gray-200 dark:border-gray-700'">
                        <input type="radio" name="paper_size" value="faktur_half" v-model="selectedPaperSize" class="absolute opacity-0">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-gray-900 dark:text-white">Faktur Setengah</span>
                            <CheckCircle2 v-if="selectedPaperSize === 'faktur_half'" class="w-5 h-5 text-indigo-600 dark:text-indigo-400" />
                        </div>
                        <span class="text-xs text-gray-500">9.5 x 5.5 Inci (Dot Matrix / Continuous)</span>
                    </label>
                </div>

                <div class="mt-6 flex justify-end gap-2 pt-4 border-t border-gray-100 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showPrintOptionsModal = false" />
                    <PrimaryButton @click="executePrint" :icon="FileText" label="Cetak Dokumen" />
                </div>
            </div>
        </BottomSheet>

        <!-- Pop-Up Modal Daftar Surat Jalan -->
        <BottomSheet :show="showDeliveryOrdersModal" header="Daftar Dokumen Surat Jalan" maxWidth="lg" @close="showDeliveryOrdersModal = false">
            <div class="space-y-4 p-1">
                <div class="p-3 rounded-lg bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800 text-xs text-sky-800 dark:text-sky-300">
                    Berikut adalah dokumen Surat Jalan yang terdaftar untuk Faktur Penjualan <strong>#{{ invoice.invoice_number }}</strong>:
                </div>

                <div class="divide-y divide-gray-100 dark:divide-gray-800 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden">
                    <div 
                        v-for="doDoc in allDeliveryOrders" 
                        :key="doDoc.delivery_order_id"
                        class="p-4 bg-white dark:bg-gray-900 hover:bg-gray-50/50 dark:hover:bg-gray-800/40 transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                    >
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono font-bold text-sm text-gray-900 dark:text-white">{{ doDoc.delivery_order_number }}</span>
                                <span 
                                    class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-full"
                                    :class="{
                                        'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400': doDoc.status === 'delivered',
                                        'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-400': ['posted', 'shipped'].includes(doDoc.status),
                                        'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-400': ['draft', 'pending', 'pending_approval'].includes(doDoc.status),
                                        'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-400': doDoc.status === 'cancelled'
                                    }"
                                >
                                    {{ doDoc.status }}
                                </span>
                                <span v-if="doDoc.cuts_stock === false" class="px-1.5 py-0.5 text-[9px] font-semibold bg-amber-50 text-amber-600 border border-amber-200 rounded">
                                    Dokumen Susulan
                                </span>
                            </div>
                            <p class="text-xs text-gray-500">
                                Tgl Kirim: <strong>{{ formatDate(doDoc.delivery_date) }}</strong> | Driver: <strong>{{ doDoc.driver_name || '-' }}</strong> ({{ doDoc.license_plate || '-' }})
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            <Link 
                                :href="route('admin.delivery-orders.show', doDoc.delivery_order_id)" 
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold bg-sky-50 text-sky-700 hover:bg-sky-100 dark:bg-sky-950 dark:text-sky-300 dark:hover:bg-sky-900 rounded-lg transition-colors"
                            >
                                <Truck :size="14" /> Buka Dokumen
                            </Link>
                        </div>
                    </div>
                </div>

                <div class="pt-2 flex justify-between items-center">
                    <Link 
                        :href="route('admin.delivery-orders.create', { invoice_id: invoice.invoice_id, direct: 1 })" 
                        class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-bold text-sky-600 hover:text-sky-700 dark:text-sky-400 dark:hover:text-sky-300"
                    >
                        <Plus :size="14" /> Buat Surat Jalan Baru
                    </Link>
                    <SecondaryButton label="Tutup" @click="showDeliveryOrdersModal = false" />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
