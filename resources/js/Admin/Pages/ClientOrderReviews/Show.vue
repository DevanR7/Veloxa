<script setup>
import { ref } from 'vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import { FileText, ShoppingBag, Store, CheckCircle, XCircle, Calculator, PackageCheck, FileEdit } from 'lucide-vue-next';

const props = defineProps({
    order: Object
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const isApproveModalOpen = ref(false);
const isRejectModalOpen = ref(false);

const approveForm = useForm({});
const rejectForm = useForm({
    rejection_notes: ''
});

const executeApprove = () => {
    approveForm.post(route('admin.client-order-reviews.approve', props.order.order_id), {
        onSuccess: () => {
            isApproveModalOpen.value = false;
        }
    });
};

const executeReject = () => {
    if (!rejectForm.rejection_notes) return alert("Alasan penolakan wajib diisi.");
    
    rejectForm.post(route('admin.client-order-reviews.reject', props.order.order_id), {
        onSuccess: () => {
            isRejectModalOpen.value = false;
        }
    });
};
</script>

<template>
    <Head :title="`Tinjauan SO: ${order.order_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Tinjauan Pesanan: ${order.order_number}`" subtitle="Periksa detail permintaan klien dan pastikan ketersediaan stok fisik.">
            <BackButton :href="route('admin.client-order-reviews.index')" />
        </PageHeader>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 pb-20">
            
            <!-- INFORMASI DOKUMEN & KLIEN -->
            <CardWrapper class="xl:col-span-2 h-fit">
                <CardSection title="Informasi Pesanan" :icon="FileText">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
                        <div class="space-y-3.5">
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <span class="text-gray-500">Nomor Registrasi SO:</span>
                                <span class="font-black font-mono text-gray-900 dark:text-white">{{ order.order_number }}</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <span class="text-gray-500">Tanggal Masuk:</span>
                                <span class="font-bold text-gray-800 dark:text-gray-200">{{ formatDate(order.order_date) }}</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <span class="text-gray-500">Status Saat Ini:</span>
                                <span class="font-bold uppercase" :class="order.status === 'pending_review' ? 'text-amber-600' : (order.status === 'invoiced' ? 'text-blue-600' : 'text-red-600')">
                                    {{ order.status === 'pending_review' ? 'Menunggu Tinjauan' : order.status }}
                                </span>
                            </div>
                        </div>

                        <div class="p-4 bg-gray-50 dark:bg-gray-800/40 rounded-lg border border-gray-100 dark:border-gray-700 flex flex-col gap-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 flex items-center gap-1"><Store :size="12"/> Pemesan (Klien)</span>
                            <span class="font-black text-base text-gray-900 dark:text-white">{{ order.client?.client_name }}</span>
                            <span class="text-xs text-gray-500 leading-relaxed">{{ order.client?.address || 'Alamat fisik pelanggan belum diatur.' }}</span>
                        </div>
                    </div>
                </CardSection>

                <CardSection v-if="order.notes" title="Catatan & Instruksi Klien" :icon="FileText" class="border-t border-gray-100 dark:border-gray-800">
                    <div class="p-4 bg-amber-50 dark:bg-amber-900/10 rounded-lg border border-amber-100 dark:border-amber-800/50 text-sm text-gray-700 dark:text-gray-300 min-h-[80px] whitespace-pre-wrap">
                        {{ order.notes }}
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- KOTAK AKSI & TOTAL -->
            <div class="space-y-6">
                <CardWrapper class="bg-gradient-to-br from-blue-50 to-indigo-50 dark:from-gray-900 border border-blue-200 dark:border-gray-800">
                    <div class="p-6">
                        <span class="text-[10px] font-bold text-blue-800 dark:text-blue-400 uppercase tracking-widest flex items-center gap-1 mb-2"><Calculator :size="12"/> Akumulasi Tagihan</span>
                        <h2 class="text-4xl font-black font-mono text-blue-600 dark:text-blue-400">{{ formatCurrency(order.total_amount) }}</h2>
                    </div>
                </CardWrapper>

                <CardWrapper v-if="order.status === 'pending_review'" class="border-t-4 border-t-indigo-500 shadow-lg">
                    <CardSection title="Keputusan Admin" :icon="PackageCheck">
                        <div class="flex flex-col gap-3">
                            <PrimaryButton @click="isApproveModalOpen = true" :icon="CheckCircle" label="Setujui & Proses Invoice" class="w-full justify-center !bg-green-600 hover:!bg-green-700 !border-green-600 py-3 text-sm shadow-md" />
                            <SecondaryButton @click="isRejectModalOpen = true" :icon="XCircle" label="Tolak Pesanan Ini" class="w-full justify-center !text-red-600 !border-red-200 hover:!bg-red-50 py-3 text-sm" />
                        </div>
                    </CardSection>
                </CardWrapper>
                
                <CardWrapper v-else-if="order.status === 'invoiced'">
                    <div class="p-6 bg-blue-50 dark:bg-blue-900/10 border border-blue-200 dark:border-blue-800 rounded-lg flex flex-col items-center justify-center text-center">
                        <CheckCircle :size="32" class="text-blue-500 mb-2" />
                        <h4 class="font-bold text-blue-800 dark:text-blue-300">Telah Disetujui</h4>
                        <p class="text-xs text-blue-600 dark:text-blue-400 mt-1 mb-4">Pesanan ini telah diteruskan menjadi Invoice.</p>
                        <Link v-if="order.invoice_id" :href="route('admin.invoices.show', order.invoice_id)">
                            <PrimaryButton label="Buka Dokumen Invoice" />
                        </Link>
                    </div>
                </CardWrapper>
            </div>

            <!-- DAFTAR ITEM BARANG -->
            <CardWrapper class="xl:col-span-3">
                <CardSection title="Rincian Komoditas yang Dipesan" :icon="ShoppingBag">
                    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg mt-2">
                        <table class="w-full text-left text-sm text-gray-600 whitespace-nowrap">
                            <thead class="text-[11px] text-gray-500 uppercase bg-gray-50 dark:bg-gray-800 dark:text-gray-300">
                                <tr>
                                    <th class="p-3 w-12 text-center">#</th>
                                    <th class="p-3">Rincian Komoditas Item</th>
                                    <th class="p-3 text-center w-40">Kuantitas</th>
                                    <th class="p-3 text-right w-44">Harga Satuan</th>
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
                </CardSection>
            </CardWrapper>

            <!-- Change Requests History Section -->
            <CardWrapper v-if="order?.change_requests?.length" class="mb-6">
                <CardSection :title="`Riwayat Permintaan Perubahan (${order.change_requests.length})`" :icon="FileEdit">
                    <div class="space-y-4 mt-2">
                        <div 
                            v-for="req in order.change_requests" 
                            :key="req.request_id"
                            class="p-4 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/40"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-sm text-gray-900 dark:text-white">
                                        REQ-{{ String(req.request_id).padStart(4, '0') }}
                                    </span>
                                    <span 
                                        class="px-2 py-0.5 rounded text-xs font-semibold"
                                        :class="req.request_type === 'cancel' ? 'bg-red-100 text-red-700 dark:bg-red-950/50 dark:text-red-300' : 'bg-blue-100 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300'"
                                    >
                                        {{ req.request_type === 'cancel' ? 'Pembatalan Total' : 'Perubahan Item' }}
                                    </span>
                                </div>
                                <span 
                                    class="px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wide"
                                    :class="{
                                        'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300': req.status === 'pending',
                                        'bg-green-100 text-green-800 dark:bg-green-950/50 dark:text-green-300': req.status === 'approved',
                                        'bg-red-100 text-red-800 dark:bg-red-950/50 dark:text-red-300': req.status === 'rejected'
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
                                <p class="italic text-gray-600 dark:text-gray-400 bg-white dark:bg-gray-900 p-2 rounded border border-gray-200 dark:border-gray-700">
                                    "{{ req.client_notes }}"
                                </p>
                            </div>

                            <div v-if="req.admin_notes" class="text-xs mb-3">
                                <span class="font-semibold text-red-600 dark:text-red-400 block mb-0.5">Catatan Admin:</span>
                                <p class="text-red-700 dark:text-red-300 bg-red-50 dark:bg-red-950/40 p-2 rounded border border-red-200 dark:border-red-900/50">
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
                                                        'bg-red-100 text-red-700': item.action === 'remove',
                                                        'bg-amber-100 text-amber-700': item.action === 'update_qty'
                                                    }"
                                                >
                                                    {{ item.action === 'add' ? 'Tambah' : (item.action === 'remove' ? 'Hapus' : 'Ubah Qty') }}
                                                </span>
                                            </td>
                                            <td class="py-2 px-3 text-center text-gray-500">
                                                {{ item.original_quantity || '-' }}
                                            </td>
                                            <td class="py-2 px-3 text-center font-bold text-gray-900 dark:text-white">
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

    <!-- BOTTOM SHEET APPROVE -->
    <BottomSheet :show="isApproveModalOpen" header="Konfirmasi Persetujuan Pesanan" maxWidth="32rem" @close="isApproveModalOpen = false">
        <div class="p-2 space-y-4">
            <div class="flex items-start gap-3">
                <div class="p-2 bg-green-50 dark:bg-green-900/20 text-green-600 rounded-lg shrink-0">
                    <CheckCircle :size="24" />
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed">
                    Menyetujui pesanan ini akan otomatis memotong stok gudang, menerbitkan tagihan (<strong class="text-gray-900 dark:text-white">Invoice</strong>), dan mencatat jurnal penjualan. Anda yakin ingin melanjutkan?
                </p>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <SecondaryButton label="Batal" @click="isApproveModalOpen = false" />
                <PrimaryButton label="Setujui & Terbitkan Invoice" :icon="CheckCircle" @click="executeApprove" :isLoading="approveForm.processing" class="!bg-green-600 hover:!bg-green-700 !border-green-600" />
            </div>
        </div>
    </BottomSheet>

    <!-- BOTTOM SHEET REJECT -->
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
                    <PrimaryButton type="submit" label="Konfirmasi Tolak" :icon="XCircle" :isLoading="rejectForm.processing" class="!bg-red-600 hover:!bg-red-700 !border-red-600" />
                </div>
            </form>
        </div>
    </BottomSheet>

    </AuthenticatedLayout>
</template>

