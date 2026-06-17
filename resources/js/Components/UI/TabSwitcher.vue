<script setup>
import { computed } from 'vue';

const props = defineProps({
    modelValue: {
        type: [String, Number, Boolean],
        required: true
    },
    options: {
        type: Array,
        required: true,
        // Array of objects: [{ label: 'Active', value: 'active', icon: Component }]
    }
});

const emit = defineEmits(['update:modelValue']);

const selectOption = (value) => {
    emit('update:modelValue', value);
};
</script>

<template>
    <div class="inline-flex items-center p-1 bg-gray-100 dark:bg-gray-900/50 rounded-lg shadow-inner w-full sm:w-fit overflow-x-auto hide-scrollbar border border-gray-200 dark:border-gray-800">
        <button
            v-for="option in options"
            :key="String(option.value)"
            @click="selectOption(option.value)"
            type="button"
            class="flex items-center gap-2 px-4 py-1.5 text-sm font-semibold rounded-md transition-all duration-200 outline-none focus-visible:ring-2 focus-visible:ring-primary-500 whitespace-nowrap shrink-0"
            :class="[
                modelValue === option.value
                    ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-white shadow-sm ring-1 ring-gray-200 dark:ring-gray-700'
                    : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'
            ]"
        >
            <component v-if="option.icon" :is="option.icon" :size="16" />
            {{ option.label }}
        </button>
    </div>
</template>
