<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Modal from '@/Components/UI/Modal.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import { WalletCards, HandCoins } from 'lucide-vue-next';

const props = defineProps({
    show: Boolean,
    loan: Object,
    cashAccounts: Array,
    expenseAccounts: Array,
});

const emit = defineEmits(['close']);

const form = useForm({
    payment_date: new Date().toISOString().split('T')[0],
    principal_paid: 0,
    interest_paid: 0,
    cash_bank_account_id: null,
    interest_expense_account_id: null,
    notes: '',
});

// Reset saat dibuka
watch(() => props.show, (isOpen) => {
    if (isOpen) {
        form.reset();
        form.payment_date = new Date().toISOString().split('T')[0];
    }
});

// LOGIKA AUTO-CUT NOMINAL (Mencegah input melebihi sisa hutang)
watch(() => form.principal_paid, (newVal) => {
    if (newVal > props.loan?.remaining_balance) {
        form.principal_paid = props.loan?.remaining_balance;
    }
});

// Fungsi Tombol Auto-Max (Lunasi Semua)
const setMaxPrincipal = () => {
    form.principal_paid = props.loan?.remaining_balance || 0;
};

const totalPaid = computed(() => Number(form.principal_paid) + Number(form.interest_paid));
const remainingBalanceAfter = computed(() => Math.max(0, Number(props.loan?.remaining_balance || 0) - Number(form.principal_paid)));

const submit = () => {
    form.post(route('admin.loan-payments.store', props.loan.loan_id), {
        preserveScroll: true,
        onSuccess: () => {
            emit('close');
        }
    });
};

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
</script>

<template>
    <Modal :show="show" header="Catat Pembayaran / Cicilan Pinjaman" maxWidth="2xl" @close="$emit('close')">
        <form @submit.prevent="submit" class="p-2 pb-4">
            
            <div class="mb-6 bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800 rounded-lg p-4 flex items-center justify-between shadow-sm">
                <div>
                    <p class="text-xs font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-widest mb-0.5">Sisa Hutang Saat Ini</p>
                    <p class="text-3xl font-black text-indigo-700 dark:text-indigo-300 font-mono tracking-tight">
                        {{ formatCurrency(loan?.remaining_balance) }}
                    </p>
                </div>
                <div class="w-14 h-14 bg-white dark:bg-gray-800 rounded-full flex items-center justify-center shadow-sm text-indigo-500 shrink-0 border border-indigo-100 dark:border-gray-700">
                    <HandCoins :size="28" />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <DateInput v-model="form.payment_date" label="Tanggal Pembayaran *" required :errorMessage="form.errors.payment_date" />
                
                <SelectInput 
                    v-model="form.cash_bank_account_id" 
                    :options="cashAccounts.map(c => ({ value: c.account_id, label: `${c.account_number} - ${c.account_name}` }))" 
                    label="Rekening Pengeluaran (Kredit) *" 
                    required filter 
                    :errorMessage="form.errors.cash_bank_account_id" 
                />

                <div class="md:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-5 p-5 bg-gray-50 dark:bg-gray-800/40 rounded-lg border border-gray-100 dark:border-gray-800">
                    <div class="flex flex-col gap-1.5 w-full">
                        <div class="flex items-center justify-between">
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Bayar Pokok Hutang *</label>
                            <button type="button" @click="setMaxPrincipal" class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400 bg-indigo-100 dark:bg-indigo-900/50 px-2 py-0.5 rounded-md hover:bg-indigo-200 transition-colors uppercase tracking-wider">
                                Lunasi (Max)
                            </button>
                        </div>
                        <CurrencyInput v-model="form.principal_paid" :max="loan?.remaining_balance" required :errorMessage="form.errors.principal_paid" class="!text-lg font-bold" />
                    </div>

                    <CurrencyInput v-model="form.interest_paid" label="Bayar Bunga Hutang" :errorMessage="form.errors.interest_paid" class="!text-lg font-bold" />
                    
                    <div class="sm:col-span-2" v-if="form.interest_paid > 0">
                        <SelectInput 
                            v-model="form.interest_expense_account_id" 
                            :options="expenseAccounts.map(e => ({ value: e.account_id, label: `${e.account_number} - ${e.account_name}` }))" 
                            label="Akun Beban Bunga *" 
                            required filter 
                            :errorMessage="form.errors.interest_expense_account_id" 
                        />
                    </div>
                </div>

                <div class="md:col-span-2">
                    <TextareaInput v-model="form.notes" label="Keterangan / Catatan Tambahan" :rows="2" placeholder="Cth: Pembayaran cicilan bulan ke-1..." :errorMessage="form.errors.notes" />
                </div>
            </div>

            <div class="mt-6 pt-5 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row justify-between items-center gap-4">
                <div class="text-sm flex items-center bg-gray-50 dark:bg-gray-800 px-3 py-1.5 rounded-lg border border-gray-100 dark:border-gray-700">
                    <span class="text-gray-500 font-medium">Sisa Hutang Setelahnya:</span>
                    <span class="font-mono font-black ml-2 text-base" :class="remainingBalanceAfter === 0 ? 'text-green-600 dark:text-green-400' : 'text-gray-900 dark:text-white'">
                        {{ formatCurrency(remainingBalanceAfter) }}
                    </span>
                    <span v-if="remainingBalanceAfter === 0" class="text-[10px] bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-400 border border-green-200 dark:border-green-800 px-1.5 py-0.5 rounded-md font-black ml-2 uppercase tracking-widest shadow-sm">LUNAS</span>
                </div>

                <div class="flex gap-3 w-full sm:w-auto">
                    <SecondaryButton label="Batal" @click="$emit('close')" type="button" class="w-full sm:w-auto" />
                    <PrimaryButton type="submit" :icon="WalletCards" :label="`Bayar ${formatCurrency(totalPaid)}`" :isLoading="form.processing" :disabled="totalPaid <= 0" class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 w-full sm:w-auto shadow-md" />
                </div>
            </div>
        </form>
    </Modal>
</template>
