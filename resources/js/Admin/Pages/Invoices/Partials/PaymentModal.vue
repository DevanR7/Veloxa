<script setup>
import { watch, computed, ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';
import axios from 'axios';

import BottomSheet from '@/Components/UI/BottomSheet.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import FileInput from '@/Components/Form/FileInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';

import { Banknote, Info, AlertTriangle, CheckCircle2, QrCode } from 'lucide-vue-next';

const props = defineProps({
    show: Boolean,
    selectedInvoices: {
        type: Array,
        required: true,
        default: () => []
    },
    clientId: {
        type: [String, Number],
        required: true
    },
    clientBalance: { 
        type: Number,
        default: 0
    },
    paymentMethods: Array,
    companyBankAccounts: Array,
    isBulkMode: {
        type: Boolean,
        default: false
    }
});

const emit = defineEmits(['update:show', 'success']);

const toast = useToast();

const totalRemainingBalance = computed(() => {
    return props.selectedInvoices.reduce((sum, inv) => {
        const sisa = inv.sisa_tagihan !== undefined ? inv.sisa_tagihan : Math.max(0, inv.real_remaining_balance || (inv.total_amount - inv.amount_paid));
        return sum + sisa;
    }, 0);
});

const form = useForm({
    amount: 0,
    payment_date: new Date(),
    payment_method_id: null,
    company_bank_account_id: null,
    reference_number: '',
    proof_of_payment: null,
    use_credit: false,
    notes: '',
    // Bulk specific keys
    client_id: null,
    invoice_ids: [],
    total_amount: 0
});

const maxRequiredAmount = computed(() => {
    if (form.use_credit) {
        return Math.max(0, totalRemainingBalance.value - props.clientBalance);
    }
    return totalRemainingBalance.value;
});

const selectedMethod = computed(() =>
    props.paymentMethods?.find(m => m.payment_method_id === form.payment_method_id) ?? null
);

const isGateway = computed(() => selectedMethod.value?.type === 'gateway');
const inputConfig = computed(() => selectedMethod.value?.internal_input_config ?? 'none');

const showProofField = computed(() => !isGateway.value && ['proof_only', 'proof_and_reference'].includes(inputConfig.value));
const showReferenceField = computed(() => !isGateway.value && ['reference_only', 'proof_and_reference'].includes(inputConfig.value));
const proofRequired = computed(() => showProofField.value);
const referenceRequired = computed(() => showReferenceField.value);

const configDescription = computed(() => {
    if (isGateway.value) return 'Pembayaran akan diarahkan ke halaman Payment Gateway (Midtrans).';
    switch (inputConfig.value) {
        case 'proof_only': return 'Metode ini memerlukan unggahan bukti transfer.';
        case 'reference_only': return 'Metode ini memerlukan nomor referensi/struk.';
        case 'proof_and_reference': return 'Metode ini memerlukan bukti transfer dan nomor referensi.';
        default: return null;
    }
});

const formattedBankAccounts = computed(() => {
    return props.companyBankAccounts?.map(bank => {
        const accNum = bank.account_number ? ` - ${bank.account_number}` : '';
        return {
            ...bank,
            display_label: `${bank.bank_name}${accNum} (${bank.account_name})`
        };
    }) || [];
});

const paymentType = ref('manual');

const filteredPaymentMethods = computed(() => {
    if (!props.paymentMethods) return [];
    if (paymentType.value === 'online') {
        return props.paymentMethods.filter(m => m.type === 'gateway');
    }
    return props.paymentMethods.filter(m => m.type !== 'gateway');
});

watch(paymentType, () => {
    form.payment_method_id = null;
    form.company_bank_account_id = null;
    form.reference_number = '';
    form.proof_of_payment = null;

    const methods = filteredPaymentMethods.value;
    if (methods.length === 1) {
        form.payment_method_id = methods[0].payment_method_id;
    }
});

watch(() => form.payment_method_id, () => {
    form.reference_number = '';
    form.proof_of_payment = null;
    if (isGateway.value) {
        form.company_bank_account_id = null;
    }
});

watch(() => props.show, (newVal) => {
    if (newVal) {
        paymentType.value = 'manual';
        form.payment_method_id = null;
        form.company_bank_account_id = null;
        form.reference_number = '';
        form.proof_of_payment = null;
        form.use_credit = false;
        form.notes = '';
        form.amount = totalRemainingBalance.value;

        const methods = filteredPaymentMethods.value;
        if (methods.length === 1) {
            form.payment_method_id = methods[0].payment_method_id;
        }
    }
});

watch(() => form.use_credit, (useDeposit) => {
    if (useDeposit) {
        form.amount = Math.max(0, totalRemainingBalance.value - props.clientBalance);
    } else {
        form.amount = totalRemainingBalance.value;
    }
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

const isProcessingGateway = ref(false);
const isSyncingGateway = ref(false);

const submit = async () => {
    const isBulk = props.isBulkMode || props.selectedInvoices.length > 1;

    // GATEWAY FLOW (SINGLE & BULK)
    if (isGateway.value) {
        isProcessingGateway.value = true;
        try {
            let response;

            if (isBulk) {
                // BULK GATEWAY: Panggil generate-gateway endpoint
                response = await axios.post(route('admin.bulk-invoice-payments.generate-gateway'), {
                    client_id: props.clientId,
                    invoice_ids: props.selectedInvoices.map(i => i.invoice_id),
                    payment_method_id: form.payment_method_id,
                    use_credit: form.use_credit,
                    custom_amount: form.amount,
                });
            } else {
                // SINGLE GATEWAY: Panggil get-snap-token endpoint
                response = await axios.post(route('admin.invoices.get-snap-token', props.selectedInvoices[0].invoice_id), {
                    use_credit: form.use_credit,
                    payment_method_id: form.payment_method_id,
                    custom_amount: form.amount,
                });
            }

            if (response.data.status === 'success' && response.data.token) {
                const bulkPaymentId = response.data.bulk_payment_id ?? null;
                const invoiceId = !isBulk ? props.selectedInvoices[0].invoice_id : null;

                window.snap.pay(response.data.token, {
                    onSuccess: function(result) {
                        emit('update:show', false);
                        toast.add({ severity: 'info', summary: 'Memproses...', detail: 'Pembayaran diterima, menyinkronkan status...', life: 3000 });
                        setTimeout(() => {
                            if (isBulk && bulkPaymentId) {
                                syncBulkGatewayStatus(bulkPaymentId);
                            } else if (invoiceId) {
                                syncGatewayStatus(invoiceId);
                            }
                        }, 2000);
                    },
                    onPending: function() { emit('update:show', false); emit('success'); },
                    onError: function() {
                        toast.add({ severity: 'error', summary: 'Gagal', detail: 'Pembayaran gagal!', life: 4000 });
                        emit('update:show', false);
                        emit('success');
                    },
                    onClose: function() { emit('update:show', false); emit('success'); }
                });
            } else if (response.data.status === 'full_credit') {
                toast.add({ severity: 'info', summary: 'Info', detail: response.data.message, life: 4000 });
            } else {
                toast.add({ severity: 'error', summary: 'Gagal', detail: response.data.message, life: 5000 });
            }
        } catch (error) {
            toast.add({ severity: 'error', summary: 'Error', detail: error.response?.data?.message || 'Terjadi kesalahan sistem Gateway.', life: 5000 });
        } finally {
            isProcessingGateway.value = false;
        }
        return;
    }

    // MANUAL FLOW
    const parseDate = (dObj) => {
        if (!dObj) return null;
        const d = new Date(dObj);
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    };

    if (isBulk) {
        form.client_id = props.clientId;
        form.invoice_ids = props.selectedInvoices.map(i => i.invoice_id);
        form.total_amount = form.amount; 
        
        form.transform(data => ({
            ...data,
            payment_date: parseDate(data.payment_date)
        })).post(route('admin.bulk-invoice-payments.store'), {
            preserveScroll: true,
            onSuccess: () => {
                emit('update:show', false);
                emit('success');
                form.reset();
            }
        });
    } else {
        form.transform(data => ({
            ...data,
            payment_date: parseDate(data.payment_date)
        })).post(route('admin.payments.store', props.selectedInvoices[0].invoice_id), {
            preserveScroll: true,
            onSuccess: () => {
                emit('update:show', false);
                emit('success');
                form.reset();
            }
        });
    }
};

const syncGatewayStatus = async (invoiceId) => {
    isSyncingGateway.value = true;
    try {
        const res = await axios.post(route('admin.invoices.sync-gateway', invoiceId));
        if (res.data.status === 'success') {
            toast.add({ severity: 'success', summary: 'Berhasil', detail: res.data.message, life: 5000 });
            emit('success');
        } else if (res.data.status === 'already_processed') {
            toast.add({ severity: 'info', summary: 'Info', detail: res.data.message, life: 4000 });
            emit('success');
        } else {
            toast.add({ severity: 'warn', summary: 'Perhatian', detail: res.data.message, life: 6000 });
        }
    } catch (err) {
        toast.add({ severity: 'error', summary: 'Gagal Sinkronisasi', detail: err.response?.data?.message || 'Terjadi kesalahan saat menghubungi server.', life: 5000 });
    } finally {
        isSyncingGateway.value = false;
    }
};

const syncBulkGatewayStatus = async (bulkPaymentId) => {
    isSyncingGateway.value = true;
    try {
        const res = await axios.post(route('admin.bulk-invoice-payments.sync-gateway', bulkPaymentId));
        if (res.data.status === 'success') {
            toast.add({ severity: 'success', summary: 'Berhasil', detail: res.data.message, life: 5000 });
            emit('success');
        } else if (res.data.status === 'already_processed') {
            toast.add({ severity: 'info', summary: 'Info', detail: res.data.message, life: 4000 });
            emit('success');
        } else {
            toast.add({ severity: 'warn', summary: 'Perhatian', detail: res.data.message, life: 6000 });
        }
    } catch (err) {
        toast.add({ severity: 'error', summary: 'Gagal Sinkronisasi Bulk', detail: err.response?.data?.message || 'Terjadi kesalahan saat sinkronisasi bulk.', life: 5000 });
    } finally {
        isSyncingGateway.value = false;
    }
};

const close = () => {
    emit('update:show', false);
};

</script>

<template>
    <BottomSheet :show="show" header="Proses Pembayaran Klien" maxWidth="40rem" @close="close">
        <form @submit.prevent="submit" class="p-4 sm:p-6 space-y-5">
            
            <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg border border-blue-100 dark:border-blue-800 flex flex-col gap-2 shadow-sm">
                <div class="flex justify-between items-center">
                    <span class="text-sm font-semibold text-blue-800 dark:text-blue-300">Total Tagihan ({{ selectedInvoices.length }} Nota):</span>
                    <span class="text-xl font-black text-blue-700 dark:text-blue-400">{{ formatCurrency(totalRemainingBalance) }}</span>
                </div>
                
                <div v-if="clientBalance > 0" class="flex justify-between items-center pt-2 mt-2 border-t border-blue-200 dark:border-blue-800/50">
                    <CheckboxInput v-model="form.use_credit" label="Potong Tagihan Menggunakan Saldo Deposit" />
                    <span class="font-bold text-orange-600">- {{ formatCurrency(Math.min(totalRemainingBalance, clientBalance)) }}</span>
                </div>
            </div>

            <!-- Pemilihan Jenis Metode Pembayaran (Manual vs Online) -->
            <div class="grid grid-cols-2 gap-4">
                <button
                    type="button"
                    @click="paymentType = 'manual'"
                    :class="[
                        'p-4 rounded-lg border-2 text-left flex items-start gap-3 transition-all duration-200 focus:outline-none w-full',
                        paymentType === 'manual'
                            ? 'border-emerald-500 bg-emerald-50/20 dark:bg-emerald-950/10 dark:border-emerald-400'
                            : 'border-gray-200 hover:border-gray-300 bg-white dark:bg-gray-900 dark:border-gray-800 dark:hover:border-gray-700'
                    ]"
                >
                    <div :class="[
                        'p-2 rounded-lg shrink-0',
                        paymentType === 'manual' ? 'bg-emerald-500 text-white' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'
                    ]">
                        <Banknote :size="20" />
                    </div>
                    <div>
                        <p class="font-bold text-sm" :class="paymentType === 'manual' ? 'text-emerald-800 dark:text-emerald-300' : 'text-gray-700 dark:text-gray-300'">Pembayaran Manual</p>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 leading-tight">Cash, Transfer Bank Manual, Giro, Cek, dll.</p>
                    </div>
                </button>

                <button
                    type="button"
                    @click="paymentType = 'online'"
                    :class="[
                        'p-4 rounded-lg border-2 text-left flex items-start gap-3 transition-all duration-200 focus:outline-none w-full',
                        paymentType === 'online'
                            ? 'border-blue-500 bg-blue-50/20 dark:bg-blue-950/10 dark:border-blue-400'
                            : 'border-gray-200 hover:border-gray-300 bg-white dark:bg-gray-900 dark:border-gray-800 dark:hover:border-gray-700'
                    ]"
                >
                    <div :class="[
                        'p-2 rounded-lg shrink-0',
                        paymentType === 'online' ? 'bg-blue-500 text-white' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'
                    ]">
                        <QrCode :size="20" />
                    </div>
                    <div>
                        <p class="font-bold text-sm" :class="paymentType === 'online' ? 'text-blue-800 dark:text-blue-300' : 'text-gray-700 dark:text-gray-300'">Pembayaran Online</p>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 leading-tight">Virtual Account, QRIS, Kartu Kredit (Midtrans)</p>
                    </div>
                </button>
            </div>

            <div v-if="selectedInvoices.length > 1" class="text-xs bg-gray-50 dark:bg-gray-800 p-3 rounded-lg max-h-32 overflow-y-auto border border-gray-200 dark:border-gray-700">
                <p class="font-bold text-gray-700 dark:text-gray-300 mb-2">Membayar nota berikut:</p>
                <div v-for="inv in selectedInvoices" :key="inv.invoice_id" class="flex justify-between text-gray-600 dark:text-gray-400 py-1">
                    <span>{{ inv.invoice_number }}</span>
                    <span class="font-mono">{{ formatCurrency(inv.sisa_tagihan !== undefined ? inv.sisa_tagihan : Math.max(0, inv.real_remaining_balance || (inv.total_amount - inv.amount_paid))) }}</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="md:col-span-2 flex flex-col gap-1.5 w-full text-left">
                    <div class="flex justify-between items-center w-full">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            Nominal Dibayar <span class="text-red-500">*</span>
                        </label>
                        <button 
                            type="button" 
                            @click="form.amount = maxRequiredAmount" 
                            class="text-[10px] font-extrabold text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 transition-colors focus:outline-none flex items-center gap-1"
                        >
                            [ Isi Maksimal: {{ formatCurrency(maxRequiredAmount) }} ]
                        </button>
                    </div>
                    <CurrencyInput v-model="form.amount" required :errorMessage="form.errors.amount || form.errors.total_amount" />
                </div>

                <div v-if="form.amount > maxRequiredAmount" class="md:col-span-2">
                    <div class="flex items-start gap-3 text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg p-3.5 dark:bg-amber-950/20 dark:border-amber-900 dark:text-amber-400 shadow-sm transition-all duration-300">
                        <AlertTriangle :size="16" class="shrink-0 mt-0.5 text-amber-600 dark:text-amber-400" />
                        <div>
                            <p class="font-bold text-sm mb-0.5">Kelebihan Pembayaran (Overpayment)</p>
                            <p class="leading-relaxed">Nominal dibayar melebihi sisa tagihan. Selisih sebesar <strong class="font-black text-amber-950 dark:text-amber-200 text-sm">{{ formatCurrency(form.amount - maxRequiredAmount) }}</strong> otomatis akan dicatat sebagai <strong>Saldo Deposit Klien</strong>.</p>
                        </div>
                    </div>
                </div>

                <!-- Mekanisme sesuai dengan opsi terpilih -->
                <template v-if="paymentType === 'manual'">
                    <SelectInput 
                        class="md:col-span-2"
                        label="Metode Pembayaran Manual *" 
                        v-model="form.payment_method_id" 
                        :options="filteredPaymentMethods" 
                        optionLabel="name" 
                        optionValue="payment_method_id" 
                        required 
                        :errorMessage="form.errors.payment_method_id" 
                    />

                    <DateInput label="Tanggal Pembayaran *" v-model="form.payment_date" required :errorMessage="form.errors.payment_date" />

                    <SelectInput 
                        label="Masuk ke Akun Kas/Bank *" 
                        v-model="form.company_bank_account_id" 
                        :options="formattedBankAccounts" 
                        optionLabel="display_label" 
                        optionValue="company_bank_account_id" 
                        required 
                        :errorMessage="form.errors.company_bank_account_id" 
                    />

                    <div v-if="showReferenceField" class="md:col-span-2">
                        <TextInput 
                            :label="referenceRequired ? 'Nomor Referensi/Cek *' : 'Nomor Referensi/Cek (Opsional)'" 
                            v-model="form.reference_number" 
                            placeholder="Contoh: TRF-BCA-001" 
                            :required="referenceRequired"
                            :errorMessage="form.errors.reference_number" 
                        />
                    </div>
                    
                    <div v-if="showProofField" class="md:col-span-2">
                        <FileInput 
                            :label="proofRequired ? 'Bukti Transfer *' : 'Bukti Transfer (Opsional)'" 
                            v-model="form.proof_of_payment" 
                            accept="image/*" 
                            :maxFileSize="2048000" 
                            :required="proofRequired"
                            :errorMessage="form.errors.proof_of_payment" 
                        />
                    </div>

                    <div class="md:col-span-2">
                        <TextInput label="Catatan Kasir" v-model="form.notes" placeholder="Tulis keterangan singkat..." :errorMessage="form.errors.notes" />
                    </div>
                </template>

                <template v-else-if="paymentType === 'online'">
                    <SelectInput 
                        class="md:col-span-2"
                        label="Penyedia Pembayaran Online *" 
                        v-model="form.payment_method_id" 
                        :options="filteredPaymentMethods" 
                        optionLabel="name" 
                        optionValue="payment_method_id" 
                        required 
                        :errorMessage="form.errors.payment_method_id" 
                    />

                    <div v-if="form.payment_method_id && configDescription" class="md:col-span-2">
                        <div class="flex items-center gap-2 text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 dark:bg-amber-900/20 dark:border-amber-800 dark:text-amber-400">
                            <Info :size="14" class="shrink-0" />
                            <span>{{ configDescription }}</span>
                        </div>
                    </div>
                </template>
            </div>

            <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex justify-end gap-3 mt-6">
                <SecondaryButton label="Batal" @click="close" type="button" />
                <PrimaryButton 
                    :label="isGateway ? 'Bayar dengan Gateway' : 'Proses Pembayaran'" 
                    :icon="isGateway ? QrCode : CheckCircle2" 
                    type="submit" 
                    :isLoading="form.processing || isProcessingGateway" 
                    :class="isGateway ? '!bg-blue-600 hover:!bg-blue-700 !border-blue-600' : '!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-md'" 
                />
            </div>
        </form>
    </BottomSheet>
</template>

