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

import { 
    LayoutDashboard, DollarSign, ShoppingCart, Truck, Package, FileText, MoreVertical, Download, Settings
} from 'lucide-vue-next';
import Menu from 'primevue/menu';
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
    router.get(route('admin.dashboard'), filters.value, { preserveState: true, preserveScroll: true });
};

const onFilterChange = () => applyFilters();

const exportData = () => {
    const queryParams = new URLSearchParams(filters.value).toString();
    window.location.href = route('admin.dashboard.export') + '?' + queryParams;
};

const exportMenu = ref();
const exportMenuItems = ref([
    {
        label: 'Download Laporan PDF',
        icon: Download,
        command: () => { exportData(); }
    }
]);

const toggleExportMenu = (event) => {
    exportMenu.value.toggle(event);
};

// Computed options
const branchOptions = computed(() =>
    props.branches.map(b => ({
        label: (b.is_hq ? '[HQ] ' : '') + b.name,
        value: b.id,
    }))
);

const userOptions = computed(() =>
    props.allUsers.map(u => ({
        label: u.full_name,
        value: u.user_id,
    }))
);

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
    if (sa.needs_recon) count++;
    if (sa.needs_closing) count++;
    if ((dashboardData.value.inventory?.lowStockProducts?.length || 0) > 0) count++;
    if (pa.pending_clearance_count > 0) count++;
    if (pa.so_change_requests_pending > 0) count++;
    if (pa.stock_transfers_pending > 0) count++;
    if (pa.stock_opnames_draft > 0) count++;
    if (pa.invoice_draft > 0 || pa.po_draft > 0) count++;
    if ((alertsData.value.expiringContracts?.length || 0) > 0) count++;
    if (pa.so_pending_review_count > 0) count++;
    if ((alertsData.value.creditExposureAlerts?.length || 0) > 0) count++;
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
            <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-sm border border-gray-150 dark:border-zinc-800 p-4 md:p-5">

                <!-- Top: Branding + Quick Filters -->
                <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">

                    <!-- Left: Identity -->
                    <div class="flex items-center gap-3 shrink-0">
                        <div class="w-10 h-10 rounded-lg bg-slate-900 dark:bg-zinc-800 text-white flex items-center justify-center shrink-0 border border-slate-700 dark:border-zinc-700 shadow-sm">
                            <LayoutDashboard :size="20" />
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base font-black text-slate-900 dark:text-white leading-none tracking-tight">Command Center Dashboard</h2>
                                <span v-if="alertsData?.systemAlerts?.active_period" class="px-2 py-0.5 rounded text-[10px] font-bold bg-green-100 text-green-700 dark:bg-green-950 dark:text-green-400 border border-green-200 dark:border-green-900 leading-none shrink-0">
                                    Periode: {{ alertsData.systemAlerts.active_period }}
                                </span>
                            </div>
                            <p class="text-[11px] font-medium text-slate-400 dark:text-zinc-500 leading-none mt-1.5 flex flex-wrap items-center gap-1.5">
                                <span>{{ user.full_name }} &middot; {{ branches.find(b => b.id == user.branch_id)?.name || 'Pusat' }}</span>
                                <span v-if="alertsData?.timestamp" class="text-slate-350 dark:text-zinc-700 hidden sm:inline">|</span>
                                <span v-if="alertsData?.timestamp" class="text-slate-450 dark:text-zinc-400 flex items-center gap-0.5">
                                    ⏱️ Terakhir diperbarui: {{ alertsData.timestamp }}
                                </span>
                            </p>
                        </div>
                    </div>

                    <!-- Right: Filters -->
                    <div class="flex flex-wrap items-end gap-3 w-full lg:w-auto">
                        <div v-if="isAdmin && branches.length > 0" class="w-full sm:w-52">
                            <SelectInput
                                v-model="filters.filter_branch_id"
                                :options="[{ label: '🌍 Semua Cabang (HQ)', value: '' }, ...branchOptions]"
                                :filter="false"
                                :showClear="false"
                                placeholder="Semua Cabang (HQ)"
                                @change="onFilterChange"
                            />
                        </div>

                        <div v-if="isAdmin" class="w-full sm:w-52">
                            <SelectInput
                                v-model="filters.filter_user_id"
                                :options="[{ label: '👥 Semua Karyawan', value: '' }, ...userOptions]"
                                :showClear="false"
                                placeholder="Semua Karyawan"
                                @change="onFilterChange"
                            />
                        </div>

                        <div class="w-full sm:w-48">
                            <SelectInput
                                v-model="filters.period"
                                :options="periodOptions"
                                :filter="false"
                                :showClear="false"
                                placeholder="Pilih Periode"
                                @change="onFilterChange"
                            />
                        </div>

                        <!-- Export Action Menu -->
                        <div class="relative shrink-0">
                            <Button outlined severity="secondary" @click="toggleExportMenu" aria-haspopup="true" aria-controls="export_menu" class="h-10 w-10 p-0 flex items-center justify-center !rounded-lg text-gray-600 hover:bg-gray-100">
                                <template #icon>
                                    <Settings :size="18" />
                                </template>
                            </Button>
                            <Menu ref="exportMenu" id="export_menu" :model="exportMenuItems" :popup="true" class="w-56 mt-2 shadow-lg rounded-lg border border-gray-200">
                                <template #item="{ item, props }">
                                    <a class="flex items-center px-4 py-2.5 cursor-pointer text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors" v-bind="props.action" @click="item.command ? item.command() : null">
                                        <component :is="item.icon" :size="16" class="mr-3 text-gray-500 shrink-0" />
                                        <span class="font-medium">{{ item.label }}</span>
                                    </a>
                                </template>
                            </Menu>
                        </div>
                    </div>
                </div>

                <!-- Tab Navigation -->
                <div class="mt-4 pt-4 border-t border-gray-100 dark:border-zinc-800" v-if="tabOptions.length > 0">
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
            <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-sm border border-gray-150 dark:border-zinc-800 p-5 md:p-6" v-if="tabOptions.length > 0">

                <!-- Skeleton Loader -->
                <div v-if="!isLoaded" class="space-y-5 animate-pulse">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="h-28 bg-gray-100 dark:bg-zinc-800 rounded-lg"></div>
                        <div class="h-28 bg-gray-100 dark:bg-zinc-800 rounded-lg"></div>
                    </div>
                    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
                        <div v-for="i in 4" :key="i" class="h-28 bg-gray-100 dark:bg-zinc-800 rounded-lg"></div>
                    </div>
                    <div class="h-[360px] bg-gray-100 dark:bg-zinc-800 rounded-lg"></div>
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
                            :recentStockTransfers="dashboardData.inventory.recentStockTransfers"
                            :deadStockProducts="dashboardData.inventory.deadStockProducts"
                        />
                    </div>
                </Transition>
            </div>

        </div>
    </AuthenticatedLayout>
</template>

