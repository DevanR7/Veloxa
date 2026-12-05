<script setup>
import { computed } from 'vue';
import { Layers, Maximize2, Move } from 'lucide-vue-next';

const props = defineProps({
    dimensions: {
        type: Object,
        required: true, // { width: Number, height: Number } in mm
    },
    margins: {
        type: Object,
        default: () => ({ top: 6, bottom: 6, left: 6, right: 6 }),
    },
    orientation: {
        type: String,
        default: 'P',
    },
    paperLabel: {
        type: String,
        default: 'A4',
    },
});

// Compute effective printable area
const printableWidth = computed(() => {
    const w = (props.dimensions.width || 210) - (Number(props.margins.left) || 0) - (Number(props.margins.right) || 0);
    return Math.max(0, Math.round(w * 10) / 10);
});

const printableHeight = computed(() => {
    const h = (props.dimensions.height || 297) - (Number(props.margins.top) || 0) - (Number(props.margins.bottom) || 0);
    return Math.max(0, Math.round(h * 10) / 10);
});

// Calculate aspect ratio for visual sheet box
const aspectRatio = computed(() => {
    const w = props.dimensions.width || 210;
    const h = props.dimensions.height || 297;
    return w / h;
});

// Compute margin percentages relative to paper dimensions for CSS positioning
const marginPct = computed(() => {
    const pw = props.dimensions.width || 210;
    const ph = props.dimensions.height || 297;
    return {
        top: ((Number(props.margins.top) || 0) / ph) * 100,
        bottom: ((Number(props.margins.bottom) || 0) / ph) * 100,
        left: ((Number(props.margins.left) || 0) / pw) * 100,
        right: ((Number(props.margins.right) || 0) / pw) * 100,
    };
});
</script>

<template>
    <div class="bg-slate-50 dark:bg-slate-900/60 p-4 rounded-md border border-slate-200 dark:border-slate-800 space-y-3">
        <!-- Header Info -->
        <div class="flex items-center justify-between text-xs">
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-md bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                    <Maximize2 :size="13" />
                </div>
                <div>
                    <h5 class="font-bold text-slate-800 dark:text-slate-200 text-xs">
                        Simulasi Kanvas Kertas (Fisik)
                    </h5>
                    <p class="text-[10px] text-slate-500 font-mono">
                        {{ dimensions.width }} × {{ dimensions.height }} mm ({{ orientation === 'P' ? 'Portrait' : 'Landscape' }})
                    </p>
                </div>
            </div>

            <div class="text-right">
                <span class="text-[10px] text-slate-400 block">Area Cetak Bersih:</span>
                <span class="font-mono font-bold text-xs text-sky-600 dark:text-sky-400">
                    {{ printableWidth }} × {{ printableHeight }} mm
                </span>
            </div>
        </div>

        <!-- Canvas Container Box with Fixed Visual Height -->
        <div class="w-full h-56 bg-slate-200/60 dark:bg-slate-950/80 rounded-md border border-dashed border-slate-300 dark:border-slate-800 flex items-center justify-center p-3 relative overflow-hidden select-none">
            
            <!-- Scaled Simulated Paper Sheet -->
            <div 
                class="bg-white dark:bg-slate-800 shadow-sm border border-slate-300 dark:border-slate-600 relative transition-all duration-300 flex flex-col justify-between"
                :style="{
                    aspectRatio: String(aspectRatio),
                    maxHeight: '100%',
                    maxWidth: '100%',
                    height: aspectRatio <= 1 ? '100%' : 'auto',
                    width: aspectRatio > 1 ? '90%' : 'auto',
                }"
            >
                <!-- Dimension Labels on Sheet Edges -->
                <div class="absolute -top-4 left-1/2 -translate-x-1/2 text-[9px] font-mono text-slate-500 font-semibold whitespace-nowrap">
                    {{ dimensions.width }} mm
                </div>
                <div class="absolute -left-5 top-1/2 -translate-y-1/2 -rotate-90 text-[9px] font-mono text-slate-500 font-semibold whitespace-nowrap">
                    {{ dimensions.height }} mm
                </div>

                <!-- Margin Inset Area (Printable Zone with Dashed Guide) -->
                <div 
                    class="absolute border border-dashed border-sky-400/80 dark:border-sky-500/80 bg-sky-50/20 dark:bg-sky-950/20 transition-all duration-200 flex flex-col justify-between p-1 overflow-hidden"
                    :style="{
                        top: `${marginPct.top}%`,
                        bottom: `${marginPct.bottom}%`,
                        left: `${marginPct.left}%`,
                        right: `${marginPct.right}%`,
                    }"
                >
                    <!-- Simulated Document Content Skeleton -->
                    <div class="space-y-1 opacity-60">
                        <div class="h-1 bg-slate-300 dark:bg-slate-600 rounded w-1/3"></div>
                        <div class="h-0.5 bg-slate-200 dark:bg-slate-700 rounded w-full"></div>
                    </div>

                    <!-- Center Label -->
                    <div class="text-center py-1">
                        <span class="text-[9px] font-bold tracking-wider text-sky-700/80 dark:text-sky-300/80 uppercase font-mono block">
                            AREA CETAK
                        </span>
                        <span class="text-[8px] font-mono text-slate-400 block">
                            M: T{{ margins.top }} B{{ margins.bottom }} L{{ margins.left }} R{{ margins.right }}mm
                        </span>
                    </div>

                    <!-- Bottom Skeleton Footer -->
                    <div class="flex justify-between items-center opacity-50 pt-1">
                        <div class="h-0.5 bg-slate-200 dark:bg-slate-700 rounded w-1/4"></div>
                        <div class="h-0.5 bg-slate-200 dark:dark:bg-slate-700 rounded w-1/4"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Legend / Footer -->
        <div class="flex items-center justify-between text-[11px] text-slate-500 pt-0.5">
            <span class="flex items-center gap-1">
                <span class="w-2.5 h-2.5 rounded-sm border border-dashed border-sky-500 bg-sky-100/50 dark:bg-sky-900/40"></span>
                Batas Margin Efektif
            </span>
            <span class="font-medium text-slate-700 dark:text-slate-300">
                Format: {{ paperLabel }}
            </span>
        </div>
    </div>
</template>
