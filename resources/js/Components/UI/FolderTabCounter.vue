<script setup>
defineProps({
    current: {
        type: [Number, String],
        default: 0
    },
    total: {
        type: [Number, String],
        default: 0
    },
    label: {
        type: String,
        default: ''
    },
    unit: {
        type: String,
        default: ''
    },
    icon: {
        type: [Object, Function],
        default: null
    }
});
</script>

<template>
    <div class="flex justify-end -mb-px relative z-10">
        <div class="inline-flex items-stretch h-7 sm:h-7.5">
            <!-- Sisi Kiri Melandai (S-Curve organic fillet slope) -->
            <svg 
                class="w-6 sm:w-7 h-full shrink-0 text-gray-200/90 dark:text-gray-800" 
                viewBox="0 0 28 30" 
                fill="none" 
                xmlns="http://www.w3.org/2000/svg"
            >
                <!-- Area fill di bawah lengkungan kurva -->
                <path 
                    d="M 0,30 C 14,30 14,0 28,0 L 29,0 L 29,30 Z" 
                    class="fill-white dark:fill-gray-900" 
                />
                <!-- Garis border lengkung melandai -->
                <path 
                    d="M 0,30 C 14,30 14,0 28,0" 
                    stroke="currentColor" 
                    stroke-width="1" 
                    vector-effect="non-scaling-stroke" 
                    fill="none" 
                />
            </svg>

            <!-- Badan Tab (Sejajar rata kanan dengan border kanan tabel wrapper) -->
            <div class="inline-flex items-center justify-center px-3.5 sm:px-4 bg-white dark:bg-gray-900 border-t border-r border-gray-200/90 dark:border-gray-800 rounded-tr-md text-xs text-gray-500 dark:text-gray-400 font-medium select-none shadow-2xs -ml-px pt-[1px]">
                <component v-if="icon" :is="icon" :size="13" class="text-gray-400 dark:text-gray-500 shrink-0 mr-1.5" />
                <slot>
                    <span class="inline-flex items-center leading-normal">Menampilkan: <span class="font-bold text-gray-900 dark:text-white font-mono mx-1">{{ current ?? 0 }}</span> dari <span class="font-bold text-gray-900 dark:text-white font-mono mx-1">{{ total ?? 0 }}</span> {{ label || unit }}</span>
                </slot>
            </div>
        </div>
    </div>
</template>
