<script setup>
import { ref, computed, onMounted } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';

// Import Modular Partials
import ActionQueue from './Partials/ActionQueue.vue';
import FinanceSection from './Partials/FinanceSection.vue';
import SalesSection from './Partials/SalesSection.vue';
import PurchasesSection from './Partials/PurchasesSection.vue';
import InventorySection from './Partials/InventorySection.vue';

import { 
    LayoutDashboard, DollarSign, ShoppingCart, Truck, Package,
} from 'lucide-vue-next';

const props = defineProps({
    user: Object,
    availableYears: Array,
    allUsers: Array,
    selectedYear: [String, Number],
    selectedUserId: [String, Number],
    isAdmin: Boolean,
    stats: Object,
    charts: Object,
    pendingActions: Object,
    recentInvoices: Array,
    recentPurchases: Array,
    recentClientOrders: Array,
    recentStockTransfers: Array,
    lowStockProducts: Array,
    canViewFinancials: Boolean,
    canViewInventory: Boolean,
    topClients: Array,
    forecast: Object,
    branches: Array,
    selectedBranchId: [String, Number],
    systemAlerts: Object,
    expiringContracts: { type: Array, default: () => [] }
});

// ==========================================
// 1. FILTER & STATE MANAGEMENT
// ==========================================
const filters = ref({
    year: props.selectedYear,
    filter_branch_id: props.selectedBranchId || '',
    filter_user_id: props.selectedUserId || ''
});

const applyFilters = () => {
    router.get(route('admin.dashboard'), filters.value, { preserveState: true, preserveScroll: true });
};

// Watch changes on SelectInput (they emit update:modelValue, we apply on change)
const onFilterChange = () => applyFilters();

// Computed options for SelectInput components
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

const yearOptions = computed(() =>
    (props.availableYears || []).map(y => ({
        label: `Tahun ${y}`,
        value: y,
    }))
);

// Set default active tab based on permissions
const activeTab = ref(props.canViewFinancials ? 'finance' : 'sales');
const isLoaded = ref(false);

// ActionQueue collapse state
const isActionQueueOpen = ref(true);

// Count total pending actions for badge
const totalPendingCount = computed(() => {
    const pa = props.pendingActions || {};
    const sa = props.systemAlerts || {};
    let count = 0;
    if (sa.needs_recon) count++;
    if (sa.needs_closing) count++;
    if ((props.lowStockProducts?.length || 0) > 0) count++;
    if (pa.pending_clearance_count > 0) count++;
    if (pa.so_change_requests_pending > 0) count++;
    if (pa.stock_transfers_pending > 0) count++;
    if (pa.stock_opnames_draft > 0) count++;
    if (pa.invoice_draft > 0 || pa.po_draft > 0) count++;
    if ((props.expiringContracts?.length || 0) > 0) count++;
    return count;
});

onMounted(() => {
    setTimeout(() => { isLoaded.value = true; }, 300);
});

// Switcher Tab Options
const tabOptions = computed(() => {
    const options = [];
    if (props.canViewFinancials) {
        options.push({ label: 'Finansial & Kas', value: 'finance', icon: DollarSign });
    }
    options.push({ label: 'Penjualan (SO & Invoice)', value: 'sales', icon: ShoppingCart });
    options.push({ label: 'Pembelian (PO)', value: 'purchases', icon: Truck });
    if (props.canViewInventory) {
        options.push({ label: 'Gudang & Stok', value: 'inventory', icon: Package });
    }
    return options;
});
</script>

<template>
    <Head title="Dashboard Command Center" />

    <AuthenticatedLayout>
        <div class="space-y-5 text-left">

            <!-- ============================================================
                 COMMAND CENTER HEADER CARD
            ============================================================ -->
            <div class="bg-white dark:bg-zinc-900 rounded-2xl shadow-sm border border-gray-150 dark:border-zinc-800 p-4 md:p-5">

                <!-- Top: Branding + Quick Filters -->
                <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">

                    <!-- Left: Identity -->
                    <div class="flex items-center gap-3 shrink-0">
                        <div class="w-10 h-10 rounded-xl bg-slate-900 dark:bg-zinc-800 text-white flex items-center justify-center shrink-0 border border-slate-700 dark:border-zinc-700 shadow-sm">
                            <LayoutDashboard :size="20" />
                        </div>
                        <div>
                            <h2 class="text-base font-black text-slate-900 dark:text-white leading-none tracking-tight">Command Center Dashboard</h2>
                            <p class="text-[11px] font-medium text-slate-400 dark:text-zinc-500 leading-none mt-1">
                                {{ user.full_name }} &middot; {{ user.branch?.name || 'Pusat' }}
                            </p>
                        </div>
                    </div>

                    <!-- Right: Filters -->
                    <div class="flex flex-wrap items-end gap-3 w-full lg:w-auto">
                        <!-- Branch Filter -->
                        <div v-if="user.isGlobal && branches.length > 0" class="w-full sm:w-52">
                            <SelectInput
                                v-model="filters.filter_branch_id"
                                :options="[{ label: '🌍 Semua Cabang (HQ)', value: '' }, ...branchOptions]"
                                :filter="false"
                                :showClear="false"
                                placeholder="Semua Cabang (HQ)"
                                @change="onFilterChange"
                            />
                        </div>

                        <!-- User / Sales Filter -->
                        <div v-if="isAdmin" class="w-full sm:w-52">
                            <SelectInput
                                v-model="filters.filter_user_id"
                                :options="[{ label: '👥 Semua Karyawan', value: '' }, ...userOptions]"
                                :showClear="false"
                                placeholder="Semua Karyawan"
                                @change="onFilterChange"
                            />
                        </div>

                        <!-- Year Filter -->
                        <div class="w-full sm:w-40">
                            <SelectInput
                                v-model="filters.year"
                                :options="yearOptions"
                                :filter="false"
                                :showClear="false"
                                placeholder="Pilih tahun"
                                @change="onFilterChange"
                            />
                        </div>
                    </div>
                </div>

                <!-- Tab Navigation -->
                <div class="mt-4 pt-4 border-t border-gray-100 dark:border-zinc-800">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                </div>
            </div>

            <!-- ============================================================
                 ACTION QUEUE — Full Width Collapsible Panel
            ============================================================ -->
            <ActionQueue
                :systemAlerts="systemAlerts"
                :pendingActions="pendingActions"
                :lowStockProducts="lowStockProducts"
                :expiringContracts="expiringContracts"
                :canViewFinancials="canViewFinancials"
                :canViewInventory="canViewInventory"
                :totalPendingCount="totalPendingCount"
                v-model:isOpen="isActionQueueOpen"
            />

            <!-- ============================================================
                 MAIN TAB CONTENT (Full Width)
            ============================================================ -->
            <div class="bg-white dark:bg-zinc-900 rounded-2xl shadow-sm border border-gray-150 dark:border-zinc-800 p-5 md:p-6">

                <!-- Skeleton Loader -->
                <div v-if="!isLoaded" class="space-y-5 animate-pulse">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="h-28 bg-gray-100 dark:bg-zinc-800 rounded-xl"></div>
                        <div class="h-28 bg-gray-100 dark:bg-zinc-800 rounded-xl"></div>
                    </div>
                    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
                        <div v-for="i in 4" :key="i" class="h-28 bg-gray-100 dark:bg-zinc-800 rounded-xl"></div>
                    </div>
                    <div class="h-[360px] bg-gray-100 dark:bg-zinc-800 rounded-xl"></div>
                </div>

                <!-- Real Content with Tab Transition -->
                <Transition
                    enter-active-class="transition-opacity duration-200"
                    enter-from-class="opacity-0"
                    enter-to-class="opacity-100"
                    leave-active-class="transition-opacity duration-100"
                    leave-from-class="opacity-100"
                    leave-to-class="opacity-0"
                    mode="out-in"
                >
                    <div v-if="isLoaded" :key="activeTab">
                        <FinanceSection
                            v-if="activeTab === 'finance' && canViewFinancials"
                            :stats="stats"
                            :charts="charts"
                            :forecast="forecast"
                            :pendingActions="pendingActions"
                        />

                        <SalesSection
                            v-if="activeTab === 'sales'"
                            :stats="stats"
                            :charts="charts"
                            :topClients="topClients"
                            :recentInvoices="recentInvoices"
                            :recentClientOrders="recentClientOrders"
                            :user="user"
                        />

                        <PurchasesSection
                            v-if="activeTab === 'purchases'"
                            :stats="stats"
                            :pendingActions="pendingActions"
                            :recentPurchases="recentPurchases"
                        />

                        <InventorySection
                            v-if="activeTab === 'inventory' && canViewInventory"
                            :pendingActions="pendingActions"
                            :lowStockProducts="lowStockProducts"
                            :recentStockTransfers="recentStockTransfers"
                        />
                    </div>
                </Transition>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
