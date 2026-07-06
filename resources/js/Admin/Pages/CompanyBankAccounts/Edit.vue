<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';

import { Save, Landmark, Settings2, BookOpen } from 'lucide-vue-next';

const props = defineProps({
    account: Object,
    assetAccounts: Array,
    branches: Array
});

const branchOptions = [
    { label: '-- Pusat (HQ) --', value: null },
    ...props.branches
];

const form = useForm({
    branch_id: props.account.branch_id,
    bank_name: props.account.bank_name,
    account_name: props.account.account_name,
    account_number: props.account.account_number,
    chart_of_account_id: props.account.chart_of_account_id,
    is_active: !!props.account.is_active,
    show_in_invoice: !!props.account.show_in_invoice,
    show_in_purchase_order: !!props.account.show_in_purchase_order,
    show_in_client_portal: !!props.account.show_in_client_portal,
    show_in_pdf: !!props.account.show_in_pdf,
});

const submit = () => form.put(route('admin.company-bank-accounts.update', props.account.company_bank_account_id));
</script>

<template>
    <Head title="Edit Akun Bank" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Rekening" subtitle="Perbarui nomor atau pengaturan visibilitas rekening ini.">
            <BackButton :href="route('admin.company-bank-accounts.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="space-y-6">
                    <CardWrapper>
                        <CardSection title="Detail Bank" :icon="Landmark">
                            <div class="space-y-4">
                                <TextInput label="Nama Bank" v-model="form.bank_name" placeholder="Contoh: BCA, Mandiri, dll" required :errorMessage="form.errors.bank_name" />
                                <TextInput label="Nomor Rekening" v-model="form.account_number" placeholder="Ketik nomor rekening" :errorMessage="form.errors.account_number" />
                                <TextInput label="Nama Pemilik Rekening" v-model="form.account_name" placeholder="Atas nama (A/N)" required :errorMessage="form.errors.account_name" />
                                <SelectInput label="Dialokasikan ke Cabang" v-model="form.branch_id" :options="branchOptions" :errorMessage="form.errors.branch_id" />
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper>
                        <CardSection title="Integrasi Akuntansi" :icon="BookOpen">
                            <SelectInput label="Akun Buku Besar (COA)" v-model="form.chart_of_account_id" :options="assetAccounts" placeholder="Pilih akun aset kas/bank..." required :errorMessage="form.errors.chart_of_account_id" />
                            <p class="text-[11px] text-gray-500 mt-2">Setiap transaksi menggunakan rekening ini akan otomatis menjurnal ke akun COA yang dipilih.</p>
                        </CardSection>
                    </CardWrapper>
                </div>

                <div class="space-y-6">
                    <CardWrapper>
                        <CardSection title="Visibilitas & Pengaturan" :icon="Settings2">
                            <div class="space-y-5">
                                <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg dark:bg-gray-800/50 dark:border-gray-700">
                                    <h4 class="text-sm font-bold mb-3 text-gray-800 dark:text-gray-200 border-b pb-2 dark:border-gray-700">Tampilan Dokumen</h4>
                                    <div class="space-y-3">
                                        <CheckboxInput label="Tampilkan di Invoice Penjualan" v-model="form.show_in_invoice" />
                                        <CheckboxInput label="Tampilkan di Purchase Order" v-model="form.show_in_purchase_order" />
                                        <CheckboxInput label="Tampilkan di PDF Ekspor" v-model="form.show_in_pdf" />
                                        <CheckboxInput label="Tampilkan di Client Portal" v-model="form.show_in_client_portal" />
                                    </div>
                                </div>

                                <div class="pt-2 pl-1 border-t border-gray-100 dark:border-gray-800">
                                    <CheckboxInput label="Status Rekening Aktif" v-model="form.is_active" />
                                </div>
                            </div>
                        </CardSection>
                        
                        <div class="p-6 bg-gray-50 dark:bg-gray-800/50 flex justify-end gap-3 rounded-b-2xl border-t border-gray-100 dark:border-gray-800 mt-auto">
                            <BackButton label="Batal" :href="route('admin.company-bank-accounts.index')" />
                            <PrimaryButton type="submit" label="Simpan Perubahan" :icon="Save" :isLoading="form.processing" />
                        </div>
                    </CardWrapper>
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>

