<script setup>
import { computed } from 'vue';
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

const props = defineProps({
    role: Object,
    permissions: Object,
    roleHasPermissions: Array 
});

const form = useForm({
    name: props.role.name,
    permissions: props.roleHasPermissions, 
});

const submit = () => {
    form.put(route('admin.roles.update', props.role.id));
};

const formatModuleName = (name) => {
    if (!name) return '';
    return name.split('-').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ');
};

// AUTO SLUG GENERATOR
const handleNameInput = () => {
    if (props.role.name !== 'executive_admin' && props.role.name !== 'administrator') {
        form.name = form.name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)+/g, '');
    }
};

// SELECT ALL LOGIC
const allPermissionNames = computed(() => {
    if (!props.permissions) return [];
    return Object.values(props.permissions).flatMap(perms => perms.map(p => p.name));
});

const isAllSelected = computed({
    get() {
        return allPermissionNames.value.length > 0 && 
               allPermissionNames.value.every(name => form.permissions.includes(name));
    },
    set(val) {
        if (val) {
            form.permissions = [...new Set([...form.permissions, ...allPermissionNames.value])];
        } else {
            form.permissions = form.permissions.filter(name => !allPermissionNames.value.includes(name));
        }
    }
});

const isModuleSelected = (perms) => {
    if (!perms || perms.length === 0) return false;
    return perms.every(p => form.permissions.includes(p.name));
};

const toggleModule = (perms, checked) => {
    const names = perms.map(p => p.name);
    if (checked) {
        form.permissions = [...new Set([...form.permissions, ...names])];
    } else {
        form.permissions = form.permissions.filter(name => !names.includes(name));
    }
};
</script>

<template>
    <Head title="Edit Role" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Role" subtitle="Ubah nama grup atau sesuaikan ulang hak aksesnya.">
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
                                @input="handleNameInput"
                                placeholder="contoh: manager-sales" 
                                required
                                :errorMessage="form.errors.name"
                                :disabled="role.name === 'executive_admin' || role.name === 'administrator'"
                            />
                            <p v-if="role.name === 'executive_admin' || role.name === 'administrator'" class="text-xs text-red-500 font-medium mt-2">
                                Nama role sistem inti tidak dapat diubah.
                            </p>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-2 leading-relaxed">
                                Nama role tidak boleh mengandung spasi. Spasi akan otomatis diubah menjadi tanda hubung (-).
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

                            <!-- Checkbox Select All Global -->
                            <div class="mb-4 p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-100 dark:border-gray-800">
                                <CheckboxInput 
                                    label="Pilih Semua Hak Akses (Semua Modul)" 
                                    v-model="isAllSelected" 
                                />
                            </div>

                            <div class="space-y-6">
                                <div v-for="(perms, module) in permissions" :key="module" class="bg-gray-50 dark:bg-gray-800/50 p-4 rounded-lg border border-gray-100 dark:border-gray-800">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-gray-200 dark:border-gray-700 pb-2 mb-3 gap-2">
                                        <h4 class="font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider text-sm">
                                            Modul: {{ formatModuleName(module) }}
                                        </h4>
                                        <div class="shrink-0">
                                            <CheckboxInput
                                                label="Pilih Semua di Modul Ini"
                                                :modelValue="isModuleSelected(perms)"
                                                @update:modelValue="(val) => toggleModule(perms, val)"
                                            />
                                        </div>
                                    </div>
                                    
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
                            <PrimaryButton type="submit" label="Simpan Perubahan" :icon="Save" :isLoading="form.processing" />
                        </div>
                    </CardWrapper>
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>

