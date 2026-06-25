<script setup>
import { computed } from 'vue';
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

import { Save, Info, Wallet } from 'lucide-vue-next';

const props = defineProps({ 
    equityAccounts: Array, 
    cashAccounts: Array 
});

const form = useForm({
    transaction_date: new Date(), 
    amount: 0, 
    description: '', 
    equity_account_id: null, 
    cash_bank_account_id: null
});

// Format Dropdown
const formattedEquityAccounts = computed(() => props.equityAccounts.map(acc => ({ label: `${acc.account_number} - ${acc.account_name} (Saldo Normal: ${acc.normal_balance})`, value: acc.account_id })));
const formattedCashAccounts = computed(() => props.cashAccounts.map(acc => ({ label: `${acc.account_number} - ${acc.account_name}`, value: acc.account_id })));

const submit = () => {
    if (form.amount <= 0) return alert("Nominal transaksi harus lebih besar dari Rp 0.");
    
    const parseDate = (dObj) => {
        if (!dObj) return '';
        const target = new Date(dObj);
        return `${target.getFullYear()}-${String(target.getMonth() + 1).padStart(2, '0')}-${String(target.getDate()).padStart(2, '0')}`;
    };

    form.transform((data) => ({ 
        ...data, 
        transaction_date: parseDate(data.transaction_date)
    })).post(route('admin.equity-transactions.store'));
};
</script>

<template>
    <Head title="Catat Ekuitas Baru" />

    <AuthenticatedLayout>
        <PageHeader title="Pencatatan Ekuitas Baru" subtitle="Catat aliran modal masuk (Investasi) atau dana keluar untuk pemilik (Prive).">
            <BackButton :href="route('admin.equity-transactions.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="pb-20">
            <CardWrapper class="p-8 border-t-4 border-t-blue-600 max-w-4xl mx-auto shadow-sm dark:bg-gray-900 bg-white">
                
                <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-900/50 p-4 rounded-xl flex items-start gap-3 mb-8">
                    <Info class="text-blue-500 shrink-0 mt-0.5" :size="20" />
                    <div>
                        <h4 class="text-sm font-bold text-blue-800 dark:text-blue-400">Deteksi Otomatis Jenis Transaksi</h4>
                        <p class="text-xs text-blue-600 dark:text-blue-500/80 mt-1">Sistem akan otomatis mengenali apakah ini <strong>Setoran Modal</strong> atau <strong>Prive</strong> berdasarkan saldo normal dari Akun Ekuitas yang Anda pilih di bawah.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <CurrencyInput v-model="form.amount" label="Nominal Ekuitas (Rp) *" required class="text-3xl !text-blue-600 font-black tracking-tight" :errorMessage="form.errors.amount" />
                    <DateInput v-model="form.transaction_date" label="Tanggal Transaksi *" required :errorMessage="form.errors.transaction_date" />
                </div>

                <div class="border-t border-gray-100 dark:border-gray-800 my-6"></div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <SelectInput v-model="form.equity_account_id" :options="formattedEquityAccounts" label="Pilih Akun Ekuitas (Modal/Prive) *" required filter :errorMessage="form.errors.equity_account_id" />
                    <SelectInput v-model="form.cash_bank_account_id" :options="formattedCashAccounts" label="Pilih Akun Kas/Bank Sumber *" required filter :errorMessage="form.errors.cash_bank_account_id" />
                </div>

                <div class="mb-2">
                    <TextareaInput v-model="form.description" label="Keterangan / Deskripsi Transaksi *" placeholder="Cth: Setoran modal awal operasional dari Bapak Direktur Utama..." required :rows="3" :errorMessage="form.errors.description" />
                </div>

            </CardWrapper>

            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-t shadow-2xl flex justify-end gap-3 px-8">
                <BackButton :href="route('admin.equity-transactions.index')" label="Batal" />
                <PrimaryButton type="submit" :icon="Save" label="Posting Transaksi" :isLoading="form.processing" class="!bg-blue-600 hover:!bg-blue-700 !border-blue-600" />
            </div>
        </form>
    </AuthenticatedLayout>
</template>