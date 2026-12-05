<script setup>
import { ref } from 'vue';
import { useConfirm } from "primevue/useconfirm";
import { router } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import { Banknote, Clock, Trash2, FileText, Undo2, Plus, AlertTriangle, Eye } from 'lucide-vue-next';
import PaymentDetailModal from '@/Admin/Pages/Shared/PaymentDetailModal.vue';

const props = defineProps({
    invoice: Object,
    refunds: Array,
    cancelledPayments: Array,
    sisaTagihan: Number,
    isDraft: Boolean,
    isPendingApproval: Boolean,
    isCancelled: Boolean,
});

const emit = defineEmits(['openPayment', 'openRefund']);
const confirm = useConfirm();

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const showCancelModal = ref(false);
const cancelReason = ref('');
const paymentIdToCancel = ref(null);

const showDetailModal = ref(false);
const selectedPayment = ref(null);

const openPaymentDetail = (payment) => {
    selectedPayment.value = payment;
    showDetailModal.value = true;
};

const closePaymentDetail = () => {
    showDetailModal.value = false;
    setTimeout(() => {
        selectedPayment.value = null;
    }, 300);
};

const deletePayment = (paymentId) => {
    paymentIdToCancel.value = paymentId;
    cancelReason.value = '';
    showCancelModal.value = true;
};

const executeDeletePayment = () => {
    if (cancelReason.value.trim() === '') {
        return;
    }
    router.delete(route('admin.payments.destroy', paymentIdToCancel.value), {
        data: { cancel_reason: cancelReason.value.trim() },
        onSuccess: () => {
            showCancelModal.value = false;
        }
    });
};

const cancelRefund = (encodedJournalId) => {
    confirm.require({
        message: 'Batalkan pencairan refund tunai ini? Uang dan Saldo Klien dikembalikan secara sistem.',
        header: 'Batalkan Refund',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.invoices.cancel-refund', {
            invoice: props.invoice.invoice_id,
            encoded_journal_id: encodedJournalId
        }))
    });
};

const paySnapSession = () => {
    if (window.snap) {
        window.snap.pay(props.invoice.pending_snap_token);
    }
};

const cancelSnapSession = () => {
    confirm.require({
        message: 'Batalkan sesi pembayaran Gateway (Midtrans) yang menggantung ini? Sesi lama akan dihapus dan Anda bisa menginput pembayaran baru.',
        header: 'Batalkan Sesi Gateway',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.post(route('admin.invoices.reset-token', props.invoice.invoice_id))
    });
};
</script>

<template>
    <div class="space-y-4">
        <!-- HEADER DENGAN ACTION BUTTONS (SEPERTI PO) -->
        <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-3 mb-4">
            <div>
                <h4 class="font-bold text-gray-900 dark:text-white">Riwayat Transaksi Kas</h4>
                <p class="text-xs text-gray-500 mt-0.5">Daftar rekaman pembayaran dari klien untuk faktur ini.</p>
            </div>
            <div class="flex flex-wrap gap-2 sm:shrink-0">
                <PrimaryButton 
                    v-if="invoice.available_overpayment > 0" 
                    label="Proses Refund Tunai" 
                    :icon="Undo2"
                    @click="$emit('openRefund')" 
                    class="!text-xs !py-1.5 !bg-amber-600 hover:!bg-amber-700 !border-amber-600 justify-center w-full sm:w-auto" 
                />
                <PrimaryButton 
                    v-if="sisaTagihan > 0 && !isDraft && !isPendingApproval && !isCancelled && !invoice.pending_snap_token" 
                    :icon="Plus" 
                    label="Catat Pembayaran Baru" 
                    @click="$emit('openPayment')" 
                    class="!text-xs !py-1.5 justify-center w-full sm:w-auto" 
                />
            </div>
        </div>

        <!-- WARNING BANNER: SESI MIDTRANS GATEWAY MENGGANTUNG -->
        <div v-if="invoice.pending_snap_token" class="p-4 bg-orange-50 dark:bg-orange-950/20 border border-orange-200 dark:border-orange-900 rounded-lg mb-4 text-sm text-orange-800 dark:text-orange-300 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-sm">
            <div class="flex items-start gap-3">
                <AlertTriangle class="text-orange-600 dark:text-orange-400 shrink-0 mt-0.5 animate-pulse" :size="18" />
                <div class="text-left">
                    <p class="font-bold">Terdapat sesi Gateway (Midtrans) yang masih menggantung.</p>
                    <p class="text-xs text-orange-700 dark:text-orange-400 mt-0.5">Lanjutkan pembayaran dengan Snap UI atau batalkan sesi ini untuk merekam pembayaran manual.</p>
                </div>
            </div>
            <div class="flex gap-2 w-full sm:w-auto shrink-0">
                <SecondaryButton label="Batalkan Sesi" class="w-full sm:w-auto justify-center !text-xs !text-red-600 !border-red-200" @click="cancelSnapSession" />
                <PrimaryButton label="Lanjutkan Bayar" class="w-full sm:w-auto justify-center !text-xs !bg-orange-600 hover:!bg-orange-700 !border-orange-600" @click="paySnapSession" />
            </div>
        </div>

        <!-- DAFTAR PEMBAYARAN -->
        <div v-if="(!invoice.payments || invoice.payments.length === 0)" class="text-center py-8 text-gray-500 text-sm italic border border-dashed rounded-lg dark:border-gray-700">
            <Banknote :size="48" class="mx-auto mb-3 opacity-20" />
            <p>Tidak ada rekaman data pembayaran.</p>
        </div>
        <div v-else class="space-y-3">
            <div v-for="item in invoice.payments" :key="item.payment_id" class="flex flex-col sm:flex-row sm:items-center justify-between p-4 bg-gray-50 dark:bg-gray-800/30 rounded-lg border border-gray-200 dark:border-gray-700 gap-4 shadow-sm transition-colors hover:border-green-300 dark:hover:border-green-800">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-green-100 text-green-600 dark:bg-green-900/30 dark:text-green-400 flex items-center justify-center shrink-0">
                        <Banknote :size="20" />
                    </div>
                    <div class="flex flex-col gap-1 w-full">
                        <div class="flex items-center gap-3">
                            <span class="font-bold text-lg text-gray-900 dark:text-white">{{ formatCurrency(item.amount) }}</span>
                            <span v-if="item.status === 'completed'" class="text-[9px] bg-green-100 text-green-700 border border-green-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-green-900/30 dark:border-green-800 dark:text-green-400">Berhasil</span>
                            <span v-else-if="item.status === 'pending_verification'" class="text-[9px] bg-yellow-100 text-yellow-700 border border-yellow-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-yellow-900/30 dark:border-yellow-800 dark:text-yellow-400">Menunggu Kliring</span>
                            <span v-if="item.bulk_invoice_payment_id" class="text-[9px] bg-purple-100 text-purple-700 border border-purple-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-purple-900/30 dark:border-purple-800 dark:text-purple-400">Bayar Massal</span>
                        </div>
                        <span class="text-xs text-gray-600 dark:text-gray-400 flex flex-wrap items-center gap-1.5">
                            <Clock :size="12" class="text-gray-400"/> {{ formatDate(item.payment_date) }} &bull; 
                            Via: <strong class="text-gray-800 dark:text-gray-300">{{ item.bulk_payment ? ('Kas/Bank (Bulk #' + item.bulk_payment.payment_number + ')') : (item.payment_method?.name || 'Saldo Deposit') }}</strong>
                            <template v-if="item.reference_number || item.transaction_id">
                                &bull; Ref: <span class="font-mono text-gray-500">{{ item.reference_number || item.transaction_id }}</span>
                            </template>
                        </span>
                        <span class="text-[10px] text-gray-500 mt-1 italic leading-tight">Penerima: {{ item.received_by?.full_name || 'Gateway (Auto)' }}</span>
                        <span v-if="item.notes" class="text-[10px] text-gray-500 mt-1 italic leading-tight">{{ item.notes }}</span>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 sm:shrink-0 w-full sm:w-auto border-t sm:border-t-0 border-gray-200 dark:border-gray-700 pt-3 sm:pt-0 mt-2 sm:mt-0">
                    <button @click="openPaymentDetail(item)" class="flex-1 sm:flex-none p-2 text-emerald-600 bg-emerald-50 border border-emerald-200 rounded-lg hover:bg-emerald-100 dark:bg-emerald-900/30 dark:border-emerald-800 dark:hover:bg-emerald-900/50 transition-colors" title="Lihat Detail Pembayaran">
                        <Eye :size="16" class="mx-auto" />
                    </button>
                    <a v-if="item.proof_of_payment_path" :href="'/private-files/' + item.proof_of_payment_path" target="_blank" class="flex-1 sm:flex-none text-center p-2 text-blue-600 bg-blue-50 border border-blue-200 rounded-lg hover:bg-blue-100 dark:bg-blue-900/30 dark:border-blue-800 dark:hover:bg-blue-900/50 transition-colors" title="Lihat Bukti Transfer">
                        <FileText :size="16" class="mx-auto" />
                    </a>
                    <button @click="deletePayment(item.payment_id)" class="flex-1 sm:flex-none p-2 text-red-600 bg-red-50 border border-red-200 rounded-lg hover:bg-red-100 dark:bg-red-900/30 dark:border-red-800 dark:hover:bg-red-900/50 transition-colors" title="Batalkan/Hapus Pembayaran">
                        <Trash2 :size="16" class="mx-auto" />
                    </button>
                </div>
            </div>
        </div>

        <!-- RIWAYAT PENCAIRAN REFUND TUNAI (SEPERTI PO) -->
        <div v-if="refunds && refunds.length > 0" class="mt-6 pt-6 border-t border-gray-100 dark:border-gray-800">
            <h5 class="text-sm font-bold text-gray-700 dark:text-gray-300 mb-3 flex items-center gap-1.5">
                <Undo2 :size="16" class="text-blue-500" /> Riwayat Pencairan Refund Tunai
            </h5>
            <div class="space-y-3">
                <div v-for="refItem in refunds" :key="refItem.journal_group_id" class="flex flex-col sm:flex-row sm:items-center justify-between p-4 bg-blue-50/30 dark:bg-blue-900/10 rounded-lg border border-blue-100 dark:border-blue-900/30 gap-4 shadow-sm">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-full bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400 flex items-center justify-center shrink-0">
                            <Undo2 :size="20" />
                        </div>
                        <div class="flex flex-col gap-1 w-full">
                            <div class="flex items-center gap-3">
                                <span class="font-bold text-lg text-gray-900 dark:text-white">{{ formatCurrency(refItem.amount) }}</span>
                                <span class="text-[9px] bg-blue-100 text-blue-700 border border-blue-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-blue-900/30 dark:border-blue-800 dark:text-blue-400">Dicairkan</span>
                            </div>
                            <span class="text-xs text-gray-600 dark:text-gray-400">
                                Tanggal: <strong>{{ formatDate(refItem.transaction_date) }}</strong> &bull; Ref: <span class="font-mono text-gray-500">{{ refItem.journal_group_id }}</span>
                            </span>
                            <span v-if="refItem.description" class="text-[10px] text-gray-500 italic mt-0.5">{{ refItem.description }}</span>
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-2 sm:shrink-0 w-full sm:w-auto border-t sm:border-t-0 border-gray-200 dark:border-gray-700 pt-3 sm:pt-0 mt-2 sm:mt-0">
                        <button @click="cancelRefund(refItem.encoded_journal_id)" class="flex-1 sm:flex-none p-2 text-red-600 bg-red-50 border border-red-200 rounded-lg hover:bg-red-100 dark:bg-red-900/30 dark:border-red-800 dark:hover:bg-red-900/50 transition-colors" title="Batalkan Refund">
                            <Trash2 :size="16" class="mx-auto" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIWAYAT PEMBATALAN PEMBAYARAN -->
        <div v-if="cancelledPayments && cancelledPayments.length > 0" class="mt-6 pt-6 border-t border-gray-100 dark:border-gray-800">
            <h5 class="text-sm font-bold text-gray-700 dark:text-gray-300 mb-3 flex items-center gap-1.5">
                <AlertTriangle :size="16" class="text-red-500" /> Riwayat Pembatalan Pembayaran
            </h5>
            <div class="space-y-3">
                <div v-for="log in cancelledPayments" :key="log.id" class="flex flex-col p-4 bg-red-50/30 dark:bg-red-900/10 rounded-lg border border-red-100 dark:border-red-900/30 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-red-800 dark:text-red-400 uppercase tracking-wider">Dibatalkan Oleh: {{ log.user_name }}</span>
                        <span class="text-[10px] text-gray-500 flex items-center gap-1"><Clock :size="10"/> {{ log.created_at }}</span>
                    </div>
                    <p class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed">{{ log.description }}</p>
                </div>
            </div>
        </div>
        
        <!-- Modal Alasan Pembatalan -->
        <BottomSheet :show="showCancelModal" header="Alasan Pembatalan Pembayaran" maxWidth="md" @close="showCancelModal = false">
            <div class="p-6">
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Silakan masukkan alasan pembatalan pembayaran ini untuk keperluan riwayat (tracing) sistem.</p>
                <TextInput v-model="cancelReason" label="Alasan Pembatalan (Wajib)" autofocus required placeholder="Cth: Salah input nominal bank..." />
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton label="Batal" @click="showCancelModal = false" />
                    <PrimaryButton label="Hapus Pembayaran" :icon="Trash2" severity="danger" class="!bg-red-600 hover:!bg-red-700 !border-red-600" @click="executeDeletePayment" />
                </div>
            </div>
        </BottomSheet>

        <!-- Modal Detail Pembayaran -->
        <PaymentDetailModal 
            :show="showDetailModal" 
            :payment="selectedPayment" 
            @close="closePaymentDetail" 
        />
    </div>
</template>

