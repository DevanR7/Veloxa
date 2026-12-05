<script setup>
import { ref, watch, useId } from 'vue';
import DatePicker from 'primevue/datepicker';
import { AlertCircle, ChevronLeft, ChevronRight } from 'lucide-vue-next';

const model = defineModel();

const props = defineProps({
    label: { type: String, default: null },
    placeholder: { type: String, default: 'Pilih periode bulan...' },
    errorMessage: { type: String, default: null },
    required: { type: Boolean, default: false },
    withStepper: { type: Boolean, default: false },
    showButtonBar: { type: Boolean, default: true },
    dateFormat: { type: String, default: 'yy-mm' },
});

const autoId = useId();

const parseToDate = (val) => {
    if (!val) return null;
    if (val instanceof Date) return val;
    if (typeof val === 'string' && val.includes('-')) {
        const parts = val.split('-');
        if (parts.length >= 2) {
            const year = parseInt(parts[0], 10);
            const month = parseInt(parts[1], 10) - 1;
            if (!isNaN(year) && !isNaN(month)) {
                return new Date(year, month, 1);
            }
        }
    }
    return null;
};

const formatToYearMonth = (val) => {
    if (!val) return '';
    if (val instanceof Date && !isNaN(val.getTime())) {
        const y = val.getFullYear();
        const m = String(val.getMonth() + 1).padStart(2, '0');
        return `${y}-${m}`;
    }
    if (typeof val === 'string') return val;
    return '';
};

const internalDate = ref(parseToDate(model.value));

watch(() => model.value, (newVal) => {
    const parsed = parseToDate(newVal);
    if (!internalDate.value || (parsed && internalDate.value.getTime() !== parsed.getTime())) {
        internalDate.value = parsed;
    }
});

watch(internalDate, (newDate) => {
    const formatted = formatToYearMonth(newDate);
    if (model.value !== formatted) {
        model.value = formatted;
    }
});

const stepMonth = (offset) => {
    const curr = internalDate.value || new Date();
    const nextDate = new Date(curr.getFullYear(), curr.getMonth() + offset, 1);
    internalDate.value = nextDate;
};
</script>

<template>
    <div class="flex flex-col gap-1.5 w-full text-left" :class="$attrs.class">
        <label 
            v-if="label" 
            :for="$attrs.id || autoId" 
            :class="[
                'text-sm font-medium transition-colors duration-200',
                errorMessage ? 'text-red-500 dark:text-red-400' : 'text-gray-700 dark:text-gray-300'
            ]"
        >
            {{ label }} <span v-if="required" class="text-red-500">*</span>
        </label>
        
        <!-- Mode With Stepper: Navigasi cepat Bulan Sebelumnya / Bulan Berikutnya -->
        <div 
            v-if="withStepper" 
            class="flex items-center bg-white dark:bg-gray-800 p-0.5 rounded-md border border-gray-200 dark:border-gray-700 shadow-2xs"
            :class="errorMessage ? '!border-red-500 dark:!border-red-400' : ''"
        >
            <button 
                type="button" 
                @click="stepMonth(-1)" 
                class="p-1.5 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 rounded transition-colors shrink-0"
                title="Bulan Sebelumnya"
            >
                <ChevronLeft :size="16" />
            </button>

            <DatePicker 
                v-model="internalDate" 
                :id="$attrs.id || autoId" 
                view="month" 
                :dateFormat="dateFormat" 
                :placeholder="placeholder" 
                :showIcon="true" 
                iconDisplay="input" 
                :showButtonBar="showButtonBar" 
                appendTo="body" 
                panelClass="!w-[280px] !min-w-[280px] !max-w-[280px]" 
                class="w-full !border-0 !bg-transparent !shadow-none font-medium text-xs" 
                inputClass="!border-0 !bg-transparent !shadow-none !py-1 !px-2 text-xs font-semibold text-slate-800 dark:text-slate-200 focus:!ring-0"
                v-bind="{ ...$attrs, class: undefined }" 
            />

            <button 
                type="button" 
                @click="stepMonth(1)" 
                class="p-1.5 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 rounded transition-colors shrink-0"
                title="Bulan Berikutnya"
            >
                <ChevronRight :size="16" />
            </button>
        </div>

        <!-- Mode Standar Input Period Picker -->
        <DatePicker 
            v-else
            v-model="internalDate" 
            :id="$attrs.id || autoId" 
            view="month" 
            :dateFormat="dateFormat" 
            :placeholder="placeholder" 
            :invalid="!!errorMessage" 
            :showIcon="true" 
            iconDisplay="input" 
            :showButtonBar="showButtonBar" 
            appendTo="body" 
            panelClass="!w-[280px] !min-w-[280px] !max-w-[280px]" 
            class="w-full" 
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
