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

import { Save } from 'lucide-vue-next';

const props = defineProps({ costCenter: Object });

const form = useForm({
    code: props.costCenter.code,
    name: props.costCenter.name,
    description: props.costCenter.description || '',
    is_active: props.costCenter.is_active === 1 || props.costCenter.is_active === true
});

const submit = () => {
    form.put(route('admin.cost-centers.update', props.costCenter.id));
};
</script>

<template>
    <Head title="Ubah Cost Center" />

    <AuthenticatedLayout>
        <PageHeader title="Ubah Data Pusat Biaya" subtitle="Perbarui rincian informasi struktural pusat biaya organisasi.">
            <BackButton :href="route('admin.cost-centers.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="pb-20">
            <CardWrapper class="p-6 border-t-4 border-t-blue-500 max-w-3xl mx-auto shadow-sm">
                
                <div class="grid grid-cols-1 md:grid-cols-12 gap-5 mb-5">
                    <div class="md:col-span-4">
                        <TextInput v-model="form.code" label="Kode Cost Center *" required :errorMessage="form.errors.code" class="uppercase" />
                    </div>
                    <div class="md:col-span-8">
                        <TextInput v-model="form.name" label="Nama Departemen / Unit *" required :errorMessage="form.errors.name" />
                    </div>
                </div>

                <div class="mb-5">
                    <TextareaInput v-model="form.description" label="Deskripsi Operasional / Keterangan" :rows="3" :errorMessage="form.errors.description" />
                </div>

                <div class="pt-2">
                    <CheckboxInput v-model="form.is_active" label="Pusat Biaya Tetap Aktif" :binary="true" :errorMessage="form.errors.is_active" />
                </div>

            </CardWrapper>

            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-t shadow-2xl flex justify-end gap-3 px-8">
                <BackButton :href="route('admin.cost-centers.index')" label="Batal" />
                <PrimaryButton type="submit" :icon="Save" label="Perbarui Departemen" :isLoading="form.processing" class="!bg-blue-600 hover:!bg-blue-700 !border-blue-600" />
            </div>
        </form>
    </AuthenticatedLayout>
</template>