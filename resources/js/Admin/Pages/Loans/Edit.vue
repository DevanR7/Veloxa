<script setup>
import { Head, useForm } from '@inertiajs/vue3';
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
import { Save } from 'lucide-vue-next';

const props = defineProps({
    loan: Object,
    loanAccounts: Array,
    cashAccounts: Array
});

const formattedDate = props.loan.loan_date ? props.loan.loan_date.split('T')[0] : '';

const form = useForm({
    lender_name: props.loan.lender_name || '',
    reference_number: props.loan.reference_number || '',
    loan_date: formattedDate,
    principal_amount: parseFloat(props.loan.principal_amount) || 0,
    loan_account_id: props.loan.loan_account_id || '',
    cash_bank_account_id: props.loan.cash_bank_account_id || '',
    description: props.loan.description || ''
});

const submit = () => {
    form.put(route('admin.loans.update', props.loan.loan_id));
};
</script>

<template>
    <Head title="Edit Data Pinjaman" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Data Pinjaman" subtitle="Perbarui informasi pinjaman. Jika pinjaman berstatus aktif, jurnal terkait akan disesuaikan otomatis.">
            <BackButton :href="route('admin.loans.show', loan.loan_id)" />
        </PageHeader>

        <div v-if="loan.status === 'active'" class="max-w-4xl mb-6 p-4 bg-amber-50 border border-amber-200 rounded-xl text-amber-700 text-sm flex items-center gap-3">
            <i class="pi pi-exclamation-triangle text-xl"></i>
            <div>
                <strong>Perhatian:</strong> Dokumen ini sudah aktif dan jurnal telah diposting. Perubahan nilai pokok (Principal) akan mengubah nilai riwayat jurnal akuntansi.
            </div>
        </div>

        <form @submit.prevent="submit" class="max-w-4xl">
            <CardWrapper>
                <CardSection title="Informasi Pinjaman" description="Detail kreditur dan nilai pinjaman yang diterima.">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <TextInput v-model="form.lender_name" label="Nama Kreditur / Bank *" required :errorMessage="form.errors.lender_name" />
                        <TextInput v-model="form.reference_number" label="Nomor Referensi" :errorMessage="form.errors.reference_number" />
                        <DateInput v-model="form.loan_date" label="Tanggal Pinjaman Diterima *" required :errorMessage="form.errors.loan_date" />
                        <CurrencyInput v-model="form.principal_amount" label="Total Pinjaman Pokok *" required :errorMessage="form.errors.principal_amount" />
                    </div>
                </CardSection>

                <CardSection title="Pemetaan Akuntansi" description="Pilih akun Kas tujuan penerimaan dana dan Akun Hutang (Liabilitas).">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <SelectInput v-model="form.cash_bank_account_id" label="Akun Kas/Bank Penerima (Debit) *" required :options="cashAccounts.map(c => ({ value: c.account_id, label: `${c.account_number} - ${c.account_name}` }))" :errorMessage="form.errors.cash_bank_account_id" />
                        <SelectInput v-model="form.loan_account_id" label="Akun Hutang/Pinjaman (Kredit) *" required :options="loanAccounts.map(l => ({ value: l.account_id, label: `${l.account_number} - ${l.account_name}` }))" :errorMessage="form.errors.loan_account_id" />
                        <div class="md:col-span-2">
                            <TextareaInput v-model="form.description" label="Keterangan Tambahan" :rows="3" :errorMessage="form.errors.description" />
                        </div>
                    </div>
                </CardSection>

                <div class="p-6 bg-gray-50 flex justify-end gap-3 rounded-b-2xl border-t border-gray-100">
                    <PrimaryButton type="submit" :icon="Save" label="Simpan Perubahan" :isLoading="form.processing" />
                </div>
            </CardWrapper>
        </form>
    </AuthenticatedLayout>
</template>