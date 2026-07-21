<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import ActivityTimeline from '@/Components/UI/ActivityTimeline.vue';
import TransferStatusTracker from '@/Components/UI/TransferStatusTracker.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';

import { ArrowRightLeft, Package, Truck, CheckCircle2, XCircle, Stamp, MapPin, User, CheckSquare, FileEdit, AlertTriangle, Trash2, Plus, History, Edit, AlertCircle, RefreshCcw } from 'lucide-vue-next';

const props = defineProps({ transfer: Object });
const confirm = useConfirm();

const currentTab = ref('details');
const tabOptions = [
    { label: 'Nota Mutasi', value: 'details', icon: FileEdit },
    { label: 'Riwayat Log', value: 'history', icon: History }
];

const isDraft = computed(() => props.transfer.status === 'draft');
const isInTransit = computed(() => props.transfer.status === 'in_transit');
const isCompleted = computed(() => props.transfer.status === 'completed');
const isCancelled = computed(() => props.transfer.status === 'cancelled');
const isPartiallyReceived = computed(() => props.transfer.status === 'partially_received');
const isRejected = computed(() => props.transfer.status === 'rejected');
const needsReturnProcessing = computed(() => (isPartiallyReceived.value || isRejected.value) && !props.transfer.returns_processed);
const canCreateReplacement = computed(() => (isPartiallyReceived.value || isRejected.value) && props.transfer.returns_processed);

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => dateString ? new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) : '-';

const timelineEvents = computed(() => {
    if (!props.transfer.activities) return [];
    
    return props.transfer.activities.map(activity => {
        let title = activity.description;
        let description = `Oleh: ${activity.user?.full_name || 'Sistem'}`;
        let icon = FileEdit;
        let color = 'bg-gray-500';
        
        if (activity.action === 'created') {
            title = 'Draft Mutasi Dibuat';
            icon = Plus;
            color = 'bg-emerald-500';
        } else if (activity.action === 'deleted') {
            title = 'Dokumen Dihapus';
            icon = Trash2;
            color = 'bg-red-500';
        }

        if (activity.properties) {
            if (activity.properties.status) {
                 const newStatus = activity.properties.status;
                 if (newStatus === 'in_transit') {
                     title = 'Barang Dikirim (In Transit)';
                     icon = Truck;
                     color = 'bg-blue-600';
                 } else if (newStatus === 'completed') {
                     title = 'Barang Diterima (Completed)';
                     icon = CheckCircle2;
                     color = 'bg-emerald-600';
                 } else if (newStatus === 'cancelled') {
                     title = 'Dokumen Dibatalkan (Void)';
                     icon = XCircle;
                     color = 'bg-rose-600';
                 } else if (newStatus === 'partially_received') {
                     title = 'Diterima Sebagian (Partially Received)';
                     icon = AlertCircle;
                     color = 'bg-amber-500';
                 } else if (newStatus === 'rejected') {
                     title = 'Ditolak Penuh (Rejected)';
                     icon = XCircle;
                     color = 'bg-red-600';
                 }
            }

            if (activity.properties.returns_processed === true || activity.properties.returns_processed === 1) {
                 title = 'Retur Barang Diproses (Selesai)';
                 icon = RefreshCcw;
                 color = 'bg-teal-500';
                 if (activity.properties.reject_notes) {
                     description += ` - Catatan: ${activity.properties.reject_notes}`;
                 }
            }
        }

        const dateFormatted = new Date(activity.created_at).toLocaleString('id-ID', { 
            day: '2-digit', month: 'short', year: 'numeric', 
            hour: '2-digit', minute: '2-digit' 
        });

        return {
            title: title,
            date: dateFormatted,
            description: description,
            icon: icon,
            color: color
        };
    });
});

const sendGoods = () => {
    confirm.require({
        message: 'Keluarkan barang dari gudang Anda? Stok fisik akan langsung terpotong.',
        header: 'Konfirmasi Pengiriman',
        icon: 'pi pi-send',
        acceptClass: 'p-button-primary',
        accept: () => router.post(route('admin.stock-transfers.send', props.transfer.transfer_id))
    });
};

const showReceiveModal = ref(false);
const receiveForm = useForm({
    reject_notes: '',
    items: []
});

const openReceiveModal = () => {
    receiveForm.items = props.transfer.items.map(item => ({
        item_id: item.item_id,
        product_name: item.product?.product_name,
        quantity: item.quantity,
        received_quantity: item.quantity,
        rejected_quantity: 0,
        reject_reason: ''
    }));
    receiveForm.reject_notes = '';
    showReceiveModal.value = true;
};

const updateQty = (index, field) => {
    const item = receiveForm.items[index];
    if (field === 'received') {
        item.rejected_quantity = item.quantity - item.received_quantity;
    } else {
        item.received_quantity = item.quantity - item.rejected_quantity;
    }
};

const submitReceive = () => {
    receiveForm.post(route('admin.stock-transfers.receive', props.transfer.transfer_id), {
        onSuccess: () => { showReceiveModal.value = false; }
    });
};

const showReturnModal = ref(false);
const processReturn = () => {
    showReturnModal.value = true;
};

const executeReturn = () => {
    router.post(route('admin.stock-transfers.processReturn', props.transfer.transfer_id), {}, {
        onSuccess: () => { showReturnModal.value = false; }
    });
};

const createReplacement = () => {
    confirm.require({
        message: 'Buat dokumen mutasi baru untuk mengirim ulang barang yang ditolak/diretur?',
        header: 'Mutasi Pengganti',
        icon: 'pi pi-plus',
        acceptClass: 'p-button-success',
        accept: () => router.post(route('admin.stock-transfers.createReplacement', props.transfer.transfer_id))
    });
};

const showCreateReturnModal = ref(false);

const openCreateReturnModal = () => {
    showCreateReturnModal.value = true;
};

const executeCreateReturn = () => {
    router.post(route('admin.stock-transfers.createReturn', props.transfer.transfer_id), {}, {
        onSuccess: () => { showCreateReturnModal.value = false; }
    });
};

const showCancelModal = ref(false);
const cancelForm = useForm({ cancel_reason: '' });

const executeCancel = () => {
    cancelForm.delete(route('admin.stock-transfers.cancel', props.transfer.transfer_id), {
        onSuccess: () => { showCancelModal.value = false; }
    });
};

const forceDestroy = () => {
    confirm.require({
        message: 'Hapus permanen dokumen mutasi yang batal ini dari database?',
        header: 'Hapus Permanen',
        icon: 'pi pi-trash',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.stock-transfers.forceDelete', props.transfer.transfer_id))
    });
};

const actionMenuItems = computed(() => {
    const items = [];
    if (isDraft.value) {
        items.push({
            label: 'Edit Mutasi',
            icon: Edit,
            command: () => router.get(route('admin.stock-transfers.edit', props.transfer.transfer_id))
        });
    }
    if (isDraft.value || isInTransit.value) {
        items.push({
            label: isInTransit.value ? 'Tarik Balik (Batal)' : 'Batalkan Dokumen',
            icon: XCircle,
            class: 'text-red-600 dark:text-red-400',
            command: () => { showCancelModal.value = true; }
        });
    }
    if (isCompleted.value || isPartiallyReceived.value) {
        items.push({
            label: 'Buat Mutasi Balik',
            icon: RefreshCcw,
            command: openCreateReturnModal
        });
    }
    if (isCancelled.value) {
        items.push({
            label: 'Hapus Permanen',
            icon: Trash2,
            class: 'text-red-600 dark:text-red-400 font-bold',
            command: forceDestroy
        });
    }
    return items;
});
</script>

<template>
    <Head :title="`Mutasi: ${transfer.transfer_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Surat Perintah Mutasi: ${transfer.transfer_number}`" subtitle="Dokumen kontrol perpindahan fisik barang dan HPP antar lokasi perusahaan.">
            <div class="flex flex-wrap items-center gap-2">
                <ActionMenu v-if="actionMenuItems.length > 0" :items="actionMenuItems" label="Opsi" />
                <BackButton :href="route('admin.stock-transfers.index')" />
            </div>
        </PageHeader>

        <TransferStatusTracker :status="transfer.status" class="mb-6" />

        <div class="mb-6 space-y-3 max-w-7xl mx-auto">
            <div v-if="isDraft" class="bg-gradient-to-r from-gray-50 to-gray-100 dark:from-gray-800/80 dark:to-gray-900/50 border border-gray-200 dark:border-gray-700/50 p-5 rounded-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm ring-1 ring-black/5 dark:ring-white/5">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 text-gray-500">
                        <FileEdit :size="24" />
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-900 dark:text-gray-100 text-lg">Dokumen Draf</h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Barang belum dikeluarkan dari gudang asal. Segera kirim untuk memproses.</p>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto">
                    <PrimaryButton @click="sendGoods" :icon="Truck" label="Kirim & Kurangi Stok" class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-700 w-full sm:w-auto justify-center" />
                </div>
            </div>

            <div v-if="isInTransit" class="bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/10 border border-blue-200/50 dark:border-blue-800/50 p-5 rounded-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm ring-1 ring-blue-500/10">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-white/60 dark:bg-gray-800/60 rounded-lg shadow-sm border border-blue-100 dark:border-blue-800 text-blue-600">
                        <Truck :size="24" class="animate-pulse" />
                    </div>
                    <div>
                        <h4 class="font-bold text-blue-900 dark:text-blue-300 text-lg">Dalam Perjalanan (In Transit)</h4>
                        <p class="text-xs text-blue-700/80 dark:text-blue-400/80 mt-1">Stok gudang asal telah dikurangi. Menunggu konfirmasi penerimaan oleh gudang tujuan.</p>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto">
                    <PrimaryButton @click="openReceiveModal" :icon="CheckCircle2" label="Proses Penerimaan" class="!bg-emerald-500 !border-emerald-500 hover:!bg-emerald-600 w-full sm:w-auto justify-center" />
                </div>
            </div>

            <div v-if="isCancelled" class="bg-gradient-to-r from-red-50 to-rose-50 dark:from-red-950/30 dark:to-rose-900/20 border border-red-200 dark:border-red-800/50 p-5 rounded-lg flex items-start gap-4 shadow-sm">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-white/60 dark:bg-gray-800/60 rounded-lg shadow-sm border border-red-100 dark:border-red-800 text-red-600 shrink-0">
                        <XCircle :size="24" />
                    </div>
                    <div>
                        <h4 class="font-bold text-red-900 dark:text-red-400 text-lg">Dokumen Dibatalkan (Void)</h4>
                        <p class="text-xs text-red-700/80 dark:text-red-400/80 mt-1">Mutasi dibatalkan. Alasan: <strong class="italic">{{ transfer.cancellation_log?.cancel_reason || '-' }}</strong></p>
                    </div>
                </div>
            </div>

            <!-- Warning process return for origin -->
            <div v-if="needsReturnProcessing" class="bg-gradient-to-r from-amber-50 to-orange-50 dark:from-amber-900/20 dark:to-orange-900/10 border border-amber-200/50 dark:border-amber-800/50 p-5 rounded-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm ring-1 ring-amber-500/10">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-white/60 dark:bg-gray-800/60 rounded-lg shadow-sm border border-amber-100 dark:border-amber-800 text-amber-600">
                        <RefreshCcw :size="24" class="animate-pulse" />
                    </div>
                    <div>
                        <h4 class="font-bold text-amber-900 dark:text-amber-300 text-lg">Terdapat Barang Retur (Ditolak)</h4>
                        <p class="text-xs text-amber-700/80 dark:text-amber-400/80 mt-1">Penerima menolak sebagian/seluruh barang. Gudang pengirim harus memproses retur agar stok & HPP dikembalikan.</p>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto">
                    <PrimaryButton @click="processReturn" :icon="RefreshCcw" label="Proses Retur" class="!bg-amber-500 !border-amber-500 hover:!bg-amber-600 w-full sm:w-auto justify-center" />
                </div>
            </div>

            <!-- Action to create replacement -->
            <div v-if="canCreateReplacement" class="bg-gradient-to-r from-emerald-50 to-teal-50 dark:from-emerald-900/20 dark:to-teal-900/10 border border-emerald-200/50 dark:border-emerald-800/50 p-5 rounded-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm ring-1 ring-emerald-500/10">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-white/60 dark:bg-gray-800/60 rounded-lg shadow-sm border border-emerald-100 dark:border-emerald-800 text-emerald-600">
                        <Plus :size="24" />
                    </div>
                    <div>
                        <h4 class="font-bold text-emerald-900 dark:text-emerald-300 text-lg">Retur Selesai Diproses</h4>
                        <p class="text-xs text-emerald-700/80 dark:text-emerald-400/80 mt-1">Stok barang retur sudah kembali ke gudang asal. Ingin mengirimkan kembali barang pengganti untuk unit yang ditolak?</p>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto">
                    <PrimaryButton @click="createReplacement" :icon="Plus" label="Buat Mutasi Pengganti" class="!bg-emerald-600 !border-emerald-600 hover:!bg-emerald-700 w-full sm:w-auto justify-center" />
                </div>
            </div>
        </div>

        <!-- TAB SWITCHER -->
        <div class="max-w-7xl mx-auto mb-6">
            <TabSwitcher v-model="currentTab" :options="tabOptions" />
        </div>

        <!-- DETAIL TAB CONTENT -->
        <div v-if="currentTab === 'details'" class="max-w-7xl mx-auto mb-10">
            <CardWrapper class="relative bg-white dark:bg-gray-900 border border-gray-250 dark:border-gray-700/80 rounded-lg overflow-hidden">
                <div v-if="isCompleted" class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 -rotate-12 opacity-[0.03] dark:opacity-[0.02] pointer-events-none select-none flex flex-col items-center justify-center mix-blend-multiply dark:mix-blend-lighten">
                    <Stamp :size="200" class="text-emerald-600" />
                    <span class="text-5xl font-black text-emerald-600 tracking-widest mt-2 font-mono">DITERIMA</span>
                </div>

                <div v-if="isPartiallyReceived" class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 -rotate-12 opacity-[0.03] dark:opacity-[0.02] pointer-events-none select-none flex flex-col items-center justify-center mix-blend-multiply dark:mix-blend-lighten">
                    <Stamp :size="200" class="text-amber-600" />
                    <span class="text-4xl font-black text-amber-600 tracking-widest mt-2 font-mono text-center">SEBAGIAN<br>DITOLAK</span>
                </div>

                <div v-if="isRejected" class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 -rotate-12 opacity-[0.03] dark:opacity-[0.02] pointer-events-none select-none flex flex-col items-center justify-center mix-blend-multiply dark:mix-blend-lighten">
                    <Stamp :size="200" class="text-red-600" />
                    <span class="text-5xl font-black text-red-600 tracking-widest mt-2 font-mono">DITOLAK</span>
                </div>

                <div class="flex flex-col md:flex-row justify-between p-8 md:p-10 border-b border-dashed border-gray-300 dark:border-gray-700 gap-8 bg-gradient-to-b from-gray-50/50 to-transparent dark:from-gray-800/20">
                    <div>
                        <h2 class="text-3xl md:text-4xl font-black text-transparent bg-clip-text bg-gradient-to-r from-gray-900 to-gray-600 dark:from-white dark:to-gray-400 uppercase tracking-widest font-sans">Surat Mutasi Stok</h2>
                        <div class="flex items-center gap-3 mt-3">
                            <span class="px-2.5 py-1 rounded-md bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 text-[10px] font-black uppercase tracking-widest border border-indigo-100 dark:border-indigo-800">Internal Transfer</span>
                            <span v-if="isCancelled" class="px-2.5 py-1 rounded-md bg-rose-50 text-rose-700 text-[10px] font-black uppercase tracking-widest border border-rose-100">Void</span>
                            <span v-if="isPartiallyReceived" class="px-2.5 py-1 rounded-md bg-amber-50 text-amber-700 text-[10px] font-black uppercase tracking-widest border border-amber-100">Sebagian Diterima</span>
                            <span v-if="isRejected" class="px-2.5 py-1 rounded-md bg-red-50 text-red-700 text-[10px] font-black uppercase tracking-widest border border-red-100">Ditolak</span>
                        </div>
                    </div>
                    
                    <div class="bg-white dark:bg-gray-800/80 p-5 rounded-lg border border-gray-100 dark:border-gray-700 min-w-[280px]">
                        <div class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                            <span class="text-gray-400 font-bold uppercase text-[10px] tracking-widest self-center">No. Dokumen</span>
                            <span class="font-black text-indigo-600 dark:text-indigo-400 font-mono text-base text-right">{{ transfer.transfer_number }}</span>
                            
                            <span class="text-gray-400 font-bold uppercase text-[10px] tracking-widest self-center">Tgl. Berangkat</span>
                            <span class="font-bold text-gray-800 dark:text-gray-200 text-right">{{ formatDate(transfer.transfer_date) }}</span>
                            
                            <span class="text-gray-400 font-bold uppercase text-[10px] tracking-widest self-center">Tgl. Diterima</span>
                            <span class="font-bold text-right" :class="transfer.received_date ? 'text-emerald-600 dark:text-emerald-400' : 'text-orange-500 italic'">{{ formatDate(transfer.received_date) }}</span>
                        </div>
                    </div>
                </div>

                <div class="p-8 md:p-10 pb-6 grid grid-cols-1 md:grid-cols-7 gap-6 md:gap-8 items-center relative">
                    <!-- PENGIRIM -->
                    <div class="md:col-span-3 p-6 bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800/40 dark:to-gray-800/80 rounded-lg border border-gray-200/80 dark:border-gray-700 text-center relative overflow-hidden group">
                        <div class="absolute -right-4 -top-4 text-gray-200 dark:text-gray-700/30 rotate-12 transition-transform group-hover:scale-110"><Package :size="80" /></div>
                        <div class="relative z-10">
                            <div class="w-10 h-10 mx-auto bg-white dark:bg-gray-700 rounded-full flex items-center justify-center text-gray-500 mb-3 border border-gray-100 dark:border-gray-600">
                                <MapPin :size="16" />
                            </div>
                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Gudang Asal (Sender)</p>
                            <h4 class="text-lg font-black text-gray-900 dark:text-white uppercase mt-2">{{ transfer.origin_branch?.name || 'Kantor Pusat (HQ)' }}</h4>
                            <p class="text-[11px] font-medium text-gray-500 mt-2 flex items-center justify-center gap-1.5"><User :size="12" class="text-gray-400"/> {{ transfer.creator?.full_name || 'System' }}</p>
                        </div>
                    </div>
                    
                    <!-- PANAH -->
                    <div class="md:col-span-1 flex justify-center text-indigo-300 dark:text-indigo-600/50">
                        <div class="p-3 bg-white dark:bg-gray-800 rounded-full border border-gray-100 dark:border-gray-700 relative">
                            <div class="absolute inset-0 bg-indigo-400/20 rounded-full animate-ping" v-if="isInTransit"></div>
                            <ArrowRightLeft :size="24" class="relative z-10 text-indigo-600 dark:text-indigo-400" />
                        </div>
                    </div>

                    <!-- PENERIMA -->
                    <div class="md:col-span-3 p-6 bg-gradient-to-br from-indigo-50 to-blue-50 dark:from-indigo-900/10 dark:to-blue-900/10 rounded-lg border border-indigo-200/60 dark:border-indigo-800/60 text-center relative overflow-hidden group">
                        <div class="absolute -right-4 -top-4 text-indigo-100 dark:text-indigo-900/20 -rotate-12 transition-transform group-hover:scale-110"><CheckSquare :size="80" /></div>
                        <div class="relative z-10">
                            <div class="w-10 h-10 mx-auto bg-white dark:bg-gray-800 rounded-full flex items-center justify-center text-indigo-500 mb-3 border border-indigo-100 dark:border-indigo-800">
                                <CheckSquare :size="16" />
                            </div>
                            <p class="text-[10px] font-black text-indigo-400 uppercase tracking-widest mb-1">Tujuan (Receiver)</p>
                            <h4 class="text-lg font-black text-indigo-900 dark:text-indigo-400 uppercase mt-2">{{ transfer.destination_branch?.name || 'Kantor Pusat (HQ)' }}</h4>
                            <p class="text-[11px] font-medium text-gray-650/80 mt-2 flex items-center justify-center gap-1.5"><User :size="12" class="text-gray-400"/> {{ transfer.receiver?.full_name || 'Menunggu Konfirmasi...' }}</p>
                        </div>
                    </div>
                </div>

                <div v-if="transfer.notes || transfer.reject_notes" class="px-8 md:px-10 pb-6 flex flex-col gap-3">
                    <div v-if="transfer.notes" class="p-4 rounded bg-indigo-50/50 dark:bg-indigo-900/10 border border-indigo-100 dark:border-indigo-900/30 border-dashed">
                        <p class="text-[10px] font-bold text-indigo-650/70 uppercase tracking-widest mb-1 flex items-center gap-1.5"><FileEdit :size="12"/> Catatan Pengirim</p>
                        <p class="text-sm font-semibold text-gray-800 dark:text-gray-200 leading-relaxed">{{ transfer.notes }}</p>
                    </div>
                    
                    <div v-if="transfer.reject_notes" class="p-4 rounded bg-red-50/50 dark:bg-red-900/10 border border-red-100 dark:border-red-900/30 border-dashed">
                        <p class="text-[10px] font-bold text-red-650/70 uppercase tracking-widest mb-1 flex items-center gap-1.5"><AlertCircle :size="12"/> Alasan Penolakan</p>
                        <p class="text-sm font-semibold text-gray-800 dark:text-gray-200 leading-relaxed">{{ transfer.reject_notes }}</p>
                    </div>
                </div>

                <div class="px-8 md:px-10 pb-10">
                    <h4 class="text-xs font-black text-gray-500 uppercase tracking-widest mb-4 flex items-center gap-2"><Package :size="14"/> Muatan Komoditas</h4>
                    
                    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
                        <table class="w-full text-left text-sm whitespace-nowrap">
                            <thead class="bg-gray-50 dark:bg-gray-900/50 text-[10px] font-black text-gray-500 uppercase tracking-widest border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="py-3 px-4 text-center w-12">#</th>
                                    <th class="py-3 px-4">Nama Barang & Spesifikasi</th>
                                    <th class="py-3 px-4 text-right">HPP Terekam</th>
                                    <th class="py-3 px-4 text-center w-24">Dikirim</th>
                                    <th v-if="!isDraft && !isInTransit && !isCancelled" class="py-3 px-4 text-center w-24">Diterima</th>
                                    <th v-if="!isDraft && !isInTransit && !isCancelled" class="py-3 px-4 text-center w-24">Ditolak</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="(item, idx) in transfer.items" :key="item.item_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                                    <td class="py-3.5 px-4 text-center text-gray-400 font-bold">{{ idx + 1 }}</td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-bold text-gray-900 dark:text-white">{{ item.product?.product_name }}</div>
                                        <div class="text-[10px] text-gray-500 font-mono mt-0.5">{{ item.product?.product_code || '-' }}</div>
                                        <div v-if="item.reject_reason" class="mt-1 inline-flex items-center gap-1 bg-red-50 dark:bg-red-950/20 text-red-700 dark:text-red-400 px-2 py-0.5 rounded text-[10px] font-medium border border-red-100 dark:border-red-900/30">
                                            <AlertCircle :size="10" class="shrink-0 text-red-500" />
                                            <span class="font-bold uppercase tracking-wider text-[8px]">Kendala:</span> {{ item.reject_reason }}
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <span v-if="item.cost_per_unit > 0" class="font-mono text-xs font-semibold text-gray-600 dark:text-gray-400 bg-gray-100 dark:bg-gray-800 px-2 py-1 rounded-md">{{ formatCurrency(item.cost_per_unit) }}</span>
                                        <span v-else class="text-[10px] text-orange-500 font-bold bg-orange-50 dark:bg-orange-900/20 px-2 py-1 rounded-md uppercase tracking-wider">Tertunda</span>
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <div class="inline-flex items-center gap-1.5 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 px-2 py-0.5 rounded border border-gray-200 dark:border-gray-700">
                                            <span class="font-bold text-xs">{{ item.quantity }}</span>
                                        </div>
                                    </td>
                                    <td v-if="!isDraft && !isInTransit && !isCancelled" class="py-3.5 px-4 text-center">
                                        <div class="inline-flex items-center gap-1.5 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 px-2 py-0.5 rounded border border-emerald-200 dark:border-emerald-800" v-if="item.received_quantity !== null">
                                            <span class="font-bold text-xs">{{ item.received_quantity }}</span>
                                        </div>
                                        <span v-else class="text-gray-400">-</span>
                                    </td>
                                    <td v-if="!isDraft && !isInTransit && !isCancelled" class="py-3.5 px-4 text-center">
                                        <div class="inline-flex items-center gap-1.5 bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-400 px-2 py-0.5 rounded border border-red-200 dark:border-red-800" v-if="item.rejected_quantity > 0">
                                            <span class="font-bold text-xs">{{ item.rejected_quantity }}</span>
                                        </div>
                                        <span v-else class="text-gray-400">-</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </CardWrapper>
        </div>

        <!-- HISTORY TAB CONTENT -->
        <div v-if="currentTab === 'history'" class="max-w-7xl mx-auto mb-10">
            <CardWrapper class="p-8 bg-white dark:bg-gray-900 border border-gray-250 dark:border-gray-700/80 rounded-lg">
                <div class="flex items-center gap-2 mb-6">
                    <div class="p-2 bg-indigo-50 dark:bg-indigo-900/30 rounded-lg text-indigo-600 dark:text-indigo-400">
                        <History :size="20" />
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Riwayat & Log Prosesi Dokumen</h3>
                        <p class="text-xs text-gray-500">Jejak rekam aktivitas pengguna (Audit Trail) terhadap dokumen mutasi ini.</p>
                    </div>
                </div>
                <ActivityTimeline :events="timelineEvents" class="!gap-y-4" />
            </CardWrapper>
        </div>

        <!-- Receive Modal -->
        <BottomSheet :show="showReceiveModal" header="Proses Penerimaan Barang" maxWidth="38rem" @close="showReceiveModal = false">
            <form @submit.prevent="submitReceive" class="p-4 flex flex-col gap-4">
                <div class="bg-blue-50 text-blue-800 p-3 rounded-lg text-sm mb-2 border border-blue-100 flex items-start gap-2">
                    <CheckCircle2 :size="18" class="shrink-0 mt-0.5 text-blue-600"/>
                    <div>
                        <strong>Verifikasi Kuantitas</strong><br/>
                        Anda dapat menerima seluruh barang atau menolak sebagian jika ada yang rusak/tidak sesuai.
                    </div>
                </div>

                <div class="border rounded-lg overflow-hidden border-gray-200">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-100 text-gray-600 uppercase text-[10px] font-bold">
                            <tr>
                                <th class="p-2">Produk</th>
                                <th class="p-2 text-center">Dikirim</th>
                                <th class="p-2 text-center w-24">Diterima</th>
                                <th class="p-2 text-center w-24">Ditolak</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <template v-for="(item, idx) in receiveForm.items" :key="item.item_id">
                                <tr>
                                    <td class="p-2 font-medium">{{ item.product_name }}</td>
                                    <td class="p-2 text-center font-bold">{{ item.quantity }}</td>
                                    <td class="p-2">
                                        <TextInput type="number" v-model="item.received_quantity" min="0" :max="item.quantity" @input="updateQty(idx, 'received')" class="w-full text-center" />
                                    </td>
                                    <td class="p-2">
                                        <TextInput type="number" v-model="item.rejected_quantity" min="0" :max="item.quantity" @input="updateQty(idx, 'rejected')" class="w-full text-center text-red-600 font-bold" />
                                    </td>
                                </tr>
                                <tr v-if="item.rejected_quantity > 0" class="bg-red-50/50">
                                    <td colspan="4" class="p-2 pl-4 pb-3">
                                        <TextInput v-model="item.reject_reason" placeholder="Alasan penolakan barang ini..." class="w-full text-sm" />
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="mt-2">
                    <TextareaInput v-model="receiveForm.reject_notes" label="Catatan Tambahan (Opsional)" placeholder="Tambahkan catatan jika ada barang yang ditolak..." :rows="2" />
                </div>

                <div class="mt-4 flex justify-end gap-3 pt-4 border-t border-gray-100">
                    <SecondaryButton label="Batal" @click="showReceiveModal = false" type="button" />
                    <PrimaryButton type="submit" :icon="CheckSquare" label="Simpan Penerimaan" :isLoading="receiveForm.processing" />
                </div>
            </form>
        </BottomSheet>

        <!-- Cancel Modal -->
        <BottomSheet :show="showCancelModal" header="Tarik/Batalkan Mutasi Stok" maxWidth="28rem" @close="showCancelModal = false">
            <form @submit.prevent="executeCancel" class="p-4">
                <div v-if="isInTransit" class="mb-4 p-3 bg-amber-50 border border-amber-200 text-amber-700 text-xs rounded-lg flex items-start gap-2">
                    <AlertTriangle :size="16" class="shrink-0 mt-0.5" /> 
                    <span>Barang sedang dalam perjalanan. Jika dibatalkan, barang akan otomatis ditarik dan dimasukkan kembali ke stok gudang asal pengirim.</span>
                </div>
                <TextareaInput v-model="cancelForm.cancel_reason" label="Alasan Pembatalan *" required placeholder="Cth: Salah input gudang tujuan..." :rows="3" />
                <div class="mt-6 flex justify-end gap-3 border-t border-gray-100 pt-4">
                    <SecondaryButton label="Tutup" @click="showCancelModal = false" type="button" />
                    <PrimaryButton type="submit" :icon="XCircle" label="Konfirmasi Batal" :isLoading="cancelForm.processing" class="!bg-red-600 hover:!bg-red-700 !border-red-600" />
                </div>
            </form>
        </BottomSheet>

        <!-- Return Modal -->
        <BottomSheet :show="showReturnModal" header="Proses Retur Barang" maxWidth="28rem" @close="showReturnModal = false">
            <div class="p-4">
                <div class="mb-4 text-xs text-amber-700 bg-amber-50 border border-amber-200 p-2.5 rounded-lg flex items-start gap-2">
                    <AlertTriangle :size="16" class="shrink-0 mt-0.5" /> 
                    <span>Barang yang ditolak (retur) akan masuk kembali ke stok gudang asal Anda dan HPP akan disesuaikan secara otomatis.</span>
                </div>
                <div class="text-sm text-gray-600 dark:text-gray-400 mb-5 leading-relaxed">
                    Apakah Anda yakin ingin memproses penerimaan retur barang ini?
                </div>
                <div class="mt-6 flex justify-end gap-3 border-t border-gray-100 dark:border-gray-800 pt-4">
                    <SecondaryButton label="Batal" @click="showReturnModal = false" type="button" />
                    <PrimaryButton @click="executeReturn" :icon="RefreshCcw" label="Konfirmasi Retur" class="!bg-amber-500 hover:!bg-amber-600 !border-amber-500" />
                </div>
            </div>
        </BottomSheet>

        <!-- Create Return Modal -->
        <BottomSheet :show="showCreateReturnModal" header="Buat Mutasi Balik" maxWidth="28rem" @close="showCreateReturnModal = false">
            <div class="p-4">
                <div class="mb-4 text-xs text-indigo-700 bg-indigo-50 border border-indigo-200 p-2.5 rounded-lg flex items-start gap-2">
                    <RefreshCcw :size="16" class="shrink-0 mt-0.5" /> 
                    <span>Sistem akan membuat draft mutasi balik ke gudang asal berdasarkan barang yang telah Anda terima di mutasi ini.</span>
                </div>
                <div class="text-sm text-gray-600 dark:text-gray-400 mb-5 leading-relaxed">
                    Apakah Anda yakin ingin membuat dokumen mutasi balik (return transfer)? Anda dapat menyesuaikan item dan jumlahnya nanti di halaman draft.
                </div>
                <div class="mt-6 flex justify-end gap-3 border-t border-gray-100 dark:border-gray-800 pt-4">
                    <SecondaryButton label="Batal" @click="showCreateReturnModal = false" type="button" />
                    <PrimaryButton @click="executeCreateReturn" :icon="RefreshCcw" label="Buat Mutasi Balik" class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600" />
                </div>
            </div>
        </BottomSheet>

    </AuthenticatedLayout>
</template>
