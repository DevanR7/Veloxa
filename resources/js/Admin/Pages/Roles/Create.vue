<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import RolePermissionManager from './Partials/RolePermissionManager.vue';
import { ShieldCheck, CheckCircle2 } from 'lucide-vue-next';

const props = defineProps({
    permissionDomains: {
        type: Array,
        default: () => []
    }
});

const form = useForm({
    name: '',
    permissions: [], 
});

// Auto slug generator
const handleNameInput = () => {
    form.name = form.name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)+/g, '');
};

const submit = () => {
    form.post(route('admin.roles.store'));
};
</script>

<template>
    <Head title="Buat Role Baru" />

    <AuthenticatedLayout>
        <PageHeader title="Buat Role" subtitle="Tentukan nama grup role dan kelola hak akses modul secara ergonomis.">
            <BackButton :href="route('admin.roles.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="pb-16 space-y-6">
            <!-- Informasi Role -->
            <CardWrapper>
                <CardSection title="Informasi Role" :icon="ShieldCheck">
                    <div class="max-w-xl">
                        <TextInput 
                            label="Nama Grup Role" 
                            v-model="form.name" 
                            @input="handleNameInput"
                            placeholder="contoh: manager-sales, staff-gudang" 
                            required
                            :errorMessage="form.errors.name"
                        />
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1.5 leading-relaxed">
                            Nama role otomatis diformat menjadi slug (huruf kecil dan tanda hubung) untuk konsistensi sistem.
                        </p>
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- Matriks Hak Akses Terpadu (Dedicated Workspace Container) -->
            <RolePermissionManager
                v-model="form.permissions"
                :permissionDomains="permissionDomains"
                :errors="form.errors.permissions"
            />

            <!-- Docked Floating Form Actions -->
            <FloatingFormActions
                :cancelHref="route('admin.roles.index')"
                saveLabel="Simpan Role"
                :isLoading="form.processing"
                :disabled="form.processing"
            >
                <template #prefix>
                    <div class="hidden sm:flex items-center gap-2 px-3 py-1 bg-gray-50 dark:bg-gray-800 rounded-md border border-gray-200 dark:border-gray-700 text-xs font-semibold text-gray-700 dark:text-gray-300">
                        <CheckCircle2 :size="14" class="text-emerald-600" />
                        <span>{{ form.permissions.length }} hak akses terpilih</span>
                    </div>
                </template>
            </FloatingFormActions>
        </form>
    </AuthenticatedLayout>
</template>
