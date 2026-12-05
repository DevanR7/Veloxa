<script setup>
import { computed } from 'vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import Checkbox from 'primevue/checkbox';
import { 
    ChevronUp, ChevronDown, Scale, CheckCircle2, 
    AlertTriangle, SlidersHorizontal 
} from 'lucide-vue-next';

const props = defineProps({
    form: {
        type: Object,
        required: true,
    },
    totalVisibleWidthPct: {
        type: Number,
        required: true,
    },
});

const isExactHundred = computed(() => {
    return Math.abs(props.totalVisibleWidthPct - 100) < 0.1;
});

const widthDifference = computed(() => {
    const diff = Number((props.totalVisibleWidthPct - 100).toFixed(1));
    return diff > 0 ? `+${diff}%` : `${diff}%`;
});

// Reorder column up
const moveUp = (index) => {
    if (index <= 0) return;
    const items = props.form.columns_config;
    const target = items[index];
    items.splice(index, 1);
    items.splice(index - 1, 0, target);
};

// Reorder column down
const moveDown = (index) => {
    const items = props.form.columns_config;
    if (index >= items.length - 1) return;
    const target = items[index];
    items.splice(index, 1);
    items.splice(index + 1, 0, target);
};

// Auto-balance visible column widths proportionally to total 100%
const autoBalanceWidths = () => {
    const visibleCols = (props.form.columns_config || []).filter(c => c.visible !== false);
    if (!visibleCols.length) return;

    const currentSum = visibleCols.reduce((acc, c) => acc + (Number(c.width_pct) || 0), 0);

    if (currentSum <= 0) {
        const equalShare = Number((100 / visibleCols.length).toFixed(1));
        visibleCols.forEach((c, idx) => {
            if (idx === visibleCols.length - 1) {
                c.width_pct = Number((100 - equalShare * (visibleCols.length - 1)).toFixed(1));
            } else {
                c.width_pct = equalShare;
            }
        });
        return;
    }

    let allocated = 0;
    visibleCols.forEach((c, idx) => {
        if (idx === visibleCols.length - 1) {
            c.width_pct = Math.max(1, Number((100 - allocated).toFixed(1)));
        } else {
            const rawPct = (Number(c.width_pct) / currentSum) * 100;
            const roundedPct = Math.max(1, Number(rawPct.toFixed(1)));
            c.width_pct = roundedPct;
            allocated += roundedPct;
        }
    });
};
</script>

<template>
    <div class="space-y-4">
        <!-- TOOLBAR SUMMARY & AUTO-BALANCE -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 bg-slate-50 dark:bg-slate-800/60 rounded-md border border-slate-200 dark:border-slate-700">
            <div class="flex items-start sm:items-center gap-2.5">
                <div class="w-8 h-8 rounded-md bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 border border-sky-200 dark:border-sky-800 flex items-center justify-center shrink-0">
                    <SlidersHorizontal :size="16" />
                </div>
                <div>
                    <h4 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider">
                        Pengaturan Kolom Tabel Fisik
                    </h4>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        Urutan baris di bawah menentukan langsung urutan kolom pada cetakan PDF TCPDF.
                    </p>
                </div>
            </div>

            <!-- TOTAL STATUS & AUTO-BALANCE ACTION -->
            <div class="flex flex-wrap items-center gap-2.5 self-end sm:self-auto">
                <div 
                    :class="[
                        isExactHundred
                            ? 'text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800' 
                            : 'text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800',
                        'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border text-xs font-bold font-mono'
                    ]"
                >
                    <component :is="isExactHundred ? CheckCircle2 : AlertTriangle" :size="14" class="shrink-0" />
                    <span>Total: {{ totalVisibleWidthPct }}%</span>
                    <span v-if="!isExactHundred" class="text-[10px] font-semibold opacity-80">({{ widthDifference }})</span>
                </div>

                <button
                    type="button"
                    @click="autoBalanceWidths"
                    title="Ratakan lebar seluruh kolom aktif agar pas 100%"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-md text-sky-700 bg-sky-50 hover:bg-sky-100 dark:text-sky-300 dark:bg-sky-950/50 dark:hover:bg-sky-900/50 border border-sky-200 dark:border-sky-800 transition-colors shadow-2xs cursor-pointer"
                >
                    <Scale :size="14" />
                    <span>Auto-Balance 100%</span>
                </button>
            </div>
        </div>

        <!-- TABLE COLUMNS CONFIG -->
        <div class="overflow-x-auto border border-slate-200 dark:border-slate-700 rounded-md">
            <table class="w-full text-left text-xs divide-y divide-slate-200 dark:divide-slate-700">
                <thead class="bg-slate-100/80 dark:bg-slate-800 font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider text-[10px]">
                    <tr>
                        <th class="px-2.5 py-2.5 w-16 text-center">Urutan</th>
                        <th class="px-3 py-2.5 w-14 text-center">Aktif</th>
                        <th class="px-3 py-2.5 w-32">Field Asli</th>
                        <th class="px-3 py-2.5">Label Header Kolom Cetak</th>
                        <th class="px-3 py-2.5 w-36">Lebar (%)</th>
                        <th class="px-3 py-2.5 w-40">Perataan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-700 bg-white dark:bg-slate-900">
                    <tr 
                        v-for="(col, idx) in form.columns_config" 
                        :key="col.key || idx"
                        :class="[
                            col.visible === false 
                                ? 'opacity-50 bg-slate-50/70 dark:bg-slate-800/40' 
                                : 'hover:bg-slate-50/50 dark:hover:bg-slate-800/20'
                        ]"
                        class="transition-colors"
                    >
                        <!-- MOVE UP / DOWN REORDER BUTTONS -->
                        <td class="px-2.5 py-2 text-center whitespace-nowrap">
                            <div class="inline-flex items-center gap-0.5">
                                <button
                                    type="button"
                                    @click="moveUp(idx)"
                                    :disabled="idx === 0"
                                    title="Geser Kolom ke Atas / Kiri"
                                    class="p-1 rounded-sm text-slate-500 hover:text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-950/40 disabled:opacity-20 disabled:hover:bg-transparent disabled:hover:text-slate-500 cursor-pointer disabled:cursor-not-allowed transition-colors"
                                >
                                    <ChevronUp :size="14" />
                                </button>
                                <button
                                    type="button"
                                    @click="moveDown(idx)"
                                    :disabled="idx === form.columns_config.length - 1"
                                    title="Geser Kolom ke Bawah / Kanan"
                                    class="p-1 rounded-sm text-slate-500 hover:text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-950/40 disabled:opacity-20 disabled:hover:bg-transparent disabled:hover:text-slate-500 cursor-pointer disabled:cursor-not-allowed transition-colors"
                                >
                                    <ChevronDown :size="14" />
                                </button>
                            </div>
                        </td>

                        <!-- CHECKBOX VISIBLE -->
                        <td class="px-3 py-2 text-center">
                            <Checkbox 
                                v-model="col.visible" 
                                :binary="true" 
                            />
                        </td>

                        <!-- FIELD IDENTIFIER -->
                        <td class="px-3 py-2 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                            {{ col.key }}
                        </td>

                        <!-- LABEL INPUT -->
                        <td class="px-3 py-2">
                            <TextInput 
                                v-model="col.label"
                                :disabled="col.visible === false"
                                class="!w-full !text-xs"
                            />
                        </td>

                        <!-- WIDTH PERCENTAGE -->
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-1">
                                <TextInput 
                                    type="number" 
                                    min="1" 
                                    max="90" 
                                    step="0.5"
                                    v-model.number="col.width_pct"
                                    :disabled="col.visible === false"
                                    class="!w-24 font-mono !text-xs"
                                />
                                <span class="text-slate-400 font-medium text-xs">%</span>
                            </div>
                        </td>

                        <!-- ALIGNMENT -->
                        <td class="px-3 py-2">
                            <SelectInput 
                                v-model="col.align"
                                :options="[
                                    { label: 'Kiri (Left)', value: 'left' },
                                    { label: 'Tengah (Center)', value: 'center' },
                                    { label: 'Kanan (Right)', value: 'right' }
                                ]"
                                :filter="false"
                                :showClear="false"
                                :disabled="col.visible === false"
                                class="!w-36 !text-xs"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
