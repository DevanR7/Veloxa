<script setup>
import Timeline from 'primevue/timeline';

defineProps({ 
    events: { 
        type: Array, 
        required: true 
    },
    compact: {
        type: Boolean,
        default: false
    }
});
</script>

<template>
    <div class="px-1">
        <Timeline 
            :value="events" 
            align="left" 
            :pt="{ 
                eventOpposite: { class: 'hidden' }, 
                eventContent: { class: compact ? '!pl-3' : '!pl-4' } 
            }"
        >
            <template #marker="slotProps">
                <span 
                    class="flex items-center justify-center rounded-full z-10 shadow-xs text-white ring-2 ring-white dark:ring-gray-950 transition-all shrink-0" 
                    :class="[
                        slotProps.item.color || 'bg-primary-600',
                        compact ? 'w-6 h-6' : 'w-8 h-8 sm:ring-4'
                    ]"
                >
                    <component 
                        v-if="slotProps.item.icon && (typeof slotProps.item.icon === 'object' || typeof slotProps.item.icon === 'function')" 
                        :is="slotProps.item.icon" 
                        :size="compact ? 12 : 16" 
                    />
                </span>
            </template>
            <template #content="slotProps">
                <div 
                    class="bg-white dark:bg-zinc-900/50 rounded-lg shadow-2xs border border-gray-100 dark:border-zinc-800 hover:border-primary-200 dark:hover:border-primary-900 transition-colors"
                    :class="compact ? 'mb-3 p-3' : 'mb-8 p-4'"
                >
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <h4 
                            class="font-bold text-gray-800 dark:text-gray-100 leading-tight"
                            :class="compact ? 'text-xs sm:text-sm' : 'text-sm sm:text-base'"
                        >
                            {{ slotProps.item.title }}
                        </h4>
                        <span 
                            class="font-mono text-gray-400 bg-gray-50 dark:bg-gray-800 rounded border border-gray-100 dark:border-gray-700 shrink-0"
                            :class="compact ? 'text-[9px] px-1.5 py-0.5' : 'text-[10px] font-bold px-2 py-1'"
                        >
                            {{ slotProps.item.date }}
                        </span>
                    </div>
                    <p 
                        class="text-gray-500 dark:text-gray-400 leading-relaxed"
                        :class="compact ? 'text-xs leading-snug' : 'text-xs sm:text-sm'"
                    >
                        {{ slotProps.item.description }}
                    </p>
                </div>
            </template>
        </Timeline>
    </div>
</template>
<style scoped> :deep(.p-timeline-event-connector) { @apply !bg-gray-200 dark:!bg-gray-800 !w-[2px]; } </style>

