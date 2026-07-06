<script setup>
import { ref, onMounted, onUnmounted } from 'vue';

// MENERIMA PROPS VARIANT ('boxed' untuk Login, 'simple' untuk Topbar)
defineProps({
    variant: {
        type: String,
        default: 'boxed', 
    }
});

const clockTime = ref('--:--:--');
const clockDate = ref('...');
let clockInterval;

const updateClock = () => {
    const now = new Date();
    const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    const timeOptions = { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
    
    clockTime.value = now.toLocaleTimeString('id-ID', timeOptions).replace(/\./g, ':');
    clockDate.value = now.toLocaleDateString('id-ID', dateOptions);
};

onMounted(() => {
    updateClock();
    clockInterval = setInterval(updateClock, 1000);
});

onUnmounted(() => {
    clearInterval(clockInterval);
});
</script>

<template>
    <div v-if="variant === 'boxed'" class="flex items-center gap-3 px-4 py-2.5 rounded-lg bg-skybrand-900/40 border border-skybrand-800/30 backdrop-blur-sm shadow-inner">
        <div class="flex flex-col">
            <div class="text-xl font-mono font-bold tracking-tight text-white">{{ clockTime }} WIB</div>
            <div class="text-[10px] text-slate-400 mt-0.5 uppercase tracking-widest font-medium">{{ clockDate }}</div>
        </div>
        <span class="w-2 h-2 rounded-full bg-skybrand-500 animate-pulse self-start mt-1"></span>
    </div>

    <div v-else-if="variant === 'simple'" class="hidden md:flex flex-col items-end leading-tight text-right select-none">
        <span class="text-sm font-bold text-gray-800 dark:text-gray-100 tabular-nums tracking-tight">{{ clockTime }}</span>
        <span class="text-[10px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">{{ clockDate }}</span>
    </div>
</template>

