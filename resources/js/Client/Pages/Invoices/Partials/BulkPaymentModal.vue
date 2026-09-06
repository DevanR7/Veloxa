<script setup>
import { ref, computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import axios from 'axios';

import Modal from '@/Components/UI/Modal.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import FileInput from '@/Components/Form/FileInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';

import { CreditCard, Banknote, QrCode, Upload, FileText, Info, ShieldCheck, AlertCircle } from 'lucide-vue-next';

const props = defineProps({
    show: {
        type: Boolean,
        default: false
    },
    selectedInvoices: {
        type: Array,
        default: () => []
    },
    availableBalance: {
        type: Number,
        default: 0
    },
    pendingBalance: {
        type: Number,
        default: 0
    },
    allowDepositUsage: {
        type: Boolean,
        default: true
    },
    paymentMethods: {
        type: Array,
        default: () => []
    },
    companyBankAccounts: {
        type: Array,
        default: () => []
    },
    gatewayMethod: {
        type: Object,
        default: null
    }
});

const emit = defineEmits(['update:show', 'success']);

const paymentType = ref('manual'); // 'manual' | 'online'
const isProcessingGateway = ref(false);
const errorMessage = ref('');

const totalTagihan = computed(() => {
    return props.selectedInvoices.reduce((sum, inv) => {
        const val = Number(inv.remaining_balance ?? (inv.status === 'paid' ? 0 : inv.total_amount) ?? 0);
        return sum + val;
    }, 0);
});

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', { year: 'numeric', month: 'short', day: 'numeric' });
};

const form = useForm({
    invoice_ids: [],
    payment_method_id: props.paymentMethods?.[0]?.payment_method_id || '',
    company_bank_account_id: props.companyBankAccounts?.[0]?.company_bank_account_id || '',
    payment_amount: 0,
    use_credit: false,
    proof_of_payment: null,
    reference_number: '',
    notes: ''
});

const paymentMethodOptions = computed(() => {
    return props.paymentMethods.map(pm => ({
        label: pm.name,
        value: pm.payment_method_id
    }));
});

const companyBankOptions = computed(() => {
    return props.companyBankAccounts.map(bank => ({
        label: `${bank.bank_name} - ${bank.account_number} (a/n ${bank.account_holder})`,
        value: bank.company_bank_account_id
    }));
});

const selectedMethod = computed(() =>
    props.paymentMethods?.find(m => m.payment_method_id === form.payment_method_id) ?? null
);

const inputConfig = computed(() => selectedMethod.value?.client_input_config ?? 'none');

const showProofField = computed(() => paymentType.value === 'manual' && ['proof_only', 'proof_and_reference'].includes(inputConfig.value));
const showReferenceField = computed(() => paymentType.value === 'manual' && ['reference_only', 'proof_and_reference'].includes(inputConfig.value));
const proofRequired = computed(() => showProofField.value && ['proof_only', 'proof_and_reference'].includes(inputConfig.value));
const referenceRequired = computed(() => showReferenceField.value && ['reference_only', 'proof_and_reference'].includes(inputConfig.value));

const creditToDeduct = computed(() => {
    if (!form.use_credit || !props.allowDepositUsage || props.availableBalance <= 0) return 0;
    return Math.min(props.availableBalance, totalTagihan.value);
});

const finalPayableAmount = computed(() => {
    return Math.max(0, totalTagihan.value - creditToDeduct.value);
});

watch(() => props.show, (newVal) => {
    if (newVal) {
        errorMessage.value = '';
        paymentType.value = 'manual';
        form.invoice_ids = props.selectedInvoices.map(i => i.invoice_id);
        form.payment_method_id = props.paymentMethods?.[0]?.payment_method_id || '';
        form.company_bank_account_id = props.companyBankAccounts?.[0]?.company_bank_account_id || '';
        form.use_credit = false;
        form.proof_of_payment = null;
        form.reference_number = '';
        form.notes = '';
    }
});

const close = () => {
    emit('update:show', false);
};

const submitManual = () => {
    errorMessage.value = '';
    form.invoice_ids = props.selectedInvoices.map(i => i.invoice_id);
    form.payment_amount = finalPayableAmount.value;

    form.post(route('client.invoices.bulkPay.storeManual'), {
        preserveScroll: true,
        onSuccess: () => {
            close();
            emit('success');
            form.reset();
        },
        onError: (errs) => {
            errorMessage.value = Object.values(errs).flat().join(', ') || 'Gagal menyimpan pembayaran.';
        }
    });
};

const submitOnlineGateway = async () => {
    if (!props.gatewayMethod) {
        errorMessage.value = 'Metode pembayaran gateway online sedang tidak tersedia.';
        return;
    }

    errorMessage.value = '';
    isProcessingGateway.value = true;

    try {
        const response = await axios.post(route('client.invoices.bulkPay.midtrans'), {
            invoice_ids: props.selectedInvoices.map(i => i.invoice_id),
            payment_method_id: props.gatewayMethod.payment_method_id,
            use_credit: form.use_credit
        });

        if (response.data.status === 'success' && response.data.token) {
            window.snap.pay(response.data.token, {
                onSuccess: function () {
                    close();
                    emit('success');
                },
                onPending: function () {
                    close();
                    emit('success');
                },
                onError: function () {
                    errorMessage.value = 'Pembayaran via Payment Gateway gagal.';
                },
                onClose: function () {
                    close();
                    emit('success');
                }
            });
        } else if (response.data.status === 'full_credit') {
            errorMessage.value = response.data.message || 'Tagihan lunas menggunakan saldo deposit.';
        } else {
            errorMessage.value = response.data.message || 'Gagal memproses Payment Gateway.';
        }
    } catch (err) {
        errorMessage.value = err.response?.data?.message || 'Terjadi kesalahan sistem saat menghubungkan ke Gateway.';
    } finally {
        isProcessingGateway.value = false;
    }
};

const submit = () => {
    if (paymentType.value === 'manual') {
        submitManual();
    } else {
        submitOnlineGateway();
    }
};
</script>

<template>
    <Modal :show="show" header="Pembayaran Tagihan (Batch Payment)" maxWidth="36rem" @close="close">
        <form @submit.prevent="submit" class="p-4 sm:p-6 space-y-5">

            <!-- Ringkasan Tagihan Terpilih -->
            <div class="bg-primary-50 dark:bg-primary-950/30 p-4 rounded-xl border border-primary-100 dark:border-primary-900/40 space-y-2">
                <div class="flex justify-between items-center">
                    <span class="text-sm font-medium text-slate-700 dark:text-slate-300">Total Tagihan ({{ selectedInvoices.length }} Nota):</span>
                    <span class="text-xl font-bold font-mono text-primary-700 dark:text-primary-300">{{ formatCurrency(totalTagihan) }}</span>
                </div>

                <!-- Opsi Potong Saldo Deposit jika tersedia -->
                <div v-if="props.allowDepositUsage && props.availableBalance > 0" class="pt-2 border-t border-primary-200/60 dark:border-primary-900/60 flex justify-between items-center">
                    <CheckboxInput 
                        v-model="form.use_credit" 
                        :label="`Gunakan Saldo Deposit (Tersedia: ${formatCurrency(props.availableBalance)})`" 
                    />
                    <span v-if="form.use_credit" class="font-mono font-bold text-xs text-emerald-600 dark:text-emerald-400">
                        - {{ formatCurrency(creditToDeduct) }}
                    </span>
                </div>

                <div v-if="form.use_credit && creditToDeduct > 0" class="flex justify-between items-center text-xs font-semibold pt-1 text-slate-600 dark:text-slate-400">
                    <span>Sisa Yang Harus Dibayar:</span>
                    <span class="font-mono text-sm text-slate-900 dark:text-white font-bold">{{ formatCurrency(finalPayableAmount) }}</span>
                </div>
            </div>

            <!-- Daftar Nota Terpilih (Kecil/Scrollable) -->
            <div class="text-xs bg-slate-50 dark:bg-slate-900/60 p-3 rounded-lg max-h-32 overflow-y-auto border border-slate-200 dark:border-slate-800 space-y-1">
                <p class="font-bold text-slate-700 dark:text-slate-300 mb-1 flex items-center gap-1.5">
                    <FileText class="w-3.5 h-3.5 text-primary-500" />
                    Rincian Nota Terpilih:
                </p>
                <div v-for="inv in selectedInvoices" :key="inv.invoice_id" class="flex justify-between text-slate-600 dark:text-slate-400 py-0.5 border-b border-slate-100 dark:border-slate-800/40 last:border-0">
                    <span>{{ inv.invoice_number }} <span class="text-[10px] text-slate-400">({{ formatDate(inv.due_date) }})</span></span>
                    <span class="font-mono font-medium text-slate-800 dark:text-slate-200">{{ formatCurrency(inv.remaining_balance ?? inv.total_amount) }}</span>
                </div>
            </div>

            <!-- Tipe Pembayaran: Manual vs Online -->
            <div class="grid grid-cols-2 gap-3">
                <button
                    type="button"
                    @click="paymentType = 'manual'"
                    :class="[
                        'p-3 rounded-xl border-2 text-left flex items-start gap-2.5 transition-all duration-200 focus:outline-none w-full select-none',
                        paymentType === 'manual'
                            ? 'border-emerald-500 bg-emerald-50/40 dark:bg-emerald-950/20 dark:border-emerald-400'
                            : 'border-slate-200 hover:border-slate-300 bg-white dark:bg-slate-900 dark:border-slate-800'
                    ]"
                >
                    <div :class="[
                        'p-2 rounded-lg shrink-0',
                        paymentType === 'manual' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-500 dark:bg-slate-800'
                    ]">
                        <Banknote :size="18" />
                    </div>
                    <div>
                        <p class="font-bold text-xs" :class="paymentType === 'manual' ? 'text-emerald-900 dark:text-emerald-300' : 'text-slate-700 dark:text-slate-300'">Transfer Manual</p>
                        <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5 leading-tight">Unggah Bukti Transfer Bank</p>
                    </div>
                </button>

                <button
                    type="button"
                    @click="paymentType = 'online'"
                    :disabled="!props.gatewayMethod"
                    :class="[
                        'p-3 rounded-xl border-2 text-left flex items-start gap-2.5 transition-all duration-200 focus:outline-none w-full select-none',
                        !props.gatewayMethod ? 'opacity-50 cursor-not-allowed border-slate-200 dark:border-slate-800' :
                        paymentType === 'online'
                            ? 'border-blue-500 bg-blue-50/40 dark:bg-blue-950/20 dark:border-blue-400'
                            : 'border-slate-200 hover:border-slate-300 bg-white dark:bg-slate-900 dark:border-slate-800'
                    ]"
                >
                    <div :class="[
                        'p-2 rounded-lg shrink-0',
                        paymentType === 'online' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-500 dark:bg-slate-800'
                    ]">
                        <QrCode :size="18" />
                    </div>
                    <div>
                        <p class="font-bold text-xs" :class="paymentType === 'online' ? 'text-blue-900 dark:text-blue-300' : 'text-slate-700 dark:text-slate-300'">Pembayaran Online</p>
                        <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5 leading-tight">QRIS, VA, Kartu Kredit</p>
                    </div>
                </button>
            </div>

            <!-- Error Notification Alert -->
            <div v-if="errorMessage" class="p-3 bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 rounded-lg flex items-start gap-2 text-rose-700 dark:text-rose-300 text-xs">
                <AlertCircle :size="16" class="shrink-0 mt-0.5" />
                <span>{{ errorMessage }}</span>
            </div>

            <!-- Form Fields untuk Manual Transfer -->
            <template v-if="paymentType === 'manual'">
                <div class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <SelectInput 
                            v-model="form.payment_method_id"
                            label="Metode Pembayaran *"
                            :options="paymentMethodOptions"
                            optionLabel="label"
                            optionValue="value"
                            placeholder="Pilih Metode..."
                            :errorMessage="form.errors.payment_method_id"
                            required
                        />

                        <SelectInput 
                            v-model="form.company_bank_account_id"
                            label="Rekening Bank Tujuan *"
                            :options="companyBankOptions"
                            optionLabel="label"
                            optionValue="value"
                            placeholder="Pilih Bank Tujuan..."
                            :errorMessage="form.errors.company_bank_account_id"
                            required
                        />
                    </div>

                    <div v-if="showReferenceField">
                        <TextInput 
                            v-model="form.reference_number"
                            :label="referenceRequired ? 'Nomor Referensi Transaksi *' : 'Nomor Referensi (Opsional)'"
                            placeholder="Contoh: Ref/Struk Transfer Bank"
                            :required="referenceRequired"
                            :errorMessage="form.errors.reference_number"
                        />
                    </div>

                    <div v-if="showProofField">
                        <FileInput 
                            v-model="form.proof_of_payment"
                            :label="proofRequired ? 'Unggah Bukti Transfer *' : 'Bukti Transfer (Opsional)'"
                            accept="image/*"
                            :required="proofRequired"
                            :errorMessage="form.errors.proof_of_payment"
                        />
                    </div>

                    <TextareaInput 
                        v-model="form.notes"
                        label="Catatan Pembayaran"
                        placeholder="Keterangan singkat tambahan (opsional)..."
                        :errorMessage="form.errors.notes"
                        rows="2"
                    />
                </div>
            </template>

            <!-- Info Alert untuk Pembayaran Online Gateway -->
            <template v-else-if="paymentType === 'online'">
                <div class="p-4 bg-blue-50/70 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-900/40 rounded-xl space-y-2 text-xs text-blue-800 dark:text-blue-300">
                    <div class="flex items-center gap-2 font-bold text-sm">
                        <Info :size="16" class="text-blue-600 dark:text-blue-400" />
                        <span>Pembayaran Otomatis via Midtrans</span>
                    </div>
                    <p class="leading-relaxed">
                        Anda akan diarahkan ke pop-up pembayaran instan Midtrans (Virtual Account Bank, QRIS GoPay/ShopeePay, atau Kartu Kredit). Tagihan akan diverifikasi secara otomatis setelah pembayaran sukses.
                    </p>
                </div>
            </template>

            <!-- Actions Footer -->
            <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                <SecondaryButton label="Batal" @click="close" type="button" />
                <PrimaryButton 
                    :label="paymentType === 'online' ? 'Bayar dengan Gateway' : 'Kirim Pembayaran'" 
                    :icon="paymentType === 'online' ? QrCode : Upload" 
                    type="submit" 
                    :isLoading="form.processing || isProcessingGateway" 
                    :disabled="form.processing || isProcessingGateway || selectedInvoices.length === 0"
                    :class="paymentType === 'online' ? '!bg-blue-600 hover:!bg-blue-700' : '!bg-emerald-600 hover:!bg-emerald-700'"
                />
            </div>
        </form>
    </Modal>
</template>
