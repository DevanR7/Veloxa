<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';

import { Save, BookOpen, KeyRound } from 'lucide-vue-next';

const props = defineProps({
    account: Object,
    parentAccounts: Array,
    accountTypes: Array,
    normalBalances: Array,
});

const parentOptions = [
    { label: '-- Tidak Ada (Jadikan Induk Utama) --', value: null },
    ...props.parentAccounts
];

const form = useForm({
    account_number: props.account.account_number,
    account_name: props.account.account_name,
    account_type: props.account.account_type,
    normal_balance: props.account.normal_balance,
    parent_account_id: props.account.parent_account_id,
    is_active: !!props.account.is_active,
    description: props.account.description || '',
});

const submit = () => form.put(route('admin.chart-of-accounts.update', props.account.account_id));
</script>

<template>
    <Head title="Edit Akun COA" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Akun (COA)" subtitle="Ubah parameter buku besar ini.">
            <BackButton :href="route('admin.chart-of-accounts.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="space-y-6">
                    <CardWrapper>
                        <CardSection title="Kredensial Akun" :icon="KeyRound">
                            <div class="space-y-4">
                                <TextInput label="Nomor Akun" v-model="form.account_number" required :errorMessage="form.errors.account_number" />
                                <TextInput label="Nama Akun" v-model="form.account_name" required :errorMessage="form.errors.account_name" />
                                <SelectInput label="Induk Akun (Parent)" v-model="form.parent_account_id" :options="parentOptions" :errorMessage="form.errors.parent_account_id" />
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <div class="space-y-6">
                    <CardWrapper>
                        <CardSection title="Parameter Akuntansi" :icon="BookOpen">
                            <div class="space-y-4">
                                <div class="grid grid-cols-2 gap-4">
                                    <SelectInput label="Tipe Akun" v-model="form.account_type" :options="accountTypes" required :errorMessage="form.errors.account_type" />
                                    <SelectInput label="Saldo Normal" v-model="form.normal_balance" :options="normalBalances" required :errorMessage="form.errors.normal_balance" />
                                </div>
                                <TextareaInput label="Deskripsi / Catatan" v-model="form.description" :rows="2" :errorMessage="form.errors.description" />
                                <div class="pt-2">
                                    <CheckboxInput label="Status Akun Aktif" v-model="form.is_active" />
                                </div>
                            </div>
                        </CardSection>
                        
                        <div class="p-6 bg-gray-50 dark:bg-gray-800/50 flex justify-end gap-3 rounded-b-2xl border-t border-gray-100 dark:border-gray-800 mt-auto">
                            <BackButton label="Batal" :href="route('admin.chart-of-accounts.index')" />
                            <PrimaryButton type="submit" label="Simpan Perubahan" :icon="Save" :isLoading="form.processing" />
                        </div>
                    </CardWrapper>
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
