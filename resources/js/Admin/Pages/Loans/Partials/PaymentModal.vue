<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Modal from '@/Components/UI/Modal.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import { Banknote, Calculator } from 'lucide-vue-next';

const props = defineProps({
    show: Boolean,
    loan: Object,
    cashAccounts: Array,
    expenseAccounts: Array
});

const emit = defineEmits(['close']);

const form = useForm({
    payment_date: new Date().toISOString().split('T')[0],
    principal_paid: 0,
    interest_paid: 0,
    cash_bank_account_id: '',
    interest_expense_account_id: '',
    notes: ''
});

// Hitung total bayar otomatis
const totalPaid = computed(() => {
    return parseFloat(form.principal_paid || 0) + parseFloat(form.interest_paid || 0);
});

const remainingAfterPayment = computed(() => {
    return parseFloat(props.loan?.remaining_balance || 0) - parseFloat(form.principal_paid || 0);
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

const submit = () => {
    form.post(route('admin.loan-payments.store', props.loan.loan_id), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            emit('close');
        }
    });
};

watch(() => props.show, (isOpen) => {
    if (isOpen) {
        // Set default bayar pokok ke semua sisa saldo jika ingin dilunasi langsung
        // form.principal_paid = parseFloat(props.loan?.remaining_balance || 0);
    }
});
</script>

<template>
    <Modal :show="show" maxWidth="2xl" @close="$emit('close')">
        <div class="p-6 border-b border-gray-100 dark:border-gray-800 flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-green-100 dark:bg-green-900/40 text-green-600 flex items-center justify-center">
                <Banknote :size="20" />
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">Catat Pembayaran Pinjaman</h2>
                <p class="text-sm text-gray-500">Sisa Hutang Pokok saat ini: <strong class="text-indigo-600">{{ formatCurrency(loan?.remaining_balance) }}</strong></p>
            </div>
        </div>

        <form @submit.prevent="submit" class="p-6 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <DateInput 
                    v-model="form.payment_date" 
                    label="Tanggal Pembayaran *" 
                    :errorMessage="form.errors.payment_date" 
                    required 
                />
                
                <SelectInput
                    v-model="form.cash_bank_account_id"
                    label="Keluar dari Akun Kas/Bank *"
                    :options="cashAccounts.map(c => ({ value: c.account_id, label: `${c.account_number} - ${c.account_name}` }))"
                    :errorMessage="form.errors.cash_bank_account_id"
                    required
                />

                <CurrencyInput 
                    v-model="form.principal_paid" 
                    label="Nilai Bayar Pokok (Principal) *" 
                    :errorMessage="form.errors.principal_paid" 
                    required 
                />

                <CurrencyInput 
                    v-model="form.interest_paid" 
                    label="Nilai Bayar Bunga (Interest)" 
                    :errorMessage="form.errors.interest_paid" 
                />

                <div class="md:col-span-2" v-if="form.interest_paid > 0">
                    <SelectInput
                        v-model="form.interest_expense_account_id"
                        label="Pilih Akun Beban Bunga *"
                        :options="expenseAccounts.map(e => ({ value: e.account_id, label: `${e.account_number} - ${e.account_name}` }))"
                        :errorMessage="form.errors.interest_expense_account_id"
                        required
                    />
                </div>

                <div class="md:col-span-2">
                    <TextareaInput 
                        v-model="form.notes" 
                        label="Catatan Pembayaran" 
                        placeholder="Cth: Pembayaran cicilan bulan ke-3 via transfer BCA" 
                        :rows="2" 
                    />
                </div>
            </div>

            <div class="bg-gray-50 dark:bg-gray-800/50 p-4 rounded-xl border border-gray-200 dark:border-gray-700 mt-4 flex justify-between items-center">
                <div class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                    <Calculator :size="20"/> 
                    <span class="text-sm font-medium">Total Dana Keluar (Kredit Kas)</span>
                </div>
                <div class="text-right">
                    <p class="text-2xl font-black font-mono text-gray-900 dark:text-white">{{ formatCurrency(totalPaid) }}</p>
                    <p v-if="remainingAfterPayment < 0" class="text-xs text-red-500 font-bold">Peringatan: Overpayment (Kelebihan Bayar)</p>
                    <p v-else class="text-xs text-green-600 font-bold">Sisa Pinjaman: {{ formatCurrency(remainingAfterPayment) }}</p>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                <SecondaryButton type="button" @click="$emit('close')">Batal</SecondaryButton>
                <PrimaryButton 
                    type="submit" 
                    :icon="Banknote" 
                    label="Simpan Pembayaran" 
                    :isLoading="form.processing" 
                    :disabled="remainingAfterPayment < 0"
                />
            </div>
        </form>
    </Modal>
</template>