<script setup>
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CompanyStampCard from './CompanyStampCard.vue';
import SignerCard from './SignerCard.vue';
import { Plus, Users, Stamp, FileText } from 'lucide-vue-next';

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
        <div class="p-4 bg-slate-50 dark:bg-slate-800/40 rounded-md border border-slate-200 dark:border-slate-700">
            <CheckboxInput 
                v-model="footerConfig.show_signatures"
                label="Tampilkan Blok Kolom Tanda Tangan & Cap di Bagian Bawah Dokumen"
            />
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 pl-6">
                Bila dinonaktifkan, dokumen cetak tidak akan menyertakan kotak tanda tangan petugas.
            </p>
        </div>

        <div v-if="footerConfig.show_signatures" class="space-y-6">
            <!-- 1. PENGATURAN CAP RESMI PERUSAHAAN (COMPANY STAMP) -->
            <CompanyStampCard 
                :companyStamp="footerConfig.company_stamp"
                :isUploading="isUploadingStamp"
                :getAssetUrl="getAssetUrl"
                @trigger-upload="emit('trigger-stamp-upload')"
                @remove-stamp="emit('remove-stamp')"
            />

            <!-- 2. DAFTAR PIHAK PENANDA TANGAN (MAKSIMAL 4 KOLOM) -->
            <div class="space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 bg-slate-50 dark:bg-slate-800/50 rounded-md border border-slate-200 dark:border-slate-700">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-md bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 border border-sky-200 dark:border-sky-800 flex items-center justify-center shrink-0">
                            <Users :size="16" />
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider">
                                Kolom Pihak Penanda Tangan ({{ footerConfig.signatures?.length || 0 }} / 4 Kolom)
                            </h4>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                Setiap kolom dapat memiliki scan tanda tangan, jabatan, dan ukuran cap yang disesuaikan.
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="emit('add-signer')"
                        :disabled="(footerConfig.signatures?.length || 0) >= 4"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-md bg-sky-50 text-sky-700 hover:bg-sky-100 dark:bg-sky-950/40 dark:text-sky-300 border border-sky-200 dark:border-sky-800 disabled:opacity-50 disabled:cursor-not-allowed transition-colors cursor-pointer self-end sm:self-auto"
                    >
                        <Plus :size="14" />
                        Tambah Kolom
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
        <div class="p-4 bg-slate-50 dark:bg-slate-800/40 rounded-md border border-slate-200 dark:border-slate-700 space-y-3">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 font-bold text-xs">
                <FileText :size="15" class="text-sky-600 dark:text-sky-400" />
                <span class="uppercase tracking-wider">Catatan Kaki Dokumen Fisik</span>
            </div>

            <TextareaInput 
                v-model="footerConfig.custom_notes" 
                label="Instruksi Khusus / Ketentuan Cetak Lapangan" 
                placeholder="Contoh: Seluruh barang yang dicatat wajib diverifikasi secara fisik oleh saksi sebelum lembar diserahkan ke kepala gudang..."
                :rows="3"
                helpText="Teks catatan kaki ini akan dicetak di bawah tabel utama sebelum kolom tanda tangan."
            />
        </div>
    </div>
</template>
