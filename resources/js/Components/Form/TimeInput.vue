<script setup>
import { useId, computed } from 'vue';
import DatePicker from 'primevue/datepicker';
import { AlertCircle } from 'lucide-vue-next';

const model = defineModel(); // Expected format: 'HH:mm' or 'HH:mm:ss'

defineProps({
    label: { type: String, default: null },
    placeholder: { type: String, default: 'Pilih waktu...' },
    errorMessage: { type: String, default: null },
    required: { type: Boolean, default: false },
    showIcon: { type: Boolean, default: true }, 
});

const autoId = useId();

// Convert string 'HH:mm' to Date object for PrimeVue DatePicker, and vice-versa
const internalDate = computed({
    get: () => {
        if (!model.value) return null;
        if (model.value instanceof Date) return model.value;
        
        const parts = model.value.split(':');
        if (parts.length < 2) return null;
        
        const [hours, minutes] = parts;
        const date = new Date();
        date.setHours(parseInt(hours, 10));
        date.setMinutes(parseInt(minutes, 10));
        date.setSeconds(0);
        date.setMilliseconds(0);
        return date;
    },
    set: (val) => {
        if (!val) {
            model.value = null;
            return;
        }
        const hours = String(val.getHours()).padStart(2, '0');
        const minutes = String(val.getMinutes()).padStart(2, '0');
        model.value = `${hours}:${minutes}`;
    }
});
</script>

<template>
    <div class="flex flex-col gap-1.5 w-full text-left" :class="$attrs.class">
        <label v-if="label" :for="$attrs.id || autoId" class="text-sm font-medium text-gray-700 dark:text-gray-300">
            {{ label }} <span v-if="required" class="text-red-500">*</span>
        </label>
        
        <DatePicker 
            v-model="internalDate" 
            :id="$attrs.id || autoId" 
            :placeholder="placeholder" 
            :invalid="!!errorMessage" 
            :showIcon="showIcon" 
            iconDisplay="input" 
            timeOnly 
            fluid 
            v-bind="{ ...$attrs, class: undefined }" 
        />
        
        <small v-if="errorMessage" class="text-red-500 flex items-center gap-1 mt-0.5">
            <AlertCircle :size="14" class="shrink-0" /> {{ errorMessage }}
        </small>
    </div>
</template>

<script> export default { inheritAttrs: false }; </script>
