<script setup>
import { useId, ref } from 'vue';
import Select from 'primevue/select';
import { AlertCircle } from 'lucide-vue-next';

const model = defineModel();

defineProps({
    label: { type: String, default: null },
    options: { type: Array, required: true }, // Data array untuk dropdown
    optionLabel: { type: String, default: 'label' }, // Field yang ditampilkan
    optionValue: { type: String, default: 'value' }, // Field yang disimpan ke DB
    placeholder: { type: String, default: 'Pilih opsi...' },
    errorMessage: { type: String, default: null },
    required: { type: Boolean, default: false },
    filter: { type: Boolean, default: true }, // Fitur pencarian/search otomatis aktif
    showClear: { type: Boolean, default: true }, // Menampilkan tombol silang untuk mengosongkan pilihan
});

const autoId = useId();
const wrapperRef = ref(null);

const onBeforeShow = () => {
    if (wrapperRef.value) {
        // Kalkulasi lebar asli dari kotak input saat ini
        const width = wrapperRef.value.offsetWidth;
        // Terapkan sebagai variabel CSS global sesaat sebelum dropdown terbuka
        document.documentElement.style.setProperty('--dynamic-select-width', `${width}px`);
    }
};
</script>

<template>
    <div class="flex flex-col gap-1.5 w-full text-left" ref="wrapperRef" :class="$attrs.class">
        <label v-if="label" :for="$attrs.id || autoId" 
            :class="[
                'text-sm font-medium transition-colors duration-200',
                errorMessage ? 'text-red-500 dark:text-red-400' : 'text-gray-700 dark:text-gray-300'
            ]"
        >
            {{ label }} <span v-if="required" class="text-red-500">*</span>
        </label>

        <Select
            v-model="model"
            :id="$attrs.id || autoId"
            :options="options"
            :optionLabel="optionLabel"
            :optionValue="optionValue"
            :placeholder="placeholder"
            :filter="filter"
            :showClear="showClear"
            :invalid="!!errorMessage"
            fluid
            appendTo="body"
            panelClass="mobile-safe-select-panel text-sm whitespace-normal break-words"
            @before-show="onBeforeShow"
            v-bind="{ ...$attrs, class: undefined }"
            :class="errorMessage ? '!border-red-500 focus:!ring-red-500 dark:!border-red-400' : ''"
        >
            <!-- Forward all slots to PrimeVue Select -->
            <template v-for="(_, name) in $slots" #[name]="slotData">
                <slot :name="name" v-bind="slotData || {}" />
            </template>
            <!-- Fallback option slot if none is provided -->
            <template v-if="!$slots.option" #option="slotProps">
                <div class="w-full text-sm leading-snug whitespace-normal break-words pr-2">
                    {{ slotProps.option[optionLabel] }}
                </div>
            </template>
        </Select>

        <small v-if="errorMessage" class="text-red-500 flex items-center gap-1 mt-0.5 font-medium">
            <AlertCircle :size="14" class="shrink-0" /> {{ errorMessage }}
        </small>
    </div>
</template>

<style>
/* CSS TANPA SCOPED: Memaksa elemen internal PrimeVue agar mau turun ke baris baru (word-wrap) */
.mobile-safe-select-panel {
    width: var(--dynamic-select-width) !important;
    max-width: 95vw !important; /* Keamanan ganda untuk HP */
    overflow-x: hidden !important;
}

/* Membasmi white-space: nowrap bawaan PrimeVue */
.mobile-safe-select-panel .p-select-option {
    white-space: normal !important;
    word-break: break-word !important;
    padding-top: 10px !important;
    padding-bottom: 10px !important;
    align-items: flex-start !important; /* Agar teks panjang sejajar di atas */
}
</style>

<script>
export default { inheritAttrs: false };
</script>
