<script setup>
defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: null },
    badge: { type: String, default: null },
    badgeVariant: { type: String, default: 'secondary' },
    icon: { type: [String, Object, Function], default: null }
});

const getBadgeClasses = (variant) => {
    const maps = {
        'success': 'bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800',
        'warning': 'bg-amber-50 dark:bg-amber-950/30 text-amber-700 dark:text-amber-400 border-amber-200 dark:border-amber-800',
        'info': 'bg-blue-50 dark:bg-blue-950/30 text-blue-700 dark:text-blue-400 border-blue-200 dark:border-blue-800',
        'danger': 'bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-400 border-rose-200 dark:border-rose-800',
        'secondary': 'bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border-gray-200 dark:border-gray-700'
    };
    return maps[variant] || maps['secondary'];
};
</script>

<template>
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <component v-if="icon && (typeof icon === 'object' || typeof icon === 'function')" :is="icon" :size="24" class="text-gray-700 dark:text-gray-300 shrink-0" />
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ title }}</h1>
                <span v-if="badge" :class="['px-2.5 py-0.5 rounded-full text-xs font-bold border shadow-sm tracking-wide', getBadgeClasses(badgeVariant)]">
                    {{ badge }}
                </span>
            </div>
            <p v-if="subtitle" class="text-sm text-gray-500 dark:text-gray-400 mt-1.5">{{ subtitle }}</p>
        </div>

        <div v-if="$slots.default" class="flex items-center gap-2 shrink-0 mt-4 md:mt-0 w-full md:w-auto justify-end">
            <slot />
        </div>
        
    </div>
</template>
