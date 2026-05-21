<script setup>
import { useId } from 'vue';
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
});

const autoId = useId();
</script>

<template>
    <div class="flex flex-col gap-1.5 w-full text-left">
        <label v-if="label" :for="$attrs.id || autoId" class="text-sm font-medium text-gray-700 dark:text-gray-300">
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
            :invalid="!!errorMessage"
            fluid
            v-bind="$attrs"
        />

        <small v-if="errorMessage" class="text-red-500 flex items-center gap-1 mt-0.5">
            <AlertCircle :size="14" class="shrink-0" /> {{ errorMessage }}
        </small>
    </div>
</template>