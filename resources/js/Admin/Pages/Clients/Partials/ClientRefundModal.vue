<script setup>
import { watch, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';

import BottomSheet from '@/Components/UI/BottomSheet.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';

import { Undo2, Banknote } from 'lucide-vue-next';

const props = defineProps({
    show: Boolean,
    clientId: {
        type: [String, Number],
        required: true
    },
    availableBalance: {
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

// Format opsi Bank agar tampilannya lengkap
const formattedBankAccounts = computed(() => {
    return props.companyBankAccounts.map(bank => {
        const accNum = bank.account_number ? ` - ${bank.account_number}` : '';
        return {
            ...bank,
            display_label: `${bank.bank_name}${accNum} (${bank.account_name})`
        };
    });
});

watch(() => props.show, (newVal) => {
    if (newVal) {
        form.refund_amount = props.availableBalance;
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
        refund_amount: data.refund_amount,
        refund_date: parseDate(data.refund_date)
    })).post(route('admin.clients.refund-deposit', props.clientId), {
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
    <BottomSheet :show="show" header="Tarik Tunai Deposit Klien (Refund)" maxWidth="38rem" @close="close">
        <form @submit.prevent="submit" class="p-4 sm:p-6 space-y-5">
            
            <div class="bg-emerald-50/70 dark:bg-emerald-950/30 p-4 rounded-md border border-emerald-200 dark:border-emerald-800 flex justify-between items-center">
                <div class="flex items-center gap-2 text-emerald-800 dark:text-emerald-300">
                    <Banknote :size="18" />
                    <span class="text-xs font-semibold uppercase tracking-wider">Total Saldo Bisa Ditarik:</span>
                </div>
                <span class="text-xl font-bold font-mono text-emerald-700 dark:text-emerald-300">{{ formatCurrency(availableBalance) }}</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <CurrencyInput 
                        v-model="form.refund_amount" 
                        label="Nominal Ditarik (Rp) *" 
                        :errorMessage="form.errors.refund_amount" 
                        required 
                    />
                    <p class="text-xs text-red-500 mt-1" v-if="form.refund_amount > availableBalance">
                        Peringatan: Nominal melebihi saldo yang tersedia.
                    </p>
                </div>

                <div>
                    <DateInput 
                        v-model="form.refund_date" 
                        label="Tanggal Penarikan *" 
                        :errorMessage="form.errors.refund_date" 
                        required 
                    />
                </div>

                <div>
                    <SelectInput 
                        v-model="form.company_bank_account_id" 
                        label="Kas / Bank Perusahaan *" 
                        :options="formattedBankAccounts" 
                        optionLabel="display_label" 
                        optionValue="company_bank_account_id" 
                        :errorMessage="form.errors.company_bank_account_id" 
                        placeholder="Pilih Rekening Kas/Bank"
                        required 
                    />
                </div>

                <div class="md:col-span-2">
                    <TextInput 
                        v-model="form.notes" 
                        label="Catatan / Referensi (Opsional)" 
                        :errorMessage="form.errors.notes" 
                        placeholder="Contoh: Pengembalian dana overpayment via transfer Bank Mandiri" 
                    />
                </div>
            </div>

            <div class="pt-4 border-t border-gray-150 dark:border-gray-800 flex justify-end gap-3 mt-6">
                <SecondaryButton label="Batal" @click="close" type="button" :disabled="form.processing" />
                <PrimaryButton 
                    :label="form.processing ? 'Memproses...' : 'Proses Pencairan'" 
                    :icon="Undo2" 
                    type="submit" 
                    :loading="form.processing"
                    severity="success"
                    :disabled="form.processing || form.refund_amount <= 0 || form.refund_amount > availableBalance"
                />
            </div>
        </form>
    </BottomSheet>
</template>
