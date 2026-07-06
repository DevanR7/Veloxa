<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';

import { Save, ArrowRightLeft, Building2, AlertTriangle } from 'lucide-vue-next';

const props = defineProps({
    transfer: Object,
    bankAccounts: Array,
    expenseAccounts: Array
});

const form = useForm({
    transfer_date: props.transfer.transfer_date ? props.transfer.transfer_date.split('T')[0] : new Date().toISOString().split('T')[0],
    amount: props.transfer.amount,
    from_bank_account_id: props.transfer.from_bank_account_id,
    to_bank_account_id: props.transfer.to_bank_account_id,
    admin_fee_amount: props.transfer.admin_fee_amount || 0,
    admin_fee_account_id: props.transfer.admin_fee_account_id || null,
    reference_number: props.transfer.reference_number || '',
    notes: props.transfer.notes || '',
    action: props.transfer.status === 'draft' ? 'draft' : (props.transfer.status === 'pending' ? 'pending' : 'completed')
});

// Format Dropdown: "Nama Bank - Nomor Rekening (Atas Nama)"
const formattedBankAccounts = computed(() => {
    return props.bankAccounts?.map(bank => {
        const accNum = bank.account_number ? ` - ${bank.account_number}` : '';
        return {
            ...bank,
            display_label: `${bank.bank_name}${accNum} (${bank.account_name})`
        };
    }) || [];
});

const isSameAccount = computed(() => {
    return form.from_bank_account_id && form.to_bank_account_id && form.from_bank_account_id === form.to_bank_account_id;
});

const totalDanaKeluar = computed(() => {
    const nominal = Number(form.amount) || 0;
    const admin = Number(form.admin_fee_amount) || 0;
    return nominal + admin;
});

const submit = (actionType) => {
    form.action = actionType;
    form.put(route('admin.internal-transfers.update', props.transfer.transfer_id));
};
</script>

<template>
    <Head title="Edit Mutasi Kas Internal" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Mutasi Kas/Bank" subtitle="Perbarui atau posting mutasi internal yang berstatus draft/pending.">
            <BackButton :href="route('admin.internal-transfers.index')" />
        </PageHeader>

        <form @submit.prevent="submit('completed')" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start pb-20">
            
            <div class="lg:col-span-8 space-y-6">
                <CardWrapper class="p-6 border-t-4 border-t-indigo-500">
                    <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300 uppercase tracking-widest mb-4 flex items-center gap-2"><Building2 :size="16"/> Rute Perpindahan Uang</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 items-center">
                        <div class="lg:col-span-2">
                            <SelectInput v-model="form.from_bank_account_id" :options="formattedBankAccounts" optionLabel="display_label" optionValue="company_bank_account_id" label="Sumber Dana (Keluar Dari) *" required filter :errorMessage="form.errors.from_bank_account_id" />
                        </div>
                        
                        <div class="hidden lg:flex justify-center text-gray-300 dark:text-gray-600 mt-4">
                            <ArrowRightLeft :size="28" />
                        </div>
                        
                        <div class="lg:col-span-2">
                            <SelectInput v-model="form.to_bank_account_id" :options="formattedBankAccounts" optionLabel="display_label" optionValue="company_bank_account_id" label="Tujuan Dana (Masuk Ke) *" required filter :errorMessage="form.errors.to_bank_account_id" />
                        </div>
                    </div>

                    <div v-if="isSameAccount" class="mt-4 flex gap-2 text-xs text-red-600 bg-red-50 p-3 rounded-lg border border-red-200 dark:bg-red-950/30 dark:border-red-900 font-bold">
                        <AlertTriangle :size="16" class="shrink-0" />
                        Rekening sumber dan rekening tujuan tidak boleh sama! Silakan ubah salah satunya.
                    </div>
                </CardWrapper>

                <CardWrapper class="p-6">
                    <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300 uppercase tracking-widest mb-4 flex items-center gap-2"><ArrowRightLeft :size="16"/> Rincian Transaksi</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <CurrencyInput v-model="form.amount" label="Nominal Dipindahkan (Rp) *" required :errorMessage="form.errors.amount" class="sm:col-span-2 text-xl" />
                        
                        <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-6 bg-gray-50 dark:bg-gray-800/50 p-4 rounded-lg border border-gray-100 dark:border-gray-800/50 mt-2">
                            <CurrencyInput v-model="form.admin_fee_amount" label="Biaya Admin Bank (Rp) - Opsional" :errorMessage="form.errors.admin_fee_amount" />
                            <SelectInput v-model="form.admin_fee_account_id" :options="props.expenseAccounts" optionLabel="label" optionValue="value" label="Pilih Akun Biaya Admin" :required="form.admin_fee_amount > 0" filter :errorMessage="form.errors.admin_fee_account_id" />
                        </div>

                        <DateInput v-model="form.transfer_date" label="Tanggal Mutasi / Transfer *" required :errorMessage="form.errors.transfer_date" />
                        
                        <TextInput v-model="form.reference_number" label="Nomor Referensi Struk Bank" placeholder="Opsional (Cth: TRF-BCA-123)" :errorMessage="form.errors.reference_number" />
                        
                        <TextareaInput v-model="form.notes" label="Keterangan / Memo (Opsional)" placeholder="Cth: Pemindahan dana dari Kasir ke Rekening Utama..." :rows="3" class="sm:col-span-2" :errorMessage="form.errors.notes" />
                    </div>
                </CardWrapper>
            </div>

            <div class="lg:col-span-4 sticky top-6">
                <CardWrapper class="bg-indigo-50/50 dark:bg-indigo-900/10 border-indigo-100 dark:border-indigo-800">
                    <div class="p-6 text-sm text-indigo-900 dark:text-indigo-300 leading-relaxed space-y-3">
                        <h4 class="font-black text-indigo-700 dark:text-indigo-400 mb-2">Informasi Akuntansi</h4>
                        <p>Fungsi Mutasi Internal (Internal Transfer) digunakan murni untuk memindahkan saldo kas/bank perusahaan.</p>
                        <p>Sistem akan secara otomatis membuat <strong>Jurnal Penyeimbang (Double Entry)</strong> tanpa menyentuh akun Pendapatan (Revenue) maupun Pengeluaran (Expense), kecuali terdapat Biaya Admin Bank.</p>
                        
                        <div class="mt-4 bg-white dark:bg-gray-900 shadow-sm p-4 rounded-lg border border-indigo-200 dark:border-indigo-800">
                            <div class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Total Dana Keluar (Rek. Asal)</div>
                            <div class="text-2xl font-black text-indigo-700 dark:text-indigo-400 font-mono">
                                {{ new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(totalDanaKeluar) }}
                            </div>
                        </div>

                        <div class="p-3 bg-white/60 dark:bg-gray-900/50 rounded-lg border border-indigo-200/50 font-mono text-[10px] mt-2 leading-relaxed">
                            [D] Kas Bank Tujuan<br>
                            <span v-if="form.admin_fee_amount > 0">[D] Biaya Admin Bank<br></span>
                            [K] Kas Bank Sumber
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-t shadow-2xl flex flex-wrap justify-end gap-3">
                <BackButton :href="route('admin.internal-transfers.index')" label="Batal" />
                <button type="button" @click="submit('draft')" :disabled="form.processing || isSameAccount" class="px-6 py-2.5 rounded-lg font-bold text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 shadow-sm transition-all focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    Perbarui Draft
                </button>
                <button type="button" @click="submit('pending')" :disabled="form.processing || isSameAccount" class="px-6 py-2.5 rounded-lg font-bold text-blue-700 dark:text-blue-200 bg-blue-50 dark:bg-blue-900/30 border border-blue-300 dark:border-blue-700 hover:bg-blue-100 dark:hover:bg-blue-800 shadow-sm transition-all focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    Perbarui & Pending
                </button>
                <PrimaryButton type="submit" :icon="Save" label="Posting (Selesai)" :isLoading="form.processing" :disabled="isSameAccount" class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-md" />
            </div>
        </form>
    </AuthenticatedLayout>
</template>
