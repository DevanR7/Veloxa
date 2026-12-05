<script setup>
import TextInput from '@/Components/Form/TextInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import { FileText, Building2, Layers } from 'lucide-vue-next';

defineProps({
    form: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <div class="space-y-6 max-w-3xl">
        <!-- 1. IDENTITAS JUDUL & SUBJUDUL -->
        <div class="p-4 bg-slate-50 dark:bg-slate-800/40 rounded-md border border-slate-200 dark:border-slate-700 space-y-4">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 font-bold text-xs">
                <FileText :size="15" class="text-sky-600 dark:text-sky-400" />
                <span class="uppercase tracking-wider">Judul & Tajuk Utama Dokumen</span>
            </div>

            <TextInput 
                v-model="form.header_config.custom_title" 
                label="Judul Dokumen Cetak" 
                required
                placeholder="Contoh: LEMBAR KERJA STOCK OPNAME FISIK" 
                helpText="Akan dicetak dengan huruf kapital tebal di bagian atas lembar fisik."
            />

            <TextInput 
                v-model="form.header_config.metadata_subtitle" 
                label="Subjudul / Keterangan Tambahan Kop" 
                placeholder="Contoh: Sistem Kontrol Audit & Manajemen Persediaan Gudang" 
                helpText="Keterangan pelengkap yang diletakkan persis di bawah judul dokumen."
            />
        </div>

        <!-- 2. VISIBILITAS KOP & METADATA -->
        <div class="p-4 bg-slate-50 dark:bg-slate-800/40 rounded-md border border-slate-200 dark:border-slate-700 space-y-3">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 font-bold text-xs">
                <Building2 :size="15" class="text-sky-600 dark:text-sky-400" />
                <span class="uppercase tracking-wider">Informasi Perusahaan & Kotak Metadata</span>
            </div>

            <div class="space-y-3 pt-1">
                <CheckboxInput 
                    v-model="form.header_config.show_company_info"
                    label="Tampilkan Profil Perusahaan (Nama, Alamat & Telepon) di Kop Surat"
                />

                <CheckboxInput 
                    v-model="form.header_config.show_metadata"
                    label="Tampilkan Strip Kotak Metadata (Gudang, Tanggal Cetak, Petugas, Kategori, Merek)"
                />
            </div>
        </div>
    </div>
</template>
