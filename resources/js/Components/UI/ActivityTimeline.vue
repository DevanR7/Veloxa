<script setup>
import Timeline from 'primevue/timeline';
defineProps({ events: { type: Array, required: true } });
</script>

<template>
    <div class="px-1">
        <Timeline :value="events" align="left" :pt="{ eventOpposite: { class: 'hidden' }, eventContent: { class: '!pl-4' } }">
            <template #marker="slotProps">
                <span class="flex items-center justify-center w-8 h-8 rounded-full z-10 shadow-sm text-white ring-4 ring-white dark:ring-gray-950" :class="slotProps.item.color || 'bg-primary-600'">
                    <component v-if="slotProps.item.icon && (typeof slotProps.item.icon === 'object' || typeof slotProps.item.icon === 'function')" :is="slotProps.item.icon" :size="16" />
                </span>
            </template>
            <template #content="slotProps">
                <div class="mb-8 bg-white dark:bg-zinc-900/50 p-4 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 hover:border-primary-200 dark:hover:border-primary-900 transition-colors">
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="font-bold text-gray-800 dark:text-gray-100 text-sm sm:text-base">{{ slotProps.item.title }}</h4>
                        <span class="text-[10px] font-bold text-gray-400 bg-gray-50 dark:bg-gray-800 px-2 py-1 rounded border border-gray-100 dark:border-gray-700">{{ slotProps.item.date }}</span>
                    </div>
                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 leading-relaxed">{{ slotProps.item.description }}</p>
                </div>
            </template>
        </Timeline>
    </div>
</template>
<style scoped> :deep(.p-timeline-event-connector) { @apply !bg-gray-200 dark:!bg-gray-800 !w-[2px]; } </style>

