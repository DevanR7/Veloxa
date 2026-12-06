<script setup>
import { computed } from "vue";
import Modal from "@/Components/UI/Modal.vue";
import SecondaryButton from "@/Components/UI/SecondaryButton.vue";
import {
    Banknote,
    Calendar,
    Clock,
    User,
    CreditCard,
    Landmark,
    FileText,
    X,
    ExternalLink,
    ShieldCheck,
    Link,
    AlertCircle,
} from "lucide-vue-next";

const props = defineProps({
    show: Boolean,
    payment: Object,
});

const emit = defineEmits(["close"]);

const formatCurrency = (val) =>
    new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
    }).format(val || 0);

const formatDate = (dateString) => {
    if (!dateString) return "-";
    return new Date(dateString).toLocaleDateString("id-ID", {
        day: "2-digit",
        month: "long",
        year: "numeric",
    });
};

const formatDateTime = (dateString) => {
    if (!dateString) return "-";
    return new Date(dateString).toLocaleString("id-ID", {
        day: "2-digit",
        month: "long",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
        second: "2-digit",
    });
};

const bulkPaymentNumber = computed(() => {
    return (
        props.payment?.bulk_payment?.payment_number ||
        props.payment?.bulk_purchase_payment?.payment_number ||
        null
    );
});

const isImageProof = computed(() => {
    const path = props.payment?.proof_of_payment_path;
    if (!path) return false;
    const ext = path.split(".").pop().toLowerCase();
    return ["jpg", "jpeg", "png", "webp", "gif"].includes(ext);
});
</script>

<template>
    <Modal
        :show="show"
        maxWidth="32rem"
        header="Detail Transaksi Kas / Pembayaran"
        @close="emit('close')"
    >
        <div v-if="payment" class="p-2 space-y-5">
            <!-- Header Status & Jumlah -->
            <div
                class="text-center p-5 bg-gray-50 dark:bg-gray-800/40 rounded-lg border border-gray-100 dark:border-gray-800"
            >
                <span
                    class="text-xs text-gray-500 font-medium uppercase tracking-wider block mb-1"
                    >Jumlah Pembayaran</span
                >
                <h3
                    class="text-3xl font-black text-gray-900 dark:text-white font-mono"
                >
                    {{ formatCurrency(payment.amount) }}
                </h3>

                <div class="mt-3 flex justify-center">
                    <span
                        v-if="payment.status === 'completed'"
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-green-50 text-green-700 border border-green-200 dark:bg-green-950/30 dark:border-green-900 dark:text-green-400"
                    >
                        <ShieldCheck :size="12" /> Berhasil (Completed)
                    </span>
                    <span
                        v-else-if="
                            payment.status === 'pending_verification' ||
                            payment.status === 'pending_clearance' ||
                            payment.status === 'pending'
                        "
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-yellow-50 text-yellow-700 border border-yellow-200 dark:bg-yellow-950/30 dark:border-yellow-900 dark:text-yellow-400"
                    >
                        <Clock :size="12" /> Menunggu Verifikasi
                    </span>
                    <span
                        v-else
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-red-50 text-red-700 border border-red-200 dark:bg-red-950/30 dark:border-red-900 dark:text-red-400"
                    >
                        <AlertCircle :size="12" /> Gagal (Failed)
                    </span>
                </div>
            </div>

            <!-- Detail Informasi Metadatas -->
            <div class="space-y-3.5">
                <h5
                    class="text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-150 dark:border-gray-800 pb-2"
                >
                    Informasi Transaksi
                </h5>

                <div class="grid grid-cols-3 gap-y-3 text-sm">
                    <div class="text-gray-500 dark:text-gray-400 font-medium">
                        Metode Pembayaran
                    </div>
                    <div
                        class="col-span-2 text-gray-900 dark:text-white font-bold flex items-center gap-1.5"
                    >
                        <CreditCard :size="15" class="text-blue-500" />
                        {{
                            payment.payment_method?.name ||
                            "Saldo Deposit / Kas Manual"
                        }}
                    </div>

                    <div class="text-gray-500 dark:text-gray-400 font-medium">
                        Tgl Buku (Bayar)
                    </div>
                    <div
                        class="col-span-2 text-gray-900 dark:text-white font-semibold flex items-center gap-1.5"
                    >
                        <Calendar :size="15" class="text-blue-500" />
                        {{ formatDate(payment.payment_date) }}
                    </div>

                    <div class="text-gray-500 dark:text-gray-400 font-medium">
                        Waktu Rekam
                    </div>
                    <div
                        class="col-span-2 text-gray-900 dark:text-white font-mono text-xs flex items-center gap-1.5"
                    >
                        <Clock :size="15" class="text-blue-500" />
                        {{ formatDateTime(payment.created_at) }}
                    </div>

                    <div
                        v-if="
                            payment.reference_number || payment.transaction_id
                        "
                        class="text-gray-500 dark:text-gray-400 font-medium"
                    >
                        Ref / ID Transaksi
                    </div>
                    <div
                        v-if="
                            payment.reference_number || payment.transaction_id
                        "
                        class="col-span-2 text-gray-900 dark:text-white font-mono text-xs font-bold"
                    >
                        {{ payment.reference_number || payment.transaction_id }}
                    </div>

                    <div class="text-gray-500 dark:text-gray-400 font-medium">
                        Operator (Kasir)
                    </div>
                    <div
                        class="col-span-2 text-gray-900 dark:text-white font-semibold flex items-center gap-1.5"
                    >
                        <User :size="15" class="text-blue-500" />
                        {{ payment.received_by?.full_name || "Gateway (Auto)" }}
                    </div>

                    <div
                        v-if="bulkPaymentNumber"
                        class="text-gray-500 dark:text-gray-400 font-medium"
                    >
                        Pembayaran Massal
                    </div>
                    <div
                        v-if="bulkPaymentNumber"
                        class="col-span-2 text-purple-600 dark:text-purple-400 font-bold flex items-center gap-1.5"
                    >
                        <Link :size="14" />
                        {{ bulkPaymentNumber }}
                    </div>
                </div>
            </div>

            <!-- Rekening Bank Tujuan (Jika Ada) -->
            <div v-if="payment.company_bank_account" class="space-y-2">
                <h5
                    class="text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-150 dark:border-gray-800 pb-2"
                >
                    Rekening Bank Tujuan
                </h5>
                <div
                    class="p-3.5 bg-blue-50/50 dark:bg-blue-950/20 border border-blue-100/50 dark:border-blue-900/30 rounded-lg flex items-start gap-3"
                >
                    <Landmark
                        :size="20"
                        class="text-blue-600 dark:text-blue-400 mt-0.5 shrink-0"
                    />
                    <div class="text-sm">
                        <div class="font-bold text-gray-900 dark:text-white">
                            {{ payment.company_bank_account.bank_name }}
                        </div>
                        <div
                            class="font-mono text-xs text-gray-600 dark:text-gray-400 mt-0.5"
                        >
                            No. Rek:
                            {{ payment.company_bank_account.account_number }}
                        </div>
                        <div
                            class="text-xs text-gray-500 dark:text-gray-400 mt-0.5"
                        >
                            A.N: {{ payment.company_bank_account.account_name }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Catatan Tambahan (Notes) -->
            <div v-if="payment.notes" class="space-y-1.5">
                <h5
                    class="text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-150 dark:border-gray-800 pb-2"
                >
                    Catatan
                </h5>
                <div
                    class="p-3 bg-gray-50 dark:bg-gray-800/20 rounded-lg text-xs text-gray-600 dark:text-gray-400 italic"
                >
                    "{{ payment.notes }}"
                </div>
            </div>

            <!-- Bukti Pembayaran -->
            <div v-if="payment.proof_of_payment_path" class="space-y-2">
                <h5
                    class="text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-150 dark:border-gray-800 pb-2"
                >
                    Bukti Pembayaran
                </h5>
                <div class="flex flex-col gap-2">
                    <div
                        v-if="isImageProof"
                        class="relative group rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-950 h-32 flex items-center justify-center"
                    >
                        <img
                            :src="'/storage/' + payment.proof_of_payment_path"
                            class="object-cover w-full h-full"
                            alt="Bukti Transfer"
                        />
                        <div
                            class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center"
                        >
                            <a
                                :href="
                                    '/storage/' + payment.proof_of_payment_path
                                "
                                target="_blank"
                                class="p-2 bg-white text-gray-900 rounded-lg shadow font-semibold text-xs flex items-center gap-1.5"
                            >
                                <ExternalLink :size="14" /> Buka Tab Baru
                            </a>
                        </div>
                    </div>
                    <a
                        v-else
                        :href="'/storage/' + payment.proof_of_payment_path"
                        target="_blank"
                        class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-750 border border-gray-200 dark:border-gray-700 rounded-lg transition-colors text-sm text-gray-800 dark:text-gray-200"
                    >
                        <div class="flex items-center gap-2">
                            <FileText :size="18" class="text-red-500" />
                            <span
                                class="font-medium text-xs truncate max-w-[16rem]"
                                >Dokumen Bukti Transaksi</span
                            >
                        </div>
                        <ExternalLink :size="14" class="text-gray-400" />
                    </a>
                </div>
            </div>
        </div>

        <template #footer>
            <div class="flex justify-end pt-2">
                <SecondaryButton
                    @click="emit('close')"
                    :icon="X"
                    label="Tutup Detail"
                />
            </div>
        </template>
    </Modal>
</template>
