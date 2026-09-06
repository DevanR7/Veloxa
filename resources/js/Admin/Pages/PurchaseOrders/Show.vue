<script setup>
import { ref, watch, computed } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";

// Layout & UI Components
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import POStatusTracker from '@/Components/UI/POStatusTracker.vue';
import WorkflowActionCard from '@/Components/UI/WorkflowActionCard.vue';

// Import Partials
import PaymentModal from './Partials/PaymentModal.vue';
import RefundModal from './Partials/RefundModal.vue';
import TabPayments from './Partials/TabPayments.vue';
import TabReturns from './Partials/TabReturns.vue';
import TabAdjustments from './Partials/TabAdjustments.vue';

// Form & Modal Re-imports
import Modal from '@/Components/UI/Modal.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';

// Lucide Icons
import { 
    ShoppingCart, Calculator, CheckCircle2, XCircle, Printer, Edit, 
    Banknote, Truck, Clock, FileText, AlertTriangle, ShieldCheck, Trash2, Plus,
    Contact, User, CreditCard, Landmark, RotateCcw, ArrowRight, Lock
} from 'lucide-vue-next';

const props = defineProps({
    purchaseOrder: Object,
    paymentMethods: Array,
    companyBankAccounts: Array,
    refunds: Array,
    cancelledPayments: Array,
    vatInConfigured: Boolean,
});

const confirm = useConfirm();

// ==========================================================
// FORMATTERS & HELPERS
// ==========================================================
const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const getStatusBadge = (status) => {
    switch (status) {
        case 'draft': return { label: 'Draf', variant: 'warning' };
        case 'ordered': return { label: 'Dipesan', variant: 'info' };
        case 'completed': return { label: 'Selesai', variant: 'success' };
        case 'cancelled': return { label: 'Dibatalkan', variant: 'danger' };
        default: return { label: status, variant: 'secondary' };
    }
};

// Mesin Reverse-Engineering Desimal ke Pecahan
const decimalToFraction = (decimalValue) => {
    if (!decimalValue) return '';
    const dec = parseFloat(decimalValue);
    if (isNaN(dec)) return decimalValue;
    
    const tolerance = 1.0E-6;
    let h1 = 1, h2 = 0, k1 = 0, k2 = 1;
    let b = dec;
    
    do {
        let a = Math.floor(b);
        let aux = h1; h1 = a * h1 + h2; h2 = aux;
        aux = k1; k1 = a * k1 + k2; k2 = aux;
        b = 1 / (b - a);
    } while (Math.abs(dec - h1 / k1) > tolerance);

    // Jika penyebutnya masuk akal (di bawah 1000), tampilkan format pecahan + desimalnya.
    // Jika lebih dari 1000, kemungkinan user memang menginput desimal acak.
    if (k1 > 1 && k1 <= 1000) {
        return `${h1}/${k1} (${dec.toFixed(4)})`;
    }
    return dec.toString();
};

const isDraft = computed(() => props.purchaseOrder.status === 'draft');
const isOrdered = computed(() => props.purchaseOrder.status === 'ordered');
const isCompleted = computed(() => props.purchaseOrder.status === 'completed');
const isCancelled = computed(() => props.purchaseOrder.status === 'cancelled');

const remainingBalance = computed(() => {
    return Math.max(0, props.purchaseOrder.remaining_balance ?? 0);
});

const actionMenuItems = computed(() => {
    const items = [];

    // Cetak PDF
    items.push({
        label: 'Cetak PDF',
        icon: Printer,
        command: () => window.open(route('admin.purchase-orders.print', props.purchaseOrder.po_id), '_blank')
    });

    // Edit PO (hanya jika draft atau ordered)
    if (isDraft.value || isOrdered.value) {
        items.push({
            label: 'Edit PO',
            icon: Edit,
            command: () => router.get(route('admin.purchase-orders.edit', props.purchaseOrder.po_id))
        });
    }

    // Hapus Permanen PO (hanya jika cancelled)
    if (isCancelled.value) {
        items.push({
            label: 'Hapus Permanen',
            icon: Trash2,
            command: forceDeletePO,
            class: 'text-red-600 dark:text-red-400 font-bold'
        });
    } else {
        items.push({
            label: 'Batalkan PO',
            icon: XCircle,
            class: 'text-red-600 dark:text-red-400',
            command: openCancelModal
        });
    }

    return items;
});

// ==========================================================
// ACTION HANDLERS
// ==========================================================
const markAsOrdered = () => {
    confirm.require({
        message: 'Kunci pesanan ini dan bersiap menunggu kedatangan barang dari Supplier?',
        header: 'Proses Pesanan',
        icon: 'pi pi-send',
        acceptClass: 'p-button-primary',
        accept: () => router.patch(route('admin.purchase-orders.mark-ordered', props.purchaseOrder.po_id))
    });
};

const receiveGoods = () => {
    confirm.require({
        message: 'Apakah fisik barang sudah benar-benar Anda terima? Sistem akan memotong stok dan menghitung ulang HPP menggunakan metode Landed Cost secara otomatis.',
        header: 'Terima Barang & Injeksi Stok',
        icon: 'pi pi-box',
        acceptClass: 'p-button-success',
        accept: () => router.post(route('admin.purchase-orders.receive', props.purchaseOrder.po_id))
    });
};

const cancelForm = useForm({
    cancel_reason: ''
});
const isCancelModalVisible = ref(false);

const openCancelModal = () => {
    cancelForm.reset();
    isCancelModalVisible.value = true;
};

const submitCancel = () => {
    cancelForm.delete(route('admin.purchase-orders.destroy', props.purchaseOrder.po_id), {
        preserveScroll: true,
        onSuccess: () => {
            isCancelModalVisible.value = false;
        }
    });
};

const forceDeletePO = () => {
    confirm.require({
        message: 'HAPUS PERMANEN PO ini? Data pesanan pembelian dan log pembatalannya akan dihapus secara fisik dari database. Tindakan ini tidak dapat dibatalkan.',
        header: 'Force Delete PO',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.purchase-orders.forceDelete', props.purchaseOrder.po_id))
    });
};

// ==========================================================
// MODAL PEMBAYARAN KELUAR
// ==========================================================
const isPaymentModalOpen = ref(false);

// ==========================================================
// FORM INLINE: INPUT NOMOR FAKTUR SUPPLIER
// ==========================================================
const isEditingInvoice = ref(false);
const invoiceForm = useForm({
    supplier_invoice_number: props.purchaseOrder.supplier_invoice_number || ''
});

const saveInvoiceNumber = () => {
    invoiceForm.post(route('admin.purchase-orders.addSupplierInvoice', props.purchaseOrder.po_id), {
        preserveScroll: true,
        onSuccess: () => {
            isEditingInvoice.value = false;
        }
    });
};

// ==========================================================
// LOGIKA REFUND TUNAI (OVERPAYMENT CASHBACK)
// ==========================================================
const isRefundModalOpen = ref(false);

// State untuk Tabs
const activeTab = ref('payments');

const tabOptions = computed(() => [
    { label: 'Pembayaran & Refund', value: 'payments', icon: Banknote },
    { label: `Retur Pembelian (${props.purchaseOrder.returns?.length || 0})`, value: 'returns', icon: RotateCcw },
    { label: `Penyesuaian (Adjustment) (${props.purchaseOrder.adjustments?.length || 0})`, value: 'adjustments', icon: Calculator }
]);
</script>

<template>
    <Head :title="`Detail PO: ${purchaseOrder.po_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`PO: ${purchaseOrder.po_number}`" subtitle="Rincian pesanan, penerimaan barang, dan status pembayaran.">
            <div class="flex flex-wrap items-center gap-2">
                <ActionMenu :items="actionMenuItems" label="Opsi" />
                <BackButton :href="route('admin.purchase-orders.index')" />
            </div>
        </PageHeader>

        <!-- Dynamic PO Status Tracker (Horizontal Procedural Timeline) -->
        <POStatusTracker 
            :status="purchaseOrder.status" 
            :paymentStatus="purchaseOrder.payment_status" 
            class="mb-6"
        />

        <WorkflowActionCard
            v-if="isDraft || isOrdered || isCancelled"
            :status="purchaseOrder.status"
            :statusBadge="getStatusBadge(purchaseOrder.status)"
            :title="isDraft ? 'Pesanan Masih Draf' : isOrdered ? 'Menunggu Kedatangan Barang' : 'Pesanan Dibatalkan'"
            :description="isDraft ? 'Dokumen ini belum final. Klik tombol proses untuk mengunci pesanan dan bersiap menerima barang.' : isOrdered ? 'Jika fisik barang sudah tiba di gudang, segera konfirmasi untuk menyuntikkan stok dan mencatat Hutang Dagang otomatis.' : 'Dokumen ini telah divoid. Jika sudah ada barang/jurnal yang masuk, sistem telah melakukan Reversal otomatis.'"
            class="mb-6"
        >
            <template #actions>
                <div class="w-full md:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <PrimaryButton 
                        v-if="isDraft" 
                        :icon="Truck" 
                        label="Proses & Pesan Barang" 
                        @click="markAsOrdered" 
                        class="w-full sm:w-auto justify-center"
                    />
                    <PrimaryButton 
                        v-if="isOrdered" 
                        :icon="CheckCircle2" 
                        label="Terima Fisik Barang" 
                        @click="receiveGoods" 
                        class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-sm w-full sm:w-auto justify-center" 
                    />
                </div>
            </template>
        </WorkflowActionCard>

        <!-- Tampilkan log pembatalan khusus jika cancelled -->
        <div v-if="isCancelled && purchaseOrder.cancellation_log" class="mb-6 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 p-4 rounded-lg flex flex-col md:flex-row items-start gap-4 shadow-sm">
            <div class="flex items-start gap-3 flex-1">
                <XCircle class="text-red-500 shrink-0 mt-0.5" />
                <div>
                    <h4 class="font-bold text-red-800 dark:text-red-400">Log Pembatalan</h4>
                    <div class="mt-3 bg-white/60 dark:bg-gray-800/60 p-3 rounded border border-red-100 dark:border-red-900/50 text-sm">
                        <div class="grid grid-cols-[100px_1fr] gap-1">
                            <span class="text-red-800/70 dark:text-red-400/70 font-medium">Dibatalkan Oleh:</span>
                            <span class="text-red-900 dark:text-red-300 font-bold">{{ purchaseOrder.cancellation_log.user?.full_name || 'Sistem' }}</span>
                            
                            <span class="text-red-800/70 dark:text-red-400/70 font-medium">Tanggal Batal:</span>
                            <span class="text-red-900 dark:text-red-300">{{ new Date(purchaseOrder.cancellation_log.created_at).toLocaleString('id-ID') }}</span>
                            
                            <span class="text-red-800/70 dark:text-red-400/70 font-medium">Alasan:</span>
                            <span class="text-red-900 dark:text-red-300 italic">"{{ purchaseOrder.cancellation_log.cancel_reason }}"</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <Modal :show="isCancelModalVisible" @close="isCancelModalVisible = false" maxWidth="md">
            <div class="p-6">
                <div class="flex items-center gap-3 mb-4 text-red-600">
                    <XCircle class="w-8 h-8" />
                    <h2 class="text-lg font-bold">Batalkan Purchase Order</h2>
                </div>
                
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                    Tindakan ini akan melepaskan nomor seri dokumen untuk dapat digunakan kembali, menarik kembali stok jika sudah diterima, dan membalikkan (reverse) jurnal akuntansi terkait.
                </p>

                <form @submit.prevent="submitCancel">
                    <div class="mb-4">
                        <TextareaInput 
                            v-model="cancelForm.cancel_reason" 
                            label="Alasan Pembatalan *" 
                            placeholder="Contoh: Batal pesan dari supplier, salah input data..." 
                            :rows="3"
                            :errorMessage="cancelForm.errors.cancel_reason"
                            required
                        />
                    </div>
                    
                    <div class="flex justify-end gap-3 mt-6">
                        <SecondaryButton type="button" @click="isCancelModalVisible = false" label="Tutup" />
                        <PrimaryButton 
                            type="submit" 
                            label="Konfirmasi Batal" 
                            :icon="XCircle"
                            :isLoading="cancelForm.processing"
                            class="!bg-red-600 hover:!bg-red-700 !border-red-600"
                        />
                    </div>
                </form>
            </div>
        </Modal>

        <div class="flex flex-col gap-6 pb-20">
            
            <CardWrapper>
                <CardSection title="Kredensial Dokumen & Supplier" :icon="FileText">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        
                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <span class="text-gray-500">No. PO Sistem:</span>
                                <span class="font-bold text-gray-900 dark:text-white font-mono">{{ purchaseOrder.po_number }}</span>
                            </div>
                            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center border-b border-gray-100 dark:border-gray-800 pb-2 gap-2">
                                <span class="text-gray-500">No. Faktur Vendor:</span>
                                
                                <div v-if="!isEditingInvoice" class="flex items-center gap-2">
                                    <span v-if="purchaseOrder.supplier_invoice_number" class="font-bold text-blue-600 dark:text-blue-400 font-mono">{{ purchaseOrder.supplier_invoice_number }}</span>
                                    <span v-else class="text-gray-400 italic text-xs">Belum diinput</span>
                                    
                                    <button v-if="!isCancelled" @click="isEditingInvoice = true" class="text-[10px] font-bold text-blue-600 hover:text-blue-800 bg-blue-50 px-1.5 py-0.5 rounded border border-blue-200 transition-colors dark:bg-blue-900/30 dark:border-blue-800 dark:text-blue-400 flex items-center gap-1">
                                        <Edit :size="10" /> Edit
                                    </button>
                                </div>
                                
                                <div v-else class="flex items-center gap-1 w-full sm:w-auto">
                                    <input type="text" v-model="invoiceForm.supplier_invoice_number" class="text-xs p-1 px-2 border border-blue-300 rounded focus:ring-blue-500 dark:bg-gray-900 dark:border-gray-600 dark:text-white w-full sm:w-32 shadow-sm outline-none" placeholder="Ketik nomor..." @keyup.enter="saveInvoiceNumber">
                                    
                                    <button @click="saveInvoiceNumber" :disabled="invoiceForm.processing" class="p-1 bg-green-100 text-green-700 rounded border border-green-300 hover:bg-green-200 transition-colors shrink-0 disabled:opacity-50" title="Simpan">
                                        <CheckCircle2 :size="14" />
                                    </button>
                                    
                                    <button @click="isEditingInvoice = false" type="button" class="p-1 bg-gray-100 text-gray-600 rounded border border-gray-300 hover:bg-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 transition-colors shrink-0" title="Batal">
                                        <XCircle :size="14" />
                                    </button>
                                </div>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <span class="text-gray-500">Tanggal Pesanan:</span>
                                <span class="font-semibold text-gray-800 dark:text-gray-200">{{ formatDate(purchaseOrder.order_date) }}</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <span class="text-gray-500">Tenggat Waktu Bayar:</span>
                                <span class="font-semibold text-gray-800 dark:text-gray-200">{{ purchaseOrder.due_date ? formatDate(purchaseOrder.due_date) : '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Diminta Oleh (Admin):</span>
                                <span class="font-semibold text-gray-800 dark:text-gray-200">{{ purchaseOrder.requester ? `${purchaseOrder.requester.first_name} ${purchaseOrder.requester.last_name || ''}`.trim() : 'Sistem Default' }}</span>
                            </div>
                        </div>

                        <!-- KOTAK UNGU: INFORMASI SUPPLIER -->
                        <div class="p-4 bg-purple-50 dark:bg-purple-900/10 rounded-lg border border-purple-200 dark:border-purple-800 shadow-sm text-sm h-full flex flex-col justify-between">
                            <div>
                                <p class="text-purple-600 dark:text-purple-400 text-[10px] font-bold uppercase tracking-widest mb-3 flex items-center gap-1.5 border-b border-purple-200 dark:border-purple-800/50 pb-2">
                                    <Contact :size="14" /> Tujuan Supplier (Vendor)
                                </p>
                                <div class="font-bold text-lg text-gray-900 dark:text-white mb-3">{{ purchaseOrder.supplier?.supplier_name }}</div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <p class="font-medium text-gray-800 dark:text-gray-200 flex items-start gap-2">
                                        <User class="text-gray-400 shrink-0 mt-0.5" :size="16" /> 
                                        <span class="leading-tight">{{ purchaseOrder.supplier?.person_in_charge || 'Tidak ada PIC' }} <br><span class="text-gray-500 text-xs">{{ purchaseOrder.supplier?.phone_number || '-' }}</span></span>
                                    </p>
                                    <p class="text-gray-600 dark:text-gray-400 flex items-start gap-2 text-xs leading-snug">
                                        <CreditCard class="text-gray-400 shrink-0" :size="16" /> 
                                        <span class="font-mono mt-0.5">NPWP: <br>{{ purchaseOrder.supplier?.npwp || '-' }}</span>
                                    </p>
                                    <p class="text-gray-600 dark:text-gray-400 flex items-start gap-2 text-xs leading-snug sm:col-span-2 border-t border-purple-100 dark:border-purple-800/50 pt-2">
                                        <Landmark class="text-gray-400 shrink-0" :size="16" /> 
                                        <span>Rekening: <strong>{{ purchaseOrder.supplier?.bank_name || 'Bank -' }}</strong> ({{ purchaseOrder.supplier?.account_number || '-' }})</span>
                                    </p>
                                </div>
                            </div>
                            
                            <!-- TAMBAHAN: INDIKATOR SALDO SUPPLIER DI HALAMAN PO -->
                            <div class="mt-4 pt-3 border-t border-purple-200 dark:border-purple-800/50 space-y-1.5">
                                <div class="flex justify-between items-center text-xs">
                                    <span class="text-purple-700 dark:text-purple-400 font-medium">Deposit Aktif:</span>
                                    <span class="font-black text-amber-600 dark:text-amber-500">{{ formatCurrency(purchaseOrder.supplier?.balance) }}</span>
                                </div>
                                <div v-if="purchaseOrder.supplier?.pending_balance > 0" class="flex justify-between items-center text-xs">
                                    <span class="text-gray-500 flex items-center gap-1"><Lock :size="12" /> Saldo Tertahan:</span>
                                    <span class="font-bold text-gray-600 dark:text-gray-400">{{ formatCurrency(purchaseOrder.supplier?.pending_balance) }}</span>
                                </div>
                            </div>
                        </div>

                    </div>
                </CardSection>
            </CardWrapper>

            <CardWrapper>
                <CardSection title="Rincian Barang yang Dipesan" :icon="ShoppingCart">
                    
                    <div class="hidden md:block overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg mt-2 custom-scrollbar">
                        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
                            <thead class="text-[11px] text-gray-700 uppercase bg-gray-100 dark:bg-gray-800 dark:text-gray-300">
                                <tr>
                                    <th class="px-4 py-3 border-b dark:border-gray-700 w-10 text-center">#</th>
                                    <th class="px-4 py-3 border-b dark:border-gray-700">Produk</th>
                                    <th class="px-4 py-3 border-b dark:border-gray-700 text-center border-x border-gray-200 dark:border-gray-700">Kuantitas</th>
                                    <th class="px-4 py-3 border-b dark:border-gray-700 text-right">Harga Beli</th>
                                    <th class="px-4 py-3 border-b dark:border-gray-700 text-center">Diskon Bertingkat</th>
                                    <th class="px-4 py-3 border-b dark:border-gray-700 text-right font-bold text-gray-900 dark:text-gray-200">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                <tr v-for="(item, index) in purchaseOrder.items" :key="item.item_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                                    <td class="px-4 py-3 text-center text-xs font-bold text-gray-400">{{ index + 1 }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-gray-900 dark:text-white">{{ item.product?.product_name }}</div>
                                        <div class="text-[10px] font-mono text-gray-500 mt-0.5 bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 w-fit rounded">{{ item.product?.product_code }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-center font-bold text-gray-900 dark:text-white border-x border-gray-100 dark:border-gray-800 bg-gray-50/30 dark:bg-gray-800/10">
                                        {{ item.quantity }} <span class="text-[10px] text-gray-400 font-normal ml-0.5 uppercase">{{ item.product?.unit?.name || 'Unit' }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right">{{ formatCurrency(item.price_per_unit) }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <div v-if="item.discounts && item.discounts.length > 0" class="flex items-center justify-center gap-1">
                                            <span v-for="(disc, dIdx) in item.discounts" :key="dIdx" class="text-[10px] bg-red-50 text-red-600 border border-red-200 px-1.5 py-0.5 rounded dark:bg-red-900/30 dark:border-red-800 font-bold">
                                                {{ disc.percentage }}%
                                            </span>
                                        </div>
                                        <span v-else class="text-gray-300">-</span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-black text-gray-900 dark:text-white text-base">{{ formatCurrency(item.subtotal) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="md:hidden space-y-3 mt-4">
                        <div v-for="(item, index) in purchaseOrder.items" :key="item.item_id" class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg bg-gray-50/50 dark:bg-gray-800/30 shadow-sm">
                            <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 border-b border-gray-200 dark:border-gray-700 pb-1">ITEM #{{ index + 1 }}</div>
                            <div class="font-bold text-sm text-gray-900 dark:text-white mb-1">{{ item.product?.product_name }}</div>
                            <div class="text-[10px] font-mono text-gray-500 mb-3">{{ item.product?.product_code }}</div>
                            
                            <div class="grid grid-cols-2 gap-2 text-xs mb-3 bg-white dark:bg-gray-900 p-2 rounded-lg border border-gray-100 dark:border-gray-800">
                                <div class="flex flex-col">
                                    <span class="text-gray-500 mb-0.5">Qty</span>
                                    <span class="font-bold">{{ item.quantity }} {{ item.product?.unit?.name || 'Unit' }}</span>
                                </div>
                                <div class="flex flex-col text-right">
                                    <span class="text-gray-500 mb-0.5">Harga Satuan</span>
                                    <span class="font-medium">{{ formatCurrency(item.price_per_unit) }}</span>
                                </div>
                            </div>
                            
                            <div v-if="item.discounts && item.discounts.length > 0" class="flex justify-between items-center text-xs mb-2">
                                <span class="text-gray-500">Diskon</span>
                                <span class="text-[10px] bg-red-50 text-red-600 border border-red-200 px-1.5 py-0.5 rounded font-bold">{{ item.discounts.map(d => d.percentage + '%').join(' + ') }}</span>
                            </div>
                            <div class="flex justify-between items-center pt-2 mt-2 border-t border-gray-200 dark:border-gray-700 text-gray-900 dark:text-white">
                                <span class="text-xs font-bold uppercase text-gray-500">Subtotal</span>
                                <span class="font-black text-base">{{ formatCurrency(item.subtotal) }}</span>
                            </div>
                        </div>
                    </div>

                </CardSection>
            </CardWrapper>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                
                <div class="lg:col-span-5 space-y-6 flex flex-col">
                    <CardWrapper>
                        <CardSection title="Catatan & Ketentuan" :icon="FileText">
                            <div class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300 min-h-[100px] whitespace-pre-wrap">
                                {{ purchaseOrder.notes || 'Tidak ada catatan yang dilampirkan.' }}
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper class="flex-1">
                        <CardSection title="Rincian Biaya Tambahan" :icon="Truck">
                            <div v-if="purchaseOrder.additionalCosts && purchaseOrder.additionalCosts.length > 0" class="space-y-3">
                                <div v-for="cost in purchaseOrder.additionalCosts" :key="cost.id" class="flex justify-between items-center p-3 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg text-sm shadow-sm">
                                    <span class="text-gray-600 dark:text-gray-400">{{ cost.description }}</span>
                                    <span class="font-bold text-blue-600 dark:text-blue-400">{{ formatCurrency(cost.amount) }}</span>
                                </div>
                            </div>
                            <div v-else class="text-center py-6 text-xs text-gray-400 italic bg-gray-50 dark:bg-gray-800/30 rounded-lg border border-dashed border-gray-200 dark:border-gray-700">
                                Tidak ada tagihan ongkir atau asuransi tambahan.
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <CardWrapper class="lg:col-span-7 h-fit">
                    <div class="relative w-full h-1.5" :class="{
                        'bg-green-500': purchaseOrder.payment_status === 'paid',
                        'bg-yellow-400': purchaseOrder.payment_status === 'partially_paid',
                        'bg-red-500': purchaseOrder.payment_status === 'unpaid'
                    }"></div>

                    <CardSection title="Kalkulasi Akhir Pembelian" :icon="Calculator" class="bg-gray-50/50 dark:bg-gray-800/30">
                        <div class="space-y-3 text-sm">
                            
                            <div class="flex justify-between text-gray-600 dark:text-gray-400">
                                <span>Subtotal Barang (Gross)</span>
                                <span class="font-bold">{{ formatCurrency(purchaseOrder.subtotal) }}</span>
                            </div>
                            
                            <div class="flex justify-between text-red-600 dark:text-red-400 mt-2">
                                <span>
                                    Diskon Global 
                                    <span v-if="purchaseOrder.apply_disc_fee && purchaseOrder.disc_fee_percent > 0">
                                        ({{ parseFloat(purchaseOrder.disc_fee_percent) }}%)
                                    </span>
                                </span>
                                <span class="font-bold">- {{ formatCurrency(purchaseOrder.disc_fee_amount) }}</span>
                            </div>

                            <div class="flex justify-between text-orange-600 dark:text-orange-400">
                                <span>Pembulatan Harga</span>
                                <span class="font-bold">- {{ formatCurrency(purchaseOrder.rounding_discount_amount) }}</span>
                            </div>

                            <Divider class="!my-2" />
                            
                            <div class="flex justify-between items-center">
                                <span class="text-gray-500 text-xs uppercase tracking-wider flex items-center gap-1.5">
                                    DPP 
                                    <span v-if="purchaseOrder.use_custom_dpp_factor" class="bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400 text-[10px] px-1.5 py-0.5 rounded font-mono font-bold normal-case tracking-normal">
                                        Rasio: {{ decimalToFraction(purchaseOrder.custom_dpp_factor) }}
                                    </span>
                                </span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ formatCurrency(purchaseOrder.dpp) }}</span>
                            </div>
                            
                            <div class="flex justify-between items-center mt-1">
                                <span class="text-gray-500">PPN ({{ purchaseOrder.tax ? purchaseOrder.tax.rate : 0 }}%)</span>
                                <span class="font-bold text-indigo-600 dark:text-indigo-400">+ {{ formatCurrency(purchaseOrder.ppn) }}</span>
                            </div>

                            <!-- INFO DETIL PAJAK MASUKAN (PKP vs Non-PKP) -->
                            <div v-if="purchaseOrder.ppn > 0" class="p-3 bg-indigo-50/50 dark:bg-indigo-950/20 border border-indigo-100 dark:border-indigo-900 rounded-lg text-xs leading-relaxed mt-2 text-indigo-800 dark:text-indigo-300">
                                <div class="flex items-center gap-1.5 font-bold mb-1">
                                    <ShieldCheck :size="14" class="text-indigo-600 dark:text-indigo-400 shrink-0" />
                                    <span>Status Jurnal PPN Masukan</span>
                                </div>
                                <div v-if="vatInConfigured">
                                    <p>Sistem mencatat dengan <strong class="font-extrabold">Standar Perusahaan PKP</strong>:</p>
                                    <ul class="list-disc list-inside mt-1 space-y-0.5 font-mono text-[10px]">
                                        <li>Persediaan Barang Dagang (Debit): {{ formatCurrency(purchaseOrder.grand_total - purchaseOrder.ppn) }}</li>
                                        <li>PPN Masukan (Debit): {{ formatCurrency(purchaseOrder.ppn) }}</li>
                                    </ul>
                                    <p class="text-[10px] text-gray-500 mt-1 dark:text-gray-400">Pajak dipisahkan dari HPP dan dapat dikreditkan.</p>
                                </div>
                                <div v-else>
                                    <p>Sistem mencatat dengan <strong class="font-extrabold">Standar Perusahaan Non-PKP</strong>:</p>
                                    <ul class="list-disc list-inside mt-1 space-y-0.5 font-mono text-[10px]">
                                        <li>Persediaan Barang (Debit): {{ formatCurrency(purchaseOrder.grand_total) }}</li>
                                    </ul>
                                    <p class="text-[10px] text-orange-600 dark:text-orange-400 mt-1">Pajak diserap seutuhnya ke dalam nilai HPP barang.</p>
                                </div>
                            </div>

                            <div class="flex justify-between items-center text-blue-700 dark:text-blue-400 pt-2 mt-2 border-t border-dashed border-gray-200 dark:border-gray-700">
                                <span class="font-medium text-xs">Total Biaya Tambahan</span>
                                <span class="font-bold">+ {{ formatCurrency(purchaseOrder.additionalCosts ? purchaseOrder.additionalCosts.reduce((sum, c) => sum + parseFloat(c.amount), 0) : 0) }}</span>
                            </div>
                            
                        </div>
                    </CardSection>
                    
                    <div class="p-6 bg-white dark:bg-gray-900 border-t-2 border-gray-900 dark:border-gray-500">
                        <div class="flex justify-between items-center mb-4">
                            <span class="text-base font-black text-gray-900 dark:text-white uppercase tracking-widest">Grand Total</span>
                            <span class="text-3xl font-black text-blue-600 dark:text-blue-500">{{ formatCurrency(purchaseOrder.grand_total) }}</span>
                        </div>

                        <div class="pt-4 border-t border-gray-100 dark:border-gray-800 space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-xs font-bold text-gray-500 uppercase tracking-widest">Total Dibayar</span>
                                <span class="font-bold text-green-600">{{ formatCurrency(purchaseOrder.amount_paid) }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-xs font-bold text-gray-500 uppercase tracking-widest">Sisa Tagihan</span>
                                <span class="font-black text-lg" :class="remainingBalance <= 0 ? 'text-green-500' : 'text-red-500'">{{ formatCurrency(remainingBalance) }}</span>
                            </div>

                            <div class="mt-4 pt-2">
                                <div v-if="purchaseOrder.payment_status === 'paid'" class="w-full py-2 bg-green-50 text-green-700 font-bold text-sm uppercase tracking-widest rounded-lg border border-green-200 flex items-center justify-center gap-2 dark:bg-green-900/30 dark:border-green-800 dark:text-green-400">
                                    <ShieldCheck :size="16" /> LUNAS
                                </div>
                                <div v-else-if="purchaseOrder.payment_status === 'partially_paid'" class="w-full py-2 bg-yellow-50 text-yellow-700 font-bold text-sm uppercase tracking-widest rounded-lg border border-yellow-200 flex items-center justify-center gap-2 dark:bg-yellow-900/30 dark:border-yellow-800 dark:text-yellow-400">
                                    <AlertTriangle :size="16" /> DIBAYAR SEBAGIAN
                                </div>
                                <div v-else class="w-full py-2 bg-red-50 text-red-700 font-bold text-sm uppercase tracking-widest rounded-lg border border-red-200 flex items-center justify-center gap-2 dark:bg-red-900/30 dark:border-red-800 dark:text-red-400">
                                    <XCircle :size="16" /> BELUM DIBAYAR
                                </div>
                            </div>
                        </div>
                    </div>
                </CardWrapper>

            </div>

            <CardWrapper>
                <div class="p-6">
                    <div class="flex justify-start border-b border-gray-100 dark:border-gray-800 pb-4 mb-6">
                        <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    </div>
                    
                    <!-- INFO BANNER: Kelebihan Bayar -->
                    <div v-if="purchaseOrder.available_overpayment > 0" class="mb-6 p-4 bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900 rounded-lg flex items-start gap-3 shadow-sm text-sm">
                        <AlertTriangle class="text-amber-600 dark:text-amber-400 shrink-0 mt-0.5 animate-pulse" :size="18" />
                        <div>
                            <h4 class="font-bold text-amber-800 dark:text-amber-400">Terdeteksi Kelebihan Bayar (Overpayment)</h4>
                            <p class="text-xs text-amber-700 dark:text-amber-500 mt-1 leading-relaxed">
                                Terdapat kelebihan pembayaran sebesar <strong class="text-amber-800 dark:text-amber-300 font-extrabold">{{ formatCurrency(purchaseOrder.available_overpayment) }}</strong> pada dokumen Purchase Order ini.
                                Saldo kelebihan bayar ini secara otomatis disimpan sebagai deposit supplier dan siap dicairkan sewaktu-waktu. 
                                Anda dapat mengklik tombol <strong>"Proses Refund"</strong> di tab Pembayaran di bawah untuk menarik tunai saldo ini ke rekening Kas/Bank perusahaan Anda.
                            </p>
                        </div>
                    </div>

                    <div v-if="activeTab === 'payments'">
                        <TabPayments 
                            :purchaseOrder="purchaseOrder" 
                            :refunds="refunds" 
                            :cancelledPayments="cancelledPayments"
                            :remainingBalance="remainingBalance" 
                            :isCompleted="isCompleted" 
                            :isCancelled="isCancelled"
                            @openPayment="isPaymentModalOpen = true"
                            @openRefund="isRefundModalOpen = true"
                        />
                    </div>

                    <div v-else-if="activeTab === 'returns'">
                        <TabReturns :purchaseOrder="purchaseOrder" :isCompleted="isCompleted" :isCancelled="isCancelled" />
                    </div>

                    <div v-else-if="activeTab === 'adjustments'">
                        <TabAdjustments :purchaseOrder="purchaseOrder" :isCancelled="isCancelled" />
                    </div>
                </div>
            </CardWrapper>

        </div>

        <PaymentModal 
            v-model:show="isPaymentModalOpen" 
            :selectedPOs="[purchaseOrder]"
            :supplierId="purchaseOrder.supplier_id"
            :supplierBalance="purchaseOrder.supplier?.balance || 0"
            :paymentMethods="paymentMethods"
            :companyBankAccounts="companyBankAccounts"
        />

        <RefundModal 
            v-model:show="isRefundModalOpen"
            :poId="purchaseOrder.po_id"
            :availableOverpayment="purchaseOrder.available_overpayment"
            :companyBankAccounts="companyBankAccounts"
        />
    </AuthenticatedLayout>
</template>

