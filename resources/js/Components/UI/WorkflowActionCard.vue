<script setup>
import { computed } from 'vue';
import { FileText, Clock, CheckCircle2, ShieldCheck, AlertCircle, XCircle } from 'lucide-vue-next';

const props = defineProps({
    title: {
        type: String,
        default: ''
    },
    description: {
        type: String,
        default: ''
    },
    variant: {
        type: String,
        default: 'slate' // slate|draft, amber|pending|warning, sky|approved|info, emerald|posted|success, rose|cancelled|danger, indigo
    },
    icon: {
        type: [Object, Function],
        default: null
    }
});

const variantClasses = computed(() => {
    switch (props.variant) {
        case 'amber':
        case 'warning':
        case 'pending':
        case 'pending_approval':
            return {
                box: 'bg-amber-100 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400',
                border: 'border-slate-200 dark:border-slate-800'
            };
        case 'sky':
        case 'info':
        case 'approved':
            return {
                box: 'bg-sky-100 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400',
                border: 'border-slate-200 dark:border-slate-800'
            };
        case 'emerald':
        case 'success':
        case 'posted':
            return {
                box: 'bg-emerald-100 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400',
                border: 'border-slate-200 dark:border-slate-800'
            };
        case 'rose':
        case 'danger':
        case 'cancelled':
            return {
                box: 'bg-rose-100 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400',
                border: 'border-rose-200 dark:border-rose-900/60'
            };
        case 'indigo':
            return {
                box: 'bg-indigo-100 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400',
                border: 'border-slate-200 dark:border-slate-800'
            };
        case 'slate':
        case 'draft':
        default:
            return {
                box: 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300',
                border: 'border-slate-200 dark:border-slate-800'
            };
    }
});
</script>

<template>
    <div 
        class="mb-6 bg-white dark:bg-slate-900 border p-4 rounded-xl shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4 transition-all duration-200"
        :class="variantClasses.border"
    >
        <div class="flex items-start sm:items-center gap-3 flex-1 min-w-0">
            <div class="p-2.5 rounded-lg shrink-0 flex items-center justify-center" :class="variantClasses.box">
                <slot name="icon">
                    <component :is="icon || FileText" :size="20" />
                </slot>
            </div>

            <div class="flex-1 min-w-0">
                <h4 v-if="title" class="font-bold text-slate-900 dark:text-white text-sm">
                    {{ title }}
                </h4>
                <p v-if="description" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 leading-relaxed">
                    {{ description }}
                </p>
                <slot />
            </div>
        </div>

        <div v-if="$slots.actions" class="w-full md:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0 pt-3 md:pt-0 border-t md:border-t-0 border-slate-100 dark:border-slate-800/60">
            <slot name="actions" />
        </div>
    </div>
</template>
