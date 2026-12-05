<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import { 
    FileText, ShoppingBag, Store, CheckCircle, XCircle, Calculator, 
    PackageCheck, FileEdit, ShieldCheck, History, MessageSquare, AlertCircle,
    UserCheck, Calendar, Layers, Package
} from 'lucide-vue-next';

const props = defineProps({
    order: Object
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const totalUnitsCount = computed(() => {
    if (!props.order?.items) return 0;
    return props.order.items.reduce((sum, item) => sum + (parseFloat(item.quantity) || 0), 0);
});

const parsedNotesAndLogs = computed(() => {
    const systemNotesStr = ((props.order?.system_notes || '') + '\n' + (props.order?.notes || '')).trim();
    if (!systemNotesStr) return { clientNotes: props.order?.notes || '', systemLogs: [] };

    const logs = [];
    const systemRegex = /\[Sistem:([\s\S]*?)\]/g;
    let match;

    while ((match = systemRegex.exec(systemNotesStr)) !== null) {
        const fullContent = match[1].trim();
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
            description: fullContent,
            date: dateStr || ''
        });
    }

    const clientNotes = (props.order?.notes || '').replace(/\[Sistem:([\s\S]*?)\]/g, '').trim();

    return {
        clientNotes: clientNotes,
        systemLogs: logs
    };
});

const tableItems = computed(() => {
    if (!props.order?.original_items_snapshot) {
        return (props.order?.items || []).map(i => ({ ...i, diff_status: 'unchanged' }));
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
            diff_status: 'removed'
        });
    });

    current.forEach(item => {
        const curQty = parseFloat(item.quantity) || 0;
        const price = parseFloat(item.price_per_unit) || 0;
        if (map.has(item.product_id)) {
            const existing = map.get(item.product_id);
            existing.quantity = curQty;
            existing.price_per_unit = price;
            existing.subtotal = curQty * price;
            existing.diff_status = existing.original_qty === curQty ? 'unchanged' : 'modified';
        } else {
            map.set(item.product_id, {
                product_id: item.product_id,
                product: item.product,
                price_per_unit: price,
                original_qty: 0,
                quantity: curQty,
                subtotal: curQty * price,
                diff_status: 'added'
            });
        }
    });

    return Array.from(map.values());
});

const isApproveModalOpen = ref(false);
const isRejectModalOpen = ref(false);
const isRevisionModalOpen = ref(false);

const approveForm = useForm({});
const processInvoiceForm = useForm({});
const rejectForm = useForm({ rejection_notes: '' });
const revisionForm = useForm({ revision_notes: '' });

const executeApprove = () => {
    if (approveForm.processing) return;
    approveForm.post(route('admin.client-order-reviews.approve', props.order.order_id), {
        onSuccess: () => {
            isApproveModalOpen.value = false;
        }
    });
};

const executeProcessToInvoice = () => {
    if (processInvoiceForm.processing) return;
    processInvoiceForm.post(route('admin.client-order-reviews.processToInvoice', props.order.order_id));
};

const executeReject = () => {
    if (rejectForm.processing) return;
    if (!rejectForm.rejection_notes.trim()) return alert("Alasan penolakan wajib diisi.");
    
    rejectForm.post(route('admin.client-order-reviews.reject', props.order.order_id), {
        onSuccess: () => {
            isRejectModalOpen.value = false;
        }
    });
};

const executeRequestRevision = () => {
    if (revisionForm.processing) return;
    if (!revisionForm.revision_notes.trim()) return alert("Catatan instruksi revisi wajib diisi.");
    
    revisionForm.post(route('admin.client-order-reviews.requestRevision', props.order.order_id), {
        onSuccess: () => {
            isRevisionModalOpen.value = false;
        }
    });
};

const pendingChangeRequest = computed(() => {
    return props.order?.change_requests?.find(req => req.status === 'pending');
});

const hasPendingChangeRequest = computed(() => {
    return !!pendingChangeRequest.value;
});
</script>

<template>
    <Head :title="`Tinjauan SO: ${order.order_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Tinjauan Pesanan: ${order.order_number}`" subtitle="Periksa detail permintaan klien dan pastikan ketersediaan stok fisik.">
            <div class="flex items-center gap-2">
                <span class="font-bold uppercase text-xs px-3 py-1 rounded-full border shadow-xs" 
                    :class="{
                        'bg-amber-50 text-amber-800 border-amber-300 dark:bg-amber-950/60 dark:border-amber-800': order.status === 'pending_review',
                        'bg-orange-50 text-orange-800 border-orange-300 dark:bg-orange-950/60 dark:border-orange-800': order.status === 'revision_requested',
                        'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-950/60 dark:border-emerald-800': order.status === 'approved',
                        'bg-blue-50 text-blue-800 border-blue-300 dark:bg-blue-950/60 dark:border-blue-800': order.status === 'invoiced',
                        'bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-950/60 dark:border-rose-800': ['rejected', 'cancelled'].includes(order.status),
                        'bg-gray-100 text-gray-700 border-gray-300 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700': order.status === 'draft'
                    }"
                >
                    <span v-if="order.status === 'pending_review'" class="w-2 h-2 rounded-full bg-amber-500 animate-pulse inline-block mr-1"></span>
                    {{ order.status === 'pending_review' ? 'Menunggu Tinjauan' : (order.status === 'revision_requested' ? 'Menunggu Revisi Klien' : (order.status === 'approved' ? 'Disetujui (Siap Invoice)' : (order.status === 'draft' ? 'Draft (Dibatalkan Klien)' : order.status))) }}
                </span>
                <BackButton :href="route('admin.client-order-reviews.index')" />
            </div>
        </PageHeader>

        <!-- Executive Stat Summary Banner (Grid 3 Stat Boxes) -->
        <div class="mb-6 grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Box 1: Akumulasi Nilai SO -->
            <div class="p-4 bg-gradient-to-br from-slate-900 to-slate-800 text-white rounded-md border border-slate-800 shadow-2xs flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Total Tagihan Pesanan (SO)</span>
                    <h3 class="text-2xl font-black font-mono text-emerald-400">{{ formatCurrency(order.total_amount) }}</h3>
                </div>
                <div class="p-3 bg-slate-800/80 rounded-md text-emerald-400 shrink-0">
                    <Calculator :size="22" />
                </div>
            </div>

            <!-- Box 2: Total Komoditas Item -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block mb-1">Rincian Komoditas Item</span>
                    <h3 class="text-lg font-black font-mono text-gray-900 dark:text-white">
                        {{ order.items?.length || 0 }} Varian <span class="text-xs text-gray-400 font-normal">({{ totalUnitsCount }} Unit)</span>
                    </h3>
                </div>
                <div class="p-3 bg-indigo-50 text-indigo-600 dark:bg-indigo-950/40 rounded-md shrink-0">
                    <Package :size="22" />
                </div>
            </div>

            <!-- Box 3: Pelanggan Pemesan -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block mb-1">Pemesan (Klien)</span>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white truncate max-w-[200px]">{{ order.client?.client_name }}</h3>
                    <span class="text-[11px] text-gray-400 font-mono block mt-0.5">{{ formatDate(order.order_date) }}</span>
                </div>
                <div class="p-3 bg-amber-50 text-amber-600 dark:bg-amber-950/40 rounded-md shrink-0">
                    <Store :size="22" />
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 pb-20">
            
            <!-- INFORMASI DOKUMEN & KLIEN (xl:col-span-2) -->
            <CardWrapper class="xl:col-span-2 h-fit space-y-6">
                <CardSection title="Informasi Pesanan & Pelanggan" :icon="FileText">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
                        <div class="space-y-3">
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <span class="text-gray-500">Nomor Registrasi SO:</span>
                                <span class="font-black font-mono text-gray-900 dark:text-white">{{ order.order_number }}</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <span class="text-gray-500">Tanggal Masuk:</span>
                                <span class="font-bold text-gray-800 dark:text-gray-200">{{ formatDate(order.order_date) }}</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <span class="text-gray-500">Cabang Proses:</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ order.branch?.name || order.client?.branch?.name || 'Tidak Ditetapkan' }}</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <span class="text-gray-500">Sales PIC Klien:</span>
                                <span class="font-bold text-gray-900 dark:text-white">
                                    {{ order.salesperson ? (order.salesperson.first_name + ' ' + (order.salesperson.last_name || '')) : (order.client?.salesperson ? (order.client.salesperson.first_name + ' ' + (order.client.salesperson.last_name || '')) : 'Tanpa PIC') }}
                                </span>
                            </div>
                        </div>

                        <div class="p-4 bg-gray-50/70 dark:bg-gray-800/40 rounded-md border border-gray-200 dark:border-gray-700 shadow-2xs flex flex-col gap-1.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 flex items-center gap-1"><Store :size="12"/> Pemesan (Klien)</span>
                            <span class="font-black text-base text-gray-900 dark:text-white">{{ order.client?.client_name }}</span>
                            <span class="text-xs text-gray-500 leading-relaxed">{{ order.client?.address || 'Alamat fisik pelanggan belum diatur.' }}</span>
                        </div>
                    </div>
                </CardSection>

                <CardSection title="Catatan & Instruksi Klien" :icon="FileText" class="border-t border-gray-100 dark:border-gray-800 pt-4">
                    <div class="p-4 bg-amber-50/40 dark:bg-amber-900/10 rounded-md border border-amber-200/60 dark:border-amber-800/50 shadow-2xs text-xs text-gray-800 dark:text-gray-200 min-h-[50px] whitespace-pre-wrap font-mono">
                        {{ parsedNotesAndLogs.clientNotes || '[Tidak ada catatan instruksi khusus dari klien]' }}
                    </div>
                </CardSection>

                <CardSection v-if="parsedNotesAndLogs.systemLogs.length" title="Riwayat Catatan Revisi & Log Sistem" :icon="History" class="border-t border-gray-100 dark:border-gray-800 pt-4">
                    <div class="space-y-3">
                        <div 
                            v-for="(log, idx) in parsedNotesAndLogs.systemLogs" 
                            :key="idx"
                            class="p-3.5 rounded-md border shadow-2xs text-xs leading-relaxed"
                            :class="{
                                'bg-rose-50/60 border-rose-200 text-rose-900 dark:bg-rose-950/30 dark:border-rose-900/50 dark:text-rose-300': log.title.includes('Menolak') || log.title.includes('DITOLAK'),
                                'bg-amber-50/60 border-amber-200 text-amber-900 dark:bg-amber-950/30 dark:border-amber-900/50 dark:text-amber-300': log.title.includes('Revisi'),
                                'bg-blue-50/60 border-blue-200 text-blue-900 dark:bg-blue-950/30 dark:border-blue-900/50 dark:text-blue-300': !log.title.includes('Menolak') && !log.title.includes('Revisi')
                            }"
                        >
                            <div class="flex items-center justify-between font-bold mb-1">
                                <span class="flex items-center gap-1.5">
                                    <ShieldCheck class="w-4 h-4 shrink-0" />
                                    {{ log.title }}
                                </span>
                                <span v-if="log.date" class="text-[10px] opacity-75 font-mono">{{ log.date }}</span>
                            </div>
                            <p class="whitespace-pre-wrap font-mono text-[11px] mt-1 opacity-90">{{ log.description }}</p>
                        </div>
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- KOTAK AKSI KEPUTUSAN ADMIN (xl:col-span-1) -->
            <div class="space-y-6">
                <CardWrapper v-if="order.status === 'pending_review'" class="border-t-4 border-t-primary-600 shadow-sm">
                    <CardSection title="Keputusan Admin" :icon="PackageCheck">
                        <div v-if="hasPendingChangeRequest" class="flex flex-col gap-3">
                            <div class="p-4 bg-rose-50/60 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/50 rounded-md shadow-2xs text-center">
                                <AlertCircle :size="28" class="text-rose-600 dark:text-rose-400 mx-auto mb-2" />
                                <h4 class="font-bold text-rose-900 dark:text-rose-200 text-sm">Menunggu Tinjauan Ajuan Klien</h4>
                                <p class="text-xs text-rose-700 dark:text-rose-400 mt-1 mb-3 leading-relaxed">
                                    Klien telah mengajukan <strong class="font-bold uppercase">{{ pendingChangeRequest.request_type === 'cancel' ? 'Pembatalan Total' : 'Modifikasi Pesanan' }}</strong>. Anda harus merespon ajuan tersebut sebelum dapat memproses pesanan ini.
                                </p>
                                <Link :href="route('admin.order-change-requests.show', pendingChangeRequest.request_id)">
                                    <PrimaryButton label="Tinjau Ajuan Klien" class="w-full justify-center !bg-rose-600 hover:!bg-rose-700 !border-rose-600 py-2 text-sm shadow-xs" />
                                </Link>
                            </div>
                        </div>

                        <!-- TATA LETAK BUTTONS AKSI ERGONOMIS 2-COLUMN GRID (HILANGKAN TUMPUL 4 BARIS VERTIKAL) -->
                        <div v-else class="space-y-4">
                            <!-- BARIS 1: KEPUTUSAN UTAMA (SETUJUI / TOLAK) -->
                            <div class="space-y-1.5">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block">Keputusan Utama:</span>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <PrimaryButton 
                                        @click="isApproveModalOpen = true" 
                                        :icon="CheckCircle" 
                                        label="Setujui" 
                                        class="w-full justify-center !bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 py-2.5 text-xs font-bold shadow-xs" 
                                    />
                                    <SecondaryButton 
                                        @click="isRejectModalOpen = true" 
                                        :icon="XCircle" 
                                        label="Tolak" 
                                        class="w-full justify-center !text-rose-600 dark:!text-rose-400 !border-rose-200 dark:!border-rose-900/60 hover:!bg-rose-50 dark:hover:!bg-rose-950/40 py-2.5 text-xs font-bold" 
                                    />
                                </div>
                            </div>

                            <!-- DIVIDER DENGAN TEKS PENJELAS -->
                            <div class="relative flex py-1 items-center">
                                <div class="flex-grow border-t border-gray-200 dark:border-gray-700"></div>
                                <span class="flex-shrink mx-2 text-[10px] uppercase font-bold text-gray-400">Atau Ajukan Revisi:</span>
                                <div class="flex-grow border-t border-gray-200 dark:border-gray-700"></div>
                            </div>

                            <!-- BARIS 2: OPSI REVISI (EDIT ITEM / REVISI CATATAN SAJA) -->
                            <div class="grid grid-cols-2 gap-2.5">
                                <Link :href="route('admin.client-order-reviews.edit', order.order_id)" class="w-full">
                                    <SecondaryButton 
                                        :icon="FileEdit" 
                                        label="Edit Item & Revisi" 
                                        class="w-full justify-center !text-amber-800 dark:!text-amber-300 !border-amber-300 dark:!border-amber-800 hover:!bg-amber-50 dark:hover:!bg-amber-950/40 py-2 text-xs font-semibold" 
                                    />
                                </Link>
                                <SecondaryButton 
                                    @click="isRevisionModalOpen = true" 
                                    :icon="MessageSquare" 
                                    label="Catatan Revisi Saja" 
                                    class="w-full justify-center !text-amber-700 dark:!text-amber-400 !border-amber-200 dark:!border-amber-800 hover:!bg-amber-50/60 py-2 text-xs font-semibold" 
                                />
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <CardWrapper v-else-if="order.status === 'revision_requested'">
                    <div class="p-5 bg-amber-50/60 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 rounded-md shadow-2xs flex flex-col items-center justify-center text-center">
                        <FileEdit :size="28" class="text-amber-600 dark:text-amber-400 mb-2" />
                        <h4 class="font-bold text-amber-900 dark:text-amber-200 text-sm">Menunggu Persetujuan Revisi Klien</h4>
                        <p class="text-xs text-amber-700 dark:text-amber-400 mt-1 leading-relaxed">Instruksi revisi telah dikirimkan ke Klien untuk ditanggapi melalui portal mereka.</p>
                    </div>
                </CardWrapper>
                
                <CardWrapper v-else-if="order.status === 'approved'" class="border-t-4 border-t-emerald-500 shadow-sm">
                    <CardSection title="Pesanan Telah Disetujui" :icon="CheckCircle">
                        <div class="flex flex-col gap-3">
                            <p class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed">
                                Pesanan ini telah disetujui. Anda dapat meneruskannya untuk diproses menjadi Invoice dan memotong stok persediaan.
                            </p>
                            <PrimaryButton @click="executeProcessToInvoice" :icon="CheckCircle" label="Proses ke Invoice" :isLoading="processInvoiceForm.processing" class="w-full justify-center !bg-primary-600 hover:!bg-primary-700 !border-primary-600 py-2.5 text-sm shadow-xs" />
                        </div>
                    </CardSection>
                </CardWrapper>

                <CardWrapper v-else-if="order.status === 'invoiced'">
                    <div class="p-5 bg-blue-50/60 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800 rounded-md shadow-2xs flex flex-col items-center justify-center text-center">
                        <CheckCircle :size="28" class="text-blue-600 dark:text-blue-400 mb-2" />
                        <h4 class="font-bold text-blue-900 dark:text-blue-200 text-sm">Telah Diproses ke Invoice</h4>
                        <p class="text-xs text-blue-700 dark:text-blue-400 mt-1 mb-4">Pesanan ini telah diteruskan menjadi Invoice.</p>
                        <Link v-if="order.invoice_id" :href="route('admin.invoices.show', order.invoice_id)">
                            <PrimaryButton label="Buka Dokumen Invoice" />
                        </Link>
                    </div>
                </CardWrapper>

                <CardWrapper v-else class="border-t-4 border-t-amber-500 shadow-xs">
                    <CardSection title="Informasi Status Pesanan" :icon="AlertCircle">
                        <div class="p-4 bg-amber-50/60 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 rounded-md shadow-2xs text-xs text-amber-800 dark:text-amber-300 leading-relaxed space-y-1.5">
                            <h4 class="font-bold text-amber-900 dark:text-amber-200 text-sm">
                                {{ order.status === 'draft' ? 'Pesanan Dibatalkan Klien (Kembali ke Draft)' : `Status Pesanan: ${order.status}` }}
                            </h4>
                            <p>
                                {{ order.status === 'draft' 
                                    ? 'Pesanan ini telah ditarik kembali oleh Klien dan dikembalikan ke status Draft. Dokumen ini tidak lagi menunggu persetujuan Admin.' 
                                    : 'Dokumen ini telah selesai diproses atau ditutup. Tidak ada aksi lanjutan yang dapat dilakukan.' }}
                            </p>
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <!-- DAFTAR ITEM BARANG (xl:col-span-3) -->
            <CardWrapper class="xl:col-span-3">
                <CardSection title="Rincian Komoditas Item Pesanan" :icon="ShoppingBag">
                    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-md mt-2">
                        <table class="w-full text-left text-sm text-gray-600 whitespace-nowrap">
                            <thead class="text-[11px] text-gray-500 uppercase bg-gray-50 dark:bg-gray-800 dark:text-gray-300 border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="p-3 w-12 text-center">#</th>
                                    <th class="p-3">Rincian Komoditas Item</th>
                                    <th class="p-3 text-center w-48">Kuantitas</th>
                                    <th class="p-3 text-right w-44">Harga Satuan</th>
                                    <th class="p-3 text-right w-44 font-bold text-gray-900 dark:text-white">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                <tr 
                                    v-for="(item, idx) in tableItems" 
                                    :key="item.product_id || idx" 
                                    class="hover:bg-gray-50/50 dark:hover:bg-gray-800/40 transition-colors"
                                    :class="{'bg-amber-50/20 dark:bg-amber-950/10': item.diff_status !== 'unchanged'}"
                                >
                                    <td class="p-3 text-center font-bold text-gray-400 text-xs">{{ idx + 1 }}</td>
                                    <td class="p-3">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-gray-900 dark:text-white" :class="{'line-through text-gray-400': item.diff_status === 'removed'}">{{ item.product?.product_name }}</span>
                                            <span v-if="item.diff_status === 'modified'" class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700 border border-amber-200 dark:bg-amber-950 dark:text-amber-400">Diubah Admin</span>
                                            <span v-if="item.diff_status === 'added'" class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200 dark:bg-emerald-950 dark:text-emerald-400">Ditambah Admin</span>
                                            <span v-if="item.diff_status === 'removed'" class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950 dark:text-rose-400">Dihapus Admin</span>
                                        </div>
                                        <div class="text-[10px] font-mono text-gray-400 mt-0.5">{{ item.product?.product_code || '-' }}</div>
                                    </td>
                                    <td class="p-3 text-center font-mono">
                                        <div class="flex items-center justify-center gap-2">
                                            <span v-if="item.diff_status === 'modified' || item.diff_status === 'removed'" class="text-xs text-gray-400 line-through">
                                                {{ item.original_qty }}
                                            </span>
                                            <span v-if="item.diff_status !== 'removed'" class="font-black text-gray-800 dark:text-gray-200">
                                                {{ item.quantity }} <span class="text-[10px] font-normal uppercase ml-0.5 text-gray-400">{{ item.product?.unit?.name || 'Pcs' }}</span>
                                            </span>
                                            <span v-else class="text-xs text-rose-500 font-bold">0</span>
                                        </div>
                                    </td>
                                    <td class="p-3 text-right font-mono text-xs">{{ formatCurrency(item.price_per_unit) }}</td>
                                    <td class="p-3 text-right font-black font-mono text-base" :class="item.diff_status === 'removed' ? 'text-gray-400 line-through' : 'text-gray-900 dark:text-white'">
                                        {{ formatCurrency(item.subtotal) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- Change Requests History Section (xl:col-span-3) -->
            <CardWrapper v-if="order?.change_requests?.length" class="xl:col-span-3">
                <CardSection :title="`Riwayat Permintaan Perubahan Klien (${order.change_requests.length})`" :icon="FileEdit">
                    <div class="space-y-4 mt-2">
                        <div 
                            v-for="req in order.change_requests" 
                            :key="req.request_id"
                            class="p-4 rounded-md border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/40 shadow-2xs"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-sm text-gray-900 dark:text-white font-mono">
                                        REQ-{{ String(req.request_id).padStart(4, '0') }}
                                    </span>
                                    <span 
                                        class="px-2 py-0.5 rounded text-xs font-semibold border"
                                        :class="req.request_type === 'cancel' ? 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300' : 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300'"
                                    >
                                        {{ req.request_type === 'cancel' ? 'Pembatalan Total' : 'Perubahan Item' }}
                                    </span>
                                </div>
                                <span 
                                    class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wide border"
                                    :class="{
                                        'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300': req.status === 'pending',
                                        'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300': req.status === 'approved',
                                        'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/50 dark:text-rose-300': req.status === 'rejected'
                                    }"
                                >
                                    {{ req.status === 'pending' ? 'Menunggu Review' : (req.status === 'approved' ? 'Disetujui' : 'Ditolak') }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs mb-3 text-gray-600 dark:text-gray-400">
                                <div>
                                    <span class="font-semibold block text-gray-700 dark:text-gray-300">Diajukan Pada:</span>
                                    {{ new Date(req.created_at).toLocaleString('id-ID') }}
                                </div>
                                <div v-if="req.processed_at">
                                    <span class="font-semibold block text-gray-700 dark:text-gray-300">Diproses Oleh:</span>
                                    {{ req.processor ? req.processor.full_name : 'Admin' }} ({{ new Date(req.processed_at).toLocaleString('id-ID') }})
                                </div>
                            </div>

                            <div v-if="req.client_notes" class="text-xs mb-3">
                                <span class="font-semibold text-gray-700 dark:text-gray-300 block mb-0.5">Catatan Klien:</span>
                                <p class="italic text-gray-600 dark:text-gray-400 bg-white dark:bg-gray-900 p-2.5 rounded border border-gray-200 dark:border-gray-700">
                                    "{{ req.client_notes }}"
                                </p>
                            </div>

                            <div v-if="req.admin_notes" class="text-xs mb-3">
                                <span class="font-semibold text-rose-600 dark:text-rose-400 block mb-0.5">Catatan Admin:</span>
                                <p class="text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/40 p-2.5 rounded border border-rose-200 dark:border-rose-900/50">
                                    "{{ req.admin_notes }}"
                                </p>
                            </div>

                            <div v-if="req.request_type === 'modify' && req.items?.length" class="mt-3 border border-gray-200 dark:border-gray-700 rounded overflow-hidden">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 font-semibold border-b border-gray-200 dark:border-gray-700">
                                        <tr>
                                            <th class="py-2 px-3">Produk</th>
                                            <th class="py-2 px-3 text-center">Aksi</th>
                                            <th class="py-2 px-3 text-center">Qty Asli</th>
                                            <th class="py-2 px-3 text-center">Qty Diajukan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-900">
                                        <tr v-for="item in req.items" :key="item.item_id">
                                            <td class="py-2 px-3 font-medium text-gray-900 dark:text-white">
                                                {{ item.product?.product_name || 'Produk' }}
                                            </td>
                                            <td class="py-2 px-3 text-center">
                                                <span 
                                                    class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase"
                                                    :class="{
                                                        'bg-blue-100 text-blue-700': item.action === 'add',
                                                        'bg-rose-100 text-rose-700': item.action === 'remove',
                                                        'bg-amber-100 text-amber-700': item.action === 'update_qty'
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
                    </div>
                </CardSection>
            </CardWrapper>
        </div>

    <!-- BOTTOM SHEET / DIALOG APPROVE -->
    <BottomSheet :show="isApproveModalOpen" header="Konfirmasi Persetujuan Pesanan" maxWidth="32rem" @close="isApproveModalOpen = false">
        <div class="p-2 space-y-4">
            <div class="flex items-start gap-3">
                <div class="p-2 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 rounded-md shrink-0 border border-emerald-200 dark:border-emerald-800">
                    <CheckCircle :size="24" />
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed">
                    Menyetujui pesanan ini akan merubah statusnya menjadi <strong>Disetujui</strong>. Pesanan belum akan memotong stok hingga Anda memprosesnya ke Invoice. Lanjutkan?
                </p>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <SecondaryButton label="Batal" @click="isApproveModalOpen = false" />
                <PrimaryButton label="Setujui Pesanan" :icon="CheckCircle" @click="executeApprove" :isLoading="approveForm.processing" class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600" />
            </div>
        </div>
    </BottomSheet>

    <!-- BOTTOM SHEET / DIALOG REJECT -->
    <BottomSheet :show="isRejectModalOpen" header="Penolakan Pesanan Klien" maxWidth="32rem" @close="isRejectModalOpen = false">
        <div class="p-2 space-y-4">
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Silakan berikan alasan mengapa Anda menolak pesanan ini (misal: stok habis, harga berubah). Alasan ini akan tercatat dalam log sistem.
            </p>

            <form @submit.prevent="executeReject">
                <div class="mb-4">
                    <TextInput 
                        label="Alasan Penolakan *" 
                        v-model="rejectForm.rejection_notes" 
                        :errorMessage="rejectForm.errors.rejection_notes" 
                        placeholder="Tulis alasan penolakan..."
                        required
                    />
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" @click="isRejectModalOpen = false" />
                    <PrimaryButton type="submit" label="Konfirmasi Tolak" :icon="XCircle" :isLoading="rejectForm.processing" class="!bg-rose-600 hover:!bg-rose-700 !border-rose-600" />
                </div>
            </form>
        </div>
    </BottomSheet>

    <!-- BOTTOM SHEET / DIALOG MINTA REVISI (TANPA EDIT) -->
    <BottomSheet :show="isRevisionModalOpen" header="Instruksi Revisi Ke Klien" maxWidth="32rem" @close="isRevisionModalOpen = false">
        <div class="p-2 space-y-4">
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Masukkan catatan instruksi revisi untuk Klien. Pesanan akan diubah statusnya menjadi <strong>Menunggu Revisi Klien</strong>.
            </p>

            <form @submit.prevent="executeRequestRevision">
                <div class="mb-4">
                    <TextareaInput 
                        label="Catatan Instruksi Revisi *" 
                        v-model="revisionForm.revision_notes" 
                        :errorMessage="revisionForm.errors.revision_notes" 
                        placeholder="Contoh: Silakan kurangi kuantitas item A menjadi 10 pcs..."
                        rows="4"
                        required
                    />
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" @click="isRevisionModalOpen = false" />
                    <PrimaryButton type="submit" label="Kirim Instruksi Revisi" :icon="MessageSquare" :isLoading="revisionForm.processing" class="!bg-amber-600 hover:!bg-amber-700 !border-amber-600" />
                </div>
            </form>
        </div>
    </BottomSheet>

    </AuthenticatedLayout>
</template>

