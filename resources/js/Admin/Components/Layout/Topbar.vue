<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import LiveClock from '@/Components/UI/LiveClock.vue'; 

const emit = defineEmits(['toggle']);

const isDark = ref(false);
const isNotifOpen = ref(false);

const searchQuery = ref('');
const searchResults = ref({});
const isSearchLoading = ref(false);
const isSearchOpen = ref(false);
let searchTimeout;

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

onMounted(() => { initTheme(); });
onUnmounted(() => { clearTimeout(searchTimeout); });
</script>

<template>
    <nav class="sticky top-0 z-40 h-16 bg-white/80 backdrop-blur-md border-b border-gray-200 dark:bg-gray-900/80 dark:border-gray-800 transition-all duration-300">
        <div class="h-full px-4 md:px-6 flex items-center justify-between">
            
            <div class="flex items-center gap-3">
                <button @click="emit('toggle')" type="button" class="inline-flex items-center p-2 text-sm text-gray-500 rounded-lg lg:hidden hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800 transition-colors">
                    <span class="material-symbols-rounded text-2xl">menu</span>
                </button>
            </div>

            <div class="flex-1 max-w-md mx-4 lg:mx-8 hidden sm:block relative">
                <div class="relative w-full flex items-center">
                    <span class="material-symbols-rounded absolute left-3 text-gray-400 z-10" :class="{ 'animate-spin text-blue-600': isSearchLoading }">
                        {{ isSearchLoading ? 'sync' : 'search' }}
                    </span>
                    
                    <input 
                        type="text"
                        v-model="searchQuery" 
                        @input="fetchSearchResults"
                        @focus="isSearchOpen = searchQuery.length >= 2"
                        placeholder="Cari Invoice, Produk, Relasi..."
                        class="w-full pl-10 pr-10 py-2 text-sm text-gray-900 bg-gray-50 border border-transparent rounded-lg focus:ring-blue-600 focus:border-blue-600 focus:bg-white dark:bg-gray-800 dark:border-gray-700 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500 dark:focus:bg-gray-900 shadow-inner transition-all outline-none"
                        autocomplete="off"
                    />
                    
                    <button v-show="searchQuery.length > 0" @click="clearSearch" type="button" class="absolute right-3 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 z-10 focus:outline-none transition-colors">
                        <span class="material-symbols-rounded text-lg">close</span>
                    </button>
                </div>

                <Teleport to="body">
                    <div v-if="isSearchOpen" @click="isSearchOpen = false" class="fixed inset-0 z-[100]"></div>
                    <div v-if="isSearchOpen" class="fixed top-14 left-1/2 transform -translate-x-1/2 w-full max-w-md bg-white rounded-xl shadow-2xl border border-gray-100 dark:bg-gray-900 dark:border-gray-800 overflow-hidden z-[101]">
                        <ul v-if="Object.keys(searchResults).length > 0" class="max-h-96 overflow-y-auto py-2">
                            <template v-for="(group, category) in searchResults" :key="category">
                                <li class="px-4 py-1.5 text-[10px] font-bold text-gray-400 uppercase tracking-widest bg-gray-50 dark:bg-gray-800/50">{{ category }}</li>
                                <li v-for="item in group" :key="item.url">
                                    <Link :href="item.url" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 dark:hover:bg-gray-800 group transition-colors">
                                        <div class="w-8 h-8 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-500 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center transition-colors shrink-0">
                                            <span class="material-symbols-rounded text-[18px]">{{ item.icon }}</span>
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
                
                <div class="hidden md:block h-8 w-px bg-gray-200 dark:bg-gray-800 mx-2"></div>

                <button @click="toggleTheme" type="button" class="group flex items-center justify-center w-10 h-10 rounded-lg text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800 transition-colors">
                    <span v-if="!isDark" class="material-symbols-rounded text-xl transform transition-transform group-hover:rotate-12">dark_mode</span>
                    <span v-else class="material-symbols-rounded text-xl text-yellow-400 transform transition-transform group-hover:rotate-90">light_mode</span>
                </button>

                <button @click="isNotifOpen = !isNotifOpen" type="button" class="relative group flex items-center justify-center w-10 h-10 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-blue-600 dark:text-gray-400 dark:hover:bg-gray-800 transition-colors">
                    <span class="material-symbols-rounded text-[22px] group-hover:animate-pulse">notifications</span>
                </button>

                <Teleport to="body">
                    <div v-if="isNotifOpen" @click="isNotifOpen = false" class="fixed inset-0 z-[100]"></div>
                    <div v-if="isNotifOpen" class="fixed top-16 right-4 w-80 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-xl shadow-2xl z-[101] overflow-hidden">
                        <div class="px-4 py-3 bg-gray-50 dark:bg-gray-800/50 border-b border-gray-200 dark:border-gray-800 flex justify-between items-center">
                            <h3 class="font-bold text-sm flex items-center gap-2 text-gray-900 dark:text-white">
                                <span class="material-symbols-rounded text-blue-600 text-lg">campaign</span> Pengumuman
                            </h3>
                        </div>
                        <div class="p-4 text-center text-sm text-gray-500 opacity-60">
                            <span class="material-symbols-rounded text-4xl mb-2">notifications_paused</span>
                            <p>Belum ada pengumuman internal.</p>
                        </div>
                    </div>
                </Teleport>

            </div>
        </div>
    </nav>
</template>