<script setup>
defineProps({
    title: { type: String, default: null },
    icon: { type: [String, Object, Function], default: null } // Mendukung Lucide
});
</script>

<template>
    <div class="p-6 border-b border-gray-100 dark:border-gray-800 last:border-0">
        <!-- Render named title slot if provided (supports custom headers / action buttons) -->
        <div v-if="$slots.title" class="mb-5 pb-3 border-b border-gray-100 dark:border-gray-800">
            <slot name="title" />
        </div>
        <!-- Otherwise fallback to title/icon props -->
        <div v-else-if="title || icon" class="flex items-center gap-2 mb-5">
            <component v-if="icon && (typeof icon === 'object' || typeof icon === 'function')" :is="icon" :size="20" class="text-gray-400 dark:text-gray-500" />
            <h3 class="font-semibold text-gray-700 dark:text-gray-300">{{ title }}</h3>
        </div>
        <div><slot /></div>
    </div>
</template>
