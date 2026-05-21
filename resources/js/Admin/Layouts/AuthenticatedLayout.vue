<script setup>
import { ref, onMounted, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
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

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) {
            toast.add({
                severity: 'success',
                summary: 'Berhasil',
                detail: flash.success,
                life: 4000,
            });
        }
        if (flash?.error) {
            toast.add({
                severity: 'error',
                summary: 'Gagal',
                detail: flash.error,
                life: 5000,
            });
        }
        if (flash?.message) {
            toast.add({
                severity: 'info',
                summary: 'Info',
                detail: flash.message,
                life: 4000,
            });
        }
    },
    { deep: true, immediate: true }
);
</script>

<template>
    <!-- PrimeVue Toast & ConfirmDialog Components -->
    <Toast position="top-right" />
    <ConfirmDialog />

    <div class="min-h-[100dvh] bg-gray-50 dark:bg-gray-900 font-sans antialiased text-gray-800 dark:text-gray-200 transition-colors duration-300 flex">
        
        <Sidebar 
            :isOpen="isSidebarOpen" 
            :isLocked="isSidebarLocked"
            @close="isSidebarOpen = false" 
            @toggle-lock="toggleSidebarLock"
        />

        <div 
            class="flex-1 transition-[margin] duration-300 ease-in-out flex flex-col min-h-[100dvh] w-full overflow-hidden"
            :class="isSidebarLocked ? 'lg:ml-64' : 'lg:ml-[76px]'"
        >
            <Topbar @toggle="toggleSidebar" />

            <main scroll-region class="p-4 md:p-6 flex-1 overflow-y-auto">
                <slot />
            </main>

            <footer class="mt-auto pt-6 pb-4 text-center text-xs text-gray-400 dark:text-gray-500">
                Copyright &copy; {{ new Date().getFullYear() }} - Trois Dinamika Sentosa. All rights reserved.
            </footer>
        </div>

        <div v-if="isSidebarOpen" @click="isSidebarOpen = false" class="fixed inset-0 bg-gray-900/50 dark:bg-gray-900/80 z-40 lg:hidden backdrop-blur-sm transition-opacity"></div>
    </div>
</template>