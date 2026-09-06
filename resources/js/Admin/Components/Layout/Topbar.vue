<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import LiveClock from '@/Components/UI/LiveClock.vue'; 
import LanguageSwitcher from '@/Components/UI/LanguageSwitcher.vue'; 

// IMPORT PRIMEVUE POPOVER
import Popover from 'primevue/popover';

import { 
    Menu, Search, Loader2, X, Sun, Moon, Bell, Megaphone, BellOff, FileText, HelpCircle, MessageSquare
} from 'lucide-vue-next';
import * as Lucide from 'lucide-vue-next';

const emit = defineEmits(['toggle']);
const page = usePage();

const announcements = computed(() => page.props.announcements || []);
const unreadChatCount = computed(() => page.props.badges?.badgeUnreadChats || 0);

const isDark = ref(false);

// REF UNTUK MENGONTROL POPOVER PRIMEVUE
const notifPopover = ref();

const searchQuery = ref('');
const searchResults = ref({});
const isSearchLoading = ref(false);
const isSearchOpen = ref(false);
let searchTimeout;

const getIconComponent = (iconName) => {
    return Lucide[iconName] || FileText;
};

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

// Fungsi untuk membuka Popover Notifikasi PrimeVue
const toggleNotif = (event) => {
    notifPopover.value.toggle(event);
};

const fetchSearchResults = () => {
    if (searchQuery.value.length < 2) {
        searchResults.value = {};
        isSearchOpen.value = false;
        return;
    }
    isSearchLoading.value = true;
    clearTimeout(searchTimeout);

    searchTimeout = setTimeout(async () => {
        try {
            const response = await fetch(route('admin.global-search') + `?q=${encodeURIComponent(searchQuery.value)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();
            
            searchResults.value = data.reduce((acc, item) => {
                if (!acc[item.category]) acc[item.category] = [];
                acc[item.category].push(item);
                return acc;
            }, {});
            isSearchOpen.value = true;
        } catch (error) {
            console.error("Search error:", error);
        } finally {
            isSearchLoading.value = false;
        }
    }, 500);
};

const clearSearch = () => {
    searchQuery.value = '';
    searchResults.value = {};
    isSearchOpen.value = false;
};

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('id-ID', { 
        day: '2-digit', month: 'short', year: 'numeric' 
    });
};

const openAdminHelp = () => {
    window.dispatchEvent(new Event('open-admin-help'));
};

onMounted(() => { initTheme(); });
onUnmounted(() => { clearTimeout(searchTimeout); });
</script>

<template>
    <nav class="sticky top-0 z-40 h-16 bg-white/80 backdrop-blur-md border-b border-gray-200 dark:bg-gray-900/80 dark:border-gray-800 transition-all duration-300">
        <div class="h-full px-4 md:px-6 flex items-center justify-between">
            
            <div class="flex items-center gap-3">
                <button @click="emit('toggle')" type="button" class="inline-flex items-center p-2 text-sm text-gray-500 rounded-lg lg:hidden hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800 transition-colors">
                    <Menu :size="24" class="text-gray-500 dark:text-gray-400" />
                </button>
            </div>

            <div class="flex-1 max-w-md mx-4 lg:mx-8 hidden sm:block relative">
                <div class="relative w-full flex items-center">
                    <component :is="isSearchLoading ? Loader2 : Search" :size="18" class="absolute left-3 text-gray-400 z-10" :class="{ 'animate-spin text-blue-600': isSearchLoading }" />
                    <input type="text" v-model="searchQuery" @input="fetchSearchResults" @focus="isSearchOpen = searchQuery.length >= 2" placeholder="Cari Invoice, Produk, Relasi..." class="w-full pl-10 pr-10 py-2 text-sm text-gray-900 bg-gray-50 border border-transparent rounded-lg focus:ring-blue-600 focus:border-blue-600 focus:bg-white dark:bg-gray-800 dark:border-gray-700 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500 dark:focus:bg-gray-900 shadow-inner transition-all outline-none" autocomplete="off" />
                    <button v-show="searchQuery.length > 0" @click="clearSearch" type="button" class="absolute right-3 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 z-10 focus:outline-none transition-colors">
                        <X :size="18" />
                    </button>
                </div>

                <Teleport to="body">
                    <div v-if="isSearchOpen" @click="isSearchOpen = false" class="fixed inset-0 z-[100]"></div>
                    <div v-if="isSearchOpen" class="fixed top-14 left-1/2 transform -translate-x-1/2 w-full max-w-md bg-white rounded-lg shadow-2xl border border-gray-100 dark:bg-gray-900 dark:border-gray-800 overflow-hidden z-[101]">
                        <ul v-if="Object.keys(searchResults).length > 0" class="max-h-96 overflow-y-auto py-2 custom-scrollbar">
                            <template v-for="(group, category) in searchResults" :key="category">
                                <li class="px-4 py-1.5 text-[10px] font-bold text-gray-400 uppercase tracking-widest bg-gray-50 dark:bg-gray-800/50">{{ category }}</li>
                                <li v-for="item in group" :key="item.url">
                                    <Link :href="item.url" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 dark:hover:bg-gray-800 group transition-colors">
                                        <div class="w-8 h-8 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-500 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center transition-colors shrink-0">
                                            <component :is="getIconComponent(item.icon)" :size="18" />
                                        </div>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-200 group-hover:text-blue-600 dark:group-hover:text-white truncate">{{ item.label }}</span>
                                    </Link>
                                </li>
                            </template>
                        </ul>
                        <div v-else-if="!isSearchLoading" class="p-4 text-center text-sm text-gray-500">Tidak ditemukan hasil.</div>
                    </div>
                </Teleport>
            </div>

            <div class="flex items-center gap-2 sm:gap-4 relative">
                
                <LiveClock variant="simple" />
                <LanguageSwitcher />
                
                <div class="hidden md:block h-8 w-px bg-gray-200 dark:bg-gray-800 mx-2"></div>

                <button @click="toggleTheme" type="button" class="group flex items-center justify-center w-10 h-10 rounded-lg text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800 transition-colors">
                    <component :is="isDark ? Sun : Moon" :size="20" class="transform transition-transform" :class="isDark ? 'text-yellow-400 group-hover:rotate-90' : 'group-hover:rotate-12'" />
                </button>

                <button @click="toggleNotif" type="button" class="relative group flex items-center justify-center w-10 h-10 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-blue-600 dark:text-gray-400 dark:hover:bg-gray-800 transition-colors">
                    <Bell :size="20" class="group-hover:animate-pulse" />
                    <span v-if="announcements.length > 0" class="absolute top-2.5 right-2.5 w-2 h-2 bg-red-500 rounded-full border-2 border-white dark:border-gray-900"></span>
                </button>

                <Link :href="route('admin.chat.index')" class="relative group flex items-center justify-center w-10 h-10 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-indigo-600 dark:text-gray-400 dark:hover:bg-gray-800 transition-colors" title="Live Chat Center">
                    <MessageSquare :size="20" class="group-hover:scale-110 transition-transform" />
                    <span v-if="unreadChatCount > 0" class="absolute top-2.5 right-2.5 w-2.5 h-2.5 bg-rose-500 rounded-full border-2 border-white dark:border-gray-900 animate-pulse shadow-[0_0_8px_rgba(244,63,94,0.8)]"></span>
                </Link>

                <button @click="openAdminHelp" type="button" class="relative group flex items-center justify-center w-10 h-10 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-purple-600 dark:text-gray-400 dark:hover:bg-gray-800 transition-colors">
                    <HelpCircle :size="20" class="group-hover:scale-110 transition-transform" />
                </button>

                <Popover ref="notifPopover" :pt="{ content: { class: '!p-0 w-80' } }">
                    <div class="px-4 py-3 bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center rounded-t-md">
                        <h3 class="font-bold text-sm flex items-center gap-2 text-gray-900 dark:text-white">
                            <Megaphone :size="16" class="text-blue-600" /> Pengumuman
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
                        <p>Belum ada pengumuman terbaru.</p>
                    </div>
                </Popover>

            </div>
        </div>
    </nav>
</template>

