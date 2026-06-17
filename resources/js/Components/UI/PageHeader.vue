<script setup>
defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: null }
});
</script>

<template>
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ title }}</h1>
            <p v-if="subtitle" class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ subtitle }}</p>
        </div>

        <div v-if="$slots.default" class="flex items-center gap-2 shrink-0 mt-4 md:mt-0 w-full md:w-auto justify-end">
            <slot />
        </div>
        
    </div>
</template>
