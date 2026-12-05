<script setup>
import { ref, computed } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import Column from 'primevue/column';
import BackButton from '@/Components/UI/BackButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import WorkflowActionCard from '@/Components/UI/WorkflowActionCard.vue';
import StockOpnameStatusTracker from '@/Components/UI/StockOpnameStatusTracker.vue';
import ActivityTimeline from '@/Components/UI/ActivityTimeline.vue';

import { 
    ClipboardCheck, 
    Store, 
    Calendar, 
    User, 
    Sigma, 
    AlertTriangle, 
    Trash2, 
    XCircle, 
    Edit, 
    CheckCircle2, 
    Clock, 
    FileEdit, 
    Send,
    Package,
    RotateCcw,
    AlertCircle,
    Stamp,
    ShieldCheck,
    Search,
    BookOpen,
    History,
    FileText,
    TrendingUp,
    TrendingDown,
    Printer,
    Check,
    FileSpreadsheet,
    Settings2
} from 'lucide-vue-next';

const props = defineProps({
    stockOpname: Object,
    canApprove: Boolean,
    canReject: Boolean,
    canRevert: Boolean,
    canCancel: Boolean,
    canDelete: Boolean,
    canEdit: Boolean,
    canSubmit: Boolean,
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => dateString ? new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) : '-';

const isCancelled = computed(() => props.stockOpname.status === 'cancelled');
const isDraft = computed(() => props.stockOpname.status === 'draft');
const isPending = computed(() => props.stockOpname.status === 'pending_approval');
const isCompleted = computed(() => props.stockOpname.status === 'completed');

// TABS & SEARCH
const currentTab = ref('details');
const searchQuery = ref('');

// ITEMS COMPUTED
const allItems = computed(() => props.stockOpname.items || []);
const discrepancyItems = computed(() => allItems.value.filter(i => Math.abs(Number(i.difference)) > 0));
const matchedItems = computed(() => allItems.value.filter(i => Number(i.difference) === 0));
const surplusItems = computed(() => allItems.value.filter(i => Number(i.difference) > 0));
const deficitItems = computed(() => allItems.value.filter(i => Number(i.difference) < 0));

const totalSystemQty = computed(() => allItems.value.reduce((sum, i) => sum + Number(i.system_qty || 0), 0));
const totalPhysicalQty = computed(() => allItems.value.reduce((sum, i) => sum + Number(i.physical_qty || 0), 0));
const netDifferenceQty = computed(() => totalPhysicalQty.value - totalSystemQty.value);

const surplusQty = computed(() => surplusItems.value.reduce((sum, i) => sum + Number(i.difference || 0), 0));
const deficitQty = computed(() => Math.abs(deficitItems.value.reduce((sum, i) => sum + Number(i.difference || 0), 0)));

const totalSurplusValue = computed(() => surplusItems.value.reduce((sum, i) => sum + Number(i.adjustment_value || 0), 0));
const totalDeficitValue = computed(() => Math.abs(deficitItems.value.reduce((sum, i) => sum + Number(i.adjustment_value || 0), 0)));

const accuracyPercentage = computed(() => {
    const total = allItems.value.length;
    if (!total) return 100;
    return Math.round((matchedItems.value.length / total) * 100);
});

// FILTERED LISTS BASED ON SEARCH
const filteredAllItems = computed(() => {
    let list = allItems.value;
    if (searchQuery.value) {
        const q = searchQuery.value.toLowerCase().trim();
        list = list.filter(i => 
            i.product?.product_name?.toLowerCase().includes(q) || 
            i.product?.product_code?.toLowerCase().includes(q)
        );
    }
    return list;
});

const filteredDiscrepancyItems = computed(() => {
    let list = discrepancyItems.value;
    if (searchQuery.value) {
        const q = searchQuery.value.toLowerCase().trim();
        list = list.filter(i => 
            i.product?.product_name?.toLowerCase().includes(q) || 
            i.product?.product_code?.toLowerCase().includes(q)
        );
    }
    return list;
});

// PARSE NOTES: Separate general notes from rejection note
const parsedNotes = computed(() => {
    const raw = props.stockOpname.notes || '';
    if (raw.includes('[CATATAN PENOLAKAN]:')) {
        const parts = raw.split('[CATATAN PENOLAKAN]:');
        return {
            generalNote: parts[0]?.trim() || '',
            rejectNote: parts[1]?.trim() || ''
        };
    }
    return {
        generalNote: raw.trim(),
        rejectNote: ''
    };
});

// TIMELINE EVENTS FOR AUDIT TRAIL
const timelineEvents = computed(() => {
    if (!props.stockOpname.activities) return [];
    
    return props.stockOpname.activities.map(activity => {
        let title = activity.description || 'Aktivitas Dokumen';
        let description = `Oleh: ${activity.user?.full_name || 'Sistem'}`;
        let icon = FileEdit;
        let color = 'bg-gray-500';

        if (activity.action === 'created') {
            title = 'Draf Stock Opname Diinisiasi';
            icon = FileEdit;
            color = 'bg-emerald-500';
        } else if (activity.action === 'updated') {
            title = 'Pembaruan Data & Hitung Fisik';
            icon = FileEdit;
            color = 'bg-sky-500';
        } else if (activity.action === 'submitted') {
            title = 'Diajukan untuk Approval';
            icon = Send;
            color = 'bg-indigo-600';
        } else if (activity.action === 'approved') {
            title = 'Stock Opname Disetujui & Diposting';
            icon = CheckCircle2;
            color = 'bg-emerald-600';
        } else if (activity.action === 'rejected') {
            title = 'Pengajuan Ditolak ke Draf';
            icon = XCircle;
            color = 'bg-rose-600';
        } else if (activity.action === 'reverted') {
            title = 'Ditarik Kembali ke Draf (Revert)';
            icon = RotateCcw;
            color = 'bg-amber-500';
        } else if (activity.action === 'deleted') {
            title = 'Dokumen Dibatalkan (Void)';
            icon = Trash2;
            color = 'bg-red-500';
        }

        return {
            title,
            description,
            created_at: activity.created_at,
            icon,
            color
        };
    });
});

const tabOptions = computed(() => [
    { label: 'Semua Produk', value: 'details', count: allItems.value.length, icon: Package },
    { 
        label: 'Hanya Selisih', 
        value: 'discrepancies', 
        count: discrepancyItems.value.length, 
        icon: AlertTriangle,
        badgeSeverity: discrepancyItems.value.length > 0 ? 'danger' : 'success'
    },
    { label: 'Jurnal & Akuntansi', value: 'accounting', icon: BookOpen },
    { label: 'Riwayat Audit', value: 'history', count: timelineEvents.value.length, icon: History },
]);

// MODAL FORMS
const cancelForm = useForm({ cancel_reason: '' });
const rejectForm = useForm({ reject_reason: '' });
const approveForm = useForm({});
const requestApprovalForm = useForm({});
const revertForm = useForm({});

const showRequestApprovalModal = ref(false);
const showCancelModal = ref(false);
const showForceDeleteModal = ref(false);
const showApproveModal = ref(false);
const showRejectModal = ref(false);
const showRevertModal = ref(false);

const openCancelModal = () => {
    cancelForm.reset();
    showCancelModal.value = true;
};

const submitRequestApproval = () => {
    requestApprovalForm.post(route('admin.stock-opnames.requestApproval', props.stockOpname.opname_id), {
        onSuccess: () => { showRequestApprovalModal.value = false; }
    });
};

const submitCancel = () => {
    cancelForm.delete(route('admin.stock-opnames.destroy', props.stockOpname.opname_id), {
        preserveScroll: true,
        onSuccess: () => { showCancelModal.value = false; }
    });
};

const submitApprove = () => {
    approveForm.post(route('admin.stock-opnames.approve', props.stockOpname.opname_id), {
        onSuccess: () => { showApproveModal.value = false; }
    });
};

const submitReject = () => {
    rejectForm.post(route('admin.stock-opnames.reject', props.stockOpname.opname_id), {
        onSuccess: () => { showRejectModal.value = false; }
    });
};

const submitRevert = () => {
    revertForm.post(route('admin.stock-opnames.revert', props.stockOpname.opname_id), {
        onSuccess: () => { showRevertModal.value = false; }
    });
};

const executeForceDelete = () => {
    router.delete(route('admin.stock-opnames.forceDelete', props.stockOpname.opname_id), {
        onSuccess: () => { showForceDeleteModal.value = false; }
    });
};

// ACTION MENU ITEMS (RULE 6 IN DESIGN.MD)
const actionMenuItems = computed(() => {
    const items = [];

    // 1. Edit Dokumen (Hanya saat status Draf)
    if (isDraft.value && props.canEdit) {
        items.push({
            label: 'Lanjutkan Input Fisik',
            icon: Edit,
            command: () => router.visit(route('admin.stock-opnames.edit', props.stockOpname.opname_id))
        });
    }

    // 2. Cetak Lembar Kerja
    items.push({
        label: 'Cetak Lembar Kerja Fisik (PDF)',
        icon: Printer,
        command: () => window.open(route('admin.stock-opnames.worksheet', { opname_id: props.stockOpname.opname_id, branch_id: props.stockOpname.branch_id }), '_blank')
    });
    items.push({
        label: 'Export Lembar Kerja (Excel)',
        icon: FileSpreadsheet,
        command: () => window.location.href = route('admin.stock-opnames.worksheet', { opname_id: props.stockOpname.opname_id, branch_id: props.stockOpname.branch_id, action: 'XLSX' })
    });
    const userPermissions = usePage().props.auth?.user?.permissions || [];
    if (userPermissions.includes('view-print-templates')) {
        items.push({
            label: 'Atur Format Cetak Dokumen',
            icon: Settings2,
            command: () => router.visit(route('admin.print-templates.index', { module: 'stock_opname' }))
        });
    }

    // 3. Pembatalan Dokumen / Void
    if ((isDraft.value || isPending.value || isCompleted.value) && props.canCancel) {
        items.push({
            label: isCompleted.value ? 'Batalkan Dokumen (Reversal)' : 'Batalkan Dokumen (Void)',
            icon: XCircle,
            class: 'text-rose-600 dark:text-rose-400',
            command: openCancelModal
        });
    }

    // 4. Hapus Permanen (Jika dokumen sudah berstatus Batal)
    if (isCancelled.value && props.canDelete) {
        items.push({
            label: 'Hapus Permanen Dokumen',
            icon: Trash2,
            class: 'text-rose-600 dark:text-rose-400 font-bold',
            command: () => { showForceDeleteModal.value = true; }
        });
    }

    return items;
});
</script>

<template>
    <Head :title="`Lembar Opname: ${stockOpname.opname_number}`" />

    <AuthenticatedLayout>
        <!-- PAGE HEADER -->
        <PageHeader 
            :title="`Lembar Opname: ${stockOpname.opname_number}`" 
            subtitle="Dokumen audit fisik persediaan barang, verifikasi selisih, dan posting jurnal penyesuaian."
        >
            <div class="flex flex-wrap items-center gap-2">
                <ActionMenu v-if="actionMenuItems.length > 0" :items="actionMenuItems" label="Opsi" />
                <BackButton :href="route('admin.stock-opnames.index')" label="Kembali ke Riwayat" />
            </div>
        </PageHeader>

        <!-- STATUS TRACKER -->
        <div class="max-w-7xl mx-auto mb-6">
            <StockOpnameStatusTracker :status="stockOpname.status" />
        </div>

        <!-- WORKFLOW ACTION CARD (RULE 6 IN DESIGN.MD - HANYA ALUR OPERASIONAL BERURUTAN) -->
        <div class="max-w-7xl mx-auto mb-6">
            <!-- 1. DRAFT STATUS -->
            <WorkflowActionCard 
                v-if="isDraft"
                :title="parsedNotes.rejectNote ? 'Draf Opname (Perlu Perbaikan / Hitung Ulang)' : 'Draf Dokumen Stock Opname'"
                :description="parsedNotes.rejectNote 
                    ? `Pengajuan ini sebelumnya ditolak dengan alasan: &quot;${parsedNotes.rejectNote}&quot;. Lakukan pengecekan fisik ulang lalu ajukan kembali approval.`
                    : 'Hasil hitung fisik telah dicatat sebagai draf dan pembekuan stok (Stock Freeze) aktif. Ajukan dokumen untuk diverifikasi dan disetujui sebelum diposting ke persediaan.'"
                :variant="parsedNotes.rejectNote ? 'rose' : 'slate'"
                :icon="parsedNotes.rejectNote ? AlertCircle : FileEdit"
            >
                <template #actions>
                    <div class="w-full md:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                        <PrimaryButton 
                            v-if="canSubmit"
                            @click="showRequestApprovalModal = true" 
                            :icon="Send" 
                            label="Ajukan Approval" 
                            class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-700 shadow-sm w-full sm:w-auto justify-center" 
                        />
                    </div>
                </template>
            </WorkflowActionCard>

            <!-- 2. PENDING APPROVAL STATUS -->
            <WorkflowActionCard 
                v-else-if="isPending"
                title="Menunggu Persetujuan (Pending Approval)"
                description="Hasil hitung fisik dan estimasi selisih jurnal siap diverifikasi. Pengguna berwenang dapat menyetujui untuk langsung memposting penyesuaian stok dan jurnal akuntansi, atau menolak/menarik pengajuan jika perlu perbaikan."
                variant="amber"
                :icon="Clock"
            >
                <template #actions>
                    <div class="w-full md:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                        <SecondaryButton 
                            v-if="canReject"
                            @click="showRejectModal = true" 
                            :icon="XCircle" 
                            label="Tolak" 
                            class="!text-amber-700 !border-amber-300 hover:!bg-amber-50 dark:!text-amber-400 dark:!border-amber-800 dark:hover:!bg-amber-950/30 w-full sm:w-auto justify-center" 
                        />
                        <SecondaryButton 
                            v-if="canRevert"
                            @click="showRevertModal = true" 
                            :icon="RotateCcw" 
                            label="Tarik ke Draf" 
                            class="!text-amber-600 !border-amber-200 hover:!bg-amber-50 dark:hover:!bg-amber-950/20 w-full sm:w-auto justify-center" 
                        />
                        <PrimaryButton 
                            v-if="canApprove"
                            @click="showApproveModal = true" 
                            :icon="CheckCircle2" 
                            label="Setujui & Posting Sekarang" 
                            class="!bg-emerald-600 !border-emerald-600 hover:!bg-emerald-700 shadow-sm w-full sm:w-auto justify-center" 
                        />
                    </div>
                </template>
            </WorkflowActionCard>

            <!-- 3. COMPLETED STATUS -->
            <WorkflowActionCard 
                v-else-if="isCompleted"
                title="Stock Opname Selesai (Diposting)"
                description="Penyesuaian stok fisik gudang telah diterapkan secara permanen dan Jurnal Akuntansi Penyesuaian Persediaan telah dicatat otomatis ke Buku Besar."
                variant="emerald"
                :icon="CheckCircle2"
            />

            <!-- 4. CANCELLED STATUS -->
            <WorkflowActionCard 
                v-else-if="isCancelled"
                title="Dokumen Dibatalkan (Void)"
                :description="`Dokumen opname ini telah dibatalkan. Alasan: ${stockOpname.cancellation_log?.cancel_reason || '-'}. Kuantitas stok telah dikembalikan dan jurnal terkait telah di-reverse otomatis.`"
                variant="rose"
                :icon="XCircle"
            />
        </div>

        <!-- TAB SWITCHER -->
        <div class="max-w-7xl mx-auto mb-6">
            <TabSwitcher v-model="currentTab" :options="tabOptions" />
        </div>

        <!-- TAB CONTENT: DETAILS OR DISCREPANCIES (DOCUMENT VOUCHER PRESENTATION) -->
        <div v-if="currentTab === 'details' || currentTab === 'discrepancies'" class="max-w-7xl mx-auto mb-10">
            <CardWrapper class="relative bg-white dark:bg-gray-900 border border-gray-250 dark:border-gray-700/80 rounded-md shadow-2xs overflow-hidden">
                
                <!-- WATERMARK STAMP -->
                <div v-if="isCompleted" class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 -rotate-12 opacity-[0.03] dark:opacity-[0.02] pointer-events-none select-none flex flex-col items-center justify-center mix-blend-multiply dark:mix-blend-lighten">
                    <Stamp :size="220" class="text-emerald-600" />
                    <span class="text-5xl font-black text-emerald-600 tracking-widest mt-2 font-mono">DIPOSTING</span>
                </div>

                <div v-if="isCancelled" class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 -rotate-12 opacity-[0.03] dark:opacity-[0.02] pointer-events-none select-none flex flex-col items-center justify-center mix-blend-multiply dark:mix-blend-lighten">
                    <Stamp :size="220" class="text-rose-600" />
                    <span class="text-5xl font-black text-rose-600 tracking-widest mt-2 font-mono">BATAL (VOID)</span>
                </div>

                <!-- DOCUMENT HEADER BANNER -->
                <div class="flex flex-col md:flex-row justify-between p-6 md:p-8 border-b border-dashed border-gray-200 dark:border-gray-800 gap-6 bg-gradient-to-b from-gray-50/60 to-transparent dark:from-gray-800/20">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-widest bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800">
                                Physical Inventory Audit
                            </span>
                            <span v-if="isDraft" class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-widest bg-slate-100 text-slate-700 border border-slate-200">
                                Draf
                            </span>
                            <span v-else-if="isPending" class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-widest bg-amber-50 text-amber-700 border border-amber-200">
                                Menunggu Approval
                            </span>
                            <span v-else-if="isCompleted" class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-widest bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Diposting Selesai
                            </span>
                            <span v-else-if="isCancelled" class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-widest bg-rose-50 text-rose-700 border border-rose-200">
                                Dibatalkan (Void)
                            </span>
                        </div>

                        <h2 class="text-2xl md:text-3xl font-black text-gray-900 dark:text-white uppercase tracking-tight font-sans mt-2">
                            Lembar Hasil Stock Opname
                        </h2>
                        <p class="text-xs text-gray-500 mt-1">
                            Snapshot persediaan barang dan catatan audit fisik lapangan per lokasi gudang perusahaan.
                        </p>
                    </div>

                    <!-- METADATA BOX -->
                    <div class="bg-gray-50 dark:bg-gray-800/80 p-4 rounded-md border border-gray-200/80 dark:border-gray-700 shadow-2xs min-w-[300px]">
                        <div class="grid grid-cols-2 gap-x-4 gap-y-2.5 text-xs">
                            <span class="text-gray-400 font-bold uppercase text-[10px] tracking-widest self-center">No. Opname</span>
                            <span class="font-black text-indigo-600 dark:text-indigo-400 font-mono text-sm text-right">{{ stockOpname.opname_number }}</span>

                            <span class="text-gray-400 font-bold uppercase text-[10px] tracking-widest self-center">Tgl. Hitung</span>
                            <span class="font-bold text-gray-800 dark:text-gray-200 text-right">{{ formatDate(stockOpname.opname_date) }}</span>

                            <span class="text-gray-400 font-bold uppercase text-[10px] tracking-widest self-center">Lokasi Gudang</span>
                            <span class="font-bold text-gray-900 dark:text-white text-right truncate">{{ stockOpname.branch?.name || 'Kantor Pusat (HQ)' }}</span>

                            <span class="text-gray-400 font-bold uppercase text-[10px] tracking-widest self-center">Auditor / Petugas</span>
                            <span class="font-medium text-gray-700 dark:text-gray-300 text-right truncate">{{ stockOpname.user?.full_name || 'Admin Sistem' }}</span>
                        </div>
                    </div>
                </div>

                <!-- KPI STATS SUMMARY (DATA-DENSE 4-COLUMN GRID) -->
                <div class="p-6 md:p-8 pb-4 grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- 1. Total SKU -->
                    <div class="p-4 rounded-md bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/80 shadow-2xs flex items-center justify-between">
                        <div>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Total SKU Diperiksa</p>
                            <h4 class="text-xl font-mono font-black text-slate-900 dark:text-white mt-1">{{ allItems.length }} <span class="text-xs font-sans font-semibold text-slate-400">SKU</span></h4>
                            <p class="text-[11px] text-slate-500 mt-1">Total fisik {{ Number(totalPhysicalQty) }} vs sistem {{ Number(totalSystemQty) }}</p>
                        </div>
                        <div class="w-10 h-10 rounded-md bg-slate-100 dark:bg-slate-700 flex items-center justify-center text-slate-500 shrink-0">
                            <Package :size="20" />
                        </div>
                    </div>

                    <!-- 2. Akurasi / Matched -->
                    <div class="p-4 rounded-md bg-emerald-50/80 dark:bg-emerald-950/20 border border-emerald-200/80 dark:border-emerald-800/50 shadow-2xs flex items-center justify-between">
                        <div>
                            <p class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-widest">Kesesuaian (Matched)</p>
                            <h4 class="text-xl font-mono font-black text-emerald-700 dark:text-emerald-300 mt-1">{{ matchedItems.length }} <span class="text-xs font-sans font-semibold text-emerald-600">SKU</span></h4>
                            <p class="text-[11px] text-emerald-600/80 mt-1">{{ accuracyPercentage }}% akurat tepat tanpa selisih</p>
                        </div>
                        <div class="w-10 h-10 rounded-md bg-emerald-100 dark:bg-emerald-900/40 flex items-center justify-center text-emerald-600 shrink-0">
                            <CheckCircle2 :size="20" />
                        </div>
                    </div>

                    <!-- 3. Ketidaksesuaian / Discrepancy -->
                    <div class="p-4 rounded-md bg-amber-50/80 dark:bg-amber-950/20 border border-amber-200/80 dark:border-amber-800/50 shadow-2xs flex items-center justify-between">
                        <div>
                            <p class="text-[10px] font-bold text-amber-700 dark:text-amber-400 uppercase tracking-widest">Ketidaksesuaian</p>
                            <h4 class="text-xl font-mono font-black text-amber-800 dark:text-amber-300 mt-1">{{ discrepancyItems.length }} <span class="text-xs font-sans font-semibold text-amber-600">SKU</span></h4>
                            <p class="text-[11px] text-amber-700/80 mt-1">
                                +{{ surplusQty }} Lebih | -{{ deficitQty }} Kurang
                            </p>
                        </div>
                        <div class="w-10 h-10 rounded-md bg-amber-100 dark:bg-amber-900/40 flex items-center justify-center text-amber-600 shrink-0">
                            <AlertTriangle :size="20" />
                        </div>
                    </div>

                    <!-- 4. Estimasi Nilai Jurnal -->
                    <div 
                        class="p-4 rounded-md border shadow-2xs flex items-center justify-between"
                        :class="stockOpname.total_adjustment_value > 0 
                            ? 'bg-emerald-50/90 border-emerald-300 dark:bg-emerald-950/30 dark:border-emerald-800' 
                            : stockOpname.total_adjustment_value < 0 
                                ? 'bg-rose-50/90 border-rose-300 dark:bg-rose-950/30 dark:border-rose-800' 
                                : 'bg-gray-50 border-gray-200 dark:bg-gray-800/60 dark:border-gray-700'"
                    >
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500 dark:text-gray-400">Estimasi Jurnal (Net)</p>
                            <h4 
                                class="text-lg font-mono font-black mt-1"
                                :class="stockOpname.total_adjustment_value > 0 
                                    ? 'text-emerald-700 dark:text-emerald-300' 
                                    : stockOpname.total_adjustment_value < 0 
                                        ? 'text-rose-700 dark:text-rose-300' 
                                        : 'text-gray-700 dark:text-gray-300'"
                            >
                                {{ formatCurrency(stockOpname.total_adjustment_value) }}
                            </h4>
                            <p class="text-[11px] font-bold mt-1" :class="stockOpname.total_adjustment_value > 0 ? 'text-emerald-600' : stockOpname.total_adjustment_value < 0 ? 'text-rose-600' : 'text-gray-500'">
                                {{ stockOpname.total_adjustment_value > 0 ? 'Surplus Persediaan (+ Gain)' : stockOpname.total_adjustment_value < 0 ? 'Defisit Persediaan (- Loss)' : 'Kuantitas Tepat (Balance)' }}
                            </p>
                        </div>
                        <div 
                            class="w-10 h-10 rounded-full flex items-center justify-center shrink-0"
                            :class="stockOpname.total_adjustment_value > 0 ? 'bg-emerald-100 text-emerald-600' : stockOpname.total_adjustment_value < 0 ? 'bg-rose-100 text-rose-600' : 'bg-gray-100 text-gray-500'"
                        >
                            <Sigma :size="20" />
                        </div>
                    </div>
                </div>

                <!-- SEPARATE NOTE PANELS (RULE: JANGAN DIGABUNG) -->
                <div v-if="parsedNotes.generalNote || parsedNotes.rejectNote || stockOpname.cancellation_log" class="px-6 md:px-8 pb-4 flex flex-col gap-3">
                    
                    <!-- 1. CATATAN UMUM AUDITOR / HASIL HITUNG -->
                    <div v-if="parsedNotes.generalNote" class="p-4 rounded-md bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 border-dashed shadow-2xs">
                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1.5 flex items-center gap-1.5">
                            <FileText :size="14" class="text-slate-400" /> Catatan Auditor & Temuan Lapangan
                        </p>
                        <p class="text-xs font-medium text-slate-800 dark:text-slate-200 leading-relaxed whitespace-pre-line">{{ parsedNotes.generalNote }}</p>
                    </div>

                    <!-- 2. CATATAN PENOLAKAN (JIKA PERNAH DITOLAK) -->
                    <div v-if="parsedNotes.rejectNote" class="p-4 rounded-md bg-rose-50/80 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-800/60 border-dashed shadow-2xs">
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <p class="text-[10px] font-bold text-rose-700 dark:text-rose-400 uppercase tracking-widest flex items-center gap-1.5">
                                <AlertCircle :size="14" class="text-rose-500" /> Alasan Penolakan Pengajuan
                            </p>
                            <span class="text-[10px] font-bold text-rose-600/90 uppercase tracking-wider bg-rose-100 dark:bg-rose-900/40 px-2 py-0.5 rounded">
                                Draf Perlu Dihitung Ulang
                            </span>
                        </div>
                        <p class="text-xs font-semibold text-rose-950 dark:text-rose-200 leading-relaxed whitespace-pre-line">{{ parsedNotes.rejectNote }}</p>
                    </div>

                    <!-- 3. CATATAN PEMBATALAN (VOID) -->
                    <div v-if="stockOpname.cancellation_log" class="p-4 rounded-md bg-red-50/80 dark:bg-red-950/20 border border-red-200 dark:border-red-800/60 border-dashed shadow-2xs">
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <p class="text-[10px] font-bold text-red-700 dark:text-red-400 uppercase tracking-widest flex items-center gap-1.5">
                                <XCircle :size="14" class="text-red-500" /> Dokumen Telah Dibatalkan (Void)
                            </p>
                            <span class="text-[10px] font-medium text-red-700/80 dark:text-red-400/80">
                                Dibatalkan oleh: <strong>{{ stockOpname.cancellation_log.user?.full_name || 'Admin' }}</strong> ({{ formatDate(stockOpname.cancellation_log.created_at) }})
                            </span>
                        </div>
                        <p class="text-xs font-semibold text-red-950 dark:text-red-200 leading-relaxed">
                            Alasan: {{ stockOpname.cancellation_log.cancel_reason }}
                        </p>
                    </div>
                </div>

                <!-- TABLE TOOLBAR -->
                <div class="px-6 md:px-8 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-t border-gray-150 dark:border-gray-800">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-black text-gray-600 dark:text-gray-300 uppercase tracking-wider flex items-center gap-1.5">
                            <Package :size="15" class="text-indigo-500" />
                            {{ currentTab === 'details' ? `Daftar Seluruh Komoditas (${filteredAllItems.length} Item)` : `Rincian Selisih Fisik (${filteredDiscrepancyItems.length} Item)` }}
                        </span>
                    </div>
                    <div class="w-full sm:w-72">
                        <TextInput 
                            v-model="searchQuery" 
                            :leftIcon="Search" 
                            placeholder="Cari nama barang atau kode SKU..." 
                            class="!text-xs" 
                        />
                    </div>
                </div>

                <!-- ITEMS TABLE -->
                <div class="px-6 md:px-8 pb-8">
                    <div class="bg-white dark:bg-gray-800 rounded-md border border-gray-200 dark:border-gray-700 shadow-2xs overflow-hidden">
                        <table class="w-full text-left text-xs whitespace-nowrap">
                            <thead class="bg-gray-50 dark:bg-gray-900/60 text-[10px] font-black text-gray-500 uppercase tracking-widest border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="py-3 px-3 text-center w-10">#</th>
                                    <th class="py-3 px-4">Nama Produk & Spesifikasi</th>
                                    <th class="py-3 px-3 text-center w-16">Satuan</th>
                                    <th class="py-3 px-4 text-right w-24">Stok Sistem</th>
                                    <th class="py-3 px-4 text-right w-24">Stok Fisik</th>
                                    <th class="py-3 px-4 text-center w-28">Selisih Qty</th>
                                    <th class="py-3 px-4 text-right w-28">HPP / Unit</th>
                                    <th class="py-3 px-4 text-right w-36">Nilai Selisih</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr 
                                    v-for="(item, idx) in (currentTab === 'details' ? filteredAllItems : filteredDiscrepancyItems)" 
                                    :key="item.opname_item_id" 
                                    class="hover:bg-gray-50/60 dark:hover:bg-gray-800/30 transition-colors"
                                >
                                    <td class="py-3 px-3 text-center text-gray-400 font-mono">{{ idx + 1 }}</td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-gray-900 dark:text-white">{{ item.product?.product_name }}</div>
                                        <div class="text-[10px] font-mono text-gray-400 mt-0.5">{{ item.product?.product_code || '-' }}</div>
                                    </td>
                                    <td class="py-3 px-3 text-center text-gray-500 font-medium">{{ item.product?.unit?.name || 'Pcs' }}</td>
                                    <td class="py-3 px-4 text-right font-mono font-medium text-gray-600 dark:text-gray-400">
                                        {{ Number(item.system_qty) }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono font-bold text-gray-900 dark:text-white">
                                        {{ Number(item.physical_qty) }}
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span 
                                            class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-mono font-bold"
                                            :class="{
                                                'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800': item.difference > 0,
                                                'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400 border border-rose-200 dark:border-rose-800': item.difference < 0,
                                                'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400': item.difference === 0
                                            }"
                                        >
                                            {{ item.difference > 0 ? `+${Number(item.difference)}` : Number(item.difference) }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono text-gray-600 dark:text-gray-400">
                                        {{ formatCurrency(item.cost_per_unit) }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono font-bold">
                                        <span 
                                            :class="{
                                                'text-emerald-600 dark:text-emerald-400': item.adjustment_value > 0,
                                                'text-rose-600 dark:text-rose-400': item.adjustment_value < 0,
                                                'text-gray-400': item.adjustment_value === 0
                                            }"
                                        >
                                            {{ item.adjustment_value > 0 ? `+${formatCurrency(item.adjustment_value)}` : formatCurrency(item.adjustment_value) }}
                                        </span>
                                    </td>
                                </tr>

                                <tr v-if="(currentTab === 'details' ? filteredAllItems : filteredDiscrepancyItems).length === 0">
                                    <td colspan="8" class="py-12 text-center text-gray-400 italic">
                                        <Package :size="32" class="mx-auto mb-2 text-gray-300 dark:text-gray-600" />
                                        <span v-if="searchQuery">Tidak ada barang yang cocok dengan kata kunci "{{ searchQuery }}".</span>
                                        <span v-else-if="currentTab === 'discrepancies'">Pengecekan sempurna! Tidak ditemukan selisih kuantitas fisik pada opname ini.</span>
                                        <span v-else>Tidak ada data komoditas dalam lembar opname ini.</span>
                                    </td>
                                </tr>
                            </tbody>

                            <!-- TABLE FOOTER REKAP -->
                            <tfoot v-if="(currentTab === 'details' ? filteredAllItems : filteredDiscrepancyItems).length > 0" class="bg-gray-50 dark:bg-gray-900/80 font-bold border-t-2 border-gray-250 dark:border-gray-700 text-xs">
                                <tr>
                                    <td colspan="3" class="py-3 px-4 text-gray-700 dark:text-gray-200 uppercase tracking-wider text-[11px]">
                                        Total Akumulasi
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono text-gray-700 dark:text-gray-300">
                                        {{ Number(totalSystemQty) }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono text-gray-900 dark:text-white">
                                        {{ Number(totalPhysicalQty) }}
                                    </td>
                                    <td class="py-3 px-4 text-center font-mono" :class="netDifferenceQty > 0 ? 'text-emerald-600' : netDifferenceQty < 0 ? 'text-rose-600' : 'text-gray-500'">
                                        {{ netDifferenceQty > 0 ? `+${netDifferenceQty}` : netDifferenceQty }}
                                    </td>
                                    <td class="py-3 px-4 text-right text-gray-400 font-mono text-[11px]">-</td>
                                    <td class="py-3 px-4 text-right font-mono font-black text-sm" :class="stockOpname.total_adjustment_value >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'">
                                        {{ formatCurrency(stockOpname.total_adjustment_value) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

            </CardWrapper>
        </div>

        <!-- TAB CONTENT: ACCOUNTING & JOURNAL RECAP -->
        <div v-else-if="currentTab === 'accounting'" class="max-w-7xl mx-auto mb-10 space-y-6">
            <CardWrapper class="p-6 md:p-8 bg-white dark:bg-gray-900 border border-gray-250 dark:border-gray-700/80 rounded-md shadow-2xs">
                <div class="flex items-center gap-3 pb-4 mb-6 border-b border-gray-100 dark:border-gray-800">
                    <div class="w-10 h-10 rounded-md bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center text-indigo-600 dark:text-indigo-400">
                        <BookOpen :size="20" />
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Simulasi & Rekap Jurnal Akuntansi Persediaan</h3>
                        <p class="text-xs text-gray-500">Mekanisme pencatatan otomatis ke Buku Besar saat Stock Opname disetujui (ACC).</p>
                    </div>
                </div>

                <!-- HIGHLIGHT BOX -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div class="p-4 rounded-md bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/50 shadow-2xs">
                        <div class="flex items-center gap-2 text-emerald-700 dark:text-emerald-400 font-bold text-xs mb-1">
                            <TrendingUp :size="16" /> Akumulasi Surplus / Selisih Lebih (Gain)
                        </div>
                        <p class="text-xl font-mono font-black text-emerald-800 dark:text-emerald-300 mt-1">{{ formatCurrency(totalSurplusValue) }}</p>
                        <p class="text-[11px] text-emerald-700/80 mt-1">Dicatat pada akun Pendapatan Penyesuaian Persediaan (Inventory Gain).</p>
                    </div>

                    <div class="p-4 rounded-md bg-rose-50/70 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-800/50 shadow-2xs">
                        <div class="flex items-center gap-2 text-rose-700 dark:text-rose-400 font-bold text-xs mb-1">
                            <TrendingDown :size="16" /> Akumulasi Defisit / Selisih Kurang (Loss)
                        </div>
                        <p class="text-xl font-mono font-black text-rose-800 dark:text-rose-300 mt-1">{{ formatCurrency(totalDeficitValue) }}</p>
                        <p class="text-[11px] text-rose-700/80 mt-1">Dibebankan pada akun Beban Kerugian Selisih Persediaan (Inventory Loss).</p>
                    </div>
                </div>

                <!-- JOURNAL TABLE -->
                <div class="rounded-md border border-gray-200 dark:border-gray-700 shadow-2xs overflow-hidden">
                    <table class="w-full text-left text-xs whitespace-nowrap">
                        <thead class="bg-gray-50 dark:bg-gray-900/60 text-[10px] font-black text-gray-500 uppercase tracking-widest border-b border-gray-200 dark:border-gray-700">
                            <tr>
                                <th class="py-3 px-4">Deskripsi Akun Akuntansi</th>
                                <th class="py-3 px-4 text-center w-28">Ref / Posisi</th>
                                <th class="py-3 px-4 text-right w-36">Debet (IDR)</th>
                                <th class="py-3 px-4 text-right w-36">Kredit (IDR)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <!-- Surplus Entry -->
                            <template v-if="totalSurplusValue > 0">
                                <tr>
                                    <td class="py-3.5 px-4 font-bold text-gray-900 dark:text-white">
                                        Akun Persediaan Barang Dagang
                                        <span class="block text-[10px] font-normal text-gray-400">Penambahan nilai aset persediaan fisik</span>
                                    </td>
                                    <td class="py-3.5 px-4 text-center text-gray-500 font-mono">1-1400</td>
                                    <td class="py-3.5 px-4 text-right font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ formatCurrency(totalSurplusValue) }}</td>
                                    <td class="py-3.5 px-4 text-right font-mono text-gray-400">-</td>
                                </tr>
                                <tr>
                                    <td class="py-3.5 px-4 text-gray-800 dark:text-gray-200 pl-8">
                                        Pendapatan Selisih Stock Opname (Gain)
                                        <span class="block text-[10px] font-normal text-gray-400">Pengakuan pendapatan penyesuaian stok</span>
                                    </td>
                                    <td class="py-3.5 px-4 text-center text-gray-500 font-mono">8-1000</td>
                                    <td class="py-3.5 px-4 text-right font-mono text-gray-400">-</td>
                                    <td class="py-3.5 px-4 text-right font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ formatCurrency(totalSurplusValue) }}</td>
                                </tr>
                            </template>

                            <!-- Deficit Entry -->
                            <template v-if="totalDeficitValue > 0">
                                <tr>
                                    <td class="py-3.5 px-4 font-bold text-gray-900 dark:text-white">
                                        Beban Kerugian Selisih Persediaan (Loss)
                                        <span class="block text-[10px] font-normal text-gray-400">Beban penyusutan/hilang persediaan</span>
                                    </td>
                                    <td class="py-3.5 px-4 text-center text-gray-500 font-mono">6-1900</td>
                                    <td class="py-3.5 px-4 text-right font-mono font-bold text-rose-600 dark:text-rose-400">{{ formatCurrency(totalDeficitValue) }}</td>
                                    <td class="py-3.5 px-4 text-right font-mono text-gray-400">-</td>
                                </tr>
                                <tr>
                                    <td class="py-3.5 px-4 text-gray-800 dark:text-gray-200 pl-8">
                                        Akun Persediaan Barang Dagang
                                        <span class="block text-[10px] font-normal text-gray-400">Pengurangan nilai aset persediaan buku</span>
                                    </td>
                                    <td class="py-3.5 px-4 text-center text-gray-500 font-mono">1-1400</td>
                                    <td class="py-3.5 px-4 text-right font-mono text-gray-400">-</td>
                                    <td class="py-3.5 px-4 text-right font-mono font-bold text-rose-600 dark:text-rose-400">{{ formatCurrency(totalDeficitValue) }}</td>
                                </tr>
                            </template>

                            <tr v-if="totalSurplusValue === 0 && totalDeficitValue === 0">
                                <td colspan="4" class="py-8 text-center text-gray-400 italic">
                                    Hasil stock opname balance (tepat). Tidak ada jurnal penyesuaian yang perlu dibukukan.
                                </td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-900/80 font-bold border-t border-gray-200 dark:border-gray-700 text-xs">
                            <tr>
                                <td colspan="2" class="py-3 px-4 uppercase text-[11px] text-gray-700 dark:text-gray-300">Total Seimbang (Balance)</td>
                                <td class="py-3 px-4 text-right font-mono font-black text-gray-900 dark:text-white">
                                    {{ formatCurrency(totalSurplusValue + totalDeficitValue) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-black text-gray-900 dark:text-white">
                                    {{ formatCurrency(totalSurplusValue + totalDeficitValue) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </CardWrapper>
        </div>

        <!-- TAB CONTENT: AUDIT TRAIL / ACTIVITY HISTORY -->
        <div v-else-if="currentTab === 'history'" class="max-w-7xl mx-auto mb-10">
            <CardWrapper class="p-6 md:p-8 bg-white dark:bg-gray-900 border border-gray-250 dark:border-gray-700/80 rounded-md shadow-2xs">
                <div class="flex items-center justify-between gap-3 pb-4 mb-6 border-b border-gray-100 dark:border-gray-800">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-md bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center text-indigo-600 dark:text-indigo-400">
                            <History :size="20" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">Riwayat & Log Jejak Audit</h3>
                            <p class="text-xs text-gray-500">Jejak aktivitas pengguna terhadap lembar dokumen stock opname ini.</p>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold uppercase tracking-wider bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 px-3 py-1 rounded-full border border-indigo-100 dark:border-indigo-800">
                        {{ timelineEvents.length }} Aktivitas
                    </span>
                </div>

                <div class="max-h-[480px] overflow-y-auto pr-2 scrollbar-thin scrollbar-thumb-gray-200 dark:scrollbar-thumb-gray-800 [scrollbar-width:thin]">
                    <ActivityTimeline :events="timelineEvents" :compact="true" />
                </div>
            </CardWrapper>
        </div>

        <!-- REQUEST APPROVAL BOTTOM SHEET (🔵 Sky / Info) -->
        <BottomSheet 
            :show="showRequestApprovalModal" 
            header="Ajukan Approval Stock Opname" 
            maxWidth="30rem" 
            @close="showRequestApprovalModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-sky-600 dark:text-sky-400">
                    <div class="w-10 h-10 rounded-full bg-sky-100 dark:bg-sky-900/30 flex items-center justify-center shrink-0">
                        <Send :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Ajukan Dokumen untuk Approval?</h4>
                        <p class="text-xs text-gray-500">Nomor resmi opname akan diterbitkan & dikunci</p>
                    </div>
                </div>

                <div class="p-3.5 bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-900/50 rounded-md text-xs text-sky-800 dark:text-sky-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertCircle :size="14" class="shrink-0" />
                        Informasi Pengajuan:
                    </p>
                    <p>
                        Hasil hitung fisik akan diajukan ke status <strong>Menunggu Persetujuan (Pending Approval)</strong> untuk ditinjau oleh Manajer sebelum penyesuaian stok dan jurnal diposting.
                    </p>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Pastikan seluruh {{ allItems.length }} item produk pada lokasi <strong>{{ stockOpname.branch?.name || 'Kantor Pusat (HQ)' }}</strong> telah diverifikasi.
                </p>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showRequestApprovalModal = false" :disabled="requestApprovalForm.processing" />
                    <PrimaryButton 
                        label="Ya, Ajukan Approval" 
                        @click="submitRequestApproval" 
                        :icon="Send" 
                        :isLoading="requestApprovalForm.processing" 
                        class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- APPROVAL & POSTING BOTTOM SHEET (🟢 Success) -->
        <BottomSheet 
            :show="showApproveModal" 
            header="Persetujuan Stock Opname (ACC)" 
            maxWidth="30rem" 
            @close="showApproveModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-emerald-600 dark:text-emerald-400">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center shrink-0">
                        <CheckCircle2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Setujui & Posting Opname?</h4>
                        <p class="text-xs text-gray-500">Stok fisik & Jurnal Akuntansi akan diposting</p>
                    </div>
                </div>

                <div class="p-3.5 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900/50 rounded-md text-xs text-emerald-800 dark:text-emerald-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <CheckCircle2 :size="14" class="shrink-0" />
                        Dampak Persetujuan:
                    </p>
                    <p>
                        Kuantitas stok fisik di gudang akan otomatis diperbarui dan <strong>Jurnal Akuntansi Penyesuaian Persediaan</strong> sebesar <strong>{{ formatCurrency(stockOpname.total_adjustment_value) }}</strong> akan dicatat ke Buku Besar.
                    </p>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Apakah Anda yakin ingin menyetujui dan memposting Stock Opname <strong>#{{ stockOpname.opname_number }}</strong>?
                </p>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showApproveModal = false" :disabled="approveForm.processing" />
                    <PrimaryButton 
                        label="Ya, Setujui & Posting" 
                        @click="submitApprove" 
                        :icon="CheckCircle2" 
                        :isLoading="approveForm.processing" 
                        class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- REJECTION BOTTOM SHEET (🔴 Danger / Tolak) -->
        <BottomSheet 
            :show="showRejectModal" 
            header="Tolak Pengajuan Stock Opname" 
            maxWidth="30rem" 
            @close="showRejectModal = false"
        >
            <form @submit.prevent="submitReject" class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-red-600 dark:text-red-400">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center shrink-0">
                        <XCircle :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Tolak Pengajuan Opname?</h4>
                        <p class="text-xs text-gray-500">Dokumen akan dikembalikan ke status Draf</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Dokumen akan dikembalikan ke status <strong>Draf</strong> agar staf gudang dapat melakukan penghitungan ulang fisik.
                </p>

                <TextareaInput 
                    v-model="rejectForm.reject_reason" 
                    label="Alasan Penolakan *" 
                    placeholder="Contoh: Hasil selisih terlalu besar, mohon dihitung ulang pada rak B3..." 
                    :rows="3" 
                    :errorMessage="rejectForm.errors.reject_reason" 
                    required 
                />

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Tutup" @click="showRejectModal = false" :disabled="rejectForm.processing" type="button" />
                    <PrimaryButton 
                        type="submit" 
                        label="Konfirmasi Tolak" 
                        :icon="XCircle" 
                        :isLoading="rejectForm.processing" 
                        severity="danger" 
                    />
                </div>
            </form>
        </BottomSheet>

        <!-- REVERT TO DRAFT BOTTOM SHEET (🟠 Warning / Revert) -->
        <BottomSheet 
            :show="showRevertModal" 
            header="Tarik Kembali ke Draf (Revert)" 
            maxWidth="30rem" 
            @close="showRevertModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-amber-600 dark:text-amber-400">
                    <div class="w-10 h-10 rounded-full bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center shrink-0">
                        <RotateCcw :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Tarik Pengajuan ke Draf?</h4>
                        <p class="text-xs text-gray-500">Mengembalikan nomor resmi ke nomor draf sementara</p>
                    </div>
                </div>

                <div class="p-3.5 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50 rounded-md text-xs text-amber-800 dark:text-amber-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertCircle :size="14" class="shrink-0" />
                        Perhatian:
                    </p>
                    <p>
                        Dokumen akan ditarik kembali ke status <strong>Draf</strong> dan nomor resmi akan dikembalikan ke kode penampung sementara draf (Late Numbering) sehingga Anda dapat mengedit kembali kuantitas fisik.
                    </p>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Apakah Anda yakin ingin menarik kembali pengajuan Stock Opname <strong>#{{ stockOpname.opname_number }}</strong>?
                </p>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showRevertModal = false" :disabled="revertForm.processing" />
                    <PrimaryButton 
                        label="Ya, Tarik ke Draf" 
                        @click="submitRevert" 
                        :icon="RotateCcw" 
                        :isLoading="revertForm.processing" 
                        class="!bg-amber-600 hover:!bg-amber-700 !border-amber-600" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- CANCELLATION (VOID) BOTTOM SHEET (🔴 Danger) -->
        <BottomSheet 
            :show="showCancelModal" 
            header="Batalkan Stock Opname (Void)" 
            maxWidth="30rem" 
            @close="showCancelModal = false"
        >
            <form @submit.prevent="submitCancel" class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-red-600 dark:text-red-400">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center shrink-0">
                        <XCircle :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Batalkan Dokumen Opname (Void)?</h4>
                        <p class="text-xs text-gray-500">Nomor dokumen: #{{ stockOpname.opname_number }}</p>
                    </div>
                </div>

                <div class="p-3.5 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800/50 rounded-md text-xs text-red-800 dark:text-red-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertCircle :size="14" class="shrink-0" />
                        Konsekuensi Pembatalan:
                    </p>
                    <p>
                        Tindakan ini akan membatalkan dokumen <strong>#{{ stockOpname.opname_number }}</strong>, mengembalikan kuantitas stok fisik ke semula, dan melakukan <strong>Reversal Jurnal Akuntansi</strong> otomatis.
                    </p>
                </div>

                <TextareaInput 
                    v-model="cancelForm.cancel_reason" 
                    label="Alasan Pembatalan *" 
                    placeholder="Contoh: Kesalahan fisik lapangan / dokumen ganda..." 
                    :rows="3" 
                    :errorMessage="cancelForm.errors.cancel_reason" 
                    required 
                />

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Tutup" @click="showCancelModal = false" :disabled="cancelForm.processing" type="button" />
                    <PrimaryButton 
                        type="submit" 
                        label="Konfirmasi Pembatalan" 
                        :icon="XCircle" 
                        :isLoading="cancelForm.processing" 
                        severity="danger" 
                    />
                </div>
            </form>
        </BottomSheet>

        <!-- FORCE DELETE BOTTOM SHEET (🔴 Danger) -->
        <BottomSheet 
            :show="showForceDeleteModal" 
            header="Hapus Permanen Dokumen" 
            maxWidth="30rem" 
            @close="showForceDeleteModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-red-600 dark:text-red-400">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center shrink-0">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Hapus Permanen Dokumen?</h4>
                        <p class="text-xs text-gray-500">Tindakan ini bersifat permanen & ireversibel</p>
                    </div>
                </div>

                <div class="p-3.5 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800/50 rounded-md text-xs text-red-800 dark:text-red-300 leading-relaxed">
                    <p>
                        Data dokumen Stock Opname <strong>#{{ stockOpname.opname_number }}</strong> beserta seluruh detail itemnya akan dihapus sepenuhnya dari database.
                    </p>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showForceDeleteModal = false" type="button" />
                    <PrimaryButton 
                        label="Ya, Hapus Permanen" 
                        @click="executeForceDelete" 
                        :icon="Trash2" 
                        severity="danger" 
                    />
                </div>
            </div>
        </BottomSheet>

    </AuthenticatedLayout>
</template>
