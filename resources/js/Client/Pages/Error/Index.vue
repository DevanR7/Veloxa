<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { ref, onMounted, computed } from 'vue';

const props = defineProps({
    status: {
        type: Number,
        default: 404
    }
});

const glitchActive = ref(false);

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
        window.location.href = route('client.dashboard');
    }
};

const title = computed(() => {
    return {
        503: 'Layanan Tidak Tersedia',
        500: 'Kesalahan Server Internal',
        404: 'Halaman Tidak Ditemukan',
        403: 'Akses Ditolak',
        401: 'Tidak Diizinkan',
        419: 'Sesi Telah Berakhir',
        429: 'Terlalu Banyak Permintaan'
    }[props.status] || 'Terjadi Kesalahan';
});

const description = computed(() => {
    return {
        503: 'Maaf, layanan sedang tidak tersedia. Kami sedang melakukan pemeliharaan.',
        500: 'Maaf, terjadi kesalahan pada server kami. Silakan coba beberapa saat lagi.',
        404: 'Halaman yang Anda cari tidak ada, mungkin sudah dipindahkan, dihapus, atau URL yang Anda masukkan salah.',
        403: 'Maaf, Anda tidak memiliki izin untuk mengakses halaman ini.',
        401: 'Anda harus login untuk mengakses halaman ini.',
        419: 'Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan muat ulang halaman dan login kembali.',
        429: 'Anda telah mengirimkan terlalu banyak permintaan dalam waktu singkat. Silakan tunggu sebentar.'
    }[props.status] || 'Terjadi kesalahan sistem yang tidak diketahui.';
});

const pageUrl = computed(() => usePage().url);
</script>

<template>
    <Head :title="title" />

    <div class="min-h-screen flex items-center justify-center bg-gray-950 relative overflow-hidden font-sans">
        
        <!-- Background blobs -->
        <div class="absolute inset-0 overflow-hidden pointer-events-none">
            <div class="absolute -top-40 -left-40 w-96 h-96 rounded-full opacity-10 blur-3xl animate-blob transition-colors duration-1000"
                :class="status === 500 ? 'bg-red-600' : (status === 403 ? 'bg-orange-600' : 'bg-blue-600')"></div>
            <div class="absolute top-1/2 -right-40 w-80 h-80 bg-sky-500 rounded-full opacity-10 blur-3xl animate-blob animation-delay-2000 transition-colors duration-1000"
                :class="status === 500 ? 'bg-rose-500' : 'bg-sky-500'"></div>
            <div class="absolute -bottom-40 left-1/3 w-72 h-72 rounded-full opacity-10 blur-3xl animate-blob animation-delay-4000 transition-colors duration-1000"
                :class="status === 500 ? 'bg-orange-500' : 'bg-indigo-600'"></div>
        </div>

        <!-- Grid overlay -->
        <div class="absolute inset-0 grid-bg pointer-events-none opacity-30"></div>

        <!-- Main Content -->
        <div class="relative z-10 text-center px-6 max-w-lg w-full">
            
            <!-- Error number with glitch effect -->
            <div class="relative mb-2 select-none">
                <h1
                    class="text-[9rem] sm:text-[12rem] font-black leading-none tracking-tighter transition-all duration-100"
                    :class="glitchActive ? 'glitch' : ''"
                    :data-text="status"
                    style="background: linear-gradient(135deg, #38bdf8, #2563eb); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"
                >
                    {{ status }}
                </h1>
            </div>

            <!-- Divider line -->
            <div class="flex items-center gap-3 mb-6">
                <div class="flex-1 h-px bg-gradient-to-r from-transparent via-slate-700 to-transparent"></div>
                <span class="text-slate-500 text-xs font-mono tracking-widest uppercase">{{ title }}</span>
                <div class="flex-1 h-px bg-gradient-to-r from-transparent via-slate-700 to-transparent"></div>
            </div>

            <!-- Icon based on status -->
            <div class="mb-5">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-lg bg-slate-800/80 border border-slate-700/50 shadow-xl">
                    <svg v-if="status === 404" class="w-8 h-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <svg v-else-if="status === 403 || status === 401" class="w-8 h-8 text-orange-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                    </svg>
                    <svg v-else-if="status === 500 || status === 503" class="w-8 h-8 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <svg v-else class="w-8 h-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
            </div>

            <h2 class="text-2xl font-bold text-white mb-3">{{ title }}</h2>
            <p class="text-slate-400 text-sm leading-relaxed mb-8">
                {{ description }}
            </p>

            <!-- URL hint box -->
            <div class="bg-slate-900/60 border border-slate-800 rounded-lg px-4 py-3 mb-8 text-left">
                <p class="text-xs text-slate-500 font-mono mb-1">URL yang dicoba:</p>
                <p class="text-sm text-slate-300 font-mono truncate">{{ pageUrl }}</p>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <button
                    @click="goBack"
                    class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 hover:border-slate-600 text-slate-300 hover:text-white font-semibold text-sm transition-all duration-200 cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Kembali
                </button>
                
                <a
                    :href="route('client.dashboard')"
                    class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-lg font-semibold text-sm text-white transition-all duration-200 hover:-translate-y-0.5 cursor-pointer"
                    style="background: linear-gradient(135deg, #2563eb, #1d4ed8); box-shadow: 0 4px 15px rgba(37, 99, 235, 0.4);"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    Ke Dashboard Klien
                </a>
            </div>

            <!-- Footer hint -->
            <p class="mt-8 text-xs text-slate-600">
                Veloxa ERP Client Portal · Error Code {{ status }}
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
    background: linear-gradient(135deg, #38bdf8, #2563eb);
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
