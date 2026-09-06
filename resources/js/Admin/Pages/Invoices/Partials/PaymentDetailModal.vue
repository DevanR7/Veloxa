<script setup>
import { ref, watch, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import { useConfirm } from 'primevue/useconfirm';

import BottomSheet from '@/Components/UI/BottomSheet.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import { usePermissions } from '@/Admin/Composables/usePermissions';

import { 
    Calendar, User, CreditCard, Banknote, FileText, 
    Trash2, ZoomIn, X, Loader2 
} from 'lucide-vue-next';

const props = defineProps({
    show: Boolean,
    bulkPaymentId: [Number, String]
});

const emit = defineEmits(['update:show', 'deleted']);

const confirm = useConfirm();
const { hasPermission } = usePermissions();

const payment = ref(null);
const isLoading = ref(false);
const isZoomed = ref(false);

const loadPaymentDetails = async () => {
    if (!props.bulkPaymentId) return;
    isLoading.value = true;
    payment.value = null;
    try {
        const response = await axios.get(route('admin.bulk-invoice-payments.details-api', props.bulkPaymentId));
        payment.value = response.data;
    } catch (error) {
        console.error("Gagal memuat detail pembayaran:", error);
    } finally {
        isLoading.value = false;
    }
};

watch(() => props.show, (newVal) => {
    if (newVal) {
        loadPaymentDetails();
    } else {
        payment.value = null;
        isZoomed.value = false;
    }
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const close = () => {
    emit('update:show', false);
};

const cancelReason = ref('');
const isCancelModalOpen = ref(false);

const openCancelModal = () => {
    cancelReason.value = '';
    isCancelModalOpen.value = true;
};

const executeCancelPayment = () => {
    if (cancelReason.value.trim() === '') {
        return;
    }
    router.delete(route('admin.bulk-invoice-payments.destroy', props.bulkPaymentId), {
        data: { cancel_reason: cancelReason.value.trim() },
        preserveScroll: true,
        onSuccess: () => {
            isCancelModalOpen.value = false;
            close();
            emit('deleted');
        }
    });
};
const executeForceDelete = () => {
    confirm.require({
        message: 'Anda yakin ingin MENGHAPUS PERMANEN transaksi ini? Semua data terkait (log, dll) akan hilang dan tidak dapat dipulihkan!',
        header: 'Konfirmasi Hapus Permanen',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => {
            router.delete(route('admin.bulk-invoice-payments.forceDelete', props.bulkPaymentId), {
                preserveScroll: true,
                onSuccess: () => {
                    close();
                    emit('deleted');
                }
            });
        }
    });
};
</script>

<template>
    <BottomSheet :show="show" header="Detail Pembayaran Klien" maxWidth="42rem" @close="close">
        <!-- Loading State -->
        <div v-if="isLoading" class="py-20 flex flex-col items-center justify-center gap-3">
            <Loader2 class="w-10 h-10 text-blue-600 animate-spin" />
            <span class="text-sm font-medium text-gray-500">Memuat rincian transaksi...</span>
        </div>

        <div v-else-if="payment" class="p-6 space-y-6 text-left">
            <!-- Header Summary Card -->
            <div class="bg-slate-950 text-white rounded-lg p-5 shadow-lg relative overflow-hidden flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border border-slate-800">
                <div class="absolute inset-0 bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 z-0"></div>
                <div class="relative z-10 flex flex-col">
                    <span class="text-xs text-slate-400 font-mono tracking-wider uppercase">Nomor Bukti Kas</span>
                    <span class="text-xl font-black tracking-tight mt-0.5" :class="{'line-through text-red-400': payment.status === 'cancelled'}">{{ payment.payment_number }}</span>
                </div>
                <div class="relative z-10 flex flex-col items-start sm:items-end">
                    <span class="text-xs text-slate-400 font-mono tracking-wider uppercase">Total Dana Masuk</span>
                    <span class="text-2xl font-black text-amber-400 tracking-tight mt-0.5">{{ formatCurrency(payment.total_amount) }}</span>
                </div>
            </div>

            <!-- Detail Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Data Transaksi -->
                <div class="border border-gray-150 dark:border-gray-800 rounded-lg p-4 space-y-3 bg-gray-50/50 dark:bg-gray-800/10">
                    <h4 class="text-xs font-bold uppercase tracking-widest text-gray-400 dark:text-gray-500 flex items-center gap-2">
                        <FileText :size="14" /> Informasi Kas
                    </h4>
                    <div class="space-y-2 text-sm">
                        <div class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                            <Calendar :size="16" class="text-gray-400" />
                            <span>{{ formatDate(payment.payment_date) }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                            <User :size="16" class="text-gray-400" />
                            <span>Diproses: <strong class="font-semibold text-gray-800 dark:text-gray-200">{{ payment.processed_by_user?.full_name || 'System' }}</strong></span>
                        </div>
                        <div class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                            <User :size="16" class="text-gray-400" />
                            <span>Klien: <strong class="font-semibold text-gray-800 dark:text-gray-200">{{ payment.client?.client_name }}</strong></span>
                        </div>
                    </div>
                </div>

                <!-- Metode & Akun -->
                <div class="border border-gray-150 dark:border-gray-800 rounded-lg p-4 space-y-3 bg-gray-50/50 dark:bg-gray-800/10">
                    <h4 class="text-xs font-bold uppercase tracking-widest text-gray-400 dark:text-gray-500 flex items-center gap-2">
                        <CreditCard :size="14" /> Akun Penerima
                    </h4>
                    <div class="space-y-2 text-sm">
                        <div class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                            <Banknote :size="16" class="text-gray-400" />
                            <span>Metode: <strong class="font-semibold text-gray-800 dark:text-gray-200">{{ payment.payment_method?.name || 'Saldo Deposit' }}</strong></span>
                        </div>
                        <div v-if="payment.company_bank_account" class="flex flex-col gap-0.5 text-gray-600 dark:text-gray-400">
                            <span class="text-xs text-gray-400 uppercase tracking-wider font-mono">Kas/Bank Penerima</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200 leading-tight">
                                {{ payment.company_bank_account?.bank_name }} - {{ payment.company_bank_account?.account_number }}
                            </span>
                            <span class="text-xs text-gray-500">
                                a/n {{ payment.company_bank_account?.account_name }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Alokasi Pembayaran Faktur -->
            <div class="space-y-2.5">
                <h4 class="text-xs font-bold uppercase tracking-widest text-gray-400 dark:text-gray-500 flex items-center gap-2">
                    <FileText :size="14" /> Alokasi Pembayaran Faktur
                </h4>
                <div class="border border-gray-150 dark:border-gray-800 rounded-lg overflow-hidden shadow-sm">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-500 dark:text-gray-400 font-semibold border-b border-gray-150 dark:border-gray-800">
                            <tr>
                                <th class="py-2.5 px-4 text-left">Nomor Faktur</th>
                                <th class="py-2.5 px-4 text-right">Jumlah Terbayar</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-150 dark:divide-gray-800/50">
                            <tr v-for="item in payment.payments" :key="item.payment_id" class="text-gray-700 dark:text-gray-300">
                                <td class="py-3 px-4 font-mono font-bold text-gray-900 dark:text-gray-100">
                                    {{ item.invoice?.invoice_number || 'N/A' }}
                                </td>
                                <td class="py-3 px-4 text-right font-semibold font-mono">
                                    {{ formatCurrency(item.amount) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Notes -->
            <div v-if="payment.notes" class="bg-gray-50 dark:bg-gray-800/40 p-4 rounded-lg border border-gray-150 dark:border-gray-800 text-sm">
                <span class="text-xs uppercase font-bold tracking-widest text-gray-400 dark:text-gray-500 block mb-1">Catatan Tambahan</span>
                <p class="text-gray-700 dark:text-gray-300 leading-relaxed">{{ payment.notes }}</p>
            </div>

            <!-- Bukti Pembayaran -->
            <div v-if="payment.proof_of_payment_url" class="space-y-2">
                <span class="text-xs uppercase font-bold tracking-widest text-gray-400 dark:text-gray-500 block">Bukti Transfer</span>
                <div class="relative group cursor-pointer border border-gray-150 dark:border-gray-800 rounded-lg overflow-hidden bg-gray-50 dark:bg-gray-800/50 flex items-center justify-center p-2 max-h-48" @click="isZoomed = true">
                    <img :src="payment.proof_of_payment_url" class="h-44 max-w-full rounded-lg object-contain transition-transform duration-300 group-hover:scale-105" alt="Bukti Transfer">
                    <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white gap-2 font-bold text-sm rounded-lg">
                        <ZoomIn :size="20" /> Zoom Bukti
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="pt-4 border-t border-gray-150 dark:border-gray-800 flex flex-col sm:flex-row justify-between items-center gap-3">
                <div class="flex items-center gap-2">
                    <span v-if="payment.status === 'completed' || payment.status === 'approved'" class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-green-50 text-green-600 border border-green-200 dark:bg-green-950/20 dark:text-green-400 dark:border-green-800 inline-flex items-center gap-1.5 shadow-sm">
                        <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                        <span>Berhasil / Lunas</span>
                    </span>
                    <span v-else-if="payment.status === 'cancelled'" class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-red-50 text-red-600 border border-red-200 dark:bg-red-950/20 dark:text-red-400 dark:border-red-800 inline-flex items-center gap-1.5 shadow-sm">
                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                        <span>Dibatalkan</span>
                    </span>
                    <span v-else class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-amber-50 text-amber-600 border border-amber-200 dark:bg-amber-950/20 dark:text-amber-400 dark:border-amber-800 inline-flex items-center gap-1.5 shadow-sm">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        <span>Menunggu Kliring</span>
                    </span>
                </div>
                <div class="flex gap-2 w-full sm:w-auto justify-end">
                    <SecondaryButton label="Tutup" @click="close" />
                    <!-- Hanya tampilkan tombol Hapus/Cancel jika memiliki wewenang delete-bulk-payments -->
                    <PrimaryButton 
                        v-if="hasPermission('delete-bulk-payments') && payment.status !== 'cancelled'" 
                        label="Batalkan Pembayaran" 
                        :icon="Trash2" 
                        severity="danger" 
                        @click="openCancelModal" 
                    />
                    <PrimaryButton 
                        v-if="hasPermission('delete-bulk-payments') && payment.status === 'cancelled'" 
                        label="Hapus Permanen" 
                        :icon="Trash2" 
                        severity="danger" 
                        @click="executeForceDelete" 
                    />
                </div>
            </div>
        </div>
    </BottomSheet>

    <!-- Modal Alasan Pembatalan (Tumpuk di atas modal utama) -->
    <BottomSheet :show="isCancelModalOpen" header="Alasan Pembatalan Pembayaran Massal" maxWidth="md" @close="isCancelModalOpen = false">
        <div class="p-6">
            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Aksi ini akan membatalkan seluruh pembayaran untuk semua faktur yang tergabung dalam Bulk ini. Silakan masukkan alasan pembatalan untuk riwayat sistem.</p>
            <TextInput v-model="cancelReason" label="Alasan Pembatalan (Wajib)" autofocus required placeholder="Cth: Kesalahan input rekening bank tujuan..." />
            <div class="mt-6 flex justify-end gap-3">
                <SecondaryButton label="Batal" @click="isCancelModalOpen = false" />
                <PrimaryButton label="Hapus Bulk Pembayaran" :icon="Trash2" severity="danger" class="!bg-red-600 hover:!bg-red-700 !border-red-600" @click="executeCancelPayment" />
            </div>
        </div>
    </BottomSheet>

    <!-- Zoom Image Lightbox Overlay -->
    <div v-if="isZoomed && payment?.proof_of_payment_url" class="fixed inset-0 z-[9999] bg-black/90 backdrop-blur-sm flex items-center justify-center p-4 animate-fade-in" @click="isZoomed = false">
        <button class="absolute top-4 right-4 bg-white/10 text-white rounded-full p-2.5 hover:bg-white/20 transition-colors focus:outline-none z-[10000]" @click.stop="isZoomed = false">
            <X :size="24" />
        </button>
        <img :src="payment.proof_of_payment_url" class="max-h-full max-w-full rounded-lg object-contain shadow-2xl animate-scale-up" alt="Bukti Transfer Zoomed" @click.stop>
    </div>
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

