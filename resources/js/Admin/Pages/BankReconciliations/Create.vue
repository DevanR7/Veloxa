<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';

import { Play, Info } from 'lucide-vue-next';

const props = defineProps({ bankAccounts: Array });

const form = useForm({
    company_bank_account_id: null,
    statement_date: new Date(), 
    statement_balance: 0, 
});

const formattedBanks = computed(() => props.bankAccounts.map(b => ({ 
    label: `${b.bank_name} - ${b.account_number} (${b.account_name})`, 
    value: b.company_bank_account_id 
})));

const submit = () => {
    const parseDate = (dObj) => {
        if (!dObj) return '';
        const target = new Date(dObj);
        return `${target.getFullYear()}-${String(target.getMonth() + 1).padStart(2, '0')}-${String(target.getDate()).padStart(2, '0')}`;
    };

    form.transform((data) => ({ 
        ...data, 
        statement_date: parseDate(data.statement_date)
    })).post(route('admin.bank-reconciliations.store'));
};
</script>

<template>
    <Head title="Mulai Rekonsiliasi Baru" />

    <AuthenticatedLayout>
        <PageHeader title="Inisialisasi Kertas Kerja Rekonsiliasi" subtitle="Tentukan target rekonsiliasi berdasarkan dokumen rekening koran dari bank Anda.">
            <BackButton :href="route('admin.bank-reconciliations.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="pb-20">
            <CardWrapper class="p-8 border-t-4 border-t-blue-600 max-w-4xl mx-auto shadow-sm dark:bg-gray-900 bg-white">
                
                <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-900/50 p-4 rounded-xl flex items-start gap-3 mb-8">
                    <Info class="text-blue-500 shrink-0 mt-0.5" :size="20" />
                    <div>
                        <h4 class="text-sm font-bold text-blue-800 dark:text-blue-400">Siapkan Rekening Koran Anda</h4>
                        <p class="text-xs text-blue-600 dark:text-blue-500/80 mt-1">Masukkan saldo akhir (*Ending Balance*) persis seperti yang tertera di lembar rekening koran bank Anda pada tanggal (*Cut-off Date*) yang Anda pilih.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <SelectInput v-model="form.company_bank_account_id" :options="formattedBanks" label="Pilih Rekening Kas/Bank *" required filter :errorMessage="form.errors.company_bank_account_id" class="md:col-span-2" />
                    
                    <DateInput v-model="form.statement_date" label="Tanggal Tutup Koran (Cut-off Date) *" required :errorMessage="form.errors.statement_date" />
                    <CurrencyInput v-model="form.statement_balance" label="Saldo Akhir Fisik Bank (IDR) *" required class="text-3xl !text-blue-600 font-black tracking-tight" :errorMessage="form.errors.statement_balance" />
                </div>

            </CardWrapper>

            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-t shadow-2xl flex justify-end gap-3 px-8">
                <BackButton :href="route('admin.bank-reconciliations.index')" label="Batal" />
                <PrimaryButton type="submit" :icon="Play" label="Buka Kertas Kerja" :isLoading="form.processing" class="!bg-blue-600 hover:!bg-blue-700 !border-blue-600 shadow-md px-6" />
            </div>
        </form>
    </AuthenticatedLayout>
</template>