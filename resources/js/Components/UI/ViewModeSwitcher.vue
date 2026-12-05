<script setup>
import { computed } from 'vue';

const props = defineProps({
    modelValue: {
        type: [String, Number],
        required: true,
    },
    options: {
        type: Array,
        required: true,
        // Each item: { label: string, value: any, icon?: Component }
    },
    size: {
        type: String,
        default: 'sm', // 'xs', 'sm', 'md'
    }
});

const emit = defineEmits(['update:modelValue', 'change']);

const selectOption = (value) => {
    if (props.modelValue !== value) {
        emit('update:modelValue', value);
        emit('change', value);
    }
};

const sizeClasses = computed(() => {
    switch (props.size) {
        case 'xs':
            return {
                button: 'px-2 py-1 text-[11px] gap-1',
                icon: 12,
            };
        case 'md':
            return {
                button: 'px-4 py-2 text-xs gap-2',
                icon: 16,
            };
        case 'sm':
        default:
            return {
                button: 'px-3 py-1.5 text-xs gap-1.5',
                icon: 14,
            };
    }
});
</script>

<template>
    <div 
        class="inline-flex items-center p-1 bg-slate-100/90 dark:bg-slate-900/60 rounded-lg shadow-inner border border-slate-200/80 dark:border-slate-800 gap-1 select-none"
        role="group"
        aria-label="View Mode Switcher"
    >
        <button
            v-for="option in options"
            :key="String(option.value)"
            type="button"
            @click="selectOption(option.value)"
            class="inline-flex items-center rounded-md font-semibold transition-all duration-150 cursor-pointer select-none focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 whitespace-nowrap"
            :class="[
                sizeClasses.button,
                modelValue === option.value
                    ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-xs ring-1 ring-slate-200/80 dark:ring-slate-700 font-bold'
                    : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-200/60 dark:hover:bg-slate-800/60'
            ]"
            :aria-pressed="modelValue === option.value"
        >
            <component 
                v-if="option.icon" 
                :is="option.icon" 
                :size="sizeClasses.icon" 
                class="shrink-0 transition-colors"
                :class="modelValue === option.value ? 'text-sky-600 dark:text-sky-400' : 'text-slate-400 dark:text-slate-500'"
            />
            <span>{{ option.label }}</span>
        </button>
    </div>
</template>
