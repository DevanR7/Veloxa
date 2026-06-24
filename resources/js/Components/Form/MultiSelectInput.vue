<script setup>
import { useId } from 'vue';
import MultiSelect from 'primevue/multiselect';
import { AlertCircle } from 'lucide-vue-next';

const model = defineModel();

defineProps({
    label: { type: String, default: null },
    options: { type: Array, required: true },
    optionLabel: { type: String, default: 'label' },
    optionValue: { type: String, default: 'value' },
    placeholder: { type: String, default: 'Pilih beberapa opsi...' },
    errorMessage: { type: String, default: null },
    required: { type: Boolean, default: false },
    filter: { type: Boolean, default: true }, // Otomatis ada kotak pencarian
    maxSelectedLabels: { type: Number, default: 3 }, // Batas tampilan label sebelum diringkas
});

const autoId = useId();
</script>

<template>
    <div class="flex flex-col gap-1.5 w-full text-left" :class="$attrs.class">
        <label v-if="label" :for="$attrs.id || autoId" class="text-sm font-medium text-gray-700 dark:text-gray-300">
            {{ label }} <span v-if="required" class="text-red-500">*</span>
        </label>

        <MultiSelect
            v-model="model"
            :id="$attrs.id || autoId"
            :options="options"
            :optionLabel="optionLabel"
            :optionValue="optionValue"
            :placeholder="placeholder"
            :filter="filter"
            :maxSelectedLabels="maxSelectedLabels"
            :invalid="!!errorMessage"
            fluid
            v-bind="{ ...$attrs, class: undefined }"
        />

        <small v-if="errorMessage" class="text-red-500 flex items-center gap-1 mt-0.5">
            <AlertCircle :size="14" class="shrink-0" /> {{ errorMessage }}
        </small>
    </div>
</template>

<script>
export default { inheritAttrs: false };
</script>
