<script setup>
import { ref, watch, onMounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

// IMPORT SELURUH IKON YANG DIBUTUHKAN DARI LUCIDE
import { 
    LayoutDashboard, PackageSearch, List, Tags, Star, ArrowRightLeft, 
    ClipboardCheck, FileText, History, ShoppingCart, ReceiptText, 
    MessageSquareQuote, FileEdit, Users, UserSquare, Truck, Receipt, 
    FileSpreadsheet, SlidersHorizontal, Undo2, ShoppingBag, Wrench, 
    PackageMinus, Wallet, ArrowDownToLine, ArrowUpFromLine, CheckCircle, 
    BadgeCheck, BookOpen, Network, Building2, NotebookPen, RefreshCcw, 
    WalletCards, LineChart, ShieldCheck, CreditCard, FileBarChart, 
    BookCopy, CalendarClock, LockKeyhole, Settings, Building, Store, Images,
    Ruler, Landmark, UsersRound, Shield, Megaphone, HardDriveDownload, 
    ChevronDown, FileOutput, Banknote, ClipboardList, FileSignature
} from 'lucide-vue-next';

const props = defineProps({ isCollapsed: Boolean });
const page = usePage();

const isRouteActive = (item) => {
    if (item.active) {
        return item.active.some(pattern => route().current(pattern));
    }
    const routeName = item.route;
    if (routeName.endsWith('.index')) {
        const base = routeName.replace(/\.index$/, '');
        return route().current(base + '.*') || route().current(routeName);
    }
    return route().current(routeName + '*');
};

const checkActiveGroup = (children) => {
    return children.some(child => !child.isHeader && isRouteActive(child));
};

const menuGroups = [
    {
        section: 'Utama',
        items: [{ label: 'Dashboard', icon: LayoutDashboard, route: 'admin.dashboard', permission: 'view-dashboard' }]
    },
    {
        section: 'Kehadiran',
        permission: ['view-my-presences', 'view-presence-schedules', 'view-presence-sessions', 'view-presence-logs'],
        items: [
            {
                label: 'Presensi (Absen)', icon: ClipboardList, key: 'presence',
                children: [
                    { label: 'Presensi Saya', icon: CheckCircle, route: 'admin.my-presence.index', permission: 'view-my-presences' },
                    { isHeader: true, label: 'Manajemen Kehadiran' },
                    { label: 'Data Presensi', icon: FileText, route: 'admin.presence-logs.index', permission: 'view-presence-logs' },
                    { label: 'Sesi Aktif', icon: CalendarClock, route: 'admin.presence-sessions.index', permission: 'view-presence-sessions' },
                    { label: 'Jadwal Presensi', icon: Settings, route: 'admin.presence-schedules.index', permission: 'view-presence-schedules' }
                ]
            }
        ]
    },
    {
        section: 'Inventori',
        permission: ['view-products', 'view-categories', 'view-brands', 'view-stock-transfers', 'view-stock-opnames', 'view-reports'],
        items: [
            {
                label: 'Produk & Stok', icon: PackageSearch, key: 'inventory', badge: 'badgeTotalInventoryGroup',
                children: [
                    { label: 'Daftar Produk', icon: List, route: 'admin.products.index', permission: 'view-products' },
                    { label: 'Kategori', icon: Tags, route: 'admin.categories.index', permission: 'view-categories' },
                    { label: 'Daftar Merek', icon: Star, route: 'admin.brands.index', permission: 'view-brands' },
                    { label: 'Mutasi Stok', icon: ArrowRightLeft, route: 'admin.stock-transfers.index', permission: 'view-stock-transfers', dot: 'badgeDraftStockTransfers' },
                    { label: 'Stock Opname', icon: ClipboardCheck, route: 'admin.stock-opnames.index', permission: 'view-stock-opnames', dot: 'badgeDraftStockOpnames' },
                    { isHeader: true, label: 'Laporan Stok' },
                    { label: 'Kartu Stok', icon: FileText, route: 'admin.reports.stock-card', permission: 'view-reports' },
                    { label: 'Riwayat Produk', icon: History, route: 'admin.reports.product-history', permission: 'view-reports' }
                ]
            }
        ]
    },
    {
        section: 'Sales',
        permission: ['view-client-orders', 'view-order-change-requests'],
        items: [
            {
                label: 'Client Order', icon: ShoppingCart, key: 'client-orders', badge: 'badgeTotalClientOrderGroup',
                children: [
                    { label: 'List Pesanan', icon: ReceiptText, route: 'admin.client-orders.index', permission: 'view-client-orders', dot: 'badgePendingOrders' },
                    { label: 'Review Order', icon: MessageSquareQuote, route: 'admin.client-order-reviews.index', permission: 'view-client-orders', dot: 'badgeClientReviews' },
                    { label: 'Request Perubahan', icon: FileEdit, route: 'admin.order-change-requests.index', permission: 'view-order-change-requests', dot: 'badgeChangeRequests' }
                ]
            }
        ]
    },
    {
        section: 'Relasi',
        permission: ['view-clients', 'view-suppliers'],
        items: [
            {
                label: 'Data Relasi', icon: Users, key: 'relations',
                children: [
                    { label: 'Data Klien', icon: UserSquare, route: 'admin.clients.index', permission: 'view-clients' },
                    { label: 'Data Supplier', icon: Truck, route: 'admin.suppliers.index', permission: 'view-suppliers' }
                ]
            }
        ]
    },
    {
        section: 'Transaksi Jual',
        permission: ['view-invoices', 'view-invoice-returns', 'view-invoice-adjustments'],
        items: [
            {
                label: 'Faktur & Retur', icon: Receipt, key: 'billing', badge: 'badgeTotalInvoiceGroup',
                children: [
                    { label: 'Daftar Invoice', icon: FileOutput, route: 'admin.invoices.index', permission: 'view-invoices', dot: 'badgeDraftInvoices' },
                    { label: 'Penyesuaian', icon: SlidersHorizontal, route: 'admin.invoice-adjustments.index', permission: 'view-invoice-adjustments' },
                    { label: 'Retur Invoice', icon: Undo2, route: 'admin.invoice-returns.index', permission: 'view-invoice-returns' }
                ]
            }
        ]
    },
    {
        section: 'Pembelian',
        permission: ['view-purchase-orders', 'view-purchase-returns', 'view-purchase-adjustments'],
        items: [
            {
                label: 'Transaksi Beli', icon: ShoppingBag, key: 'purchasing', badge: 'badgeTotalPurchasingGroup',
                children: [
                    { label: 'Purchase Order', icon: ShoppingCart, route: 'admin.purchase-orders.index', permission: 'view-purchase-orders', dot: 'badgeDraftPOs' },
                    { label: 'Penyesuaian PO', icon: SlidersHorizontal, route: 'admin.purchase-order-adjustments.index', permission: 'view-purchase-adjustments' },
                    { label: 'Retur Pembelian', icon: PackageMinus, route: 'admin.purchase-returns.index', permission: 'view-purchase-returns' }
                ]
            }
        ]
    },
    {
        section: 'Pembayaran',
        permission: ['view-payment-clearance'],
        items: [
            {
                label: 'Kas & Verifikasi', icon: Wallet, key: 'finance', badge: 'badgeTotalPaymentGroup',
                children: [
                    { label: 'Verifikasi Pembayaran', icon: CheckCircle, route: 'admin.payment-clearance.index', permission: 'view-payment-clearance', dot: 'badgePendingClearance' }
                ]
            }
        ]
    },
    {
        section: 'Akuntansi',
        permission: ['view-chart-of-accounts', 'view-fixed-assets', 'view-manual-journals', 'view-internal-transfers', 'view-expenses', 'view-equity-transactions', 'view-bank-reconciliations', 'view-loans', 'view-reports', 'view-closing-book', 'view-budgets', 'view-recurring-journals'],
        items: [
            {
                label: 'Buku & Laporan', icon: BookOpen, key: 'accounting', badge: 'badgeTotalAccountingGroup',
                children: [
                    { label: 'Chart of Accounts', icon: Network, route: 'admin.chart-of-accounts.index', permission: 'view-chart-of-accounts' },
                    { label: 'Aset Tetap', icon: Building2, route: 'admin.fixed-assets.index', permission: 'view-fixed-assets', dot: 'badgeDraftFixedAssets' },
                    { label: 'Jurnal Umum', icon: NotebookPen, route: 'admin.manual-journals.index', permission: 'view-manual-journals' },
                    { label: 'Jurnal Berulang (Recurring)', icon: History, route: 'admin.recurring-journals.index', permission: 'view-recurring-journals', dot: 'badgeDraftRecurringJournals' },
                    { label: 'Anggaran (Budgets)', icon: LineChart, route: 'admin.budgets.index', permission: 'view-budgets' },
                    { label: 'Transfer Kas Internal', icon: RefreshCcw, route: 'admin.internal-transfers.index', permission: 'view-internal-transfers', dot: 'badgeDraftInternalTransfers' },
                    { label: 'Biaya Operasional (Expenses)', icon: WalletCards, route: 'admin.expenses.index', permission: 'view-expenses', dot: 'badgeDraftExpenses' },
                    { label: 'Transaksi Ekuitas (Modal)', icon: LineChart, route: 'admin.equity-transactions.index', permission: 'view-equity-transactions' },
                    { label: 'Rekonsiliasi Bank', icon: ShieldCheck, route: 'admin.bank-reconciliations.index', permission: 'view-bank-reconciliations', dot: 'badgeDraftBankReconciliations' },
                    { label: 'Manajemen Pinjaman (Loans)', icon: CreditCard, route: 'admin.loans.index', permission: 'view-loans', dot: 'badgeDraftLoans' },
                    { isHeader: true, label: 'Laporan Keuangan' },
                    { label: 'Pusat Laporan', icon: FileBarChart, route: 'admin.reports.index', permission: 'view-reports' },
                    { label: 'Buku Besar (General Ledger)', icon: BookCopy, route: 'admin.reports.general-ledger', permission: 'view-reports' },
                    { label: 'Umur Piutang (Aging)', icon: CalendarClock, route: 'admin.reports.aging-schedule', permission: 'view-reports' },
                    { label: 'Tutup Buku (Closing)', icon: LockKeyhole, route: 'admin.closing-book.index', permission: 'view-closing-book' }
                ]
            }
        ]
    },
    {
        section: 'Human Resources',
        permission: ['view-departments', 'view-job-titles', 'view-employees', 'view-employee-contracts'],
        items: [
            {
                label: 'Data Karyawan', icon: UsersRound, key: 'human-resources', badge: 'badgeTotalHRGroup',
                children: [
                    { label: 'Daftar Karyawan', icon: UserSquare, route: 'admin.employees.index', permission: 'view-employees' },
                    { label: 'Kontrak Kerja', icon: FileSignature, route: 'admin.employee-contracts.index', permission: 'view-employee-contracts', dot: 'badgeDraftEmployeeContracts' },
                    { label: 'Jabatan', icon: BadgeCheck, route: 'admin.job-titles.index', permission: 'view-job-titles' },
                    { label: 'Departemen', icon: Building, route: 'admin.departments.index', permission: 'view-departments' }
                ]
            }
        ]
    },
    {
        section: 'Konfigurasi',
        permission: ['view-settings', 'view-company-gallery', 'view-branches', 'view-units', 'view-taxes', 'view-currencies', 'view-bank-accounts', 'view-payment-methods', 'view-announcements', 'view-users', 'view-roles', 'view-cost-centers'],
        items: [
            {
                label: 'Sistem Admin', icon: Settings, key: 'settings',
                children: [
                    { label: 'Profil Perusahaan', icon: Building, route: 'admin.settings.index', permission: 'view-settings' },
                    { label: 'Galeri Perusahaan', icon: Images, route: 'admin.company-gallery.index', permission: 'view-company-gallery' },
                    { label: 'Data Cabang', icon: Store, route: 'admin.branches.index', permission: 'view-branches' },
                    { label: 'Satuan Produk', icon: Ruler, route: 'admin.units.index', permission: 'view-units' },
                    { label: 'Pajak (Taxes)', icon: Receipt, route: 'admin.taxes.index', permission: 'view-taxes' },
                    { label: 'Mata Uang', icon: Banknote, route: 'admin.currencies.index', permission: 'view-currencies' },
                    { isHeader: true, label: 'Keuangan Internal' },
                    { label: 'Pusat Biaya (Cost Center)', icon: Network, route: 'admin.cost-centers.index', permission: 'view-cost-centers' },
                    { label: 'Rekening Bank', icon: Landmark, route: 'admin.company-bank-accounts.index', permission: 'view-bank-accounts' },
                    { label: 'Metode Bayar', icon: CreditCard, route: 'admin.payment-methods.index', permission: 'view-payment-methods' },
                    { isHeader: true, label: 'Akses & Utilitas' },
                    { label: 'Daftar Users', icon: UsersRound, route: 'admin.users.index', permission: 'view-users' },
                    { label: 'Roles & Akses', icon: Shield, route: 'admin.roles.index', permission: 'view-roles' },
                    { label: 'Pengumuman', icon: Megaphone, route: 'admin.announcements.index', permission: 'view-announcements' }
                ]
            }
        ]
    },
    {
        section: 'Utilities',
        permission: ['process-data-migration', 'view-audit-logs'],
        items: [
            { label: 'Migrasi Data', icon: HardDriveDownload, route: 'admin.migration.index', permission: 'process-data-migration' },
            { label: 'Audit Logs', icon: History, route: 'admin.audit-logs.index', permission: 'view-audit-logs' }
        ]
    }
];

const getBadgeValue = (badgeName) => page.props.badges?.[badgeName] || 0;

const getDotColorClass = (dotName) => {
    if (!dotName) return 'bg-rose-500 shadow-[0_0_8px_rgba(244,63,94,0.6)]';
    if (dotName.startsWith('badgeDraft')) {
        return 'bg-amber-500 shadow-[0_0_8px_rgba(245,158,11,0.6)]';
    }
    return 'bg-rose-500 shadow-[0_0_8px_rgba(244,63,94,0.6)]';
};

const hasGroupUnfinishedWork = (item) => {
    if (item.badge && getBadgeValue(item.badge) > 0) return true;
    if (item.children) {
        return item.children.some(child => child.dot && getBadgeValue(child.dot) > 0);
    }
    return false;
};

const getGroupBeaconColorClass = (item) => {
    if (item.badge) {
        const name = item.badge;
        if (name.includes('Pending') || name.includes('Overdue') || name.includes('Payment') || name.includes('ClientOrder') || name.includes('Invoice')) {
            return 'bg-rose-500 shadow-[0_0_8px_rgba(244,63,94,0.6)]';
        }
    }
    if (item.children) {
        const hasRose = item.children.some(child => child.dot && !child.dot.startsWith('badgeDraft'));
        if (hasRose) return 'bg-rose-500 shadow-[0_0_8px_rgba(244,63,94,0.6)]';
    }
    return 'bg-amber-500 shadow-[0_0_8px_rgba(245,158,11,0.6)]';
};

const getBadgeColorClass = (badgeName) => {
    if (!badgeName) return 'bg-slate-700 border-slate-600 text-white';
    if (badgeName.includes('Purchasing') || badgeName.includes('HR') || badgeName.includes('Inventory')) {
        return 'bg-amber-500/15 border-amber-500/30 text-amber-400 font-bold';
    }
    if (badgeName.includes('Accounting')) {
        return 'bg-amber-500/15 border-amber-500/30 text-amber-400 font-bold';
    }
    return 'bg-rose-500/15 border-rose-500/30 text-rose-400 font-bold';
};

// =========================================================
// PERBAIKAN & UTILITIES UNTUK SESSION STORAGE
// Menyimpan menu yang sedang dibuka agar transisi menutup saat pindah halaman tetap halus
// =========================================================
const getSavedOpenMenus = () => {
    try {
        const saved = sessionStorage.getItem('admin-sidebar-open-menus');
        return saved ? JSON.parse(saved) : {};
    } catch (e) {
        return {};
    }
};

const saveOpenMenus = (menus) => {
    try {
        sessionStorage.setItem('admin-sidebar-open-menus', JSON.stringify(menus));
    } catch (e) {
        // ignore
    }
};

const initialOpenMenus = getSavedOpenMenus();

// Pastikan menu group yang aktif saat ini selalu terbuka
menuGroups.forEach(group => {
    group.items.forEach(item => {
        if (item.children && checkActiveGroup(item.children)) {
            initialOpenMenus[item.key] = true;
        }
    });
});

// Masukkan hasil perhitungan langsung ke dalam ref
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
    // Kita tunggu sedikit waktu setelah mount agar browser menggambar (paint) 
    // tinggi awal (expanded) dari parent menu yang terbuka sebelumnya,
    // lalu kita tutup menu yang tidak aktif sehingga memicu efek transisi CSS slide-up yang halus.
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
                
                <li v-if="!group.permission || $can(group.permission)">
                    <hr v-if="index !== 0" class="my-2 border-white/5 transition-opacity duration-300" :class="isCollapsed ? 'mx-2' : 'mx-4'" />
                    <ul class="space-y-0.5">
                        <template v-for="item in group.items" :key="item.label">
                            
                            <li v-if="!item.children && (!item.permission || $can(item.permission))" class="relative">
                                <Link :href="route(item.route)" class="relative flex items-center h-11 rounded-lg transition-all duration-300 overflow-hidden group" :class="[ isCollapsed ? 'w-11' : 'w-full', isRouteActive(item) ? 'text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' ]">
                                    <template v-if="isRouteActive(item)">
                                        <div class="absolute inset-0 bg-slate-800 border border-slate-700/50 z-0"></div>
                                        <div class="absolute left-0 top-2.5 bottom-2.5 w-1 bg-white rounded-r-sm z-10 shadow-[0_0_8px_rgba(255,255,255,0.3)]"></div>
                                    </template>
                                    <div class="w-11 h-11 shrink-0 flex items-center justify-center relative z-10">
                                        <component :is="item.icon" :size="20" :stroke-width="2" class="transition-colors" :class="isRouteActive(item) ? 'text-white' : 'group-hover:text-white'" />
                                    </div>
                                    <div class="flex-1 ml-3 flex items-center whitespace-nowrap transition-opacity duration-300 relative z-10" :class="isCollapsed ? 'opacity-0' : 'opacity-100'">
                                        <span class="text-sm font-medium truncate">{{ item.label }}</span>
                                    </div>
                                </Link>
                            </li>

                            <li v-else-if="item.children && $can(item.children.filter(c => !c.isHeader).map(c => c.permission))" class="relative">
                                <button @click="toggleMenu(item.key)" type="button" class="relative flex items-center text-left h-11 rounded-lg transition-all duration-300 overflow-hidden group focus:outline-none" :class="[ isCollapsed ? 'w-11' : 'w-full', checkActiveGroup(item.children) ? 'text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' ]">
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
                                    <div class="flex-1 ml-3 pr-3 flex items-center justify-between whitespace-nowrap transition-opacity duration-300 relative z-10" :class="isCollapsed ? 'opacity-0' : 'opacity-100'">
                                        <span class="text-sm font-medium">{{ item.label }}</span>
                                        <div class="flex items-center">
                                            <span v-if="item.badge && getBadgeValue(item.badge) > 0" 
                                                  :class="['mr-2 border text-[10px] px-2 py-0.5 rounded-full transition-colors duration-300', getBadgeColorClass(item.badge)]">
                                                {{ getBadgeValue(item.badge) }}
                                            </span>
                                            <ChevronDown :size="16" class="transition-transform duration-300" :class="openMenus[item.key] ? 'rotate-180 text-white' : 'text-slate-500'" />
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

                                                <Link v-else-if="$can(child.permission)" :href="route(child.route)" class="relative flex items-start py-2 pr-3 text-[13px] transition-colors rounded-md group" :class="isRouteActive(child) ? 'text-white font-medium' : 'text-slate-400 font-normal hover:text-white'">
                                                    <span v-if="isRouteActive(child)" class="absolute -left-[21px] top-3 w-2 h-2 rounded-full bg-white ring-4 ring-brand"></span>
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
