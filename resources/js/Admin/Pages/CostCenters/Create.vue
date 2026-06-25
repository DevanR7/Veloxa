<script setup>
import { Head, useForm } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';

import { Save, Building2 } from 'lucide-vue-next';

const form = useForm({
    code: '',
    name: '',
    description: '',
    is_active: true
});

const submit = () => {
    form.post(route('admin.cost-centers.store'));
};
</script>

<template>
    <Head title="Tambah Cost Center" />

    <AuthenticatedLayout>
        <PageHeader title="Tambah Pusat Biaya Baru" subtitle="Definisikan unit atau divisi baru sebagai entitas akuntansi penyerap anggaran.">
            <BackButton :href="route('admin.cost-centers.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="pb-20">
            <CardWrapper class="p-6 border-t-4 border-t-indigo-600 max-w-3xl mx-auto shadow-sm">
                
                <div class="grid grid-cols-1 md:grid-cols-12 gap-5 mb-5">
                    <div class="md:col-span-4">
                        <TextInput v-model="form.code" label="Kode Cost Center *" required placeholder="Cth: MKT, HRD, IT" :errorMessage="form.errors.code" class="uppercase" />
                    </div>
                    <div class="md:col-span-8">
                        <TextInput v-model="form.name" label="Nama Departemen / Unit *" required placeholder="Cth: Sales & Marketing Divison" :errorMessage="form.errors.name" />
                    </div>
                </div>

                <div class="mb-5">
                    <TextareaInput v-model="form.description" label="Deskripsi Operasional / Keterangan" placeholder="Masukkan cakupan alokasi pengeluaran biaya departemen ini..." :rows="3" :errorMessage="form.errors.description" />
                </div>

                <div class="pt-2">
                    <CheckboxInput v-model="form.is_active" label="Aktifkan Pusat Biaya" :binary="true" :errorMessage="form.errors.is_active" />
                    <p class="text-[11px] text-gray-400 mt-1 pl-6">Pusat biaya yang tidak aktif tidak akan muncul di opsi pilihan modul pengeluaran kasir.</p>
                </div>

            </CardWrapper>

            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-t shadow-2xl flex justify-end gap-3 px-8">
                <BackButton :href="route('admin.cost-centers.index')" label="Batal" />
                <PrimaryButton type="submit" :icon="Save" label="Simpan Departemen" :isLoading="form.processing" class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600" />
            </div>
        </form>
    </AuthenticatedLayout>
</template>