<script setup>
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CompanyStampCard from './CompanyStampCard.vue';
import SignerCard from './SignerCard.vue';
import { Plus, Users } from 'lucide-vue-next';

const props = defineProps({
    footerConfig: {
        type: Object,
        required: true,
    },
    isUploadingStamp: {
        type: Boolean,
        default: false,
    },
    uploadingSigIdx: {
        type: Number,
        default: null,
    },
    stampPreviewOpacity: {
        type: Number,
        default: 0.85,
    },
    stampImgError: {
        type: Boolean,
        default: false,
    },
    getAssetUrl: {
        type: Function,
        required: true,
    },
});

const emit = defineEmits([
    'trigger-stamp-upload',
    'remove-stamp',
    'trigger-sig-upload',
    'open-sig-pad',
    'remove-sig-image',
    'add-signer',
    'remove-signer',
    'stamp-error',
]);
</script>

<template>
    <div class="space-y-6 max-w-5xl">
        <!-- TOGGLE BLOK TANDA TANGAN UTAMA -->
        <CheckboxInput 
            v-model="footerConfig.show_signatures"
            label="Tampilkan Blok Kolom Tanda Tangan di Akhir Lembar Dokumen"
        />

        <div v-if="footerConfig.show_signatures" class="space-y-6 pt-1">
            <!-- 1. PENGATURAN CAP RESMI PERUSAHAAN (COMPANY STAMP) -->
            <CompanyStampCard 
                :companyStamp="footerConfig.company_stamp"
                :isUploading="isUploadingStamp"
                :getAssetUrl="getAssetUrl"
                @trigger-upload="emit('trigger-stamp-upload')"
                @remove-stamp="emit('remove-stamp')"
            />

            <!-- 2. DAFTAR PIHAK PENANDA TANGAN (MAKSIMAL 4 KOLOM) -->
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-md bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 border border-sky-200 dark:border-sky-800 flex items-center justify-center shrink-0">
                            <Users :size="15" />
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider">
                                Daftar Pihak Penanda Tangan (Maks. 4 Kolom)
                            </h4>
                            <p class="text-[11px] text-gray-500">
                                Setiap kolom dapat memiliki judul jabatan khusus, scan tanda tangan, serta cap perusahaan opsional.
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="emit('add-signer')"
                        :disabled="(footerConfig.signatures?.length || 0) >= 4"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-md bg-sky-50 text-sky-700 hover:bg-sky-100 dark:bg-sky-950/40 dark:text-sky-300 border border-sky-200 dark:border-sky-800 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                    >
                        <Plus :size="13" />
                        Tambah Kolom Penanda Tangan
                    </button>
                </div>

                <!-- DAFTAR KARTU PENANDA TANGAN -->
                <div class="space-y-4">
                    <SignerCard 
                        v-for="(sig, sIdx) in footerConfig.signatures"
                        :key="sIdx"
                        :sig="sig"
                        :index="sIdx"
                        :companyStamp="footerConfig.company_stamp"
                        :stampPreviewOpacity="stampPreviewOpacity"
                        :stampImgError="stampImgError"
                        :isUploading="uploadingSigIdx === sIdx"
                        :getAssetUrl="getAssetUrl"
                        @trigger-upload="(e, idx) => emit('trigger-sig-upload', e, idx)"
                        @open-pad="(idx) => emit('open-sig-pad', idx)"
                        @remove-signature-image="(idx) => emit('remove-sig-image', idx)"
                        @remove-signer="(idx) => emit('remove-signer', idx)"
                        @stamp-error="emit('stamp-error')"
                    />
                </div>
            </div>
        </div>

        <!-- 3. CATATAN KAKI DOKUMEN -->
        <div class="pt-4 border-t border-gray-150 dark:border-gray-800">
            <TextareaInput 
                v-model="footerConfig.custom_notes" 
                label="Catatan Kaki / Instruksi Khusus Lapangan" 
                placeholder="Contoh: Seluruh barang yang dicatat wajib diverifikasi secara fisik oleh saksi sebelum lembar diserahkan ke kepala gudang..."
                :rows="3"
            />
        </div>
    </div>
</template>
