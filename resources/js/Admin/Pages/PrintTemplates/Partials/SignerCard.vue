<script setup>
import { computed } from 'vue';
import TextInput from '@/Components/Form/TextInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import { 
    Trash2, UploadCloud, PenTool, CheckCircle, 
    Maximize2, Move, Sliders, Stamp
} from 'lucide-vue-next';

const props = defineProps({
    sig: {
        type: Object,
        required: true,
    },
    index: {
        type: Number,
        required: true,
    },
    companyStamp: {
        type: Object,
        default: () => ({}),
    },
    stampPreviewOpacity: {
        type: Number,
        default: 0.85,
    },
    stampImgError: {
        type: Boolean,
        default: false,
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

const emit = defineEmits([
    'trigger-upload',
    'open-pad',
    'remove-signature-image',
    'remove-signer',
    'stamp-error',
]);

const defaultStampSize = computed(() => {
    return Number(props.companyStamp?.width) || 28;
});

const isOverridingStampSize = computed(() => {
    return Boolean(props.sig.stamp_size && Number(props.sig.stamp_size) > 0);
});

const effectiveStampSize = computed(() => {
    const custom = Number(props.sig.stamp_size);
    return (custom && custom > 0) ? custom : defaultStampSize.value;
});

const resetStampSizeToDefault = () => {
    props.sig.stamp_size = null;
};

const applyStampPreset = (preset) => {
    if (preset === 'left') {
        props.sig.stamp_offset_x = -8;
        props.sig.stamp_offset_y = -10;
    } else if (preset === 'center') {
        props.sig.stamp_offset_x = 0;
        props.sig.stamp_offset_y = -10;
    } else if (preset === 'right') {
        props.sig.stamp_offset_x = 8;
        props.sig.stamp_offset_y = -10;
    } else if (preset === 'beside') {
        props.sig.stamp_offset_x = -24;
        props.sig.stamp_offset_y = -4;
    }
};

const resetSigOffset = () => {
    props.sig.signature_offset_x = 0;
    props.sig.signature_offset_y = 0;
};
</script>

<template>
    <div class="bg-white dark:bg-slate-800 rounded-md border border-slate-200 dark:border-slate-700 shadow-xs overflow-hidden transition-all duration-200">
        <!-- HEADER KARTU PENANDA TANGAN -->
        <div class="px-4 py-3 bg-slate-50/90 dark:bg-slate-850 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-6 h-6 rounded-md bg-sky-600 dark:bg-sky-500 text-white flex items-center justify-center text-xs font-bold shrink-0 shadow-xs">
                    #{{ index + 1 }}
                </span>
                <div class="min-w-0">
                    <h5 class="text-xs font-bold text-slate-900 dark:text-white truncate">
                        {{ sig.title || `Kolom Penanda Tangan ${index + 1}` }}
                    </h5>
                    <p class="text-[11px] text-slate-500 truncate">
                        {{ sig.subtitle || 'Belum ada keterangan subtitle' }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <!-- Status Tag TTD -->
                <span 
                    v-if="sig.signature_image"
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800"
                >
                    <CheckCircle :size="10" /> TTD Aktif
                </span>
                <!-- Status Tag Cap -->
                <span 
                    v-if="sig.has_stamp"
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400 border border-rose-200 dark:border-rose-800"
                >
                    <Stamp :size="10" /> Cap Aktif ({{ effectiveStampSize }}mm)
                </span>

                <!-- Tombol Hapus Penanda Tangan -->
                <button
                    type="button"
                    @click="emit('remove-signer', index)"
                    class="p-1.5 text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-md border border-transparent hover:border-rose-200 cursor-pointer transition-colors ml-1"
                    title="Hapus Kolom Penanda Tangan Ini"
                >
                    <Trash2 :size="14" />
                </button>
            </div>
        </div>

        <!-- BODY KARTU: 2-KOLOM BERSIH & TERSTRUKTUR -->
        <div class="p-4 grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
            
            <!-- SISI KIRI: DATA JABATAN & TANDA TANGAN -->
            <div class="space-y-4">
                <!-- Input Judul & Subtitle -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <TextInput 
                        label="Judul Jabatan Utama"
                        v-model="sig.title" 
                        placeholder="Contoh: Petugas Gudang / Logistik," 
                    />
                    <TextInput 
                        label="Keterangan Subtitle"
                        v-model="sig.subtitle" 
                        placeholder="Contoh: (Petugas Lapangan)" 
                    />
                </div>

                <!-- Bagian Pengaturan Tanda Tangan -->
                <div class="p-3.5 bg-gray-50/75 dark:bg-gray-800/40 rounded-lg border border-gray-200 dark:border-gray-700 space-y-3">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Berkas Tanda Tangan (Scan Gambar / Gores Manual):
                    </label>

                    <!-- Input Tersembunyi untuk File -->
                    <input 
                        :id="`sig_upload_${index}`"
                        type="file" 
                        accept="image/png,image/jpeg,image/webp,image/svg+xml" 
                        class="hidden" 
                        @change="(e) => emit('trigger-upload', e, index)" 
                    />

                    <!-- Status TTD Terpasang -->
                    <div v-if="sig.signature_image" class="p-2.5 bg-white dark:bg-gray-900 rounded-lg border border-gray-200 dark:border-gray-750 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 overflow-hidden">
                            <div class="w-12 h-10 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded flex items-center justify-center p-0.5 shrink-0 overflow-hidden">
                                <img 
                                    :src="getAssetUrl(sig.signature_image)" 
                                    alt="Preview TTD" 
                                    class="max-w-full max-h-full object-contain"
                                />
                            </div>
                            <div class="min-w-0">
                                <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-600 dark:text-emerald-400">
                                    <CheckCircle :size="11" /> Berkas Terpasang
                                </span>
                                <p class="text-[10px] font-mono text-gray-400 truncate max-w-[140px]">
                                    {{ sig.signature_image.split('/').pop() }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1 shrink-0">
                            <button
                                type="button"
                                @click="$el.querySelector(`#sig_upload_${index}`).click()"
                                :disabled="isUploading"
                                class="p-1.5 text-xs text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-950/40 rounded-md border border-gray-200 dark:border-gray-700"
                                title="Ganti File Scan"
                            >
                                <UploadCloud :size="14" />
                            </button>
                            <button
                                type="button"
                                @click="emit('open-pad', index)"
                                class="p-1.5 text-xs text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 rounded-md border border-gray-200 dark:border-gray-700"
                                title="Gores TTD Ulang"
                            >
                                <PenTool :size="14" />
                            </button>
                            <button
                                type="button"
                                @click="emit('remove-signature-image', index)"
                                class="p-1.5 text-xs text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-md border border-rose-200 dark:border-rose-900/40"
                                title="Hapus Gambar TTD"
                            >
                                <Trash2 :size="14" />
                            </button>
                        </div>
                    </div>

                    <!-- Tombol Unggah / Gores Jika Belum Ada TTD -->
                    <div v-else class="flex items-center gap-2 flex-wrap">
                        <button
                            type="button"
                            @click="$el.querySelector(`#sig_upload_${index}`).click()"
                            :disabled="isUploading"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-md bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 transition-colors"
                        >
                            <UploadCloud :size="13" class="text-sky-600" />
                            {{ isUploading ? 'Mengunggah...' : 'Pilih Berkas Scan / Foto' }}
                        </button>
                        <button
                            type="button"
                            @click="emit('open-pad', index)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-md bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 border border-indigo-200 dark:border-indigo-800 transition-colors"
                        >
                            <PenTool :size="13" />
                            Gores Manual
                        </button>
                    </div>

                    <!-- PENGATURAN UKURAN TTD (FLEKSIBEL TANPA BATASAN KAKU) -->
                    <div v-if="sig.signature_image" class="pt-2.5 border-t border-gray-200 dark:border-gray-700 space-y-2">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5">
                            <span class="text-[11px] font-semibold text-gray-700 dark:text-gray-300 flex items-center gap-1">
                                <Maximize2 :size="12" class="text-indigo-600 dark:text-indigo-400" />
                                Ukuran Lebar TTD (mm):
                            </span>
                            <!-- Presets Lebar Fleksibel -->
                            <div class="flex items-center gap-1 flex-wrap">
                                <span class="text-[10px] text-gray-400 font-medium">Preset:</span>
                                <button 
                                    type="button" 
                                    @click="sig.signature_width = 35"
                                    class="px-2 py-0.5 text-[10px] font-medium rounded border transition-colors"
                                    :class="sig.signature_width === 35 ? 'bg-indigo-50 border-indigo-300 text-indigo-700 dark:bg-indigo-900/40 dark:border-indigo-700 dark:text-indigo-300 font-bold' : 'bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50'"
                                >
                                    Sedang (35mm)
                                </button>
                                <button 
                                    type="button" 
                                    @click="sig.signature_width = 50"
                                    class="px-2 py-0.5 text-[10px] font-medium rounded border transition-colors"
                                    :class="sig.signature_width === 50 ? 'bg-indigo-50 border-indigo-300 text-indigo-700 dark:bg-indigo-900/40 dark:border-indigo-700 dark:text-indigo-300 font-bold' : 'bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50'"
                                >
                                    Besar (50mm)
                                </button>
                                <button 
                                    type="button" 
                                    @click="sig.signature_width = 70"
                                    class="px-2 py-0.5 text-[10px] font-medium rounded border transition-colors"
                                    :class="sig.signature_width === 70 ? 'bg-indigo-50 border-indigo-300 text-indigo-700 dark:bg-indigo-900/40 dark:border-indigo-700 dark:text-indigo-300 font-bold' : 'bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50'"
                                >
                                    Ekstra (70mm)
                                </button>
                                <button 
                                    type="button" 
                                    @click="sig.signature_width = 100"
                                    class="px-2 py-0.5 text-[10px] font-medium rounded border transition-colors"
                                    :class="sig.signature_width === 100 ? 'bg-indigo-50 border-indigo-300 text-indigo-700 dark:bg-indigo-900/40 dark:border-indigo-700 dark:text-indigo-300 font-bold' : 'bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50'"
                                >
                                    Maksimal (100mm)
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                            <TextInput 
                                v-model.number="sig.signature_width" 
                                type="number" 
                                min="10" 
                                step="1"
                                label="Lebar TTD (mm)"
                                placeholder="38" 
                                helpText="Rentang bebas (misal 35 - 120 mm)"
                                class="!text-xs"
                            />
                            <TextInput 
                                v-model.number="sig.signature_height" 
                                type="number" 
                                min="0" 
                                step="1"
                                label="Tinggi TTD (mm) - Opsional"
                                placeholder="Auto (Rasio Foto)" 
                                helpText="Kosongkan / 0 untuk otomatis proporsional"
                                class="!text-xs"
                            />
                        </div>

                        <!-- PENGATURAN POSISI TTD (OFFSET X & Y) -->
                        <div class="p-3 bg-white dark:bg-gray-900 rounded-lg border border-indigo-100 dark:border-indigo-900/40 space-y-2">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5">
                                <span class="text-[11px] font-bold text-indigo-900 dark:text-indigo-300 flex items-center gap-1">
                                    <Move :size="12" /> Posisi Tanda Tangan (Presisi):
                                </span>
                                <!-- Nudge Steppers -->
                                <div class="flex items-center gap-1 flex-wrap">
                                    <button 
                                        type="button" 
                                        @click="resetSigOffset"
                                        class="px-2 py-0.5 text-[10px] font-medium bg-gray-100 dark:bg-gray-800 rounded border border-gray-200 dark:border-gray-700 hover:bg-gray-200"
                                    >
                                        Tengah (0,0)
                                    </button>
                                    <button 
                                        type="button" 
                                        @click="sig.signature_offset_x = (sig.signature_offset_x || 0) - 3"
                                        class="px-2 py-0.5 text-[10px] font-medium bg-gray-100 dark:bg-gray-800 rounded border border-gray-200 dark:border-gray-700 hover:bg-gray-200"
                                        title="Geser Kiri 3mm"
                                    >
                                        &larr; Kiri
                                    </button>
                                    <button 
                                        type="button" 
                                        @click="sig.signature_offset_x = (sig.signature_offset_x || 0) + 3"
                                        class="px-2 py-0.5 text-[10px] font-medium bg-gray-100 dark:bg-gray-800 rounded border border-gray-200 dark:border-gray-700 hover:bg-gray-200"
                                        title="Geser Kanan 3mm"
                                    >
                                        Kanan &rarr;
                                    </button>
                                    <button 
                                        type="button" 
                                        @click="sig.signature_offset_y = (sig.signature_offset_y || 0) - 3"
                                        class="px-2 py-0.5 text-[10px] font-medium bg-gray-100 dark:bg-gray-800 rounded border border-gray-200 dark:border-gray-700 hover:bg-gray-200"
                                        title="Naik 3mm"
                                    >
                                        &uarr; Naik
                                    </button>
                                    <button 
                                        type="button" 
                                        @click="sig.signature_offset_y = (sig.signature_offset_y || 0) + 3"
                                        class="px-2 py-0.5 text-[10px] font-medium bg-gray-100 dark:bg-gray-800 rounded border border-gray-200 dark:border-gray-700 hover:bg-gray-200"
                                        title="Turun 3mm"
                                    >
                                        Turun &darr;
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <TextInput 
                                    v-model.number="sig.signature_offset_x" 
                                    type="number" 
                                    step="1" 
                                    label="Geser Horizontal X (mm)" 
                                    placeholder="0" 
                                    helpText="(-) Kiri | (+) Kanan"
                                    class="!text-xs"
                                />
                                <TextInput 
                                    v-model.number="sig.signature_offset_y" 
                                    type="number" 
                                    step="1" 
                                    label="Geser Vertikal Y (mm)" 
                                    placeholder="0" 
                                    helpText="(-) Naik | (+) Turun mendekati garis"
                                    class="!text-xs"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SISI KANAN: PENGATURAN CAP & LIVE SIMULASI VISUAL -->
            <div class="space-y-4">
                <!-- Checkbox Cap & Pengaturan Posisi Cap -->
                <div class="p-3.5 bg-slate-50/80 dark:bg-slate-800/40 rounded-md border border-slate-200 dark:border-slate-700 space-y-3">
                    <CheckboxInput 
                        v-model="sig.has_stamp"
                        label="Bubuhkan Cap Perusahaan pada Kolom Ini"
                    />

                    <!-- Panel Posisi Cap (Jika Aktif) -->
                    <div v-if="sig.has_stamp" class="p-3 bg-white dark:bg-slate-900 rounded-md border border-rose-100 dark:border-rose-900/40 space-y-2.5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5">
                            <span class="text-[11px] font-bold text-rose-900 dark:text-rose-300 flex items-center gap-1">
                                <Sliders :size="12" /> Posisi Cap Stempel:
                            </span>
                            <div class="flex items-center gap-1 flex-wrap">
                                <button 
                                    type="button" 
                                    @click="applyStampPreset('left')"
                                    class="px-2 py-0.5 text-[10px] font-medium bg-slate-100 dark:bg-slate-800 rounded border border-slate-200 dark:border-slate-700 hover:bg-slate-200 cursor-pointer"
                                >
                                    Menimpa Kiri
                                </button>
                                <button 
                                    type="button" 
                                    @click="applyStampPreset('center')"
                                    class="px-2 py-0.5 text-[10px] font-medium bg-slate-100 dark:bg-slate-800 rounded border border-slate-200 dark:border-slate-700 hover:bg-slate-200 cursor-pointer"
                                >
                                    Tengah
                                </button>
                                <button 
                                    type="button" 
                                    @click="applyStampPreset('right')"
                                    class="px-2 py-0.5 text-[10px] font-medium bg-slate-100 dark:bg-slate-800 rounded border border-slate-200 dark:border-slate-700 hover:bg-slate-200 cursor-pointer"
                                >
                                    Menimpa Kanan
                                </button>
                                <button 
                                    type="button" 
                                    @click="applyStampPreset('beside')"
                                    class="px-2 py-0.5 text-[10px] font-medium bg-slate-100 dark:bg-slate-800 rounded border border-slate-200 dark:border-slate-700 hover:bg-slate-200 cursor-pointer"
                                >
                                    Samping Kiri
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 items-start">
                            <TextInput 
                                v-model.number="sig.stamp_offset_x" 
                                type="number" 
                                step="1" 
                                label="Geser X (mm)" 
                                placeholder="-8" 
                                helpText="(-) Kiri | (+) Kanan"
                                class="!text-xs"
                            />
                            <TextInput 
                                v-model.number="sig.stamp_offset_y" 
                                type="number" 
                                step="1" 
                                label="Geser Y (mm)" 
                                placeholder="-10" 
                                helpText="(-) Atas | (+) Bawah"
                                class="!text-xs"
                            />
                            <div>
                                <TextInput 
                                    v-model.number="sig.stamp_size" 
                                    type="number" 
                                    step="1" 
                                    min="15" 
                                    max="80" 
                                    label="Ukuran Cap (mm)" 
                                    :placeholder="String(defaultStampSize)" 
                                    :helpText="isOverridingStampSize ? 'Override aktif' : `Ikut standar: ${defaultStampSize} mm`"
                                    class="!text-xs"
                                />
                                <button 
                                    v-if="isOverridingStampSize"
                                    type="button" 
                                    @click="resetStampSizeToDefault" 
                                    class="text-[10px] text-amber-600 hover:text-amber-700 dark:text-amber-400 underline font-medium cursor-pointer mt-1 block"
                                    title="Kembalikan ke ukuran standar cap"
                                >
                                    Ikut Standar ({{ defaultStampSize }}mm)
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- LIVE SIMULASI VISUAL TANDA TANGAN & CAP -->
                <div class="p-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-750 rounded-md space-y-2">
                    <div class="flex items-center justify-between text-[11px] font-semibold text-slate-500">
                        <span>Simulasi Letak Visual (1:1 dengan Cetak PDF):</span>
                        <span class="text-[10px] text-sky-600 dark:text-sky-400 font-mono font-medium">
                            TTD: {{ sig.signature_width || 38 }}mm (X={{ sig.signature_offset_x || 0 }}, Y={{ sig.signature_offset_y || 0 }}) 
                            <span v-if="sig.has_stamp">| Cap: {{ effectiveStampSize }}mm (X={{ sig.stamp_offset_x || 0 }}, Y={{ sig.stamp_offset_y || 0 }})</span>
                        </span>
                    </div>

                    <!-- KOTAK SIMULASI VISUAL BERSIH DENGAN UKURAN PROPORSIONAL -->
                    <div class="relative w-full min-h-[175px] bg-slate-50 dark:bg-slate-900/60 rounded-md border border-dashed border-slate-300 dark:border-slate-700 flex flex-col items-center justify-between p-3 select-none overflow-hidden">
                        
                        <!-- Judul Jabatan di Atas -->
                        <span class="text-xs font-bold text-slate-900 dark:text-slate-100 text-center truncate max-w-full z-30">
                            {{ sig.title || 'Penanggung Jawab,' }}
                        </span>

                        <!-- Area Tengah: Tanda Tangan & Cap Overlaid pada Titik Pusat yang Sama -->
                        <div class="relative w-full min-h-[90px] py-1 flex items-center justify-center">
                            
                            <!-- Gambar Tanda Tangan (Scan / Gores) - Skala Responsif Langsung Mengikuti Lebar mm -->
                            <img 
                                v-if="sig.signature_image" 
                                :src="getAssetUrl(sig.signature_image)" 
                                :style="{
                                    width: `${((sig.signature_width || 38) * 2.6)}px`,
                                    height: sig.signature_height ? `${(sig.signature_height * 2.6)}px` : 'auto',
                                    transform: `translate(${((sig.signature_offset_x || 0) * 2.8)}px, ${((sig.signature_offset_y || 0) * 2.8)}px)`
                                }"
                                class="object-contain select-none pointer-events-none z-10 transition-all duration-150" 
                                alt="Signature Scan"
                            />
                            <div v-else class="text-slate-400 dark:text-slate-500 text-xs italic tracking-widest font-mono">
                                [ Tanda Tangan ]
                            </div>

                            <!-- Cap Perusahaan Menimpa TTD pada Anchor Origin Bersama (Menggunakan effectiveStampSize) -->
                            <div 
                                v-if="sig.has_stamp && companyStamp?.image_path && !stampImgError"
                                class="absolute pointer-events-none transition-all duration-150 z-20 flex items-center justify-center"
                                :style="{
                                    transform: `translate(${((sig.stamp_offset_x ?? 0) * 2.8)}px, ${((sig.stamp_offset_y ?? -10) * 2.8)}px)`,
                                    opacity: stampPreviewOpacity
                                }"
                            >
                                <img 
                                    :src="getAssetUrl(companyStamp.image_path)" 
                                    @error="emit('stamp-error')"
                                    :style="{
                                        width: `${(effectiveStampSize * 2.4)}px`,
                                        height: `${(effectiveStampSize * 2.4)}px`
                                    }"
                                    class="object-contain"
                                    alt="Company Stamp"
                                />
                            </div>

                            <!-- Fallback Dashed Circle jika Cap diaktifkan tetapi gambar belum ada -->
                            <div 
                                v-else-if="sig.has_stamp"
                                class="absolute pointer-events-none transition-all duration-150 z-20 border-2 border-dashed border-rose-400 text-rose-500 rounded-full flex items-center justify-center text-[10px] font-bold"
                                :style="{
                                    transform: `translate(${((sig.stamp_offset_x ?? 0) * 2.8)}px, ${((sig.stamp_offset_y ?? -10) * 2.8)}px)`,
                                    width: `${(effectiveStampSize * 2.4)}px`,
                                    height: `${(effectiveStampSize * 2.4)}px`
                                }"
                            >
                                CAP
                            </div>
                        </div>

                        <!-- Garis Nama & Subtitle di Bawah -->
                        <div class="text-center w-full z-30">
                            <div class="text-xs font-bold text-slate-900 dark:text-white border-t border-slate-400 dark:border-slate-500 pt-0.5 mx-auto max-w-[180px]">
                                ( ___________________ )
                            </div>
                            <div class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5 truncate max-w-full">
                                {{ sig.subtitle || 'Keterangan Jabatan' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</template>
