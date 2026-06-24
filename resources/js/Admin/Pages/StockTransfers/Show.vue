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
import Modal from '@/Components/UI/Modal.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import ActivityTimeline from '@/Components/UI/ActivityTimeline.vue';
import TransferStatusTracker from '@/Components/UI/TransferStatusTracker.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';

import { ArrowRightLeft, Package, Truck, CheckCircle2, XCircle, Stamp, MapPin, User, CheckSquare, FileEdit, AlertTriangle, Trash2, Plus, History, Edit } from 'lucide-vue-next';

const props = defineProps({ transfer: Object });
const confirm = useConfirm();

const isDraft = computed(() => props.transfer.status === 'draft');
const isInTransit = computed(() => props.transfer.status === 'in_transit');
const isCompleted = computed(() => props.transfer.status === 'completed');
const isCancelled = computed(() => props.transfer.status === 'cancelled');

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => dateString ? new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) : '-';

const timelineEvents = computed(() => {
    if (!props.transfer.activities) return [];
    
    return props.transfer.activities.map(activity => {
        let icon = FileEdit;
        let color = 'bg-gray-500';
        
        if (activity.action === 'created') {
            icon = Plus;
            color = 'bg-emerald-500';
        } else if (activity.action === 'updated') {
            icon = FileEdit;
            color = 'bg-blue-500';
        } else if (activity.action === 'deleted') {
            icon = Trash2;
            color = 'bg-red-500';
        }

        // Detect status change in properties array
        if (activity.properties && activity.properties.status) {
             const newStatus = activity.properties.status;
             if (newStatus === 'in_transit') {
                 icon = Truck;
                 color = 'bg-blue-600';
             } else if (newStatus === 'completed') {
                 icon = CheckCircle2;
                 color = 'bg-emerald-600';
             } else if (newStatus === 'cancelled') {
                 icon = XCircle;
                 color = 'bg-rose-600';
             }
        }

        const dateFormatted = new Date(activity.created_at).toLocaleString('id-ID', { 
            day: '2-digit', month: 'short', year: 'numeric', 
            hour: '2-digit', minute: '2-digit' 
        });

        return {
            title: activity.description,
            date: dateFormatted,
            description: `Oleh: ${activity.user?.full_name || 'Sistem'}`,
            icon: icon,
            color: color
        };
    });
});

// --- LOGIKA AKSI MUTASI ---
const sendGoods = () => {
    confirm.require({
        message: 'Keluarkan barang dari gudang Anda? Stok fisik akan langsung terpotong.',
        header: 'Konfirmasi Pengiriman',
        icon: 'pi pi-send',
        acceptClass: 'p-button-primary',
        accept: () => router.post(route('admin.stock-transfers.send', props.transfer.transfer_id))
    });
};

const receiveGoods = () => {
    confirm.require({
        message: 'Konfirmasi bahwa fisik barang telah sampai dan Anda terima dengan baik? Stok akan masuk ke gudang Anda beserta perhitungan HPP-nya.',
        header: 'Terima Barang Masuk',
        icon: 'pi pi-box',
        acceptClass: 'p-button-success',
        accept: () => router.post(route('admin.stock-transfers.receive', props.transfer.transfer_id))
    });
};

// --- LOGIKA PEMBATALAN (CANCEL) ---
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

    // Edit Mutasi (only if draft)
    if (isDraft.value) {
        items.push({
            label: 'Edit Mutasi',
            icon: Edit,
            command: () => router.get(route('admin.stock-transfers.edit', props.transfer.transfer_id))
        });
    }

    // Batalkan Dokumen (if draft or in_transit)
    if (isDraft.value || isInTransit.value) {
        items.push({
            label: isInTransit.value ? 'Tarik Balik (Batal)' : 'Batalkan Dokumen',
            icon: XCircle,
            class: 'text-red-600 dark:text-red-400',
            command: () => {
                showCancelModal.value = true;
            }
        });
    }

    // Hapus Permanen (if cancelled)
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

        <!-- Horizontal Activity Timeline -->
        <TransferStatusTracker :status="transfer.status" class="mb-6" />

        <div class="mb-6 space-y-3">
            <div v-if="isDraft" class="bg-gradient-to-r from-gray-50 to-gray-100 dark:from-gray-800/80 dark:to-gray-900/50 border border-gray-200 dark:border-gray-700/50 p-5 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm ring-1 ring-black/5 dark:ring-white/5">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 text-gray-500">
                        <FileEdit :size="24" />
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-900 dark:text-gray-100 text-lg">Dokumen Draf</h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Barang belum dikeluarkan dari gudang asal. Segera kirim untuk memproses.</p>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto">
                    <PrimaryButton @click="sendGoods" :icon="Truck" label="Kirim & Kurangi Stok" class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-700 w-full sm:w-auto justify-center shadow-md shadow-indigo-600/20" />
                </div>
            </div>

            <div v-if="isInTransit" class="bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/10 border border-blue-200/50 dark:border-blue-800/50 p-5 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm ring-1 ring-blue-500/10">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-white/60 dark:bg-gray-800/60 rounded-xl shadow-sm border border-blue-100 dark:border-blue-800 text-blue-600">
                        <Truck :size="24" class="animate-pulse" />
                    </div>
                    <div>
                        <h4 class="font-bold text-blue-900 dark:text-blue-300 text-lg">Dalam Perjalanan (In Transit)</h4>
                        <p class="text-xs text-blue-700/80 dark:text-blue-400/80 mt-1">Stok gudang asal telah dikurangi. Menunggu konfirmasi penerimaan oleh gudang tujuan.</p>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto">
                    <PrimaryButton @click="receiveGoods" :icon="CheckCircle2" label="Terima di Tujuan" class="!bg-emerald-500 !border-emerald-500 hover:!bg-emerald-600 w-full sm:w-auto justify-center shadow-md shadow-emerald-500/20" />
                </div>
            </div>

            <div v-if="isCancelled" class="bg-gradient-to-r from-red-50 to-rose-50 dark:from-red-950/30 dark:to-rose-900/20 border border-red-200 dark:border-red-800/50 p-5 rounded-2xl flex items-start gap-4 shadow-sm">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-white/60 dark:bg-gray-800/60 rounded-xl shadow-sm border border-red-100 dark:border-red-800 text-red-600 shrink-0">
                        <XCircle :size="24" />
                    </div>
                    <div>
                        <h4 class="font-bold text-red-900 dark:text-red-400 text-lg">Dokumen Dibatalkan (Void)</h4>
                        <p class="text-xs text-red-700/80 dark:text-red-400/80 mt-1">Mutasi dibatalkan. Alasan: <strong class="italic">{{ transfer.cancellation_log?.cancel_reason || '-' }}</strong></p>
                    </div>
                </div>
            </div>
        </div>

        <CardWrapper class="mb-20 relative bg-white dark:bg-gray-900 max-w-5xl mx-auto shadow-2xl shadow-indigo-900/5 ring-1 ring-gray-200 dark:ring-gray-800 rounded-3xl overflow-hidden">
            
            <!-- STAMP EFFECT -->
            <div v-if="isCompleted" class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 -rotate-12 opacity-[0.03] dark:opacity-[0.02] pointer-events-none select-none flex flex-col items-center justify-center mix-blend-multiply dark:mix-blend-lighten">
                <Stamp :size="250" class="text-emerald-600" />
                <span class="text-6xl font-black text-emerald-600 tracking-widest mt-4 font-mono">DITERIMA</span>
            </div>

            <div class="flex flex-col md:flex-row justify-between p-8 md:p-10 border-b border-dashed border-gray-300 dark:border-gray-700 gap-8 bg-gradient-to-b from-gray-50/50 to-transparent dark:from-gray-800/20">
                <div>
                    <h2 class="text-3xl md:text-4xl font-black text-transparent bg-clip-text bg-gradient-to-r from-gray-900 to-gray-600 dark:from-white dark:to-gray-400 uppercase tracking-widest font-sans">Surat Mutasi Stok</h2>
                    <div class="flex items-center gap-3 mt-3">
                        <span class="px-2.5 py-1 rounded-md bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 text-[10px] font-black uppercase tracking-widest border border-indigo-100 dark:border-indigo-800">Internal Transfer</span>
                        <span v-if="isCancelled" class="px-2.5 py-1 rounded-md bg-rose-50 text-rose-700 text-[10px] font-black uppercase tracking-widest border border-rose-100">Void</span>
                    </div>
                </div>
                
                <div class="bg-white dark:bg-gray-800/80 p-5 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm min-w-[280px]">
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
                <div class="md:col-span-3 p-6 bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800/40 dark:to-gray-800/80 rounded-2xl border border-gray-200/80 dark:border-gray-700 text-center shadow-inner relative overflow-hidden group">
                    <div class="absolute -right-4 -top-4 text-gray-200 dark:text-gray-700/30 rotate-12 transition-transform group-hover:scale-110"><Package :size="80" /></div>
                    <div class="relative z-10">
                        <div class="w-10 h-10 mx-auto bg-white dark:bg-gray-700 rounded-full shadow-sm flex items-center justify-center text-gray-500 mb-3 border border-gray-100 dark:border-gray-600">
                            <MapPin :size="16" />
                        </div>
                        <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Gudang Asal (Sender)</p>
                        <h4 class="text-lg font-black text-gray-900 dark:text-white uppercase mt-2">{{ transfer.origin_branch?.name || 'Kantor Pusat (HQ)' }}</h4>
                        <p class="text-[11px] font-medium text-gray-500 mt-2 flex items-center justify-center gap-1.5"><User :size="12" class="text-gray-400"/> {{ transfer.creator?.full_name || 'System' }}</p>
                    </div>
                </div>
                
                <!-- PANAH -->
                <div class="md:col-span-1 flex justify-center text-indigo-300 dark:text-indigo-600/50">
                    <div class="p-3 bg-white dark:bg-gray-800 rounded-full shadow-sm border border-gray-100 dark:border-gray-700 relative">
                        <div class="absolute inset-0 bg-indigo-400/20 rounded-full animate-ping" v-if="isInTransit"></div>
                        <ArrowRightLeft :size="24" class="relative z-10 text-indigo-600 dark:text-indigo-400" />
                    </div>
                </div>

                <!-- PENERIMA -->
                <div class="md:col-span-3 p-6 bg-gradient-to-br from-indigo-50 to-blue-50 dark:from-indigo-900/10 dark:to-blue-900/10 rounded-2xl border border-indigo-200/60 dark:border-indigo-800/60 text-center shadow-inner relative overflow-hidden group">
                    <div class="absolute -right-4 -top-4 text-indigo-100 dark:text-indigo-900/20 -rotate-12 transition-transform group-hover:scale-110"><CheckSquare :size="80" /></div>
                    <div class="relative z-10">
                        <div class="w-10 h-10 mx-auto bg-white dark:bg-gray-800 rounded-full shadow-sm flex items-center justify-center text-indigo-500 mb-3 border border-indigo-100 dark:border-indigo-800">
                            <CheckSquare :size="16" />
                        </div>
                        <p class="text-[10px] font-black text-indigo-400 uppercase tracking-widest mb-1">Tujuan (Receiver)</p>
                        <h4 class="text-lg font-black text-indigo-900 dark:text-indigo-400 uppercase mt-2">{{ transfer.destination_branch?.name || 'Kantor Pusat (HQ)' }}</h4>
                        <p class="text-[11px] font-medium text-indigo-600/80 mt-2 flex items-center justify-center gap-1.5"><User :size="12" class="text-indigo-400"/> {{ transfer.receiver?.full_name || 'Menunggu Konfirmasi...' }}</p>

                    </div>
                </div>
            </div>

            <div v-if="transfer.notes" class="px-8 md:px-10 pb-6">
                <div class="p-4 rounded-xl bg-amber-50/50 dark:bg-amber-900/10 border border-amber-100 dark:border-amber-900/30 border-dashed">
                    <p class="text-[10px] font-bold text-amber-600/70 uppercase tracking-widest mb-1 flex items-center gap-1.5"><FileEdit :size="12"/> Catatan Logistik / Ekspedisi</p>
                    <p class="text-sm font-semibold text-gray-800 dark:text-gray-200 leading-relaxed">{{ transfer.notes }}</p>
                </div>
            </div>

            <div class="px-8 md:px-10 pb-10">
                <h4 class="text-xs font-black text-gray-500 uppercase tracking-widest mb-4 flex items-center gap-2"><Package :size="14"/> Muatan Komoditas</h4>
                
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden shadow-sm">
                    <table class="w-full text-left text-sm whitespace-nowrap">
                        <thead class="bg-gray-50 dark:bg-gray-900/50 text-[10px] font-black text-gray-500 uppercase tracking-widest border-b border-gray-200 dark:border-gray-700">
                            <tr>
                                <th class="py-3 px-4 text-center w-12">#</th>
                                <th class="py-3 px-4">Nama Barang & Spesifikasi</th>
                                <th class="py-3 px-4 text-right">HPP Terekam</th>
                                <th class="py-3 px-4 text-center w-36">Kuantitas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="(item, idx) in transfer.items" :key="item.item_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                                <td class="py-3.5 px-4 text-center text-gray-400 font-bold">{{ idx + 1 }}</td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-gray-900 dark:text-white">{{ item.product?.product_name }}</div>
                                    <div class="text-[10px] text-gray-500 font-mono mt-0.5">{{ item.product?.product_code || '-' }}</div>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <span v-if="item.cost_per_unit > 0" class="font-mono text-xs font-semibold text-gray-600 dark:text-gray-400 bg-gray-100 dark:bg-gray-800 px-2 py-1 rounded-md">{{ formatCurrency(item.cost_per_unit) }}</span>
                                    <span v-else class="text-[10px] text-orange-500 font-bold bg-orange-50 dark:bg-orange-900/20 px-2 py-1 rounded-md uppercase tracking-wider">Tertunda</span>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <div class="inline-flex items-center gap-1.5 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 px-3 py-1.5 rounded-lg border border-indigo-100 dark:border-indigo-800 shadow-sm">
                                        <span class="font-black">{{ item.quantity }}</span>
                                        <span class="text-[10px] font-bold uppercase opacity-70">{{ item.product?.unit?.name || 'Unit' }}</span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </CardWrapper>

        <div v-if="timelineEvents.length > 0" class="mb-20 max-w-5xl mx-auto">
            <CardWrapper class="p-8">
                <div class="flex items-center gap-2 mb-6">
                    <div class="p-2 bg-indigo-50 dark:bg-indigo-900/30 rounded-lg text-indigo-600 dark:text-indigo-400">
                        <History :size="20" />
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Riwayat & Log Prosesi Dokumen</h3>
                        <p class="text-xs text-gray-500">Jejak rekam aktivitas pengguna (Audit Trail) terhadap dokumen mutasi ini.</p>
                    </div>
                </div>
                <ActivityTimeline :events="timelineEvents" />
            </CardWrapper>
        </div>

        <Modal :show="showCancelModal" header="Tarik/Batalkan Mutasi Stok" maxWidth="md" @close="showCancelModal = false">
            <form @submit.prevent="executeCancel" class="p-2">
                <div v-if="isInTransit" class="mb-4 p-3 bg-amber-50 border border-amber-200 text-amber-700 text-xs rounded-xl flex items-start gap-2">
                    <AlertTriangle :size="16" class="shrink-0 mt-0.5" /> 
                    <span>Barang sedang dalam perjalanan. Jika dibatalkan, barang akan otomatis ditarik dan dimasukkan kembali ke stok gudang asal pengirim.</span>
                </div>
                <TextareaInput v-model="cancelForm.cancel_reason" label="Alasan Pembatalan *" required placeholder="Cth: Salah input gudang tujuan..." :rows="3" />
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton label="Tutup" @click="showCancelModal = false" type="button" />
                    <PrimaryButton type="submit" :icon="XCircle" label="Konfirmasi Batal" :isLoading="cancelForm.processing" class="!bg-red-600 hover:!bg-red-700 !border-red-600" />
                </div>
            </form>
        </Modal>

    </AuthenticatedLayout>
</template>