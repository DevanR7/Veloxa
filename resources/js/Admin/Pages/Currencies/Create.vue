<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';

import TextInput from '@/Components/Form/TextInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';

import { Save, FileText, Banknote } from 'lucide-vue-next';

const toast = useToast();

const form = useForm({
    code: '',
    name: '',
    symbol: '',
    exchange_rate: 1.000000,
    is_base: false,
    is_active: true,
});

const submit = () => {
    form.post(route('admin.currencies.store'), {
        onSuccess: () => {
            toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Mata uang baru telah ditambahkan.', life: 3000 });
        }
    });
};
</script>

<template>
    <Head title="Tambah Mata Uang" />

    <AuthenticatedLayout>
        <PageHeader title="Tambah Mata Uang" subtitle="Masukkan data mata uang baru untuk transaksi.">
            <BackButton :href="route('admin.currencies.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full">
            <CardWrapper class="max-w-4xl">
                <CardSection title="Informasi Mata Uang" :icon="Banknote">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <TextInput 
                            v-model="form.code" 
                            label="Kode Mata Uang" 
                            placeholder="Cth: USD, EUR, SGD" 
                            required 
                            maxlength="3"
                            class="uppercase"
                            :errorMessage="form.errors.code" 
                        />
                        
                        <TextInput 
                            v-model="form.name" 
                            label="Nama Mata Uang" 
                            placeholder="Cth: US Dollar, Euro" 
                            required 
                            :errorMessage="form.errors.name" 
                        />

                        <TextInput 
                            v-model="form.symbol" 
                            label="Simbol" 
                            placeholder="Cth: $, €, ¥" 
                            required 
                            :errorMessage="form.errors.symbol" 
                        />

                        <div class="flex flex-col gap-1.5">
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                Kurs Tukar terhadap Base (IDR) <span class="text-red-500">*</span>
                            </label>
                            <input 
                                type="number" 
                                step="0.000001" 
                                v-model="form.exchange_rate" 
                                class="w-full px-4 py-2 border rounded-lg dark:bg-gray-900 dark:border-gray-700 disabled:opacity-50"
                                placeholder="Cth: 15500.00"
                                required
                            />
                            <p v-if="form.errors.exchange_rate" class="text-sm text-red-600 mt-1">{{ form.errors.exchange_rate }}</p>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-col gap-3">
                        <CheckboxInput 
                            v-model="form.is_base" 
                            label="Jadikan sebagai Mata Uang Dasar (Base Currency)" 
                            :errorMessage="form.errors.is_base"
                        />
                        <p class="text-xs text-gray-500 ml-7 -mt-2">Peringatan: Mengubah mata uang dasar akan mempengaruhi laporan keuangan secara global.</p>
                        
                        <CheckboxInput 
                            v-model="form.is_active" 
                            label="Status Aktif" 
                            :errorMessage="form.errors.is_active"
                        />
                    </div>
                </CardSection>

                <div class="p-6 bg-gray-50 dark:bg-gray-900 border-t border-gray-100 dark:border-gray-800 flex justify-end gap-3 rounded-b-xl">
                    <SecondaryButton label="Batal" :href="route('admin.currencies.index')" />
                    <PrimaryButton :icon="Save" label="Simpan Data" type="submit" :loading="form.processing" />
                </div>
            </CardWrapper>
        </form>
    </AuthenticatedLayout>
</template>
