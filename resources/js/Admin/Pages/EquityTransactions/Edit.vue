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

import { Save, AlertTriangle } from 'lucide-vue-next';

const props = defineProps({ 
    transaction: Object,
    equityAccounts: Array, 
    cashAccounts: Array 
});

// Tidak perlu spoofing _method: 'PUT' karena form ini murni teks (tidak ada unggah berkas/gambar)
const form = useForm({
    transaction_date: props.transaction.transaction_date ? new Date(props.transaction.transaction_date) : new Date(), 
    amount: props.transaction.amount || 0, 
    description: props.transaction.description || '', 
    equity_account_id: props.transaction.equity_account_id, 
    cash_bank_account_id: props.transaction.cash_bank_account_id
});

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
    })).put(route('admin.equity-transactions.update', props.transaction.transaction_id));
};
</script>

<template>
    <Head title="Revisi Transaksi Ekuitas" />

    <AuthenticatedLayout>
        <PageHeader title="Revisi Transaksi Ekuitas" subtitle="Perbarui data pencatatan modal yang telah diposting sebelumnya.">
            <BackButton :href="route('admin.equity-transactions.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="pb-20">
            <CardWrapper class="p-8 border-t-4 border-t-amber-500 max-w-4xl mx-auto shadow-sm dark:bg-gray-900 bg-white">
                
                <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-900/50 p-4 rounded-xl flex items-start gap-3 mb-8">
                    <AlertTriangle class="text-amber-500 shrink-0 mt-0.5" :size="20" />
                    <div>
                        <h4 class="text-sm font-bold text-amber-800 dark:text-amber-400">Peringatan Audit Trail</h4>
                        <p class="text-xs text-amber-600 dark:text-amber-500/80 mt-1">Mengubah data di halaman ini akan secara otomatis memperbarui jurnal yang sudah terbentuk di Buku Besar pada tanggal transaksi terkait.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <CurrencyInput v-model="form.amount" label="Nominal Ekuitas (Rp) *" required class="text-3xl !text-amber-600 font-black tracking-tight" :errorMessage="form.errors.amount" />
                    <DateInput v-model="form.transaction_date" label="Tanggal Transaksi *" required :errorMessage="form.errors.transaction_date" />
                </div>

                <div class="border-t border-gray-100 dark:border-gray-800 my-6"></div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <SelectInput v-model="form.equity_account_id" :options="formattedEquityAccounts" label="Pilih Akun Ekuitas (Modal/Prive) *" required filter :errorMessage="form.errors.equity_account_id" />
                    <SelectInput v-model="form.cash_bank_account_id" :options="formattedCashAccounts" label="Pilih Akun Kas/Bank Sumber *" required filter :errorMessage="form.errors.cash_bank_account_id" />
                </div>

                <div class="mb-2">
                    <TextareaInput v-model="form.description" label="Keterangan / Deskripsi Transaksi *" required :rows="3" :errorMessage="form.errors.description" />
                </div>

            </CardWrapper>

            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-t shadow-2xl flex justify-end gap-3 px-8">
                <BackButton :href="route('admin.equity-transactions.index')" label="Batal" />
                <PrimaryButton type="submit" :icon="Save" label="Perbarui & Sinkronkan Jurnal" :isLoading="form.processing" class="!bg-amber-600 hover:!bg-amber-700 !border-amber-600" />
            </div>
        </form>
    </AuthenticatedLayout>
</template>