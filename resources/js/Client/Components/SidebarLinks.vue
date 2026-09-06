<script setup>
import { ref, watch, onMounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

import { 
    LayoutDashboard, ShoppingCart, ReceiptText, 
    FileEdit, Receipt, FileOutput, CheckCircle, 
    ChevronDown, Activity, MessageSquare
} from 'lucide-vue-next';

const props = defineProps({ isCollapsed: Boolean });
const page = usePage();

const isRouteActive = (item) => {
    let isActive = false;

    if (item.active) {
        isActive = item.active.some(pattern => route().current(pattern));
    } else {
        const routeName = item.route;
        if (!routeName) return false;

        if (routeName.endsWith('.index')) {
            const base = routeName.replace(/\.index$/, '');
            isActive = route().current(base + '.*') || route().current(routeName);
        } else {
            isActive = route().current(routeName + '*');
        }
    }

    if (!isActive) return false;

    if (item.params) {
        const currentParams = route().params || {};
        const searchParams = new URLSearchParams(window.location.search);

        for (const [key, val] of Object.entries(item.params)) {
            const currentVal = currentParams[key] ?? searchParams.get(key);
            
            let propVal = null;
            if (page.props.filters && page.props.filters[key]) {
                propVal = page.props.filters[key];
            }

            const effectiveVal = currentVal ?? propVal;
            if (String(effectiveVal) !== String(val)) {
                return false;
            }
        }
    }

    return true;
};

const checkActiveGroup = (children) => {
    return children.some(child => !child.isHeader && isRouteActive(child));
};

const menuGroups = [
    {
        section: 'Utama',
        items: [{ label: 'Dashboard', icon: LayoutDashboard, route: 'client.dashboard' }]
    },
    {
        section: 'Pesanan Online',
        items: [
            {
                label: 'Pesanan Saya', icon: ShoppingCart, key: 'orders', badge: 'badgeTotalClientOrderGroup',
                children: [
                    { label: 'Buat Pesanan Baru', icon: FileEdit, route: 'client.client-orders.create' },
                    { label: 'Riwayat Pesanan Online', icon: ReceiptText, route: 'client.client-orders.index', dot: 'badgeClientOnlineOrders' }
                ]
            }
        ]
    },
    {
        section: 'Penawaran Harga',
        items: [
            { label: 'Penawaran Sales', icon: FileEdit, route: 'client.sales-quotations.index', dot: 'badgeClientSalesQuotations' }
        ]
    },
    {
        section: 'Pesanan dari Sales',
        items: [
            { label: 'Riwayat Pesanan Sales', icon: ReceiptText, route: 'client.sales-orders.index', badge: 'badgeClientSalesOrders' }
        ]
    },
    {
        section: 'Keuangan',
        items: [
            {
                label: 'Tagihan & Bayar', icon: Receipt, key: 'billing', badge: 'badgeTotalBillingGroup',
                children: [
                    { label: 'Daftar Tagihan', icon: FileOutput, route: 'client.invoices.index', dot: 'badgeUnpaidInvoices' },
                    { label: 'Riwayat Pembayaran', icon: CheckCircle, route: 'client.bulk-payments.index', dot: 'badgePendingPayments' }
                ]
            }
        ]
    },
    {
        section: 'Sistem',
        items: [
            { label: 'Live Chat Support', icon: MessageSquare, route: 'client.chat.index' },
            { label: 'Log Aktivitas', icon: Activity, route: 'client.activity-logs.index' }
        ]
    }
];

const getBadgeValue = (badgeName) => page.props.badges?.[badgeName] || 0;

const formatBadgeValue = (badgeName) => {
    const val = getBadgeValue(badgeName);
    if (!val || val <= 0) return 0;
    return val > 99 ? '99+' : val;
};

const getBadgeColorClass = (badgeName) => {
    if (badgeName === 'badgeUnpaidInvoices' || badgeName === 'badgeTotalBillingGroup') {
        const overdue = getBadgeValue('badgeOverdueInvoicesClient');
        if (overdue > 0) {
            return 'bg-rose-500/15 border-rose-500/30 text-rose-400 font-bold';
        }
        return 'bg-amber-500/15 border-amber-500/30 text-amber-400 font-bold';
    }
    if (badgeName === 'badgePendingPayments') {
        return 'bg-sky-500/15 border-sky-500/30 text-sky-400 font-bold';
    }
    return 'bg-amber-500/15 border-amber-500/30 text-amber-400 font-bold';
};

const getDotColorClass = (dotName) => {
    if (!dotName) return 'bg-amber-500 shadow-[0_0_8px_rgba(245,158,11,0.6)]';
    if (dotName === 'badgeUnpaidInvoices') {
        const overdue = getBadgeValue('badgeOverdueInvoicesClient');
        if (overdue > 0) {
            return 'bg-rose-500 shadow-[0_0_8px_rgba(244,63,94,0.6)]';
        }
        return 'bg-amber-500 shadow-[0_0_8px_rgba(245,158,11,0.6)]';
    }
    if (dotName === 'badgePendingPayments') {
        return 'bg-sky-400 shadow-[0_0_8px_rgba(56,189,248,0.6)]';
    }
    if (dotName === 'badgeClientSalesQuotations') {
        return 'bg-indigo-500 shadow-[0_0_8px_rgba(99,102,241,0.6)]';
    }
    return 'bg-amber-500 shadow-[0_0_8px_rgba(245,158,11,0.6)]';
};

const hasGroupUnfinishedWork = (item) => {
    if (item.badge && getBadgeValue(item.badge) > 0) return true;
    if (item.children) {
        return item.children.some(child => child.dot && getBadgeValue(child.dot) > 0);
    }
    return false;
};

const getGroupBeaconColorClass = (item) => {
    if (item.badge === 'badgeTotalBillingGroup') {
        const overdue = getBadgeValue('badgeOverdueInvoicesClient');
        if (overdue > 0) return 'bg-rose-500 shadow-[0_0_8px_rgba(244,63,94,0.6)]';
    }
    return 'bg-amber-500 shadow-[0_0_8px_rgba(245,158,11,0.6)]';
};

const getSavedOpenMenus = () => {
    try {
        const saved = sessionStorage.getItem('client-sidebar-open-menus');
        return saved ? JSON.parse(saved) : {};
    } catch (e) {
        return {};
    }
};

const saveOpenMenus = (menus) => {
    try {
        sessionStorage.setItem('client-sidebar-open-menus', JSON.stringify(menus));
    } catch (e) {
        // ignore
    }
};

const initialOpenMenus = getSavedOpenMenus();

menuGroups.forEach(group => {
    group.items.forEach(item => {
        if (item.children && checkActiveGroup(item.children)) {
            initialOpenMenus[item.key] = true;
        }
    });
});

const openMenus = ref(initialOpenMenus);

const toggleMenu = (key) => {
    if (props.isCollapsed) return;
    openMenus.value[key] = !openMenus.value[key];
    saveOpenMenus(openMenus.value);
};

watch(() => props.isCollapsed, (collapsed) => {
    if (collapsed) {
        Object.keys(openMenus.value).forEach(key => openMenus.value[key] = false);
    } else {
        menuGroups.forEach(group => {
            group.items.forEach(item => {
                if (item.children && checkActiveGroup(item.children)) {
                    openMenus.value[item.key] = true;
                }
            });
        });
    }
    saveOpenMenus(openMenus.value);
});

onMounted(() => {
    setTimeout(() => {
        let updated = false;
        menuGroups.forEach(group => {
            group.items.forEach(item => {
                if (item.children && openMenus.value[item.key] && !checkActiveGroup(item.children)) {
                    openMenus.value[item.key] = false;
                    updated = true;
                }
            });
        });
        if (updated) {
            saveOpenMenus(openMenus.value);
        }
    }, 50);
});
</script>

<template>
    <div class="w-full">
        <ul class="space-y-0.5">
            <template v-for="(group, index) in menuGroups" :key="group.section">
                
                <li>
                    <hr v-if="index !== 0" class="my-2 border-white/5 transition-opacity duration-300" :class="isCollapsed ? 'mx-2' : 'mx-4'" />
                    <ul class="space-y-0.5">
                        <template v-for="item in group.items" :key="item.label">
                            
                            <li v-if="!item.children" class="relative">
                                <Link :href="route(item.route)" v-tooltip.right="item.label" class="relative flex items-center h-11 rounded-lg transition-all duration-300 overflow-hidden group" :class="[ isCollapsed ? 'w-11' : 'w-full', isRouteActive(item) ? 'text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' ]">
                                    <template v-if="isRouteActive(item)">
                                        <div class="absolute inset-0 bg-slate-800 border border-slate-700/50 z-0"></div>
                                        <div class="absolute left-0 top-2.5 bottom-2.5 w-1 bg-white rounded-r-sm z-10 shadow-[0_0_8px_rgba(255,255,255,0.3)]"></div>
                                    </template>
                                    <div class="w-11 h-11 shrink-0 flex items-center justify-center relative z-10">
                                        <component :is="item.icon" :size="20" :stroke-width="2" class="transition-colors" :class="isRouteActive(item) ? 'text-white' : 'group-hover:text-white'" />
                                        <span v-if="hasGroupUnfinishedWork(item) && isCollapsed" 
                                              :class="['absolute top-2.5 right-2.5 w-2 h-2 rounded-full animate-pulse z-20', getGroupBeaconColorClass(item)]">
                                        </span>
                                    </div>
                                    <div class="flex-1 ml-3 pr-3 flex items-center justify-between gap-2 whitespace-nowrap transition-opacity duration-300 relative z-10 min-w-0" :class="isCollapsed ? 'opacity-0' : 'opacity-100'">
                                        <span class="text-sm font-medium truncate">{{ item.label }}</span>
                                        <span v-if="item.badge && getBadgeValue(item.badge) > 0" 
                                              :class="['border text-[10px] px-1.5 min-w-[20px] h-5 inline-flex items-center justify-center rounded-full font-bold leading-none shrink-0', getBadgeColorClass(item.badge)]">
                                            {{ formatBadgeValue(item.badge) }}
                                        </span>
                                    </div>
                                </Link>
                            </li>

                            <li v-else class="relative">
                                <button @click="toggleMenu(item.key)" type="button" v-tooltip.right="item.label" class="relative flex items-center text-left h-11 rounded-lg transition-all duration-300 overflow-hidden group focus:outline-none" :class="[ isCollapsed ? 'w-11' : 'w-full', checkActiveGroup(item.children) ? 'text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' ]">
                                    <template v-if="checkActiveGroup(item.children)">
                                        <div class="absolute inset-0 bg-slate-800 border border-slate-700/50 z-0"></div>
                                        <div class="absolute left-0 top-2.5 bottom-2.5 w-1 bg-white rounded-r-sm z-10 shadow-[0_0_8px_rgba(255,255,255,0.3)]"></div>
                                    </template>
                                    <div class="w-11 h-11 shrink-0 flex items-center justify-center relative z-10">
                                        <component :is="item.icon" :size="20" :stroke-width="2" class="transition-colors" :class="checkActiveGroup(item.children) ? 'text-white' : 'group-hover:text-white'" />
                                        <span v-if="hasGroupUnfinishedWork(item) && (isCollapsed || !openMenus[item.key])" 
                                              :class="['absolute top-2.5 right-2.5 w-2 h-2 rounded-full animate-pulse z-20', getGroupBeaconColorClass(item)]">
                                        </span>
                                    </div>
                                    <div class="flex-1 ml-3 pr-3 flex items-center justify-between gap-2 whitespace-nowrap transition-opacity duration-300 relative z-10 min-w-0" :class="isCollapsed ? 'opacity-0' : 'opacity-100'">
                                        <span class="text-sm font-medium truncate">{{ item.label }}</span>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <span v-if="item.badge && getBadgeValue(item.badge) > 0" 
                                                  :class="['border text-[10px] px-1.5 min-w-[20px] h-5 inline-flex items-center justify-center rounded-full font-bold leading-none shrink-0', getBadgeColorClass(item.badge)]">
                                                {{ formatBadgeValue(item.badge) }}
                                            </span>
                                            <ChevronDown :size="16" class="transition-transform duration-300 shrink-0" :class="openMenus[item.key] ? 'rotate-180 text-white' : 'text-slate-500'" />
                                        </div>
                                    </div>
                                </button>

                                <div class="grid transition-[grid-template-rows,opacity] duration-300 ease-in-out" :class="(openMenus[item.key] && !isCollapsed) ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'">
                                    <div class="overflow-hidden">
                                        <div class="ml-[21px] pl-4 border-l-2 border-slate-800 mt-1 mb-2 space-y-0.5 relative">
                                            <template v-for="(child, index) in item.children" :key="index">
                                                
                                                <div v-if="child.isHeader" class="text-[9px] font-bold text-slate-500 mt-3 mb-1 uppercase tracking-widest relative -ml-4 pl-4 whitespace-nowrap">
                                                    {{ child.label }}
                                                </div>

                                                <Link v-else :href="route(child.route)" v-tooltip.right="child.label" class="relative flex items-start py-2 pr-3 text-[13px] transition-colors rounded-md group" :class="isRouteActive(child) ? 'text-white font-medium' : 'text-slate-400 font-normal hover:text-white'">
                                                    <span v-if="isRouteActive(child)" class="absolute -left-[21px] top-3 w-2 h-2 rounded-full bg-white ring-4 ring-slate-900"></span>
                                                    <component :is="child.icon" :size="16" :stroke-width="2" class="mr-2 mt-0.5 shrink-0 transition-colors" :class="isRouteActive(child) ? 'text-white' : 'text-slate-500 group-hover:text-slate-300'" />
                                                    <span class="leading-snug break-words">{{ child.label }}</span>
                                                    <span v-if="child.dot && getBadgeValue(child.dot) > 0" 
                                                          :class="['ml-auto mt-1 w-2 h-2 shrink-0 rounded-full animate-pulse', getDotColorClass(child.dot)]">
                                                    </span>
                                                </Link>

                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        </template>
                    </ul>
                </li>
            </template>
        </ul>
    </div>
</template>
