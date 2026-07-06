<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useDraft } from '@/Composables/useDraft';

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

import { Save, User, Calendar, Tag, FileText, HandCoins, Building2, Clock, CheckCircle2 } from 'lucide-vue-next';

const props = defineProps({
    loanAccounts: Array,
    cashAccounts: Array
});

const form = useForm({
    lender_name: '',
    reference_number: '',
    loan_date: new Date().toISOString().split('T')[0],
    principal_amount: 0,
    description: '',
    loan_account_id: null,
    cash_bank_account_id: null,
});

const { lastSaved, clearDraft } = useDraft('loan_create', form);

const submit = () => {
    form.post(route('admin.loans.store'), {
        onSuccess: () => clearDraft()
    });
};
</script>

<template>
    <Head title="Catat Pinjaman Baru" />

    <AuthenticatedLayout>
        <PageHeader title="Penerimaan Pinjaman Baru" subtitle="Catat data pencairan hutang/pinjaman ke dalam perusahaan.">
            <BackButton :href="route('admin.loans.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start pb-24">
            
            <div class="lg:col-span-8 space-y-6">
                <CardWrapper class="p-6 border-t-4 border-t-indigo-500">
                    <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300 uppercase tracking-widest mb-5 flex items-center gap-2">
                        <User :size="16" class="text-indigo-500"/> Informasi Kreditur & Referensi
                    </h3>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <DateInput v-model="form.loan_date" label="Tanggal Pencairan *" required :errorMessage="form.errors.loan_date" />
                        <TextInput v-model="form.lender_name" label="Nama Pemberi Pinjaman *" placeholder="Cth: Bank BCA / Tn. Budi" required :leftIcon="User" :errorMessage="form.errors.lender_name" />
                        
                        <div class="sm:col-span-2">
                            <CurrencyInput v-model="form.principal_amount" label="Nominal Pokok Pinjaman *" required :errorMessage="form.errors.principal_amount" class="!text-xl font-bold" />
                        </div>
                        
                        <TextInput v-model="form.reference_number" label="Nomor Referensi Struk" placeholder="Opsional (Cth: REF-123)" :leftIcon="Tag" :errorMessage="form.errors.reference_number" class="sm:col-span-2" />
                        <TextareaInput v-model="form.description" label="Keterangan / Memo" placeholder="Opsional" :rows="3" class="sm:col-span-2" :errorMessage="form.errors.description" />
                    </div>
                </CardWrapper>

                <CardWrapper class="p-6 border-t-4 border-t-blue-500">
                    <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300 uppercase tracking-widest mb-5 flex items-center gap-2">
                        <Building2 :size="16" class="text-blue-500"/> Pemetaan Akuntansi (Jurnal)
                    </h3>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 bg-gray-50 dark:bg-gray-800/40 p-5 rounded-lg border border-gray-100 dark:border-gray-800">
                        <SelectInput 
                            v-model="form.cash_bank_account_id" 
                            :options="cashAccounts.map(c => ({ value: c.account_id, label: `${c.account_number} - ${c.account_name}` }))" 
                            label="Rekening Penerima Dana (Debit) *" 
                            required filter 
                            :errorMessage="form.errors.cash_bank_account_id" 
                        />
                        <SelectInput 
                            v-model="form.loan_account_id" 
                            :options="loanAccounts.map(l => ({ value: l.account_id, label: `${l.account_number} - ${l.account_name}` }))" 
                            label="Akun Hutang Induk (Kredit) *" 
                            required filter 
                            :errorMessage="form.errors.loan_account_id" 
                        />
                    </div>
                </CardWrapper>
            </div>

            <div class="lg:col-span-4 sticky top-6 space-y-6">
                <CardWrapper class="bg-indigo-50/50 dark:bg-indigo-900/10 border-indigo-100 dark:border-indigo-800">
                    <div class="p-6 text-sm text-indigo-900 dark:text-indigo-300 leading-relaxed space-y-3">
                        <h4 class="font-black text-indigo-700 dark:text-indigo-400 mb-2 flex items-center gap-2"><HandCoins :size="18"/> Ringkasan Finansial</h4>
                        <p class="text-xs">Pinjaman yang diinput akan disimpan sebagai <strong class="font-bold uppercase tracking-widest bg-indigo-100 dark:bg-indigo-900/50 px-1 rounded">Draft</strong> terlebih dahulu.</p>
                        
                        <div class="mt-4 bg-white dark:bg-gray-900 shadow-sm p-4 rounded-lg border border-indigo-200 dark:border-indigo-800">
                            <div class="text-[10px] text-gray-500 font-bold uppercase tracking-wider mb-1">Total Dana Diterima</div>
                            <div class="text-2xl font-black text-indigo-700 dark:text-indigo-400 font-mono tracking-tight">
                                {{ new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(form.principal_amount || 0) }}
                            </div>
                        </div>

                        <div class="p-3 bg-white/60 dark:bg-gray-900/50 rounded-lg border border-indigo-200/50 font-mono text-[10px] mt-2 leading-relaxed text-indigo-800 dark:text-indigo-300">
                            <span class="font-bold">[Debit]</span> Kas & Bank Tujuan<br>
                            <span class="font-bold">[Kredit]</span> Akun Hutang (Liabilitas)
                        </div>
                    </div>
                </CardWrapper>

                <div class="text-xs text-gray-500 flex items-center gap-2 p-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-sm">
                    <CheckCircle2 :size="16" class="text-green-500 shrink-0"/> Penomoran Gapless otomatis dihasilkan berdasarkan tanggal.
                </div>
            </div>

            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-t border-gray-200 dark:border-gray-800 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)] flex items-center justify-between">
                <div class="text-[11px] text-gray-500 dark:text-gray-400 flex items-center gap-1.5 font-medium ml-2 sm:ml-4">
                    <Clock :size="14" class="text-indigo-500 hidden sm:block" /> 
                    {{ lastSaved ? `Draft: ${lastSaved}` : 'Merekam ketikan...' }}
                </div>
                <div class="flex gap-3">
                    <BackButton :href="route('admin.loans.index')" label="Batal" />
                    <PrimaryButton type="submit" :icon="Save" label="Simpan sebagai Draft" :isLoading="form.processing" class="!bg-indigo-600 hover:!bg-indigo-700 shadow-md" />
                </div>
            </div>

        </form>
    </AuthenticatedLayout>
</template>
