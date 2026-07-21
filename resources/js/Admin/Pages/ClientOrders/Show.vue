<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";
import { usePermissions } from '@/Admin/Composables/usePermissions';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import SOStatusTracker from '@/Components/UI/SOStatusTracker.vue';

import { FileText, User, Calendar, Calculator, ShoppingBag, Ban, Edit, FileSignature, Contact, MapPin, CreditCard, CheckCircle2, AlertCircle, XCircle, Trash2 } from 'lucide-vue-next';

const props = defineProps({
    order: Object
});

const confirm = useConfirm();
const { hasPermission } = usePermissions();

const cancelLog = computed(() => props.order.cancellation_log || props.order.cancellationLog);

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const isCancelled = computed(() => props.order.status === 'rejected');

const cancelForm = useForm({
    cancel_reason: ''
});
const isCancelModalVisible = ref(false);

const openCancelModal = () => {
    cancelForm.reset();
    isCancelModalVisible.value = true;
};

const submitCancel = () => {
    cancelForm.delete(route('admin.client-orders.cancel', props.order.order_id), {
        preserveScroll: true,
        onSuccess: () => {
            isCancelModalVisible.value = false;
        }
    });
};

const showForceDeleteModal = ref(false);

const openForceDeleteModal = () => {
    showForceDeleteModal.value = true;
};

const submitForceDelete = () => {
    router.delete(route('admin.client-orders.forceDelete', props.order.order_id), {
        onSuccess: () => {
            showForceDeleteModal.value = false;
        }
    });
};

const actionMenuItems = computed(() => {
    const items = [];
    if (props.order.status === 'pending') {
        items.push({
            label: 'Ubah Order (Edit)',
            icon: Edit,
            command: () => router.get(route('admin.client-orders.edit', props.order.order_id))
        });
        items.push({
            label: 'Batalkan Order',
            icon: Ban,
            class: 'text-red-600 dark:text-red-400',
            command: openCancelModal
        });
    } else if (isCancelled.value) {
        items.push({
            label: 'Hapus Permanen',
            icon: Trash2,
            command: openForceDeleteModal,
            class: 'text-red-600 dark:text-red-400 font-bold'
        });
    }
    return items;
});
</script>

<template>
    <Head :title="`SO: ${order.order_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Client Order: ${order.order_number}`" subtitle="Dokumen persetujuan booking item pesanan pelanggan.">
            <div class="flex items-center gap-2">
                <ActionMenu v-if="actionMenuItems.length > 0" :items="actionMenuItems" label="Opsi" />
                <BackButton :href="route('admin.client-orders.index')" />
            </div>
        </PageHeader>

        <!-- STEPPER TRACKER: Alur Berkas Client Order (Sangat Premium & ERP Standard) -->
        <SOStatusTracker :status="order.status" class="mb-6" />

        <div v-if="isCancelled" class="mb-6 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 p-4 rounded-lg flex flex-col md:flex-row items-start gap-4">
            <div class="flex items-start gap-3 flex-1">
                <XCircle class="text-red-500 shrink-0 mt-0.5" />
                <div>
                    <h4 class="font-bold text-red-800 dark:text-red-400">Client Order Dibatalkan</h4>
                    <p class="text-xs text-red-700 dark:text-red-300 mt-0.5">Dokumen pemesanan ini telah divoid.</p>
                    
                    <div v-if="cancelLog" class="mt-3 bg-white/60 dark:bg-gray-800/60 p-3.5 rounded-lg border border-red-200 dark:border-red-900/50 text-sm shadow-sm">
                        <div class="grid grid-cols-[110px_1fr] gap-2">
                            <span class="text-red-800/70 dark:text-red-400/70 font-medium">Dibatalkan Oleh:</span>
                            <span class="text-red-900 dark:text-red-300 font-bold">{{ cancelLog.user?.full_name || 'Sistem' }}</span>
                            
                            <span class="text-red-800/70 dark:text-red-400/70 font-medium">Tanggal Batal:</span>
                            <span class="text-red-900 dark:text-red-300 font-mono">{{ formatDate(cancelLog.created_at) }}</span>
                            
                            <span class="text-red-800/70 dark:text-red-400/70 font-medium">Alasan:</span>
                            <span class="text-red-900 dark:text-red-300 italic">"{{ cancelLog.cancel_reason }}"</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">
            
            <CardWrapper class="xl:col-span-2">
                <CardSection title="Kredensial Dokumen" :icon="FileText">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
                        <div class="space-y-3.5">
                            <div class="flex justify-between border-b pb-2 border-gray-100 dark:border-gray-800">
                                <span class="text-gray-400">Nomor Registrasi SO:</span>
                                <span class="font-black font-mono text-gray-900 dark:text-white">{{ order.order_number }}</span>
                            </div>
                            <div class="flex justify-between border-b pb-2 border-gray-100 dark:border-gray-800">
                                <span class="text-gray-400">Tanggal Transaksi:</span>
                                <span class="font-bold text-gray-800 dark:text-gray-200">{{ formatDate(order.order_date) }}</span>
                            </div>
                            <div class="flex justify-between border-b pb-2 border-gray-100 dark:border-gray-800">
                                <span class="text-gray-400">Sales Lapangan:</span>
                                <span class="font-medium text-gray-800 dark:text-gray-200">{{ order.salesperson ? `${order.salesperson.first_name} ${order.salesperson.last_name || ''}`.trim() : 'Input Sistem Default' }}</span>
                            </div>
                        </div>

                        <!-- Profil Detail Pelanggan Premium -->
                        <div class="p-4 bg-blue-50 dark:bg-blue-900/10 rounded-lg border border-blue-200 dark:border-blue-800 flex flex-col gap-2 text-xs leading-snug">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400 flex items-center gap-1.5 mb-1">
                                <Contact :size="12"/> Profil Pelanggan / Klien
                            </span>
                            <span class="font-black text-sm text-gray-900 dark:text-white">{{ order.client?.client_name }}</span>
                            <span class="text-gray-600 dark:text-gray-400 flex items-start gap-1.5">
                                <User class="text-gray-400 shrink-0" :size="14" />
                                <span>{{ order.client?.person_in_charge || 'Tidak ada PIC' }} <span v-if="order.client?.phone_number" class="text-gray-500 font-mono">({{ order.client.phone_number }})</span></span>
                            </span>
                            <span class="text-gray-600 dark:text-gray-400 flex items-start gap-1.5">
                                <MapPin class="text-gray-400 shrink-0" :size="14" />
                                <span>{{ order.client?.address || 'Alamat belum diatur.' }}</span>
                            </span>
                        </div>
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- Card Total Pembayaran & Aksi Checkout -->
            <CardWrapper class="bg-gradient-to-br from-blue-50/50 via-indigo-50/30 to-indigo-50/10 dark:from-gray-900 border border-blue-200 dark:border-gray-800 flex flex-col justify-between p-6">
                <div>
                    <span class="text-[10px] font-bold text-blue-800 dark:text-blue-400 uppercase tracking-widest flex items-center gap-1"><Calculator :size="12"/> Akumulasi Nominal Tagihan</span>
                    <h2 class="text-3xl font-black font-mono text-blue-600 dark:text-blue-400 mt-2">{{ formatCurrency(order.total_amount) }}</h2>
                </div>
                
                <div class="mt-6 pt-4 border-t border-blue-100 dark:border-gray-800">
                    <template v-if="hasPermission('create-invoices')">
                        <Link v-if="order.status === 'approved' || order.status === 'pending'" :href="route('admin.invoices.createFromOrder', order.order_id)">
                            <PrimaryButton :icon="FileSignature" label="Terbitkan Faktur (Invoice)" class="w-full justify-center !bg-blue-600 hover:!bg-blue-700 shadow-md" />
                        </Link>
                    </template>
                    <div v-else-if="order.status === 'invoiced'" class="p-3 bg-blue-100 text-blue-800 text-xs font-bold text-center rounded-lg border border-blue-200 inline-flex items-center justify-center gap-1.5 w-full dark:bg-blue-900/20 dark:text-blue-400 dark:border-blue-800">
                        <CheckCircle2 :size="14" /> Nota Tagihan Telah Terbit
                    </div>
                    <div v-else class="p-3 bg-red-50 text-red-700 text-xs font-bold text-center rounded-lg border border-red-200 dark:bg-red-950/20 dark:text-red-400 dark:border-red-800 w-full">
                        Berkas SO Dibatalkan
                    </div>
                </div>
            </CardWrapper>
        </div>

        <CardWrapper class="mb-6">
            <CardSection title="Daftar Komoditas Pesanan" :icon="ShoppingBag">
                
                <ResponsiveTable :items="order.items">
                    <template #desktop>
                        <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg mt-2">
                            <table class="w-full text-left text-sm text-gray-600 whitespace-nowrap">
                                <thead class="text-[11px] text-gray-500 uppercase bg-gray-50 dark:bg-gray-800 dark:text-gray-300">
                                    <tr>
                                        <th class="p-3 w-12 text-center">#</th>
                                        <th class="p-3">Rincian Komoditas Item</th>
                                        <th class="p-3 text-center w-40">Kuantitas</th>
                                        <th class="p-3 text-right w-44">Harga Katalog</th>
                                        <th class="p-3 text-right w-44 font-bold text-gray-900 dark:text-white">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                    <tr v-for="(item, idx) in order.items" :key="item.item_id" class="hover:bg-gray-50/30 transition-colors">
                                        <td class="p-3 text-center font-bold text-gray-400">{{ idx + 1 }}</td>
                                        <td class="p-3">
                                            <div class="font-bold text-gray-900 dark:text-white">{{ item.product?.product_name }}</div>
                                            <div class="text-[10px] font-mono text-gray-500 mt-0.5">{{ item.product?.product_code || '-' }}</div>
                                        </td>
                                        <td class="p-3 text-center font-black text-gray-800 dark:text-gray-200 bg-gray-50/50 dark:bg-gray-800/10">
                                            {{ item.quantity }} <span class="text-[10px] font-normal uppercase ml-0.5 text-gray-400">{{ item.product?.unit?.name || 'Pcs' }}</span>
                                        </td>
                                        <td class="p-3 text-right font-mono">{{ formatCurrency(item.price_per_unit) }}</td>
                                        <td class="p-3 text-right font-black text-gray-900 dark:text-white font-mono text-base">{{ formatCurrency(item.subtotal) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </template>
                    <template #mobile="{ item, index }">
                        <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/10">
                            <div class="flex justify-between items-start mb-2">
                                <div class="flex flex-col">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase">Item #{{ index + 1 }}</span>
                                    <span class="font-bold text-gray-900 dark:text-white mt-0.5 leading-snug">{{ item.product?.product_name }}</span>
                                    <span class="text-[9px] font-mono text-gray-500 mt-0.5">{{ item.product?.product_code || '-' }}</span>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-xs border-t border-dashed border-gray-200 dark:border-gray-700 pt-2.5">
                                <div>
                                    <span class="text-gray-400 block uppercase text-[9px] font-bold">Qty</span>
                                    <span class="font-black text-gray-800 dark:text-gray-200">{{ item.quantity }} {{ item.product?.unit?.name || 'Pcs' }}</span>
                                </div>
                                <div class="text-right">
                                    <span class="text-gray-400 block uppercase text-[9px] font-bold">Harga Katalog</span>
                                    <span class="font-mono text-gray-800 dark:text-gray-200">{{ formatCurrency(item.price_per_unit) }}</span>
                                </div>
                            </div>
                            <div class="pt-2 border-t border-gray-100 dark:border-gray-800 mt-2 flex justify-between items-center font-bold">
                                <span class="text-[10px] text-gray-500 uppercase">Subtotal</span>
                                <span class="text-sm text-gray-900 dark:text-white font-mono">{{ formatCurrency(item.subtotal) }}</span>
                            </div>
                        </div>
                    </template>
                </ResponsiveTable>

            </CardSection>
        </CardWrapper>

        <CardWrapper>
            <CardSection title="Catatan Memo Tambahan" :icon="FileText">
                <div class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-100 dark:border-gray-800 text-sm text-gray-700 dark:text-gray-300 min-h-[80px] whitespace-pre-wrap leading-relaxed">
                    {{ order.notes || 'Tidak ada instruksi khusus yang dilampirkan.' }}
                </div>
            </CardSection>
        </CardWrapper>

    </AuthenticatedLayout>

    <!-- BottomSheet Pembatalan Order (Responsive Modal di Desktop / Bottom Sheet di Mobile) -->
    <BottomSheet :show="isCancelModalVisible" header="Batalkan Client Order" maxWidth="32rem" @close="isCancelModalVisible = false">
        <div class="p-2 space-y-4">
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Apakah Anda yakin ingin membatalkan pesanan ini? Dokumen akan dikunci menjadi <span class="font-bold text-red-500">Rejected (Void)</span>.
            </p>

            <form @submit.prevent="submitCancel">
                <div class="mb-4">
                    <TextareaInput 
                        v-model="cancelForm.cancel_reason" 
                        label="Alasan Pembatalan *" 
                        placeholder="Contoh: Klien batal beli, stok tidak ada..." 
                        :rows="3"
                        :errorMessage="cancelForm.errors.cancel_reason"
                        required
                    />
                </div>
                
                <div class="flex justify-end gap-3 mt-6">
                    <SecondaryButton type="button" @click="isCancelModalVisible = false" label="Tutup" />
                    <PrimaryButton 
                        type="submit" 
                        label="Konfirmasi Batal" 
                        :icon="Ban"
                        :isLoading="cancelForm.processing"
                        class="!bg-red-600 hover:!bg-red-700 !border-red-600"
                    />
                </div>
            </form>
        </div>
    </BottomSheet>

    <!-- BottomSheet Force Delete Order -->
    <BottomSheet :show="showForceDeleteModal" header="Hapus Permanen Dokumen" maxWidth="32rem" @close="showForceDeleteModal = false">
        <div class="p-2 space-y-4">
            <div class="flex items-start gap-3">
                <div class="p-2 bg-red-50 dark:bg-red-900/20 text-red-600 rounded-lg shrink-0">
                    <Trash2 :size="24" />
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed">
                    Apakah Anda yakin ingin <strong class="text-red-600 dark:text-red-400">MENGHAPUS PERMANEN</strong> Client Order ini? Data transaksi dan log pembatalannya akan dihapus secara fisik dari database. Tindakan ini tidak dapat dibatalkan.
                </p>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <SecondaryButton type="button" @click="showForceDeleteModal = false" label="Batal" />
                <PrimaryButton 
                    type="button" 
                    @click="submitForceDelete" 
                    label="Ya, Hapus Permanen" 
                    :icon="Trash2"
                    class="!bg-red-600 hover:!bg-red-700 !border-red-600"
                />
            </div>
        </div>
    </BottomSheet>
</template>

