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

import { Save, ShieldCheck, KeyRound } from 'lucide-vue-next';

defineProps({
    permissions: Object // Ini berupa Objek karena kita nge-groupBy di Controller
});

const form = useForm({
    name: '',
    permissions: [], // Array untuk menampung hak akses yang dipilih
});

const submit = () => {
    form.post(route('admin.roles.store'));
};

const formatModuleName = (name) => {
    // Ubah text dari 'sales-orders' menjadi 'Sales Orders'
    if (!name) return '';
    return name.split('-').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ');
};
</script>

<template>
    <Head title="Buat Role Baru" />

    <AuthenticatedLayout>
        <PageHeader title="Buat Role" subtitle="Tentukan nama grup dan hak akses modul di dalamnya.">
            <BackButton :href="route('admin.roles.index')" />
        </PageHeader>

        <form @submit.prevent="submit">
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                <div class="xl:col-span-1">
                    <CardWrapper>
                        <CardSection title="Informasi Role" :icon="ShieldCheck">
                            <TextInput 
                                label="Nama Grup Role" 
                                v-model="form.name" 
                                @input="form.name = form.name.toLowerCase().replace(/\s+/g, '-')"
                                placeholder="Contoh: manager-sales" 
                                required
                                :errorMessage="form.errors.name"
                                helpText="Gunakan huruf kecil tanpa spasi (gunakan strip jika perlu)."
                            />
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                                Nama role akan diubah ke format <i>slug</i> otomatis saat disimpan.
                            </p>
                        </CardSection>
                    </CardWrapper>
                </div>

                <div class="xl:col-span-2">
                    <CardWrapper>
                        <CardSection title="Pilih Hak Akses (Permissions)" :icon="KeyRound">
                            <div v-if="form.errors.permissions" class="mb-4 text-sm text-red-500 bg-red-50 p-3 rounded border border-red-200">
                                {{ form.errors.permissions }}
                            </div>

                            <div class="space-y-6">
                                <div v-for="(perms, module) in permissions" :key="module" class="bg-gray-50 dark:bg-gray-800/50 p-4 rounded-xl border border-gray-100 dark:border-gray-800">
                                    <h4 class="font-bold text-gray-800 dark:text-gray-200 mb-3 uppercase tracking-wider text-sm border-b border-gray-200 dark:border-gray-700 pb-2">
                                        Modul: {{ formatModuleName(module) }}
                                    </h4>
                                    
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                        <div v-for="permission in perms" :key="permission.id" class="flex items-center">
                                            <CheckboxInput 
                                                :label="permission.name" 
                                                v-model="form.permissions" 
                                                :value="permission.name"
                                                :binary="false" 
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </CardSection>

                        <div class="p-6 bg-gray-50 dark:bg-gray-800/50 flex justify-end gap-3 rounded-b-2xl border-t border-gray-100 dark:border-gray-800">
                            <BackButton label="Batal" :href="route('admin.roles.index')" />
                            <PrimaryButton type="submit" label="Simpan Role" :icon="Save" :isLoading="form.processing" />
                        </div>
                    </CardWrapper>
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>