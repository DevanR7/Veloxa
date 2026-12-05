<script setup>
// Import ikon default Lucide untuk tren
import { TrendingUp, TrendingDown } from 'lucide-vue-next';

defineProps({
    title: { type: String, required: true },
    value: { type: [String, Number], required: true },
    // Mendukung Lucide Component
    icon: { type: [Object, Function], required: true },
    color: { type: String, default: 'primary' },
    trendValue: { type: String, default: null },
    trendUp: { type: Boolean, default: true },
    isCurrency: { type: Boolean, default: false }, 
});

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
};
</script>

<template>
    <div class="bg-white dark:bg-gray-900 p-5 rounded-md shadow-2xs border border-gray-150 dark:border-gray-800 flex flex-col relative overflow-hidden group">
        <!-- Large background icon -->
        <div class="absolute -right-6 -bottom-6 opacity-[0.03] dark:opacity-[0.05] group-hover:scale-110 transition-transform duration-500" :class="`text-${color}-500`">
            <component :is="icon" :size="120" :stroke-width="1.5" />
        </div>

        <div class="flex items-start justify-between mb-4">
            <div class="w-11 h-11 rounded-md flex items-center justify-center transition-colors shrink-0" 
                :class="[
                    color === 'primary' ? 'bg-primary-50 text-primary-600 dark:bg-primary-900/30 dark:text-primary-400' : '',
                    color === 'blue' ? 'bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400' : '',
                    color === 'green' ? 'bg-green-50 text-green-600 dark:bg-green-900/30 dark:text-green-400' : '',
                    color === 'red' ? 'bg-red-50 text-red-600 dark:bg-red-900/30 dark:text-red-400' : '',
                    color === 'orange' ? 'bg-orange-50 text-orange-600 dark:bg-orange-900/30 dark:text-orange-400' : '',
                    color === 'purple' ? 'bg-purple-50 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400' : '',
                ]">
                <component :is="icon" :size="22" :stroke-width="2" />
            </div>

            <div v-if="trendValue" class="flex items-center px-2 py-1 rounded-md text-[11px] font-bold font-mono"
                :class="trendUp ? 'bg-green-50 text-green-600 dark:bg-green-900/30 dark:text-green-400' : 'bg-red-50 text-red-600 dark:bg-red-900/30 dark:text-red-400'">
                <TrendingUp v-if="trendUp" :size="14" class="mr-1" />
                <TrendingDown v-else :size="14" class="mr-1" />
                {{ trendValue }}
            </div>
        </div>

        <div>
            <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">{{ title }}</p>
            <h3 class="text-2xl font-bold font-mono text-gray-900 dark:text-white tracking-tight">
                {{ isCurrency ? formatCurrency(value) : value }}
            </h3>
        </div>
    </div>
</template>

