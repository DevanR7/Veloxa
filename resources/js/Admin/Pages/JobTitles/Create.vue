<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import { Briefcase, Award, Coins, Info } from 'lucide-vue-next';

const props = defineProps({
    levelOptions: {
        type: Array,
        default: () => []
    }
});

const form = useForm({
    name: '',
    code: '',
    level: 1,
    min_salary: 0,
    max_salary: 0,
    description: '',
    is_active: true,
});

const submit = () => {
    form.post(route('admin.job-titles.store'));
};
</script>

<template>
    <Head title="Tambah Jabatan" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Tambah Jabatan" 
            subtitle="Definisikan posisi pekerjaan, level hierarki, dan rentang kompensasi gaji standar."
        >
            <BackButton :href="route('admin.job-titles.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start pb-20">
            <!-- Kolom Kiri: Form Utama (lg:col-span-2) -->
            <div class="lg:col-span-2 space-y-6">
                <CardWrapper>
                    <CardSection title="Informasi Jabatan" :icon="Briefcase">
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div class="sm:col-span-2">
                                    <TextInput 
                                        label="Nama Jabatan *" 
                                        v-model="form.name" 
                                        placeholder="Contoh: Senior Backend Engineer, Finance Manager..." 
                                        required 
                                        :errorMessage="form.errors.name"
                                    />
                                </div>
                                <div>
                                    <TextInput 
                                        label="Kode Jabatan" 
                                        v-model="form.code" 
                                        placeholder="Contoh: SBE, MGR" 
                                        :errorMessage="form.errors.code"
                                    />
                                </div>
                            </div>

                            <div>
                                <SelectInput 
                                    label="Tingkat Level / Grade *" 
                                    v-model="form.level" 
                                    :options="levelOptions" 
                                    optionLabel="label" 
                                    optionValue="value" 
                                    placeholder="Pilih Level Jabatan..." 
                                    :showClear="false"
                                    required
                                    :errorMessage="form.errors.level"
                                />
                                <p class="text-[11px] text-gray-500 mt-1">
                                    Tingkat level digunakan untuk menentukan hierarki persetujuan dan klasifikasi manajerial dalam sistem.
                                </p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                                <div>
                                    <CurrencyInput 
                                        label="Estimasi Gaji Minimal" 
                                        v-model="form.min_salary" 
                                        placeholder="0"
                                        :errorMessage="form.errors.min_salary"
                                    />
                                </div>
                                <div>
                                    <CurrencyInput 
                                        label="Estimasi Gaji Maksimal" 
                                        v-model="form.max_salary" 
                                        placeholder="0"
                                        :errorMessage="form.errors.max_salary"
                                    />
                                </div>
                            </div>

                            <div>
                                <TextareaInput 
                                    label="Deskripsi & Ruang Lingkup" 
                                    v-model="form.description" 
                                    placeholder="Uraikan kualifikasi, tanggung jawab, dan ringkasan peran posisi ini..." 
                                    :rows="4" 
                                    :errorMessage="form.errors.description"
                                />
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <!-- Kolom Kanan: Status & Penjelasan Level (1 col) -->
            <div class="space-y-6">
                <CardWrapper>
                    <CardSection title="Status & Klasifikasi" :icon="Award">
                        <div class="space-y-4">
                            <CheckboxInput 
                                label="Jabatan Aktif" 
                                v-model="form.is_active" 
                                description="Jabatan yang aktif dapat dipilih dalam pembuatan kontrak kerja dan profil karyawan."
                            />

                            <div class="p-3 bg-amber-50 dark:bg-amber-950/30 rounded-lg border border-amber-200 dark:border-amber-900/50 text-xs text-amber-800 dark:text-amber-300 space-y-1">
                                <div class="flex items-center gap-1.5 font-semibold text-amber-900 dark:text-amber-200">
                                    <Info :size="14" />
                                    <span>Panduan Level Jabatan</span>
                                </div>
                                <ul class="list-disc list-inside space-y-0.5 text-[11px] text-amber-800/90 dark:text-amber-300/90 pt-1">
                                    <li><strong>Level 5:</strong> Direktur / Eksekutif</li>
                                    <li><strong>Level 4:</strong> Manajer / Kepala Divisi</li>
                                    <li><strong>Level 3:</strong> Supervisor / Team Lead</li>
                                    <li><strong>Level 2:</strong> Senior Staff / Specialist</li>
                                    <li><strong>Level 1:</strong> Staff / Pelaksana</li>
                                </ul>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Jabatan"
                :cancelHref="route('admin.job-titles.index')"
            />
        </form>
    </AuthenticatedLayout>
</template>
