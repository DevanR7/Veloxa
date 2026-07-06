<script setup>
import { watch, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';

import Modal from '@/Components/UI/Modal.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';

import { Undo2 } from 'lucide-vue-next';

const props = defineProps({
    show: Boolean,
    poId: {
        type: [String, Number],
        required: true
    },
    availableOverpayment: {
        type: Number,
        default: 0
    },
    companyBankAccounts: {
        type: Array,
        default: () => []
    }
});

const emit = defineEmits(['update:show', 'success']);

const form = useForm({
    refund_amount: 0,
    refund_date: new Date(),
    company_bank_account_id: null,
    notes: ''
});

// Format opsi Bank agar tampilannya lengkap dan informatif tanpa "null"
const formattedBankAccounts = computed(() => {
    return props.companyBankAccounts.map(bank => {
        // Jika account_number ada, tambahkan strip. Jika tidak, kosongkan.
        const accNum = bank.account_number ? ` - ${bank.account_number}` : '';
        return {
            ...bank,
            display_label: `${bank.bank_name}${accNum} (${bank.account_name})`
        };
    });
});

// Update form saat props berubah (modal dibuka)
watch(() => props.show, (newVal) => {
    if (newVal) {
        form.refund_amount = props.availableOverpayment;
        form.company_bank_account_id = null;
        form.notes = '';
        form.clearErrors();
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
        refund_amount: data.refund_amount, // pastikan mengirim key yang benar ke controller
        refund_date: parseDate(data.refund_date)
    })).post(route('admin.purchase-orders.refund', { purchaseOrder: props.poId }), {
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
    <!-- Gunakan properti header bawaan Modal.vue agar posisinya benar di atas -->
    <Modal :show="show" header="Tarik Refund Tunai (Cashback)" maxWidth="40rem" @close="close">
        <form @submit.prevent="submit" class="p-4 sm:p-6 space-y-5">
            
            <!-- Informasi Saldo Tersedia -->
            <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-lg border border-amber-200 dark:border-amber-800 flex justify-between items-center">
                <span class="text-sm font-semibold text-amber-800 dark:text-amber-400">Total Saldo Refund Tersedia:</span>
                <span class="text-xl font-black text-amber-600">{{ formatCurrency(availableOverpayment) }}</span>
            </div>

            <!-- Grid Input -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="md:col-span-2">
                    <CurrencyInput
                        v-model="form.refund_amount"
                        label="Nominal Ditarik (Rp) *"
                        :errorMessage="form.errors.refund_amount"
                        required
                    />
                    <p class="text-xs text-red-500 mt-1" v-if="form.refund_amount > availableOverpayment">
                        Peringatan: Nominal melebihi saldo deposit yang tersedia.
                    </p>
                </div>

                <DateInput
                    v-model="form.refund_date"
                    label="Tanggal Penarikan *"
                    :errorMessage="form.errors.refund_date"
                    required
                />

                <SelectInput
                    v-model="form.company_bank_account_id"
                    label="Masuk ke Akun Kas/Bank *"
                    :options="formattedBankAccounts"
                    optionLabel="display_label"
                    optionValue="company_bank_account_id"
                    :errorMessage="form.errors.company_bank_account_id"
                    required
                />

                <div class="md:col-span-2">
                    <TextInput
                        v-model="form.notes"
                        label="Catatan (Opsional)"
                        :errorMessage="form.errors.notes"
                        placeholder="Contoh: Tarik tunai uang kelebihan dari supplier"
                    />
                </div>
            </div>

            <!-- Footer Action Buttons (Menggunakan prop label) -->
            <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex justify-end gap-3 mt-6">
                <SecondaryButton label="Batal" @click="close" type="button" />
                
                <PrimaryButton 
                    :label="form.processing ? 'Memproses...' : 'Proses Refund'" 
                    :icon="Undo2" 
                    type="submit" 
                    :isLoading="form.processing"
                    :disabled="form.processing || form.refund_amount <= 0 || form.refund_amount > availableOverpayment"
                    class="!bg-amber-600 hover:!bg-amber-700 !border-amber-600" 
                />
            </div>
        </form>
    </Modal>
</template>

