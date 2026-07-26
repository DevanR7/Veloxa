<script setup>
import { computed, ref, onMounted, onUnmounted, nextTick } from 'vue';

const props = defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: null },
    option: { type: Object, required: true },
    height: { type: String, default: '400px' },
    showDataZoom: { type: Boolean, default: false },
});

defineEmits(['chart-click']);

const chartRef = ref(null);

const resetChart = () => {
    if (chartRef.value) {
        chartRef.value.dispatchAction({ type: 'restore' });
    }
};

defineExpose({ resetChart });

// -------------------------------------------------------
// Reactive dark mode: watch the 'dark' class on <html>
// -------------------------------------------------------
const isDark = ref(document.documentElement.classList.contains('dark'));
const isExporting = ref(false);

let observer = null;
onMounted(() => {
    observer = new MutationObserver(() => {
        isDark.value = document.documentElement.classList.contains('dark');
    });
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
});
onUnmounted(() => observer?.disconnect());

// -------------------------------------------------------
// Helper: ensure grid.top is tall enough for toolbox icons
// A minimum of 15% ensures toolbox (≈22px) + title row doesn't overlap the grid.
// -------------------------------------------------------
const adjustGridTop = (g) => {
    const currentTop = g.top;
    if (currentTop === undefined || currentTop === null) {
        return { ...g, top: 45 };
    }
    if (typeof currentTop === 'string' && currentTop.endsWith('%')) {
        const val = parseFloat(currentTop);
        if (!isNaN(val) && val < 15) return { ...g, top: '15%' };
        return g;
    }
    const val = parseFloat(currentTop);
    if (!isNaN(val) && val < 45) return { ...g, top: 45 };
    return g;
};

const adjustTempGrid = (g) => {
    const currentTop = g.top;
    if (typeof currentTop === 'string' && currentTop.endsWith('%')) {
        const val = parseFloat(currentTop);
        return { ...g, top: `${Math.max(val, 20)}%` };
    } else if (typeof currentTop === 'number') {
        return { ...g, top: Math.max(currentTop, 80) };
    } else if (typeof currentTop === 'string') {
        const val = parseFloat(currentTop);
        if (!isNaN(val)) {
            return { ...g, top: Math.max(val, 80) };
        }
    }
    return { ...g, top: '20%' };
};

// -------------------------------------------------------
// Merge user option with toolbox + dataZoom injections
// -------------------------------------------------------
const mergedOption = computed(() => {
    const base = { ...props.option };

    // Ensure tooltips are confined within chart area so they don't get clipped
    base.tooltip = {
        confine: true,
        ...(props.option?.tooltip || {})
    };

    // Inject temporary title if exporting, otherwise use user's title
    const userTitle = props.option.title;
    base.title = isExporting.value ? {
        show: true,
        text: props.title,
        subtext: props.subtitle || '',
        left: 'left',
        top: 10,
        textStyle: {
            color: isDark.value ? '#94a3b8' : '#64748b',
            fontFamily: 'sans-serif',
            fontSize: 14,
            fontWeight: 'bold'
        },
        subtextStyle: {
            color: isDark.value ? '#71717a' : '#94a3b8',
            fontFamily: 'sans-serif',
            fontSize: 11
        }
    } : (userTitle || { show: false });

    // Ensure cartesian charts have a safe default grid if not specified
    if (!base.grid && !(base.series || []).some(s => s.type === 'pie' || s.type === 'radar' || s.type === 'gauge' || s.type === 'funnel')) {
        base.grid = { top: 45, containLabel: true, left: '3%', right: '4%', bottom: '3%' };
    }

    // ── DataZoom ─────────────────────────────────────────
    if (props.showDataZoom) {
        base.dataZoom = [
            { 
                type: 'slider', 
                show: true, 
                start: 0, 
                end: 100, 
                height: 24, 
                bottom: 12,
                left: '8%',
                right: '8%',
                fillerColor: isDark.value ? 'rgba(59, 130, 246, 0.2)' : 'rgba(59, 130, 246, 0.15)',
                borderColor: 'transparent',
                backgroundColor: isDark.value ? 'rgba(255, 255, 255, 0.05)' : 'rgba(0, 0, 0, 0.02)',
                handleStyle: { color: isDark.value ? '#94a3b8' : '#cbd5e1' },
                textStyle: { color: isDark.value ? '#64748b' : '#94a3b8', fontSize: 10 },
                labelFormatter: function (value, valueStr) { return valueStr; }
            },
            { type: 'inside' },
            ...(Array.isArray(props.option.dataZoom) ? props.option.dataZoom : []),
        ];
        
        // Ensure grid has enough bottom padding for the zoom bar
        if (base.grid) {
            if (Array.isArray(base.grid)) {
                base.grid = base.grid.map(g => ({ ...g, bottom: g.bottom ?? '15%' }));
            } else {
                base.grid = { ...base.grid, bottom: base.grid.bottom ?? '15%' };
            }
        }
    }

    return base;
});
</script>

<template>
    <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 flex flex-col w-full overflow-hidden">
        <!-- Card Header (HTML layer — always visible) -->
        <div class="flex items-start justify-between px-5 pt-4 pb-3 border-b border-gray-100 dark:border-zinc-800 shrink-0">
            <div>
                <h3 class="font-bold text-gray-800 dark:text-gray-100 flex items-center gap-2 text-sm leading-tight">
                    <span class="w-1.5 h-4 bg-primary-600 rounded-full shrink-0"></span>
                    {{ title }}
                </h3>
                <p v-if="subtitle" class="text-[11px] text-gray-400 dark:text-zinc-500 mt-0.5 ml-3.5">{{ subtitle }}</p>
            </div>
            <slot name="header-actions" />
        </div>

        <div :style="{ height: height }" class="relative w-full p-2">
            <v-chart
                ref="chartRef"
                class="w-full h-full"
                :option="mergedOption"
                :theme="isDark ? 'dark' : undefined"
                autoresize
                @click="$emit('chart-click', $event)"
            />
        </div>
        
        <!-- Helper Label untuk DataZoom -->
        <div v-if="showDataZoom" class="px-5 pb-3 pt-1 text-center border-t border-gray-50 dark:border-zinc-800/50 mt-1">
            <p class="text-[10px] text-gray-400 dark:text-zinc-500 flex items-center justify-center gap-1.5">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><line x1="11" y1="8" x2="11" y2="14"></line><line x1="8" y1="11" x2="14" y2="11"></line></svg>
                <span>Geser bar di atas atau gunakan scroll mouse (di dalam grafik) untuk mengatur jangkauan waktu (Zoom In/Out).</span>
            </p>
        </div>
    </div>
</template>

