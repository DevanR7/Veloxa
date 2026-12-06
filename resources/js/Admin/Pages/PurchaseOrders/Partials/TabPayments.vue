<script setup>
import { ref } from "vue";
import { useConfirm } from "primevue/useconfirm";
import { router } from "@inertiajs/vue3";
import PrimaryButton from "@/Components/UI/PrimaryButton.vue";
import SecondaryButton from "@/Components/UI/SecondaryButton.vue";
import Modal from "@/Components/UI/Modal.vue";
import TextInput from "@/Components/Form/TextInput.vue";
import {
    Banknote,
    Plus,
    Undo2,
    Clock,
    FileText,
    Trash2,
    RotateCcw,
    AlertTriangle,
    Eye,
} from "lucide-vue-next";
import PaymentDetailModal from "@/Admin/Pages/Shared/PaymentDetailModal.vue";

const props = defineProps({
    purchaseOrder: Object,
    refunds: Array,
    cancelledPayments: Array,
    remainingBalance: Number,
    isCompleted: Boolean,
    isCancelled: Boolean,
});

const emit = defineEmits(["openPayment", "openRefund"]);
const confirm = useConfirm();

const formatCurrency = (val) =>
    new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
    }).format(val || 0);
const formatDate = (dateString) =>
    new Date(dateString).toLocaleDateString("id-ID", {
        day: "2-digit",
        month: "long",
        year: "numeric",
    });

const showCancelModal = ref(false);
const cancelReason = ref("");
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
    cancelReason.value = "";
    showCancelModal.value = true;
};

const executeDeletePayment = () => {
    if (cancelReason.value.trim() === "") {
        return;
    }
    router.delete(
        route(
            "admin.purchase-orders.payments.destroy",
            paymentIdToCancel.value,
        ),
        {
            data: { cancel_reason: cancelReason.value.trim() },
            onSuccess: () => {
                showCancelModal.value = false;
            },
        },
    );
};

const cancelRefund = (encodedJournalId) => {
    confirm.require({
        message:
            "Batalkan pencairan refund tunai ini? Saldo akan dikembalikan ke Deposit sistem.",
        header: "Batalkan Refund",
        icon: "pi pi-exclamation-triangle",
        acceptClass: "p-button-danger",
        accept: () =>
            router.delete(
                route("admin.purchase-orders.cancel-refund", {
                    purchaseOrder: props.purchaseOrder.po_id,
                    encoded_journal_id: encodedJournalId,
                }),
            ),
    });
};
</script>

<template>
    <div class="space-y-4">
        <div
            class="flex flex-col sm:flex-row justify-between sm:items-center gap-3 mb-4"
        >
            <div>
                <h4 class="font-bold text-gray-900 dark:text-white">
                    Riwayat Transaksi Kas
                </h4>
                <p class="text-xs text-gray-500 mt-0.5">
                    Daftar transaksi pengeluaran kas dan pencairan refund tunai
                    untuk PO ini.
                </p>
            </div>
            <div class="flex flex-wrap gap-2 sm:shrink-0">
                <PrimaryButton
                    v-if="purchaseOrder.available_overpayment > 0"
                    label="Proses Refund Tunai"
                    :icon="RotateCcw"
                    @click="$emit('openRefund')"
                    class="!text-xs !py-1.5 !bg-amber-600 hover:!bg-amber-700 !border-amber-600 justify-center w-full sm:w-auto"
                />
                <PrimaryButton
                    v-if="remainingBalance > 0 && isCompleted && !isCancelled"
                    :icon="Plus"
                    label="Catat Pembayaran Baru"
                    @click="$emit('openPayment')"
                    class="!text-xs !py-1.5 justify-center w-full sm:w-auto"
                />
            </div>
        </div>

        <div
            v-if="purchaseOrder.payments && purchaseOrder.payments.length === 0"
            class="text-center py-8 text-gray-500 text-sm italic border border-dashed rounded-lg dark:border-gray-700"
        >
            <Banknote :size="48" class="mx-auto mb-3 opacity-20" />
            <p>Belum ada pembayaran yang dicatat untuk dokumen ini.</p>
        </div>
        <div v-else class="space-y-3">
            <div
                v-for="payment in purchaseOrder.payments"
                :key="payment.id"
                class="flex flex-col sm:flex-row sm:items-center justify-between p-4 bg-gray-50 dark:bg-gray-800/30 rounded-lg border border-gray-200 dark:border-gray-700 gap-4 shadow-sm transition-colors hover:border-green-300 dark:hover:border-green-800"
            >
                <div class="flex items-center gap-4">
                    <div
                        class="w-12 h-12 rounded-full bg-green-100 text-green-600 dark:bg-green-900/30 dark:text-green-400 flex items-center justify-center shrink-0"
                    >
                        <Banknote :size="20" />
                    </div>
                    <div class="flex flex-col gap-1 w-full">
                        <div
                            class="flex items-center justify-between sm:justify-start gap-3"
                        >
                            <span
                                class="font-bold text-lg text-gray-900 dark:text-white"
                                >{{ formatCurrency(payment.amount) }}</span
                            >
                            <span
                                v-if="payment.status === 'completed'"
                                class="text-[9px] bg-green-100 text-green-700 border border-green-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-green-900/30 dark:border-green-800 dark:text-green-400"
                                >Berhasil</span
                            >
                            <span
                                v-else-if="
                                    payment.status === 'pending_clearance'
                                "
                                class="text-[9px] bg-yellow-100 text-yellow-700 border border-yellow-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-yellow-900/30 dark:border-yellow-800 dark:text-yellow-400"
                                >Menunggu Kliring</span
                            >
                        </div>
                        <span
                            class="text-xs text-gray-600 dark:text-gray-400 flex items-center gap-1.5"
                        >
                            <Clock :size="12" class="text-gray-400" />
                            {{ formatDate(payment.payment_date) }} &bull; Via:
                            <strong class="text-gray-800 dark:text-gray-300">{{
                                payment.payment_method?.name || "Kas Manual"
                            }}</strong>
                            <template v-if="payment.reference_number">
                                &bull; Ref:
                                <span class="font-mono text-gray-500">{{
                                    payment.reference_number
                                }}</span>
                            </template>
                        </span>
                        <span
                            v-if="payment.notes"
                            class="text-[10px] text-gray-500 mt-1 italic leading-tight"
                            >{{ payment.notes }}</span
                        >
                    </div>
                </div>
                <div
                    class="flex items-center justify-end gap-2 sm:shrink-0 w-full sm:w-auto border-t sm:border-t-0 border-gray-200 dark:border-gray-700 pt-3 sm:pt-0 mt-2 sm:mt-0"
                >
                    <button
                        @click="openPaymentDetail(payment)"
                        class="flex-1 sm:flex-none p-2 text-emerald-600 bg-emerald-50 border border-emerald-200 rounded-lg hover:bg-emerald-100 dark:bg-emerald-900/30 dark:border-emerald-800 dark:hover:bg-emerald-900/50 transition-colors"
                        title="Lihat Detail Pembayaran"
                    >
                        <Eye :size="16" class="mx-auto" />
                    </button>
                    <a
                        v-if="payment.proof_of_payment_path"
                        :href="'/storage/' + payment.proof_of_payment_path"
                        target="_blank"
                        class="flex-1 sm:flex-none text-center p-2 text-blue-600 bg-blue-50 border border-blue-200 rounded-lg hover:bg-blue-100 dark:bg-blue-900/30 dark:border-blue-800 dark:hover:bg-blue-900/50 transition-colors"
                        title="Lihat Bukti Transfer"
                    >
                        <FileText :size="16" class="mx-auto" />
                    </a>
                    <button
                        @click="deletePayment(payment.id)"
                        class="flex-1 sm:flex-none p-2 text-red-650 bg-red-50 border border-red-200 rounded-lg hover:bg-red-100 dark:bg-red-900/30 dark:border-red-800 dark:hover:bg-red-900/50 transition-colors"
                        title="Batalkan/Hapus Pembayaran"
                    >
                        <Trash2 :size="16" class="mx-auto" />
                    </button>
                </div>
            </div>
        </div>

        <div
            v-if="refunds && refunds.length > 0"
            class="mt-6 pt-6 border-t border-gray-100 dark:border-gray-800"
        >
            <h5
                class="text-sm font-bold text-gray-700 dark:text-gray-300 mb-3 flex items-center gap-1.5"
            >
                <RotateCcw :size="16" class="text-blue-500" /> Riwayat Pencairan
                Refund Tunai
            </h5>
            <div class="space-y-3">
                <div
                    v-for="refItem in refunds"
                    :key="refItem.journal_group_id"
                    class="flex flex-col sm:flex-row sm:items-center justify-between p-4 bg-blue-50/30 dark:bg-blue-900/10 rounded-lg border border-blue-100 dark:border-blue-900/30 gap-4 shadow-sm"
                >
                    <div class="flex items-center gap-4">
                        <div
                            class="w-12 h-12 rounded-full bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400 flex items-center justify-center shrink-0"
                        >
                            <RotateCcw :size="20" />
                        </div>
                        <div class="flex flex-col gap-1 w-full">
                            <div class="flex items-center gap-3">
                                <span
                                    class="font-bold text-lg text-gray-900 dark:text-white"
                                    >{{ formatCurrency(refItem.amount) }}</span
                                >
                                <span
                                    class="text-[9px] bg-blue-100 text-blue-700 border border-blue-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-blue-900/30 dark:border-blue-800 dark:text-blue-400"
                                    >Dicairkan</span
                                >
                            </div>
                            <span
                                class="text-xs text-gray-600 dark:text-gray-400"
                            >
                                Tanggal:
                                <strong>{{
                                    formatDate(refItem.transaction_date)
                                }}</strong>
                                &bull; Ref:
                                <span class="font-mono text-gray-500">{{
                                    refItem.journal_group_id
                                }}</span>
                            </span>
                            <span
                                v-if="refItem.description"
                                class="text-[10px] text-gray-500 italic mt-0.5"
                                >{{ refItem.description }}</span
                            >
                        </div>
                    </div>
                    <div
                        class="flex items-center justify-end gap-2 sm:shrink-0 w-full sm:w-auto border-t sm:border-t-0 border-gray-200 dark:border-gray-700 pt-3 sm:pt-0 mt-2 sm:mt-0"
                    >
                        <button
                            @click="cancelRefund(refItem.encoded_journal_id)"
                            class="flex-1 sm:flex-none p-2 text-red-600 bg-red-50 border border-red-200 rounded-lg hover:bg-red-100 dark:bg-red-900/30 dark:border-red-800 dark:hover:bg-red-900/50 transition-colors"
                            title="Batalkan Refund"
                        >
                            <Trash2 :size="16" class="mx-auto" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIWAYAT PEMBATALAN PEMBAYARAN -->
        <div
            v-if="cancelledPayments && cancelledPayments.length > 0"
            class="mt-6 pt-6 border-t border-gray-100 dark:border-gray-800"
        >
            <h5
                class="text-sm font-bold text-gray-700 dark:text-gray-300 mb-3 flex items-center gap-1.5"
            >
                <AlertTriangle :size="16" class="text-red-500" /> Riwayat
                Pembatalan Pembayaran
            </h5>
            <div class="space-y-3">
                <div
                    v-for="log in cancelledPayments"
                    :key="log.id"
                    class="flex flex-col p-4 bg-red-50/30 dark:bg-red-900/10 rounded-lg border border-red-100 dark:border-red-900/30 shadow-sm"
                >
                    <div class="flex items-center justify-between mb-2">
                        <span
                            class="text-xs font-bold text-red-800 dark:text-red-400 uppercase tracking-wider"
                            >Dibatalkan Oleh: {{ log.user_name }}</span
                        >
                        <span
                            class="text-[10px] text-gray-500 flex items-center gap-1"
                            ><Clock :size="10" /> {{ log.created_at }}</span
                        >
                    </div>
                    <p
                        class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed"
                    >
                        {{ log.description }}
                    </p>
                </div>
            </div>
        </div>
        <!-- Modal Alasan Pembatalan -->
        <Modal
            :show="showCancelModal"
            header="Alasan Pembatalan Pembayaran"
            maxWidth="md"
            @close="showCancelModal = false"
        >
            <div class="p-6">
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                    Silakan masukkan alasan pembatalan pembayaran ini untuk
                    keperluan riwayat (tracing) sistem.
                </p>
                <TextInput
                    v-model="cancelReason"
                    label="Alasan Pembatalan (Wajib)"
                    autofocus
                    required
                    placeholder="Cth: Salah input bank dari sisi kasir..."
                />
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton
                        label="Batal"
                        @click="showCancelModal = false"
                    />
                    <PrimaryButton
                        label="Hapus Pembayaran"
                        :icon="Trash2"
                        severity="danger"
                        class="!bg-red-600 hover:!bg-red-700 !border-red-600"
                        @click="executeDeletePayment"
                    />
                </div>
            </div>
        </Modal>

        <!-- Modal Detail Pembayaran -->
        <PaymentDetailModal
            :show="showDetailModal"
            :payment="selectedPayment"
            @close="closePaymentDetail"
        />
    </div>
</template>
