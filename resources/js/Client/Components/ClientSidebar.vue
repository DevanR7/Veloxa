<script setup>
import { ref, computed, onMounted } from 'vue';
import { usePage, router, Link } from '@inertiajs/vue3';
import SidebarLinks from './SidebarLinks.vue';
import { LogOut } from 'lucide-vue-next'; 

const props = defineProps({ isOpen: Boolean, isLocked: Boolean });
const emit = defineEmits(['close', 'toggle-lock']);

const page = usePage();
const client = computed(() => page.props.auth.client || page.props.auth.user); // Usually guard uses 'user' key or 'client' key
const isProfileOpen = ref(false);
const isHovered = ref(false);
const scrollWrapper = ref(null);

const isExpanded = computed(() => props.isLocked || isHovered.value);

const handleScroll = () => { if (scrollWrapper.value) localStorage.setItem('client-sidebar-scroll-pos', scrollWrapper.value.scrollTop); };
onMounted(() => { const savedPos = localStorage.getItem('client-sidebar-scroll-pos'); if (savedPos && scrollWrapper.value) scrollWrapper.value.scrollTop = parseInt(savedPos, 10); });

const handleLogout = () => router.post(route('client.logout'));

const getInitials = (name) => {
    if (!name) return '?';
    const words = name.trim().split(/\s+/);
    if (words.length >= 2) return (words[0][0] + words[1][0]).toUpperCase();
    return name.substring(0, 2).toUpperCase();
};
</script>

<template>
    <aside 
        class="fixed inset-y-0 left-0 z-50 flex flex-col transition-all duration-300 ease-in-out bg-slate-900 border-r border-slate-800 shadow-2xl"
        :class="[
            isOpen ? 'translate-x-0 w-64' : '-translate-x-full lg:translate-x-0',
            isExpanded ? 'lg:w-64' : 'lg:w-[76px]'
        ]"
        @mouseenter="isHovered = true"
        @mouseleave="isHovered = false; isProfileOpen = false"
    >
        <div class="h-16 flex items-center shrink-0 border-b border-slate-800/60 relative px-4" :class="isExpanded ? 'justify-between' : 'justify-center'">
            <Link :href="route('client.dashboard')" class="flex items-center gap-3 transition-opacity duration-300 overflow-hidden outline-none" :class="isExpanded ? 'w-full' : 'w-8'">
                <div class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center shrink-0 shadow-lg shadow-blue-500/30 font-bold text-white tracking-widest leading-none">
                    V
                </div>
                <div class="flex flex-col whitespace-nowrap transition-opacity duration-300" :class="isExpanded ? 'opacity-100' : 'opacity-0'">
                    <span class="text-sm font-bold text-white tracking-wide uppercase leading-tight">Portal Klien</span>
                </div>
            </Link>
            
            <button v-if="isExpanded" @click="emit('toggle-lock')" class="hidden lg:flex w-6 h-6 items-center justify-center rounded-md text-slate-500 hover:text-white hover:bg-slate-800 transition-colors">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="3" />
                    <path v-if="isLocked" d="M19 4v16l-7-4-7 4V4a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z" />
                    <path v-else d="M12 2v20 M2 12h20" stroke-dasharray="2 2" />
                </svg>
            </button>
        </div>

        <div ref="scrollWrapper" @scroll="handleScroll" class="flex-1 overflow-y-auto custom-scrollbar overflow-x-hidden py-4" :class="isExpanded ? 'px-3' : 'px-2 lg:px-4'">
            <SidebarLinks :isCollapsed="!isExpanded" />
        </div>

        <div class="mt-auto shrink-0 border-t border-slate-800/60 p-3 bg-slate-900/50">
            <div class="relative">
                <div v-show="isExpanded && isProfileOpen" class="absolute bottom-full left-0 w-full mb-2 bg-slate-800 border border-slate-700 rounded-lg shadow-xl overflow-hidden animate-in fade-in slide-in-from-bottom-2 duration-200">
                    <div class="p-3 border-b border-slate-700/50">
                        <p class="text-sm font-semibold text-white truncate">{{ client?.client_name || client?.name }}</p>
                        <p class="text-xs text-slate-400 truncate">{{ client?.email }}</p>
                    </div>
                    <div class="p-1">
                        <Link :href="route('client.profile.edit')" class="flex items-center gap-2 px-3 py-2 text-sm text-slate-300 hover:text-white hover:bg-slate-700/50 rounded-lg transition-colors">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            Profil Perusahaan
                        </Link>
                        <button @click="handleLogout" class="w-full flex items-center gap-2 px-3 py-2 text-sm text-red-400 hover:text-red-300 hover:bg-red-500/10 rounded-lg transition-colors text-left">
                            <LogOut size="16" /> Keluar
                        </button>
                    </div>
                </div>

                <button @click="isExpanded ? (isProfileOpen = !isProfileOpen) : handleLogout()" class="flex items-center w-full gap-3 p-2 rounded-lg transition-all duration-300 group focus:outline-none" :class="isProfileOpen ? 'bg-slate-800' : 'hover:bg-slate-800/50'">
                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-slate-700 to-slate-800 border border-slate-600/50 flex items-center justify-center shrink-0 overflow-hidden relative shadow-inner">
                        <img v-if="client?.avatar_url" :src="client.avatar_url" class="w-full h-full object-cover" />
                        <span v-else class="text-sm font-bold text-slate-300">{{ getInitials(client?.client_name || client?.name) }}</span>
                    </div>
                    <div class="flex flex-col flex-1 whitespace-nowrap overflow-hidden text-left transition-opacity duration-300" :class="isExpanded ? 'opacity-100' : 'opacity-0'">
                        <span class="text-sm font-semibold text-slate-200 truncate group-hover:text-white">{{ client?.client_name || client?.name }}</span>
                        <span class="text-xs text-slate-500 truncate group-hover:text-slate-400">Pengaturan</span>
                    </div>
                    <div v-if="isExpanded" class="shrink-0 text-slate-500 group-hover:text-white transition-colors">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="transition-transform duration-300" :class="isProfileOpen ? 'rotate-180' : ''"><path d="m6 9 6 6 6-6"/></svg>
                    </div>
                </button>
            </div>
        </div>
    </aside>
</template>

