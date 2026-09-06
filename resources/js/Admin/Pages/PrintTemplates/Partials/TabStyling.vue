<script setup>
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';

defineProps({
    form: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <div class="space-y-5 max-w-3xl">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <SelectInput 
                v-model="form.styling_config.theme" 
                label="Tema Warna Cetak" 
                :options="[
                    { label: 'Ink-Saver (Monokrom Murni, Sangat Hemat Tinta)', value: 'ink_saver' },
                    { label: 'Klasik Lembut (Arsiran Abu-abu Halus pada Header)', value: 'classic' }
                ]"
            />

            <TextInput 
                v-model.number="form.styling_config.font_size" 
                type="number" 
                step="0.1" 
                min="5.0" 
                max="12.0" 
                label="Ukuran Font Tabel (pt)" 
                placeholder="6.8" 
                helpText="Rekomendasi optimal: 6.8 pt"
            />
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <TextInput 
                v-model.number="form.styling_config.border_width" 
                type="number" 
                step="0.01" 
                min="0.01" 
                max="1.0" 
                label="Ketebalan Garis Border Tabel (pt)" 
                placeholder="0.08" 
                helpText="Garis tipis tajam (*hairline*): 0.08 pt"
            />

            <TextInput 
                v-model="form.styling_config.border_color" 
                label="Kode Warna Garis Border" 
                placeholder="#333333" 
            />
        </div>
    </div>
</template>
