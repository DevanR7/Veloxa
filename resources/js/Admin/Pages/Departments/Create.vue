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
    parentDepartments: {
        type: Array,
        default: () => []
    }
});

const form = useForm({
    name: '',
    code: '',
    parent_department_id: null,
    description: '',
    is_active: true,
});

const parentOptions = computed(() => [
    { id: null, name: '— Tanpa Induk (Direktorat / Level 0) —' },
    ...props.parentDepartments
]);

const submit = () => {
    form.post(route('admin.departments.store'));
};
</script>

<template>
    <Head title="Tambah Departemen" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Tambah Departemen" 
            subtitle="Buat unit kerja atau divisi baru dalam struktur organisasi korporat."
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
                                    Pilih departemen yang membawahi unit ini. Jika dibiarkan kosong, departemen ini akan menjadi Direktorat Induk (Level 0).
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

                            <div class="p-3 bg-blue-50 dark:bg-blue-950/30 rounded-lg border border-blue-200 dark:border-blue-900/50 flex gap-2.5 text-xs text-blue-800 dark:text-blue-300">
                                <Info :size="16" class="shrink-0 mt-0.5 text-blue-600 dark:text-blue-400" />
                                <div>
                                    <strong class="font-semibold block mb-0.5">Penentuan Level Otomatis</strong>
                                    Sistem akan menghitung level kedalaman hierarki secara otomatis berdasarkan posisi departemen induk yang Anda pilih.
                                </div>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Departemen"
                :cancelHref="route('admin.departments.index')"
            />
        </form>
    </AuthenticatedLayout>
</template>
