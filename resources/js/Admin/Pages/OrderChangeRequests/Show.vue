<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import ReconciliationPanel from './ReconciliationPanel.vue';

import { 
    FileText, FileWarning, ArrowRightLeft, CheckCircle, 
    XCircle, Package, ExternalLink, MessageSquare, ShieldCheck, 
    Calculator, User, Clock, AlertCircle, ArrowUpRight, ArrowDownRight,
    TrendingDown, Store, UserCheck, Calendar
} from 'lucide-vue-next';

const props = defineProps({
    changeRequest: Object
});

const isReconciling = ref(false);

const form = useForm({
    action: '',
    admin_notes: ''
});

const formatReqId = (req) => req.request_number || `REQ-${String(req.request_id).padStart(4, '0')}`;
const formatDate = (dateString) => new Date(dateString).toLocaleString('id-ID', { day: '2-digit', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

// Financial Impact Comparison
const orderComparison = computed(() => {
    const originalTotal = parseFloat(props.changeRequest?.order?.total_amount || 0);
    if (props.changeRequest?.request_type === 'cancel') {
        return {
            originalTotal,
            newTotal: 0,
            diff: -originalTotal,
            diffPercentage: -100
        };
    }

    const origItems = props.changeRequest?.order?.items || [];
    const itemMap = new Map();
    origItems.forEach(item => {
        itemMap.set(item.product_id, {
            product_id: item.product_id,
            quantity: parseFloat(item.quantity || 0),
            price: parseFloat(item.price_per_unit || 0)
        });
    });

    (props.changeRequest?.items || []).forEach(reqItem => {
        if (reqItem.action === 'remove') {
            itemMap.delete(reqItem.product_id);
        } else {
            itemMap.set(reqItem.product_id, {
                product_id: reqItem.product_id,
                quantity: parseFloat(reqItem.requested_quantity || 0),
                price: parseFloat(reqItem.price_per_unit || 0)
            });
        }
    });

    let newTotal = 0;
    itemMap.forEach(val => {
        newTotal += val.quantity * val.price;
    });

    const diff = newTotal - originalTotal;
    const diffPercentage = originalTotal > 0 ? (diff / originalTotal) * 100 : 0;

    return {
        originalTotal,
        newTotal,
        diff,
        diffPercentage
    };
});

const showConfirmModal = ref(false);
const pendingAction = ref('');

const openConfirmModal = (actionType) => {
    if (actionType === 'reject' && !form.admin_notes.trim()) {
        return alert("Mohon sertakan alasan/catatan penolakan untuk disampaikan ke Klien.");
    }
    pendingAction.value = actionType;
    showConfirmModal.value = true;
};

const executeConfirm = () => {
    if (form.processing) return;
    form.action = pendingAction.value;
    form.post(route('admin.order-change-requests.process', props.changeRequest.request_id), {
        onSuccess: () => {
            showConfirmModal.value = false;
        }
    });
};
</script>

<template>
    <Head :title="`Tinjauan Ajuan: ${formatReqId(changeRequest)}`" />

    <AuthenticatedLayout>
        <!-- Page Header dengan Status Badge -->
        <PageHeader :title="`Tinjauan Ajuan: ${formatReqId(changeRequest)}`" subtitle="Periksa rincian permohonan modifikasi atau pembatalan dari Klien dan ambil keputusan.">
            <div class="flex items-center gap-2">
                <span v-if="changeRequest.status === 'pending'" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-amber-50 text-amber-800 border border-amber-300 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                    Menunggu Review Admin
                </span>
                <span v-else-if="changeRequest.status === 'approved'" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-emerald-50 text-emerald-800 border border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800">
                    <CheckCircle :size="14"/> Disetujui
                </span>
                <span v-else class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-rose-50 text-rose-800 border border-rose-300 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800">
                    <XCircle :size="14"/> Ditolak
                </span>
                <BackButton :href="route('admin.order-change-requests.index', { source: changeRequest.order?.order_source })" />
            </div>
        </PageHeader>

        <!-- Executive Financial Impact Summary Banner (Grid 3 Stat Boxes) -->
        <div class="mb-6 grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Box 1: Total Semula -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs flex items-start justify-between">
                <div class="pr-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block mb-1">Total Semula (SO Asli)</span>
                    <h3 class="text-xl font-black font-mono text-gray-900 dark:text-white break-words">{{ formatCurrency(orderComparison.originalTotal) }}</h3>
                </div>
                <div class="p-2.5 bg-gray-100 dark:bg-gray-800 rounded-md text-gray-500 shrink-0">
                    <Calculator :size="20" />
                </div>
            </div>

            <!-- Box 2: Total Baru (Estimasi) -->
            <div class="p-4 rounded-md border shadow-2xs flex items-start justify-between" :class="changeRequest.request_type === 'cancel' ? 'bg-rose-50/50 border-rose-200 dark:bg-rose-950/20 dark:border-rose-900/40' : 'bg-blue-50/50 border-blue-200 dark:bg-blue-950/20 dark:border-blue-900/40'">
                <div class="pr-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider block mb-1 break-words" :class="changeRequest.request_type === 'cancel' ? 'text-rose-600 dark:text-rose-400' : 'text-blue-600 dark:text-blue-400'">
                        {{ changeRequest.request_type === 'cancel' ? 'Total Jika Dibatalkan' : 'Total Baru (Diajukan)' }}
                    </span>
                    <h3 class="text-xl font-black font-mono break-words" :class="changeRequest.request_type === 'cancel' ? 'text-rose-700 dark:text-rose-300' : 'text-blue-700 dark:text-blue-300'">
                        {{ formatCurrency(orderComparison.newTotal) }}
                    </h3>
                </div>
                <div class="p-2.5 rounded-md shrink-0" :class="changeRequest.request_type === 'cancel' ? 'bg-rose-100 text-rose-600 dark:bg-rose-900/40' : 'bg-blue-100 text-blue-600 dark:bg-blue-900/40'">
                    <component :is="changeRequest.request_type === 'cancel' ? FileWarning : ArrowRightLeft" :size="20" />
                </div>
            </div>

            <!-- Box 3: Selisih Dampak Finansial -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs flex items-start justify-between">
                <div class="pr-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block mb-1">Dampak Perubahan Nilai</span>
                    <div class="flex items-baseline gap-2 flex-wrap">
                        <h3 class="text-xl font-black font-mono break-words" :class="orderComparison.diff < 0 ? 'text-rose-600 dark:text-rose-400' : (orderComparison.diff > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-700 dark:text-gray-300')">
                            {{ orderComparison.diff > 0 ? '+' : '' }}{{ formatCurrency(orderComparison.diff) }}
                        </h3>
                        <span v-if="orderComparison.diff !== 0" class="text-xs font-mono font-bold shrink-0" :class="orderComparison.diff < 0 ? 'text-rose-500' : 'text-emerald-500'">
                            ({{ orderComparison.diffPercentage > 0 ? '+' : '' }}{{ orderComparison.diffPercentage.toFixed(1) }}%)
                        </span>
                    </div>
                </div>
                <div class="p-2.5 rounded-md shrink-0" :class="orderComparison.diff < 0 ? 'bg-rose-50 text-rose-600 dark:bg-rose-950/40' : (orderComparison.diff > 0 ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40' : 'bg-gray-100 text-gray-500')">
                    <TrendingDown v-if="orderComparison.diff < 0" :size="20" />
                    <ArrowUpRight v-else-if="orderComparison.diff > 0" :size="20" />
                    <Calculator v-else :size="20" />
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 pb-20">
            
            <!-- KOLOM KIRI (UTAMA): RINCIAN PERUBAHAN & AKSI KEPUTUSAN (xl:col-span-2) -->
            <div class="xl:col-span-2 space-y-6">
                <!-- CARD RINCIAN PERUBAHAN ITEM / CANCEL -->
                <CardWrapper>
                    <CardSection :title="changeRequest.request_type === 'cancel' ? 'Permintaan Pembatalan Order Total' : 'Rincian Penyesuaian Komoditas Item'" :icon="changeRequest.request_type === 'cancel' ? FileWarning : ArrowRightLeft">
                        
                        <!-- JIKA CANCEL -->
                        <div v-if="changeRequest.request_type === 'cancel'" class="p-6 bg-rose-50 dark:bg-rose-950/20 rounded-md border border-rose-200 dark:border-rose-900/60 flex items-start gap-4">
                            <FileWarning :size="36" class="text-rose-500 shrink-0 mt-0.5" />
                            <div class="space-y-2">
                                <h3 class="text-base font-bold text-rose-900 dark:text-rose-200">Permohonan Pembatalan Menyeluruh</h3>
                                <p class="text-sm text-rose-700 dark:text-rose-300 leading-relaxed">
                                    Klien memohon untuk membatalkan seluruh transaksi pesanan ini. Menyetujui ajuan ini akan mengubah status Sales Order (SO) secara otomatis menjadi <strong>Rejected / Void</strong> dan membatalkan alur penagihan serta pengiriman barang.
                                </p>
                            </div>
                        </div>

                        <!-- JIKA MODIFY ITEM -->
                        <div v-else class="space-y-4">
                            <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                                <table class="w-full text-left text-sm text-gray-600 min-w-[700px]">
                                    <thead class="bg-gray-50 dark:bg-gray-800 text-xs uppercase tracking-wider text-gray-500 border-b border-gray-200 dark:border-gray-700">
                                        <tr>
                                            <th class="p-3 w-28 text-center">Aksi</th>
                                            <th class="p-3">Komoditas Produk</th>
                                            <th class="p-3 text-center w-24">Qty Semula</th>
                                            <th class="p-3 text-center w-28 bg-blue-50/60 dark:bg-blue-950/30 text-blue-800 dark:text-blue-300 font-bold">Qty Menjadi</th>
                                            <th class="p-3 text-right w-32">Harga Satuan</th>
                                            <th class="p-3 text-right w-36 font-bold text-gray-900 dark:text-white">Subtotal Baru</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                        <tr 
                                            v-for="item in changeRequest.items" 
                                            :key="item.item_id" 
                                            class="hover:bg-gray-50/60 dark:hover:bg-gray-800/40 transition-colors"
                                            :class="{
                                                'bg-emerald-50/20 dark:bg-emerald-950/10': item.action === 'add',
                                                'bg-rose-50/20 dark:bg-rose-950/10': item.action === 'remove',
                                                'bg-amber-50/20 dark:bg-amber-950/10': item.action === 'update_qty'
                                            }"
                                        >
                                            <td class="p-3 text-center font-bold align-top">
                                                <span v-if="item.action === 'add'" class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950 dark:text-emerald-300 inline-block mt-1">
                                                    + Tambah
                                                </span>
                                                <span v-else-if="item.action === 'remove'" class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950 dark:text-rose-300 inline-block mt-1">
                                                    - Hapus
                                                </span>
                                                <span v-else class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-amber-100 text-amber-800 border border-amber-200 dark:bg-amber-950 dark:text-amber-300 inline-block mt-1">
                                                    ~ Ubah Qty
                                                </span>
                                            </td>
                                            <td class="p-3 align-top whitespace-normal">
                                                <div class="font-bold text-gray-900 dark:text-white text-sm leading-snug break-words" :class="{'line-through text-gray-400': item.action === 'remove'}">
                                                    {{ item.product?.product_name }}
                                                </div>
                                                <div class="text-xs font-mono text-gray-400 mt-1 tracking-tight">{{ item.product?.product_code || '-' }}</div>
                                            </td>
                                            <td class="p-3 text-center font-mono text-gray-400 align-top pt-3.5">
                                                <span v-if="item.action === 'add'">-</span>
                                                <span v-else :class="{'line-through': item.action === 'remove' || item.action === 'update_qty'}">{{ item.original_quantity }} {{ item.product?.unit?.name }}</span>
                                            </td>
                                            <td class="p-3 text-center font-black font-mono bg-blue-50/30 dark:bg-blue-900/10 align-top pt-3.5">
                                                <span v-if="item.action === 'remove'" class="text-rose-500 font-bold">0</span>
                                                <span v-else class="text-blue-700 dark:text-blue-300 text-sm">{{ item.requested_quantity }} {{ item.product?.unit?.name }}</span>
                                            </td>
                                            <td class="p-3 text-right font-mono text-gray-700 dark:text-gray-300 align-top pt-3.5">{{ formatCurrency(item.price_per_unit) }}</td>
                                            <td class="p-3 text-right font-black font-mono text-sm align-top pt-3.5" :class="item.action === 'remove' ? 'text-gray-400 line-through' : 'text-gray-900 dark:text-white'">
                                                {{ formatCurrency(item.action === 'remove' ? 0 : item.subtotal) }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- RINGKASAN SUB-TOTAL -->
                            <div class="p-4 bg-gray-50/70 dark:bg-gray-800/40 rounded-md border border-gray-200 dark:border-gray-700 flex justify-between items-center flex-wrap gap-2">
                                <span class="text-sm font-bold text-gray-600 dark:text-gray-400 flex items-center gap-1.5"><Calculator :size="18"/> Estimasi Subtotal Baru dari Ajuan Klien</span>
                                <span class="text-xl font-black font-mono text-indigo-600 dark:text-indigo-400">{{ formatCurrency(orderComparison.newTotal) }}</span>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- KOTAK KEPUTUSAN ADMIN (HANYA MUNCUL JIKA PENDING ATAU NEGOTIATION) -->
                <CardWrapper v-if="changeRequest.status === 'pending' || changeRequest.status === 'negotiation'" class="border-t-4 border-t-indigo-600 shadow-md">
                    <CardSection title="Keputusan & Tanggapan Admin" :icon="CheckCircle">
                        
                        <div v-if="!isReconciling" class="space-y-4">
                            <!-- Show Current Status if in negotiation -->
                            <div v-if="changeRequest.status === 'negotiation'" class="p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg text-amber-800 dark:text-amber-300 mb-4">
                                <strong>Status: Menunggu Klien</strong> - Anda telah mengirimkan Counter-Proposal (Rekonsiliasi). Menunggu respons dari klien.
                                <br/>
                                <button @click="isReconciling = true" class="mt-2 text-sm font-bold underline text-indigo-600 hover:text-indigo-800">
                                    Revisi Counter-Proposal Lagi
                                </button>
                            </div>

                            <TextareaInput 
                                v-if="changeRequest.status === 'pending'"
                                v-model="form.admin_notes" 
                                label="Catatan Balasan Kepada Klien (Opsional untuk Persetujuan, Wajib untuk Penolakan)" 
                                placeholder="Tulis alasan keputusan atau instruksi balasan untuk klien..." 
                                :rows="4" 
                            />
                            
                            <div v-if="changeRequest.status === 'pending'" class="flex items-center gap-3 pt-3 border-t border-gray-150 dark:border-gray-800 flex-col sm:flex-row">
                                <PrimaryButton 
                                    @click="openConfirmModal('approve')" 
                                    :icon="CheckCircle" 
                                    label="Terima Sesuai Ajuan Klien" 
                                    class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 w-full sm:flex-1 justify-center py-3 text-sm font-bold shadow-xs" 
                                />
                                
                                <PrimaryButton 
                                    v-if="changeRequest.request_type === 'modify'"
                                    @click="isReconciling = true" 
                                    :icon="ArrowRightLeft" 
                                    label="Rekonsiliasi & Sesuaikan" 
                                    class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 w-full sm:flex-1 justify-center py-3 text-sm font-bold shadow-xs" 
                                />

                                <SecondaryButton 
                                    @click="openConfirmModal('reject')" 
                                    :icon="XCircle" 
                                    label="Tolak Ajuan" 
                                    class="!text-rose-600 !border-rose-200 hover:!bg-rose-50 dark:hover:!bg-rose-950/40 w-full sm:flex-1 justify-center py-3 text-sm font-bold" 
                                />
                            </div>
                        </div>

                        <ReconciliationPanel 
                            v-else 
                            :changeRequest="changeRequest" 
                            @cancel="isReconciling = false"
                        />
                    </CardSection>
                </CardWrapper>
            </div>

            <!-- KOLOM KANAN (SAMPING): KONTEKS ORDER & KLIEN (xl:col-span-1) -->
            <div class="xl:col-span-1 space-y-6">
                <!-- CARD KONTEKS DOKUMEN -->
                <CardWrapper class="h-fit">
                    <CardSection title="Target Dokumen & Identitas" :icon="FileText">
                        <div class="space-y-4 text-sm">
                            <div class="p-4 bg-indigo-50/70 dark:bg-indigo-950/30 rounded-md border border-indigo-150 dark:border-indigo-900/50 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-black uppercase tracking-wider text-indigo-500">Target Dokumen SO</span>
                                    <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded border bg-amber-50 text-amber-700 border-amber-200 shrink-0">
                                        {{ changeRequest.order?.status }}
                                    </span>
                                </div>
                                <div>
                                    <Link :href="route('admin.client-order-reviews.show', changeRequest.order?.order_id)" class="text-lg font-mono font-bold text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 inline-flex items-center gap-1.5 break-words group">
                                        {{ changeRequest.order?.order_number }}
                                        <ExternalLink :size="16" class="group-hover:translate-x-0.5 transition-transform shrink-0" />
                                    </Link>
                                </div>
                            </div>

                            <div class="space-y-4 pt-1 text-sm">
                                <div class="flex flex-col border-b border-gray-100 dark:border-gray-800 pb-3 gap-1">
                                    <span class="text-gray-500 flex items-center gap-1.5"><Store :size="14"/> Pelanggan:</span>
                                    <span class="font-bold text-gray-900 dark:text-white break-words">{{ changeRequest.client?.client_name }}</span>
                                </div>
                                <div class="flex flex-col border-b border-gray-100 dark:border-gray-800 pb-3 gap-1">
                                    <span class="text-gray-500 flex items-center gap-1.5"><Calendar :size="14"/> Waktu Pengajuan:</span>
                                    <span class="font-mono text-gray-800 dark:text-gray-200">{{ formatDate(changeRequest.created_at) }}</span>
                                </div>
                                <div class="flex justify-between items-center gap-2">
                                    <span class="text-gray-500 shrink-0">Kategori:</span>
                                    <span v-if="changeRequest.request_type === 'cancel'" class="font-black text-rose-600 uppercase text-xs bg-rose-50 px-2 py-1 rounded border border-rose-200 shrink-0">
                                        Pembatalan Total
                                    </span>
                                    <span v-else class="font-black text-blue-600 uppercase text-xs bg-blue-50 px-2 py-1 rounded border border-blue-200 shrink-0">
                                        Modifikasi Item
                                    </span>
                                </div>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- CARD PESAN / ALASAN KLIEN -->
                <CardWrapper>
                    <CardSection title="Pesan & Alasan Pengajuan Klien" :icon="MessageSquare">
                        <div class="p-4 bg-amber-50/50 dark:bg-amber-950/20 rounded-md border border-amber-200/80 dark:border-amber-900/50 relative overflow-hidden">
                            <div class="flex items-center gap-2 mb-3">
                                <UserCheck :size="18" class="text-amber-600 dark:text-amber-400 shrink-0" />
                                <span class="text-sm font-bold text-amber-900 dark:text-amber-200">Catatan dari Pelanggan:</span>
                            </div>
                            <p class="text-sm text-amber-900 dark:text-amber-200 leading-relaxed italic font-mono whitespace-pre-wrap break-words pl-4 border-l-2 border-amber-400 dark:border-amber-600">
                                "{{ changeRequest.client_notes || 'Klien tidak mencantumkan pesan khusus.' }}"
                            </p>
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- CARD STATUS RIWAYAT KEPUTUSAN (JIKA SUDAH DIPROSES) -->
                <CardWrapper v-if="changeRequest.status !== 'pending'" class="border-t-4" :class="changeRequest.status === 'approved' ? 'border-t-emerald-500' : 'border-t-rose-500'">
                    <CardSection :title="changeRequest.status === 'approved' ? 'Keputusan: Disetujui' : 'Keputusan: Ditolak'" :icon="ShieldCheck">
                        <div class="space-y-4 text-sm text-gray-600 dark:text-gray-400">
                            <div class="flex flex-col gap-1 border-b border-gray-100 dark:border-gray-800 pb-3">
                                <span>Status Final Ajuan:</span>
                                <div>
                                    <span class="font-black uppercase text-xs px-2.5 py-1 rounded-full border inline-block mt-1" :class="changeRequest.status === 'approved' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950 dark:text-rose-300'">
                                        {{ changeRequest.status === 'approved' ? 'Disetujui' : 'Ditolak' }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex justify-between items-center border-b border-gray-100 dark:border-gray-800 pb-3">
                                <span>Diproses Oleh:</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ changeRequest.processor?.full_name || 'Admin' }}</span>
                            </div>
                            <div class="flex flex-col gap-1">
                                <span>Diproses Pada:</span>
                                <span class="font-mono text-gray-800 dark:text-gray-200">{{ formatDate(changeRequest.processed_at) }}</span>
                            </div>
                            
                            <div v-if="changeRequest.admin_notes" class="mt-4 p-4 bg-gray-50 dark:bg-gray-800 rounded-lg text-sm text-gray-700 dark:text-gray-300 border border-gray-200/60 dark:border-gray-700/60">
                                <strong class="text-gray-900 dark:text-white block mb-2 font-sans">Catatan Admin:</strong>
                                <p class="italic font-mono leading-relaxed text-xs whitespace-pre-wrap break-words">"{{ changeRequest.admin_notes }}"</p>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>
        </div>

        <!-- BottomSheet Konfirmasi Keputusan (Sesuai Panduan Design.md Drawer Interaction) -->
        <BottomSheet :show="showConfirmModal" :header="pendingAction === 'approve' ? 'Konfirmasi Persetujuan Ajuan' : 'Konfirmasi Penolakan Ajuan'" maxWidth="32rem" @close="showConfirmModal = false">
            <div class="p-2 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="p-2.5 rounded-md shrink-0" :class="pendingAction === 'approve' ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 border border-emerald-200' : 'bg-rose-50 dark:bg-rose-950/40 text-rose-600 border border-rose-200'">
                        <component :is="pendingAction === 'approve' ? CheckCircle : XCircle" :size="24" />
                    </div>
                    <div class="space-y-1.5">
                        <h4 class="font-bold text-gray-900 dark:text-white text-sm">
                            Apakah Anda yakin ingin <strong class="uppercase font-black" :class="pendingAction === 'approve' ? 'text-emerald-600' : 'text-rose-600'">{{ pendingAction === 'approve' ? 'Menyetujui' : 'Menolak' }}</strong> ajuan ini?
                        </h4>
                        <p class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed">
                            <span v-if="pendingAction === 'approve'">
                                {{ changeRequest.request_type === 'cancel' ? 'Status SO akan langsung berubah menjadi Rejected/Void dan pesanan dibatalkan.' : 'Daftar komoditas item dan total harga SO akan langsung diperbarui sesuai permohonan klien.' }}
                            </span>
                            <span v-else>
                                Permohonan perubahan dari klien ini akan ditolak dan pesan alasan Anda akan dikirim ke log sistem serta portal klien.
                            </span>
                        </p>
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showConfirmModal = false" />
                    <PrimaryButton 
                        :label="pendingAction === 'approve' ? 'Ya, Setujui Ajuan' : 'Ya, Tolak Ajuan'" 
                        :icon="pendingAction === 'approve' ? CheckCircle : XCircle" 
                        @click="executeConfirm" 
                        :isLoading="form.processing" 
                        :class="pendingAction === 'approve' ? '!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600' : '!bg-rose-600 hover:!bg-rose-700 !border-rose-600'" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>

