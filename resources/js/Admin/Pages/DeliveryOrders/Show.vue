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

import { 
    Printer, Edit, Trash2, ArrowLeft, Truck, Send, CheckCircle2, 
    XCircle, Clock, FileEdit, Calendar, User, MapPin, Phone, 
    FileText, Package, AlertTriangle, RotateCcw 
} from 'lucide-vue-next';
import { usePermissions } from '@/Admin/Composables/usePermissions';

const props = defineProps({
    deliveryOrder: Object
});

const { hasPermission } = usePermissions();
const toast = useToast();

const isPrintModalOpen = ref(false);
const isCancelModalOpen = ref(false);
const isStatusModalOpen = ref(false);
const isDeleteModalOpen = ref(false);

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
    </AuthenticatedLayout>
</template>