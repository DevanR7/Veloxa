<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import MultiSelectInput from '@/Components/Form/MultiSelectInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';

import { Save, Megaphone, Type } from 'lucide-vue-next';

defineProps({ clients: Array });

const form = useForm({
    title: '',
    content: '',
    type: 'broadcast',
    client_ids: [],
    is_active: true,
});

const typeOptions = [
    { label: 'Semua Klien (Broadcast)', value: 'broadcast' },
    { label: 'Staff Internal (Internal)', value: 'internal' },
    { label: 'Klien Tertentu (Targeted)', value: 'targeted' }
];

const submit = () => {
    // Bersihkan client_ids jika tipe bukan targeted sebelum dikirim
    if (form.type !== 'targeted') form.client_ids = [];
    form.post(route('admin.announcements.store'));
};
</script>

<template>
    <Head title="Buat Pengumuman" />

    <AuthenticatedLayout>
        <PageHeader title="Buat Pengumuman" subtitle="Sebarkan informasi penting kepada klien atau tim internal.">
            <BackButton :href="route('admin.announcements.index')" />
        </PageHeader>

        <div class="max-w-4xl">
            <form @submit.prevent="submit">
                <CardWrapper>
                    <CardSection title="Detail Pengumuman" :icon="Megaphone">
                        <div class="grid grid-cols-1 gap-6">
                            
                            <TextInput 
                                label="Judul (Opsional)" 
                                v-model="form.title" 
                                :leftIcon="Type"
                                placeholder="Contoh: Pemeliharaan Server Bulanan" 
                                :errorMessage="form.errors.title"
                            />

                            <SelectInput 
                                label="Target Audiens" 
                                v-model="form.type" 
                                :options="typeOptions" 
                                required
                                :filter="false"
                                :errorMessage="form.errors.type"
                            />

                            <MultiSelectInput 
                                v-if="form.type === 'targeted'"
                                label="Pilih Klien Target" 
                                v-model="form.client_ids" 
                                :options="clients" 
                                placeholder="Pilih satu atau lebih klien..."
                                required
                                :errorMessage="form.errors.client_ids"
                            />

                            <TextareaInput 
                                label="Isi Pengumuman" 
                                v-model="form.content" 
                                placeholder="Ketik isi pengumuman di sini..." 
                                required
                                :rows="6"
                                :errorMessage="form.errors.content"
                            />

                            <div class="pt-2">
                                <CheckboxInput 
                                    label="Terbitkan Langsung (Aktif)" 
                                    v-model="form.is_active" 
                                    :errorMessage="form.errors.is_active" 
                                />
                                <p class="text-xs text-gray-500 mt-1 ml-7">Jika tidak dicentang, pengumuman akan disimpan sebagai Draft.</p>
                            </div>

                        </div>
                    </CardSection>

                    <div class="p-6 bg-gray-50 dark:bg-gray-800/50 flex justify-end gap-3 rounded-b-2xl">
                        <BackButton label="Batal" :href="route('admin.announcements.index')" />
                        <PrimaryButton type="submit" label="Sebarkan Pengumuman" :icon="Save" :isLoading="form.processing" />
                    </div>
                </CardWrapper>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
