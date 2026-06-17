<script setup>
defineProps({
    items: {
        type: Array,
        required: true,
        default: () => []
    }
});
</script>

<template>
    <div class="w-full">
        <!-- =========================================================
             1. VIEW DESKTOP (Sembunyi di HP, tampil di Layar Besar)
        ========================================================== -->
        <div class="hidden md:block">
            <slot name="desktop"></slot>
        </div>

        <!-- =========================================================
             2. VIEW MOBILE (Tampil di layar kecil, sembunyi di Desktop)
             Otomatis melakukan perulangan (looping) untuk Card View
        ========================================================== -->
        <div class="block md:hidden divide-y divide-gray-100 dark:divide-gray-800">
            <!-- Jika Data Ada -->
            <template v-if="items && items.length > 0">
                <div v-for="(item, index) in items" :key="item.id || index">
                    <slot name="mobile" :item="item" :index="index"></slot>
                </div>
            </template>

            <!-- Jika Data Kosong (Fallback) -->
            <template v-else>
                <slot name="empty">
                    <div class="p-8 text-center text-gray-500 dark:text-gray-400 text-sm">
                        Tidak ada data yang tersedia.
                    </div>
                </slot>
            </template>
        </div>
    </div>
</template>
