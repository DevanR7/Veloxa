<script setup>
import { ref, watch, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';

import Modal from '@/Components/UI/Modal.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import FileInput from '@/Components/Form/FileInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';

import { Banknote, Info, AlertTriangle } from 'lucide-vue-next';

const props = defineProps({
    show: Boolean,
    // Bisa 1 PO (Object) atau array dari beberapa PO [{po_id, po_number, sisa_tagihan, ...}]
    selectedPOs: {
        type: Array,
        required: true,
        default: () => []
    },
    supplierId: {
        type: [String, Number],
        required: true
    },
    supplierBalance: { // Saldo Deposit Supplier
        type: Number,
        default: 0
    },
    paymentMethods: Array,
    companyBankAccounts: Array
});

const emit = defineEmits(['update:show', 'success']);

// Hitung total sisa tagihan dari semua PO yang dipilih
const totalRemainingBalance = computed(() => {
    return props.selectedPOs.reduce((sum, po) => {
        // Ambil dari sisa_tagihan (jika dari API Bulk) atau hitung manual
        const sisa = po.sisa_tagihan !== undefined ? po.sisa_tagihan : Math.max(0, po.grand_total - po.amount_paid);
        return sum + sisa;
    }, 0);
});

// Menghitung nominal maksimal pembayaran yang diperlukan (tergantung pemakaian deposit)
const maxRequiredAmount = computed(() => {
    if (form.use_debit_balance) {
        return Math.max(0, totalRemainingBalance.value - props.supplierBalance);
    }
    return totalRemainingBalance.value;
});

// ==========================================================
// LOGIKA DINAMIS: Ikuti internal_input_config
// ==========================================================
const selectedMethod = computed(() =>
    props.paymentMethods?.find(m => m.payment_method_id === form.payment_method_id) ?? null
);

const inputConfig = computed(() => selectedMethod.value?.internal_input_config ?? 'none');

// Apakah field bukti transfer perlu ditampilkan?
const showProofField = computed(() => ['proof_only', 'proof_and_reference'].includes(inputConfig.value));
// Apakah field nomor referensi perlu ditampilkan?
const showReferenceField = computed(() => ['reference_only', 'proof_and_reference'].includes(inputConfig.value));
// Apakah field bukti wajib diisi?
const proofRequired = computed(() => showProofField.value);
// Apakah field referensi wajib diisi?
const referenceRequired = computed(() => showReferenceField.value);

// Label deskripsi config metode terpilih
const configDescription = computed(() => {
    switch (inputConfig.value) {
        case 'proof_only': return 'Metode ini memerlukan unggahan bukti transfer.';
        case 'reference_only': return 'Metode ini memerlukan nomor referensi/cek.';
        case 'proof_and_reference': return 'Metode ini memerlukan bukti transfer dan nomor referensi.';
        default: return null;
    }
});

const form = useForm({
    supplier_id: props.supplierId,
    po_ids: [],
    total_amount: 0,
    payment_date: new Date(),
    payment_method_id: null,
    company_bank_account_id: null,
    reference_number: '',
    proof_of_payment: null,
    use_debit_balance: false,
    notes: ''
});

// Format opsi Bank agar tampilannya rapi tanpa "null"
const formattedBankAccounts = computed(() => {
    return props.companyBankAccounts?.map(bank => {
        const accNum = bank.account_number ? ` - ${bank.account_number}` : '';
        return {
            ...bank,
            display_label: `${bank.bank_name}${accNum} (${bank.account_name})`
        };
    }) || [];
});

// Bersihkan field bukti/referensi saat metode berganti agar tidak terkirim data stale
watch(() => form.payment_method_id, () => {
    form.reference_number = '';
    form.proof_of_payment = null;
});

// Update form saat props berubah (modal dibuka)
watch(() => props.show, (newVal) => {
    if (newVal) {
        form.supplier_id = props.supplierId;
        form.po_ids = props.selectedPOs.map(po => po.po_id);
        form.payment_method_id = null;
        form.reference_number = '';
        form.proof_of_payment = null;
        form.use_debit_balance = false;
        
        // Auto-fill amount dengan sisa tagihan dikurangi deposit (jika ada)
        form.total_amount = totalRemainingBalance.value;
    }
});

watch(() => form.use_debit_balance, (useDeposit) => {
    if (useDeposit) {
        form.total_amount = Math.max(0, totalRemainingBalance.value - props.supplierBalance);
    } else {
        form.total_amount = totalRemainingBalance.value;
    }
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

const submit = () => {
    const parseDate = (dObj) => {
        if (!dObj) return null;
        const d = new Date(dObj);
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    };
    
    form.transform((data) => ({
        ...data,
        payment_date: parseDate(data.payment_date)
    })).post(route('admin.bulk-purchase-payments.store'), {
        preserveScroll: true,
        onSuccess: () => {
            emit('update:show', false);
            emit('success');
            form.reset();
        }
    });
};

const close = () => {
    emit('update:show', false);
};
</script>

<template>
    <Modal :show="show" header="Proses Pembayaran" maxWidth="40rem" @close="close">
        <form @submit.prevent="submit" class="p-4 sm:p-6 space-y-5">
            
            <!-- Ringkasan Tagihan -->
            <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg border border-blue-100 dark:border-blue-800 flex flex-col gap-2">
                <div class="flex justify-between items-center">
                    <span class="text-sm font-semibold text-blue-800 dark:text-blue-300">Total Tagihan ({{ selectedPOs.length }} PO):</span>
                    <span class="text-xl font-black text-blue-700 dark:text-blue-400">{{ formatCurrency(totalRemainingBalance) }}</span>
                </div>
                
                <div v-if="supplierBalance > 0" class="flex justify-between items-center pt-2 mt-2 border-t border-blue-200 dark:border-blue-800/50">
                    <CheckboxInput v-model="form.use_debit_balance" label="Gunakan Saldo Deposit Supplier" />
                    <span class="font-bold text-orange-600">- {{ formatCurrency(supplierBalance) }}</span>
                </div>
            </div>

            <!-- Daftar PO (hanya tampil jika bulk > 1) -->
            <div v-if="selectedPOs.length > 1" class="text-xs bg-gray-50 dark:bg-gray-800 p-3 rounded-lg max-h-32 overflow-y-auto border border-gray-200 dark:border-gray-700">
                <p class="font-bold text-gray-700 dark:text-gray-300 mb-2">Membayar PO berikut:</p>
                <div v-for="po in selectedPOs" :key="po.po_id" class="flex justify-between text-gray-600 dark:text-gray-400 py-1">
                    <span>{{ po.po_number }}</span>
                    <span class="font-mono">{{ formatCurrency(po.sisa_tagihan !== undefined ? po.sisa_tagihan : (po.grand_total - po.amount_paid)) }}</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="md:col-span-2 flex flex-col gap-1.5 w-full text-left">
                    <div class="flex justify-between items-center w-full">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            Nominal Uang Keluar (Rp) <span class="text-red-500">*</span>
                        </label>
                        <button 
                            type="button" 
                            @click="form.total_amount = maxRequiredAmount" 
                            class="text-[10px] font-extrabold text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 transition-colors focus:outline-none flex items-center gap-1"
                        >
                            [ Gunakan Maksimal: {{ formatCurrency(maxRequiredAmount) }} ]
                        </button>
                    </div>
                    <CurrencyInput v-model="form.total_amount" required :errorMessage="form.errors.total_amount" />
                </div>

                <!-- Alert Overpayment (Kelebihan Bayar) -->
                <div v-if="form.total_amount > maxRequiredAmount" class="md:col-span-2">
                    <div class="flex items-start gap-3 text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg p-3.5 dark:bg-amber-950/20 dark:border-amber-900 dark:text-amber-400 shadow-sm transition-all duration-300">
                        <AlertTriangle :size="16" class="shrink-0 mt-0.5 text-amber-600 dark:text-amber-400" />
                        <div>
                            <p class="font-bold text-sm mb-0.5">Kelebihan Pembayaran (Overpayment)</p>
                            <p class="leading-relaxed">Nominal bayar melebihi sisa tagihan PO. Selisih sebesar <strong class="font-black text-amber-950 dark:text-amber-200 text-sm">{{ formatCurrency(form.total_amount - maxRequiredAmount) }}</strong> otomatis akan dicatat sebagai <strong>Saldo Deposit Supplier</strong>.</p>
                        </div>
                    </div>
                </div>

                <DateInput label="Tanggal Pembayaran *" v-model="form.payment_date" required :errorMessage="form.errors.payment_date" />
                
                <SelectInput 
                    label="Metode Pembayaran *" 
                    v-model="form.payment_method_id" 
                    :options="paymentMethods" 
                    optionLabel="name" 
                    optionValue="payment_method_id" 
                    required 
                    :errorMessage="form.errors.payment_method_id" 
                />
                
                <div class="md:col-span-2">
                    <SelectInput 
                        label="Akun Kas/Bank Pengirim *" 
                        v-model="form.company_bank_account_id" 
                        :options="formattedBankAccounts" 
                        optionLabel="display_label" 
                        optionValue="company_bank_account_id" 
                        required 
                        :errorMessage="form.errors.company_bank_account_id" 
                    />
                </div>

                <!-- Info konfigurasi metode yang dipilih -->
                <div v-if="form.payment_method_id && configDescription" class="md:col-span-2">
                    <div class="flex items-center gap-2 text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 dark:bg-amber-900/20 dark:border-amber-800 dark:text-amber-400">
                        <Info :size="14" class="shrink-0" />
                        <span>{{ configDescription }}</span>
                    </div>
                </div>

                <!-- FIELD DINAMIS: Nomor Referensi (hanya tampil jika reference_only / proof_and_reference) -->
                <div v-if="showReferenceField" class="md:col-span-2">
                    <TextInput 
                        :label="referenceRequired ? 'Nomor Referensi/Cek *' : 'Nomor Referensi/Cek (Opsional)'" 
                        v-model="form.reference_number" 
                        placeholder="Contoh: TRF-BCA-001" 
                        :required="referenceRequired"
                        :errorMessage="form.errors.reference_number" 
                    />
                </div>
                
                <!-- FIELD DINAMIS: Bukti Transfer (hanya tampil jika proof_only / proof_and_reference) -->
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
                    <TextInput label="Catatan Tambahan" v-model="form.notes" placeholder="Tulis keterangan singkat..." :errorMessage="form.errors.notes" />
                </div>
            </div>

            <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex justify-end gap-3 mt-6">
                <SecondaryButton label="Batal" @click="close" type="button" />
                <PrimaryButton label="Proses Pembayaran" :icon="Banknote" type="submit" :isLoading="form.processing" />
            </div>
        </form>
    </Modal>
</template>

