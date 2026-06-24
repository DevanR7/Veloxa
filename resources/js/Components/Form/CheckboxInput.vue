<script setup>
import { useId, useAttrs, computed } from 'vue';
import Checkbox from 'primevue/checkbox';
import { AlertCircle } from 'lucide-vue-next';

const model = defineModel();
defineProps({
    label: { type: String, required: true },
    labelClass: { type: String, default: 'text-sm' },
    errorMessage: { type: String, default: null },
    binary: { type: Boolean, default: true },
});
const autoId = useId();
const attrs = useAttrs();

const checkboxAttrs = computed(() => {
    const { class: className, style, ...rest } = attrs;
    return rest;
});
</script>
<template>
    <div class="flex flex-col gap-1 w-full text-left" :class="$attrs.class" :style="$attrs.style">
        <div class="flex items-center gap-2">
            <Checkbox v-model="model" :inputId="$attrs.id || autoId" :invalid="!!errorMessage" :binary="binary" v-bind="checkboxAttrs" />
            <label :for="$attrs.id || autoId" class="font-medium text-gray-700 dark:text-gray-300 cursor-pointer select-none" :class="labelClass">{{ label }}</label>
        </div>
        <small v-if="errorMessage" class="text-red-500 flex items-center gap-1 mt-0.5">
            <AlertCircle :size="14" class="shrink-0" /> {{ errorMessage }}
        </small>
    </div>
</template>
<script> export default { inheritAttrs: false }; </script>
