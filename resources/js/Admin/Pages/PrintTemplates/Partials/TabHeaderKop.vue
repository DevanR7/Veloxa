<script setup>
import TextInput from '@/Components/Form/TextInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';

defineProps({
    form: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <div class="space-y-5 max-w-3xl">
        <TextInput 
            v-model="form.header_config.custom_title" 
            label="Judul Dokumen Cetak" 
            required
            placeholder="LEMBAR KERJA STOCK OPNAME FISIK" 
        />

        <TextInput 
            v-model="form.header_config.metadata_subtitle" 
            label="Subjudul / Keterangan Kop" 
            placeholder="Sistem Kontrol Audit & Manajemen Persediaan Gudang" 
        />

        <div class="space-y-3 pt-2">
            <h4 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider mb-1">
                Visibilitas Elemen Header:
            </h4>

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
</template>
