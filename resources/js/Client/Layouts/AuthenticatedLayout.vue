<script setup>
import { ref, onMounted } from 'vue';
import Topbar from '../Components/Layout/Topbar.vue';
import Sidebar from '../Components/ClientSidebar.vue';
import ClientHelpCenter from '../Components/UI/ClientHelpCenter.vue';

const isSidebarOpen = ref(false);
const toggleSidebar = () => { isSidebarOpen.value = !isSidebarOpen.value; };

const isSidebarLocked = ref(true);

onMounted(() => {
    const lockedState = localStorage.getItem('client-sidebar-locked');
    if (lockedState !== null) isSidebarLocked.value = lockedState === 'true';
});

const toggleSidebarLock = () => {
    isSidebarLocked.value = !isSidebarLocked.value;
    localStorage.setItem('client-sidebar-locked', isSidebarLocked.value);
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
        
        <ClientHelpCenter />
    </div>
</template>
