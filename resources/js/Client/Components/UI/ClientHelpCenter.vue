<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { 
    X, BookOpen, Search, LayoutDashboard, ShoppingCart, 
    Receipt, CreditCard, UserCog, Building, ChevronLeft,
    FileText, RefreshCw, ClipboardList, Layers, MessageSquare,
    FileEdit, History
} from 'lucide-vue-next';

// IMPORT INDIVIDUAL MODULAR HELP COMPONENTS
import ClientDashboardHelp from './ClientHelpPartials/ClientDashboardHelp.vue';
import ClientOrdersHelp from './ClientHelpPartials/ClientOrdersHelp.vue';
import ClientOrderDetailHelp from './ClientHelpPartials/ClientOrderDetailHelp.vue';
import ClientOrderChangeRequestHelp from './ClientHelpPartials/ClientOrderChangeRequestHelp.vue';
import ClientSalesOrdersHelp from './ClientHelpPartials/ClientSalesOrdersHelp.vue';
import ClientInvoicesHelp from './ClientHelpPartials/ClientInvoicesHelp.vue';
import ClientBulkPaymentHelp from './ClientHelpPartials/ClientBulkPaymentHelp.vue';
import ClientProfileHelp from './ClientHelpPartials/ClientProfileHelp.vue';
import ClientCompanySwitcherHelp from './ClientHelpPartials/ClientCompanySwitcherHelp.vue';
import ClientSalesQuotationsHelp from './ClientHelpPartials/ClientSalesQuotationsHelp.vue';
import ClientChatHelp from './ClientHelpPartials/ClientChatHelp.vue';
import ClientActivityLogsHelp from './ClientHelpPartials/ClientActivityLogsHelp.vue';

const helpComponents = {
    dashboard: ClientDashboardHelp,
    chat: ClientChatHelp,
    client_orders: ClientOrdersHelp,
    client_order_detail: ClientOrderDetailHelp,
    client_order_change: ClientOrderChangeRequestHelp,
    sales_orders: ClientSalesOrdersHelp,
    sales_quotations: ClientSalesQuotationsHelp,
    invoices: ClientInvoicesHelp,
    bulk_payments: ClientBulkPaymentHelp,
    profile: ClientProfileHelp,
    company_switcher: ClientCompanySwitcherHelp,
    activity_logs: ClientActivityLogsHelp
};

const isOpen = ref(false);
const searchQuery = ref('');
const selectedModuleKey = ref(null);
const activeCategoryFilter = ref('Semua');

const modules = [
    {
        key: 'dashboard',
        title: 'Dashboard Portal Klien',
        category: 'Utama',
        icon: LayoutDashboard,
        routes: ['client.dashboard'],
        color: 'text-blue-600 dark:text-blue-400',
        bg: 'bg-blue-100 dark:bg-blue-900/30'
    },
    {
        key: 'chat',
        title: 'Pusat Pesan & Bantuan Langsung (Chat)',
        category: 'Utama',
        icon: MessageSquare,
        routes: ['client.chat.*'],
        color: 'text-blue-600 dark:text-blue-400',
        bg: 'bg-blue-100 dark:bg-blue-900/30'
    },
    {
        key: 'sales_quotations',
        title: 'Penawaran Harga Resmi (Sales Quotation)',
        category: 'Pesanan',
        icon: FileEdit,
        routes: ['client.sales-quotations.*'],
        color: 'text-violet-600 dark:text-violet-400',
        bg: 'bg-violet-100 dark:bg-violet-900/30'
    },
    {
        key: 'client_orders',
        title: 'Pesanan Online (E-Procurement)',
        category: 'Pesanan',
        icon: ShoppingCart,
        routes: ['client.client-orders.index', 'client.client-orders.create', 'client.client-orders.trashed'],
        color: 'text-blue-600 dark:text-blue-400',
        bg: 'bg-blue-100 dark:bg-blue-900/30'
    },
    {
        key: 'client_order_detail',
        title: 'Detail & Aksi Pesanan',
        category: 'Pesanan',
        icon: FileText,
        routes: ['client.client-orders.show', 'client.client-orders.edit'],
        color: 'text-indigo-600 dark:text-indigo-400',
        bg: 'bg-indigo-100 dark:bg-indigo-900/30'
    },
    {
        key: 'client_order_change',
        title: 'Pengajuan Perubahan Pesanan',
        category: 'Pesanan',
        icon: RefreshCw,
        routes: ['client.client-orders.requestChange.*', 'client.sales-orders.requestChange.*'],
        color: 'text-orange-600 dark:text-orange-400',
        bg: 'bg-orange-100 dark:bg-orange-900/30'
    },
    {
        key: 'sales_orders',
        title: 'Pesanan dari Tim Sales',
        category: 'Pesanan',
        icon: ClipboardList,
        routes: ['client.sales-orders.index', 'client.sales-orders.show'],
        color: 'text-emerald-600 dark:text-emerald-400',
        bg: 'bg-emerald-100 dark:bg-emerald-900/30'
    },
    {
        key: 'invoices',
        title: 'Invoice & Tagihan',
        category: 'Keuangan',
        icon: Receipt,
        routes: ['client.invoices.index', 'client.invoices.show'],
        color: 'text-emerald-600 dark:text-emerald-400',
        bg: 'bg-emerald-100 dark:bg-emerald-900/30'
    },
    {
        key: 'bulk_payments',
        title: 'Pembayaran Massal (Bulk)',
        category: 'Keuangan',
        icon: Layers,
        routes: ['client.invoices.bulkPay.*', 'client.bulk-payments.*'],
        color: 'text-violet-600 dark:text-violet-400',
        bg: 'bg-violet-100 dark:bg-violet-900/30'
    },
    {
        key: 'profile',
        title: 'Pengaturan Profil & Akun',
        category: 'Akun',
        icon: UserCog,
        routes: ['client.profile.*'],
        color: 'text-sky-600 dark:text-sky-400',
        bg: 'bg-sky-100 dark:bg-sky-900/30'
    },
    {
        key: 'company_switcher',
        title: 'Pindah Perusahaan (Multi-Tenant)',
        category: 'Akun',
        icon: Building,
        routes: ['client.select-company', 'client.switch-company'],
        color: 'text-teal-600 dark:text-teal-400',
        bg: 'bg-teal-100 dark:bg-teal-900/30'
    },
    {
        key: 'activity_logs',
        title: 'Jejak Rekam Aktivitas (Audit Logs)',
        category: 'Akun',
        icon: History,
        routes: ['client.activity-logs.*'],
        color: 'text-amber-600 dark:text-amber-400',
        bg: 'bg-amber-100 dark:bg-amber-900/30'
    }
];

const getActiveModuleKey = () => {
    for (const mod of modules) {
        for (const routePattern of mod.routes) {
            if (typeof route !== 'undefined' && route().current(routePattern)) {
                return mod.key;
            }
        }
    }
    return null;
};

const openHelp = () => {
    isOpen.value = true;
    const activeKey = getActiveModuleKey();
    selectedModuleKey.value = activeKey;
};

const closeHelp = () => {
    isOpen.value = false;
};

const selectModule = (key) => {
    selectedModuleKey.value = key;
};

const goBack = () => {
    selectedModuleKey.value = null;
};

// Filtered modules grouped by category and filter tab
const filteredGroups = computed(() => {
    const query = searchQuery.value.toLowerCase().trim();
    const groups = {};

    modules.forEach(mod => {
        const matchesQuery = mod.title.toLowerCase().includes(query) || 
                             mod.category.toLowerCase().includes(query);
        const matchesTab = activeCategoryFilter.value === 'Semua' || mod.category === activeCategoryFilter.value;
        
        if (matchesTab && (!query || matchesQuery)) {
            if (!groups[mod.category]) {
                groups[mod.category] = [];
            }
            groups[mod.category].push(mod);
        }
    });

    return groups;
});

// Selected module object helper
const currentModule = computed(() => {
    return modules.find(m => m.key === selectedModuleKey.value) || null;
});

const handleKeydown = (e) => {
    if (e.key === 'Escape') closeHelp();
};

onMounted(() => {
    window.addEventListener('open-client-help', openHelp);
    window.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    window.removeEventListener('open-client-help', openHelp);
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Teleport to="body">
        <div class="relative z-[100]" aria-labelledby="client-help-title" role="dialog" aria-modal="true" :class="{ 'pointer-events-none': !isOpen }">
            <!-- Backdrop Gelap -->
            <transition
                enter-active-class="ease-in-out duration-300"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="ease-in-out duration-300"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div v-show="isOpen" class="fixed inset-0 bg-gray-900/80 backdrop-blur-sm transition-opacity" @click="closeHelp"></div>
            </transition>

            <div class="fixed inset-0 overflow-hidden pointer-events-none">
                <div class="absolute inset-0 overflow-hidden">
                    <div class="pointer-events-none fixed inset-y-0 right-0 flex max-w-full pl-10 sm:pl-16">
                        <!-- Panel Slide Over -->
                        <transition
                            enter-active-class="transform transition ease-in-out duration-300 sm:duration-500"
                            enter-from-class="translate-x-full"
                            enter-to-class="translate-x-0"
                            leave-active-class="transform transition ease-in-out duration-300 sm:duration-500"
                            leave-from-class="translate-x-0"
                            leave-to-class="translate-x-full"
                        >
                            <div v-show="isOpen" class="pointer-events-auto w-full max-w-lg shadow-2xl border-0 ring-0">
                                <div class="flex h-full flex-col bg-white dark:bg-zinc-900 overflow-hidden border-0">
                                    
                                    <!-- Header Drawer -->
                                    <div class="bg-slate-900 dark:bg-slate-950 px-5 py-6 sm:px-8 border-b border-slate-800 shrink-0 flex items-center justify-between shadow-md relative overflow-hidden">
                                        <div class="absolute -top-10 -right-10 w-32 h-32 bg-slate-850 rounded-full blur-2xl opacity-40"></div>
                                        
                                        <div class="flex items-center gap-4 relative z-10">
                                            <div class="flex items-center justify-center w-12 h-12 rounded-lg bg-slate-850 text-white border border-slate-700 shadow-inner">
                                                <BookOpen class="text-blue-400" :size="24" />
                                            </div>
                                            <div>
                                                <h2 class="text-xl font-black text-white tracking-tight" id="client-help-title">
                                                    Pusat Bantuan
                                                </h2>
                                                <p class="text-sm text-slate-400 mt-0.5 font-medium">Panduan & Logika Portal Klien</p>
                                            </div>
                                        </div>
                                        
                                        <div class="ml-3 flex items-center relative z-10">
                                            <button type="button" @click="closeHelp" class="relative flex items-center justify-center w-8 h-8 rounded-lg text-slate-400 hover:text-red-400 focus:outline-none focus:ring-2 focus:ring-slate-700 bg-slate-800 hover:bg-slate-750 transition-all cursor-pointer">
                                                <span class="sr-only">Tutup</span>
                                                <X :size="20" />
                                            </button>
                                        </div>
                                    </div>

                                    <!-- MAIN VIEW: DIRECTORY LIST / SEARCH -->
                                    <div v-if="!selectedModuleKey" class="relative flex-1 flex flex-col overflow-hidden bg-gray-50 dark:bg-zinc-900">
                                        <!-- Search Bar -->
                                        <div class="p-4 border-b border-gray-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50 shrink-0">
                                            <div class="relative">
                                                <Search class="absolute left-3.5 top-1/2 transform -translate-y-1/2 text-gray-400 dark:text-gray-500" :size="18" />
                                                <input 
                                                    v-model="searchQuery" 
                                                    type="text" 
                                                    placeholder="Cari penjelasan modul..." 
                                                    class="w-full pl-10 pr-4 py-2.5 text-sm rounded-lg border border-gray-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:text-white transition-all outline-none"
                                                />
                                                <button 
                                                    v-if="searchQuery" 
                                                    @click="searchQuery = ''" 
                                                    type="button" 
                                                    class="absolute right-3.5 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
                                                >
                                                    <X :size="16" />
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Category Filters Tabs -->
                                        <div class="px-5 py-3.5 bg-white dark:bg-zinc-900 border-b border-gray-200 dark:border-zinc-800 flex flex-wrap gap-1.5 shrink-0">
                                            <button 
                                                v-for="cat in ['Semua', 'Utama', 'Pesanan', 'Keuangan', 'Akun']" 
                                                :key="cat"
                                                @click="activeCategoryFilter = cat"
                                                type="button"
                                                class="px-2.5 py-1 text-xs font-semibold rounded-lg transition-colors border"
                                                :class="activeCategoryFilter === cat ? 'bg-slate-900 border-slate-900 text-white dark:bg-white dark:border-white dark:text-slate-900 shadow-sm' : 'bg-gray-50 border-gray-200 text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:bg-zinc-800 dark:border-zinc-700 dark:text-slate-400 dark:hover:bg-zinc-700 dark:hover:text-white'"
                                            >
                                                {{ cat }}
                                            </button>
                                        </div>

                                        <!-- Module Cards Directory -->
                                        <div class="flex-1 overflow-y-auto px-5 py-6 sm:px-8 space-y-6 custom-scrollbar">
                                            <div v-if="Object.keys(filteredGroups).length > 0" class="space-y-6">
                                                <div v-for="(groupModules, category) in filteredGroups" :key="category" class="space-y-2">
                                                    <h3 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider pl-1">
                                                        {{ category }}
                                                    </h3>
                                                    <div class="grid grid-cols-1 gap-2">
                                                        <button 
                                                            v-for="mod in groupModules" 
                                                            :key="mod.key" 
                                                            @click="selectModule(mod.key)"
                                                            type="button"
                                                            class="flex items-center gap-4 p-3.5 bg-white dark:bg-zinc-800 hover:bg-slate-50 dark:hover:bg-slate-800/80 rounded-lg border border-gray-200 dark:border-zinc-800 text-left transition-all shadow-sm group"
                                                        >
                                                            <div class="flex items-center justify-center w-10 h-10 rounded-lg transition-transform group-hover:scale-105 shrink-0" :class="mod.bg">
                                                                <component :is="mod.icon" :size="20" :class="mod.color" />
                                                            </div>
                                                            <div class="flex-1 min-w-0">
                                                                <h4 class="text-sm font-bold text-gray-900 dark:text-white truncate">
                                                                    {{ mod.title }}
                                                                </h4>
                                                                <p class="text-xs text-gray-500 dark:text-gray-400 truncate mt-0.5">
                                                                    Buka panduan & logika modul ini
                                                                </p>
                                                            </div>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                            <div v-else class="flex flex-col items-center justify-center py-20 text-center opacity-70">
                                                <div class="w-16 h-16 bg-gray-200 dark:bg-zinc-800 rounded-full flex items-center justify-center mb-4 text-gray-400 dark:text-gray-500">
                                                    <Search :size="32" />
                                                </div>
                                                <h4 class="text-base font-bold text-gray-900 dark:text-white mb-1">Hasil tidak ditemukan</h4>
                                                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-xs">
                                                    Tidak ada modul yang cocok dengan filter dan keyword pencarian Anda.
                                                </p>
                                            </div>
                                        </div>

                                        <!-- Footer Directory -->
                                        <div class="px-5 py-4 sm:px-8 border-t border-gray-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50 flex items-center justify-between shrink-0">
                                            <p class="text-[10px] font-bold tracking-widest text-gray-400 dark:text-gray-500 uppercase">
                                                Trois Dinamika Sentosa &copy; {{ new Date().getFullYear() }}
                                            </p>
                                        </div>
                                    </div>

                                    <!-- DETAIL VIEW: SPECIFIC MODULE GUIDE -->
                                    <div v-else class="relative flex-1 flex flex-col overflow-hidden bg-gray-50 dark:bg-zinc-900">
                                        <!-- Sub Header with Back Button -->
                                        <div class="px-4 py-3 border-b border-gray-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50 flex items-center shrink-0">
                                            <button 
                                                @click="goBack" 
                                                type="button" 
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-zinc-800 rounded-lg transition-colors"
                                            >
                                                <ChevronLeft :size="16" />
                                                Kembali ke Daftar
                                            </button>
                                        </div>

                                        <!-- Guide Content Box -->
                                        <div class="flex-1 overflow-y-auto px-5 py-8 sm:px-8 custom-scrollbar">
                                            
                                            <!-- Module Title & Icon Header -->
                                            <div class="flex items-start gap-4 mb-6 border-b border-gray-200 dark:border-zinc-800 pb-5 shrink-0">
                                                <div class="flex items-center justify-center w-12 h-12 rounded-lg shrink-0" :class="currentModule.bg">
                                                    <component :is="currentModule.icon" :size="24" :class="currentModule.color" />
                                                </div>
                                                <div>
                                                    <span class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest block">
                                                        Kategori: {{ currentModule.category }}
                                                    </span>
                                                    <h3 class="text-lg font-black text-gray-900 dark:text-white mt-0.5">
                                                        {{ currentModule.title }}
                                                    </h3>
                                                </div>
                                            </div>

                                            <!-- Render dynamic guides based on selectedModuleKey -->
                                            <div class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                                                <component :is="helpComponents[selectedModuleKey]" />
                                            </div>

                                            <!-- Global Footer inside Detail Content -->
                                            <div v-if="selectedModuleKey !== 'dashboard'" class="mt-10 border-t border-gray-200 dark:border-zinc-800 pt-6">
                                                <div class="p-4 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 text-white space-y-3">
                                                    <div class="flex items-center justify-between">
                                                        <span class="font-bold text-xs flex items-center gap-1.5">
                                                            <MessageSquare class="w-4 h-4" /> Butuh Bantuan Tambahan?
                                                        </span>
                                                        <span class="text-[10px] bg-white/20 px-2 py-0.5 rounded-full font-semibold">SUPPORT</span>
                                                    </div>
                                                    <p class="text-[11px] text-blue-100 leading-relaxed">
                                                        Jika Anda mengalami kendala transaksi atau pertanyaan seputar stok barang, silakan langsung hubungi tim Support kami melalui Live Chat.
                                                    </p>
                                                    <div class="pt-1">
                                                        <Link 
                                                            :href="route('client.chat.index')" 
                                                            @click="isOpen = false"
                                                            class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-white text-indigo-700 hover:bg-indigo-50 font-bold text-xs rounded-lg transition-colors shadow-xs"
                                                        >
                                                            <MessageSquare class="w-3.5 h-3.5" />
                                                            <span>Mulai Live Chat</span>
                                                        </Link>
                                                    </div>
                                                </div>
                                            </div>

                                        </div>

                                        <!-- Footer Detail -->
                                        <div class="px-5 py-4 sm:px-8 border-t border-gray-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50 flex items-center justify-between shrink-0">
                                            <p class="text-[10px] font-bold tracking-widest text-gray-400 dark:text-gray-500 uppercase">
                                                Trois Dinamika Sentosa &copy; {{ new Date().getFullYear() }}
                                            </p>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </transition>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>
