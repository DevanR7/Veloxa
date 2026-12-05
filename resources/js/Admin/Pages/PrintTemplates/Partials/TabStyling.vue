<script setup>
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import { Palette, Sparkles, Sliders } from 'lucide-vue-next';

defineProps({
    form: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <div class="space-y-6 max-w-3xl">
        <!-- 1. TEMA & TIPOGRAFI TABEL -->
        <div class="p-4 bg-slate-50 dark:bg-slate-800/40 rounded-md border border-slate-200 dark:border-slate-700 space-y-4">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 font-bold text-xs">
                <Palette :size="15" class="text-sky-600 dark:text-sky-400" />
                <span class="uppercase tracking-wider">Tema & Tipografi Fisik</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <SelectInput 
                    v-model="form.styling_config.theme" 
                    label="Tema Warna Cetak" 
                    :options="[
                        { label: 'Ink-Saver (Monokrom Murni, Sangat Hemat Tinta)', value: 'ink_saver' },
                        { label: 'Klasik Lembut (Arsiran Abu-abu Halus pada Header)', value: 'classic' }
                    ]"
                    helpText="Mode Ink-Saver dirancang khusus untuk efisiensi toner & dot matrix."
                />

                <TextInput 
                    v-model.number="form.styling_config.font_size" 
                    type="number" 
                    step="0.1" 
                    min="5.0" 
                    max="12.0" 
                    label="Ukuran Font Isi Tabel (pt)" 
                    placeholder="6.8" 
                    helpText="Standar optimal ERP: 6.8 pt (padat data tanpa terpotong)."
                />
            </div>
        </div>

        <!-- 2. KETEBALAN & WARNA GARIS TABEL (HAIRLINE BORDER) -->
        <div class="p-4 bg-slate-50 dark:bg-slate-800/40 rounded-md border border-slate-200 dark:border-slate-700 space-y-4">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 font-bold text-xs">
                <Sliders :size="15" class="text-sky-600 dark:text-sky-400" />
                <span class="uppercase tracking-wider">Garis Pembatas Tabel (*Hairline Border*)</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <TextInput 
                    v-model.number="form.styling_config.border_width" 
                    type="number" 
                    step="0.01" 
                    min="0.01" 
                    max="1.0" 
                    label="Ketebalan Garis Border (pt)" 
                    placeholder="0.08" 
                    helpText="Batas tipis tajam presisi (*hairline*): 0.08 pt."
                />

                <TextInput 
                    v-model="form.styling_config.border_color" 
                    label="Kode Hex Warna Garis Border" 
                    placeholder="#333333" 
                    helpText="Default: #333333 (Abu-abu arang netral)."
                />
            </div>
        </div>
    </div>
</template>
