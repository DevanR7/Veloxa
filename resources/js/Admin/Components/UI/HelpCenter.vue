<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { 
    X, BookOpen, Search, LayoutDashboard, UserCog, Package, FolderOpen, 
    Users, ShoppingCart, Receipt, SlidersHorizontal, RotateCcw, FileCheck2, 
    ShoppingBag, PackageMinus, ClipboardCheck, ArrowRightLeft, CheckCircle, 
    WalletCards, RefreshCcw, CreditCard, LineChart, Network, NotebookPen, 
    Building2, ShieldCheck, LockKeyhole, FileBarChart, Settings, Store, 
    Landmark, Shield, Megaphone, HardDriveDownload, ChevronLeft, Banknote,
    CalendarClock, Clock, UserCheck, FileSignature, Building, Images, BadgeCheck, DatabaseBackup,
    FileEdit, Truck, PackageCheck, MessageSquareQuote, FileSpreadsheet, ClipboardList,
    FolderKanban, MessageSquare, Undo2, FileOutput, Star, History, Printer, Ruler
} from 'lucide-vue-next';

// IMPORT INDIVIDUAL MODULAR HELP COMPONENTS
import DashboardHelp from './HelpPartials/DashboardHelp.vue';
import ProfileHelp from './HelpPartials/ProfileHelp.vue';
import ProductsHelp from './HelpPartials/ProductsHelp.vue';
import CategoriesUnitsHelp from './HelpPartials/CategoriesUnitsHelp.vue';
import RelationsHelp from './HelpPartials/RelationsHelp.vue';
import SalesOrdersHelp from './HelpPartials/SalesOrdersHelp.vue';
import InvoicesHelp from './HelpPartials/InvoicesHelp.vue';
import InvoiceAdjustmentsHelp from './HelpPartials/InvoiceAdjustmentsHelp.vue';
import SalesReturnsHelp from './HelpPartials/SalesReturnsHelp.vue';
import ClientApprovalHelp from './HelpPartials/ClientApprovalHelp.vue';
import PurchaseOrdersHelp from './HelpPartials/PurchaseOrdersHelp.vue';
import PurchaseReturnsAdjustmentsHelp from './HelpPartials/PurchaseReturnsAdjustmentsHelp.vue';
import StockOpnamesHelp from './HelpPartials/StockOpnamesHelp.vue';
import StockTransfersHelp from './HelpPartials/StockTransfersHelp.vue';
import PaymentClearanceHelp from './HelpPartials/PaymentClearanceHelp.vue';
import ExpensesHelp from './HelpPartials/ExpensesHelp.vue';
import InternalTransfersHelp from './HelpPartials/InternalTransfersHelp.vue';
import LoansHelp from './HelpPartials/LoansHelp.vue';
import EquityHelp from './HelpPartials/EquityHelp.vue';
import ChartOfAccountsHelp from './HelpPartials/ChartOfAccountsHelp.vue';
import ManualJournalsHelp from './HelpPartials/ManualJournalsHelp.vue';
import FixedAssetsHelp from './HelpPartials/FixedAssetsHelp.vue';
import BankReconciliationsHelp from './HelpPartials/BankReconciliationsHelp.vue';
import ClosingBookHelp from './HelpPartials/ClosingBookHelp.vue';
import ReportsHelp from './HelpPartials/ReportsHelp.vue';
import SettingsHelp from './HelpPartials/SettingsHelp.vue';
import BranchesHelp from './HelpPartials/BranchesHelp.vue';
import CompanyBankAccountsHelp from './HelpPartials/CompanyBankAccountsHelp.vue';
import PaymentMethodsHelp from './HelpPartials/PaymentMethodsHelp.vue';
import ShippingProvidersHelp from './HelpPartials/ShippingProvidersHelp.vue';
import UsersHelp from './HelpPartials/UsersHelp.vue';
import RolesHelp from './HelpPartials/RolesHelp.vue';
import AnnouncementsHelp from './HelpPartials/AnnouncementsHelp.vue';
import MigrationHelp from './HelpPartials/MigrationHelp.vue';
import CostCentersHelp from './HelpPartials/CostCentersHelp.vue';
import BudgetsHelp from './HelpPartials/BudgetsHelp.vue';
import RecurringJournalsHelp from './HelpPartials/RecurringJournalsHelp.vue';
// import CurrenciesHelp from './HelpPartials/CurrenciesHelp.vue';
import PresenceSchedulesHelp from './HelpPartials/PresenceSchedulesHelp.vue';
import PresenceSessionsHelp from './HelpPartials/PresenceSessionsHelp.vue';
import PresenceLogsHelp from './HelpPartials/PresenceLogsHelp.vue';
import MyPresenceHelp from './HelpPartials/MyPresenceHelp.vue';
import EmployeesHelp from './HelpPartials/EmployeesHelp.vue';
import EmployeeContractsHelp from './HelpPartials/EmployeeContractsHelp.vue';
import JobTitlesHelp from './HelpPartials/JobTitlesHelp.vue';
import DepartmentsHelp from './HelpPartials/DepartmentsHelp.vue';
import CompanyGalleriesHelp from './HelpPartials/CompanyGalleriesHelp.vue';
import BackupsHelp from './HelpPartials/BackupsHelp.vue';
import ClientsHelp from './HelpPartials/ClientsHelp.vue';
import ClientUsersHelp from './HelpPartials/ClientUsersHelp.vue';
import SalesQuotationsHelp from './HelpPartials/SalesQuotationsHelp.vue';
import DeliveryOrdersHelp from './HelpPartials/DeliveryOrdersHelp.vue';
import GoodsReceiptNotesHelp from './HelpPartials/GoodsReceiptNotesHelp.vue';
import ProductReviewsHelp from './HelpPartials/ProductReviewsHelp.vue';
import BillOfMaterialsHelp from './HelpPartials/BillOfMaterialsHelp.vue';
import ProductionOrdersHelp from './HelpPartials/ProductionOrdersHelp.vue';
import CRMLeadsHelp from './HelpPartials/CRMLeadsHelp.vue';
import ProjectsHelp from './HelpPartials/ProjectsHelp.vue';
import PayrollHelp from './HelpPartials/PayrollHelp.vue';
import ReimbursementsHelp from './HelpPartials/ReimbursementsHelp.vue';
import LeaveRequestsHelp from './HelpPartials/LeaveRequestsHelp.vue';
import EfakturHelp from './HelpPartials/EfakturHelp.vue';
import ChatCenterHelp from './HelpPartials/ChatCenterHelp.vue';
import TaxesHelp from './HelpPartials/TaxesHelp.vue';
import AuditLogsHelp from './HelpPartials/AuditLogsHelp.vue';
import PrintTemplatesHelp from './HelpPartials/PrintTemplatesHelp.vue';
import UnitsHelp from './HelpPartials/UnitsHelp.vue';

const helpComponents = {
    dashboard: DashboardHelp,
    profile: ProfileHelp,
    products: ProductsHelp,
    categories_units: CategoriesUnitsHelp,
    units: UnitsHelp,
    relations: RelationsHelp,
    sales_orders: SalesOrdersHelp,
    invoices: InvoicesHelp,
    invoice_adjustments: InvoiceAdjustmentsHelp,
    sales_returns: SalesReturnsHelp,
    client_approval: ClientApprovalHelp,
    purchase_orders: PurchaseOrdersHelp,
    purchase_returns_adjustments: PurchaseReturnsAdjustmentsHelp,
    stock_opnames: StockOpnamesHelp,
    stock_transfers: StockTransfersHelp,
    payment_clearance: PaymentClearanceHelp,
    expenses: ExpensesHelp,
    internal_transfers: InternalTransfersHelp,
    loans: LoansHelp,
    equity: EquityHelp,
    chart_of_accounts: ChartOfAccountsHelp,
    manual_journals: ManualJournalsHelp,
    fixed_assets: FixedAssetsHelp,
    bank_reconciliations: BankReconciliationsHelp,
    closing_book: ClosingBookHelp,
    reports: ReportsHelp,
    settings: SettingsHelp,
    print_templates: PrintTemplatesHelp,
    branches: BranchesHelp,
    company_bank_accounts: CompanyBankAccountsHelp,
    payment_methods: PaymentMethodsHelp,
    shipping_providers: ShippingProvidersHelp,
    users: UsersHelp,
    roles: RolesHelp,
    announcements: AnnouncementsHelp,
    migration: MigrationHelp,
    cost_centers: CostCentersHelp,
    budgets: BudgetsHelp,
    recurring_journals: RecurringJournalsHelp,
    // currencies: CurrenciesHelp,
    presence_schedules: PresenceSchedulesHelp,
    presence_sessions: PresenceSessionsHelp,
    presence_logs: PresenceLogsHelp,
    my_presence: MyPresenceHelp,
    employees: EmployeesHelp,
    employee_contracts: EmployeeContractsHelp,
    job_titles: JobTitlesHelp,
    departments: DepartmentsHelp,
    company_galleries: CompanyGalleriesHelp,
    backups: BackupsHelp,
    clients: ClientsHelp,
    client_users: ClientUsersHelp,
    sales_quotations: SalesQuotationsHelp,
    delivery_orders: DeliveryOrdersHelp,
    goods_receipt_notes: GoodsReceiptNotesHelp,
    product_reviews: ProductReviewsHelp,
    bill_of_materials: BillOfMaterialsHelp,
    production_orders: ProductionOrdersHelp,
    crm_leads: CRMLeadsHelp,
    projects: ProjectsHelp,
    payroll: PayrollHelp,
    reimbursements: ReimbursementsHelp,
    leave_requests: LeaveRequestsHelp,
    efaktur: EfakturHelp,
    chat_center: ChatCenterHelp,
    taxes: TaxesHelp,
    audit_logs: AuditLogsHelp
};

const isOpen = ref(false);
const searchQuery = ref('');
const searchInputRef = ref(null);
const selectedModuleKey = ref(null);
const activeCategoryFilter = ref('Semua');

const modules = [
    {
        key: 'dashboard',
        title: 'Pusat Kendali (Dashboard)',
        category: 'Utama',
        icon: LayoutDashboard,
        routes: ['admin.dashboard'],
        color: 'text-blue-600 dark:text-blue-400',
        bg: 'bg-blue-100 dark:bg-blue-900/30'
    },
    {
        key: 'profile',
        title: 'Pengaturan Akun',
        category: 'Utama',
        icon: UserCog,
        routes: ['admin.profile.*'],
        color: 'text-blue-600 dark:text-blue-400',
        bg: 'bg-blue-100 dark:bg-blue-900/30'
    },
    {
        key: 'products',
        title: 'Master Produk',
        category: 'Inventori',
        icon: Package,
        routes: ['admin.products.*'],
        color: 'text-purple-600 dark:text-purple-400',
        bg: 'bg-purple-100 dark:bg-purple-900/30'
    },
    {
        key: 'categories_units',
        title: 'Kategori & Merek Produk',
        category: 'Inventori',
        icon: FolderOpen,
        routes: ['admin.categories.*', 'admin.brands.*'],
        color: 'text-purple-600 dark:text-purple-400',
        bg: 'bg-purple-100 dark:bg-purple-900/30'
    },
    {
        key: 'clients',
        title: 'Data Perusahaan Klien (Clients)',
        category: 'Relasi',
        icon: Building2,
        routes: ['admin.clients.*'],
        color: 'text-teal-600 dark:text-teal-400',
        bg: 'bg-teal-100 dark:bg-teal-900/30'
    },
    {
        key: 'client_users',
        title: 'Akun Portal Klien (Client Users)',
        category: 'Relasi',
        icon: UserCheck,
        routes: ['admin.client-users.*'],
        color: 'text-sky-600 dark:text-sky-400',
        bg: 'bg-sky-100 dark:bg-sky-900/30'
    },
    {
        key: 'relations',
        title: 'Manajemen Pemasok (Suppliers)',
        category: 'Relasi',
        icon: Users,
        routes: ['admin.suppliers.*'],
        color: 'text-emerald-600 dark:text-emerald-400',
        bg: 'bg-emerald-100 dark:bg-emerald-900/30'
    },
    {
        key: 'sales_orders',
        title: 'Sales Orders (SO)',
        category: 'Transaksi Jual',
        icon: ShoppingCart,
        routes: ['admin.sales-orders.*', 'admin.sales-commissions.*'],
        color: 'text-blue-600 dark:text-blue-400',
        bg: 'bg-blue-100 dark:bg-blue-900/30'
    },
    {
        key: 'invoices',
        title: 'Invoice Penjualan Resmi',
        category: 'Transaksi Jual',
        icon: Receipt,
        routes: ['admin.invoices.*'],
        color: 'text-emerald-600 dark:text-emerald-400',
        bg: 'bg-emerald-100 dark:bg-emerald-900/30'
    },
    {
        key: 'invoice_adjustments',
        title: 'Nota Penyesuaian (Adjustment)',
        category: 'Transaksi Jual',
        icon: SlidersHorizontal,
        routes: ['admin.invoice-adjustments.*'],
        color: 'text-indigo-600 dark:text-indigo-400',
        bg: 'bg-indigo-100 dark:bg-indigo-900/30'
    },
    {
        key: 'cost_centers',
        title: 'Pusat Biaya (Cost Centers)',
        category: 'Konfigurasi',
        icon: Network,
        routes: ['admin.cost-centers.*'],
        color: 'text-indigo-600 dark:text-indigo-400',
        bg: 'bg-indigo-100 dark:bg-indigo-900/30'
    },
    {
        key: 'sales_returns',
        title: 'Retur Penjualan',
        category: 'Transaksi Jual',
        icon: RotateCcw,
        routes: ['admin.sales-returns.*', 'admin.invoice-returns.*'],
        color: 'text-rose-600 dark:text-rose-400',
        bg: 'bg-rose-100 dark:bg-rose-900/30'
    },
    {
        key: 'client_approval',
        title: 'Pusat Persetujuan Portal Klien',
        category: 'Sales',
        icon: FileCheck2,
        routes: ['admin.client-order-reviews.*', 'admin.order-change-requests.*'],
        color: 'text-amber-600 dark:text-amber-400',
        bg: 'bg-amber-100 dark:bg-amber-900/30'
    },
    {
        key: 'purchase_orders',
        title: 'Purchase Orders (PO)',
        category: 'Pembelian',
        icon: ShoppingBag,
        routes: ['admin.purchase-orders.*'],
        color: 'text-emerald-600 dark:text-emerald-400',
        bg: 'bg-emerald-100 dark:bg-emerald-900/30'
    },
    {
        key: 'purchase_returns_adjustments',
        title: 'Retur & Koreksi Pembelian',
        category: 'Pembelian',
        icon: PackageMinus,
        routes: ['admin.purchase-order-adjustments.*', 'admin.purchase-returns.*'],
        color: 'text-rose-600 dark:text-rose-400',
        bg: 'bg-rose-100 dark:bg-rose-900/30'
    },
    {
        key: 'stock_opnames',
        title: 'Stok Opname',
        category: 'Inventori',
        icon: ClipboardCheck,
        routes: ['admin.stock-opnames.*'],
        color: 'text-green-600 dark:text-green-400',
        bg: 'bg-green-100 dark:bg-green-900/30'
    },
    {
        key: 'stock_transfers',
        title: 'Mutasi (Transfer) Stok Antar Cabang',
        category: 'Inventori',
        icon: ArrowRightLeft,
        routes: ['admin.stock-transfers.*'],
        color: 'text-indigo-600 dark:text-indigo-400',
        bg: 'bg-indigo-100 dark:bg-indigo-900/30'
    },
    {
        key: 'payment_clearance',
        title: 'Pos Pemeriksaan Kliring',
        category: 'Pembayaran',
        icon: CheckCircle,
        routes: ['admin.payment-clearance.*', 'admin.bulk-invoice-payments.*', 'admin.bulk-purchase-payments.*', 'admin.payments.*'],
        color: 'text-teal-600 dark:text-teal-400',
        bg: 'bg-teal-100 dark:bg-teal-900/30'
    },
    {
        key: 'expenses',
        title: 'Biaya Operasional (Opex)',
        category: 'Akuntansi',
        icon: WalletCards,
        routes: ['admin.expenses.*'],
        color: 'text-red-600 dark:text-red-400',
        bg: 'bg-red-100 dark:bg-red-900/30'
    },
    {
        key: 'internal_transfers',
        title: 'Transfer Kas Internal',
        category: 'Akuntansi',
        icon: RefreshCcw,
        routes: ['admin.internal-transfers.*'],
        color: 'text-blue-600 dark:text-blue-400',
        bg: 'bg-blue-100 dark:bg-blue-900/30'
    },
    {
        key: 'loans',
        title: 'Manajemen Fasilitas Pinjaman',
        category: 'Akuntansi',
        icon: CreditCard,
        routes: ['admin.loans.*', 'admin.loan-payments.*'],
        color: 'text-indigo-600 dark:text-indigo-400',
        bg: 'bg-indigo-100 dark:bg-indigo-900/30'
    },
    {
        key: 'equity',
        title: 'Pintu Transaksi Ekuitas (Modal)',
        category: 'Akuntansi',
        icon: LineChart,
        routes: ['admin.equity-transactions.*'],
        color: 'text-green-600 dark:text-green-400',
        bg: 'bg-green-100 dark:bg-green-900/30'
    },
    {
        key: 'budgets',
        title: 'Anggaran (Budgets)',
        category: 'Akuntansi',
        icon: LineChart,
        routes: ['admin.budgets.*'],
        color: 'text-blue-600 dark:text-blue-400',
        bg: 'bg-blue-100 dark:bg-blue-900/30'
    },
    {
        key: 'recurring_journals',
        title: 'Jurnal Berulang (Recurring Journals)',
        category: 'Akuntansi',
        icon: NotebookPen,
        routes: ['admin.recurring-journals.*'],
        color: 'text-purple-600 dark:text-purple-400',
        bg: 'bg-purple-100 dark:bg-purple-900/30'
    },
    {
        key: 'chart_of_accounts',
        title: 'Bagan Akun (Chart of Accounts)',
        category: 'Akuntansi',
        icon: Network,
        routes: ['admin.chart-of-accounts.*'],
        color: 'text-orange-600 dark:text-orange-400',
        bg: 'bg-orange-100 dark:bg-orange-900/30'
    },
    {
        key: 'manual_journals',
        title: 'Ruang Jurnal Umum Manual',
        category: 'Akuntansi',
        icon: NotebookPen,
        routes: ['admin.manual-journals.*'],
        color: 'text-green-600 dark:text-green-400',
        bg: 'bg-green-100 dark:bg-green-900/30'
    },
    {
        key: 'fixed_assets',
        title: 'Brankas Aset Tetap',
        category: 'Akuntansi',
        icon: Building2,
        routes: ['admin.fixed-assets.*', 'admin.depreciation.*'],
        color: 'text-indigo-600 dark:text-indigo-400',
        bg: 'bg-indigo-100 dark:bg-indigo-900/30'
    },
    {
        key: 'bank_reconciliations',
        title: 'Rekonsiliasi Bank',
        category: 'Akuntansi',
        icon: ShieldCheck,
        routes: ['admin.bank-reconciliations.*'],
        color: 'text-green-600 dark:text-green-400',
        bg: 'bg-green-100 dark:bg-green-900/30'
    },
    {
        key: 'closing_book',
        title: 'Gembok Tutup Buku',
        category: 'Akuntansi',
        icon: LockKeyhole,
        routes: ['admin.closing-book.*'],
        color: 'text-red-600 dark:text-red-400',
        bg: 'bg-red-100 dark:bg-red-900/30'
    },
    {
        key: 'reports',
        title: 'Laporan & Analitik Puncak',
        category: 'Akuntansi',
        icon: FileBarChart,
        routes: ['admin.reports.*'],
        color: 'text-blue-600 dark:text-blue-400',
        bg: 'bg-blue-100 dark:bg-blue-900/30'
    },
    {
        key: 'settings',
        title: 'Profil Perusahaan & Konfigurasi Sistem',
        category: 'Konfigurasi',
        icon: Settings,
        routes: ['admin.settings.*', 'admin.sales-targets.*'],
        color: 'text-red-600 dark:text-red-400',
        bg: 'bg-red-100 dark:bg-red-900/30'
    },
    {
        key: 'print_templates',
        title: 'Format Cetak Dokumen (Print Templates)',
        category: 'Konfigurasi',
        icon: Printer,
        routes: ['admin.print-templates.*'],
        color: 'text-sky-600 dark:text-sky-400',
        bg: 'bg-sky-100 dark:bg-sky-900/30'
    },
    {
        key: 'taxes',
        title: 'Tarif & Manajemen Pajak',
        category: 'Konfigurasi',
        icon: Receipt,
        routes: ['admin.taxes.*'],
        color: 'text-emerald-600 dark:text-emerald-400',
        bg: 'bg-emerald-100 dark:bg-emerald-900/30'
    },
    {
        key: 'branches',
        title: 'Manajemen Markas (Cabang)',
        category: 'Konfigurasi',
        icon: Store,
        routes: ['admin.branches.*'],
        color: 'text-indigo-600 dark:text-indigo-400',
        bg: 'bg-indigo-100 dark:bg-indigo-900/30'
    },
    {
        key: 'company_bank_accounts',
        title: 'Rekening Bank Perusahaan',
        category: 'Konfigurasi',
        icon: Landmark,
        routes: ['admin.company-bank-accounts.*'],
        color: 'text-teal-600 dark:text-teal-400',
        bg: 'bg-teal-100 dark:bg-teal-900/30'
    },
    {
        key: 'payment_methods',
        title: 'Metode Pembayaran',
        category: 'Konfigurasi',
        icon: CreditCard,
        routes: ['admin.payment-methods.*'],
        color: 'text-emerald-600 dark:text-emerald-400',
        bg: 'bg-emerald-100 dark:bg-emerald-900/30'
    },
    {
        key: 'shipping_providers',
        title: 'Metode Pengiriman (Ekspedisi & API)',
        category: 'Konfigurasi',
        icon: Truck,
        routes: ['admin.shipping-providers.*', 'admin.shipping.*'],
        color: 'text-purple-600 dark:text-purple-400',
        bg: 'bg-purple-100 dark:bg-purple-900/30'
    },
    {
        key: 'units',
        title: 'Satuan Produk (Units)',
        category: 'Konfigurasi',
        icon: Ruler,
        routes: ['admin.units.*'],
        color: 'text-amber-600 dark:text-amber-400',
        bg: 'bg-amber-100 dark:bg-amber-900/30'
    },
    {
        key: 'users',
        title: 'Daftar Pengguna (Users)',
        category: 'Konfigurasi',
        icon: Users,
        routes: ['admin.users.*'],
        color: 'text-indigo-600 dark:text-indigo-400',
        bg: 'bg-indigo-100 dark:bg-indigo-900/30'
    },
    {
        key: 'roles',
        title: 'Peran & Hak Akses (Roles)',
        category: 'Konfigurasi',
        icon: Shield,
        routes: ['admin.roles.*'],
        color: 'text-slate-600 dark:text-slate-400',
        bg: 'bg-slate-100 dark:bg-slate-900/30'
    },
    {
        key: 'announcements',
        title: 'Pengumuman (Toa Digital)',
        category: 'Konfigurasi',
        icon: Megaphone,
        routes: ['admin.announcements.*'],
        color: 'text-blue-600 dark:text-blue-400',
        bg: 'bg-blue-100 dark:bg-blue-900/30'
    },
    {
        key: 'migration',
        title: 'Terowongan Migrasi Data',
        category: 'Utilities',
        icon: HardDriveDownload,
        routes: ['admin.migration.*', 'admin.data-migration.*'],
        color: 'text-blue-600 dark:text-blue-400',
        bg: 'bg-blue-100 dark:bg-blue-900/30'
    },
    {
        key: 'audit_logs',
        title: 'Jejak Rekam Aktivitas (Audit Logs)',
        category: 'Utilities',
        icon: History,
        routes: ['admin.audit-logs.*'],
        color: 'text-amber-600 dark:text-amber-400',
        bg: 'bg-amber-100 dark:bg-amber-900/30'
    },
    {
        key: 'presence_schedules',
        title: 'Jadwal Presensi',
        category: 'Kehadiran',
        icon: CalendarClock,
        routes: ['admin.presence-schedules.*', 'admin.hr.presence-schedules.*', 'admin.hr.shifts.*'],
        color: 'text-blue-600 dark:text-blue-400',
        bg: 'bg-blue-100 dark:bg-blue-900/30'
    },
    {
        key: 'presence_sessions',
        title: 'Sesi Presensi',
        category: 'Kehadiran',
        icon: Clock,
        routes: ['admin.presence-sessions.*', 'admin.hr.presence-sessions.*'],
        color: 'text-purple-600 dark:text-purple-400',
        bg: 'bg-purple-100 dark:bg-purple-900/30'
    },
    {
        key: 'presence_logs',
        title: 'Data Presensi (Logs)',
        category: 'Kehadiran',
        icon: ClipboardCheck,
        routes: ['admin.presence-logs.*', 'admin.hr.presence-logs.*', 'admin.hr.overtime-requests.*'],
        color: 'text-emerald-600 dark:text-emerald-400',
        bg: 'bg-emerald-100 dark:bg-emerald-900/30'
    },
    {
        key: 'my_presence',
        title: 'Presensi Saya',
        category: 'Kehadiran',
        icon: UserCheck,
        routes: ['admin.my-presence.*', 'admin.hr.my-presence.*'],
        color: 'text-teal-600 dark:text-teal-400',
        bg: 'bg-teal-100 dark:bg-teal-900/30'
    },
    {
        key: 'employees',
        title: 'Daftar Karyawan',
        category: 'HR',
        icon: Users,
        routes: ['admin.employees.*', 'admin.hr.employees.*'],
        color: 'text-blue-600 dark:text-blue-400',
        bg: 'bg-blue-100 dark:bg-blue-900/30'
    },
    {
        key: 'employee_contracts',
        title: 'Kontrak Kerja',
        category: 'HR',
        icon: FileSignature,
        routes: ['admin.employee-contracts.*', 'admin.hr.employee-contracts.*'],
        color: 'text-amber-600 dark:text-amber-400',
        bg: 'bg-amber-100 dark:bg-amber-900/30'
    },
    {
        key: 'job_titles',
        title: 'Jabatan Karyawan',
        category: 'HR',
        icon: BadgeCheck,
        routes: ['admin.job-titles.*', 'admin.hr.job-titles.*'],
        color: 'text-emerald-600 dark:text-emerald-400',
        bg: 'bg-emerald-100 dark:bg-emerald-900/30'
    },
    {
        key: 'departments',
        title: 'Departemen / Divisi',
        category: 'HR',
        icon: Building,
        routes: ['admin.departments.*', 'admin.hr.departments.*'],
        color: 'text-purple-600 dark:text-purple-400',
        bg: 'bg-purple-100 dark:bg-purple-900/30'
    },
    {
        key: 'company_galleries',
        title: 'Galeri Perusahaan',
        category: 'Konfigurasi',
        icon: Images,
        routes: ['admin.company-gallery.*', 'admin.company-galleries.*'],
        color: 'text-teal-600 dark:text-teal-400',
        bg: 'bg-teal-100 dark:bg-teal-900/30'
    },
    {
        key: 'backups',
        title: 'Manajemen Backup',
        category: 'Utilities',
        icon: DatabaseBackup,
        routes: ['admin.backups.*'],
        color: 'text-indigo-600 dark:text-indigo-400',
        bg: 'bg-indigo-100 dark:bg-indigo-900/30'
    },
    {
        key: 'sales_quotations',
        title: 'Sales Quotation (Penawaran Harga)',
        category: 'Transaksi Jual',
        icon: FileEdit,
        routes: ['admin.sales-quotations.*'],
        color: 'text-violet-600 dark:text-violet-400',
        bg: 'bg-violet-100 dark:bg-violet-900/30'
    },
    {
        key: 'delivery_orders',
        title: 'Surat Jalan (Delivery Orders)',
        category: 'Transaksi Jual',
        icon: Truck,
        routes: ['admin.delivery-orders.*'],
        color: 'text-orange-600 dark:text-orange-400',
        bg: 'bg-orange-100 dark:bg-orange-900/30'
    },
    {
        key: 'goods_receipt_notes',
        title: 'Penerimaan Barang (GRN)',
        category: 'Pembelian',
        icon: PackageCheck,
        routes: ['admin.goods-receipt-notes.*'],
        color: 'text-teal-600 dark:text-teal-400',
        bg: 'bg-teal-100 dark:bg-teal-900/30'
    },
    {
        key: 'product_reviews',
        title: 'Ulasan Produk (Product Reviews)',
        category: 'Inventori',
        icon: Star,
        routes: ['admin.product-reviews.*'],
        color: 'text-yellow-600 dark:text-yellow-400',
        bg: 'bg-yellow-100 dark:bg-yellow-900/30'
    },
    {
        key: 'bill_of_materials',
        title: 'Bill of Material (BOM)',
        category: 'Produksi',
        icon: FileSpreadsheet,
        routes: ['admin.bill-of-materials.*'],
        color: 'text-cyan-600 dark:text-cyan-400',
        bg: 'bg-cyan-100 dark:bg-cyan-900/30'
    },
    {
        key: 'production_orders',
        title: 'Perintah Produksi',
        category: 'Produksi',
        icon: ClipboardList,
        routes: ['admin.production-orders.*'],
        color: 'text-rose-600 dark:text-rose-400',
        bg: 'bg-rose-100 dark:bg-rose-900/30'
    },
    {
        key: 'crm_leads',
        title: 'CRM - Lead Management',
        category: 'Sales',
        icon: FolderKanban,
        routes: ['admin.leads.*', 'admin.crm.*'],
        color: 'text-sky-600 dark:text-sky-400',
        bg: 'bg-sky-100 dark:bg-sky-900/30'
    },
    {
        key: 'projects',
        title: 'Manajemen Proyek',
        category: 'Produksi',
        icon: FolderKanban,
        routes: ['admin.projects.*', 'admin.project-material-usages.*'],
        color: 'text-indigo-600 dark:text-indigo-400',
        bg: 'bg-indigo-100 dark:bg-indigo-900/30'
    },
    {
        key: 'payroll',
        title: 'Penggajian (Payroll)',
        category: 'HR',
        icon: Banknote,
        routes: ['admin.payrolls.*', 'admin.payroll.*', 'admin.hr.payroll.*', 'admin.hr.payroll-components.*'],
        color: 'text-emerald-600 dark:text-emerald-400',
        bg: 'bg-emerald-100 dark:bg-emerald-900/30'
    },
    {
        key: 'reimbursements',
        title: 'Klaim Biaya (Reimbursement)',
        category: 'HR',
        icon: RotateCcw,
        routes: ['admin.reimbursements.*'],
        color: 'text-violet-600 dark:text-violet-400',
        bg: 'bg-violet-100 dark:bg-violet-900/30'
    },
    {
        key: 'leave_requests',
        title: 'Pengajuan Cuti (Leave Requests)',
        category: 'HR',
        icon: CalendarClock,
        routes: ['admin.leave-requests.*', 'admin.leave-types.*', 'admin.leaves.*'],
        color: 'text-teal-600 dark:text-teal-400',
        bg: 'bg-teal-100 dark:bg-teal-900/30'
    },
    {
        key: 'efaktur',
        title: 'e-Faktur Pajak (NSFP & Export)',
        category: 'Akuntansi',
        icon: FileOutput,
        routes: ['admin.e-faktur.*', 'admin.nsfp.*', 'admin.tax-invoices.*', 'admin.efaktur-export.*', 'admin.efaktur-ranges.*'],
        color: 'text-slate-600 dark:text-slate-400',
        bg: 'bg-slate-100 dark:bg-slate-900/30'
    },
    {
        key: 'chat_center',
        title: 'Live Chat Center',
        category: 'Konfigurasi',
        icon: MessageSquare,
        routes: ['admin.chats.*', 'admin.chat.*'],
        color: 'text-blue-600 dark:text-blue-400',
        bg: 'bg-blue-100 dark:bg-blue-900/30'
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

const goBackAndFocusSearch = () => {
    selectedModuleKey.value = null;
    setTimeout(() => {
        if (searchInputRef.value) {
            searchInputRef.value.focus();
        }
    }, 100);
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

onMounted(() => {
    window.addEventListener('open-admin-help', openHelp);
    window.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeHelp();
    });
});

onUnmounted(() => {
    window.removeEventListener('open-admin-help', openHelp);
});
</script>

<template>
    <Teleport to="body">
        <div class="relative z-[100]" aria-labelledby="slide-over-title" role="dialog" aria-modal="true" :class="{ 'pointer-events-none': !isOpen }">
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
                                <div class="flex h-full flex-col bg-white dark:bg-gray-900 overflow-hidden border-0">
                                    
                                    <!-- Header Drawer (Sleek Slate Theme) -->
                                    <div class="bg-slate-900 dark:bg-slate-950 px-5 py-6 sm:px-8 border-b border-slate-800 shrink-0 flex items-center justify-between shadow-md relative overflow-hidden">
                                        <div class="absolute -top-10 -right-10 w-32 h-32 bg-slate-850 rounded-full blur-2xl opacity-40"></div>
                                        
                                        <div class="flex items-center gap-4 relative z-10">
                                            <div class="flex items-center justify-center w-12 h-12 rounded-lg bg-slate-850 text-white border border-slate-700 shadow-inner">
                                                <BookOpen class="text-blue-400" :size="24" />
                                            </div>
                                            <div>
                                                <h2 class="text-xl font-black text-white tracking-tight" id="slide-over-title">
                                                    Pusat Bantuan
                                                </h2>
                                                <p class="text-sm text-slate-400 mt-0.5 font-medium">Ensiklopedia & Logika Sistem</p>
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
                                    <div v-if="!selectedModuleKey" class="relative flex-1 flex flex-col overflow-hidden bg-gray-50 dark:bg-gray-900">
                                        <!-- Search Bar -->
                                        <div class="p-4 border-b border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900/50 shrink-0">
                                            <div class="relative">
                                                <Search class="absolute left-3.5 top-1/2 transform -translate-y-1/2 text-gray-400 dark:text-gray-500" :size="18" />
                                                <input 
                                                    ref="searchInputRef"
                                                    v-model="searchQuery" 
                                                    type="text" 
                                                    placeholder="Cari penjelasan modul..." 
                                                    class="w-full pl-10 pr-4 py-2.5 text-sm rounded-lg border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-855 focus:ring-2 focus:ring-brand focus:border-brand dark:text-white transition-all outline-none"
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

                                        <!-- Category Filters Tabs (Pills style with flex-wrap to avoid cutoff/clipping issues) -->
                                        <div class="px-5 py-3.5 bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800 flex flex-wrap gap-1.5 shrink-0">
                                            <button 
                                                v-for="cat in ['Semua', 'Utama', 'HR', 'Kehadiran', 'Inventori', 'Sales', 'Relasi', 'Transaksi Jual', 'Pembelian', 'Pembayaran', 'Akuntansi', 'Produksi', 'Konfigurasi', 'Utilities']" 
                                                :key="cat"
                                                @click="activeCategoryFilter = cat"
                                                type="button"
                                                class="px-2.5 py-1 text-xs font-semibold rounded-lg transition-colors border"
                                                :class="activeCategoryFilter === cat ? 'bg-slate-900 border-slate-900 text-white dark:bg-white dark:border-white dark:text-slate-900 shadow-sm' : 'bg-gray-50 border-gray-200 text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:bg-gray-800 dark:border-gray-700 dark:text-slate-400 dark:hover:bg-gray-700 dark:hover:text-white'"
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
                                                            class="flex items-center gap-4 p-3.5 bg-white dark:bg-gray-800 hover:bg-slate-50 dark:hover:bg-slate-800/80 rounded-lg border border-gray-200 dark:border-gray-800 text-left transition-all shadow-sm group"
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
                                                <div class="w-16 h-16 bg-gray-200 dark:bg-gray-800 rounded-full flex items-center justify-center mb-4 text-gray-400 dark:text-gray-500">
                                                    <Search :size="32" />
                                                </div>
                                                <h4 class="text-base font-bold text-gray-900 dark:text-white mb-1">Hasil tidak ditemukan</h4>
                                                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-xs">
                                                    Tidak ada modul yang cocok dengan filter dan keyword pencarian Anda.
                                                </p>
                                            </div>
                                        </div>

                                        <!-- Footer Directory -->
                                        <div class="px-5 py-4 sm:px-8 border-t border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900/50 flex items-center justify-between shrink-0">
                                            <p class="text-[10px] font-bold tracking-widest text-gray-400 dark:text-gray-500 uppercase">
                                                Trois Dinamika Sentosa &copy; {{ new Date().getFullYear() }}
                                            </p>
                                        </div>
                                    </div>

                                    <!-- DETAIL VIEW: SPECIFIC MODULE GUIDE -->
                                    <div v-else class="relative flex-1 flex flex-col overflow-hidden bg-gray-50 dark:bg-gray-900">
                                        <!-- Sub Header with Back Button & Quick Search -->
                                        <div class="px-4 py-2.5 border-b border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900/50 flex items-center justify-between shrink-0">
                                            <button 
                                                @click="goBack" 
                                                type="button" 
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-800 rounded-lg transition-colors cursor-pointer"
                                            >
                                                <ChevronLeft :size="16" />
                                                Daftar Semua Modul
                                            </button>
                                            <button 
                                                @click="goBackAndFocusSearch" 
                                                type="button" 
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded-lg transition-colors cursor-pointer"
                                            >
                                                <Search :size="14" />
                                                Cari Panduan Lain
                                            </button>
                                        </div>

                                        <!-- Guide Content Box -->
                                        <div class="flex-1 overflow-y-auto px-5 py-8 sm:px-8 custom-scrollbar">
                                            
                                            <!-- Module Title & Icon Header -->
                                            <div class="flex items-start gap-4 mb-6 border-b border-gray-200 dark:border-gray-800 pb-5 shrink-0">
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

                                            <!-- Render dynamic guides based on selectedModuleKey by mounting the individual partial view component -->
                                            <div class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                                                <component :is="helpComponents[selectedModuleKey]" />
                                            </div>

                                            <!-- Global Footer inside Detail Content -->
                                            <div v-if="selectedModuleKey !== 'dashboard'" class="mt-10 border-t border-gray-200 dark:border-gray-800 pt-6 text-center">
                                                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-widest mb-2">Butuh Bantuan Lebih Lanjut?</p>
                                                <p class="text-xs text-gray-500">Jika Anda menemui kejanggalan atau kendala pada sistem, silakan hubungi tim IT Support atau periksa <b>General Ledger (Buku Besar)</b> untuk melacak histori transaksi.</p>
                                            </div>

                                        </div>

                                        <!-- Footer Detail -->
                                        <div class="px-5 py-4 sm:px-8 border-t border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900/50 flex items-center justify-between shrink-0">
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

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: rgba(156, 163, 175, 0.3);
    border-radius: 4px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: rgba(156, 163, 175, 0.5);
}

.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>

