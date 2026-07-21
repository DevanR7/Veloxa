<script setup>
import { useId } from 'vue';
import DatePicker from 'primevue/datepicker';
import { AlertCircle } from 'lucide-vue-next';

const model = defineModel();
defineProps({
    label: { type: String, default: null },
    placeholder: { type: String, default: 'Pilih tanggal...' },
    errorMessage: { type: String, default: null },
    required: { type: Boolean, default: false },
    showIcon: { type: Boolean, default: true }, 
    dateFormat: { type: String, default: 'dd/mm/yy' },
    showButtonBar: { type: Boolean, default: true },
    showTime: { type: Boolean, default: false },
    hourFormat: { type: String, default: '24' }
});
const autoId = useId();
</script>

<template>
    <div class="flex flex-col gap-1.5 w-full text-left" :class="$attrs.class">
        <label v-if="label" :for="$attrs.id || autoId" 
            :class="[
                'text-sm font-medium transition-colors duration-200',
                errorMessage ? 'text-red-500 dark:text-red-400' : 'text-gray-700 dark:text-gray-300'
            ]"
        >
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
            :showTime="showTime"
            :hourFormat="hourFormat"
            :showButtonBar="showButtonBar" 
            appendTo="body" 
            panelClass="!w-[320px] !min-w-[320px] !max-w-[320px]" 
            class="sm:max-w-[16rem] w-full"
            v-bind="{ ...$attrs, class: undefined }" 
            :class="errorMessage ? '!border-red-500 focus:!ring-red-500 dark:!border-red-400' : ''"
        />
        
        <small v-if="errorMessage" class="text-red-500 flex items-center gap-1 mt-0.5 font-medium">
            <AlertCircle :size="14" class="shrink-0" /> {{ errorMessage }}
        </small>
    </div>
</template>

<script> 
export default { inheritAttrs: false }; 
</script>