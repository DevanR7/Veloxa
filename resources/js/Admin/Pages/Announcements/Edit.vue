<script setup>
import { computed } from 'vue';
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
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';

import { Save, Megaphone, Type, Building, Users } from 'lucide-vue-next';

const props = defineProps({
    announcement: Object,
    clients: Array,
    users: Array,
    selectedClientIds: Array,
    selectedUserIds: Array
});

const form = useForm({
    title: props.announcement.title || '',
    content: props.announcement.content,
    target_audience: props.announcement.target_audience,
    type: props.announcement.type,
    client_ids: props.selectedClientIds || [],
    user_ids: props.selectedUserIds || [],
    is_active: props.announcement.is_active,
});

const audienceOptions = [
    { label: 'Pengumuman Klien', value: 'client', icon: Building },
    { label: 'Pengumuman Staff', value: 'staff', icon: Users }
];

const typeOptions = computed(() => {
    if (form.target_audience === 'client') {
        return [
            { label: 'Semua Klien (Broadcast)', value: 'broadcast' },
            { label: 'Klien Tertentu (Targeted)', value: 'targeted' }
        ];
    }
    return [
        { label: 'Semua Staff (Broadcast)', value: 'broadcast' },
        { label: 'Staff Tertentu (Targeted)', value: 'targeted' }
    ];
});

const submit = () => {
    if (form.type !== 'targeted') {
        form.client_ids = [];
        form.user_ids = [];
    } else {
        if (form.target_audience === 'client') form.user_ids = [];
        if (form.target_audience === 'staff') form.client_ids = [];
    }
    form.put(route('admin.announcements.update', props.announcement.id));
};
</script>

<template>
    <Head title="Edit Pengumuman" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Pengumuman" subtitle="Perbarui isi atau target dari pengumuman ini.">
            <BackButton :href="route('admin.announcements.index')" />
        </PageHeader>

        <div class="max-w-4xl">
            <form @submit.prevent="submit">
                <div class="mb-6 flex justify-center">
                    <TabSwitcher v-model="form.target_audience" :options="audienceOptions" />
                </div>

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
                                label="Tipe Pengumuman" 
                                v-model="form.type" 
                                :options="typeOptions" 
                                required
                                :filter="false"
                                :errorMessage="form.errors.type"
                            />

                            <MultiSelectInput 
                                v-if="form.type === 'targeted' && form.target_audience === 'client'"
                                label="Pilih Klien Target" 
                                v-model="form.client_ids" 
                                :options="clients" 
                                placeholder="Pilih satu atau lebih klien..."
                                required
                                :errorMessage="form.errors.client_ids"
                            />

                            <MultiSelectInput 
                                v-if="form.type === 'targeted' && form.target_audience === 'staff'"
                                label="Pilih Staff Target" 
                                v-model="form.user_ids" 
                                :options="users" 
                                placeholder="Pilih satu atau lebih staff..."
                                required
                                :errorMessage="form.errors.user_ids"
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
                            </div>

                        </div>
                    </CardSection>

                    <div class="p-6 bg-gray-50 dark:bg-gray-800/50 flex justify-end gap-3 rounded-b-2xl">
                        <BackButton label="Batal" :href="route('admin.announcements.index')" />
                        <PrimaryButton type="submit" label="Simpan Perubahan" :icon="Save" :isLoading="form.processing" />
                    </div>
                </CardWrapper>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
