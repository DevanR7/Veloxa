<script setup>
import { Head, useForm } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';

import { Save, Briefcase, Banknote, Building2, AlertTriangle } from 'lucide-vue-next';

const props = defineProps({
    transaction: Object,
    equityAccounts: Array,
    cashAccounts: Array,
});

const formattedDate = props.transaction.transaction_date ? props.transaction.transaction_date.split('T')[0] : '';

const form = useForm({
    transaction_date: formattedDate,
    amount: parseFloat(props.transaction.amount) || 0,
    description: props.transaction.description || '',
    equity_account_id: props.transaction.equity_account_id || null,
    cash_bank_account_id: props.transaction.cash_bank_account_id || null,
});

const submit = () => {
    form.put(route('admin.equity-transactions.update', props.transaction.transaction_id));
};
</script>

<template>
    <Head title="Edit Transaksi Modal" />
    <AuthenticatedLayout>
        <PageHeader title="Perbarui Transaksi Modal" subtitle="Revisi nilai nominal atau pemetaan akun buku besar sebelum berkas diposting.">
            <BackButton :href="route('admin.equity-transactions.show', transaction.transaction_id)" />
        </PageHeader>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start pb-24 text-sm">
            
            <div class="lg:col-span-8 space-y-6">
                <CardWrapper class="p-6 border-t-4 border-t-primary-500">
                    <h3 class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-widest mb-5 flex items-center gap-2">
                        <Briefcase :size="16" class="text-primary-500"/> Informasi Transaksi
                    </h3>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <DateInput v-model="form.transaction_date" label="Tanggal Transaksi *" required :errorMessage="form.errors.transaction_date" />
                        <div class="hidden sm:block"></div>
                        
                        <div class="sm:col-span-2">
                            <CurrencyInput v-model="form.amount" label="Nominal Mutasi *" required :errorMessage="form.errors.amount" class="!text-xl font-bold text-gray-900" />
                        </div>
                        
                        <TextareaInput v-model="form.description" label="Keterangan / Tujuan *" required :rows="2" class="sm:col-span-2" :errorMessage="form.errors.description" />
                    </div>
                </CardWrapper>

                <CardWrapper class="p-6 border-t-4 border-t-blue-500">
                    <h3 class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-widest mb-5 flex items-center gap-2">
                        <Building2 :size="16" class="text-blue-500"/> Pemetaan Akuntansi (Jurnal)
                    </h3>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 bg-gray-50 dark:bg-gray-800/40 p-5 rounded-lg border border-gray-100 dark:border-gray-800">
                        <SelectInput 
                            v-model="form.cash_bank_account_id" 
                            :options="cashAccounts.map(c => ({ value: c.account_id, label: `[${c.account_number}] ${c.account_name}` }))" 
                            label="Rekening Kas/Bank *" 
                            required filter 
                            :errorMessage="form.errors.cash_bank_account_id" 
                        />
                        <SelectInput 
                            v-model="form.equity_account_id" 
                            :options="equityAccounts.map(e => ({ value: e.account_id, label: `[${e.account_number}] ${e.account_name}` }))" 
                            label="Akun Modal (Ekuitas) *" 
                            required filter 
                            :errorMessage="form.errors.equity_account_id" 
                        />
                    </div>
                </CardWrapper>
            </div>

            <div class="lg:col-span-4 sticky top-6 space-y-6">
                <CardWrapper class="bg-primary-50/50 dark:bg-primary-900/10 border-primary-100 dark:border-primary-900/30">
                    <div class="p-6 text-sm text-primary-900 dark:text-primary-300 leading-relaxed space-y-3">
                        <h4 class="font-black text-primary-700 dark:text-primary-400 mb-2 flex items-center gap-2"><Banknote :size="18"/> Ringkasan Finansial</h4>
                        
                        <div class="mt-4 bg-white dark:bg-gray-900 shadow-sm p-4 rounded-lg border border-primary-200 dark:border-primary-900/50">
                            <div class="text-[10px] text-gray-500 font-bold uppercase tracking-wider mb-1">Nilai Dicatat</div>
                            <div class="text-2xl font-black text-primary-600 dark:text-primary-400 font-mono tracking-tight">
                                {{ new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(form.amount || 0) }}
                            </div>
                        </div>
                    </div>
                </CardWrapper>

                <div class="text-xs text-amber-700 bg-amber-50 dark:bg-amber-900/30 flex items-start gap-2 p-3 border border-amber-200 dark:border-amber-800 rounded-lg shadow-sm leading-relaxed">
                    <AlertTriangle :size="18" class="shrink-0 mt-0.5"/> 
                    Jika draf ini ditolak sebelumnya, menyimpan pembaruan otomatis akan mengembalikan status berkas ke antrean draf awal.
                </div>
            </div>

            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-t border-gray-200 dark:border-gray-800 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)] flex items-center justify-end gap-3">
                <BackButton :href="route('admin.equity-transactions.show', transaction.transaction_id)" label="Batal" />
                <PrimaryButton type="submit" :icon="Save" label="Perbarui Draf" :isLoading="form.processing" class="!bg-indigo-600 hover:!bg-indigo-700 shadow-md" />
            </div>

        </form>
    </AuthenticatedLayout>
</template>
