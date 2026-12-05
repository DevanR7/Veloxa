<script setup>
import { ref, onMounted } from 'vue';
import { Sun, Moon, ShieldCheck, Zap, Tag, FileText, CheckCircle2, Award, Truck } from 'lucide-vue-next';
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
            
            <div class="hidden lg:flex lg:w-1/2 flex-col justify-between p-10 xl:p-12 border-r border-skybrand-800/40 relative overflow-hidden">
                
                <!-- Purely Floating Badges around the Hero Area -->
                <!-- Badge 1: Top Right - 100% Original -->
                <div class="absolute top-20 right-8 z-20 pointer-events-auto cursor-pointer select-none group flex items-center gap-3.5 p-3 px-4 rounded-2xl bg-slate-900/60 hover:bg-slate-900/90 border border-white/15 hover:border-emerald-400/60 backdrop-blur-xl shadow-2xl hover:shadow-[0_0_25px_rgba(16,185,129,0.35)] animate-float-slow hover:[animation-play-state:paused] transition-all duration-300 transform hover:-translate-y-1.5 hover:scale-105">
                    <div class="w-9 h-9 rounded-xl bg-emerald-500/20 border border-emerald-400/40 group-hover:border-emerald-400/80 group-hover:bg-emerald-500/30 flex items-center justify-center shrink-0 transition-all duration-300 group-hover:scale-110 group-hover:rotate-6">
                        <Award :size="18" class="text-emerald-400 group-hover:text-emerald-300" />
                    </div>
                    <div>
                        <div class="text-xs font-bold text-white flex items-center gap-1 group-hover:text-emerald-300 transition-colors">
                            100% Original
                            <CheckCircle2 :size="12" class="text-emerald-400 group-hover:scale-125 transition-transform" />
                        </div>
                        <div class="text-[10px] text-slate-300 group-hover:text-white font-light transition-colors">Garansi Resmi Pabrik</div>
                    </div>
                </div>

                <!-- Badge 2: Below 100% Original - Faktur & Tagihan -->
                <div class="absolute top-44 right-10 z-20 pointer-events-auto cursor-pointer select-none group flex items-center gap-3.5 p-3 px-4 rounded-2xl bg-slate-900/60 hover:bg-slate-900/90 border border-white/15 hover:border-indigo-400/60 backdrop-blur-xl shadow-2xl hover:shadow-[0_0_25px_rgba(99,102,241,0.35)] animate-float-slow-delay hover:[animation-play-state:paused] transition-all duration-300 transform hover:-translate-y-1.5 hover:scale-105">
                    <div class="w-9 h-9 rounded-xl bg-indigo-500/20 border border-indigo-400/40 group-hover:border-indigo-400/80 group-hover:bg-indigo-500/30 flex items-center justify-center shrink-0 transition-all duration-300 group-hover:scale-110 group-hover:rotate-6">
                        <FileText :size="18" class="text-indigo-400 group-hover:text-indigo-300" />
                    </div>
                    <div>
                        <div class="text-xs font-bold text-white group-hover:text-indigo-300 transition-colors">Faktur & Tagihan</div>
                        <div class="text-[10px] text-slate-300 group-hover:text-white font-light transition-colors">Pencatatan Otomatis</div>
                    </div>
                </div>

                <!-- Badge 3: Middle Right - Order 24/7 -->
                <div class="absolute top-[62%] -translate-y-1/2 right-6 z-20 pointer-events-auto cursor-pointer select-none group flex items-center gap-3.5 p-3 px-4 rounded-2xl bg-slate-900/60 hover:bg-slate-900/90 border border-white/15 hover:border-sky-400/60 backdrop-blur-xl shadow-2xl hover:shadow-[0_0_25px_rgba(14,165,233,0.35)] animate-float-medium hover:[animation-play-state:paused] transition-all duration-300 transform hover:-translate-y-1.5 hover:scale-105">
                    <div class="w-9 h-9 rounded-xl bg-skybrand-500/20 border border-skybrand-400/40 group-hover:border-sky-400/80 group-hover:bg-skybrand-500/30 flex items-center justify-center shrink-0 transition-all duration-300 group-hover:scale-110 group-hover:-rotate-6">
                        <Zap :size="18" class="text-skybrand-400 group-hover:text-sky-300" />
                    </div>
                    <div>
                        <div class="text-xs font-bold text-white group-hover:text-sky-300 transition-colors">Order 24/7</div>
                        <div class="text-[10px] text-slate-300 group-hover:text-white font-light transition-colors">Proses Real-time</div>
                    </div>
                </div>

                <!-- Badge 4: Bottom Right - Harga Khusus B2B -->
                <div class="absolute bottom-28 right-12 z-20 pointer-events-auto cursor-pointer select-none group flex items-center gap-3.5 p-3 px-4 rounded-2xl bg-slate-900/60 hover:bg-slate-900/90 border border-white/15 hover:border-amber-400/60 backdrop-blur-xl shadow-2xl hover:shadow-[0_0_25px_rgba(245,158,11,0.35)] animate-float-fast hover:[animation-play-state:paused] transition-all duration-300 transform hover:-translate-y-1.5 hover:scale-105">
                    <div class="w-9 h-9 rounded-xl bg-amber-500/20 border border-amber-400/40 group-hover:border-amber-400/80 group-hover:bg-amber-500/30 flex items-center justify-center shrink-0 transition-all duration-300 group-hover:scale-110 group-hover:rotate-6">
                        <Tag :size="18" class="text-amber-400 group-hover:text-amber-300" />
                    </div>
                    <div>
                        <div class="text-xs font-bold text-white group-hover:text-amber-300 transition-colors">Harga Khusus B2B</div>
                        <div class="text-[10px] text-slate-300 group-hover:text-white font-light transition-colors">Diskon Mitra Resmi</div>
                    </div>
                </div>

                <!-- Header Logo & Brand -->
                <div class="flex items-center gap-4 relative z-10">
                    <div class="w-12 h-12 bg-slate-800/80 border border-slate-700/50 backdrop-blur-sm rounded-lg flex items-center justify-center p-2.5 shadow-lg flex-shrink-0">
                        <ApplicationLogo class="w-full h-full object-contain drop-shadow-md opacity-90" />
                    </div>
                    <div class="flex flex-col justify-center">
                        <span class="text-xl xl:text-2xl font-bold text-white tracking-widest uppercase leading-snug">{{ $page.props.companyBranding?.name || 'Trois Dinamika Sentosa' }}</span>
                    </div>
                </div>
                
                <!-- Main Title & Description -->
                <div class="my-auto max-w-xl relative z-10">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 text-xs font-semibold mb-5 backdrop-blur-md shadow-sm">
                        <ShieldCheck :size="15" class="text-emerald-400" />
                        <span>Mitra B2B Resmi & Terverifikasi</span>
                    </div>
                    
                    <h1 class="text-4xl lg:text-5xl font-bold text-white leading-tight tracking-tight mb-5">
                        Portal Klien <br> <span class="text-skybrand-400">B2B Terpadu.</span>
                    </h1>
                    <div class="w-16 h-1.5 bg-skybrand-500 rounded-full mb-6"></div>
                    <p class="text-slate-300 text-sm lg:text-base leading-relaxed font-light text-justify">
                        Sistem layanan pelanggan korporat untuk mengelola tagihan, pesanan, dan pembayaran Anda secara real-time dengan aman dan nyaman.
                    </p>
                </div>
                
                <!-- Footer & Live Clock -->
                <div class="pt-6 border-t border-white/10 flex justify-between items-end gap-6 relative z-10">
                    <LiveClock />
                    <div class="text-[10px] text-slate-500 font-medium uppercase tracking-wider text-right">
                        &copy; {{ new Date().getFullYear() }} {{ $page.props.companyBranding?.name || 'Trois Dinamika Sentosa' }}. <br> All rights reserved.
                    </div>
                </div>
            </div>

            <!-- Right Form Section -->
            <div class="flex-1 overflow-y-auto custom-scrollbar flex flex-col relative">
                <div class="flex justify-end p-6">
                    <button @click="toggleTheme" type="button" class="group flex items-center justify-center w-10 h-10 rounded-lg bg-gray-50/80 hover:bg-gray-100 dark:bg-gray-900/80 dark:hover:bg-gray-800 border border-gray-100 dark:border-gray-800 backdrop-blur-sm text-gray-500 transition-all shadow-sm">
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
                            <div class="w-14 h-14 bg-slate-800 border border-slate-700 rounded-lg flex items-center justify-center p-3 shadow-lg flex-shrink-0">
                                <ApplicationLogo class="w-full h-full object-contain drop-shadow-md" />
                            </div>
                            <span class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white tracking-widest uppercase leading-tight">
                                {{ $page.props.companyBranding?.name || 'Trois Dinamika Sentosa' }}
                            </span>
                            
                            <!-- Mobile Floating Badges Pill Bar -->
                            <div class="flex flex-wrap items-center justify-center gap-2 mt-2">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 dark:text-emerald-400 text-xs font-semibold backdrop-blur-sm shadow-sm">
                                    <Award :size="13" /> 100% Original
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-sky-500/10 border border-sky-500/20 text-sky-600 dark:text-sky-400 text-xs font-semibold backdrop-blur-sm shadow-sm">
                                    <Zap :size="13" /> Order 24/7
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-500/10 border border-amber-500/20 text-amber-600 dark:text-amber-400 text-xs font-semibold backdrop-blur-sm shadow-sm">
                                    <Tag :size="13" /> Mitra B2B
                                </span>
                            </div>
                        </div>

                        <slot />
                    </div>
                </div>
            </div>

        </div>
    </div>
</template>

<style scoped>
@keyframes floatSlow {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    50% { transform: translateY(-12px) rotate(1deg); }
}
@keyframes floatMedium {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    50% { transform: translateY(-16px) rotate(-1.5deg); }
}
@keyframes floatFast {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    50% { transform: translateY(-10px) rotate(1.2deg); }
}

.animate-float-slow {
    animation: floatSlow 6s ease-in-out infinite;
}
.animate-float-medium {
    animation: floatMedium 7s ease-in-out infinite 1s;
}
.animate-float-fast {
    animation: floatFast 5s ease-in-out infinite 0.5s;
}
.animate-float-slow-delay {
    animation: floatSlow 6.5s ease-in-out infinite 2.5s;
}
</style>

