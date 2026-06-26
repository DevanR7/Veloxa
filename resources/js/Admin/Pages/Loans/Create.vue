<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useDraft } from '@/Composables/useDraft';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import { FileEdit, Clock } from 'lucide-vue-next';

const props = defineProps({
    loanAccounts: Array,
    cashAccounts: Array
});

const form = useForm({
    lender_name: '',
    reference_number: '',
    loan_date: new Date().toISOString().split('T')[0], 
    principal_amount: 0,
    loan_account_id: '',
    cash_bank_account_id: '',
    description: ''
});

// Inisialisasi Auto-save Draft
const { lastSaved, clearDraft } = useDraft('loan_create_draft', form);

const submit = () => {
    form.post(route('admin.loans.store'), {
        onSuccess: () => {
            clearDraft(); // Bersihkan memori lokal jika berhasil disimpan ke DB
        }
    });
};
</script>

<template>
    <Head title="Tambah Pinjaman Baru" />

    <AuthenticatedLayout>
        <PageHeader title="Penerimaan Pinjaman Baru" subtitle="Input data pinjaman yang masuk ke kas perusahaan. Sistem akan menyimpan sebagai Draft terlebih dahulu.">
            <BackButton :href="route('admin.loans.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="max-w-4xl">
            <CardWrapper>
                <CardSection title="Informasi Pinjaman" description="Detail kreditur dan nilai pinjaman yang diterima.">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <TextInput v-model="form.lender_name" label="Nama Kreditur / Bank *" placeholder="Cth: Bank BCA / Tn. Budi" :errorMessage="form.errors.lender_name" required />
                        <TextInput v-model="form.reference_number" label="Nomor Referensi" placeholder="Cth: SPK-001 / Nomor Rekening" :errorMessage="form.errors.reference_number" />
                        <DateInput v-model="form.loan_date" label="Tanggal Pinjaman Diterima *" :errorMessage="form.errors.loan_date" required />
                        <CurrencyInput v-model="form.principal_amount" label="Total Pinjaman Pokok *" :errorMessage="form.errors.principal_amount" required />
                    </div>
                </CardSection>

                <CardSection title="Pemetaan Akuntansi" description="Pilih akun Kas tujuan penerimaan dana dan Akun Hutang (Liabilitas).">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <SelectInput v-model="form.cash_bank_account_id" label="Akun Kas/Bank Penerima (Debit) *" :options="cashAccounts.map(c => ({ value: c.account_id, label: `${c.account_number} - ${c.account_name}` }))" :errorMessage="form.errors.cash_bank_account_id" required />
                        <SelectInput v-model="form.loan_account_id" label="Akun Hutang/Pinjaman (Kredit) *" :options="loanAccounts.map(l => ({ value: l.account_id, label: `${l.account_number} - ${l.account_name}` }))" :errorMessage="form.errors.loan_account_id" required />
                        <div class="md:col-span-2">
                            <TextareaInput v-model="form.description" label="Keterangan Tambahan" placeholder="Tuliskan catatan terkait pinjaman ini jika ada..." :rows="3" :errorMessage="form.errors.description" />
                        </div>
                    </div>
                </CardSection>

                <div class="p-6 bg-gray-50 dark:bg-gray-800/50 flex flex-col sm:flex-row justify-between items-center gap-4 rounded-b-2xl border-t border-gray-100 dark:border-gray-800">
                    <div class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1.5 font-medium">
                        <Clock :size="14" class="text-indigo-400" /> 
                        {{ lastSaved ? `Draft tersimpan otomatis: ${lastSaved}` : 'Menunggu input untuk menyimpan otomatis...' }}
                    </div>
                    
                    <PrimaryButton type="submit" :icon="FileEdit" label="Simpan sebagai Draft" :isLoading="form.processing" />
                </div>
            </CardWrapper>
        </form>
    </AuthenticatedLayout>
</template>