<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';

// Import Modular Partials
import ActionQueue from './Partials/ActionQueue.vue';
import FinanceSection from './Partials/FinanceSection.vue';
import SalesSection from './Partials/SalesSection.vue';
import InvoiceSection from './Partials/InvoiceSection.vue';
import PurchasesSection from './Partials/PurchasesSection.vue';
import InventorySection from './Partials/InventorySection.vue';

import Popover from 'primevue/popover';
import { 
    LayoutDashboard, DollarSign, ShoppingCart, Truck, Package, FileText, SlidersHorizontal, RotateCcw, ChevronDown, Clock
} from 'lucide-vue-next';
import Button from 'primevue/button';

const props = defineProps({
    user: Object,
    availableYears: Array,
    allUsers: Array,
    selectedYear: [String, Number],
    selectedUserId: [String, Number],
    selectedBranchId: [String, Number],
    isAdmin: Boolean,
    branches: Array,
    permissions: Object
});

// ==========================================
// 1. FILTER & STATE MANAGEMENT
// ==========================================
const filters = ref({
    period: props.selectedYear ? 'YTD' : 'YTD', // Default to YTD
    filter_branch_id: props.selectedBranchId || '',
    filter_user_id: props.selectedUserId || ''
});

const applyFilters = () => {
    router.get(route('admin.dashboard'), filters.value, { 
        preserveState: true, 
        preserveScroll: true,
        onSuccess: () => {
            dashboardData.value = {
                finance: null,
                sales: null,
                invoices: null,
                purchases: null,
                inventory: null
            };
            fetchAlerts();
            if (activeTab.value) {
                fetchTabContent(activeTab.value);
            }
        }
    });
};

const onFilterChange = () => applyFilters();

const filterPopover = ref();
const toggleFilterPopover = (event) => {
    filterPopover.value.toggle(event);
};

const activeFilterCount = computed(() => {
    let count = 0;
    if (filters.value.filter_branch_id) count++;
    if (filters.value.filter_user_id) count++;
    if (filters.value.period && filters.value.period !== 'YTD') count++;
    return count;
});

const currentBranchLabel = computed(() => {
    if (!filters.value.filter_branch_id) return 'Semua Cabang (HQ)';
    const b = props.branches.find(b => b.id == filters.value.filter_branch_id);
    return b ? (b.is_hq ? '[HQ] ' : '') + b.name : 'Cabang';
});

const currentUserLabel = computed(() => {
    if (!filters.value.filter_user_id) return 'Semua Karyawan';
    const u = props.allUsers.find(u => u.user_id == filters.value.filter_user_id);
    return u ? u.full_name : 'Karyawan';
});

const currentPeriodLabel = computed(() => {
    const p = periodOptions.value.find(o => o.value === filters.value.period);
    return p ? p.label : 'Tahun Ini (YTD)';
});

const resetFilters = () => {
    filters.value.filter_branch_id = '';
    filters.value.filter_user_id = '';
    filters.value.period = 'YTD';
    applyFilters();
};

// Computed options
const branchOptions = computed(() =>
    props.branches.map(b => ({
        label: (b.is_hq ? '[HQ] ' : '') + b.name,
        value: b.id,
    }))
);

const userOptions = computed(() => {
    let filteredUsers = props.allUsers;
    if (filters.value.filter_branch_id) {
        filteredUsers = filteredUsers.filter(u => u.branch_id == filters.value.filter_branch_id);
    }
    return filteredUsers.map(u => ({
        label: u.full_name,
        value: u.user_id,
    }));
});

const periodOptions = computed(() => [
    { label: 'Tahun Ini (YTD)', value: 'YTD' },
    { label: '30 Hari Terakhir', value: '30D' },
    { label: 'Kuartal Ini (QTD)', value: 'QTD' },
    { label: 'Tahun Lalu', value: 'LAST_YEAR' },
    { label: 'Semua Waktu', value: 'ALL' }
]);

// Switcher Tab Options based on permissions
const tabOptions = computed(() => {
    const options = [];
    if (props.permissions.finance) {
        options.push({ label: 'Finansial & Kas', value: 'finance', icon: DollarSign });
    }
    if (props.permissions.sales) {
        options.push({ label: 'Sales Orders', value: 'sales', icon: ShoppingCart });
    }
    if (props.permissions.invoices) {
        options.push({ label: 'Invoices & AR', value: 'invoices', icon: FileText });
    }
    if (props.permissions.purchases) {
        options.push({ label: 'Pembelian (PO)', value: 'purchases', icon: Truck });
    }
    if (props.permissions.inventory) {
        options.push({ label: 'Gudang & Stok', value: 'inventory', icon: Package });
    }
    return options;
});

// Set default active tab
const activeTab = ref(tabOptions.value.length > 0 ? tabOptions.value[0].value : '');
const isLoaded = ref(false);
const isActionQueueOpen = ref(true);

// State for fetched data
const dashboardData = ref({
    finance: null,
    sales: null,
    invoices: null,
    purchases: null,
    inventory: null
});
const alertsData = ref(null);

// Fetch Data Functions
const fetchTabContent = async (tab) => {
    if (!tab || dashboardData.value[tab]) return; // already fetched
    isLoaded.value = false;
    
    try {
        const queryParams = new URLSearchParams(filters.value).toString();
        const response = await axios.get(route(`admin.dashboard.api.${tab}`) + '?' + queryParams);
        dashboardData.value[tab] = response.data;
    } catch (error) {
        console.error(`Failed to fetch ${tab} data:`, error);
    } finally {
        isLoaded.value = true;
    }
};

const fetchAlerts = async () => {
    try {
        const queryParams = new URLSearchParams(filters.value).toString();
        const response = await axios.get(route('admin.dashboard.api.alerts') + '?' + queryParams);
        alertsData.value = response.data;
    } catch (error) {
        console.error("Failed to fetch alerts:", error);
    }
};

watch(activeTab, (newTab) => {
    fetchTabContent(newTab);
});

onMounted(() => {
    fetchAlerts();
    if (activeTab.value) {
        fetchTabContent(activeTab.value);
    }
});

const totalPendingCount = computed(() => {
    if (!alertsData.value) return 0;
    const pa = alertsData.value.pendingActions || {};
    const sa = alertsData.value.systemAlerts || {};
    let count = 0;
    if (sa.needs_recon) count += (sa.unreconciled_count || 1);
    if (sa.needs_closing) count += 1;
    const lowStock = pa.low_stock_count ?? dashboardData.value.inventory?.lowStockCount ?? dashboardData.value.inventory?.lowStockProducts?.length ?? 0;
    count += lowStock;
    count += (pa.pending_clearance_count || 0);
    count += (pa.so_change_requests_pending || 0);
    count += (pa.stock_transfers_pending || 0);
    count += (pa.stock_opnames_draft || 0);
    count += (pa.invoice_draft || 0);
    count += (pa.po_draft || 0);
    count += (alertsData.value.expiringContracts?.length || 0);
    count += (pa.so_pending_review_count || 0);
    count += (alertsData.value.creditExposureAlerts?.length || 0);
    return count;
});

</script>

<template>
    <Head title="Dashboard Command Center" />

    <AuthenticatedLayout>
        <div class="space-y-5 text-left">

            <!-- ============================================================
                 COMMAND CENTER HEADER CARD
            ============================================================ -->
            <div class="bg-white dark:bg-gray-900 rounded-md shadow-sm border border-gray-150 dark:border-gray-800 p-4 md:p-5">

                <!-- Top: Branding + Filter Action Menu -->
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">

                    <!-- Left: Identity -->
                    <div class="flex items-center gap-3 shrink-0">
                        <div class="w-10 h-10 rounded-md bg-slate-900 dark:bg-gray-800 text-white flex items-center justify-center shrink-0 border border-slate-700 dark:border-gray-700 shadow-sm">
                            <LayoutDashboard :size="20" />
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base font-black text-slate-900 dark:text-white leading-none tracking-tight">Command Center Dashboard</h2>
                                <span v-if="alertsData?.systemAlerts?.active_period" class="px-2 py-0.5 rounded text-[10px] font-bold bg-green-100 text-green-700 dark:bg-green-950 dark:text-green-400 border border-green-200 dark:border-green-900 leading-none shrink-0">
                                    Periode: {{ alertsData.systemAlerts.active_period }}
                                </span>
                            </div>
                            <p class="text-[11px] font-medium text-slate-400 dark:text-gray-500 leading-none mt-1.5 flex flex-wrap items-center gap-1.5">
                                <span>{{ user.full_name }} &middot; {{ branches.find(b => b.id == user.branch_id)?.name || 'Pusat' }}</span>
                                <span v-if="alertsData?.timestamp" class="text-slate-350 dark:text-gray-700 hidden sm:inline">|</span>
                                <span v-if="alertsData?.timestamp" class="text-slate-450 dark:text-gray-400 flex items-center gap-1">
                                    <Clock :size="12" class="text-slate-400 dark:text-gray-400 shrink-0" /> Terakhir diperbarui: {{ alertsData.timestamp }}
                                </span>
                            </p>
                        </div>
                    </div>

                    <!-- Right: Compact Filter Action Menu & Summary -->
                    <div class="flex items-center flex-wrap gap-2 justify-start sm:justify-end shrink-0">
                        
                        <!-- Active Filter Summary Chips -->
                        <div class="hidden md:inline-flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-gray-400 bg-slate-100 dark:bg-gray-800/70 px-2.5 py-1.5 rounded-md border border-slate-200/80 dark:border-gray-700/80 shrink-0">
                            <SlidersHorizontal :size="12" class="text-slate-400 shrink-0" />
                            <span>Filter:</span>
                            <span class="font-bold text-slate-800 dark:text-gray-200">
                                {{ currentPeriodLabel }}
                                <template v-if="isAdmin && filters.filter_branch_id"> &middot; {{ currentBranchLabel }}</template>
                                <template v-if="isAdmin && filters.filter_user_id"> &middot; {{ currentUserLabel }}</template>
                            </span>
                        </div>

                        <!-- Filter Trigger Button -->
                        <div class="relative shrink-0">
                            <button
                                type="button"
                                @click="toggleFilterPopover"
                                aria-haspopup="true"
                                aria-controls="filter_popover"
                                class="h-9 px-3.5 inline-flex items-center gap-2 rounded-md border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-slate-700 dark:text-gray-200 hover:bg-slate-50 dark:hover:bg-gray-700/60 transition-all shadow-2xs focus:outline-none shrink-0 cursor-pointer"
                            >
                                <SlidersHorizontal :size="14" class="text-slate-500 dark:text-gray-400 shrink-0" />
                                <span class="text-xs font-bold whitespace-nowrap">Filter Data</span>
                                <span v-if="activeFilterCount > 0" class="px-1.5 py-0.2 rounded-full bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-[10px] font-black shrink-0">
                                    {{ activeFilterCount }}
                                </span>
                                <ChevronDown :size="14" class="text-slate-400 shrink-0" />
                            </button>

                            <!-- Filter Popover Panel -->
                            <Popover ref="filterPopover" id="filter_popover" class="w-80 sm:w-96 shadow-xl rounded-md border border-gray-200 dark:border-gray-800 p-0 overflow-hidden">
                                <div class="p-4 space-y-4">
                                    <!-- Popover Header -->
                                    <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-800">
                                        <div class="flex items-center gap-2">
                                            <SlidersHorizontal :size="16" class="text-slate-700 dark:text-gray-300" />
                                            <h4 class="font-bold text-sm text-slate-900 dark:text-white">Filter Dashboard</h4>
                                        </div>
                                        <button
                                            v-if="activeFilterCount > 0"
                                            @click="resetFilters"
                                            type="button"
                                            class="text-[11px] font-semibold text-slate-500 hover:text-slate-900 dark:hover:text-white flex items-center gap-1 transition-colors"
                                        >
                                            <RotateCcw :size="12" /> Reset
                                        </button>
                                    </div>

                                    <!-- Filter Inputs Stack -->
                                    <div class="space-y-3">
                                        <div v-if="isAdmin && branches.length > 0">
                                            <label class="block text-[11px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-wider mb-1">
                                                Cabang
                                            </label>
                                            <SelectInput
                                                v-model="filters.filter_branch_id"
                                                :options="[{ label: 'Semua Cabang (HQ)', value: '' }, ...branchOptions]"
                                                :filter="false"
                                                :showClear="false"
                                                placeholder="Semua Cabang (HQ)"
                                                @change="onFilterChange"
                                            />
                                        </div>

                                        <div v-if="isAdmin">
                                            <label class="block text-[11px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-wider mb-1">
                                                Karyawan
                                            </label>
                                            <SelectInput
                                                v-model="filters.filter_user_id"
                                                :options="[{ label: 'Semua Karyawan', value: '' }, ...userOptions]"
                                                :showClear="false"
                                                placeholder="Semua Karyawan"
                                                @change="onFilterChange"
                                            />
                                        </div>

                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-wider mb-1">
                                                Periode Waktu
                                            </label>
                                            <SelectInput
                                                v-model="filters.period"
                                                :options="periodOptions"
                                                :filter="false"
                                                :showClear="false"
                                                placeholder="Pilih Periode"
                                                @change="onFilterChange"
                                            />
                                        </div>
                                    </div>

                                    <!-- Popover Footer -->
                                    <div class="pt-3 border-t border-gray-100 dark:border-gray-800 flex justify-end">
                                        <button
                                            type="button"
                                            @click="filterPopover.hide()"
                                            class="px-4 py-2 bg-slate-900 dark:bg-white text-white dark:text-slate-900 rounded-md text-xs font-bold hover:bg-slate-800 dark:hover:bg-slate-100 transition-colors shadow-2xs"
                                        >
                                            Tutup
                                        </button>
                                    </div>
                                </div>
                            </Popover>
                        </div>
                    </div>
                </div>

                <!-- Tab Navigation -->
                <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-800" v-if="tabOptions.length > 0">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                </div>
            </div>

            <!-- ============================================================
                 ACTION QUEUE
            ============================================================ -->
            <ActionQueue
                v-if="alertsData"
                :systemAlerts="alertsData.systemAlerts"
                :pendingActions="alertsData.pendingActions"
                :lowStockProducts="dashboardData.inventory?.lowStockProducts"
                :lowStockCount="alertsData?.pendingActions?.low_stock_count ?? dashboardData.inventory?.lowStockCount ?? 0"
                :expiringContracts="alertsData.expiringContracts"
                :creditExposureAlerts="alertsData.creditExposureAlerts"
                :canViewFinancials="permissions.finance"
                :canViewInventory="permissions.inventory"
                :totalPendingCount="totalPendingCount"
                v-model:isOpen="isActionQueueOpen"
            />

            <!-- ============================================================
                 MAIN TAB CONTENT
            ============================================================ -->
            <div class="bg-white dark:bg-gray-900 rounded-md shadow-sm border border-gray-150 dark:border-gray-800 p-5 md:p-6" v-if="tabOptions.length > 0">

                <!-- Skeleton Loader -->
                <div v-if="!isLoaded" class="space-y-5 animate-pulse">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="h-28 bg-gray-100 dark:bg-gray-800 rounded-md"></div>
                        <div class="h-28 bg-gray-100 dark:bg-gray-800 rounded-md"></div>
                    </div>
                    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
                        <div v-for="i in 4" :key="i" class="h-28 bg-gray-100 dark:bg-gray-800 rounded-md"></div>
                    </div>
                    <div class="h-[360px] bg-gray-100 dark:bg-gray-800 rounded-md"></div>
                </div>

                <!-- Real Content -->
                <Transition
                    enter-active-class="transition-opacity duration-200"
                    enter-from-class="opacity-0"
                    enter-to-class="opacity-100"
                    leave-active-class="transition-opacity duration-100"
                    leave-from-class="opacity-100"
                    leave-to-class="opacity-0"
                    mode="out-in"
                >
                    <div v-if="isLoaded && activeTab" :key="activeTab">
                        
                        <FinanceSection
                            v-if="activeTab === 'finance' && dashboardData.finance"
                            :stats="dashboardData.finance.stats"
                            :charts="dashboardData.finance.charts"
                            :forecast="dashboardData.finance.forecast"
                            :pendingActions="alertsData?.pendingActions || {}"
                        />

                        <SalesSection
                            v-if="activeTab === 'sales' && dashboardData.sales"
                            :stats="dashboardData.sales.stats"
                            :charts="dashboardData.sales.charts"
                            :recentClientOrders="dashboardData.sales.recent"
                            :user="user"
                        />
                        
                        <InvoiceSection
                            v-if="activeTab === 'invoices' && dashboardData.invoices"
                            :stats="dashboardData.invoices.stats"
                            :charts="dashboardData.invoices.charts"
                            :recentInvoices="dashboardData.invoices.recent"
                            :topClients="dashboardData.invoices.topClients"
                            :user="user"
                        />

                        <PurchasesSection
                            v-if="activeTab === 'purchases' && dashboardData.purchases"
                            :stats="dashboardData.purchases.stats"
                            :charts="dashboardData.purchases.charts"
                            :pendingActions="alertsData?.pendingActions || {}"
                            :recentPurchases="dashboardData.purchases.recent"
                        />

                        <InventorySection
                            v-if="activeTab === 'inventory' && dashboardData.inventory"
                            :pendingActions="alertsData?.pendingActions || {}"
                            :lowStockProducts="dashboardData.inventory.lowStockProducts"
                            :lowStockCount="alertsData?.pendingActions?.low_stock_count ?? dashboardData.inventory?.lowStockCount ?? 0"
                            :recentStockTransfers="dashboardData.inventory.recentStockTransfers"
                            :deadStockProducts="dashboardData.inventory.deadStockProducts"
                        />
                    </div>
                </Transition>
            </div>

        </div>
    </AuthenticatedLayout>
</template>

