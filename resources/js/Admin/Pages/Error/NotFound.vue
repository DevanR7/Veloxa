<script setup>
import { Head } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';

const glitchActive = ref(false);

// Efek glitch berkala pada angka 404
onMounted(() => {
    setInterval(() => {
        glitchActive.value = true;
        setTimeout(() => { glitchActive.value = false; }, 300);
    }, 3000);
});

const goBack = () => {
    if (window.history.length > 1) {
        window.history.back();
    } else {
        window.location.href = route('admin.dashboard');
    }
};
</script>

<template>
    <Head title="Halaman Tidak Ditemukan" />

    <div class="min-h-screen flex items-center justify-center bg-gray-950 relative overflow-hidden">
        
        <!-- Background blobs -->
        <div class="absolute inset-0 overflow-hidden pointer-events-none">
            <div class="absolute -top-40 -left-40 w-96 h-96 bg-violet-600 rounded-full opacity-10 blur-3xl animate-blob"></div>
            <div class="absolute top-1/2 -right-40 w-80 h-80 bg-sky-500 rounded-full opacity-10 blur-3xl animate-blob animation-delay-2000"></div>
            <div class="absolute -bottom-40 left-1/3 w-72 h-72 bg-indigo-600 rounded-full opacity-10 blur-3xl animate-blob animation-delay-4000"></div>
        </div>

        <!-- Grid overlay -->
        <div class="absolute inset-0 grid-bg pointer-events-none opacity-30"></div>

        <!-- Main Content -->
        <div class="relative z-10 text-center px-6 max-w-lg w-full">
            
            <!-- 404 number with glitch effect -->
            <div class="relative mb-2 select-none">
                <h1
                    class="text-[9rem] sm:text-[12rem] font-black leading-none tracking-tighter transition-all duration-100"
                    :class="glitchActive ? 'glitch' : ''"
                    data-text="404"
                    style="background: linear-gradient(135deg, #818cf8, #38bdf8); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"
                >
                    404
                </h1>
            </div>

            <!-- Divider line -->
            <div class="flex items-center gap-3 mb-6">
                <div class="flex-1 h-px bg-gradient-to-r from-transparent via-slate-700 to-transparent"></div>
                <span class="text-slate-500 text-xs font-mono tracking-widest uppercase">Page Not Found</span>
                <div class="flex-1 h-px bg-gradient-to-r from-transparent via-slate-700 to-transparent"></div>
            </div>

            <!-- Icon -->
            <div class="mb-5">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-slate-800/80 border border-slate-700/50 shadow-xl">
                    <svg class="w-8 h-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>

            <h2 class="text-2xl font-bold text-white mb-3">Halaman Tidak Ditemukan</h2>
            <p class="text-slate-400 text-sm leading-relaxed mb-8">
                Halaman yang Anda cari tidak ada, mungkin sudah dipindahkan, dihapus, atau URL yang Anda masukkan salah.
            </p>

            <!-- URL hint box -->
            <div class="bg-slate-900/60 border border-slate-800 rounded-xl px-4 py-3 mb-8 text-left">
                <p class="text-xs text-slate-500 font-mono mb-1">URL yang dicoba:</p>
                <p class="text-sm text-slate-300 font-mono truncate">{{ $page.url }}</p>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <button
                    @click="goBack"
                    class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 hover:border-slate-600 text-slate-300 hover:text-white font-semibold text-sm transition-all duration-200"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Kembali
                </button>
                
                <a
                    :href="route('admin.dashboard')"
                    class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl font-semibold text-sm text-white transition-all duration-200 hover:-translate-y-0.5"
                    style="background: linear-gradient(135deg, #4f46e5, #0284c7); box-shadow: 0 4px 15px rgba(79, 70, 229, 0.4);"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    Ke Dashboard
                </a>
            </div>

            <!-- Footer hint -->
            <p class="mt-8 text-xs text-slate-600">
                Veloxa ERP · Error Code 404
            </p>
        </div>
    </div>
</template>

<style scoped>
.grid-bg {
    background-image: 
        linear-gradient(rgba(148, 163, 184, 0.03) 1px, transparent 1px),
        linear-gradient(90deg, rgba(148, 163, 184, 0.03) 1px, transparent 1px);
    background-size: 60px 60px;
}

.animate-blob {
    animation: blob 7s infinite;
}
.animation-delay-2000 {
    animation-delay: 2s;
}
.animation-delay-4000 {
    animation-delay: 4s;
}

@keyframes blob {
    0%, 100% { transform: translate(0, 0) scale(1); }
    33% { transform: translate(20px, -20px) scale(1.05); }
    66% { transform: translate(-15px, 10px) scale(0.95); }
}

/* Glitch effect */
.glitch {
    position: relative;
}
.glitch::before,
.glitch::after {
    content: attr(data-text);
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, #818cf8, #38bdf8);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}
.glitch::before {
    left: 2px;
    text-shadow: -2px 0 #f43f5e;
    clip-path: polygon(0 0, 100% 0, 100% 45%, 0 45%);
    animation: glitch-top 0.3s linear;
}
.glitch::after {
    left: -2px;
    text-shadow: 2px 0 #06b6d4;
    clip-path: polygon(0 55%, 100% 55%, 100% 100%, 0 100%);
    animation: glitch-bottom 0.3s linear;
}

@keyframes glitch-top {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-3px); }
    75% { transform: translateX(3px); }
}
@keyframes glitch-bottom {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(3px); }
    75% { transform: translateX(-3px); }
}
</style>
