<script setup>
import { useId } from 'vue';
import Checkbox from 'primevue/checkbox';

const model = defineModel();

defineProps({
    label: { type: String, required: true }, // Label ditaruh di sebelah kanan kotak
    errorMessage: { type: String, default: null },
    binary: { type: Boolean, default: true }, // Default true agar langsung me-return nilai Boolean
});

const autoId = useId();
</script>

<template>
    <div class="flex flex-col gap-1 w-full text-left">
        <div class="flex items-center gap-2">
            <Checkbox
                v-model="model"
                :inputId="$attrs.id || autoId"
                :invalid="!!errorMessage"
                :binary="binary"
                v-bind="$attrs"
            />
            <label :for="$attrs.id || autoId" class="text-sm font-medium text-gray-700 dark:text-gray-300 cursor-pointer select-none">
                {{ label }}
            </label>
        </div>
        
        <small v-if="errorMessage" class="text-red-500 flex items-center gap-1 mt-0.5">
            <i class="material-symbols-rounded text-[14px] leading-none">error</i> {{ errorMessage }}
        </small>
    </div>
</template>

<script>
export default { inheritAttrs: false };
</script>