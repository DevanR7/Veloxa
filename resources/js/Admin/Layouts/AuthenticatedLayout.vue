<script setup>
import { ref, onMounted, onUnmounted, watch } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';
import Toast from 'primevue/toast';
import ConfirmDialog from 'primevue/confirmdialog';
import { CheckCircle2, XCircle, AlertTriangle, Info, X } from 'lucide-vue-next';
import Topbar from '../Components/Layout/Topbar.vue';
import Sidebar from '../Components/AdminSidebar.vue';
import HelpCenter from '../Components/UI/HelpCenter.vue';
import { getEchoInstance } from '@/echo';

const isSidebarOpen = ref(false);
const toggleSidebar = () => { isSidebarOpen.value = !isSidebarOpen.value; };

const isSidebarLocked = ref(true);

let pollTimer = null;
let echoAdminChannel = null;

const refreshSidebarBadges = () => {
    router.reload({ only: ['badges'], preserveScroll: true, preserveState: true });
};

onMounted(() => {
    const lockedState = localStorage.getItem('sidebar-locked');
    if (lockedState !== null) isSidebarLocked.value = lockedState === 'true';

    // Real-time Chat listener via Ably / Echo
    const echo = getEchoInstance();
    if (echo) {
        try {
            echoAdminChannel = echo.private('chat.admin')
                .listen('.ChatMessageSent', refreshSidebarBadges)
                .listen('ChatMessageSent', refreshSidebarBadges)
                .listen('App\\Events\\ChatMessageSent', refreshSidebarBadges);
        } catch (e) {
            console.warn('Gagal koneksi Echo admin sidebar channel:', e);
        }
    }

    // Polling fallback (setiap 15 detik) untuk lingkungan shared hosting / tanpa realtime socket
    pollTimer = setInterval(refreshSidebarBadges, 15000);
});

onUnmounted(() => {
    if (echoAdminChannel) {
        const echo = getEchoInstance();
        if (echo) echo.leave('chat.admin');
    }
    if (pollTimer) {
        clearInterval(pollTimer);
    }
});

const toggleSidebarLock = () => {
    isSidebarLocked.value = !isSidebarLocked.value;
    localStorage.setItem('sidebar-locked', isSidebarLocked.value);
};


</script>

<template>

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
        <HelpCenter />
    </div>
</template>
