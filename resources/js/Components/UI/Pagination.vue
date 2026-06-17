<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    meta: {
        type: Object,
        required: true,
        description: 'Objek paginasi langsung dari Laravel (harus memiliki properti links, from, to, total)'
    }
});

// Fungsi Anti-Crash untuk Label Paginasi
const getPageLabel = (label) => {
    const strLabel = String(label);
    if (strLabel.includes('Previous')) return '&laquo;';
    if (strLabel.includes('Next')) return '&raquo;';
    return strLabel;
};
</script>

<template>
    <div v-if="meta.links && meta.links.length > 3" class="p-4 border-t border-gray-100 dark:border-gray-800 flex flex-col md:flex-row items-center justify-between gap-4">
        <span class="text-xs text-gray-500">
            Menampilkan <span class="font-bold">{{ meta.from }}</span> sampai <span class="font-bold">{{ meta.to }}</span> dari total <span class="font-bold">{{ meta.total }}</span> data.
        </span>
        
        <div class="flex gap-1 overflow-x-auto pb-1 md:pb-0 w-full md:w-auto">
            <template v-for="(link, p) in meta.links" :key="p">
                <Link 
                    v-if="link.url"
                    :href="link.url"
                    v-html="getPageLabel(link.label)"
                    class="px-3 py-1.5 text-sm font-medium rounded-md transition-colors border shrink-0 flex items-center justify-center min-w-[32px] shadow-sm"
                    :class="link.active ? 'bg-blue-600 text-white border-blue-600' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700'"
                />
                <span 
                    v-else 
                    v-html="getPageLabel(link.label)" 
                    class="px-3 py-1.5 text-sm font-medium rounded-md border border-gray-100 dark:border-gray-800 text-gray-300 dark:text-gray-600 bg-gray-50 dark:bg-gray-900/50 cursor-not-allowed shrink-0 flex items-center justify-center min-w-[32px]"
                ></span>
            </template>
        </div>
    </div>
</template>
