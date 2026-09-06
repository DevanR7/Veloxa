<script setup>
import { ref, onMounted, computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import LiveClock from '@/Components/UI/LiveClock.vue'; 
import LanguageSwitcher from '@/Components/UI/LanguageSwitcher.vue'; 

// IMPORT PRIMEVUE POPOVER
import Popover from 'primevue/popover';

import { Menu, Sun, Moon, Bell, Megaphone, BellOff, HelpCircle, MessageSquare } from 'lucide-vue-next';

const emit = defineEmits(['toggle']);
const page = usePage();

const announcements = computed(() => page.props.announcements || []);

const isDark = ref(false);

const notifPopover = ref();

const initTheme = () => {
    if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        isDark.value = true;
        document.documentElement.classList.add('dark');
    }
};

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

const toggleNotif = (event) => {
    notifPopover.value.toggle(event);
};

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('id-ID', { 
        day: '2-digit', month: 'short', year: 'numeric' 
    });
};

const openClientHelp = () => {
    window.dispatchEvent(new Event('open-client-help'));
};

onMounted(() => { initTheme(); });
</script>

<template>
    <nav class="sticky top-0 z-40 h-16 bg-white/80 backdrop-blur-md border-b border-gray-200 dark:bg-gray-900/80 dark:border-gray-800 transition-all duration-300">
        <div class="h-full px-4 md:px-6 flex items-center justify-between">
            
            <div class="flex items-center gap-3">
                <button @click="emit('toggle')" type="button" class="inline-flex items-center p-2 text-sm text-gray-500 rounded-lg lg:hidden hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800 transition-colors">
                    <Menu :size="24" class="text-gray-500 dark:text-gray-400" />
                </button>
            </div>

            <!-- Global search for client removed to keep it simple, can be added later if needed -->
            <div class="flex-1 hidden sm:block"></div>

            <div class="flex items-center gap-2 sm:gap-4 relative">
                
                <LiveClock variant="simple" />
                <LanguageSwitcher />
                
                <div class="hidden md:block h-8 w-px bg-gray-200 dark:bg-gray-800 mx-2"></div>

                <button @click="toggleTheme" type="button" class="group flex items-center justify-center w-10 h-10 rounded-lg text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800 transition-colors" title="Beralih Mode Gelap/Terang">
                    <component :is="isDark ? Sun : Moon" :size="20" class="transform transition-transform" :class="isDark ? 'text-yellow-400 group-hover:rotate-90' : 'group-hover:rotate-12'" />
                </button>

                <button @click="toggleNotif" type="button" class="relative group flex items-center justify-center w-10 h-10 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-blue-600 dark:text-gray-400 dark:hover:bg-gray-800 transition-colors" title="Pemberitahuan">
                    <Bell :size="20" class="group-hover:animate-pulse" />
                    <span v-if="announcements.length > 0" class="absolute top-2.5 right-2.5 w-2 h-2 bg-red-500 rounded-full border-2 border-white dark:border-gray-900"></span>
                </button>

                <Link :href="route('client.chat.index')" class="relative group flex items-center justify-center w-10 h-10 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-indigo-600 dark:text-gray-400 dark:hover:bg-gray-800 transition-colors" title="Live Chat Support">
                    <MessageSquare :size="20" class="group-hover:scale-110 transition-transform" />
                </Link>

                <button @click="openClientHelp" type="button" class="relative group flex items-center justify-center w-10 h-10 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-purple-600 dark:text-gray-400 dark:hover:bg-gray-800 transition-colors" title="Pusat Bantuan Klien">
                    <HelpCircle :size="20" class="group-hover:scale-110 transition-transform" />
                </button>

                <Popover ref="notifPopover" :pt="{ content: { class: '!p-0 w-80' } }">
                    <div class="px-4 py-3 bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center rounded-t-md">
                        <h3 class="font-bold text-sm flex items-center gap-2 text-gray-900 dark:text-white">
                            <Megaphone :size="16" class="text-blue-600" /> Pemberitahuan
                        </h3>
                        <span v-if="announcements.length > 0" class="text-[10px] font-bold bg-blue-100 text-blue-600 px-2 py-0.5 rounded-full dark:bg-blue-900/50 dark:text-blue-400">{{ announcements.length }} Baru</span>
                    </div>
                    
                    <div v-if="announcements.length > 0" class="max-h-80 overflow-y-auto custom-scrollbar">
                        <div v-for="item in announcements" :key="item.id" class="p-4 border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors last:border-0">
                            <h4 class="text-sm font-bold text-gray-800 dark:text-gray-100 mb-1 leading-tight">{{ item.title || 'Pengumuman Sistem' }}</h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400 line-clamp-2 leading-relaxed">{{ item.content }}</p>
                            <span class="text-[10px] text-blue-500 dark:text-blue-400 mt-2 block font-semibold tracking-wide">{{ formatDate(item.created_at) }}</span>
                        </div>
                    </div>
                    
                    <div v-else class="p-6 text-center text-sm text-gray-500 opacity-60 flex flex-col items-center">
                        <BellOff :size="36" class="mb-3 text-gray-300 dark:text-gray-600" />
                        <p>Belum ada pemberitahuan.</p>
                    </div>
                </Popover>

            </div>
        </div>
    </nav>
</template>
