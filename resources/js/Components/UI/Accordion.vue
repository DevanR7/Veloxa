<script setup>
import { ref, computed } from 'vue';
import { ChevronDown } from 'lucide-vue-next';
import Collapsible from '@/Components/UI/Collapsible.vue';

const props = defineProps({
    modelValue: {
        type: Boolean,
        default: undefined
    },
    defaultOpen: {
        type: Boolean,
        default: false
    },
    title: {
        type: String,
        default: ''
    },
    subtitle: {
        type: String,
        default: ''
    },
    badge: {
        type: String,
        default: ''
    },
    badgeClass: {
        type: String,
        default: 'bg-primary-50 text-primary-700 border-primary-200 dark:bg-primary-950/40 dark:text-primary-300 dark:border-primary-800/60'
    },
    icon: {
        type: [Object, Function],
        default: null
    },
    border: {
        type: Boolean,
        default: true
    },
    headerClass: {
        type: String,
        default: ''
    },
    bodyClass: {
        type: String,
        default: ''
    }
});

const emit = defineEmits(['update:modelValue', 'toggle']);

const internalOpen = ref(props.defaultOpen);

const isOpen = computed({
    get() {
        return props.modelValue !== undefined ? props.modelValue : internalOpen.value;
    },
    set(val) {
        if (props.modelValue !== undefined) {
            emit('update:modelValue', val);
        } else {
            internalOpen.value = val;
        }
        emit('toggle', val);
    }
});

const toggle = () => {
    isOpen.value = !isOpen.value;
};
</script>

<template>
    <div 
        class="rounded-lg bg-white dark:bg-gray-900 transition-colors"
        :class="[
            border ? 'border border-gray-200 dark:border-gray-800 shadow-2xs' : ''
        ]"
    >
        <!-- Header Button -->
        <button
            type="button"
            @click="toggle"
            class="w-full flex items-center justify-between p-3.5 sm:p-4 text-left transition-colors hover:bg-gray-50/80 dark:hover:bg-gray-800/40 focus:outline-none rounded-lg cursor-pointer select-none"
            :class="headerClass"
        >
            <slot name="header" :open="isOpen" :toggle="toggle">
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                    <component v-if="icon" :is="icon" :size="16" class="text-gray-400 dark:text-gray-500 shrink-0" />
                    <div class="flex flex-col min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-bold text-sm text-gray-900 dark:text-white truncate">
                                {{ title }}
                            </span>
                            <span 
                                v-if="badge"
                                class="text-[10px] font-bold px-2 py-0.5 rounded-full border shadow-2xs"
                                :class="badgeClass"
                            >
                                {{ badge }}
                            </span>
                        </div>
                        <p v-if="subtitle" class="text-xs text-gray-500 dark:text-gray-400 truncate mt-0.5">
                            {{ subtitle }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 ml-3">
                    <slot name="actions" :open="isOpen" />
                    <ChevronDown 
                        :size="16" 
                        class="text-gray-400 dark:text-gray-500 transition-transform duration-300"
                        :class="{ 'rotate-180': isOpen }"
                    />
                </div>
            </slot>
        </button>

        <!-- Collapsible Body with Smooth Grid Transition -->
        <Collapsible :open="isOpen">
            <div 
                class="border-t border-gray-100 dark:border-gray-800/80 p-3.5 sm:p-4 text-sm text-gray-600 dark:text-gray-300"
                :class="bodyClass"
            >
                <slot />
            </div>
        </Collapsible>
    </div>
</template>
