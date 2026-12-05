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
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import Badge from '@/Components/Badge.vue';

import { Tags, Settings, HelpCircle, Tag } from 'lucide-vue-next';
import * as LucideIcons from 'lucide-vue-next';

const props = defineProps({
    category: Object
});

// Ekstrak opsi ikon Lucide secara bersih tanpa duplikasi suffix Icon
const iconOptions = Object.keys(LucideIcons)
    .filter(key => {
        return /^[A-Z]/.test(key) && 
               key !== 'LucideIcon' && 
               key !== 'Icon' && 
               !key.endsWith('Icon');
    })
    .map(key => ({
        label: key,
        value: key,
        component: LucideIcons[key]
    }));

const form = useForm({
    name: props.category.name,
    description: props.category.description || '',
    icon: props.category.icon || 'Tag',
    is_active: !!props.category.is_active,
});

// Helper Komponen Ikon Aktif untuk Live Preview
const currentIconComponent = computed(() => {
    return LucideIcons[form.icon] || Tag;
});

const submit = () => form.put(route('admin.categories.update', props.category.category_id));
</script>

<template>
    <Head :title="`Edit Kategori: ${category.name}`" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Edit Kategori" 
            subtitle="Perbarui identitas, deskripsi, atau ikon klasifikasi barang."
        >
            <BackButton :href="route('admin.categories.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full pb-20">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- KOLOM UTAMA (LEFT: 2/3 DISPLAY) -->
                <div class="lg:col-span-2 space-y-6">
                    <CardWrapper>
                        <CardSection title="Informasi Utama Kategori" :icon="Tags">
                            <div class="space-y-5">
                                <TextInput 
                                    label="Nama Kategori" 
                                    v-model="form.name" 
                                    placeholder="Contoh: Sparepart Mesin, Minuman, Pakaian..." 
                                    required 
                                    :errorMessage="form.errors.name" 
                                />

                                <TextareaInput 
                                    label="Deskripsi Kategori (Opsional)" 
                                    v-model="form.description" 
                                    :rows="4" 
                                    placeholder="Jelaskan kriteria barang atau standar produk yang masuk dalam kategori ini..." 
                                    :errorMessage="form.errors.description" 
                                />
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <!-- KOLOM SIDEBAR (RIGHT: 1/3 DISPLAY) -->
                <div class="lg:col-span-1 space-y-6">
                    
                    <!-- CARD PENGATURAN VISUAL & STATUS -->
                    <CardWrapper>
                        <CardSection title="Visual & Status" :icon="Settings">
                            <div class="space-y-6">
                                
                                <!-- Select Input Ikon Representasi -->
                                <div class="space-y-3">
                                    <SelectInput 
                                        label="Ikon Representasi Kategori"
                                        v-model="form.icon" 
                                        :options="iconOptions" 
                                        optionLabel="label" 
                                        optionValue="value" 
                                        placeholder="Pilih atau cari ikon..." 
                                        filter 
                                        :virtualScrollerOptions="{ itemSize: 38 }" 
                                        required
                                        :errorMessage="form.errors.icon"
                                    >
                                        <template #value="slotProps">
                                            <div v-if="slotProps.value" class="flex items-center gap-2.5">
                                                <component :is="LucideIcons[slotProps.value] || Tag" :size="18" class="text-sky-600 dark:text-sky-400" />
                                                <span class="font-medium text-sm">{{ slotProps.value }}</span>
                                            </div>
                                            <span v-else>{{ slotProps.placeholder }}</span>
                                        </template>
                                        
                                        <template #option="slotProps">
                                            <div class="flex items-center gap-3 py-0.5">
                                                <component :is="slotProps.option.component" :size="18" class="text-gray-500" />
                                                <span>{{ slotProps.option.label }}</span>
                                            </div>
                                        </template>
                                    </SelectInput>

                                    <!-- Live Preview Badge Ikon -->
                                    <div class="p-3 bg-slate-50 dark:bg-slate-900/60 rounded-md border border-slate-200/90 dark:border-slate-800 flex items-center justify-between shadow-2xs">
                                        <span class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Preview Ikon</span>
                                        <div class="w-10 h-10 rounded-md bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/40 flex items-center justify-center shrink-0 shadow-2xs">
                                            <component :is="currentIconComponent" :size="20" />
                                        </div>
                                    </div>
                                </div>

                                <!-- Status Keaktifan Switch Card -->
                                <div class="p-4 bg-slate-50/80 dark:bg-slate-900/50 rounded-md border border-slate-200/90 dark:border-slate-800 shadow-2xs space-y-3">
                                    <div class="flex items-center justify-between">
                                        <h5 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Status Keaktifan</h5>
                                        <Badge v-if="form.is_active" variant="success">Kategori Aktif</Badge>
                                        <Badge v-else variant="danger">Kategori Non-Aktif</Badge>
                                    </div>
                                    
                                    <label 
                                        class="flex items-center justify-between p-3 rounded-md border transition-all cursor-pointer select-none"
                                        :class="form.is_active ? 'bg-emerald-50/60 border-emerald-200 dark:bg-emerald-950/20 dark:border-emerald-800' : 'bg-rose-50/60 border-rose-200 dark:bg-rose-950/20 dark:border-rose-800'"
                                    >
                                        <div class="flex items-center gap-2.5">
                                            <input type="checkbox" v-model="form.is_active" class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 cursor-pointer" />
                                            <span class="text-xs font-bold" :class="form.is_active ? 'text-emerald-800 dark:text-emerald-300' : 'text-rose-800 dark:text-rose-300'">
                                                {{ form.is_active ? 'Aktifkan Kategori' : 'Non-Aktifkan Kategori' }}
                                            </span>
                                        </div>
                                    </label>

                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed">
                                        Kategori nonaktif tidak akan muncul sebagai opsi pilihan ketika admin mendaftarkan produk baru. Data historis produk lama tetap tersimpan dengan aman.
                                    </p>
                                </div>

                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- PANDUAN PENGELOLAAN KATEGORI (HELP CARD) -->
                    <div class="p-5 bg-sky-50/80 dark:bg-sky-950/30 rounded-md border border-sky-200/80 dark:border-sky-900/40 shadow-2xs space-y-3">
                        <div class="flex items-center gap-2 text-sky-800 dark:text-sky-300">
                            <HelpCircle :size="18" class="shrink-0 text-sky-600 dark:text-sky-400" />
                            <h4 class="text-xs font-bold uppercase tracking-wider">Tips Pengelompokan Kategori</h4>
                        </div>
                        <ul class="text-[11px] text-sky-900/80 dark:text-sky-200/80 space-y-2 leading-relaxed list-disc pl-4">
                            <li>
                                <strong>General & Terstruktur:</strong> Kelompokkan kategori secara umum agar kasir POS dan filter laporan terstruktur dengan rapi.
                            </li>
                            <li>
                                <strong>Ikon Visual:</strong> Gunakan ikon representatif agar staff gudang dan kasir lebih cepat mengenali grup barang secara visual.
                            </li>
                        </ul>
                    </div>

                </div>
                
            </div>

            <!-- ACTION BUTTONS BAR -->
            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Perubahan Kategori"
                :cancelHref="route('admin.categories.index')"
            />
        </form>
    </AuthenticatedLayout>
</template>
