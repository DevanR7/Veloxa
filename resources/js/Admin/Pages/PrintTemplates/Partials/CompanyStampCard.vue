<script setup>
import { ref } from 'vue';
import TextInput from '@/Components/Form/TextInput.vue';
import { Stamp, UploadCloud, Trash2, CheckCircle } from 'lucide-vue-next';

const props = defineProps({
    companyStamp: {
        type: Object,
        required: true,
    },
    isUploading: {
        type: Boolean,
        default: false,
    },
    getAssetUrl: {
        type: Function,
        required: true,
    },
});

const emit = defineEmits(['trigger-upload', 'remove-stamp']);

const onTriggerUpload = () => {
    emit('trigger-upload');
};

const onRemove = () => {
    emit('remove-stamp');
};
</script>

<template>
    <div class="p-4 bg-gray-50/75 dark:bg-gray-850 rounded-xl border border-gray-200 dark:border-gray-700 space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900/50 flex items-center justify-center shrink-0">
                    <Stamp :size="16" />
                </div>
                <div>
                    <h4 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider">
                        Cap Resmi Perusahaan / Stempel Basah
                    </h4>
                    <p class="text-[11px] text-gray-500">
                        Unggah file gambar stempel resmi. Format disarankan PNG transparan agar menimpa tanda tangan secara realistis.
                    </p>
                </div>
            </div>
        </div>

        <div v-if="companyStamp?.image_path" class="p-3 bg-white dark:bg-gray-900 rounded-lg border border-gray-200 dark:border-gray-750 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-14 h-14 rounded-lg bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 flex items-center justify-center p-1 overflow-hidden shrink-0">
                    <img 
                        :src="getAssetUrl(companyStamp.image_path)" 
                        alt="Preview Cap" 
                        class="max-w-full max-h-full object-contain"
                    />
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                            <CheckCircle :size="11" /> Cap Aktif Terpasang
                        </span>
                    </div>
                    <p class="text-[11px] font-mono text-gray-500 mt-1 truncate max-w-xs">
                        {{ companyStamp.image_path }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="w-32">
                    <TextInput 
                        v-model.number="companyStamp.width" 
                        type="number" 
                        min="15" 
                        max="80" 
                        label="Lebar Cap (mm)" 
                        placeholder="28" 
                        class="!text-xs"
                    />
                </div>
                <div class="w-32">
                    <TextInput 
                        v-model.number="companyStamp.opacity" 
                        type="number" 
                        min="10" 
                        max="100" 
                        label="Opasitas (%)" 
                        placeholder="85" 
                        class="!text-xs"
                    />
                </div>
                <div class="flex items-center gap-1 pt-4">
                    <button
                        type="button"
                        @click="onTriggerUpload"
                        :disabled="isUploading"
                        class="p-2 text-xs text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-950/40 rounded-md border border-gray-200 dark:border-gray-700"
                        title="Ganti Berkas Cap"
                    >
                        <UploadCloud :size="15" />
                    </button>
                    <button
                        type="button"
                        @click="onRemove"
                        class="p-2 text-xs text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-md border border-rose-200 dark:border-rose-900/40"
                        title="Hapus Cap"
                    >
                        <Trash2 :size="15" />
                    </button>
                </div>
            </div>
        </div>

        <div v-else class="p-4 bg-white dark:bg-gray-900 rounded-lg border border-dashed border-gray-300 dark:border-gray-700 text-center space-y-2">
            <p class="text-xs text-gray-500">Belum ada berkas cap perusahaan yang diunggah.</p>
            <button
                type="button"
                @click="onTriggerUpload"
                :disabled="isUploading"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-md bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-300 border border-rose-200 dark:border-rose-800"
            >
                <UploadCloud :size="14" />
                {{ isUploading ? 'Mengunggah...' : 'Unggah Gambar Cap Perusahaan (.PNG)' }}
            </button>
        </div>
    </div>
</template>
