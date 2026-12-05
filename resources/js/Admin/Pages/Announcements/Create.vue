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
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';

import { Megaphone, Type, Building, Users, Info, CheckCircle2 } from 'lucide-vue-next';

const props = defineProps({ 
    clients: Array, 
    users: Array,
    initialAudience: {
        type: String,
        default: 'client'
    }
});

const form = useForm({
    title: '',
    content: '',
    target_audience: props.initialAudience || 'client',
    type: 'broadcast',
    client_ids: [],
    user_ids: [],
    is_active: true,
});

const setAudience = (audience) => {
    if (form.target_audience === audience) return;
    form.target_audience = audience;
    form.client_ids = [];
    form.user_ids = [];
};

const typeOptions = computed(() => {
    if (form.target_audience === 'client') {
        return [
            { label: 'Semua Klien (Broadcast)', value: 'broadcast' },
            { label: 'Klien Tertentu (Targeted)', value: 'targeted' }
        ];
    }
    return [
        { label: 'Semua Staf (Broadcast)', value: 'broadcast' },
        { label: 'Staf Tertentu (Targeted)', value: 'targeted' }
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
    
    form.post(route('admin.announcements.store'));
};
</script>

<template>
    <Head :title="form.target_audience === 'client' ? 'Buat Pengumuman Klien' : 'Buat Pengumuman Staf'" />

    <AuthenticatedLayout>
        <PageHeader 
            :title="form.target_audience === 'client' ? 'Buat Pengumuman Klien' : 'Buat Pengumuman Staf Internal'" 
            :subtitle="form.target_audience === 'client' ? 'Sebarkan informasi atau pemberitahuan penting untuk rekanan di portal klien.' : 'Sebarkan informasi atau instruksi kerja untuk manajemen dan staf di dashboard internal.'"
        >
            <BackButton :href="route('admin.announcements.index', { audience: form.target_audience })" />
        </PageHeader>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start pb-20">
            <!-- Left Column: Form Utama (2 Cols) -->
            <div class="lg:col-span-2 space-y-6">
                <CardWrapper>
                    <CardSection title="Detail & Sasaran Pengumuman" :icon="Megaphone">
                        <div class="space-y-5">
                            
                            <!-- Pemilihan Target Audiens sebagai Opsi Field Form -->
                            <div class="flex flex-col gap-1.5">
                                <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                    Target Penerima Pengumuman <span class="text-red-500">*</span>
                                </label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <button
                                        type="button"
                                        @click="setAudience('client')"
                                        :class="form.target_audience === 'client' 
                                            ? 'border-skybrand-600 bg-skybrand-50/50 text-skybrand-700 dark:bg-skybrand-950/40 dark:text-skybrand-300 dark:border-skybrand-500 ring-2 ring-skybrand-500/20' 
                                            : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-750'"
                                        class="flex items-center gap-3 p-3.5 rounded-md border text-left transition-all"
                                    >
                                        <div class="w-9 h-9 rounded-md bg-blue-100 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                                            <Building :size="18" />
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs font-bold">Klien Perusahaan</p>
                                            <p class="text-[11px] text-gray-500 dark:text-gray-400">Tampil di portal rekanan klien</p>
                                        </div>
                                        <CheckCircle2 v-if="form.target_audience === 'client'" :size="16" class="text-skybrand-600 dark:text-skybrand-400 shrink-0" />
                                    </button>

                                    <button
                                        type="button"
                                        @click="setAudience('staff')"
                                        :class="form.target_audience === 'staff' 
                                            ? 'border-skybrand-600 bg-skybrand-50/50 text-skybrand-700 dark:bg-skybrand-950/40 dark:text-skybrand-300 dark:border-skybrand-500 ring-2 ring-skybrand-500/20' 
                                            : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-750'"
                                        class="flex items-center gap-3 p-3.5 rounded-md border text-left transition-all"
                                    >
                                        <div class="w-9 h-9 rounded-md bg-purple-100 dark:bg-purple-900/40 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                                            <Users :size="18" />
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs font-bold">Staf Internal</p>
                                            <p class="text-[11px] text-gray-500 dark:text-gray-400">Tampil di dashboard staf sistem</p>
                                        </div>
                                        <CheckCircle2 v-if="form.target_audience === 'staff'" :size="16" class="text-skybrand-600 dark:text-skybrand-400 shrink-0" />
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                                <SelectInput 
                                    label="Cakupan Pengiriman" 
                                    v-model="form.type" 
                                    :options="typeOptions" 
                                    required
                                    :filter="false"
                                    :errorMessage="form.errors.type"
                                />

                                <TextInput 
                                    label="Judul Pengumuman (Opsional)" 
                                    v-model="form.title" 
                                    :leftIcon="Type"
                                    placeholder="Contoh: Pemeliharaan Sistem atau Jadwal Libur" 
                                    :errorMessage="form.errors.title"
                                />
                            </div>

                            <MultiSelectInput 
                                v-if="form.type === 'targeted' && form.target_audience === 'client'"
                                label="Pilih Klien Sasaran" 
                                v-model="form.client_ids" 
                                :options="clients" 
                                placeholder="Pilih satu atau beberapa klien..."
                                required
                                :errorMessage="form.errors.client_ids"
                            />

                            <MultiSelectInput 
                                v-if="form.type === 'targeted' && form.target_audience === 'staff'"
                                label="Pilih Staf Sasaran" 
                                v-model="form.user_ids" 
                                :options="users" 
                                placeholder="Pilih satu atau beberapa staf..."
                                required
                                :errorMessage="form.errors.user_ids"
                            />

                            <TextareaInput 
                                label="Isi Pesan Pengumuman" 
                                v-model="form.content" 
                                placeholder="Tuliskan isi pengumuman atau instruksi di sini..." 
                                required
                                :rows="6"
                                :errorMessage="form.errors.content" 
                            />

                            <div class="pt-2 border-t border-gray-150 dark:border-gray-800">
                                <CheckboxInput 
                                    label="Terbitkan Langsung (Aktif)" 
                                    v-model="form.is_active" 
                                    :errorMessage="form.errors.is_active" 
                                />
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 pl-6">
                                    Jika tidak dicentang, pengumuman akan disimpan sebagai Draft dan belum tampil di portal penerima.
                                </p>
                            </div>

                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <!-- Right Column: Kartu Panduan & Bantuan (1 Col) -->
            <div class="lg:col-span-1 space-y-6">
                <CardWrapper>
                    <div class="p-5 space-y-3.5">
                        <div class="flex items-center gap-2 text-skybrand-600 dark:text-skybrand-400 font-bold border-b border-gray-150 dark:border-gray-800 pb-3">
                            <Info :size="18" />
                            <span class="text-sm">Panduan Pengumuman</span>
                        </div>
                        <div class="space-y-3 text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                            <p v-if="form.target_audience === 'client'">
                                <strong>Pengumuman Klien:</strong> Pesan yang Anda terbitkan akan disiarkan ke antarmuka <em>Client Portal</em> saat rekanan mengakses tagihan atau proyek mereka.
                            </p>
                            <p v-else>
                                <strong>Pengumuman Staf:</strong> Pesan yang Anda terbitkan akan disiarkan pada feed pengumuman dashboard internal staf perusahaan.
                            </p>
                            <ul class="list-disc pl-4 space-y-2">
                                <li><strong>Broadcast:</strong> Dikirimkan secara serentak ke seluruh entitas {{ form.target_audience === 'client' ? 'klien aktif' : 'staf internal' }}.</li>
                                <li><strong>Targeted:</strong> Hanya dapat dilihat oleh pihak yang Anda pilih secara spesifik pada kolom sasaran di samping.</li>
                                <li><strong>Draft:</strong> Pengumuman draft tidak akan dikirimkan kepada siapapun sampai statusnya diubah menjadi Aktif.</li>
                            </ul>
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <!-- Floating Form Actions Membentang Penuh -->
            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Sebarkan Pengumuman"
                :cancelHref="route('admin.announcements.index', { audience: form.target_audience })"
                class="lg:col-span-3 w-full"
            />
        </form>
    </AuthenticatedLayout>
</template>
