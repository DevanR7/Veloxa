<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import WorkflowActionCard from '@/Components/UI/WorkflowActionCard.vue';
import StatCard from '@/Components/Dashboard/StatCard.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardHeader from '@/Components/Card/CardHeader.vue';
import Badge from '@/Components/Badge.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';

import { 
    Briefcase, 
    ArrowLeft, 
    Edit, 
    XCircle, 
    CheckCircle2, 
    AlertCircle, 
    PauseCircle, 
    TrendingUp, 
    TrendingDown, 
    Coins, 
    Calculator,
    Building2,
    Calendar,
    UserCheck,
    FileText,
    Receipt,
    ShoppingCart,
    Boxes,
    Clock,
    DollarSign,
    AlertTriangle,
    Layers
} from 'lucide-vue-next';

const props = defineProps({
    project: { type: Object, required: true },
    metrics: { type: Object, default: () => ({}) },
});

const activeTab = ref('overview');

const invoicesList = computed(() => props.project.invoices || []);
const expensesList = computed(() => props.project.expenses || []);
const poList = computed(() => props.project.purchase_orders || props.project.purchaseOrders || []);
const materialList = computed(() => props.project.material_usages || props.project.materialUsages || []);

const tabOptions = computed(() => [
    { label: 'Ringkasan & P&L', value: 'overview', icon: FileText },
    { label: 'Faktur Penjualan', value: 'invoices', count: invoicesList.value.length, icon: Receipt },
    { label: 'Beban Operasional', value: 'expenses', count: expensesList.value.length, icon: TrendingDown },
    { label: 'Purchase Orders', value: 'purchase_orders', count: poList.value.length, icon: ShoppingCart },
    { label: 'Pemakaian Bahan', value: 'material_usages', count: materialList.value.length, icon: Boxes },
]);

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const getStatusBadge = (status) => {
    switch (status) {
        case 'active':
            return { type: 'success', label: 'Aktif' };
        case 'draft':
            return { type: 'default', label: 'Draf' };
        case 'completed':
            return { type: 'info', label: 'Selesai' };
        case 'on_hold':
            return { type: 'warning', label: 'Ditunda' };
        case 'cancelled':
            return { type: 'danger', label: 'Dibatalkan' };
        default:
            return { type: 'default', label: status };
    }
};

// Cancel Modal State
const showCancelModal = ref(false);
const cancelReason = ref('');
const isSubmittingCancel = ref(false);

const openCancelModal = () => {
    cancelReason.value = '';
    showCancelModal.value = true;
};

const executeCancel = () => {
    isSubmittingCancel.value = true;
    router.patch(route('admin.projects.cancel', props.project.project_id), {
        reason: cancelReason.value,
    }, {
        onSuccess: () => {
            showCancelModal.value = false;
            isSubmittingCancel.value = false;
        },
        onError: () => {
            isSubmittingCancel.value = false;
        }
    });
};
</script>

<template>
    <Head :title="`Detail Proyek: ${project.name}`" />

    <AuthenticatedLayout>
        <PageHeader 
            :title="`Proyek: ${project.project_number}`" 
            :subtitle="`Detail operasional, progress, dan analisis Job Costing Real-time P&L untuk ${project.name}.`"
        >
            <div class="flex items-center gap-2">
                <Link :href="route('admin.projects.index')">
                    <SecondaryButton :icon="ArrowLeft" label="Kembali ke Daftar" />
                </Link>
                <Link 
                    v-if="project.status !== 'cancelled' && $can('edit-projects')" 
                    :href="route('admin.projects.edit', project.project_id)"
                >
                    <PrimaryButton :icon="Edit" label="Edit Proyek" />
                </Link>
            </div>
        </PageHeader>

        <div class="space-y-6">
            <!-- WORKFLOW ACTION CARD (RULE 6 DESIGN.MD) -->
            <WorkflowActionCard 
                v-if="project.status === 'draft'"
                title="Dokumen Proyek Berstatus Draf (SOP Late Numbering)"
                description="Proyek ini masih berstatus draf. Nomor dokumen saat ini adalah nomor sementara. Silakan lengkapi atau ubah status ke Aktif untuk menerbitkan nomor resmi."
                variant="slate"
                :icon="FileText"
            >
                <template #actions>
                    <Link :href="route('admin.projects.edit', project.project_id)">
                        <SecondaryButton :icon="Edit" label="Edit / Aktifkan" class="!text-xs" />
                    </Link>
                    <button 
                        @click="openCancelModal"
                        class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400 border border-rose-200 dark:border-rose-900 rounded-md text-xs font-semibold flex items-center gap-1.5 transition-colors"
                    >
                        <XCircle :size="14" />
                        <span>Batalkan</span>
                    </button>
                </template>
            </WorkflowActionCard>

            <WorkflowActionCard 
                v-else-if="project.status === 'active'"
                title="Proyek Sedang Berjalan (Aktif)"
                description="Proyek aktif beroperasi. Seluruh transaksi faktur penjualan, beban operasional, purchase order, dan pemakaian bahan secara otomatis dihitung dalam Job Costing P&L di bawah."
                variant="emerald"
                :icon="CheckCircle2"
            >
                <template #actions>
                    <Link :href="route('admin.projects.edit', project.project_id)">
                        <SecondaryButton :icon="Edit" label="Edit Proyek" class="!text-xs" />
                    </Link>
                    <button 
                        @click="openCancelModal"
                        class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400 border border-rose-200 dark:border-rose-900 rounded-md text-xs font-semibold flex items-center gap-1.5 transition-colors"
                    >
                        <XCircle :size="14" />
                        <span>Batalkan Proyek</span>
                    </button>
                </template>
            </WorkflowActionCard>

            <WorkflowActionCard 
                v-else-if="project.status === 'completed'"
                title="Proyek Telah Selesai (Completed)"
                description="Seluruh pekerjaan proyek telah diselesaikan. Laporan laba rugi final telah dikunci."
                variant="sky"
                :icon="CheckCircle2"
            />

            <WorkflowActionCard 
                v-else-if="project.status === 'on_hold'"
                title="Proyek Ditunda (On Hold)"
                description="Pelaksanaan kegiatan proyek sedang ditangguhkan sementara."
                variant="amber"
                :icon="PauseCircle"
            >
                <template #actions>
                    <Link :href="route('admin.projects.edit', project.project_id)">
                        <SecondaryButton :icon="Edit" label="Lanjutkan Proyek" class="!text-xs" />
                    </Link>
                </template>
            </WorkflowActionCard>

            <WorkflowActionCard 
                v-else-if="project.status === 'cancelled'"
                title="Proyek Dibatalkan (VOID)"
                description="Dokumen proyek ini telah dibatalkan secara resmi. Nomor urut dokumen telah dimutasi ke status VOID."
                variant="rose"
                :icon="XCircle"
            />

            <!-- 4 FINANSIAL STAT CARDS (REAL-TIME P&L) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <StatCard 
                    title="Pendapatan (Paid Invoices)" 
                    :value="metrics?.totalRevenue || 0" 
                    :icon="TrendingUp" 
                    color="green" 
                    :isCurrency="true" 
                />
                <StatCard 
                    title="Total Biaya & Pengeluaran" 
                    :value="metrics?.totalCost || 0" 
                    :icon="TrendingDown" 
                    color="red" 
                    :isCurrency="true" 
                />
                <StatCard 
                    :title="metrics?.profit >= 0 ? 'Laba Bersih' : 'Rugi Bersih'" 
                    :value="metrics?.profit || 0" 
                    :icon="Coins" 
                    :color="metrics?.profit >= 0 ? 'green' : 'red'" 
                    :isCurrency="true" 
                />
                <StatCard 
                    title="Serapan Anggaran" 
                    :value="`${metrics?.budgetUtilization || 0}%`" 
                    :icon="Calculator" 
                    :color="metrics?.budgetUtilization > 100 ? 'red' : 'blue'" 
                />
            </div>

            <!-- CONTAINER DETAIL WITH TAB SWITCHER -->
            <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-200 dark:border-gray-800 overflow-hidden">
                <!-- TAB SWITCHER HEADER -->
                <div class="px-6 py-3 bg-gray-50/70 dark:bg-gray-800/40 border-b border-gray-200 dark:border-gray-800">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                </div>

                <!-- TAB CONTENT -->
                <div class="p-6">
                    <!-- TAB 1: OVERVIEW -->
                    <div v-if="activeTab === 'overview'" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Informasi Identitas Proyek -->
                            <div class="bg-gray-50/50 dark:bg-gray-800/30 rounded-lg p-5 border border-gray-150 dark:border-gray-800 space-y-4">
                                <h3 class="text-sm font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                                    <Briefcase :size="16" class="text-sky-600" />
                                    Informasi Proyek
                                </h3>

                                <div class="grid grid-cols-2 gap-4 text-xs">
                                    <div>
                                        <span class="text-gray-400 block mb-0.5">Nomor Proyek</span>
                                        <span class="font-mono font-bold text-gray-900 dark:text-white">{{ project.project_number }}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-400 block mb-0.5">Status Dokumen</span>
                                        <Badge :type="getStatusBadge(project.status).type">
                                            {{ getStatusBadge(project.status).label }}
                                        </Badge>
                                    </div>
                                    <div>
                                        <span class="text-gray-400 block mb-0.5">Klien Pemesan</span>
                                        <span class="font-semibold text-gray-800 dark:text-gray-200">{{ project.client?.client_name || '-' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-400 block mb-0.5">PIC / Project Manager</span>
                                        <span class="font-semibold text-gray-800 dark:text-gray-200">
                                            {{ project.manager ? `${project.manager.first_name} ${project.manager.last_name || ''}` : '-' }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="text-gray-400 block mb-0.5">Tanggal Mulai</span>
                                        <span class="font-medium text-gray-700 dark:text-gray-300">{{ formatDate(project.start_date) }}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-400 block mb-0.5">Estimasi Selesai</span>
                                        <span class="font-medium text-gray-700 dark:text-gray-300">{{ formatDate(project.end_date) }}</span>
                                    </div>
                                </div>

                                <div v-if="project.description" class="pt-2 border-t border-gray-200/80 dark:border-gray-700/80">
                                    <span class="text-xs text-gray-400 block mb-1">Deskripsi & Lingkup Pekerjaan:</span>
                                    <p class="text-xs text-gray-700 dark:text-gray-300 whitespace-pre-line leading-relaxed">
                                        {{ project.description }}
                                    </p>
                                </div>
                            </div>

                            <!-- Ringkasan Anggaran vs Realisasi Biaya -->
                            <div class="bg-gray-50/50 dark:bg-gray-800/30 rounded-lg p-5 border border-gray-150 dark:border-gray-800 space-y-4">
                                <h3 class="text-sm font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                                    <Calculator :size="16" class="text-amber-600" />
                                    Job Costing & P&L Breakdown
                                </h3>

                                <div class="space-y-3 text-xs">
                                    <div class="flex justify-between items-center py-1.5 border-b border-gray-200/80 dark:border-gray-700/80">
                                        <span class="text-gray-600 dark:text-gray-400">Pagu Anggaran Biaya (Budget):</span>
                                        <span class="font-mono font-bold text-gray-900 dark:text-white">{{ formatCurrency(project.estimated_budget) }}</span>
                                    </div>
                                    <div class="flex justify-between items-center py-1.5 border-b border-gray-200/80 dark:border-gray-700/80">
                                        <span class="text-gray-600 dark:text-gray-400">Target Pendapatan Kontrak:</span>
                                        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ formatCurrency(project.estimated_revenue) }}</span>
                                    </div>
                                    <div class="flex justify-between items-center py-1.5 border-b border-gray-200/80 dark:border-gray-700/80">
                                        <span class="text-gray-600 dark:text-gray-400">Total Beban Kas Keluar (Expense):</span>
                                        <span class="font-mono font-medium text-red-600 dark:text-red-400">{{ formatCurrency(metrics?.totalExpense) }}</span>
                                    </div>
                                    <div class="flex justify-between items-center py-1.5 border-b border-gray-200/80 dark:border-gray-700/80">
                                        <span class="text-gray-600 dark:text-gray-400">Total Purchase Order (PO):</span>
                                        <span class="font-mono font-medium text-red-600 dark:text-red-400">{{ formatCurrency(metrics?.totalPO) }}</span>
                                    </div>
                                    <div class="flex justify-between items-center py-1.5 border-b border-gray-200/80 dark:border-gray-700/80">
                                        <span class="text-gray-600 dark:text-gray-400">Total Pemakaian Bahan (Material):</span>
                                        <span class="font-mono font-medium text-red-600 dark:text-red-400">{{ formatCurrency(metrics?.totalMaterial) }}</span>
                                    </div>
                                    <div class="flex justify-between items-center pt-2 font-bold text-sm">
                                        <span class="text-gray-900 dark:text-white">Total Biaya Riil (Actual Cost):</span>
                                        <span class="font-mono text-red-600 dark:text-red-400">{{ formatCurrency(metrics?.totalCost) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: INVOICES -->
                    <div v-else-if="activeTab === 'invoices'">
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <thead class="text-[11px] text-gray-500 dark:text-gray-400 uppercase bg-gray-50 dark:bg-gray-800/60 border-b border-gray-200 dark:border-gray-700">
                                    <tr>
                                        <th class="px-4 py-2.5">No. Faktur</th>
                                        <th class="px-4 py-2.5">Tanggal</th>
                                        <th class="px-4 py-2.5">Jatuh Tempo</th>
                                        <th class="px-4 py-2.5 text-right">Nilai Tagihan</th>
                                        <th class="px-4 py-2.5 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    <tr v-for="inv in invoicesList" :key="inv.invoice_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                        <td class="px-4 py-2.5 font-mono font-bold text-sky-600 dark:text-sky-400">
                                            {{ inv.invoice_number }}
                                        </td>
                                        <td class="px-4 py-2.5 text-gray-700 dark:text-gray-300">{{ formatDate(inv.invoice_date) }}</td>
                                        <td class="px-4 py-2.5 text-gray-700 dark:text-gray-300">{{ formatDate(inv.due_date) }}</td>
                                        <td class="px-4 py-2.5 font-mono font-semibold text-right text-gray-900 dark:text-white">
                                            {{ formatCurrency(inv.total_amount) }}
                                        </td>
                                        <td class="px-4 py-2.5 text-center">
                                            <Badge :type="inv.status === 'paid' ? 'success' : (inv.status === 'overdue' ? 'danger' : 'default')">
                                                {{ inv.status }}
                                            </Badge>
                                        </td>
                                    </tr>
                                    <tr v-if="invoicesList.length === 0">
                                        <td colspan="5" class="px-4 py-8 text-center text-gray-400">
                                            Belum ada faktur penjualan untuk proyek ini.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAB 3: EXPENSES -->
                    <div v-else-if="activeTab === 'expenses'">
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <thead class="text-[11px] text-gray-500 dark:text-gray-400 uppercase bg-gray-50 dark:bg-gray-800/60 border-b border-gray-200 dark:border-gray-700">
                                    <tr>
                                        <th class="px-4 py-2.5">No. Pengeluaran</th>
                                        <th class="px-4 py-2.5">Tanggal</th>
                                        <th class="px-4 py-2.5">Kategori</th>
                                        <th class="px-4 py-2.5">Keterangan</th>
                                        <th class="px-4 py-2.5 text-right">Jumlah Biaya</th>
                                        <th class="px-4 py-2.5 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    <tr v-for="exp in expensesList" :key="exp.id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                        <td class="px-4 py-2.5 font-mono font-bold text-sky-600 dark:text-sky-400">
                                            {{ exp.expense_number || `#${exp.id}` }}
                                        </td>
                                        <td class="px-4 py-2.5 text-gray-700 dark:text-gray-300">{{ formatDate(exp.expense_date) }}</td>
                                        <td class="px-4 py-2.5 text-gray-700 dark:text-gray-300">{{ exp.category?.name || '-' }}</td>
                                        <td class="px-4 py-2.5 text-gray-500 dark:text-gray-400 truncate max-w-xs">{{ exp.description || '-' }}</td>
                                        <td class="px-4 py-2.5 font-mono font-semibold text-right text-rose-600 dark:text-rose-400">
                                            {{ formatCurrency(exp.amount) }}
                                        </td>
                                        <td class="px-4 py-2.5 text-center">
                                            <Badge :type="exp.status === 'approved' ? 'success' : 'default'">
                                                {{ exp.status }}
                                            </Badge>
                                        </td>
                                    </tr>
                                    <tr v-if="expensesList.length === 0">
                                        <td colspan="6" class="px-4 py-8 text-center text-gray-400">
                                            Belum ada beban operasional kas untuk proyek ini.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAB 4: PURCHASE ORDERS -->
                    <div v-else-if="activeTab === 'purchase_orders'">
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <thead class="text-[11px] text-gray-500 dark:text-gray-400 uppercase bg-gray-50 dark:bg-gray-800/60 border-b border-gray-200 dark:border-gray-700">
                                    <tr>
                                        <th class="px-4 py-2.5">No. PO</th>
                                        <th class="px-4 py-2.5">Tanggal</th>
                                        <th class="px-4 py-2.5">Pemasok (Supplier)</th>
                                        <th class="px-4 py-2.5 text-right">Total Nilai PO</th>
                                        <th class="px-4 py-2.5 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    <tr v-for="po in poList" :key="po.id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                        <td class="px-4 py-2.5 font-mono font-bold text-sky-600 dark:text-sky-400">
                                            {{ po.po_number }}
                                        </td>
                                        <td class="px-4 py-2.5 text-gray-700 dark:text-gray-300">{{ formatDate(po.po_date) }}</td>
                                        <td class="px-4 py-2.5 text-gray-700 dark:text-gray-300">{{ po.supplier?.name || '-' }}</td>
                                        <td class="px-4 py-2.5 font-mono font-semibold text-right text-rose-600 dark:text-rose-400">
                                            {{ formatCurrency(po.total_amount) }}
                                        </td>
                                        <td class="px-4 py-2.5 text-center">
                                            <Badge :type="po.status === 'approved' || po.status === 'completed' ? 'success' : 'default'">
                                                {{ po.status }}
                                            </Badge>
                                        </td>
                                    </tr>
                                    <tr v-if="poList.length === 0">
                                        <td colspan="5" class="px-4 py-8 text-center text-gray-400">
                                            Belum ada Purchase Order (PO) untuk proyek ini.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAB 5: MATERIAL USAGES -->
                    <div v-else-if="activeTab === 'material_usages'">
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <thead class="text-[11px] text-gray-500 dark:text-gray-400 uppercase bg-gray-50 dark:bg-gray-800/60 border-b border-gray-200 dark:border-gray-700">
                                    <tr>
                                        <th class="px-4 py-2.5">No. Dokumen PMU</th>
                                        <th class="px-4 py-2.5">Tanggal</th>
                                        <th class="px-4 py-2.5">Diterbitkan Oleh</th>
                                        <th class="px-4 py-2.5 text-center">Jml Komponen</th>
                                        <th class="px-4 py-2.5 text-right">Total Biaya Material</th>
                                        <th class="px-4 py-2.5 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    <tr v-for="mu in materialList" :key="mu.project_material_usage_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                        <td class="px-4 py-2.5 font-mono font-bold text-sky-600 dark:text-sky-400">
                                            {{ mu.usage_number }}
                                        </td>
                                        <td class="px-4 py-2.5 text-gray-700 dark:text-gray-300">{{ formatDate(mu.usage_date) }}</td>
                                        <td class="px-4 py-2.5 text-gray-700 dark:text-gray-300">{{ mu.issuer?.name || '-' }}</td>
                                        <td class="px-4 py-2.5 text-center font-mono font-medium">{{ mu.items?.length || 0 }} item</td>
                                        <td class="px-4 py-2.5 font-mono font-semibold text-right text-rose-600 dark:text-rose-400">
                                            {{ formatCurrency(mu.total_cost) }}
                                        </td>
                                        <td class="px-4 py-2.5 text-center">
                                            <Badge :type="mu.status === 'posted' ? 'success' : 'default'">
                                                {{ mu.status }}
                                            </Badge>
                                        </td>
                                    </tr>
                                    <tr v-if="materialList.length === 0">
                                        <td colspan="6" class="px-4 py-8 text-center text-gray-400">
                                            Belum ada catatan pemakaian material stok gudang untuk proyek ini.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL CANCEL / VOID PROYEK -->
        <div 
            v-if="showCancelModal" 
            class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div class="bg-white dark:bg-gray-900 rounded-lg shadow-xl border border-gray-200 dark:border-gray-800 max-w-md w-full p-6 space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                        <AlertTriangle :size="20" />
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Batalkan Dokumen Proyek</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Konfirmasi pembatalan proyek {{ project.project_number }}.</p>
                    </div>
                </div>

                <div class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50 rounded-md p-3 text-xs text-amber-800 dark:text-amber-300">
                    <p class="font-medium">SOP Pembatalan Dokumen:</p>
                    <p class="mt-1">Nomor proyek <strong>{{ project.project_number }}</strong> akan dimutasi menjadi status VOID dan nomor resmi akan dibebaskan kembali untuk sistem gap-filling.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                        Alasan Pembatalan <span class="text-rose-500">*</span>
                    </label>
                    <textarea 
                        v-model="cancelReason" 
                        rows="3" 
                        class="w-full text-xs rounded-md border border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white p-2.5 focus:ring-2 focus:ring-rose-500 focus:outline-none"
                        placeholder="Tuliskan alasan pembatalan proyek..."
                        required
                    ></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <SecondaryButton 
                        @click="showCancelModal = false" 
                        label="Kembali" 
                        :disabled="isSubmittingCancel"
                    />
                    <button 
                        @click="executeCancel" 
                        :disabled="isSubmittingCancel || !cancelReason.trim()"
                        class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-md shadow-xs transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-1.5"
                    >
                        <XCircle :size="14" />
                        <span>{{ isSubmittingCancel ? 'Memproses...' : 'Ya, Batalkan Proyek' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
