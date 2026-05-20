<script setup>
import { ref, onMounted, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    isCollapsed: Boolean
});

const page = usePage();
const openMenus = ref({});

const toggleMenu = (key) => {
    if (props.isCollapsed) return;
    openMenus.value[key] = !openMenus.value[key];
};

const checkActiveGroup = (children) => {
    return children.some(child => !child.isHeader && route().current(child.route + '*'));
};

const menuGroups = [
    {
        section: 'Utama',
        items: [{ label: 'Dashboard', icon: 'dashboard', route: 'admin.dashboard', permission: 'view-dashboard' }]
    },
    {
        section: 'Inventori',
        permission: ['view-products', 'view-categories', 'view-brands', 'view-stock-transfers', 'view-stock-opnames', 'view-reports'],
        items: [
            {
                label: 'Produk & Stok', icon: 'inventory_2', key: 'inventory',
                children: [
                    { label: 'Daftar Produk', icon: 'list_alt', route: 'admin.products.index', permission: 'view-products' },
                    { label: 'Kategori', icon: 'category', route: 'admin.categories.index', permission: 'view-categories' },
                    { label: 'Daftar Merek', icon: 'stars', route: 'admin.brands.index', permission: 'view-brands' },
                    { label: 'Mutasi Stok', icon: 'sync_alt', route: 'admin.stock-transfers.index', permission: 'view-stock-transfers' },
                    { label: 'Stock Opname', icon: 'fact_check', route: 'admin.stock-opnames.index', permission: 'view-stock-opnames' },
                    { isHeader: true, label: 'Laporan Stok' },
                    { label: 'Kartu Stok', icon: 'wysiwyg', route: 'admin.reports.stock-card', permission: 'view-reports' },
                    { label: 'Riwayat Produk', icon: 'history', route: 'admin.reports.product-history', permission: 'view-reports' }
                ]
            }
        ]
    },
    {
        section: 'Sales',
        permission: ['view-sales-orders', 'view-client-orders', 'view-order-change-requests'],
        items: [
            {
                label: 'Sales Order', icon: 'shopping_cart', key: 'sales', badge: 'badgeTotalSalesGroup',
                children: [
                    { label: 'List Pesanan', icon: 'receipt', route: 'admin.sales-orders.index', permission: 'view-sales-orders', dot: 'badgePendingOrders' },
                    { label: 'Review Order', icon: 'rate_review', route: 'admin.client-order-reviews.index', permission: 'view-client-orders', dot: 'badgeClientReviews' },
                    { label: 'Request Perubahan', icon: 'edit_note', route: 'admin.order-change-requests.index', permission: 'view-order-change-requests', dot: 'badgeChangeRequests' }
                ]
            }
        ]
    },
    {
        section: 'Relasi',
        permission: ['view-clients', 'view-suppliers'],
        items: [
            {
                label: 'Data Relasi', icon: 'groups', key: 'relations',
                children: [
                    { label: 'Data Klien', icon: 'person', route: 'admin.clients.index', permission: 'view-clients' },
                    { label: 'Data Supplier', icon: 'local_shipping', route: 'admin.suppliers.index', permission: 'view-suppliers' }
                ]
            }
        ]
    },
    {
        section: 'Transaksi Jual',
        permission: ['view-invoices', 'view-sales-returns', 'view-invoice-adjustments'],
        items: [
            {
                label: 'Faktur & Retur', icon: 'receipt_long', key: 'billing', badge: 'badgeTotalTrxSalesGroup',
                children: [
                    { label: 'Invoice', icon: 'description', route: 'admin.invoices.index', permission: 'view-invoices', dot: 'badgeOverdueInvoices' },
                    { label: 'Penyesuaian', icon: 'tune', route: 'admin.invoice-adjustments.index', permission: 'view-invoice-adjustments' },
                    { label: 'Retur Penjualan', icon: 'keyboard_return', route: 'admin.sales-returns.index', permission: 'view-sales-returns' }
                ]
            }
        ]
    },
    {
        section: 'Pembelian',
        permission: ['view-purchase-orders', 'view-purchase-returns', 'view-purchase-adjustments'],
        items: [
            {
                label: 'Transaksi Beli', icon: 'shopping_bag', key: 'purchasing', badge: 'badgeTotalPurchasingGroup',
                children: [
                    { label: 'Purchase Order', icon: 'add_shopping_cart', route: 'admin.purchase-orders.index', permission: 'view-purchase-orders', dot: 'badgeDraftPOs' },
                    { label: 'Penyesuaian PO', icon: 'build_circle', route: 'admin.purchase-order-adjustments.index', permission: 'view-purchase-adjustments' },
                    { label: 'Retur Pembelian', icon: 'assignment_return', route: 'admin.purchase-returns.index', permission: 'view-purchase-returns' }
                ]
            }
        ]
    },
    {
        section: 'Pembayaran',
        permission: ['view-bulk-payments', 'view-payment-clearance'],
        items: [
            {
                label: 'Kas & Verifikasi', icon: 'payments', key: 'finance', badge: 'badgeTotalPaymentGroup',
                children: [
                    { label: 'Terima Piutang', icon: 'input', route: 'admin.bulk-sales-payments.index', permission: 'view-bulk-payments' },
                    { label: 'Bayar Hutang', icon: 'output', route: 'admin.bulk-purchase-payments.index', permission: 'view-bulk-payments' },
                    { label: 'Kliring', icon: 'check_circle', route: 'admin.payment-clearance.index', permission: 'view-payment-clearance', dot: 'badgePendingClearance' },
                    { label: 'Verifikasi Bayar', icon: 'verified', route: 'admin.bulk-sales-payments.pending', permission: 'view-payment-clearance' }
                ]
            }
        ]
    },
    {
        section: 'Akuntansi',
        permission: ['view-chart-of-accounts', 'view-fixed-assets', 'view-manual-journals', 'view-internal-transfers', 'view-expenses', 'view-equity', 'view-bank-reconciliations', 'view-loans', 'view-reports', 'view-closing-book'],
        items: [
            {
                label: 'Buku & Laporan', icon: 'account_balance_wallet', key: 'accounting',
                children: [
                    { label: 'Chart of Accounts', icon: 'account_tree', route: 'admin.chart-of-accounts.index', permission: 'view-chart-of-accounts' },
                    { label: 'Aset Tetap', icon: 'domain', route: 'admin.fixed-assets.index', permission: 'view-fixed-assets' },
                    { label: 'Jurnal Umum', icon: 'edit_note', route: 'admin.manual-journals.index', permission: 'view-manual-journals' },
                    { label: 'Transfer Internal', icon: 'currency_exchange', route: 'admin.internal-transfers.index', permission: 'view-internal-transfers' },
                    { label: 'Biaya Ops', icon: 'account_balance_wallet', route: 'admin.expenses.index', permission: 'view-expenses' },
                    { label: 'Transaksi Ekuitas', icon: 'stacked_line_chart', route: 'admin.equity-transactions.index', permission: 'view-equity' },
                    { label: 'Rekon Bank', icon: 'verified_user', route: 'admin.bank-reconciliations.index', permission: 'view-bank-reconciliations' },
                    { label: 'Pinjaman', icon: 'credit_score', route: 'admin.loans.index', permission: 'view-loans' },
                    { isHeader: true, label: 'Laporan Keuangan' },
                    { label: 'Pusat Laporan', icon: 'summarize', route: 'admin.reports.index', permission: 'view-reports' },
                    { label: 'Buku Besar', icon: 'menu_book', route: 'admin.reports.general-ledger', permission: 'view-reports' },
                    { label: 'Umur Piutang', icon: 'date_range', route: 'admin.reports.aging-schedule', permission: 'view-reports' },
                    { label: 'Tutup Buku', icon: 'lock_clock', route: 'admin.closing-book.index', permission: 'view-closing-book' }
                ]
            }
        ]
    },
    {
        section: 'Konfigurasi',
        permission: ['view-settings', 'view-company-gallery', 'view-branches', 'view-units', 'view-taxes', 'view-bank-accounts', 'view-payment-methods', 'view-announcements', 'view-users', 'view-roles'],
        items: [
            {
                label: 'Sistem Admin', icon: 'settings', key: 'settings',
                children: [
                    { label: 'Profil Perusahaan', icon: 'business', route: 'admin.settings.index', permission: 'view-settings' },
                    { label: 'Data Cabang', icon: 'store', route: 'admin.branches.index', permission: 'view-branches' },
                    { label: 'Satuan Produk', icon: 'straighten', route: 'admin.units.index', permission: 'view-units' },
                    { label: 'Pajak (Taxes)', icon: 'request_quote', route: 'admin.taxes.index', permission: 'view-taxes' },
                    { isHeader: true, label: 'Keuangan Internal' },
                    { label: 'Rekening Bank', icon: 'account_balance', route: 'admin.company-bank-accounts.index', permission: 'view-bank-accounts' },
                    { label: 'Metode Bayar', icon: 'credit_card', route: 'admin.payment-methods.index', permission: 'view-payment-methods' },
                    { isHeader: true, label: 'Akses & Utilitas' },
                    { label: 'Daftar Users', icon: 'people', route: 'admin.users.index', permission: 'view-users' },
                    { label: 'Roles & Akses', icon: 'security', route: 'admin.roles.index', permission: 'view-roles' },
                    { label: 'Pengumuman', icon: 'campaign', route: 'admin.announcements.index', permission: 'view-announcements' }
                ]
            }
        ]
    },
    {
        section: 'Utilities',
        permission: ['process-data-migration', 'view-audit-logs'],
        items: [
            { label: 'Migrasi Data', icon: 'move_to_inbox', route: 'admin.migration.index', permission: 'process-data-migration' },
            { label: 'Audit Logs', icon: 'history', route: 'admin.audit-logs.index', permission: 'view-audit-logs' }
        ]
    }
];

const getBadgeValue = (badgeName) => page.props.badges?.[badgeName] || 0;

onMounted(() => {
    menuGroups.forEach(group => {
        group.items.forEach(item => {
            if (item.children && checkActiveGroup(item.children)) openMenus.value[item.key] = true;
        });
    });
});

watch(() => props.isCollapsed, (collapsed) => {
    if (collapsed) {
        Object.keys(openMenus.value).forEach(key => openMenus.value[key] = false);
    } else {
        menuGroups.forEach(group => {
            group.items.forEach(item => {
                if (item.children && checkActiveGroup(item.children)) openMenus.value[item.key] = true;
            });
        });
    }
});
</script>

<template>
    <div class="w-full">
        <ul class="space-y-0.5">
            <template v-for="(group, index) in menuGroups" :key="group.section">
                
                <li v-if="!group.permission || $can(group.permission)">
                    
                    <hr v-if="index !== 0" class="my-2 border-white/5 transition-opacity duration-300" :class="isCollapsed ? 'mx-2' : 'mx-4'" />
                    
                    <ul class="space-y-0.5">
                        <template v-for="item in group.items" :key="item.label">
                            
                            <li v-if="!item.children && (!item.permission || $can(item.permission))" class="relative">
                                <Link 
                                    :href="route(item.route)"
                                    class="relative flex items-center h-11 rounded-lg transition-all duration-300 overflow-hidden group"
                                    :class="[
                                        isCollapsed ? 'w-11' : 'w-full',
                                        route().current(item.route + '*') ? 'text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white'
                                    ]"
                                >
                                    <template v-if="route().current(item.route + '*')">
                                        <div class="absolute inset-0 bg-slate-800 border border-slate-700/50 z-0"></div>
                                        <div class="absolute left-0 top-2.5 bottom-2.5 w-1 bg-white rounded-r-sm z-10 shadow-[0_0_8px_rgba(255,255,255,0.3)]"></div>
                                    </template>

                                    <div class="w-11 h-11 shrink-0 flex items-center justify-center relative z-10">
                                        <span class="material-symbols-rounded text-[22px] transition-colors" :class="route().current(item.route + '*') ? 'text-white' : 'group-hover:text-white'">{{ item.icon }}</span>
                                    </div>
                                    <div class="flex-1 ml-3 flex items-center whitespace-nowrap transition-opacity duration-300 relative z-10" :class="isCollapsed ? 'opacity-0' : 'opacity-100'">
                                        <span class="text-sm font-semibold truncate">{{ item.label }}</span>
                                    </div>
                                </Link>
                            </li>

                            <li v-else-if="item.children && $can(item.children.filter(c => !c.isHeader).map(c => c.permission))" class="relative">
                                <button 
                                    @click="toggleMenu(item.key)"
                                    type="button"
                                    class="relative flex items-center text-left h-11 rounded-lg transition-all duration-300 overflow-hidden group focus:outline-none"
                                    :class="[
                                        isCollapsed ? 'w-11' : 'w-full',
                                        checkActiveGroup(item.children) ? 'text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white'
                                    ]"
                                >
                                    <template v-if="checkActiveGroup(item.children)">
                                        <div class="absolute inset-0 bg-slate-800 border border-slate-700/50 z-0"></div>
                                        <div class="absolute left-0 top-2.5 bottom-2.5 w-1 bg-white rounded-r-sm z-10 shadow-[0_0_8px_rgba(255,255,255,0.3)]"></div>
                                    </template>

                                    <div class="w-11 h-11 shrink-0 flex items-center justify-center relative z-10">
                                        <span class="material-symbols-rounded text-[22px] transition-colors" :class="checkActiveGroup(item.children) ? 'text-white' : 'group-hover:text-white'">{{ item.icon }}</span>
                                    </div>
                                    
                                    <div class="flex-1 ml-3 pr-3 flex items-center justify-between whitespace-nowrap transition-opacity duration-300 relative z-10" :class="isCollapsed ? 'opacity-0' : 'opacity-100'">
                                        <span class="text-sm font-semibold">{{ item.label }}</span>
                                        <div class="flex items-center">
                                            <span v-if="item.badge && getBadgeValue(item.badge) > 0" class="mr-2 bg-slate-700 border border-slate-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">{{ getBadgeValue(item.badge) }}</span>
                                            <span class="material-symbols-rounded text-lg transition-transform duration-300" :class="openMenus[item.key] ? 'rotate-180 text-white' : 'text-slate-500'">expand_more</span>
                                        </div>
                                    </div>
                                </button>

                                <div 
                                    class="grid transition-[grid-template-rows,opacity] duration-300 ease-in-out"
                                    :class="(openMenus[item.key] && !isCollapsed) ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                                >
                                    <div class="overflow-hidden">
                                        <div class="ml-[21px] pl-4 border-l-2 border-slate-800 mt-1 mb-2 space-y-0.5 relative">
                                            <template v-for="(child, index) in item.children" :key="index">
                                                
                                                <div v-if="child.isHeader" class="text-[9px] font-bold text-slate-500 mt-3 mb-1 uppercase tracking-widest relative -ml-4 pl-4 whitespace-nowrap">
                                                    {{ child.label }}
                                                </div>

                                                <Link 
                                                    v-else-if="$can(child.permission)"
                                                    :href="route(child.route)"
                                                    class="relative flex items-center py-2 pr-3 text-[13px] font-medium transition-colors rounded-md group whitespace-nowrap"
                                                    :class="route().current(child.route + '*') ? 'text-white font-bold' : 'text-slate-400 hover:text-white'"
                                                >
                                                    <span v-if="route().current(child.route + '*')" class="absolute -left-[21px] w-2 h-2 rounded-full bg-white ring-4 ring-brand"></span>
                                                    
                                                    <span class="material-symbols-rounded text-[18px] mr-2 transition-colors" :class="route().current(child.route + '*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300'">{{ child.icon }}</span>
                                                    <span class="truncate">{{ child.label }}</span>
                                                    
                                                    <span v-if="child.dot && getBadgeValue(child.dot) > 0" class="ml-auto w-1.5 h-1.5 rounded-full bg-slate-500 animate-pulse"></span>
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