<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardHeader from '@/Components/Card/CardHeader.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import ActivityTimeline from '@/Components/UI/ActivityTimeline.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import Column from 'primevue/column';
import { 
    ShoppingCart, Package, Calendar, FileText, CheckCircle2, 
    AlertCircle, FileEdit, Clock, XCircle, ChevronDown, ChevronUp, 
    Info, History, DollarSign, Tag, ShieldCheck, CornerDownRight, 
    Receipt, Check, Trash2
} from 'lucide-vue-next';

const props = defineProps({
    order: Object
});

const showRejectModal = ref(false);
const rejectForm = useForm({
    reason: ''
});

const submitReject = () => {
    rejectForm.post(route('client.client-orders.rejectRevision', props.order.order_id), {
        preserveScroll: true,
        onSuccess: () => {
            showRejectModal.value = false;
            rejectForm.reset();
        }
    });
};

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' });
};

const formatDateTime = (dateTimeStr) => {
    if (!dateTimeStr) return '-';
    return new Date(dateTimeStr).toLocaleString('id-ID', { 
        year: 'numeric', month: 'short', day: 'numeric', 
        hour: '2-digit', minute: '2-digit' 
    });
};

const getStatusBadge = (status) => {
    switch (status) {
        case 'pending_review':
            return { label: 'Menunggu Ulasan Admin', color: 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border-amber-200 dark:border-amber-800/60', icon: Clock };
        case 'approved':
            return { label: 'Disetujui', color: 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border-blue-200 dark:border-blue-800/60', icon: CheckCircle2 };
        case 'processing':
            return { label: 'Sedang Diproses', color: 'bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 border-indigo-200 dark:border-indigo-800/60', icon: Clock };
        case 'completed':
            return { label: 'Selesai', color: 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800/60', icon: CheckCircle2 };
        case 'revision_requested':
            return { label: 'Perlu Revisi (Permintaan Admin)', color: 'bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300 border-orange-200 dark:border-orange-800/60', icon: FileEdit };
        case 'cancelled':
        case 'rejected':
            return { label: 'Dibatalkan', color: 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800/60', icon: XCircle };
        default:
            return { label: status, color: 'bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700', icon: Info };
    }
};

// Tab Filter untuk Riwayat Permintaan Perubahan
const activeTab = ref('all');

const changeRequests = computed(() => props.order?.change_requests || []);

const pendingCount = computed(() => changeRequests.value.filter(r => r.status === 'pending').length);
const approvedCount = computed(() => changeRequests.value.filter(r => r.status === 'approved').length);
const rejectedCount = computed(() => changeRequests.value.filter(r => r.status === 'rejected').length);

const tabOptions = computed(() => [
    { label: `Semua (${changeRequests.value.length})`, value: 'all' },
    { label: `Menunggu (${pendingCount.value})`, value: 'pending' },
    { label: `Disetujui (${approvedCount.value})`, value: 'approved' },
    { label: `Ditolak (${rejectedCount.value})`, value: 'rejected' },
]);

const filteredChangeRequests = computed(() => {
    if (activeTab.value === 'all') return changeRequests.value;
    return changeRequests.value.filter(r => r.status === activeTab.value);
});

// Total kuantitas gabungan item
const totalQuantity = computed(() => {
    return props.order?.items?.reduce((sum, item) => sum + (parseFloat(item.quantity) || 0), 0) || 0;
});

// Accordion Expand/Collapse State
const expandedRequests = ref({});

// Buka accordion request terbaru secara otomatis
if (changeRequests.value.length > 0) {
    expandedRequests.value[changeRequests.value[0].request_id] = true;
}

const toggleExpand = (id) => {
    expandedRequests.value[id] = !expandedRequests.value[id];
};

const hasPendingRequest = computed(() => {
    return changeRequests.value.some(r => r.status === 'pending');
});

const negotiationRequest = computed(() => {
    return changeRequests.value.find(r => r.status === 'negotiation');
});

const canRequestChange = computed(() => {
    return ['approved', 'pending', 'pending_review'].includes(props.order?.status) && !props.order?.invoice_id && !hasPendingRequest.value && !negotiationRequest.value;
});

// parsing notes dan log sistem
const parsedNotesAndLogs = computed(() => {
    const systemNotesStr = (props.order?.system_notes || '') + '\n' + (props.order?.notes || '');
    const logs = [];

    const systemRegex = /\[Sistem:([\s\S]*?)\]/g;
    let match;

    while ((match = systemRegex.exec(systemNotesStr)) !== null) {
        const fullContent = match[1].trim();
        let msg = fullContent;
        let dateStr = '';
        
        const dateRegex = /pada\s+(\d{2}\/\d{2}\/\d{4}\s+\d{2}:\d{2})/i;
        const dateMatch = fullContent.match(dateRegex);
        if (dateMatch) {
            dateStr = dateMatch[1];
        }

        let title = 'Aktivitas Sistem';
        if (fullContent.includes('MENOLAK REVISI')) {
            title = 'Klien Menolak Revisi';
        } else if (fullContent.includes('MEMINTA REVISI') || fullContent.includes('MERUBAH ITEM')) {
            title = 'Admin Meminta Revisi';
        } else if (fullContent.includes('MEMPERBARUI PESANAN')) {
            title = 'Klien Memperbarui Pesanan';
        } else if (fullContent.includes('DITOLAK Admin') || fullContent.includes('DITOLAK')) {
            title = 'Admin Menolak Pesanan';
        } else if (fullContent.includes('DISETUJUI')) {
            title = 'Admin Menyetujui Pesanan';
        }
        
        logs.push({
            title: title,
            description: msg,
            date: dateStr || formatDate(props.order?.order_date),
            icon: ShieldCheck,
            color: fullContent.includes('MENOLAK') || fullContent.includes('DITOLAK') ? 'bg-rose-600' : 'bg-blue-600'
        });
    }

    const clientNotes = (props.order?.notes || '').replace(/\[Sistem:[\s\S]*?\]/g, '').trim();

    if (logs.length === 0 && props.order?.status !== 'draft') {
        logs.push({
            title: 'Pesanan Diajukan',
            description: 'Pesanan B2B berhasil dikirim oleh Klien Online',
            date: formatDate(props.order?.order_date),
            icon: FileText,
            color: 'bg-primary-600'
        });
    }

    if (props.order?.status === 'draft') {
        logs.push({
            title: 'Draft Dibuat',
            description: 'Draft pesanan B2B disimpan secara lokal.',
            date: formatDate(props.order?.order_date),
            icon: FileEdit,
            color: 'bg-amber-500'
        });
    }

    return {
        clientNotes: clientNotes,
        systemLogs: logs
    };
});

// Step-by-Step progress tracker data
const orderSteps = computed(() => {
    const status = props.order?.status || 'draft';
    
    if (status === 'cancelled' || status === 'rejected') {
        return [
            { label: 'Diajukan', desc: 'Pesanan diajukan klien', state: 'completed', icon: FileText },
            { label: status === 'rejected' ? 'Ditolak' : 'Dibatalkan', desc: status === 'rejected' ? 'Pesanan ditolak admin' : 'Pesanan dibatalkan', state: 'rejected', icon: XCircle }
        ];
    }

    if (status === 'revision_requested') {
        return [
            { label: 'Diajukan', desc: 'Pesanan diajukan klien', state: 'completed', icon: FileText },
            { label: 'Perlu Revisi', desc: 'Instruksi revisi dari admin', state: 'active', icon: FileEdit },
            { label: 'Disetujui', desc: 'Disetujui & siap diproses', state: 'pending', icon: CheckCircle2 },
            { label: 'Selesai', desc: 'Pesanan selesai diterima', state: 'pending', icon: CheckCircle2 }
        ];
    }

    const step1State = status === 'draft' ? 'pending' : (status !== 'pending_review' ? 'completed' : 'active');
    
    let step2State = 'pending';
    if (status === 'approved') {
        step2State = 'active';
    } else if (['processing', 'completed'].includes(status)) {
        step2State = 'completed';
    }
    
    let step3State = 'pending';
    if (status === 'processing') {
        step3State = 'active';
    } else if (status === 'completed') {
        step3State = 'completed';
    }
    
    const step4State = status === 'completed' ? 'completed' : 'pending';

    return [
        { label: 'Diajukan', desc: 'Menunggu ulasan admin', state: step1State, icon: FileText },
        { label: 'Disetujui', desc: 'Disetujui & siap diproses', state: step2State, icon: CheckCircle2 },
        { label: 'Diproses', desc: 'Pesanan sedang diproses', state: step3State, icon: Clock },
        { label: 'Selesai', desc: 'Pesanan selesai diterima', state: step4State, icon: CheckCircle2 }
    ];
});

// Computed property for comparing original items with admin revision
const comparisonItems = computed(() => {
    if (!props.order?.original_items_snapshot || props.order.status !== 'revision_requested') return [];
    
    const originals = props.order.original_items_snapshot;
    const current = props.order.items || [];
    const map = new Map();
    
    originals.forEach(item => {
        map.set(item.product_id, {
            product_id: item.product_id,
            product_name: item.product_name,
            product_code: item.product_code,
            unit_name: item.unit_name,
            original_qty: parseFloat(item.quantity) || 0,
            new_qty: 0,
            status: 'removed'
        });
    });
    
    current.forEach(item => {
        if (map.has(item.product_id)) {
            const existing = map.get(item.product_id);
            existing.new_qty = parseFloat(item.quantity) || 0;
            existing.status = existing.original_qty === existing.new_qty ? 'unchanged' : 'modified';
        } else {
            map.set(item.product_id, {
                product_id: item.product_id,
                product_name: item.product?.product_name || 'Produk',
                product_code: item.product?.product_code || '',
                unit_name: item.product?.unit?.name || 'Unit',
                original_qty: 0,
                new_qty: parseFloat(item.quantity) || 0,
                status: 'added'
            });
        }
    });
    
    return Array.from(map.values());
});

// Use this for the main table to show everything, including unchanged, formatted correctly
const tableItems = computed(() => {
    if (props.order?.status !== 'revision_requested' || !props.order?.original_items_snapshot) {
        return props.order?.items || [];
    }

    const originals = props.order.original_items_snapshot;
    const current = props.order.items || [];
    const map = new Map();

    originals.forEach(item => {
        map.set(item.product_id, {
            ...item,
            product: {
                product_name: item.product_name,
                product_code: item.product_code,
                unit: { name: item.unit_name }
            },
            price_per_unit: parseFloat(item.price_per_unit) || 0,
            quantity: 0,
            original_qty: parseFloat(item.quantity) || 0,
            subtotal: 0,
            status: 'removed'
        });
    });

    current.forEach(item => {
        if (map.has(item.product_id)) {
            const existing = map.get(item.product_id);
            existing.quantity = parseFloat(item.quantity) || 0;
            existing.price_per_unit = parseFloat(item.price_per_unit) || 0;
            existing.subtotal = parseFloat(item.subtotal) || 0;
            existing.status = existing.original_qty === existing.quantity ? 'unchanged' : 'modified';
        } else {
            map.set(item.product_id, {
                ...item,
                product: item.product,
                price_per_unit: parseFloat(item.price_per_unit) || 0,
                quantity: parseFloat(item.quantity) || 0,
                original_qty: 0,
                subtotal: parseFloat(item.subtotal) || 0,
                status: 'added'
            });
        }
    });

    return Array.from(map.values());
});
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Detail Pesanan #${order?.order_number || ''}`" />

        <!-- Header Utama ERP (Title di Kiri, Kembali di Kanan) -->
        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                        Pesanan #{{ order?.order_number }}
                    </h1>
                    <span 
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold border shadow-xs"
                        :class="getStatusBadge(order?.status).color"
                    >
                        <component :is="getStatusBadge(order?.status).icon" class="w-3.5 h-3.5" />
                        {{ getStatusBadge(order?.status).label }}
                    </span>
                </div>
                <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">Rincian produk dan status pengajuan pesanan B2B Anda.</p>
            </div>

            <!-- Tombol Kembali di Sebelah Kanan -->
            <div class="shrink-0">
                <BackButton :href="route('client.client-orders.index')" />
            </div>
        </div>

        <!-- Peringatan Draft -->
        <div v-if="order?.status === 'draft'" class="mb-6 p-4 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 rounded-lg flex items-start gap-3 text-amber-800 dark:text-amber-300">
            <AlertCircle class="w-5 h-5 shrink-0 mt-0.5" />
            <div>
                <h4 class="font-bold text-sm">Dokumen Non-Resmi (Draft)</h4>
                <p class="text-sm mt-1 leading-relaxed">Pesanan ini masih berstatus <strong>Draft</strong> dengan nomor sementara <code class="font-mono bg-amber-100 dark:bg-amber-900/60 px-1.5 py-0.5 rounded font-bold">{{ order?.order_number }}</code>. Nomor resmi pesanan (<code class="font-mono">CO-WEB/...</code>) akan diterbitkan secara otomatis setelah Anda mengklik tombol <strong>"Ajukan Pemesanan"</strong>.</p>
            </div>
        </div>

        <!-- Peringatan Permintaan Revisi Admin -->
        <div v-if="order?.status === 'revision_requested'" class="mb-6 p-5 bg-orange-50 dark:bg-orange-950/40 border border-orange-200 dark:border-orange-800/60 rounded-lg flex flex-col md:flex-row md:items-center justify-between gap-4 text-orange-900 dark:text-orange-200 shadow-sm">
            <div class="flex items-start gap-3">
                <FileEdit class="w-6 h-6 shrink-0 mt-0.5 text-orange-600 dark:text-orange-400" />
                <div>
                    <h4 class="font-bold text-base">Admin Meminta Revisi Pesanan</h4>
                    <p class="text-sm mt-1 leading-relaxed text-orange-800 dark:text-orange-300">
                        Admin telah meninjau pesanan Anda dan meminta penyesuaian/revisi. Silakan periksa instruksi Admin di log aktivitas, lalu tentukan keputusan Anda.
                    </p>
                </div>
            </div>
            
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <Link
                    :href="route('client.client-orders.edit', order.order_id)"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs rounded-md shadow-xs transition-colors"
                >
                    <FileEdit class="w-4 h-4" /> Terima & Edit Pesanan
                </Link>
                
                <button
                    @click="showRejectModal = true"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-rose-50 dark:bg-rose-950/50 hover:bg-rose-100 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 font-bold text-xs rounded-md shadow-xs transition-colors"
                >
                    <XCircle class="w-4 h-4" /> Tolak Revisi (Kembali ke Asli)
                </button>
            </div>
        </div>

        <!-- Activity Progress Tracker Step-by-Step -->
        <div class="mb-6 w-full bg-white dark:bg-gray-900 border border-gray-150 dark:border-gray-800 rounded-lg p-5 shadow-xs">
            <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-6 md:gap-4 select-none relative">
                <div 
                    v-for="(step, idx) in orderSteps" 
                    :key="idx" 
                    class="flex-1 flex flex-row md:flex-col items-center gap-4 md:gap-2.5 relative group"
                >
                    <!-- Line Connector (Desktop) -->
                    <div 
                        v-if="idx < orderSteps.length - 1" 
                        class="hidden md:block absolute top-6 left-[calc(50%+24px)] right-[calc(-50%+24px)] h-1 bg-gray-100 dark:bg-gray-800 rounded-full z-0 transition-colors duration-500"
                    >
                        <div 
                            class="h-full bg-gradient-to-r from-blue-500 to-indigo-500 rounded-full transition-all duration-500"
                            :class="{
                                'w-full': step.state === 'completed',
                                'w-1/2': step.state === 'active' && orderSteps[idx+1].state === 'pending',
                                'w-0': step.state === 'pending'
                            }"
                        ></div>
                    </div>

                    <!-- Step Circle Icon -->
                    <div 
                        class="w-12 h-12 rounded-full flex items-center justify-center shrink-0 border-2 z-10 transition-all duration-300 shadow-xs"
                        :class="[
                            step.state === 'completed' 
                                ? 'bg-gradient-to-br from-emerald-400 to-emerald-600 border-emerald-500 text-white shadow-emerald-100 dark:shadow-none' 
                                : step.state === 'active'
                                    ? 'bg-gradient-to-br from-blue-500 to-indigo-600 border-indigo-500 text-white shadow-indigo-100 dark:shadow-none ring-4 ring-blue-50 dark:ring-indigo-950/40 animate-pulse'
                                    : step.state === 'rejected'
                                        ? 'bg-gradient-to-br from-rose-500 to-rose-600 border-rose-500 text-white shadow-rose-100 dark:shadow-none'
                                        : 'bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-400 dark:text-gray-500'
                        ]"
                    >
                        <!-- Show Checkmark if Completed -->
                        <Check v-if="step.state === 'completed'" :size="20" class="stroke-[2.5px]" />
                        <component v-else :is="step.icon" :size="20" class="stroke-[2px]" />
                    </div>

                    <!-- Text Labels -->
                    <div class="flex flex-col text-left md:text-center">
                        <span 
                            class="font-bold text-sm transition-colors duration-300"
                            :class="[
                                step.state === 'completed' 
                                    ? 'text-emerald-600 dark:text-emerald-400' 
                                    : step.state === 'active'
                                        ? 'text-blue-600 dark:text-blue-400'
                                        : step.state === 'rejected'
                                            ? 'text-rose-600 dark:text-rose-450'
                                            : 'text-gray-500 dark:text-gray-450'
                            ]"
                        >
                            {{ step.label }}
                        </span>
                        <span class="text-xs text-gray-400 dark:text-gray-500 mt-0.5 max-w-[150px] leading-tight">{{ step.desc }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Metric Cards Ringkasan Pesanan Top Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
            <CardWrapper class="p-4">
                <div class="flex items-center gap-3">
                    <div class="p-2.5 bg-primary-50 dark:bg-primary-950/40 rounded-lg text-primary-600 dark:text-primary-400 shrink-0">
                        <Calendar class="w-5 h-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">Tanggal Pesanan</p>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">
                            {{ formatDate(order?.order_date) }}
                        </p>
                    </div>
                </div>
            </CardWrapper>

            <CardWrapper class="p-4">
                <div class="flex items-center gap-3">
                    <div class="p-2.5 bg-blue-50 dark:bg-blue-950/40 rounded-lg text-blue-600 dark:text-blue-400 shrink-0">
                        <Tag class="w-5 h-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">Sumber Pesanan</p>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white truncate uppercase">
                            Client Online
                        </p>
                    </div>
                </div>
            </CardWrapper>

            <CardWrapper class="p-4">
                <div class="flex items-center gap-3">
                    <div class="p-2.5 bg-indigo-50 dark:bg-indigo-950/40 rounded-lg text-indigo-600 dark:text-indigo-400 shrink-0">
                        <Package class="w-5 h-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">Jumlah Item</p>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">
                            {{ order?.items?.length || 0 }} Jenis Produk
                        </p>
                    </div>
                </div>
            </CardWrapper>

            <CardWrapper class="p-4">
                <div class="flex items-center gap-3">
                    <div class="p-2.5 bg-emerald-50 dark:bg-emerald-950/40 rounded-lg text-emerald-600 dark:text-emerald-400 shrink-0">
                        <DollarSign class="w-5 h-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">Total Pesanan</p>
                        <p class="text-sm font-bold text-emerald-600 dark:text-emerald-400 font-mono truncate">
                            {{ formatCurrency(order?.total_amount) }}
                        </p>
                    </div>
                </div>
            </CardWrapper>
        </div>

        <!-- Banner Peringatan Status Change Request Pending -->
        <div 
            v-if="hasPendingRequest" 
            class="mb-6 p-4 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900/60 rounded-lg flex items-start sm:items-center gap-3 text-sm text-amber-800 dark:text-amber-300 shadow-xs"
        >
            <AlertCircle class="w-5 h-5 shrink-0 text-amber-600 dark:text-amber-400 mt-0.5 sm:mt-0" />
            <div class="flex-1">
                <p class="font-semibold text-amber-900 dark:text-amber-200">Permintaan Perubahan Sedang Diproses</p>
                <p class="text-xs mt-0.5 text-amber-700 dark:text-amber-400">
                    Anda telah mengajukan permintaan perubahan/pembatalan untuk pesanan ini dan sedang dalam peninjauan oleh Tim Admin. Silakan cek tabel riwayat di bawah.
                </p>
            </div>
        </div>

        <!-- Banner Counter-Proposal (Negosiasi) dari Admin -->
        <div 
            v-if="negotiationRequest" 
            class="mb-6 p-4 bg-indigo-50 dark:bg-indigo-950/40 border-l-4 border-indigo-600 rounded-lg shadow-sm flex flex-col sm:flex-row sm:items-center gap-4 text-sm"
        >
            <div class="p-2.5 bg-white dark:bg-indigo-900/60 rounded-full text-indigo-600 shadow-sm shrink-0 mx-auto sm:mx-0">
                <ArrowRightLeft class="w-6 h-6" />
            </div>
            <div class="flex-1 text-center sm:text-left">
                <h4 class="font-bold text-indigo-900 dark:text-indigo-200 text-base">Tinjau Usulan Balasan (Rekonsiliasi) Admin</h4>
                <p class="text-indigo-700 dark:text-indigo-400 mt-1">Admin telah merespons pengajuan perubahan Anda dengan rincian penyesuaian (Counter-Proposal).</p>
            </div>
            <div class="shrink-0 flex justify-center mt-2 sm:mt-0">
                <Link 
                    :href="route('client.requestChange.reviewReconciliation', [order.order_id, negotiationRequest.request_id])" 
                    class="inline-flex items-center gap-2 px-4 py-2 text-sm font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm transition-colors"
                >
                    Tinjau Sekarang
                </Link>
            </div>
        </div>

        <!-- Single Unified Master Card (Layout Faktur / Order Document) -->
        <div class="space-y-6 mb-6">
            <CardWrapper>
                <CardHeader 
                    :title="`Dokumen Rincian Pesanan #${order?.order_number}`" 
                    description="Rincian item produk, kuantitas, catatan, dan ringkasan total tagihan pesanan"
                >
                    <template #icon>
                        <Receipt class="w-5 h-5 text-primary-600" />
                    </template>
                </CardHeader>

                <!-- Responsive Table Section -->
                <CardSection class="p-0" :class="{'bg-orange-50/20 dark:bg-orange-900/10 border-t border-orange-200 dark:border-orange-900/50 relative': order?.status === 'revision_requested'}">
                    <div v-if="order?.status === 'revision_requested'" class="absolute inset-0 pointer-events-none ring-2 ring-inset ring-orange-400/30 dark:ring-orange-500/20 rounded-b-lg"></div>
                    
                    <ResponsiveTable :items="tableItems">
                        <!-- Desktop View: Menggunakan DataTable & Column Project -->
                        <template #desktop>
                            <DataTable :value="tableItems" :paginator="false" hoverableRows dataKey="product_id">
                                <Column header="#" style="width: 3.5rem" class="text-center" headerClass="justify-center">
                                    <template #body="{ index }">
                                        <span class="text-xs text-gray-500 font-medium">{{ index + 1 }}</span>
                                    </template>
                                </Column>

                                <Column field="product.product_name" header="Nama Produk">
                                    <template #body="{ data }">
                                        <p class="font-semibold" :class="data.status === 'removed' ? 'text-gray-400 line-through' : 'text-gray-900 dark:text-white'">
                                            {{ data.product?.product_name || 'Produk' }}
                                        </p>
                                        <p v-if="data.product?.product_code" class="text-xs font-mono text-gray-400 dark:text-gray-500">
                                            {{ data.product.product_code }}
                                        </p>
                                    </template>
                                </Column>

                                <Column field="price_per_unit" header="Harga Satuan" class="text-right" headerClass="justify-end">
                                    <template #body="{ data }">
                                        <span class="font-mono text-gray-750 dark:text-gray-300" :class="{'text-gray-400 line-through': data.status === 'removed'}">
                                            {{ formatCurrency(data.price_per_unit) }}
                                        </span>
                                    </template>
                                </Column>

                                <Column field="quantity" :header="order?.status === 'revision_requested' ? 'Kuantitas (Asli vs Revisi)' : 'Kuantitas Pilihan'" class="text-center" headerClass="justify-center">
                                    <template #body="{ data }">
                                        <div v-if="order?.status === 'revision_requested' && data.status !== 'unchanged'" class="flex flex-col items-center gap-1.5 py-1">
                                            <span v-if="data.status === 'modified'" class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-400 shadow-sm border border-amber-200 dark:border-amber-800">Diubah Admin</span>
                                            <span v-if="data.status === 'added'" class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-400 shadow-sm border border-emerald-200 dark:border-emerald-800">Ditambah Admin</span>
                                            <span v-if="data.status === 'removed'" class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-900/50 dark:text-rose-400 shadow-sm border border-rose-200 dark:border-rose-800">Dihapus Admin</span>
                                            
                                            <div class="flex items-center justify-center gap-2">
                                                <span v-if="data.status === 'modified' || data.status === 'removed'" class="text-xs font-mono text-gray-400 dark:text-gray-500 line-through decoration-rose-500/50">
                                                    {{ data.original_qty }}
                                                </span>
                                                <span v-if="data.status !== 'removed'" class="inline-block px-2 py-0.5 rounded bg-orange-100 dark:bg-orange-900/40 font-bold text-xs font-mono text-orange-800 dark:text-orange-200 border border-orange-200 dark:border-orange-800">
                                                    {{ data.quantity }} {{ data.product?.unit?.name || '' }}
                                                </span>
                                                <span v-else class="text-xs font-mono text-rose-500 font-bold">0</span>
                                            </div>
                                        </div>
                                        <span v-else class="inline-block px-2.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800 font-semibold text-xs text-gray-800 dark:text-gray-200">
                                            {{ data.quantity }} {{ data.product?.unit?.name || '' }}
                                        </span>
                                    </template>
                                </Column>

                                <Column field="subtotal" header="Subtotal" class="text-right" headerClass="justify-end">
                                    <template #body="{ data }">
                                        <span class="font-mono font-bold" :class="data.status === 'removed' ? 'text-gray-400 line-through' : 'text-gray-950 dark:text-white'">
                                            {{ formatCurrency(data.subtotal) }}
                                        </span>
                                    </template>
                                </Column>
                            </DataTable>
                        </template>

                        <!-- Mobile View -->
                        <template #mobile="{ item, index }">
                            <div class="p-4 space-y-2 relative" :class="{'bg-orange-50/30 dark:bg-orange-900/10': order?.status === 'revision_requested' && item.status !== 'unchanged'}">
                                <div class="flex justify-between items-start gap-2">
                                    <div>
                                        <span class="text-xs text-gray-400 font-mono">#{{ index + 1 }}</span>
                                        <p class="font-semibold text-sm" :class="item.status === 'removed' ? 'text-gray-400 line-through' : 'text-gray-900 dark:text-white'">
                                            {{ item.product?.product_name || 'Produk' }}
                                        </p>
                                        <p v-if="item.product?.product_code" class="text-xs font-mono text-gray-400">
                                            {{ item.product.product_code }}
                                        </p>
                                    </div>
                                    
                                    <div v-if="order?.status === 'revision_requested' && item.status !== 'unchanged'" class="flex flex-col items-end gap-1.5 shrink-0">
                                        <span v-if="item.status === 'modified'" class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-400 border border-amber-200 dark:border-amber-800">Diubah</span>
                                        <span v-if="item.status === 'added'" class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">Ditambah</span>
                                        <span v-if="item.status === 'removed'" class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-900/50 dark:text-rose-400 border border-rose-200 dark:border-rose-800">Dihapus</span>
                                        
                                        <div class="flex items-center gap-1.5">
                                            <span v-if="item.status === 'modified' || item.status === 'removed'" class="text-[10px] font-mono text-gray-400 line-through">
                                                {{ item.original_qty }}
                                            </span>
                                            <span v-if="item.status !== 'removed'" class="px-2 py-0.5 rounded bg-orange-100 dark:bg-orange-900/40 text-xs font-bold text-orange-800 dark:text-orange-200 border border-orange-200 dark:border-orange-800">
                                                {{ item.quantity }} {{ item.product?.unit?.name || '' }}
                                            </span>
                                            <span v-else class="text-xs font-bold text-rose-500">0</span>
                                        </div>
                                    </div>
                                    <span v-else class="px-2.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-xs font-bold text-gray-800 dark:text-gray-200 shrink-0">
                                        {{ item.quantity }} {{ item.product?.unit?.name || '' }}
                                    </span>
                                </div>
                                <div class="flex justify-between items-center text-xs pt-1.5 border-t border-dashed border-gray-150 dark:border-gray-800">
                                    <span class="text-gray-500">Harga: {{ formatCurrency(item.price_per_unit) }}</span>
                                    <span class="font-mono font-bold text-sm" :class="item.status === 'removed' ? 'text-gray-400 line-through' : 'text-gray-900 dark:text-white'">
                                        {{ formatCurrency(item.subtotal) }}
                                    </span>
                                </div>
                            </div>
                        </template>
                    </ResponsiveTable>
                </CardSection>

                <!-- Footer Faktur (Split 2 Kolom Sejajar & Simetris) -->
                <div class="p-6 bg-gray-50/60 dark:bg-gray-900/40 border-t border-gray-200 dark:border-gray-800 grid grid-cols-1 md:grid-cols-2 gap-6 items-stretch">
                    
                    <!-- Left Side: Catatan Pesanan & Informasi/Ketentuan -->
                    <div class="flex flex-col justify-between gap-4 h-full">
                        <!-- Catatan Pesanan Klien Box -->
                        <div class="flex-1 bg-white dark:bg-gray-800 p-5 rounded-lg border border-gray-200 dark:border-gray-700/60 space-y-3">
                            <h4 class="text-xs uppercase tracking-wider font-bold text-gray-700 dark:text-gray-300 flex items-center gap-1.5 border-b border-gray-150 dark:border-gray-750 pb-2">
                                <FileText class="w-4 h-4 text-primary-600" />
                                Catatan Pesanan Klien
                            </h4>
                            <p class="text-xs text-gray-850 dark:text-gray-200 whitespace-pre-line leading-relaxed font-mono min-h-[80px]">
                                {{ parsedNotesAndLogs.clientNotes || '[Tidak ada catatan khusus dari klien]' }}
                            </p>
                        </div>

                        <!-- Info & Ketentuan Perubahan -->
                        <div class="p-4 rounded-lg bg-blue-50/50 dark:bg-blue-950/20 border border-blue-150 dark:border-blue-900/40 space-y-2.5 text-xs text-gray-600 dark:text-gray-300">
                            <div class="flex items-start gap-2">
                                <CornerDownRight class="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0 mt-0.5" />
                                <p>
                                    <strong>Ketentuan Perubahan:</strong> Permintaan perubahan item atau pembatalan hanya dapat diajukan sebelum pesanan berstatus Selesai atau Dibatalkan.
                                </p>
                            </div>
                            <div class="flex items-start gap-2">
                                <CornerDownRight class="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0 mt-0.5" />
                                <p>
                                    <strong>Verifikasi Admin:</strong> Setiap pengajuan akan diverifikasi oleh Tim Admin sebelum total tagihan atau barang diperbarui.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Right Side: Ringkasan Nilai & Action Block (Symmetric Height) -->
                    <div class="flex flex-col justify-between gap-4 h-full">
                        <!-- Ringkasan Nilai Box -->
                        <div class="flex-1 bg-white dark:bg-gray-850 p-5 rounded-lg border border-gray-200 dark:border-gray-700/60 flex flex-col justify-between">
                            <div class="space-y-3">
                                <h4 class="text-xs uppercase tracking-wider font-bold text-gray-700 dark:text-gray-300 flex items-center gap-1.5 border-b border-gray-150 dark:border-gray-750 pb-2">
                                    <DollarSign class="w-4 h-4 text-primary-600" />
                                    Ringkasan Nilai
                                </h4>
                                <div class="space-y-3">
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-gray-500 dark:text-gray-400">Total Varian Produk</span>
                                        <span class="font-semibold text-gray-900 dark:text-white">{{ order?.items?.length || 0 }} Jenis Produk</span>
                                    </div>

                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-gray-500 dark:text-gray-400">Total Kuantitas Barang</span>
                                        <span class="font-semibold text-gray-900 dark:text-white font-mono">{{ totalQuantity }} Unit</span>
                                    </div>

                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-gray-500 dark:text-gray-400">Status Pesanan</span>
                                        <span 
                                            class="px-2 py-0.5 rounded text-[11px] font-bold border"
                                            :class="getStatusBadge(order?.status).color"
                                        >
                                            {{ getStatusBadge(order?.status).label }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 pt-3 border-t border-gray-150 dark:border-gray-700/60 flex justify-between items-baseline">
                                <span class="text-xs uppercase tracking-wider font-bold text-gray-700 dark:text-gray-300">Total Tagihan Final</span>
                                <span class="text-2xl font-bold font-mono text-primary-600 dark:text-primary-400">
                                    {{ formatCurrency(order?.total_amount) }}
                                </span>
                            </div>
                        </div>

                        <!-- Action Button Block -->
                        <div>
                            <div v-if="order?.status === 'draft'" class="flex flex-col gap-2 mb-3">
                                <Link
                                    :href="route('client.client-orders.submit', order.order_id)"
                                    method="post"
                                    as="button"
                                    class="w-full block"
                                >
                                    <button type="button" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2.5 px-4 rounded-md text-sm flex items-center justify-center gap-2 transition-colors shadow-xs">
                                        <ShoppingCart class="w-4 h-4" /> Ajukan Pemesanan
                                    </button>
                                </Link>
                                
                                <div class="flex gap-2">
                                    <Link
                                        :href="route('client.client-orders.edit', order.order_id)"
                                        class="w-1/2 block"
                                    >
                                        <button type="button" class="w-full bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-semibold py-2 px-3 rounded-md text-sm flex items-center justify-center gap-2 transition-colors shadow-xs border border-gray-200 dark:border-gray-700">
                                            <FileEdit class="w-4 h-4" /> Edit
                                        </button>
                                    </Link>
                                    
                                    <Link
                                        :href="route('client.client-orders.destroy', order.order_id)"
                                        method="delete"
                                        as="button"
                                        class="w-1/2 block"
                                    >
                                        <button type="button" class="w-full bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 dark:hover:bg-rose-900/60 text-rose-600 dark:text-rose-400 font-semibold py-2 px-3 rounded-md text-sm flex items-center justify-center gap-2 transition-colors shadow-xs border border-rose-200 dark:border-rose-800/60">
                                            <Trash2 class="w-4 h-4" /> Hapus
                                        </button>
                                    </Link>
                                </div>
                            </div>

                            <div v-if="order?.status === 'pending_review'" class="flex flex-col gap-2 mb-3">
                                <Link
                                    :href="route('client.client-orders.undoSubmit', order.order_id)"
                                    method="post"
                                    as="button"
                                    type="button"
                                    class="w-full bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-semibold py-2 px-4 rounded-md text-sm flex items-center justify-center gap-2 transition-colors shadow-xs border border-gray-200 dark:border-gray-700"
                                >
                                    <XCircle class="w-4 h-4" /> Batal Ajukan (Kembali ke Draft)
                                </Link>
                            </div>

                            <Link 
                                v-if="canRequestChange" 
                                :href="route('client.client-orders.requestChange.create', order.order_id)"
                                class="w-full bg-amber-600 hover:bg-amber-700 text-white font-semibold py-2.5 px-4 rounded-md text-sm flex items-center justify-center gap-2 transition-colors shadow-xs focus:outline-none focus:ring-2 focus:ring-amber-500"
                            >
                                <FileEdit class="w-4 h-4" /> Ajukan Perubahan Pesanan
                            </Link>

                            <div v-else-if="hasPendingRequest" class="flex flex-col gap-2">
                                <div class="p-3 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 rounded-md text-xs text-amber-800 dark:text-amber-300 text-center font-semibold">
                                    Pengajuan Perubahan Dalam Peninjauan Admin
                                </div>
                                <Link 
                                    v-if="changeRequests.find(r => r.status === 'pending')"
                                    :href="route('client.client-orders.requestChange.destroy', [order.order_id, changeRequests.find(r => r.status === 'pending')?.request_id])"
                                    method="delete"
                                    as="button"
                                    type="button"
                                    class="w-full bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 dark:hover:bg-rose-900/60 text-rose-600 dark:text-rose-400 font-semibold py-2 px-3 rounded-md text-sm flex items-center justify-center gap-2 transition-colors shadow-xs border border-rose-200 dark:border-rose-800/60 cursor-pointer"
                                >
                                    <Trash2 class="w-4 h-4" /> Tarik Pengajuan Perubahan
                                </Link>
                            </div>
                        </div>
                    </div>

                </div>
            </CardWrapper>
        </div>

        <!-- Bottom Layout Grid (Riwayat Perubahan & Log Aktivitas Sistem) -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Side: Riwayat Perubahan (lg:col-span-2) -->
            <div class="lg:col-span-2">
                <CardWrapper>
                    <CardHeader 
                        title="Riwayat Permintaan Perubahan" 
                        :description="changeRequests.length > 0 ? `Total ${changeRequests.length} pengajuan riwayat perubahan/pembatalan` : 'Belum ada pengajuan riwayat perubahan/pembatalan'"
                    >
                        <template #icon>
                            <History class="w-5 h-5 text-primary-600" />
                        </template>
                    </CardHeader>

                    <CardSection class="space-y-4" v-if="changeRequests.length > 0">
                        <!-- Hierarki Filter Sesuai design.md (TabSwitcher di Baris Atas dengan Pembatas Garis) -->
                        <div class="pb-3 border-b border-gray-150 dark:border-gray-800">
                            <TabSwitcher v-model="activeTab" :options="tabOptions" />
                        </div>

                        <!-- List Accordion Log Riwayat -->
                        <div v-if="filteredChangeRequests.length > 0" class="space-y-3">
                            <div 
                                v-for="req in filteredChangeRequests" 
                                :key="req.request_id"
                                class="rounded-lg border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 overflow-hidden shadow-xs"
                            >
                                <!-- Accordion Header Bar -->
                                <button 
                                    @click="toggleExpand(req.request_id)"
                                    type="button"
                                    class="w-full p-4 flex flex-wrap items-center justify-between gap-3 text-left hover:bg-gray-50/80 dark:hover:bg-gray-800/40 transition-colors focus:outline-none"
                                >
                                    <div class="flex items-center gap-3 flex-wrap">
                                        <span class="font-mono font-bold text-sm text-gray-900 dark:text-white bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded">
                                            REQ-{{ String(req.request_id).padStart(4, '0') }}
                                        </span>
                                        <span 
                                            class="px-2 py-0.5 rounded text-xs font-semibold border"
                                            :class="req.request_type === 'cancel' ? 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60' : 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60'"
                                        >
                                            {{ req.request_type === 'cancel' ? 'Pembatalan Total' : 'Perubahan Item' }}
                                        </span>
                                        <span class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ formatDateTime(req.created_at) }}
                                        </span>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <span 
                                            class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wide border shadow-xs"
                                            :class="{
                                                'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60': req.status === 'pending',
                                                'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60': req.status === 'approved',
                                                'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800/60': req.status === 'rejected'
                                            }"
                                        >
                                            {{ req.status === 'pending' ? 'Menunggu Review' : (req.status === 'approved' ? 'Disetujui' : 'Ditolak') }}
                                        </span>
                                        <component 
                                            :is="expandedRequests[req.request_id] ? ChevronUp : ChevronDown" 
                                            class="w-4 h-4 text-gray-400 transition-transform duration-200"
                                        />
                                    </div>
                                </button>

                                <!-- Accordion Body Transisi Mulus -->
                                <transition
                                    enter-active-class="transition-all duration-300 ease-out overflow-hidden"
                                    enter-from-class="max-h-0 opacity-0"
                                    enter-to-class="max-h-[1000px] opacity-100"
                                    leave-active-class="transition-all duration-200 ease-in overflow-hidden"
                                    leave-from-class="max-h-[1000px] opacity-100"
                                    leave-to-class="max-h-0 opacity-0"
                                >
                                    <div 
                                        v-show="expandedRequests[req.request_id]"
                                        class="p-4 border-t border-gray-150 dark:border-gray-800 bg-gray-50/40 dark:bg-gray-900/40 space-y-3 text-xs"
                                    >
                                        <!-- Informasi Pemrosesan Admin -->
                                        <div v-if="req.processed_at" class="p-2.5 rounded bg-gray-100 dark:bg-gray-800/60 text-gray-600 dark:text-gray-300 flex items-center gap-2">
                                            <ShieldCheck class="w-4 h-4 text-primary-600 shrink-0" />
                                            <span>
                                                Diproses oleh <strong>{{ req.processor ? req.processor.full_name : 'Admin' }}</strong> pada {{ formatDateTime(req.processed_at) }}
                                            </span>
                                        </div>

                                        <!-- Catatan Klien -->
                                        <div v-if="req.client_notes" class="space-y-1">
                                            <span class="font-semibold text-gray-700 dark:text-gray-300 block">Catatan Klien:</span>
                                            <p class="italic text-gray-600 dark:text-gray-400 bg-white dark:bg-gray-800 p-2.5 rounded border border-gray-200 dark:border-gray-700/60">
                                                "{{ req.client_notes }}"
                                            </p>
                                        </div>

                                        <!-- Catatan Balasan Admin -->
                                        <div v-if="req.admin_notes" class="space-y-1">
                                            <span class="font-semibold text-rose-700 dark:text-rose-400 block">Catatan Balasan Admin:</span>
                                            <p class="text-rose-800 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/40 p-2.5 rounded border border-rose-200 dark:border-rose-900/50">
                                                "{{ req.admin_notes }}"
                                            </p>
                                        </div>

                                        <!-- Tabel Komparasi Perubahan Item -->
                                        <div v-if="req.request_type === 'modify' && req.items?.length" class="mt-2 rounded border border-gray-200 dark:border-gray-700/80 overflow-hidden">
                                            <table class="w-full text-left text-xs">
                                                <thead class="bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-semibold border-b border-gray-200 dark:border-gray-700">
                                                    <tr>
                                                        <th class="py-2 px-3">Produk</th>
                                                        <th class="py-2 px-3 text-center">Aksi Perubahan</th>
                                                        <th class="py-2 px-3 text-center">Qty Asli</th>
                                                        <th class="py-2 px-3 text-center">Qty Diajukan</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-200 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                                    <tr v-for="item in req.items" :key="item.item_id">
                                                        <td class="py-2 px-3 font-medium text-gray-900 dark:text-white">
                                                            {{ item.product?.product_name || 'Produk' }}
                                                        </td>
                                                        <td class="py-2 px-3 text-center">
                                                            <span 
                                                                class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                                                                :class="{
                                                                    'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300': item.action === 'add',
                                                                    'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300': item.action === 'remove',
                                                                    'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300': item.action === 'update_qty'
                                                                }"
                                                            >
                                                                {{ item.action === 'add' ? 'Tambah' : (item.action === 'remove' ? 'Hapus' : 'Ubah Qty') }}
                                                            </span>
                                                        </td>
                                                        <td class="py-2 px-3 text-center font-mono text-gray-500">
                                                            {{ item.original_quantity || '-' }}
                                                        </td>
                                                        <td class="py-2 px-3 text-center font-mono font-bold text-gray-900 dark:text-white">
                                                            {{ item.requested_quantity }}
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </transition>
                            </div>
                        </div>

                        <!-- Empty State Jika Filter Tab Kosong -->
                        <div v-else class="text-center py-8 bg-gray-50/50 dark:bg-gray-900/50 rounded-lg border border-dashed border-gray-200 dark:border-gray-800">
                            <Info class="w-8 h-8 mx-auto text-gray-400 mb-2" />
                            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Tidak Ada Data</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                Belum ada riwayat permintaan perubahan dengan status ini.
                            </p>
                        </div>
                    </CardSection>
                    
                    <CardSection v-else class="text-center py-10 bg-gray-50/30 dark:bg-gray-900/30">
                        <History class="w-10 h-10 mx-auto text-gray-350 dark:text-gray-600 mb-2" />
                        <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">Belum Ada Pengajuan</p>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">
                            Belum pernah ada permintaan perubahan atau pembatalan untuk pesanan ini.
                        </p>
                    </CardSection>
                </CardWrapper>
            </div>

            <!-- Right Side: Log Aktivitas Pesanan (lg:col-span-1) -->
            <div class="lg:col-span-1">
                <CardWrapper class="h-full flex flex-col">
                    <CardHeader title="Log Aktivitas Pesanan" description="Catatan riwayat persetujuan dan perubahan sistem">
                        <template #icon>
                            <ShieldCheck class="w-5 h-5 text-primary-600" />
                        </template>
                    </CardHeader>
                    <CardSection class="flex-1 max-h-[360px] overflow-y-auto pr-1.5 custom-scrollbar">
                        <ActivityTimeline :events="parsedNotesAndLogs.systemLogs" />
                    </CardSection>
                </CardWrapper>
            </div>
        </div>

        <!-- BottomSheet Penolakan Revisi -->
        <BottomSheet 
            :show="showRejectModal" 
            header="Alasan Menolak Revisi" 
            maxWidth="32rem" 
            @close="showRejectModal = false"
        >
            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                Silakan masukkan alasan mengapa Anda menolak revisi dan mengembalikan pesanan ini ke rincian asli. Tim Admin akan menerima pemberitahuan ini.
            </p>

            <TextareaInput
                v-model="rejectForm.reason"
                placeholder="Masukkan alasan penolakan..."
                rows="4"
                :errorMessage="rejectForm.errors.reason"
                required
            />

            <template #footer>
                <SecondaryButton 
                    label="Batal" 
                    @click="showRejectModal = false" 
                    :disabled="rejectForm.processing" 
                />
                <PrimaryButton 
                    label="Kirim Penolakan"
                    :icon="XCircle"
                    @click="submitReject" 
                    class="p-button-danger border-transparent"
                    :disabled="rejectForm.processing || !rejectForm.reason.trim()"
                    :isLoading="rejectForm.processing"
                />
            </template>
        </BottomSheet>

    </AuthenticatedLayout>
</template>
