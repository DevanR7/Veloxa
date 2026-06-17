<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';

import { Save, Ruler } from 'lucide-vue-next';

const props = defineProps({
    unit: Object,
});

const form = useForm({
    name: props.unit.name,
    is_active: props.unit.is_active,
});

const submit = () => {
    form.put(route('admin.units.update', props.unit.unit_id));
};
</script>

<template>
    <Head title="Edit Satuan" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Satuan" subtitle="Perbarui nama unit ukuran atau ubah statusnya.">
            <BackButton :href="route('admin.units.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full">
            <CardWrapper>
                <CardSection title="Informasi Satuan" :icon="Ruler">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        
                        <TextInput 
                            label="Nama Satuan" 
                            v-model="form.name" 
                            :leftIcon="Ruler"
                            placeholder="Contoh: Pcs, Box, Kg, Lusin..." 
                            required
                            :errorMessage="form.errors.name"
                        />

                        <div class="flex items-center pt-7 md:pl-4">
                            <CheckboxInput 
                                label="Status Satuan Aktif" 
                                v-model="form.is_active" 
                                :errorMessage="form.errors.is_active" 
                            />
                        </div>

                    </div>
                </CardSection>

                <div class="p-6 bg-gray-50 dark:bg-gray-800/50 flex justify-end gap-3 rounded-b-2xl">
                    <BackButton label="Batal" :href="route('admin.units.index')" />
                    <PrimaryButton type="submit" label="Simpan Perubahan" :icon="Save" :isLoading="form.processing" />
                </div>
            </CardWrapper>
        </form>
    </AuthenticatedLayout>
</template>
