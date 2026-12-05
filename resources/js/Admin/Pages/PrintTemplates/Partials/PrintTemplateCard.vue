<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { 
    CheckCircle2, Star, RotateCcw, Edit, Trash2, 
    ExternalLink, Layers, FileText, Palette, Columns3 
} from 'lucide-vue-next';

const props = defineProps({
    template: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['preview', 'set-default', 'reset', 'delete']);

const activeColumnsCount = computed(() => {
    return (props.template.columns_config || []).filter(c => c.visible !== false).length;
});

const totalColumnsCount = computed(() => {
    return (props.template.columns_config || []).length;
});

const themeLabel = computed(() => {
    return props.template.styling_config?.theme === 'classic' ? 'Klasik Lembut' : 'Ink-Saver';
});
</script>

<template>
    <div 
        class="bg-white dark:bg-slate-800 rounded-md border transition-all duration-200 flex flex-col justify-between shadow-xs hover:shadow-sm"
        :class="[
            template.is_default 
                ? 'border-sky-400 dark:border-sky-600 ring-1 ring-sky-500/20' 
                : 'border-slate-200 dark:border-slate-700'
        ]"
    >
        <!-- Card Body -->
        <div class="p-4 space-y-3">
            <!-- Header: Title & Status Badge -->
            <div class="flex items-start justify-between gap-2.5">
                <div class="min-w-0">
                    <h4 class="font-bold text-sm text-slate-900 dark:text-white tracking-tight truncate" :title="template.name">
                        {{ template.name }}
                    </h4>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 line-clamp-2 leading-relaxed">
                        {{ template.description || 'Tidak ada catatan deskripsi tambahan.' }}
                    </p>
                </div>

                <span 
                    v-if="template.is_default" 
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-800 shrink-0"
                >
                    <CheckCircle2 :size="11" />
                    Default
                </span>
            </div>

            <!-- Specifications Grid (Data-Dense Modern Classic ERP) -->
            <div class="pt-3 border-t border-slate-100 dark:border-slate-700/60 grid grid-cols-2 gap-2 text-xs">
                <!-- 1. Kertas & Orientasi -->
                <div class="bg-slate-50/80 dark:bg-slate-900/50 p-2 rounded-md border border-slate-150 dark:border-slate-800">
                    <span class="text-[10px] text-slate-400 dark:text-slate-500 block flex items-center gap-1">
                        <FileText :size="10" /> Kertas & Orientasi:
                    </span>
                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs truncate block mt-0.5">
                        {{ template.paper_size }} ({{ template.orientation === 'P' ? 'Portrait' : 'Landscape' }})
                    </span>
                </div>

                <!-- 2. Batas Margin -->
                <div class="bg-slate-50/80 dark:bg-slate-900/50 p-2 rounded-md border border-slate-150 dark:border-slate-800">
                    <span class="text-[10px] text-slate-400 dark:text-slate-500 block flex items-center gap-1">
                        <Layers :size="10" /> Batas Margin:
                    </span>
                    <span class="font-medium text-slate-800 dark:text-slate-200 text-xs font-mono block mt-0.5">
                        {{ template.margins?.top || 6 }}mm / {{ template.margins?.left || 6 }}mm
                    </span>
                </div>

                <!-- 3. Kolom Aktif -->
                <div class="bg-slate-50/80 dark:bg-slate-900/50 p-2 rounded-md border border-slate-150 dark:border-slate-800">
                    <span class="text-[10px] text-slate-400 dark:text-slate-500 block flex items-center gap-1">
                        <Columns3 :size="10" /> Kolom Aktif:
                    </span>
                    <span class="font-semibold text-sky-600 dark:text-sky-400 text-xs block mt-0.5">
                        {{ activeColumnsCount }} dari {{ totalColumnsCount }} Kolom
                    </span>
                </div>

                <!-- 4. Gaya Cetak -->
                <div class="bg-slate-50/80 dark:bg-slate-900/50 p-2 rounded-md border border-slate-150 dark:border-slate-800">
                    <span class="text-[10px] text-slate-400 dark:text-slate-500 block flex items-center gap-1">
                        <Palette :size="10" /> Tema & Font:
                    </span>
                    <span class="font-medium text-slate-800 dark:text-slate-200 text-xs truncate block mt-0.5">
                        {{ themeLabel }} ({{ template.styling_config?.font_size || 6.8 }}pt)
                    </span>
                </div>
            </div>
        </div>

        <!-- Footer Actions Bar -->
        <div class="px-4 py-2.5 bg-slate-50/90 dark:bg-slate-850 border-t border-slate-150 dark:border-slate-700/60 rounded-b-md flex items-center justify-between gap-2">
            <!-- Left Actions -->
            <div class="flex items-center gap-1.5 flex-wrap">
                <button
                    v-if="!template.is_default && $can('edit-print-templates')"
                    @click="emit('set-default', template)"
                    type="button"
                    title="Jadikan Template Utama Bawaan"
                    class="inline-flex items-center gap-1 px-2 py-1 text-xs font-medium text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100/60 dark:hover:bg-emerald-950/40 rounded-md transition-colors border border-emerald-200 dark:border-emerald-800/50 cursor-pointer"
                >
                    <Star :size="12" />
                    Default
                </button>

                <button
                    @click="emit('preview', template)"
                    type="button"
                    title="Preview Dokumen PDF"
                    class="inline-flex items-center gap-1 px-2 py-1 text-xs font-medium text-slate-700 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-700 rounded-md transition-colors border border-slate-200 dark:border-slate-700 cursor-pointer"
                >
                    <ExternalLink :size="12" />
                    Preview
                </button>

                <button
                    v-if="$can('edit-print-templates')"
                    @click="emit('reset', template)"
                    type="button"
                    title="Kembalikan ke standar sistem"
                    class="p-1 text-slate-500 hover:text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-950/40 rounded-md transition-colors border border-transparent hover:border-amber-200 dark:hover:border-amber-900/40 cursor-pointer"
                >
                    <RotateCcw :size="13" />
                </button>
            </div>

            <!-- Right Actions -->
            <div class="flex items-center gap-1">
                <Link
                    v-if="$can('edit-print-templates')"
                    :href="route('admin.print-templates.edit', template.id)"
                    class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-sky-700 dark:text-sky-300 bg-sky-50 dark:bg-sky-950/40 hover:bg-sky-100/80 dark:hover:bg-sky-900/50 rounded-md transition-colors border border-sky-200 dark:border-sky-800/50"
                >
                    <Edit :size="12" />
                    Ubah
                </Link>

                <button
                    v-if="!template.is_default && $can('delete-print-templates')"
                    @click="emit('delete', template)"
                    type="button"
                    title="Hapus Varian"
                    class="p-1 text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-md transition-colors border border-transparent hover:border-rose-200 dark:hover:border-rose-900/40 cursor-pointer"
                >
                    <Trash2 :size="14" />
                </button>
            </div>
        </div>
    </div>
</template>
