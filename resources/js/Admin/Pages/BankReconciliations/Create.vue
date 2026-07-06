<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useDraft } from '@/Composables/useDraft';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';

import { Save, BookCheck, WalletCards, Building2, AlertTriangle, Play } from 'lucide-vue-next';

const props = defineProps({
    bankAccounts: Array,
});

const form = useForm({
    company_bank_account_id: null,
    statement_date: new Date().toISOString().split('T')[0],
    statement_balance: 0,
});

const { clearDraft } = useDraft('recon_create_form', form);

const submit = () => {
    form.post(route('admin.bank-reconciliations.store'), {
        onSuccess: () => clearDraft()
    });
};
</script>

<template>
    <Head title="Mulai Rekonsiliasi" />
    <AuthenticatedLayout>
        <PageHeader title="Mulai Rekonsiliasi Bank" subtitle="Buat kertas kerja baru untuk mencocokkan saldo fisik dengan saldo Buku Besar.">
            <BackButton :href="route('admin.bank-reconciliations.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start pb-24 text-sm">
            <div class="lg:col-span-8 space-y-6">
                <CardWrapper class="p-6 border-t-4 border-t-indigo-500">
                    <h3 class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-widest mb-5 flex items-center gap-2">
                        <WalletCards :size="16" class="text-indigo-500"/> Informasi Rekening Koran (Statement)
                    </h3>
                    
                    <div class="grid grid-cols-1 gap-5">
                        <SelectInput 
                            v-model="form.company_bank_account_id" 
                            :options="bankAccounts.map(b => ({ value: b.company_bank_account_id, label: `[${b.account_number || '-'}] ${b.bank_name} - ${b.account_name}` }))" 
                            label="Pilih Rekening Bank (Kas) *" 
                            required filter 
                            :errorMessage="form.errors.company_bank_account_id" 
                        />
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 p-4 bg-gray-50 dark:bg-gray-800/40 rounded-lg border border-gray-100 dark:border-gray-800 mt-2">
                            <DateInput v-model="form.statement_date" label="Tanggal Statement (Periode) *" required :errorMessage="form.errors.statement_date" />
                            <CurrencyInput v-model="form.statement_balance" label="Saldo Akhir Fisik Bank *" required :errorMessage="form.errors.statement_balance" class="!text-xl font-bold" />
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <div class="lg:col-span-4 sticky top-6 space-y-6">
                <CardWrapper class="bg-indigo-50/50 dark:bg-indigo-900/10 border-indigo-100 dark:border-indigo-900/30">
                    <div class="p-6 text-sm text-indigo-900 dark:text-indigo-300 leading-relaxed space-y-3">
                        <h4 class="font-black text-indigo-700 dark:text-indigo-400 mb-2 flex items-center gap-2"><BookCheck :size="18"/> Kertas Kerja</h4>
                        <p class="text-xs leading-relaxed">Setelah menekan tombol <strong>Mulai</strong>, sistem akan membuat Kertas Kerja Rekonsiliasi dan menarik semua transaksi jurnal dari akun ini hingga tanggal statement terpilih.</p>
                    </div>
                </CardWrapper>
                <div class="text-xs text-amber-700 bg-amber-50 dark:bg-amber-900/30 flex items-start gap-2 p-3 border border-amber-200 dark:border-amber-800 rounded-lg shadow-sm leading-relaxed">
                    <AlertTriangle :size="18" class="shrink-0 mt-0.5"/> 
                    Pastikan Saldo Akhir Fisik (Statement Balance) diinput dengan benar sesuai nominal yang tertera pada dokumen rekening koran Anda.
                </div>
            </div>

            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-t border-gray-200 dark:border-gray-800 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)] flex items-center justify-end gap-3">
                <BackButton :href="route('admin.bank-reconciliations.index')" label="Batal" />
                <PrimaryButton type="submit" :icon="Play" label="Mulai Pencocokan" :isLoading="form.processing" class="!bg-indigo-600 hover:!bg-indigo-700 shadow-md" />
            </div>
        </form>
    </AuthenticatedLayout>
</template>
