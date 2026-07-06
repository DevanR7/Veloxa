<script setup>
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { useDraft } from '@/Composables/useDraft';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';

import { Save, Briefcase, Banknote, Building2, Clock, CheckCircle2, ArrowRightLeft, Send } from 'lucide-vue-next';

const props = defineProps({
    equityAccounts: Array,
    cashAccounts: Array,
});

const canBypass = computed(() => {
    const user = usePage().props.auth.user;
    return user?.isGlobal || user?.permissions?.includes('edit-equity-transactions');
});

const form = useForm({
    transaction_date: new Date().toISOString().split('T')[0],
    amount: 0,
    description: '',
    equity_account_id: null,
    cash_bank_account_id: null,
    submit_action: 'draft'
});

const { lastSaved, clearDraft } = useDraft('equity_create_form', form);

const submit = (actionType) => {
    form.submit_action = actionType;
    form.post(route('admin.equity-transactions.store'), {
        onSuccess: () => clearDraft()
    });
};
</script>

<template>
    <Head title="Catat Modal" />
    <AuthenticatedLayout>
        <PageHeader title="Pencatatan Transaksi Modal" subtitle="Catat mutasi investasi (setoran) maupun penarikan prive perusahaan dengan arsitektur klasik ERP.">
            <BackButton :href="route('admin.equity-transactions.index')" />
        </PageHeader>

        <form @submit.prevent="submit('draft')" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start pb-24 text-sm">
            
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
                        
                        <TextareaInput v-model="form.description" label="Keterangan / Tujuan *" placeholder="Cth: Setoran Modal Awal Tn. Budi..." required :rows="2" class="sm:col-span-2" :errorMessage="form.errors.description" />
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
                        <div class="sm:col-span-2 flex items-start gap-3 mt-2 text-[10px] font-medium text-gray-500 bg-white dark:bg-gray-900 p-3 rounded-lg border border-gray-200 dark:border-gray-700">
                            <ArrowRightLeft :size="16" class="text-blue-500 shrink-0" />
                            <p>Tipe transaksi (Setoran/Penarikan) akan dikalkulasi otomatis oleh sistem berdasarkan <strong>Saldo Normal</strong> dari Akun Ekuitas yang Anda pilih.</p>
                        </div>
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
            </div>

            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-t border-gray-200 dark:border-gray-800 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)] flex items-center justify-between">
                <div class="text-[11px] text-gray-400 flex items-center gap-1.5 font-medium ml-4">
                    <Clock :size="13" /> {{ lastSaved ? `Draft: ${lastSaved}` : 'Merekam form...' }}
                </div>
                <div class="flex justify-end gap-2 mr-2">
                    <BackButton :href="route('admin.equity-transactions.index')" label="Batal" class="hidden sm:block" />
                    <PrimaryButton type="button" @click="submit('draft')" :icon="Save" label="Simpan Draf" :isLoading="form.processing && form.submit_action === 'draft'" class="!bg-gray-600 hover:!bg-gray-700" />
                    <PrimaryButton v-if="canBypass" type="button" @click="submit('posting')" :icon="Send" label="Simpan & Posting" :isLoading="form.processing && form.submit_action === 'posting'" class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-md" />
                </div>
            </div>

        </form>
    </AuthenticatedLayout>
</template>
