<script setup>
import { ref, onMounted } from 'vue';
import { Sun, Moon } from 'lucide-vue-next';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import LiveClock from '@/Components/UI/LiveClock.vue';

const isDark = ref(false);

const particlesOptions = {
    fpsLimit: 60,
    interactivity: { 
        events: { 
            onHover: { enable: true, mode: "grab" }, 
            resize: true 
        } 
    },
    particles: {
        color: { value: "#1591dc" },
        links: { color: "#1591dc", distance: 150, enable: true, opacity: 0.15, width: 1 },
        move: { enable: true, speed: 0.6 },
        number: { density: { enable: true, area: 800 }, value: 150 }, 
        opacity: { value: 0.4 },
        size: { value: { min: 1, max: 2.5 } }
    },
    detectRetina: true
};

const toggleTheme = () => {
    isDark.value = !isDark.value;
    const el = document.documentElement;
    isDark.value ? el.classList.add('dark') : el.classList.remove('dark');
    localStorage.setItem('color-theme', isDark.value ? 'dark' : 'light');
};

onMounted(() => {
    isDark.value = localStorage.getItem('color-theme') === 'dark' || 
                   (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches);
    isDark.value ? document.documentElement.classList.add('dark') : document.documentElement.classList.remove('dark');
});
</script>

<template>
    <div class="h-[100dvh] w-full relative font-sans antialiased overflow-hidden transition-colors duration-300">
        
        <div class="absolute inset-0 flex z-0 pointer-events-none">
            <div class="hidden lg:block lg:w-1/2 bg-skybrand-950 relative overflow-hidden">
                <div class="absolute -top-40 -left-40 w-[50rem] h-[50rem] bg-skybrand-600/15 rounded-full blur-[150px]"></div>
                <div class="absolute -bottom-40 -right-40 w-[40rem] h-[40rem] bg-skybrand-700/15 rounded-full blur-[150px]"></div>
                <div class="absolute inset-0 bg-[url('/images/grid.svg')] opacity-[0.03]"></div>
            </div>
            <div class="w-full lg:w-1/2 bg-white dark:bg-gray-950 transition-colors duration-300"></div>
        </div>

        <vue-particles 
            id="tsparticles" 
            :options="particlesOptions" 
            class="absolute inset-0 z-[1] pointer-events-none opacity-60" 
        />

        <div class="relative z-[2] flex h-full w-full">
            
            <div class="hidden lg:flex lg:w-1/2 flex-col justify-between p-10 xl:p-12 border-r border-skybrand-800/40">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-skybrand-900/60 border border-skybrand-800/50 backdrop-blur-sm rounded-xl flex items-center justify-center p-2.5 shadow-lg flex-shrink-0">
                        <ApplicationLogo class="w-full h-full object-contain drop-shadow-md opacity-90" />
                    </div>
                    <div class="flex flex-col justify-center">
                        <span class="text-xl xl:text-2xl font-bold text-white tracking-widest uppercase leading-snug">Trois Dinamika Sentosa</span>
                    </div>
                </div>
                
                <div class="my-auto max-w-xl">
                    <h1 class="text-4xl lg:text-5xl font-bold text-white leading-tight tracking-tight mb-5">
                        Portal Klien <br> <span class="text-skybrand-400">B2B Terpadu.</span>
                    </h1>
                    <div class="w-16 h-1.5 bg-skybrand-500 rounded-full mb-6"></div>
                    <p class="text-slate-300 text-sm lg:text-base leading-relaxed font-light text-justify">
                        Sistem layanan pelanggan korporat untuk mengelola tagihan, pesanan, dan pembayaran Anda secara real-time dengan aman dan nyaman.
                    </p>
                </div>
                
                <div class="pt-6 border-t border-skybrand-800/30 flex justify-between items-end gap-6">
                    <LiveClock />
                    <div class="text-[10px] text-slate-500 font-medium uppercase tracking-wider text-right">
                        &copy; {{ new Date().getFullYear() }} Trois Dinamika Sentosa. <br> All rights reserved.
                    </div>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto custom-scrollbar flex flex-col relative">
                <div class="flex justify-end p-6">
                    <button @click="toggleTheme" type="button" class="group flex items-center justify-center w-10 h-10 rounded-xl bg-gray-50/80 hover:bg-gray-100 dark:bg-gray-900/80 dark:hover:bg-gray-800 border border-gray-100 dark:border-gray-800 backdrop-blur-sm text-gray-500 transition-all shadow-sm">
                        <component 
                            :is="isDark ? Sun : Moon" 
                            :size="20" 
                            class="transform transition-transform duration-300" 
                            :class="isDark ? 'text-yellow-400 group-hover:rotate-90' : 'group-hover:rotate-12'" 
                        />
                    </button>
                </div>

                <div class="flex-1 flex flex-col justify-center px-8 sm:px-12 lg:px-16 xl:px-20 pb-12">
                    <div class="w-full max-w-[500px] mx-auto my-auto relative z-10">
                        <div class="lg:hidden flex flex-col items-center justify-center gap-4 mb-10 border-b border-gray-100 dark:border-gray-800 pb-8 text-center">
                            <div class="w-14 h-14 bg-slate-800 border border-slate-700 rounded-2xl flex items-center justify-center p-3 shadow-lg flex-shrink-0">
                                <ApplicationLogo class="w-full h-full object-contain drop-shadow-md" />
                            </div>
                            <span class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white tracking-widest uppercase leading-tight">
                                Trois Dinamika Sentosa
                            </span>
                        </div>

                        <slot />
                    </div>
                </div>
            </div>

        </div>
    </div>
</template>
