<script setup>
import { ref, computed, onMounted } from 'vue';
import { usePage, router, Link } from '@inertiajs/vue3';
import SidebarLinks from './SidebarLinks.vue';
import { Store, UserCog, LogOut } from 'lucide-vue-next'; 

const props = defineProps({ isOpen: Boolean, isLocked: Boolean });
const emit = defineEmits(['close', 'toggle-lock']);

const page = usePage();
const user = computed(() => page.props.auth.user);
const isProfileOpen = ref(false);
const isHovered = ref(false);
const scrollWrapper = ref(null);

const isExpanded = computed(() => props.isLocked || isHovered.value);

const handleScroll = () => { if (scrollWrapper.value) localStorage.setItem('sidebar-scroll-pos', scrollWrapper.value.scrollTop); };
onMounted(() => { const savedPos = localStorage.getItem('sidebar-scroll-pos'); if (savedPos && scrollWrapper.value) scrollWrapper.value.scrollTop = parseInt(savedPos, 10); });

const handleLogout = () => router.post(route('admin.logout'));
</script>

<template>
    <aside 
        @mouseenter="isHovered = true" @mouseleave="isHovered = false"
        class="fixed top-0 left-0 z-50 h-[100dvh] bg-brand border-r border-white/10 flex flex-col transition-all duration-300 ease-in-out shadow-2xl lg:shadow-none overflow-hidden"
        :class="[ isOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0', isExpanded ? 'w-64' : 'w-[76px]' ]"
    >
        <div class="h-16 flex items-center px-4 border-b border-white/10 flex-shrink-0 relative overflow-hidden">
            <Link :href="route('admin.dashboard')" class="flex items-center justify-start whitespace-nowrap overflow-hidden transition-all duration-300 ease-in-out" :class="isExpanded ? 'opacity-100' : 'opacity-100'">
                <div class="w-11 h-11 shrink-0 flex items-center justify-center transition-opacity hover:opacity-90">
                    <div class="w-9 h-9 bg-white/10 rounded-lg p-1.5 shadow-sm border border-white/5">
                        <img :src="$page.props.companyBranding?.logo_icon || '/images/TDS-favicon.png'" :alt="$page.props.companyBranding?.name || 'TDS'" class="w-full h-full object-contain">
                    </div>
                </div>
                <div class="transition-all duration-300 overflow-hidden flex flex-col items-start" :class="isExpanded ? 'opacity-100 ml-3 w-36' : 'opacity-0 ml-0 w-0'">
                    <span class="text-[13px] font-semibold text-white leading-none tracking-tight truncate w-full text-left">{{ $page.props.companyBranding?.name || 'Trois Dinamika Sentosa' }}</span>
                    <span class="text-[9px] uppercase tracking-widest text-slate-400 mt-1.5 font-medium leading-none truncate w-full text-left">Portal Internal</span>
                </div>
            </Link>

            <button 
                @click="emit('toggle-lock')" 
                class="absolute right-4 hidden lg:flex w-5 h-5 rounded-full border-2 border-slate-600 items-center justify-center transition-all duration-300 hover:border-blue-500 focus:outline-none bg-brand shadow-sm shrink-0"
                :class="isExpanded ? 'opacity-100' : 'opacity-0 scale-50 pointer-events-none'"
                v-tooltip.right="isLocked ? 'Lepas Sematan (Unpin)' : 'Sematkan Sidebar (Pin)'"
            >
                <div class="w-2 h-2 rounded-full transition-all duration-300" :class="isLocked ? 'bg-blue-500 scale-100' : 'bg-transparent scale-0'"></div>
            </button>
        </div>

        <div ref="scrollWrapper" @scroll="handleScroll" class="flex-1 flex flex-col overflow-y-auto pt-2 px-4 pb-8 [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]">
            <SidebarLinks :isCollapsed="!isExpanded" />
            <div class="mt-auto pt-12 flex justify-center items-center overflow-hidden shrink-0">
                <span class="font-mono font-medium text-slate-500 tracking-widest whitespace-nowrap transition-all duration-300" :class="isExpanded ? 'text-[9px] opacity-100' : 'text-[8px] opacity-70 scale-90'">
                    {{ isExpanded ? 'VERSION ' : 'V' }}{{ page.props.systemVersion || '2.5.8' }}
                </span>
            </div>
        </div>

        <div class="p-4 border-t border-white/10 bg-white/5 flex-shrink-0">
            <button @click="isProfileOpen = !isProfileOpen" class="flex items-center w-full rounded-lg hover:bg-white/10 transition-colors focus:outline-none overflow-hidden">
                <div class="w-11 h-11 shrink-0 flex items-center justify-center">
                    <img :src="user?.avatar_url" alt="Avatar" class="w-9 h-9 rounded-full ring-2 ring-slate-700 hover:ring-blue-500 transition-all object-cover">
                </div>
                <div class="transition-all duration-300 overflow-hidden items-start flex flex-col" :class="isExpanded ? 'opacity-100 ml-3 w-full' : 'opacity-0 ml-0 w-0'">
                    <p class="text-sm font-semibold text-white truncate w-full text-left">{{ user?.full_name }}</p>
                    <div class="text-[9px] font-semibold tracking-widest uppercase mt-0.5 flex items-center gap-1.5 text-blue-400">
                        <Store :size="12" /> {{ user?.isGlobal ? 'HQ' : (user?.branch?.code || 'CABANG') }}
                    </div>
                </div>
            </button>

            <Teleport to="body">
                <Transition
                    enter-active-class="transition-opacity duration-200 ease-out"
                    enter-from-class="opacity-0"
                    enter-to-class="opacity-100"
                    leave-active-class="transition-opacity duration-150 ease-in"
                    leave-from-class="opacity-100"
                    leave-to-class="opacity-0"
                >
                    <div v-if="isProfileOpen" @click="isProfileOpen = false" class="fixed inset-0 z-[100]"></div>
                </Transition>

                <Transition
                    enter-active-class="transition-all duration-200 ease-out origin-bottom-left"
                    enter-from-class="opacity-0 scale-90 translate-y-3"
                    enter-to-class="opacity-100 scale-100 translate-y-0"
                    leave-active-class="transition-all duration-150 ease-in origin-bottom-left"
                    leave-from-class="opacity-100 scale-100 translate-y-0"
                    leave-to-class="opacity-0 scale-90 translate-y-3"
                >
                    <div v-if="isProfileOpen" class="fixed bottom-20 left-4 w-56 bg-white divide-y divide-gray-100 dark:divide-gray-800 rounded-xl shadow-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 z-[101] overflow-hidden backdrop-blur-xl">
                        <div class="py-1">
                            <Link :href="route('admin.profile.edit')" @click="isProfileOpen = false" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-700 font-medium whitespace-nowrap transition-colors">
                                <UserCog :size="18" class="text-gray-400" /> Edit Profil
                            </Link>
                        </div>
                        <div class="py-1">
                            <button @click="handleLogout" class="w-full flex items-center gap-3 px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-900/30 font-semibold whitespace-nowrap transition-colors">
                                <LogOut :size="18" /> Keluar
                            </button>
                        </div>
                    </div>
                </Transition>
            </Teleport>
        </div>
    </aside>
</template>

