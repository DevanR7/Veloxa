<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import { Building2, Layers, FolderTree, Info } from 'lucide-vue-next';

const props = defineProps({
    department: {
        type: Object,
        required: true
    },
    parentDepartments: {
        type: Array,
        default: () => []
    }
});

const form = useForm({
    name: props.department.name || '',
    code: props.department.code || '',
    parent_department_id: props.department.parent_department_id || null,
    description: props.department.description || '',
    is_active: Boolean(props.department.is_active),
});

const parentOptions = computed(() => [
    { id: null, name: '— Tanpa Induk (Direktorat / Level 0) —' },
    ...props.parentDepartments
]);

const submit = () => {
    form.put(route('admin.departments.update', props.department.id));
};
</script>

<template>
    <Head :title="`Edit Departemen: ${department.name}`" />

    <AuthenticatedLayout>
        <PageHeader 
            :title="`Edit Departemen: ${department.name}`" 
            subtitle="Perbarui data unit organisasi, kode singkatan, dan hierarki induk."
        >
            <BackButton :href="route('admin.departments.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start pb-20">
            <!-- Kolom Kiri: Form Utama (lg:col-span-2) -->
            <div class="lg:col-span-2 space-y-6">
                <CardWrapper>
                    <CardSection title="Informasi Departemen" :icon="Building2">
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div class="sm:col-span-2">
                                    <TextInput 
                                        label="Nama Departemen *" 
                                        v-model="form.name" 
                                        placeholder="Contoh: Human Resources, Information Technology..." 
                                        required 
                                        :errorMessage="form.errors.name"
                                    />
                                </div>
                                <div>
                                    <TextInput 
                                        label="Kode Singkatan" 
                                        v-model="form.code" 
                                        placeholder="Contoh: HRD, IT" 
                                        :errorMessage="form.errors.code"
                                    />
                                </div>
                            </div>

                            <div>
                                <SelectInput 
                                    label="Departemen Induk (Hierarki)" 
                                    v-model="form.parent_department_id" 
                                    :options="parentOptions" 
                                    optionLabel="name" 
                                    optionValue="id" 
                                    placeholder="Pilih Induk (Kosongkan jika Divisi Utama)..." 
                                    :showClear="true"
                                    :filter="true"
                                    :errorMessage="form.errors.parent_department_id"
                                />
                                <p class="text-[11px] text-gray-500 mt-1">
                                    Departemen ini dan seluruh sub-departemen turunannya otomatis dikecualikan dari pilihan induk untuk mencegah referensi melingkar (*circular reference*).
                                </p>
                            </div>

                            <div>
                                <TextareaInput 
                                    label="Deskripsi & Tanggung Jawab" 
                                    v-model="form.description" 
                                    placeholder="Uraikan fungsi utama unit kerja ini dalam operasional perusahaan..." 
                                    :rows="4" 
                                    :errorMessage="form.errors.description"
                                />
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <!-- Kolom Kanan: Status & Bantuan (1 col) -->
            <div class="space-y-6">
                <CardWrapper>
                    <CardSection title="Status Unit" :icon="Layers">
                        <div class="space-y-4">
                            <CheckboxInput 
                                label="Departemen Aktif" 
                                v-model="form.is_active" 
                                description="Departemen yang aktif dapat dipilih saat penempatan karyawan dan kontrak kerja."
                            />

                            <div class="p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-150 dark:border-gray-700/60 text-xs space-y-1">
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Level Saat Ini:</span>
                                    <span class="font-mono font-bold text-gray-900 dark:text-white">Level {{ department.level }}</span>
                                </div>
                                <div class="flex justify-between" v-if="department.parent">
                                    <span class="text-gray-500">Induk:</span>
                                    <span class="font-medium text-gray-900 dark:text-white">{{ department.parent.name }}</span>
                                </div>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Perbarui Departemen"
                :cancelHref="route('admin.departments.index')"
            />
        </form>
    </AuthenticatedLayout>
</template>
