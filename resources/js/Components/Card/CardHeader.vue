<script setup>
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: null },
    icon: { type: [String, Object, Function], default: null }
});
</script>

<template>
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between p-6 border-b border-gray-200 dark:border-gray-800 gap-4 bg-gray-50/50 dark:bg-gray-900/50">
        <div>
            <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <component v-if="icon && (typeof icon === 'object' || typeof icon === 'function')" :is="icon" :size="20" class="text-gray-400 dark:text-gray-500 shrink-0" />
                <slot name="icon"></slot> 
                {{ title }}
            </h2>
            <p v-if="description" class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                {{ description }}
            </p>
        </div>

        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
            <slot name="actions" />
        </div>
    </div>
</template>
