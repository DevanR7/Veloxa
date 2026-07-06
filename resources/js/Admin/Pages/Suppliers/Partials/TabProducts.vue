<script setup>
defineProps({
    data: {
        type: Array,
        required: true,
        default: () => []
    }
});
</script>

<template>
    <div v-if="data.length === 0" class="text-center py-10 text-gray-400 italic text-sm">Belum ada produk yang disuplai oleh vendor ini.</div>
    <div v-else class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
            <thead class="bg-gray-50 dark:bg-gray-800/50 text-[11px] uppercase tracking-wider text-gray-500">
                <tr><th class="p-4 border-b dark:border-gray-700">Kode Item</th><th class="p-4 border-b dark:border-gray-700">Nama Produk</th><th class="p-4 border-b dark:border-gray-700 text-center">Satuan Dasar</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <tr v-for="prod in data" :key="prod.product_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                    <td class="p-4 font-mono text-xs font-bold text-gray-500">{{ prod.product_code }}</td>
                    <td class="p-4 font-bold text-gray-900 dark:text-white">{{ prod.product_name }}</td>
                    <td class="p-4 text-center">
                        <span class="text-[10px] border border-gray-200 px-2 py-0.5 rounded bg-gray-50 font-bold dark:bg-gray-800 dark:border-gray-700">{{ prod.unit?.name || 'Pcs' }}</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

