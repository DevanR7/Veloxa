<script setup>
import { useId } from 'vue';
import DatePicker from 'primevue/datepicker';

const model = defineModel();

defineProps({
    label: { type: String, default: null },
    placeholder: { type: String, default: 'Pilih tanggal...' },
    errorMessage: { type: String, default: null },
    required: { type: Boolean, default: false },
    showIcon: { type: Boolean, default: true }, 
    dateFormat: { type: String, default: 'dd/mm/yy' } 
});

const autoId = useId();
</script>

<template>
    <div class="flex flex-col gap-1.5 w-full text-left">
        <label v-if="label" :for="$attrs.id || autoId" class="text-sm font-medium text-gray-700 dark:text-gray-300">
            {{ label }} <span v-if="required" class="text-red-500">*</span>
        </label>

        <DatePicker
            v-model="model"
            :id="$attrs.id || autoId"
            :placeholder="placeholder"
            :invalid="!!errorMessage"
            :showIcon="showIcon"
            iconDisplay="input"
            :dateFormat="dateFormat"
            fluid
            v-bind="$attrs"
        />

        <small v-if="errorMessage" class="text-red-500 flex items-center gap-1 mt-0.5">
            <span class="material-symbols-rounded text-[14px] leading-none">error</span> {{ errorMessage }}
        </small>
    </div>
</template>

<script>
export default { inheritAttrs: false };
</script>