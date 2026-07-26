<script setup>
import { ref, computed, onMounted } from 'vue';
import { usePage, router, Link } from '@inertiajs/vue3';
import SidebarLinks from './SidebarLinks.vue';
import { Building2, UserCog, LogOut } from 'lucide-vue-next'; 

const props = defineProps({ isOpen: Boolean, isLocked: Boolean });
const emit = defineEmits(['close', 'toggle-lock']);

const page = usePage();
const client = computed(() => page.props.auth.client || page.props.auth.user);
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
        class="fixed inset-y-0 left-0 z-50 flex flex-col transition-all duration-300 ease-in-out bg-slate-900 border-r border-slate-800 shadow-2xl overflow-hidden"
        :class="[
            isOpen ? 'translate-x-0 w-64' : '-translate-x-full lg:translate-x-0',
            isExpanded ? 'lg:w-64' : 'lg:w-[76px]'
        ]"
        @mouseenter="isHovered = true"
        @mouseleave="isHovered = false"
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
            
            <button 
                @click="emit('toggle-lock')" 
                class="absolute right-4 hidden lg:flex w-5 h-5 rounded-full border-2 border-slate-600 items-center justify-center transition-all duration-300 hover:border-blue-500 focus:outline-none bg-slate-900 shadow-sm shrink-0"
                :class="isExpanded ? 'opacity-100' : 'opacity-0 scale-50 pointer-events-none'"
                v-tooltip.right="isLocked ? 'Lepas Sematan (Unpin)' : 'Sematkan Sidebar (Pin)'"
            >
                <div class="w-2 h-2 rounded-full transition-all duration-300" :class="isLocked ? 'bg-blue-500 scale-100' : 'bg-transparent scale-0'"></div>
            </button>
        </div>

        <div ref="scrollWrapper" @scroll="handleScroll" class="flex-1 overflow-y-auto custom-scrollbar overflow-x-hidden py-4" :class="isExpanded ? 'px-3' : 'px-2 lg:px-4'">
            <SidebarLinks :isCollapsed="!isExpanded" />
        </div>

        <div class="p-4 border-t border-slate-800 bg-slate-900/50 flex-shrink-0">
            <button @click="isProfileOpen = !isProfileOpen" class="flex items-center w-full rounded-lg hover:bg-slate-800/60 transition-colors focus:outline-none overflow-hidden">
                <div class="w-11 h-11 shrink-0 flex items-center justify-center">
                    <img v-if="client?.avatar_url" :src="client.avatar_url" alt="Avatar" class="w-9 h-9 rounded-full ring-2 ring-slate-700 hover:ring-blue-500 transition-all object-cover">
                    <div v-else class="w-9 h-9 rounded-full ring-2 ring-slate-700 hover:ring-blue-500 transition-all bg-gradient-to-br from-slate-700 to-slate-800 flex items-center justify-center text-xs font-bold text-slate-200">
                        {{ getInitials(client?.full_name || client?.client_name || client?.name) }}
                    </div>
                </div>
                <div class="transition-all duration-300 overflow-hidden items-start flex flex-col" :class="isExpanded ? 'opacity-100 ml-3 w-full' : 'opacity-0 ml-0 w-0'">
                    <p class="text-sm font-semibold text-white truncate w-full text-left">{{ client?.full_name || client?.client_name || client?.name }}</p>
                    <div class="text-[9px] font-semibold tracking-widest uppercase mt-0.5 flex items-center gap-1.5 text-blue-400">
                        <Building2 :size="12" /> PORTAL KLIEN
                    </div>
                </div>
            </button>

            <Teleport to="body">
                <div v-if="isProfileOpen" @click="isProfileOpen = false" class="fixed inset-0 z-[100]"></div>
                <div v-if="isProfileOpen" class="fixed bottom-20 left-4 w-56 bg-slate-800 divide-y divide-slate-700/50 rounded-lg shadow-2xl border border-slate-700 z-[101] overflow-hidden transition-all duration-300 ease-in-out">
                    <div class="py-1">
                        <Link :href="route('client.profile.edit')" @click="isProfileOpen = false" class="flex items-center gap-3 px-4 py-2.5 text-sm text-slate-200 hover:bg-slate-700/50 font-medium whitespace-nowrap">
                            <UserCog :size="18" class="text-slate-400" /> Profil Klien
                        </Link>
                    </div>
                    <div class="py-1">
                        <button @click="handleLogout" class="w-full flex items-center gap-3 px-4 py-2.5 text-sm text-red-400 hover:bg-red-500/10 font-semibold whitespace-nowrap">
                            <LogOut :size="18" /> Keluar
                        </button>
                    </div>
                </div>
            </Teleport>
        </div>
    </aside>
</template>

