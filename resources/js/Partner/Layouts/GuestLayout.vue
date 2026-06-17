<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Sun, Moon } from 'lucide-vue-next';

// --- 1. STATE & LOGIKA DARK MODE ---
const isDark = ref(false);

const toggleTheme = () => {
    isDark.value = !isDark.value;
    if (isDark.value) {
        document.documentElement.classList.add('dark');
        localStorage.setItem('color-theme', 'dark');
    } else {
        document.documentElement.classList.remove('dark');
        localStorage.setItem('color-theme', 'light');
    }
};

// --- 2. STATE & LOGIKA JAM REAL-TIME ---
const clockTime = ref('--:-- WIB');
const clockDate = ref('...');
let clockInterval;

const updateClock = () => {
    const now = new Date();
    const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    const timeOptions = { hour: '2-digit', minute: '2-digit', hour12: false };
    
    clockTime.value = now.toLocaleTimeString('id-ID', timeOptions).replace(/\./g, ':') + ' WIB';
    clockDate.value = now.toLocaleDateString('id-ID', dateOptions);
};

// --- 3. LIFECYCLE HOOKS (Dijalankan saat halaman dimuat) ---
onMounted(() => {
    // Inisialisasi Dark Mode dari localStorage
    if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        isDark.value = true;
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }

    // Mulai Jam
    updateClock();
    clockInterval = setInterval(updateClock, 1000);

    // Inisialisasi tsParticles via CDN Script
    const script = document.createElement('script');
    script.src = 'https://cdn.jsdelivr.net/npm/tsparticles@2/tsparticles.bundle.min.js';
    script.onload = () => {
        if (typeof tsParticles !== 'undefined') {
            tsParticles.load("particles-bg", {
                fpsLimit: 60,
                interactivity: {
                    events: { onHover: { enable: true, mode: "grab" }, resize: true },
                    modes: { grab: { distance: 200, links: { opacity: 0.8 } } }
                },
                particles: {
                    color: { value: "#ffffff" },
                    links: { color: "#ffffff", distance: 130, enable: true, opacity: 0.3, width: 1 },
                    move: { enable: true, speed: 1.2, direction: "none", random: false, straight: false, outModes: { default: "bounce" } },
                    number: { density: { enable: true, area: 800 }, value: 90 },
                    opacity: { value: 0.5 },
                    shape: { type: "circle" },
                    size: { value: { min: 1.5, max: 3 } }
                },
                detectRetina: true
            });
        }
    };
    document.head.appendChild(script);
});

// Bersihkan interval jam saat berpindah halaman agar memori tidak bocor
onUnmounted(() => {
    clearInterval(clockInterval);
});
</script>

<template>
    <!-- Kontainer Utama dari Blade -->
    <div class="h-[100dvh] w-full font-sans antialiased text-gray-600 dark:text-gray-300 flex bg-white dark:bg-gray-900 transition-colors duration-300 overflow-hidden">
        
        <!-- TOMBOL DARK MODE -->
        <div class="fixed top-4 right-4 sm:top-6 sm:right-8 z-50">
            <button @click="toggleTheme" type="button" class="group flex items-center justify-center w-12 h-12 rounded-full bg-white/80 backdrop-blur-md border border-gray-200 text-gray-500 hover:bg-gray-50 hover:text-blue-600 dark:bg-gray-800/80 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white transition-all shadow-md">
                <component 
                    :is="isDark ? Sun : Moon" 
                    :size="22" 
                    class="transform transition-transform duration-300" 
                    :class="isDark ? 'text-yellow-400 group-hover:rotate-90' : 'group-hover:rotate-12'" 
                />
            </button>
        </div>

        <!-- PANEL KIRI: BRANDING -->
        <!-- Catatan: Saya ubah bg-brand menjadi bg-blue-900, silakan sesuaikan jika Anda punya utility bg-brand di tailwind config -->
        <div class="hidden lg:flex lg:w-[45%] xl:w-5/12 bg-blue-900 text-white relative flex-col justify-between p-12 overflow-hidden shadow-2xl z-10 h-[100dvh]">
            
            <!-- Partikel Background -->
            <div id="particles-bg" class="absolute inset-0 z-0 pointer-events-none opacity-50"></div>

            <!-- Aksen Dekoratif -->
            <div class="absolute top-0 left-0 w-full h-full overflow-hidden pointer-events-none z-0">
                <div class="absolute -top-32 -left-32 w-96 h-96 bg-blue-600 rounded-full mix-blend-multiply filter blur-[80px] opacity-40"></div>
                <div class="absolute bottom-0 -right-20 w-80 h-80 bg-blue-500 rounded-full mix-blend-multiply filter blur-[80px] opacity-30"></div>
            </div>

            <!-- Konten Atas: Logo -->
            <div class="relative z-10">
                <!-- Ganti icon ini dengan tag <img> logo Anda -->
                <i class="pi pi-box text-3xl"></i> 
            </div>
            
            <!-- Konten Tengah: Typography -->
            <div class="relative z-10 my-auto">
                <h1 class="text-4xl lg:text-5xl font-extrabold leading-tight tracking-tight mb-6">
                    Secure Access <br> <span class="text-blue-400">Portal System</span>
                </h1>
                <div class="w-12 h-1.5 bg-blue-500 rounded-full mb-6"></div>
                <p class="text-gray-300 text-base leading-relaxed max-w-md font-light">
                    Sistem manajemen terintegrasi khusus staf Trois Dinamika untuk memantau operasional, proyek, dan metrik kinerja secara real-time.
                </p>
            </div>
            
            <!-- Konten Bawah: Jam Server -->
            <div class="relative z-10 pt-8 border-t border-white/10">
                <div class="flex flex-col">
                    <span class="text-xs text-gray-400 uppercase tracking-widest mb-1.5 font-semibold">Server Time</span>
                    <div class="flex items-end gap-3">
                        <div class="text-3xl font-mono font-bold tracking-tight">{{ clockTime }}</div>
                        <div class="text-sm text-gray-400 mb-1">{{ clockDate }}</div>
                    </div>
                </div>
                <div class="mt-6 text-[11px] text-gray-500 font-medium">
                    &copy; {{ new Date().getFullYear() }} Trois Dinamika Sentosa. All rights reserved.
                </div>
            </div>
        </div>

        <!-- PANEL KANAN: FORM AREA (@yield('content') Vue version) -->
        <div class="flex-1 h-[100dvh] overflow-y-auto relative bg-white dark:bg-gray-900 custom-scrollbar">
            <div class="flex flex-col min-h-full px-6 py-12 sm:px-12 lg:px-16">
                <div class="w-full max-w-md mx-auto my-auto">
                    
                    <!-- GAMBAR LOGO MOBILE -->
                    <div class="lg:hidden flex justify-center mb-8">
                        <div class="w-14 h-14 bg-blue-900 rounded-2xl flex items-center justify-center shadow-lg">
                            <i class="pi pi-box text-white text-xl"></i>
                        </div>
                    </div>

                    <!-- ==========================================
                         SLOT: Tempat komponen Login.vue disuntikkan 
                         ========================================== -->
                    <slot />

                    <!-- Footer Mobile -->
                    <div class="lg:hidden mt-12 text-center text-[11px] text-gray-400 font-medium">
                        &copy; {{ new Date().getFullYear() }} Trois Dinamika Sentosa
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
