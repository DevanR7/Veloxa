<script setup>
import { computed, ref, onMounted, onUnmounted, nextTick } from 'vue';

const props = defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: null },
    option: { type: Object, required: true },
    height: { type: String, default: '400px' },
    showToolbox: { type: Boolean, default: true },
    showDataZoom: { type: Boolean, default: false },
});

// -------------------------------------------------------
// Reactive dark mode: watch the 'dark' class on <html>
// -------------------------------------------------------
const isDark = ref(document.documentElement.classList.contains('dark'));
const chartRef = ref(null);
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

    // ── Toolbox ──────────────────────────────────────────
    if (props.showToolbox) {
        const userToolbox = props.option.toolbox || {};
        base.toolbox = {
            ...userToolbox,
            right: 8,
            top: 0,
            feature: {
                ...(userToolbox.feature || {}),
                dataView: {
                    show: true,
                    readOnly: false,
                    title: 'Lihat Data',
                    lang: ['Data View', 'Tutup', 'Refresh'],
                    buttonColor: '#475569',
                    textColor: isDark.value ? '#e2e8f0' : '#1e293b',
                    backgroundColor: isDark.value ? '#18181b' : '#ffffff',
                },
                magicType: {
                    show: true,
                    type: ['line', 'bar'],
                    title: { line: 'Grafik Garis', bar: 'Grafik Batang' },
                },
                restore: { show: true, title: 'Reset' },
                mySaveAsImage: {
                    show: true,
                    title: 'Unduh Gambar',
                    icon: 'path://M4.7,22.9L29.3,45.5L54.7,23.4M4.6,43.6L4.6,58L53.8,58L53.8,43.6M29.2,45.1L29.2,0',
                    onclick() {
                        const chartInstance = chartRef.value;
                        if (!chartInstance || isExporting.value) return;

                        // Gunakan reactivity Vue agar judul benar-benar di-render dengan sempurna
                        isExporting.value = true;

                        nextTick(() => {
                            setTimeout(() => {
                                const url = chartInstance.getDataURL({
                                    type: 'png',
                                    pixelRatio: 2,
                                    backgroundColor: isDark.value ? '#18181b' : '#ffffff',
                                    excludeComponents: ['toolbox', 'dataZoom']
                                });

                                // Kembalikan state seperti semula
                                isExporting.value = false;

                                // Lakukan pengunduhan
                                const $a = document.createElement('a');
                                $a.download = (props.title || 'chart') + '.png';
                                $a.target = '_blank';
                                $a.href = url;
                                const evt = new MouseEvent('click', {
                                    view: document.defaultView,
                                    bubbles: true,
                                    cancelable: false
                                });
                                $a.dispatchEvent(evt);
                            }, 250); // Jeda yang cukup untuk memastikan render frame canvas
                        });
                    }
                },
            },
        };

        // Adjust grid.top so toolbox icons never collide with the top grid line
        if (base.grid) {
            const adjustFn = isExporting.value ? adjustTempGrid : adjustGridTop;
            if (Array.isArray(base.grid)) {
                base.grid = base.grid.map(g => adjustFn(g));
            } else {
                base.grid = adjustFn(base.grid);
            }
        } else if (!(base.series || []).some(s => s.type === 'pie' || s.type === 'radar')) {
            // Cartesian chart with no explicit grid — add a safe default
            base.grid = isExporting.value ? { top: 80, containLabel: true } : { top: 45, containLabel: true };
        }
    }

    // ── DataZoom ─────────────────────────────────────────
    if (props.showDataZoom) {
        base.dataZoom = [
            { type: 'slider', show: true, start: 0, end: 100, height: 28, bottom: 8 },
            { type: 'inside' },
            ...(Array.isArray(props.option.dataZoom) ? props.option.dataZoom : []),
        ];
        if (base.grid) {
            if (Array.isArray(base.grid)) {
                base.grid = base.grid.map(g => ({ ...g, bottom: g.bottom ?? '24%' }));
            } else {
                base.grid = { ...base.grid, bottom: base.grid.bottom ?? '24%' };
            }
        }
    }

    return base;
});
</script>

<template>
    <div class="bg-white dark:bg-zinc-900 rounded-2xl shadow-sm border border-gray-100 dark:border-zinc-800 flex flex-col w-full overflow-hidden">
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

        <!-- Chart Canvas -->
        <div :style="{ height: height }" class="relative w-full p-2">
            <v-chart
                ref="chartRef"
                class="w-full h-full"
                :option="mergedOption"
                :theme="isDark ? 'dark' : undefined"
                autoresize
            />
        </div>
    </div>
</template>
