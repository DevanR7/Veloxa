<script setup>
import { ref, onMounted, watch } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';
import Toast from 'primevue/toast';
import ConfirmDialog from 'primevue/confirmdialog';
import Topbar from '../Components/Layout/Topbar.vue';
import Sidebar from '../Components/AdminSidebar.vue';

const isSidebarOpen = ref(false);
const toggleSidebar = () => { isSidebarOpen.value = !isSidebarOpen.value; };

const isSidebarLocked = ref(true);

onMounted(() => {
    const lockedState = localStorage.getItem('sidebar-locked');
    if (lockedState !== null) isSidebarLocked.value = lockedState === 'true';
});

const toggleSidebarLock = () => {
    isSidebarLocked.value = !isSidebarLocked.value;
    localStorage.setItem('sidebar-locked', isSidebarLocked.value);
};

// Integrasi Notifikasi Toast Otomatis via Flash Message
const page = usePage();
const toast = useToast();

// Variabel untuk melacak pesan agar tidak muncul ganda saat partial reload
let lastFlashStr = '';

// Reset lastFlashStr setiap kali request baru dimulai agar toast bisa mentrigger ulang pesan yang sama
router.on('start', () => {
    lastFlashStr = '';
});

const showFlashMessages = () => {
    const flash = page.props.flash;
    if (!flash) return;

    // Cek apakah pesan flash ini sama dengan sebelumnya
    const currentFlashStr = JSON.stringify(flash);
    if (currentFlashStr === lastFlashStr) return;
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
});

watch(
    () => page.props.flash,
    () => {
        showFlashMessages();
    },
    { deep: true }
);
</script>

<template>
    <Toast position="top-right" :pt="{ root: { class: '!top-4 !right-4 md:!top-6 md:!right-6 !z-[9999]' } }" />
    <ConfirmDialog :style="{ width: '30rem' }" :breakpoints="{ '640px': '92vw' }" />

    <div class="h-[100dvh] overflow-hidden bg-gray-50 dark:bg-gray-900 font-sans antialiased text-gray-800 dark:text-gray-200 transition-colors duration-300 flex">
        
        <Sidebar 
            :isOpen="isSidebarOpen" 
            :isLocked="isSidebarLocked"
            @close="isSidebarOpen = false" 
            @toggle-lock="toggleSidebarLock"
        />

        <div 
            class="flex-1 transition-[margin] duration-300 ease-in-out flex flex-col h-[100dvh] w-full overflow-hidden"
            :class="isSidebarLocked ? 'lg:ml-64' : 'lg:ml-[76px]'"
        >
            <Topbar @toggle="toggleSidebar" />

            <main scroll-region class="p-4 md:p-6 flex-1 overflow-y-auto relative flex flex-col">
                <div class="flex-1">
                    <slot />
                </div>
                <footer class="mt-auto pt-6 pb-4 text-center text-xs text-gray-400 dark:text-gray-500">
                    Copyright &copy; {{ new Date().getFullYear() }} - Trois Dinamika Sentosa. All rights reserved.
                </footer>
            </main>
        </div>

        <div v-if="isSidebarOpen" @click="isSidebarOpen = false" class="fixed inset-0 bg-gray-900/50 dark:bg-gray-900/80 z-40 lg:hidden backdrop-blur-sm transition-opacity"></div>
    </div>
</template>
