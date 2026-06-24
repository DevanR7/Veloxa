<script setup>
import { watch, onMounted, onUnmounted } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';
import Toast from 'primevue/toast';
import ConfirmDialog from 'primevue/confirmdialog';
import { CheckCircle2, XCircle, AlertTriangle, Info, X } from 'lucide-vue-next';

// Integrasi Notifikasi Toast Otomatis via Flash Message
const page = usePage();
const toast = useToast();

// Variabel untuk melacak pesan agar tidak muncul ganda saat navigasi "Back" 
// atau saat layout re-render. Karena diletakkan secara global,
// toast tidak akan mati / terputus ketika pindah halaman.
let lastFlashStr = '';
let removeErrorListener = null;

// Kita hapus listener router.on('start') yang mereset lastFlashStr = ''
// Ini akan mencegah Inertia menampilkan ulang Toast lama saat user klik tombol Back browser,
// karena flash messages dari history state akan sama persis dengan lastFlashStr.

const showFlashMessages = () => {
    const flash = page.props.flash;
    if (!flash) return;

    // Cek apakah pesan flash ini sama dengan sebelumnya
    const currentFlashStr = JSON.stringify(flash);
    if (currentFlashStr === lastFlashStr) return;
    
    // Simpan pesan saat ini agar tidak tereksekusi dua kali untuk string flash yg sama
    lastFlashStr = currentFlashStr;

    if (flash.success) {
        toast.add({ severity: 'success', summary: 'Berhasil', detail: flash.success, life: 4000 });
    }
    if (flash.error) {
        toast.add({ severity: 'error', summary: 'Gagal', detail: flash.error, life: 5000 });
    }
    if (flash.message) {
        toast.add({ severity: 'info', summary: 'Info', detail: flash.message, life: 4000 });
    }
};

onMounted(() => {
    showFlashMessages();

    // Listener untuk error validasi form dari backend (Inertia)
    removeErrorListener = router.on('error', (errors) => {
        if (errors && Object.keys(errors).length > 0) {
            const firstError = Object.values(errors)[0];
            toast.add({ 
                severity: 'warn', 
                summary: 'Peringatan Form', 
                detail: firstError ? `${firstError} (Cek isian form bertanda merah)` : 'Silakan lengkapi data formulir yang bertanda merah.', 
                life: 5000 
            });
        }
    });

    // Override native window.alert to use PrimeVue Toast globally
    window.alert = (message) => {
        toast.add({ severity: 'warn', summary: 'Peringatan', detail: message, life: 5000 });
    };
});

onUnmounted(() => {
    if (removeErrorListener) removeErrorListener();
});

watch(
    () => page.props.flash,
    () => {
        showFlashMessages();
    },
    { deep: true }
);

// Reset lastFlashStr HANYA ketika sukses visit halaman baru TANPA pesan flash.
// Sehingga jika nantinya user mensubmit form yang gagal dan menghasilkan pesan error yg sama persis, 
// toast tetap bisa dimunculkan.
router.on('success', (event) => {
    // page.props.flash di event detail
    const flash = event.detail.page.props.flash;
    if (!flash || (!flash.success && !flash.error && !flash.message)) {
        lastFlashStr = '';
    }
});
</script>

<template>
    <Toast position="top-right" :pt="{ 
        root: { class: '!top-4 !right-4 md:!top-6 md:!right-6 !z-[9999]' },
        message: { class: '!bg-transparent !border-0 !shadow-none !p-0 !mb-3 overflow-visible' }
    }">
        <template #container="{ message, closeCallback }">
            <div 
                class="flex flex-col relative w-full max-w-sm rounded-xl border border-gray-200/80 dark:border-gray-800/80 bg-white dark:bg-slate-900 shadow-2xl p-4 overflow-hidden group transition-all duration-300 animate-fade-in"
                :class="{
                    'border-l-4 border-l-emerald-500': message.severity === 'success',
                    'border-l-4 border-l-rose-500': message.severity === 'error',
                    'border-l-4 border-l-amber-500': message.severity === 'warn',
                    'border-l-4 border-l-blue-500': message.severity === 'info'
                }"
            >
                <div class="flex items-start gap-3">
                    <!-- Icon -->
                    <div class="flex-shrink-0 mt-0.5">
                        <CheckCircle2 v-if="message.severity === 'success'" class="w-5 h-5 text-emerald-500" />
                        <XCircle v-else-if="message.severity === 'error'" class="w-5 h-5 text-rose-500" />
                        <AlertTriangle v-else-if="message.severity === 'warn'" class="w-5 h-5 text-amber-500" />
                        <Info v-else class="w-5 h-5 text-blue-500" />
                    </div>

                    <!-- Text -->
                    <div class="flex-1 min-w-0 pr-2">
                        <h4 class="text-sm font-semibold text-gray-900 dark:text-white leading-tight">
                            {{ message.summary }}
                        </h4>
                        <p class="text-xs text-gray-600 dark:text-gray-300 mt-1 leading-relaxed break-words">
                            {{ message.detail }}
                        </p>
                    </div>

                    <!-- Close button -->
                    <button 
                        type="button" 
                        class="flex-shrink-0 text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300 transition-colors p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-slate-800" 
                        @click="closeCallback"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <!-- Loading Bar / Timer -->
                <div 
                    class="absolute bottom-0 left-0 h-[3px] animate-toast-progress" 
                    :class="{
                        'bg-emerald-500': message.severity === 'success',
                        'bg-rose-500': message.severity === 'error',
                        'bg-amber-500': message.severity === 'warn',
                        'bg-blue-500': message.severity === 'info'
                    }"
                    :style="{ animationDuration: (message.life || 3000) + 'ms' }"
                ></div>
            </div>
        </template>
    </Toast>
    <ConfirmDialog :style="{ width: '30rem' }" :breakpoints="{ '640px': '92vw' }" />
</template>
