<script setup>
import { ref, computed, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import PaperPreviewCanvas from './PaperPreviewCanvas.vue';
import { Info, Plus, Trash2, Layers, Sparkles, FileText, AlertCircle } from 'lucide-vue-next';

const toast = useToast();

const props = defineProps({
    form: {
        type: Object,
        required: true,
    },
    moduleInfo: {
        type: Object,
        default: () => ({}),
    },
    paperOptions: {
        type: Array,
        default: () => [],
    },
});

// Fallback standard options if not provided by backend
const standardDefaultSizes = [
    { label: 'A4 (210 x 297 mm)', value: 'A4', width: 210, height: 297, is_custom: false },
    { label: 'F4 / Folio (215 x 330 mm)', value: 'F4', width: 215, height: 330, is_custom: false },
    { label: 'Continuous Form 9.5" x 11" (Full: 241.3 x 279.4 mm)', value: '9.5x11', width: 241.3, height: 279.4, is_custom: false },
    { label: 'Continuous Form 9.5" x 11/2" (Half: 241.3 x 139.7 mm)', value: '9.5x11_2', width: 241.3, height: 139.7, is_custom: false },
    { label: 'A5 (148 x 210 mm)', value: 'A5', width: 148, height: 210, is_custom: false },
    { label: 'Letter (216 x 279 mm)', value: 'Letter', width: 216, height: 279, is_custom: false },
    { label: 'Legal (216 x 356 mm)', value: 'Legal', width: 216, height: 356, is_custom: false },
];

const availableSizes = ref([...(props.paperOptions?.length ? props.paperOptions : (props.moduleInfo?.paper_options?.length ? props.moduleInfo.paper_options : standardDefaultSizes))]);

watch(() => props.paperOptions, (newVal) => {
    if (newVal && newVal.length > 0) {
        availableSizes.value = [...newVal];
    }
}, { deep: true });

// Current paper size item
const currentPaperItem = computed(() => {
    return availableSizes.value.find(s => s.value === props.form.paper_size || s.id === props.form.paper_size) || null;
});

// Current physical canvas dimensions (accounting for orientation)
const canvasDimensions = computed(() => {
    let w = 210;
    let h = 297;
    if (currentPaperItem.value?.width && currentPaperItem.value?.height) {
        w = Number(currentPaperItem.value.width);
        h = Number(currentPaperItem.value.height);
    } else {
        const map = {
            'A4': { w: 210, h: 297 },
            'F4': { w: 215, h: 330 },
            '9.5x11': { w: 241.3, h: 279.4 },
            '9.5x11_2': { w: 241.3, h: 139.7 },
            'A5': { w: 148, h: 210 },
            'Letter': { w: 216, h: 279 },
            'Legal': { w: 216, h: 356 },
        };
        const found = map[props.form.paper_size];
        if (found) {
            w = found.w;
            h = found.h;
        }
    }

    if (props.form.orientation === 'L') {
        return { width: Math.max(w, h), height: Math.min(w, h) };
    }
    return { width: Math.min(w, h), height: Math.max(w, h) };
});

// Modal state for adding custom paper size
const showCustomModal = ref(false);
const isSavingCustom = ref(false);
const customForm = ref({
    label: '',
    width: '',
    height: '',
});
const customFormError = ref('');

// Semantic Confirmation Dialog for Deleting Custom Paper Size (Rule 7: Danger)
const showDeletePaperModal = ref(false);
const paperToDelete = ref(null);
const isDeletingPaper = ref(false);

const openCustomPaperModal = () => {
    customForm.value = {
        label: '',
        width: '',
        height: '',
    };
    customFormError.value = '';
    showCustomModal.value = true;
};

const applyPreset = (label, w, h) => {
    customForm.value.label = label;
    customForm.value.width = w;
    customForm.value.height = h;
};

const getCsrfToken = () => {
    const pageToken = usePage().props.csrf_token;
    const metaToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    return pageToken || metaToken;
};

const saveCustomPaperSize = async () => {
    if (!customForm.value.label?.trim()) {
        customFormError.value = 'Nama ukuran kertas wajib diisi.';
        return;
    }
    const w = parseFloat(customForm.value.width);
    const h = parseFloat(customForm.value.height);
    if (isNaN(w) || w < 20 || w > 1000) {
        customFormError.value = 'Lebar kertas harus angka valid antara 20 mm - 1000 mm.';
        return;
    }
    if (isNaN(h) || h < 20 || h > 1000) {
        customFormError.value = 'Tinggi kertas harus angka valid antara 20 mm - 1000 mm.';
        return;
    }

    try {
        isSavingCustom.value = true;
        customFormError.value = '';

        const res = await fetch(route('admin.print-templates.paper-sizes.store'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                label: customForm.value.label.trim(),
                width: w,
                height: h,
            }),
        });

        const data = await res.json();
        if (data.success) {
            if (data.allPaperSizes) {
                availableSizes.value = data.allPaperSizes;
            }
            props.form.paper_size = data.data.value;
            showCustomModal.value = false;
            toast.add({
                severity: 'success',
                summary: 'Ukuran Kertas Disimpan',
                detail: `Ukuran kertas "${data.data.label}" berhasil disimpan secara permanen.`,
                life: 3500
            });
        } else {
            customFormError.value = data.message || 'Gagal menyimpan ukuran kertas custom.';
        }
    } catch (e) {
        console.error(e);
        customFormError.value = 'Terjadi kesalahan sistem saat menyimpan ukuran kertas.';
    } finally {
        isSavingCustom.value = false;
    }
};

const promptDeleteCustomPaper = (paperItem) => {
    paperToDelete.value = paperItem;
    showDeletePaperModal.value = true;
};

const executeDeleteCustomPaper = async () => {
    if (!paperToDelete.value) return;

    try {
        isDeletingPaper.value = true;
        const targetId = paperToDelete.value.id || paperToDelete.value.value;
        const res = await fetch(route('admin.print-templates.paper-sizes.destroy', targetId), {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json',
            },
        });

        const data = await res.json();
        if (data.success) {
            if (data.allPaperSizes) {
                availableSizes.value = data.allPaperSizes;
            }
            props.form.paper_size = 'A4';
            showDeletePaperModal.value = false;
            toast.add({
                severity: 'success',
                summary: 'Ukuran Kertas Dihapus',
                detail: 'Ukuran kertas custom telah dihapus dari daftar pilihan.',
                life: 3500
            });
            paperToDelete.value = null;
        } else {
            toast.add({
                severity: 'error',
                summary: 'Gagal Menghapus',
                detail: data.message || 'Gagal menghapus ukuran kertas custom.',
                life: 4000
            });
        }
    } catch (e) {
        console.error(e);
        toast.add({
            severity: 'error',
            summary: 'Kesalahan Sistem',
            detail: 'Terjadi kesalahan saat menghapus ukuran kertas custom.',
            life: 4000
        });
    } finally {
        isDeletingPaper.value = false;
    }
};
</script>

<template>
    <div class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- SISI KIRI: FORM KONTROL KERTAS & MARGIN (7 Kolom) -->
        <div class="lg:col-span-7 space-y-5">
            <div class="p-3.5 bg-sky-50 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-800/40 rounded-md text-xs text-sky-800 dark:text-sky-300 leading-relaxed flex items-start gap-2.5">
                <Info :size="16" class="shrink-0 mt-0.5 text-sky-600 dark:text-sky-400" />
                <div>
                    <strong class="font-semibold">Informasi Kertas & Margin:</strong>
                    <p class="mt-0.5">
                        Mendukung ukuran standar (A4, F4, Continuous Form 9.5" x 11", Continuous Form 9.5" x 11/2", dll) serta ukuran custom bebas. Dokumen PDF akan otomatis menyesuaikan kanvas cetak secara presisi sesuai ukuran milimeter yang dipilih.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <TextInput 
                    v-model="form.name" 
                    label="Nama Varian Format" 
                    required
                    placeholder="Contoh: Format Standar Continuous Form" 
                    :errorMessage="form.errors.name"
                />

                <TextInput 
                    v-model="form.description" 
                    label="Deskripsi / Catatan Format" 
                    placeholder="Contoh: Untuk printer dot matrix kasir" 
                    :errorMessage="form.errors.description"
                />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- PAPER SIZE SELECTION WITH CUSTOM BUTTON -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                            Ukuran Kertas <span class="text-rose-500">*</span>
                        </label>
                        <button 
                            type="button" 
                            @click="openCustomPaperModal"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-sky-600 dark:text-sky-400 hover:text-sky-700 hover:underline transition-colors cursor-pointer"
                        >
                            <Plus :size="13" />
                            Kertas Custom Baru
                        </button>
                    </div>

                    <SelectInput 
                        v-model="form.paper_size" 
                        :options="availableSizes"
                        optionLabel="label"
                        optionValue="value"
                        :showClear="false"
                    />

                    <!-- CANVAS DIMENSION & CUSTOM BADGE -->
                    <div class="flex items-center justify-between text-xs text-slate-600 dark:text-slate-400 bg-slate-50 dark:bg-slate-850 p-2.5 rounded-md border border-slate-200 dark:border-slate-700">
                        <div class="flex items-center gap-2">
                            <Layers :size="14" class="text-sky-600 dark:text-sky-400 shrink-0" />
                            <span>Dimensi: <strong class="text-slate-900 dark:text-slate-100 font-mono">{{ canvasDimensions.width }} × {{ canvasDimensions.height }} mm</strong></span>
                            <span v-if="currentPaperItem?.is_custom" class="px-1.5 py-0.2 rounded bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300 text-[10px] font-bold">Custom</span>
                        </div>

                        <button 
                            v-if="currentPaperItem?.is_custom" 
                            type="button" 
                            @click="promptDeleteCustomPaper(currentPaperItem)"
                            :disabled="isDeletingPaper"
                            class="inline-flex items-center gap-1 text-[11px] text-rose-600 dark:text-rose-400 hover:text-rose-700 hover:underline shrink-0 cursor-pointer"
                            title="Hapus ukuran custom dari daftar"
                        >
                            <Trash2 :size="12" />
                            Hapus
                        </button>
                    </div>
                </div>

                <!-- ORIENTATION -->
                <SelectInput 
                    v-model="form.orientation" 
                    label="Orientasi Dokumen" 
                    :options="[
                        { label: 'Portrait (Tegak)', value: 'P' },
                        { label: 'Landscape (Melebar)', value: 'L' }
                    ]"
                    :showClear="false"
                />
            </div>

            <div class="pt-2">
                <h4 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider mb-2.5">
                    Margin Batas Kertas (Milimeter):
                </h4>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <TextInput 
                        v-model.number="form.margins.top"
                        label="Atas (mm)" 
                        type="number" 
                        step="0.5" 
                        min="0" 
                        max="50" 
                    />
                    <TextInput 
                        v-model.number="form.margins.bottom"
                        label="Bawah (mm)" 
                        type="number" 
                        step="0.5" 
                        min="0" 
                        max="50" 
                    />
                    <TextInput 
                        v-model.number="form.margins.left"
                        label="Kiri (mm)" 
                        type="number" 
                        step="0.5" 
                        min="0" 
                        max="50" 
                    />
                    <TextInput 
                        v-model.number="form.margins.right"
                        label="Kanan (mm)" 
                        type="number" 
                        step="0.5" 
                        min="0" 
                        max="50" 
                    />
                </div>
            </div>

            <div class="pt-3 border-t border-slate-150 dark:border-slate-800">
                <CheckboxInput 
                    v-model="form.is_default"
                    :label="`Jadikan varian ini sebagai Template Bawaan (Default) untuk modul ${moduleInfo?.label || 'ini'}`"
                />
            </div>
        </div>

        <!-- SISI KANAN: SIMULASI KANVAS FISIK REAL-TIME (5 Kolom) -->
        <div class="lg:col-span-5 space-y-4">
            <PaperPreviewCanvas 
                :dimensions="canvasDimensions"
                :margins="form.margins"
                :orientation="form.orientation"
                :paperLabel="currentPaperItem?.label || form.paper_size"
            />

            <div class="p-3.5 bg-slate-50/80 dark:bg-slate-850 rounded-md border border-slate-200 dark:border-slate-800 text-xs text-slate-600 dark:text-slate-400 space-y-1.5">
                <span class="font-bold text-slate-800 dark:text-slate-200 block flex items-center gap-1.5">
                    <Sparkles :size="13" class="text-amber-500" />
                    Panduan Presisi Cetak:
                </span>
                <p class="text-[11px] leading-relaxed">
                    Setiap perubahan nilai margin atau orientasi akan langsung diperbarui pada kanvas fisik di atas. Margin optimal printer dot matrix continuous form adalah minimal <strong>5 mm</strong> di tiap sisi.
                </p>
            </div>
        </div>
    </div>

        <!-- BOTTOM SHEET: TAMBAH UKURAN KERTAS CUSTOM -->
        <BottomSheet 
            :show="showCustomModal" 
            header="Tambah Ukuran Kertas Custom Baru" 
            maxWidth="32rem" 
            @close="showCustomModal = false"
        >
            <div class="p-6 space-y-4">
                <!-- Top Semantic Header -->
                <div class="flex items-center gap-3 text-sky-600 dark:text-sky-400">
                    <div class="w-10 h-10 rounded-full bg-sky-100 dark:bg-sky-900/30 flex items-center justify-center shrink-0">
                        <FileText :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Tambah Ukuran Kertas Custom</h4>
                        <p class="text-xs text-gray-500">Tersimpan permanen untuk seluruh modul cetak</p>
                    </div>
                </div>

                <!-- Info Box -->
                <div class="p-3.5 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50 rounded-lg text-xs text-amber-800 dark:text-amber-300 leading-relaxed flex items-start gap-2">
                    <Sparkles :size="15" class="shrink-0 mt-0.5 text-amber-600 dark:text-amber-400" />
                    <div>
                        Ukuran kertas custom yang ditambahkan akan tersimpan secara permanen di sistem dan dapat digunakan pada seluruh varian cetak dokumen (Stock Opname, Kartu Stok, Invoice, dll).
                    </div>
                </div>

                <div v-if="customFormError" class="p-3 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 rounded-lg text-xs flex items-center gap-2">
                    <AlertCircle :size="14" class="shrink-0" />
                    <span>{{ customFormError }}</span>
                </div>

                <TextInput 
                    v-model="customForm.label"
                    label="Nama Kertas / Format"
                    placeholder="Contoh: Continuous Form 3 Ply Kasir"
                    required
                />

                <div class="grid grid-cols-2 gap-3">
                    <TextInput 
                        v-model.number="customForm.width"
                        label="Lebar Kertas (mm)"
                        type="number"
                        step="0.1"
                        min="20"
                        max="1000"
                        placeholder="Contoh: 241.3"
                        required
                    />
                    <TextInput 
                        v-model.number="customForm.height"
                        label="Tinggi Kertas (mm)"
                        type="number"
                        step="0.1"
                        min="20"
                        max="1000"
                        placeholder="Contoh: 139.7"
                        required
                    />
                </div>

                <!-- QUICK PRESET BUTTONS -->
                <div class="pt-2 border-t border-gray-150 dark:border-gray-850">
                    <label class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Pilihan Ukuran Cepat (Presets):</label>
                    <div class="flex flex-wrap gap-1.5 mt-1.5">
                        <button 
                            type="button" 
                            @click="applyPreset('Continuous Form 9.5 x 11 Inci', 241.3, 279.4)"
                            class="px-2.5 py-1 text-[11px] rounded-md bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-sky-50 dark:hover:bg-sky-950 hover:text-sky-600 transition-colors border border-gray-200 dark:border-gray-700"
                        >
                            9.5" × 11" (241.3 × 279.4 mm)
                        </button>
                        <button 
                            type="button" 
                            @click="applyPreset('Continuous Form 9.5 x 11/2 Inci (Half)', 241.3, 139.7)"
                            class="px-2.5 py-1 text-[11px] rounded-md bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-sky-50 dark:hover:bg-sky-950 hover:text-sky-600 transition-colors border border-gray-200 dark:border-gray-700"
                        >
                            9.5" × 11/2" (241.3 × 139.7 mm)
                        </button>
                        <button 
                            type="button" 
                            @click="applyPreset('Struk Kasir 80mm', 80, 200)"
                            class="px-2.5 py-1 text-[11px] rounded-md bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-sky-50 dark:hover:bg-sky-950 hover:text-sky-600 transition-colors border border-gray-200 dark:border-gray-700"
                        >
                            Thermal 80 × 200 mm
                        </button>
                    </div>
                </div>

                <!-- Bottom Actions -->
                <div class="flex justify-end gap-3 pt-3 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showCustomModal = false" />
                    <PrimaryButton 
                        label="Simpan Ukuran Kertas" 
                        @click="saveCustomPaperSize"
                        :isLoading="isSavingCustom"
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- DELETE CUSTOM PAPER CONFIRMATION BOTTOM SHEET (Rule 7: Semantic Danger) -->
        <BottomSheet
            :show="showDeletePaperModal"
            header="Hapus Ukuran Kertas Custom"
            maxWidth="30rem"
            @close="showDeletePaperModal = false"
        >
            <div class="p-6 space-y-4">
                <!-- Top Semantic Icon & Title -->
                <div class="flex items-center gap-3 text-red-600 dark:text-red-400">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center shrink-0">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Hapus Ukuran Kertas?</h4>
                        <p class="text-xs text-gray-500">Ukuran ini akan dihapus dari daftar pilihan sistem</p>
                    </div>
                </div>

                <!-- Middle Risk Description -->
                <div class="p-3.5 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800/50 rounded-lg text-xs text-red-800 dark:text-red-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertCircle :size="14" class="shrink-0" />
                        Konfirmasi Penghapusan:
                    </p>
                    <p>
                        Apakah Anda yakin ingin menghapus ukuran kertas custom <strong>"{{ paperToDelete?.label }}"</strong>? Template dokumen yang telah menggunakan ukuran ini tetap dapat dicetak normal, namun ukuran ini tidak akan muncul lagi di daftar pilihan kertas baru.
                    </p>
                </div>

                <!-- Bottom Actions -->
                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showDeletePaperModal = false" :disabled="isDeletingPaper" />
                    <PrimaryButton 
                        label="Ya, Hapus Ukuran" 
                        :icon="Trash2" 
                        :isLoading="isDeletingPaper" 
                        @click="executeDeleteCustomPaper" 
                        severity="danger" 
                    />
                </div>
            </div>
        </BottomSheet>
    </div>
</template>

