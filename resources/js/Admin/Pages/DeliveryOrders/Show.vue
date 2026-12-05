<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DangerButton from '@/Components/UI/DangerButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import WorkflowActionCard from '@/Components/UI/WorkflowActionCard.vue';
import DOStatusTracker from '@/Components/UI/DOStatusTracker.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import axios from 'axios';

import { 
    Printer, Edit, Trash2, ArrowLeft, Truck, Send, CheckCircle2, 
    XCircle, Clock, FileEdit, Calendar, User, MapPin, Phone, 
    FileText, Package, AlertTriangle, RotateCcw, Cpu, ExternalLink,
    Copy, Navigation, RotateCw, RefreshCw
} from 'lucide-vue-next';
import { usePermissions } from '@/Admin/Composables/usePermissions';

const props = defineProps({
    deliveryOrder: Object,
    shippingProviders: Array,
});

const { hasPermission } = usePermissions();
const toast = useToast();

const isPrintModalOpen = ref(false);
const isCancelModalOpen = ref(false);
const isStatusModalOpen = ref(false);
const isDeleteModalOpen = ref(false);

// KiriminAja Gateway States
const isPickupModalOpen = ref(false);
const isTrackingModalOpen = ref(false);
const isSubmittingPickup = ref(false);
const isLoadingTracking = ref(false);
const trackingData = ref(null);

const pickupForm = ref({
    courier_code: props.deliveryOrder.courier_code || 'jne',
    courier_service: props.deliveryOrder.courier_service || 'REG',
    weight: 1000,
    shipping_cost: props.deliveryOrder.shipping_cost || 0,
    pickup_time: '',
});

const courierOptions = [
    { label: 'JNE Express', value: 'jne' },
    { label: 'J&T Express', value: 'jnt' },
    { label: 'SiCepat Ekspres', value: 'sicepat' },
    { label: 'Anteraja', value: 'anteraja' },
    { label: 'Ninja Xpress', value: 'ninja' },
    { label: 'ID Express', value: 'idexpress' },
    { label: 'SAP Express', value: 'sap' },
];

const openPickupModal = () => {
    let totalWeight = 0;
    if (props.deliveryOrder.items) {
        props.deliveryOrder.items.forEach(item => {
            const w = item.product?.weight_gram || 250;
            totalWeight += (w * (item.quantity || 1));
        });
    }
    pickupForm.value.weight = Math.max(100, Math.round(totalWeight));
    isPickupModalOpen.value = true;
};

const submitRequestPickup = async () => {
    isSubmittingPickup.value = true;
    try {
        const response = await axios.post(route('admin.delivery-orders.request-pickup', props.deliveryOrder.delivery_order_id), pickupForm.value);
        if (response.data.status === 'success') {
            toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Request pickup KiriminAja berhasil dibuat!', life: 4000 });
            isPickupModalOpen.value = false;
            router.reload({ preserveScroll: true });
        } else {
            toast.add({ severity: 'error', summary: 'Gagal', detail: response.data.message || 'Gagal request pickup', life: 4000 });
        }
    } catch (err) {
        const msg = err.response?.data?.message || err.message || 'Terjadi kesalahan saat memproses booking';
        toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 4000 });
    } finally {
        isSubmittingPickup.value = false;
    }
};

const openTrackingModal = async () => {
    isTrackingModalOpen.value = true;
    isLoadingTracking.value = true;
    try {
        const response = await axios.post(route('admin.delivery-orders.track', props.deliveryOrder.delivery_order_id));
        if (response.data.status === 'success') {
            trackingData.value = response.data.data;
        } else {
            toast.add({ severity: 'warn', summary: 'Info Lacak', detail: response.data.message || 'Status resi belum terupdate', life: 4000 });
        }
    } catch (err) {
        const msg = err.response?.data?.message || err.message || 'Gagal mengambil data tracking';
        toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 4000 });
    } finally {
        isLoadingTracking.value = false;
    }
};

const copyToClipboard = (text) => {
    if (!text) return;
    navigator.clipboard.writeText(text);
    toast.add({ severity: 'info', summary: 'Tersalin', detail: `Nomor resi ${text} disalin ke clipboard`, life: 2000 });
};

const targetStatus = ref('');
const cancelReason = ref('');

const openPrintModal = () => {
    isPrintModalOpen.value = true;
};

const handlePrint = (paperSize) => {
    window.open(route('admin.delivery-orders.print', { id: props.deliveryOrder.delivery_order_id, paper_size: paperSize }), '_blank');
    isPrintModalOpen.value = false;
};

const openStatusModal = (newStatus) => {
    targetStatus.value = newStatus;
    isStatusModalOpen.value = true;
};

const confirmStatusUpdate = () => {
    if (!targetStatus.value) return;
    router.patch(route('admin.delivery-orders.update-status', props.deliveryOrder.delivery_order_id), { status: targetStatus.value }, {
        preserveScroll: true,
        onSuccess: () => {
            isStatusModalOpen.value = false;
            toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Status pengiriman diperbarui', life: 3000 });
        }
    });
};

const submitCancel = () => {
    if (!cancelReason.value) {
        toast.add({ severity: 'warn', summary: 'Peringatan', detail: 'Masukkan alasan pembatalan', life: 3000 });
        return;
    }
    router.patch(route('admin.delivery-orders.update-status', props.deliveryOrder.delivery_order_id), { 
        status: 'cancelled', 
        cancel_reason: cancelReason.value 
    }, {
        preserveScroll: true,
        onSuccess: () => {
            isCancelModalOpen.value = false;
            toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Surat Jalan dibatalkan', life: 3000 });
        }
    });
};

const openDeleteModal = () => {
    isDeleteModalOpen.value = true;
};

const confirmDelete = () => {
    router.delete(route('admin.delivery-orders.destroy', props.deliveryOrder.delivery_order_id), {
        onSuccess: () => {
            isDeleteModalOpen.value = false;
        }
    });
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
};

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const getStatusLabel = (statusKey) => {
    const labels = {
        draft: 'Draft',
        pending: 'Pending (Konfirmasi)',
        shipped: 'Dikirim (Shipped)',
        delivered: 'Terkirim (Selesai)',
        cancelled: 'Dibatalkan'
    };
    return labels[statusKey] || statusKey;
};

const actionMenuItems = computed(() => {
    const items = [];
    if (!['draft', 'cancelled'].includes(props.deliveryOrder.status)) {
        items.push({ label: 'Cetak Surat Jalan', icon: Printer, command: openPrintModal });
    }
    if (props.deliveryOrder.shipping_label_url) {
        items.push({
            label: 'Cetak Label Resi Thermal',
            icon: ExternalLink,
            command: () => window.open(props.deliveryOrder.shipping_label_url, '_blank'),
        });
    }
    if (props.deliveryOrder.tracking_number) {
        items.push({
            label: 'Lacak Pengiriman (Live)',
            icon: Navigation,
            command: openTrackingModal,
        });
    }
    if (!props.deliveryOrder.booking_id && !['delivered', 'cancelled'].includes(props.deliveryOrder.status)) {
        items.push({
            label: 'Request Pickup (KiriminAja)',
            icon: Cpu,
            command: openPickupModal,
        });
    }
    if (props.deliveryOrder.status === 'draft' && hasPermission('edit-delivery-orders')) {
        items.push({
            label: 'Ubah Draft',
            icon: Edit,
            command: () => router.get(route('admin.delivery-orders.edit', props.deliveryOrder.delivery_order_id))
        });
    }
    if (['draft', 'cancelled'].includes(props.deliveryOrder.status) && hasPermission('delete-delivery-orders')) {
        items.push({
            label: 'Hapus Permanen',
            icon: Trash2,
            command: openDeleteModal,
            class: 'text-rose-600 dark:text-rose-400 font-bold'
        });
    }
    if (props.deliveryOrder.status !== 'cancelled' && hasPermission('cancel-delivery-orders')) {
        items.push({
            label: 'Batalkan Surat Jalan',
            icon: XCircle,
            command: () => { cancelReason.value = ''; isCancelModalOpen.value = true; },
            class: 'text-rose-600 dark:text-rose-400'
        });
    }
    return items;
});
</script>

<template>
    <Head :title="`Surat Jalan ${deliveryOrder.delivery_order_number}`" />
    <AuthenticatedLayout>
        <PageHeader :title="`Surat Jalan: ${deliveryOrder.delivery_order_number}`" subtitle="Dokumen pengiriman fisik barang ke lokasi klien.">
            <div class="flex items-center gap-2">
                <ActionMenu v-if="actionMenuItems.length > 0" :items="actionMenuItems" label="Opsi Dokumen" />
                <BackButton :href="route('admin.delivery-orders.index')" />
            </div>
        </PageHeader>

        <div v-if="deliveryOrder.cuts_stock === false" class="mb-6 p-4 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 flex items-start gap-3">
            <AlertTriangle class="text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" :size="20" />
            <div>
                <h4 class="font-bold text-amber-900 dark:text-amber-400 text-sm">Dokumen Susulan (Tanpa Pemotongan Stok)</h4>
                <p class="text-xs text-amber-700 dark:text-amber-500 mt-0.5">Dokumen Surat Jalan ini bersifat administratif dan murni cetak fisik. Proses posting dokumen ini <strong>tidak akan memotong stok inventori fisik</strong> pada sistem.</p>
            </div>
        </div>

        <!-- Status Tracker Diagram (ERP Standard) -->
        <DOStatusTracker :status="deliveryOrder.status" />

        <!-- Workflow Action Card Banner according to design.md Rule 6 -->
        <WorkflowActionCard
            v-if="deliveryOrder.status === 'draft'"
            variant="slate"
            :icon="FileEdit"
            title="Dokumen Surat Jalan Berstatus Draft (Drafting)"
            description="Surat Jalan masih dalam tahap pengonsepan. Klik 'Ajukan Persetujuan' untuk mengirim dokumen ke manajer logistik."
        >
            <template #actions>
                <PrimaryButton 
                    v-if="hasPermission('request-approval-delivery-orders')" 
                    @click="openStatusModal('pending_approval')" 
                    :icon="Send" 
                    label="Ajukan Persetujuan" 
                    class="w-full sm:w-auto justify-center"
                />
            </template>
        </WorkflowActionCard>

        <WorkflowActionCard
            v-if="['pending_approval', 'pending'].includes(deliveryOrder.status)"
            variant="amber"
            :icon="Clock"
            title="Pengajuan Surat Jalan (Menunggu Persetujuan & Posting)"
            description="Dokumen Surat Jalan telah diajukan. Pihak berwenang dapat menyetujui dan memposting dokumen untuk memulai pengiriman barang, atau Anda dapat menarik pengajuan kembali ke draf."
        >
            <template #actions>
                <div class="w-full md:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <PrimaryButton 
                        v-if="hasPermission('approve-delivery-orders')" 
                        @click="openStatusModal('shipped')" 
                        :icon="CheckCircle2" 
                        label="Setujui & Posting (Potong Stok)" 
                        class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-sm w-full sm:w-auto justify-center" 
                    />
                    <SecondaryButton 
                        v-if="hasPermission('cancel-approval-delivery-orders')" 
                        @click="openStatusModal('draft')" 
                        :icon="RotateCcw" 
                        label="Tarik Pengajuan (Kembali ke Draft)" 
                        class="w-full sm:w-auto justify-center" 
                    />
                </div>
            </template>
        </WorkflowActionCard>

        <WorkflowActionCard
            v-if="deliveryOrder.status === 'shipped'"
            variant="sky"
            :icon="Truck"
            title="Surat Jalan Diposting - Barang Dalam Perjalanan (Shipped)"
            description="Dokumen telah diposting dan stok telah dipotong. Supir/Kurir sedang dalam jalur pengiriman ke alamat lokasi tujuan klien."
        >
            <template #actions>
                <PrimaryButton 
                    v-if="hasPermission('process-delivery-orders')" 
                    @click="openStatusModal('delivered')" 
                    :icon="CheckCircle2" 
                    label="Tandai Terkirim (Selesai)" 
                    class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-sm w-full sm:w-auto justify-center" 
                />
            </template>
        </WorkflowActionCard>

        <WorkflowActionCard
            v-if="deliveryOrder.status === 'delivered'"
            variant="emerald"
            :icon="CheckCircle2"
            title="Pengiriman Selesai (Delivered)"
            description="Barang telah berhasil diterima oleh pihak penerima / klien secara lengkap."
        >
            <template #actions>
                <SecondaryButton 
                    @click="openPrintModal" 
                    :icon="Printer" 
                    label="Cetak PDF Surat Jalan" 
                    class="w-full sm:w-auto justify-center" 
                />
            </template>
        </WorkflowActionCard>

        <WorkflowActionCard
            v-if="deliveryOrder.status === 'cancelled'"
            variant="rose"
            :icon="XCircle"
            title="Surat Jalan Dibatalkan (Void)"
            description="Pengiriman barang untuk dokumen ini telah dibatalkan."
        />

        <!-- Detailed Card Wrapper -->
        <CardWrapper class="divide-y divide-slate-100 dark:divide-slate-800">
            <!-- Header Section: Client & Shipment Info -->
            <CardSection title="Informasi Pengiriman & Tujuan" :icon="Truck">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div>
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Tujuan Pengiriman (Client):</p>
                        <h4 class="text-base font-bold text-slate-900 dark:text-white">{{ deliveryOrder.client?.client_name || '-' }}</h4>
                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-1 flex items-start gap-1">
                            <MapPin :size="14" class="shrink-0 mt-0.5 text-slate-400" />
                            <span>{{ deliveryOrder.client?.address || 'Alamat tidak diatur' }}</span>
                        </p>
                        <p v-if="deliveryOrder.client?.phone_number" class="text-xs text-slate-500 mt-1 flex items-center gap-1">
                            <Phone :size="12" /> {{ deliveryOrder.client.phone_number }}
                        </p>
                    </div>

                    <div class="space-y-3 border-t md:border-t-0 md:border-l border-slate-100 dark:border-slate-800 pt-4 md:pt-0 md:pl-6">
                        <div>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">No. Surat Jalan</p>
                            <p class="text-lg font-black text-slate-900 dark:text-white font-mono">{{ deliveryOrder.delivery_order_number }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Tanggal Pengiriman</p>
                            <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">{{ formatDate(deliveryOrder.delivery_date) }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Ref. Faktur Invoice</p>
                            <Link v-if="deliveryOrder.invoice" :href="route('admin.invoices.show', deliveryOrder.invoice_id)" class="text-sm font-mono font-bold text-sky-600 dark:text-sky-400 hover:underline">
                                {{ deliveryOrder.invoice.invoice_number }}
                            </Link>
                            <span v-else class="text-xs text-slate-400 italic">Manual (Tanpa Invoice)</span>
                        </div>
                    </div>

                    <div class="space-y-3 border-t lg:border-t-0 lg:border-l border-slate-100 dark:border-slate-800 pt-4 lg:pt-0 lg:pl-6">
                        <div>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Supir / Pengirim</p>
                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ deliveryOrder.driver_name || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Plat Nomor Kendaraan</p>
                            <p class="text-sm font-semibold font-mono text-slate-800 dark:text-slate-200">{{ deliveryOrder.license_plate || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Dibuat Oleh</p>
                            <p class="text-xs font-medium text-slate-600 dark:text-slate-400">{{ deliveryOrder.creator?.full_name || 'Sistem' }}</p>
                        </div>
                    </div>
                </div>
            </CardSection>

            <!-- Shipping / Courier & Tracking Details -->
            <CardSection title="Informasi Ekspedisi & Logistik" :icon="Truck">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-3 bg-slate-50 dark:bg-slate-800/40 rounded-lg border border-slate-100 dark:border-slate-800">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Metode Pengiriman</p>
                        <div class="mt-1 flex items-center gap-2">
                            <span class="text-sm font-bold text-slate-900 dark:text-white">
                                {{ deliveryOrder.shipping_provider?.provider_name || 'Kurir Internal / Manual' }}
                            </span>
                            <span v-if="deliveryOrder.shipping_provider?.provider_code === 'kiriminaja'" class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">
                                KiriminAja
                            </span>
                        </div>
                    </div>

                    <div class="p-3 bg-slate-50 dark:bg-slate-800/40 rounded-lg border border-slate-100 dark:border-slate-800">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Kurir & Layanan</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">
                            {{ deliveryOrder.courier_code ? `${deliveryOrder.courier_code.toUpperCase()} - ${deliveryOrder.courier_service || 'REG'}` : '-' }}
                        </p>
                    </div>

                    <div class="p-3 bg-slate-50 dark:bg-slate-800/40 rounded-lg border border-slate-100 dark:border-slate-800">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Nomor Resi / AWB</p>
                        <div v-if="deliveryOrder.tracking_number" class="mt-1 flex items-center gap-2">
                            <span class="font-mono font-bold text-sm text-sky-600 dark:text-sky-400 select-all">
                                {{ deliveryOrder.tracking_number }}
                            </span>
                            <button @click="copyToClipboard(deliveryOrder.tracking_number)" type="button" class="p-1 hover:bg-slate-200 dark:hover:bg-slate-700 rounded text-slate-400 hover:text-slate-600 dark:hover:text-slate-200" title="Salin Resi">
                                <Copy :size="14" />
                            </button>
                        </div>
                        <p v-else class="mt-1 text-xs text-slate-400 italic">Belum tersedia</p>
                    </div>

                    <div class="p-3 bg-slate-50 dark:bg-slate-800/40 rounded-lg border border-slate-100 dark:border-slate-800">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Ongkos Kirim</p>
                        <p class="mt-1 text-sm font-bold text-slate-900 dark:text-white">
                            {{ formatCurrency(deliveryOrder.shipping_cost) }}
                        </p>
                    </div>
                </div>

                <!-- Action buttons for Shipping / Tracking / Thermal Label -->
                <div v-if="deliveryOrder.tracking_number || deliveryOrder.shipping_label_url || deliveryOrder.shipping_provider?.provider_code === 'kiriminaja'" class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-3">
                    <button
                        v-if="deliveryOrder.tracking_number"
                        @click="openTrackingModal"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-sky-50 text-sky-700 hover:bg-sky-100 dark:bg-sky-900/30 dark:text-sky-300 dark:hover:bg-sky-900/50 border border-sky-200 dark:border-sky-800 transition-colors"
                    >
                        <Navigation :size="14" />
                        <span>Lacak Resi (Live Tracking)</span>
                    </button>

                    <a
                        v-if="deliveryOrder.shipping_label_url"
                        :href="deliveryOrder.shipping_label_url"
                        target="_blank"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-900/30 dark:text-indigo-300 dark:hover:bg-indigo-900/50 border border-indigo-200 dark:border-indigo-800 transition-colors"
                    >
                        <ExternalLink :size="14" />
                        <span>Cetak Label Pengiriman Thermal</span>
                    </a>

                    <button
                        v-if="!deliveryOrder.booking_id && !['delivered', 'cancelled'].includes(deliveryOrder.status)"
                        @click="openPickupModal"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-900/30 dark:text-emerald-300 dark:hover:bg-emerald-900/50 border border-emerald-200 dark:border-emerald-800 transition-colors"
                    >
                        <Cpu :size="14" />
                        <span>Request Pickup KiriminAja</span>
                    </button>
                </div>
            </CardSection>

            <!-- Items Table Section -->
            <CardSection title="Daftar Barang Yang Dikirim" :icon="Package">
                <div class="overflow-x-auto border border-slate-200 dark:border-slate-700 rounded-lg">
                    <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                        <thead class="text-[11px] text-slate-700 dark:text-slate-200 uppercase bg-slate-100 dark:bg-slate-800">
                            <tr>
                                <th class="p-3 border-b dark:border-slate-700 w-12 text-center">#</th>
                                <th class="p-3 border-b dark:border-slate-700">Kode & Nama Produk</th>
                                <th class="p-3 border-b dark:border-slate-700 text-center w-36">Jumlah (Qty)</th>
                                <th class="p-3 border-b dark:border-slate-700 w-48">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr v-for="(item, idx) in deliveryOrder.items" :key="item.delivery_order_item_id || idx" class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                <td class="p-3 text-center font-bold text-slate-400">{{ idx + 1 }}</td>
                                <td class="p-3">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ item.product?.product_name || '-' }}</div>
                                    <div class="text-[10px] font-mono text-slate-400 mt-0.5">{{ item.product?.product_code || '-' }}</div>
                                </td>
                                <td class="p-3 text-center font-black text-slate-900 dark:text-white bg-slate-50/50 dark:bg-slate-800/20 border-x border-slate-100 dark:border-slate-800">
                                    {{ item.quantity }} <span class="text-[10px] font-normal uppercase ml-1 text-slate-400">{{ item.unit_name }}</span>
                                </td>
                                <td class="p-3 text-xs text-slate-500 italic">{{ item.remarks || '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardSection>

            <!-- Notes Section if any -->
            <CardSection v-if="deliveryOrder.notes" title="Catatan Dokumen" :icon="FileText">
                <p class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed bg-slate-50 dark:bg-slate-800/50 p-3 rounded-lg border border-slate-100 dark:border-slate-800">
                    {{ deliveryOrder.notes }}
                </p>
            </CardSection>
        </CardWrapper>

        <!-- Print Dialog Modal -->
        <BottomSheet :show="isPrintModalOpen" header="Cetak Surat Jalan" maxWidth="24rem" @close="isPrintModalOpen = false">
            <div class="space-y-3">
                <p class="text-xs text-slate-500">Pilih ukuran media kertas untuk pencetakan dokumen PDF:</p>
                
                <button @click="handlePrint('A4')" class="w-full p-3 rounded-lg border border-slate-200 dark:border-slate-700 hover:border-slate-900 dark:hover:border-slate-400 flex items-center justify-between text-left transition-colors">
                    <div>
                        <div class="font-bold text-sm text-slate-900 dark:text-white">Ukuran Kertas A4</div>
                        <div class="text-[11px] text-slate-400">Standard Printer Deskjet / Laser</div>
                    </div>
                    <Printer :size="18" class="text-slate-400" />
                </button>

                <button @click="handlePrint('Faktur_Full')" class="w-full p-3 rounded-lg border border-slate-200 dark:border-slate-700 hover:border-slate-900 dark:hover:border-slate-400 flex items-center justify-between text-left transition-colors">
                    <div>
                        <div class="font-bold text-sm text-slate-900 dark:text-white">Kertas Faktur 9.5 x 11 in</div>
                        <div class="text-[11px] text-slate-400">Dot Matrix Continuous Form Full</div>
                    </div>
                    <Printer :size="18" class="text-slate-400" />
                </button>

                <button @click="handlePrint('Faktur_Half')" class="w-full p-3 rounded-lg border border-slate-200 dark:border-slate-700 hover:border-slate-900 dark:hover:border-slate-400 flex items-center justify-between text-left transition-colors">
                    <div>
                        <div class="font-bold text-sm text-slate-900 dark:text-white">Kertas Faktur 9.5 x 5.5 in</div>
                        <div class="text-[11px] text-slate-400">Dot Matrix Continuous Form Half</div>
                    </div>
                    <Printer :size="18" class="text-slate-400" />
                </button>
            </div>
        </BottomSheet>

        <!-- Status Change Modal -->
        <BottomSheet :show="isStatusModalOpen" :header="targetStatus === 'draft' ? 'Tarik Pengajuan Surat Jalan' : 'Konfirmasi Status Pengiriman'" maxWidth="28rem" @close="isStatusModalOpen = false">
            <div class="space-y-3 py-1">
                <div class="flex items-start gap-3">
                    <div class="p-2.5 bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 rounded-lg shrink-0 border border-sky-100 dark:border-sky-900">
                        <Truck v-if="targetStatus === 'shipped'" :size="24" />
                        <CheckCircle2 v-else-if="targetStatus === 'delivered'" :size="24" />
                        <RotateCcw v-else-if="targetStatus === 'draft'" :size="24" />
                        <Send v-else :size="24" />
                    </div>
                    <div>
                        <h4 class="font-bold text-sm text-slate-900 dark:text-white">
                            {{ targetStatus === 'draft' ? 'Kembalikan Dokumen ke Draf' : 'Ubah Status Pengiriman' }}
                        </h4>
                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-1 leading-relaxed">
                            <template v-if="targetStatus === 'draft'">
                                Apakah Anda yakin ingin menarik pengajuan Surat Jalan <strong>{{ deliveryOrder.delivery_order_number }}</strong> kembali ke status <span class="font-bold text-slate-900 dark:text-white uppercase">Draft</span> agar dapat diedit ulang?
                            </template>
                            <template v-else>
                                Apakah Anda yakin ingin mengubah status Surat Jalan <strong>{{ deliveryOrder.delivery_order_number }}</strong> menjadi <span class="font-bold text-slate-900 dark:text-white uppercase">{{ getStatusLabel(targetStatus) }}</span>?
                            </template>
                        </p>
                    </div>
                </div>
            </div>
            <template #footer>
                <div class="flex justify-end gap-2 w-full">
                    <SecondaryButton label="Batal" @click="isStatusModalOpen = false" />
                    <PrimaryButton :label="targetStatus === 'draft' ? 'Konfirmasi Tarik Pengajuan' : 'Konfirmasi Status'" @click="confirmStatusUpdate" :icon="CheckCircle2" />
                </div>
            </template>
        </BottomSheet>

        <!-- Cancel Confirmation BottomSheet Modal -->
        <BottomSheet :show="isCancelModalOpen" header="Batalkan Surat Jalan" maxWidth="28rem" @close="isCancelModalOpen = false">
            <div class="space-y-4">
                <div class="flex items-start gap-3 text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/30 p-3 rounded-lg border border-rose-100 dark:border-rose-900/50">
                    <AlertTriangle class="w-6 h-6 shrink-0 mt-0.5" />
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Tindakan ini akan membatalkan pengiriman dokumen. Nomor Surat Jalan yang dibatalkan dapat digunakan kembali (*gapless numbering*).
                    </p>
                </div>
                <TextareaInput 
                    v-model="cancelReason" 
                    label="Alasan Pembatalan *" 
                    placeholder="Contoh: Klien minta tunda / salah buat..."
                    :rows="3"
                    required
                />
            </div>
            <template #footer>
                <div class="flex justify-end gap-2 w-full">
                    <SecondaryButton label="Kembali" @click="isCancelModalOpen = false" />
                    <DangerButton label="Konfirmasi Batal" @click="submitCancel" :icon="XCircle" />
                </div>
            </template>
        </BottomSheet>

        <!-- Delete Confirmation BottomSheet Modal -->
        <BottomSheet :show="isDeleteModalOpen" header="Hapus Permanen Surat Jalan" maxWidth="28rem" @close="isDeleteModalOpen = false">
            <div class="space-y-3 py-1">
                <div class="flex items-start gap-3 text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/30 p-3 rounded-lg border border-rose-100 dark:border-rose-900/50">
                    <AlertTriangle class="w-6 h-6 shrink-0 mt-0.5" />
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Apakah Anda yakin ingin MENGHAPUS PERMANEN Surat Jalan <strong>{{ deliveryOrder.delivery_order_number }}</strong>? Dokumen dan data nomor urut akan dihapus dari sistem.
                    </p>
                </div>
            </div>
            <template #footer>
                <div class="flex justify-end gap-2 w-full">
                    <SecondaryButton label="Kembali" @click="isDeleteModalOpen = false" />
                    <DangerButton label="Hapus Permanen" @click="confirmDelete" :icon="Trash2" />
                </div>
            </template>
        </BottomSheet>

        <!-- KiriminAja Request Pickup Modal -->
        <BottomSheet :show="isPickupModalOpen" header="Request Pickup Ekspedisi (KiriminAja)" maxWidth="32rem" @close="isPickupModalOpen = false">
            <form @submit.prevent="submitRequestPickup" class="space-y-4 py-1">
                <div class="p-3 bg-indigo-50 dark:bg-indigo-950/40 rounded-lg border border-indigo-100 dark:border-indigo-900/60 text-xs text-indigo-900 dark:text-indigo-300 flex items-start gap-2">
                    <Cpu :size="16" class="shrink-0 mt-0.5 text-indigo-600 dark:text-indigo-400" />
                    <p>Sistem akan mengirim instruksi pickup ke kurir terpilih via gateway KiriminAja. Pastikan paket siap dijemput di lokasi gudang / cabang pengirim.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <SelectInput
                        v-model="pickupForm.courier_code"
                        label="Pilih Ekspedisi *"
                        :options="courierOptions"
                        optionLabel="label"
                        optionValue="value"
                        required
                    />
                    <TextInput
                        v-model="pickupForm.courier_service"
                        label="Kode Layanan *"
                        placeholder="Contoh: REG, OKE, EZ"
                        required
                    />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <TextInput
                        v-model.number="pickupForm.weight"
                        type="number"
                        label="Estimasi Berat Total (gram) *"
                        min="50"
                        step="50"
                        required
                    />
                    <TextInput
                        v-model.number="pickupForm.shipping_cost"
                        type="number"
                        label="Ongkos Kirim (Rp)"
                        min="0"
                    />
                </div>

                <div>
                    <TextInput
                        v-model="pickupForm.pickup_time"
                        type="datetime-local"
                        label="Jadwal Waktu Pickup (Opsional)"
                    />
                    <p class="text-[11px] text-slate-400 mt-1">Kosongkan jika ingin dijadwalkan pickup secepatnya oleh kurir.</p>
                </div>
            </form>
            <template #footer>
                <div class="flex justify-end gap-2 w-full">
                    <SecondaryButton label="Batal" @click="isPickupModalOpen = false" />
                    <PrimaryButton
                        :label="isSubmittingPickup ? 'Memproses Booking...' : 'Kirim Request Pickup'"
                        :disabled="isSubmittingPickup"
                        @click="submitRequestPickup"
                        :icon="Cpu"
                    />
                </div>
            </template>
        </BottomSheet>

        <!-- Live Tracking Modal -->
        <BottomSheet :show="isTrackingModalOpen" header="Lacak Pengiriman (Live Tracking)" maxWidth="34rem" @close="isTrackingModalOpen = false">
            <div class="space-y-4 py-1">
                <!-- Loading State -->
                <div v-if="isLoadingTracking" class="py-12 flex flex-col items-center justify-center text-slate-400">
                    <RotateCw :size="32" class="animate-spin text-sky-500 mb-3" />
                    <p class="text-sm font-medium">Menghubungi server ekspedisi...</p>
                    <p class="text-xs text-slate-400 mt-1">Mengambil status posisi terkini nomor resi</p>
                </div>

                <!-- Tracking Content -->
                <div v-else-if="trackingData" class="space-y-4">
                    <!-- Status Header Card -->
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Status Terkini</span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-sky-100 text-sky-700 dark:bg-sky-900/50 dark:text-sky-300">
                                {{ trackingData.status || 'IN TRANSIT' }}
                            </span>
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-3 text-xs">
                            <div>
                                <span class="text-slate-400 block">Kurir:</span>
                                <span class="font-bold text-slate-900 dark:text-white uppercase">{{ trackingData.courier || deliveryOrder.courier_code || '-' }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Nomor Resi:</span>
                                <span class="font-mono font-bold text-slate-900 dark:text-white">{{ trackingData.tracking_number || deliveryOrder.tracking_number }}</span>
                            </div>
                            <div v-if="trackingData.pod_receiver">
                                <span class="text-slate-400 block">Penerima:</span>
                                <span class="font-bold text-slate-900 dark:text-white">{{ trackingData.pod_receiver }}</span>
                            </div>
                            <div v-if="trackingData.pod_date">
                                <span class="text-slate-400 block">Waktu Diterima:</span>
                                <span class="text-slate-700 dark:text-slate-300">{{ trackingData.pod_date }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Timeline History -->
                    <div>
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Histori Perjalanan Paket</h5>
                        <div v-if="trackingData.history && trackingData.history.length > 0" class="relative pl-6 space-y-4 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200 dark:before:bg-slate-700">
                            <div v-for="(item, idx) in trackingData.history" :key="idx" class="relative">
                                <div class="absolute -left-6 mt-1 w-4 h-4 rounded-full border-2 border-white dark:border-slate-900" :class="idx === 0 ? 'bg-sky-500 ring-4 ring-sky-100 dark:ring-sky-900/40' : 'bg-slate-300 dark:bg-slate-600'"></div>
                                <div class="text-xs">
                                    <div class="flex items-center gap-2 text-slate-400 text-[11px]">
                                        <Clock :size="12" />
                                        <span>{{ item.date || item.created_at || item.datetime || '-' }}</span>
                                        <span v-if="item.location || item.city" class="text-slate-500 font-semibold">&bull; {{ item.location || item.city }}</span>
                                    </div>
                                    <p class="mt-0.5 font-medium text-slate-800 dark:text-slate-200 leading-snug">
                                        {{ item.desc || item.description || item.note || '-' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div v-else class="text-center py-6 text-slate-400 text-xs italic">
                            Belum ada riwayat manifes/checkpoint perjalanan dari pihak ekspedisi.
                        </div>
                    </div>
                </div>

                <!-- Empty or Error State -->
                <div v-else class="py-8 text-center text-slate-400">
                    <AlertTriangle :size="32" class="mx-auto text-amber-500 mb-2" />
                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">Data tracking belum tersedia</p>
                    <p class="text-xs text-slate-400 mt-1">Resi mungkin baru diterbitkan dan belum tercatat di sistem manifes kurir.</p>
                </div>
            </div>
            <template #footer>
                <div class="flex justify-between items-center w-full">
                    <button
                        @click="openTrackingModal"
                        type="button"
                        :disabled="isLoadingTracking"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white"
                    >
                        <RefreshCw :size="14" :class="{ 'animate-spin': isLoadingTracking }" />
                        <span>Refresh</span>
                    </button>
                    <SecondaryButton label="Tutup" @click="isTrackingModalOpen = false" />
                </div>
            </template>
        </BottomSheet>
    </AuthenticatedLayout>
</template>