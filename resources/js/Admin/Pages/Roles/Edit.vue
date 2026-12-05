<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import RolePermissionManager from './Partials/RolePermissionManager.vue';
import { ShieldCheck, CheckCircle2, Lock } from 'lucide-vue-next';

const props = defineProps({
    role: {
        type: Object,
        required: true
    },
    permissionDomains: {
        type: Array,
        default: () => []
    },
    roleHasPermissions: {
        type: Array,
        default: () => []
    }
});

const form = useForm({
    name: props.role.name,
    permissions: [...props.roleHasPermissions], 
});

const isSystemRole = computed(() => {
    return props.role.name === 'executive_admin' || props.role.name === 'administrator';
});

// Auto slug generator (hanya jika bukan role sistem)
const handleNameInput = () => {
    if (isSystemRole.value) return;
    form.name = form.name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)+/g, '');
};

const submit = () => {
    form.put(route('admin.roles.update', props.role.id));
};
</script>

<template>
    <Head :title="`Edit Role: ${role.name}`" />

    <AuthenticatedLayout>
        <PageHeader 
            :title="`Edit Role: ${role.name}`" 
            subtitle="Perbarui konfigurasi hak akses modul dan izin operasional untuk role ini."
        >
            <BackButton :href="route('admin.roles.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="pb-16 space-y-6">
            <!-- Informasi Role -->
            <CardWrapper>
                <CardSection title="Informasi Role" :icon="ShieldCheck">
                    <div class="max-w-xl space-y-3">
                        <div v-if="isSystemRole" class="flex items-center gap-2 p-2.5 rounded-md bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 text-xs text-amber-800 dark:text-amber-200">
                            <Lock :size="15" class="text-amber-600 shrink-0" />
                            <span>Role ini adalah <strong>Role Inti Sistem</strong>. Nama role dikunci untuk integritas sistem keamanan, namun Anda tetap dapat menyesuaikan hak akses modul di bawah.</span>
                        </div>

                        <TextInput 
                            label="Nama Grup Role" 
                            v-model="form.name" 
                            @input="handleNameInput"
                            placeholder="contoh: manager-sales" 
                            required
                            :disabled="isSystemRole"
                            :errorMessage="form.errors.name"
                        />
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed">
                            Nama role digunakan sebagai identifikasi slug otorisasi permission di backend.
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
                saveLabel="Simpan Perubahan Role"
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
