<script setup>
import { Link } from '@inertiajs/vue3';
import { 
    AlertTriangle, Lock, Package, BadgeAlert, FileEdit,
    ClipboardList, RefreshCw, Layers, CircleCheckBig,
    ChevronDown, ChevronUp, BellRing, Timer
} from 'lucide-vue-next';

const props = defineProps({
    systemAlerts: { type: Object, default: () => ({}) },
    pendingActions: { type: Object, default: () => ({}) },
    lowStockProducts: { type: Array, default: () => [] },
    lowStockCount: { type: Number, default: 0 },
    canViewFinancials: Boolean,
    canViewInventory: Boolean,
    expiringContracts: { type: Array, default: () => [] },
    creditExposureAlerts: { type: Array, default: () => [] },
    totalPendingCount: { type: Number, default: 0 },
    isOpen: { type: Boolean, default: true },
});

const emit = defineEmits(['update:isOpen']);

const toggle = () => emit('update:isOpen', !props.isOpen);

const getDaysRemaining = (endDate) => {
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const end = new Date(endDate);
    end.setHours(0, 0, 0, 0);
    const diffTime = end - today;
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    return diffDays;
};
</script>

<template>
    <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 overflow-hidden">

        <!-- ================================================================
             PANEL HEADER — Always Visible (Collapsible Trigger)
        ================================================================ -->
        <button
            @click="toggle"
            type="button"
            class="w-full flex items-center justify-between px-5 py-3.5 hover:bg-gray-50/60 dark:hover:bg-zinc-800/40 transition-colors"
        >
            <div class="flex items-center gap-3">
                <BellRing :size="16" class="text-slate-500 dark:text-zinc-400 shrink-0" />
                <span class="font-bold text-gray-900 dark:text-gray-100 text-sm">Menunggu Tindakan</span>
                <!-- Badge count -->
                <span v-if="totalPendingCount > 0"
                    class="inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full bg-red-500 text-white text-[10px] font-black leading-none shrink-0">
                    {{ totalPendingCount > 99 ? '99+' : totalPendingCount }}
                </span>
                <span v-else class="text-[10px] font-semibold text-green-600 dark:text-green-400 bg-green-50 dark:bg-green-900/20 px-2 py-0.5 rounded-full border border-green-200 dark:border-green-900/30">
                    Semua Beres
                </span>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-[9px] font-black uppercase tracking-widest bg-gray-100 dark:bg-zinc-800 text-gray-500 dark:text-gray-400 px-2 py-1 rounded hidden sm:block">
                    Action Required
                </span>
                <ChevronDown v-if="!isOpen" :size="16" class="text-slate-400 dark:text-zinc-500 shrink-0" />
                <ChevronUp v-else :size="16" class="text-slate-400 dark:text-zinc-500 shrink-0" />
            </div>
        </button>

        <!-- ================================================================
             PANEL BODY — Collapsible Content
        ================================================================ -->
        <div 
            class="grid transition-all duration-300 ease-in-out"
            :class="isOpen ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
        >
            <div class="overflow-hidden">
                <div class="border-t border-gray-100 dark:border-zinc-800">

                <!-- Empty State -->
                <div v-if="totalPendingCount === 0" class="flex flex-col items-center justify-center py-10">
                    <div class="w-14 h-14 rounded-full flex items-center justify-center mb-3 bg-green-50 dark:bg-green-900/20 border-2 border-dashed border-green-300 dark:border-green-800">
                        <CircleCheckBig :size="24" class="text-green-500 dark:text-green-400" />
                    </div>
                    <p class="text-xs font-bold text-gray-600 dark:text-zinc-400">Semua tugas beres!</p>
                    <p class="text-[11px] text-gray-400 dark:text-zinc-500 mt-0.5">Tidak ada tindakan yang tertunda.</p>
                </div>

                <!-- Alert Cards Grid -->
                <div v-else class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 text-left">

                    <!-- 1. Bank Reconciliation Warning -->
                    <div v-if="canViewFinancials && systemAlerts.needs_recon"
                        class="p-4 bg-yellow-50/60 dark:bg-yellow-950/10 border border-yellow-200 dark:border-yellow-900/30 rounded-lg flex items-start gap-3 hover:shadow-sm transition-all">
                        <div class="w-8 h-8 rounded-lg bg-yellow-100 dark:bg-yellow-900/40 text-yellow-600 dark:text-yellow-400 flex items-center justify-center shrink-0">
                            <AlertTriangle :size="16" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-yellow-900 dark:text-yellow-400 leading-tight">Rekonsiliasi Bank</p>
                            <p class="text-[11px] text-yellow-700 dark:text-yellow-400/80 mt-1 leading-normal">
                                <b>{{ systemAlerts.unreconciled_count > 99 ? '99+' : systemAlerts.unreconciled_count }} transaksi</b> hingga {{ systemAlerts.prev_month_name }} belum direkonsiliasi.
                            </p>
                            <Link :href="route('admin.bank-reconciliations.index')" class="text-[11px] font-bold text-yellow-800 dark:text-yellow-500 mt-1.5 hover:underline inline-flex items-center gap-0.5">
                                Selesaikan →
                            </Link>
                        </div>
                    </div>

                    <!-- 2. Closing Book Warning -->
                    <div v-if="canViewFinancials && systemAlerts.needs_closing"
                        class="p-4 bg-rose-50/60 dark:bg-rose-950/10 border border-rose-200 dark:border-rose-900/30 rounded-lg flex items-start gap-3 hover:shadow-sm transition-all">
                        <div class="w-8 h-8 rounded-lg bg-rose-100 dark:bg-rose-900/40 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                            <Lock :size="16" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-rose-900 dark:text-rose-400 leading-tight">Tutup Buku Tertunda</p>
                            <p class="text-[11px] text-rose-700 dark:text-rose-400/80 mt-1 leading-normal">
                                Tahun buku <b>{{ systemAlerts.prev_year }}</b> belum dikunci.
                            </p>
                            <Link :href="route('admin.closing-book.index')" class="text-[11px] font-bold text-rose-800 dark:text-rose-400 mt-1.5 hover:underline inline-flex items-center gap-0.5">
                                Proses Tutup Buku →
                            </Link>
                        </div>
                    </div>

                    <!-- 3. Low Stock Alert -->
                    <div v-if="canViewInventory && ((lowStockCount || lowStockProducts.length) > 0)"
                        class="p-4 bg-red-50/60 dark:bg-red-950/10 border border-red-200 dark:border-red-900/30 rounded-lg flex items-start gap-3 hover:shadow-sm transition-all">
                        <div class="w-8 h-8 rounded-lg bg-red-100 dark:bg-red-900/40 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                            <Package :size="16" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-red-900 dark:text-red-400 leading-tight">Stok Menipis</p>
                            <p class="text-[11px] text-red-700 dark:text-red-400/80 mt-1 leading-normal">
                                <b>{{ (lowStockCount || lowStockProducts.length) > 99 ? '99+' : (lowStockCount || lowStockProducts.length) }} produk</b> memiliki persediaan kritis (&lt; 15 unit).
                            </p>
                            <Link :href="route('admin.products.index')" class="text-[11px] font-bold text-red-800 dark:text-red-400 mt-1.5 hover:underline inline-flex items-center gap-0.5">
                                Cek & Re-stock →
                            </Link>
                        </div>
                    </div>

                    <!-- 4. Pending Clearance -->
                    <div v-if="pendingActions.pending_clearance_count > 0"
                        class="p-4 bg-amber-50/60 dark:bg-amber-950/10 border border-amber-200 dark:border-amber-900/30 rounded-lg flex items-start gap-3 hover:shadow-sm transition-all">
                        <div class="w-8 h-8 rounded-lg bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <BadgeAlert :size="16" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-amber-900 dark:text-amber-400 leading-tight">Kliring Tertahan</p>
                            <p class="text-[11px] text-amber-700 dark:text-amber-400/80 mt-1 leading-normal">
                                <b>{{ pendingActions.pending_clearance_count > 99 ? '99+' : pendingActions.pending_clearance_count }} transaksi</b> menunggu persetujuan kliring.
                            </p>
                            <Link :href="route('admin.payment-clearance.index')" class="text-[11px] font-bold text-amber-800 dark:text-amber-500 mt-1.5 hover:underline inline-flex items-center gap-0.5">
                                Validasi →
                            </Link>
                        </div>
                    </div>

                    <!-- 5. SO Change Requests & Pending Review -->
                    <div v-if="pendingActions.so_change_requests_pending > 0 || pendingActions.so_pending_review_count > 0"
                        class="p-4 bg-blue-50/60 dark:bg-blue-950/10 border border-blue-200 dark:border-blue-900/30 rounded-lg flex items-start gap-3 hover:shadow-sm transition-all">
                        <div class="w-8 h-8 rounded-lg bg-blue-100 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                            <RefreshCw :size="16" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-blue-900 dark:text-blue-400 leading-tight">Review SO & Portal</p>
                            <p class="text-[11px] text-blue-700 dark:text-blue-400/80 mt-1 leading-normal">
                                <span v-if="pendingActions.so_change_requests_pending > 0"><b>{{ pendingActions.so_change_requests_pending > 99 ? '99+' : pendingActions.so_change_requests_pending }} SO Change</b></span>
                                <span v-if="pendingActions.so_change_requests_pending > 0 && pendingActions.so_pending_review_count > 0"> & </span>
                                <span v-if="pendingActions.so_pending_review_count > 0"><b>{{ pendingActions.so_pending_review_count > 99 ? '99+' : pendingActions.so_pending_review_count }} Pesanan Baru / Tertahan</b></span>
                                menunggu persetujuan (Maker-Checker).
                            </p>
                            <Link :href="pendingActions.so_change_requests_pending > 0 ? route('admin.order-change-requests.index', { source: 'sales' }) : route('admin.client-order-reviews.index')" class="text-[11px] font-bold text-blue-800 dark:text-blue-400 mt-1.5 hover:underline inline-flex items-center gap-0.5">
                                Review & Setujui →
                            </Link>
                        </div>
                    </div>

                    <!-- 6. Pending Stock Transfers -->
                    <div v-if="pendingActions.stock_transfers_pending > 0"
                        class="p-4 bg-purple-50/60 dark:bg-purple-950/10 border border-purple-200 dark:border-purple-900/30 rounded-lg flex items-start gap-3 hover:shadow-sm transition-all">
                        <div class="w-8 h-8 rounded-lg bg-purple-100 dark:bg-purple-900/40 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                            <Layers :size="16" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-purple-900 dark:text-purple-400 leading-tight">Transfer Stok Pending</p>
                            <p class="text-[11px] text-purple-700 dark:text-purple-400/80 mt-1 leading-normal">
                                <b>{{ pendingActions.stock_transfers_pending > 99 ? '99+' : pendingActions.stock_transfers_pending }} transfer</b> antar cabang belum diterima.
                            </p>
                            <Link :href="route('admin.stock-transfers.index')" class="text-[11px] font-bold text-purple-800 dark:text-purple-400 mt-1.5 hover:underline inline-flex items-center gap-0.5">
                                Konfirmasi →
                            </Link>
                        </div>
                    </div>

                    <!-- 7. Draft Stock Opnames -->
                    <div v-if="pendingActions.stock_opnames_draft > 0"
                        class="p-4 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-lg flex items-start gap-3 hover:shadow-sm transition-all">
                        <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 flex items-center justify-center shrink-0">
                            <ClipboardList :size="16" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-slate-800 dark:text-slate-200 leading-tight">Draft Opname Aktif</p>
                            <p class="text-[11px] text-slate-600 dark:text-slate-400 mt-1 leading-normal">
                                <b>{{ pendingActions.stock_opnames_draft > 99 ? '99+' : pendingActions.stock_opnames_draft }} berkas</b> opname berstatus draft.
                            </p>
                            <Link :href="route('admin.stock-opnames.index')" class="text-[11px] font-bold text-slate-700 dark:text-slate-300 mt-1.5 hover:underline inline-flex items-center gap-0.5">
                                Selesaikan →
                            </Link>
                        </div>
                    </div>

                    <!-- 8. Draft Invoices / POs -->
                    <div v-if="pendingActions.invoice_draft > 0 || pendingActions.po_draft > 0"
                        class="p-4 bg-zinc-50 dark:bg-zinc-800/30 border border-zinc-200 dark:border-zinc-700/80 rounded-lg flex items-start gap-3 hover:shadow-sm transition-all">
                        <div class="w-8 h-8 rounded-lg bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-400 flex items-center justify-center shrink-0">
                            <FileEdit :size="16" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-zinc-800 dark:text-zinc-300 leading-tight">Draft Transaksi</p>
                            <p class="text-[11px] text-zinc-600 dark:text-zinc-400 mt-1 leading-normal">
                                <span v-if="pendingActions.invoice_draft > 0"><b>{{ pendingActions.invoice_draft > 99 ? '99+' : pendingActions.invoice_draft }} draft invoice</b></span>
                                <span v-if="pendingActions.invoice_draft > 0 && pendingActions.po_draft > 0"> & </span>
                                <span v-if="pendingActions.po_draft > 0"><b>{{ pendingActions.po_draft > 99 ? '99+' : pendingActions.po_draft }} draft PO</b></span>
                                belum diposting.
                            </p>
                            <div class="flex gap-2 mt-1.5">
                                <Link v-if="pendingActions.invoice_draft > 0" :href="route('admin.invoices.index', { status: 'draft' })" class="text-[11px] font-bold text-zinc-700 dark:text-zinc-400 hover:underline">
                                    Invoice →
                                </Link>
                                <Link v-if="pendingActions.po_draft > 0" :href="route('admin.purchase-orders.index', { status: 'draft' })" class="text-[11px] font-bold text-zinc-700 dark:text-zinc-400 hover:underline">
                                    PO →
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- 9. Expiring Employee Contracts (Reminders) -->
                    <div v-if="expiringContracts && expiringContracts.length > 0"
                        class="p-4 bg-orange-50/60 dark:bg-orange-950/10 border border-orange-200 dark:border-orange-900/30 rounded-lg flex items-start gap-3 hover:shadow-sm transition-all">
                        <div class="w-8 h-8 rounded-lg bg-orange-100 dark:bg-orange-900/40 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0">
                            <Timer :size="16" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-orange-900 dark:text-orange-400 leading-tight">Kontrak Karyawan</p>
                            <p class="text-[11px] text-orange-700 dark:text-orange-400/80 mt-1 leading-normal">
                                Terdapat <b>{{ expiringContracts.length > 99 ? '99+' : expiringContracts.length }} kontrak</b> yang mendekati kedaluwarsa (≤ 45 hari).
                            </p>
                            <!-- Countdown Preview for the nearest one -->
                            <div class="mt-1.5 p-1.5 bg-white/60 dark:bg-black/20 rounded border border-orange-100 dark:border-orange-900/20">
                                <p class="text-[10px] font-medium text-orange-800 dark:text-orange-300">
                                    <span class="truncate block">{{ expiringContracts[0].employee?.first_name }} {{ expiringContracts[0].employee?.last_name || '' }}</span>
                                    <span v-if="getDaysRemaining(expiringContracts[0].end_date) > 0">Sisa <b>{{ getDaysRemaining(expiringContracts[0].end_date) }} Hari</b></span>
                                    <span v-else class="text-red-600 dark:text-red-400 font-bold">Telah Kedaluwarsa!</span>
                                </p>
                            </div>
                            <Link :href="route('admin.employee-contracts.index', { status: 'active' })" class="text-[11px] font-bold text-orange-800 dark:text-orange-500 mt-1.5 hover:underline inline-flex items-center gap-0.5">
                                Cek Kontrak →
                            </Link>
                        </div>
                    </div>

                    <!-- 10. Credit Exposure Alerts -->
                    <div v-if="canViewFinancials && creditExposureAlerts && creditExposureAlerts.length > 0"
                        class="p-4 bg-red-50/60 dark:bg-red-950/10 border border-red-200 dark:border-red-900/30 rounded-lg flex items-start gap-3 hover:shadow-sm transition-all">
                        <div class="w-8 h-8 rounded-lg bg-red-100 dark:bg-red-900/40 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                            <AlertTriangle :size="16" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-red-900 dark:text-red-400 leading-tight">Peringatan Limit Kredit</p>
                            <p class="text-[11px] text-red-700 dark:text-red-400/80 mt-1 leading-normal">
                                <b>{{ creditExposureAlerts.length > 99 ? '99+' : creditExposureAlerts.length }} Klien</b> telah mencapai batas limit kredit &ge; 80%.
                            </p>
                            <!-- Show top 1 -->
                            <div class="mt-1.5 p-1.5 bg-white/60 dark:bg-black/20 rounded border border-red-100 dark:border-red-900/20">
                                <p class="text-[10px] font-medium text-red-800 dark:text-red-300 flex justify-between">
                                    <span class="truncate">{{ creditExposureAlerts[0].client_name }}</span>
                                    <span class="font-bold">{{ creditExposureAlerts[0].percentage }}%</span>
                                </p>
                            </div>
                            <Link :href="route('admin.clients.index')" class="text-[11px] font-bold text-red-800 dark:text-red-500 mt-1.5 hover:underline inline-flex items-center gap-0.5">
                                Cek Klien →
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>
</template>

