<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Check, X, Edit, Trash2, Printer, FileText, Calendar, Building, Info, CheckCircle2, Box, PackageCheck } from 'lucide-vue-next';
import { useConfirm } from 'primevue/useconfirm';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import WorkflowActionCard from '@/Components/UI/WorkflowActionCard.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardHeader from '@/Components/Card/CardHeader.vue';
import CardSection from '@/Components/Card/CardSection.vue';

const props = defineProps({
    grn: Object,
});

const confirm = useConfirm();

const formatDate = (val) => new Date(val).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const getStatusProps = (status) => {
    switch (status) {
        case 'draft': return { variant: 'slate', title: 'DRAFT (BELUM DISETUJUI)', desc: 'Barang telah diterima secara fisik, namun stok belum ditambahkan ke sistem. Periksa kembali dan setujui untuk memperbarui stok.', icon: PackageCheck };
        case 'approved': return { variant: 'emerald', title: 'DITERIMA & DISETUJUI', desc: 'Penerimaan barang telah disetujui. Stok produk sudah diperbarui di sistem.', icon: CheckCircle2 };
        default: return { variant: 'slate', title: status.toUpperCase(), desc: '', icon: FileText };
    }
};

const handleApprove = () => {
    confirm.require({
        message: 'Apakah Anda yakin ingin menyetujui GRN ini? Stok produk akan otomatis bertambah sesuai kuantitas yang diterima.',
        header: 'Konfirmasi Penerimaan',
        icon: 'pi pi-check-circle',
        acceptClass: 'p-button-success',
        accept: () => {
            router.post(route('admin.goods-receipt-notes.approve', props.grn.grn_id), {}, { preserveScroll: true });
        }
    });
};

const handleDelete = () => {
    confirm.require({
        message: 'Apakah Anda yakin ingin menghapus GRN ini? Tindakan ini tidak dapat dibatalkan.',
        header: 'Hapus Penerimaan',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => {
            router.delete(route('admin.goods-receipt-notes.destroy', props.grn.grn_id));
        }
    });
};

const actionMenuItems = [
    {
        label: 'Cetak Dokumen',
        icon: Printer,
        action: () => alert('Fungsi cetak belum tersedia'),
    },
    ...(['draft'].includes(props.grn.status) ? [{
        label: 'Hapus Penerimaan',
        icon: Trash2,
        action: handleDelete,
        danger: true
    }] : [])
];
</script>

<template>
    <Head :title="`GRN: ${grn.grn_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`${grn.grn_number}`" subtitle="Rincian tanda terima barang (GRN) dari supplier.">
            <div class="flex items-center gap-2">
                <Link :href="route('admin.goods-receipt-notes.index')">
                    <SecondaryButton :icon="ArrowLeft" label="Kembali" />
                </Link>
                <ActionMenu :items="actionMenuItems" />
            </div>
        </PageHeader>

        <div class="max-w-7xl mx-auto space-y-6 pb-12">
            
            <!-- Workflow Action Card -->
            <WorkflowActionCard
                :title="getStatusProps(grn.status).title"
                :description="getStatusProps(grn.status).desc"
                :variant="getStatusProps(grn.status).variant"
                :icon="getStatusProps(grn.status).icon"
            >
                <template #actions>
                    <div class="w-full md:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                        <template v-if="grn.status === 'draft'">
                            <PrimaryButton 
                                @click="handleApprove" 
                                :icon="Check" 
                                label="Setujui & Tambah Stok" 
                                class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-sm w-full sm:w-auto justify-center" 
                            />
                        </template>
                    </div>
                </template>
            </WorkflowActionCard>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left Side: Dokumen -->
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden p-8 print:shadow-none print:border-none">
                        <!-- Kop Dokumen -->
                        <div class="flex justify-between items-start border-b border-gray-200 dark:border-gray-800 pb-6 mb-6">
                            <div>
                                <h2 class="text-3xl font-black text-gray-900 dark:text-white uppercase tracking-widest">GOODS RECEIPT NOTE</h2>
                                <p class="text-gray-500 font-mono tracking-wider mt-1">{{ grn.grn_number }}</p>
                            </div>
                            <div class="text-right flex flex-col gap-2">
                                <div>
                                    <p class="text-xs text-gray-500 uppercase tracking-wide">Tanggal Terima</p>
                                    <p class="font-bold text-gray-900 dark:text-white">{{ formatDate(grn.receipt_date) }}</p>
                                </div>
                                <div v-if="grn.reference_number">
                                    <p class="text-xs text-gray-500 uppercase tracking-wide">No. Surat Jalan</p>
                                    <p class="font-bold text-gray-900 dark:text-white font-mono">{{ grn.reference_number }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Info Supplier & PO -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
                            <div class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-100 dark:border-gray-800">
                                <p class="text-xs text-gray-500 font-bold mb-1 uppercase tracking-wider flex items-center gap-1.5"><Building class="w-3.5 h-3.5" /> Diterima Dari:</p>
                                <h3 class="text-lg font-bold text-gray-900 dark:text-white">{{ grn.supplier?.name }}</h3>
                                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1 whitespace-pre-wrap">{{ grn.supplier?.address || 'Alamat tidak tersedia' }}</p>
                            </div>
                            <div class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-100 dark:border-gray-800">
                                <p class="text-xs text-gray-500 font-bold mb-1 uppercase tracking-wider flex items-center gap-1.5"><FileText class="w-3.5 h-3.5" /> Referensi PO:</p>
                                <h3 class="text-lg font-bold text-primary hover:underline">
                                    <Link :href="route('admin.purchase-orders.show', grn.purchase_order_id)">
                                        {{ grn.purchase_order?.po_number }}
                                    </Link>
                                </h3>
                                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">Diterima Oleh: {{ grn.received_by || '-' }}</p>
                            </div>
                        </div>

                        <!-- Tabel Item -->
                        <div class="mb-8 overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="border-y border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                                        <th class="p-3 text-sm font-bold text-gray-700 dark:text-gray-300 w-10 text-center">No.</th>
                                        <th class="p-3 text-sm font-bold text-gray-700 dark:text-gray-300">Produk</th>
                                        <th class="p-3 text-sm font-bold text-gray-700 dark:text-gray-300 text-center">Dipesan/Sisa</th>
                                        <th class="p-3 text-sm font-bold text-emerald-700 dark:text-emerald-500 text-center bg-emerald-50/50 dark:bg-emerald-900/10">Diterima</th>
                                        <th class="p-3 text-sm font-bold text-rose-700 dark:text-rose-500 text-center bg-rose-50/50 dark:bg-rose-900/10">Ditolak/Rusak</th>
                                        <th class="p-3 text-sm font-bold text-gray-700 dark:text-gray-300">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    <tr v-for="(item, index) in grn.items" :key="item.item_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/20">
                                        <td class="p-3 text-sm text-gray-500 text-center align-top">{{ index + 1 }}</td>
                                        <td class="p-3 align-top">
                                            <p class="font-semibold text-gray-900 dark:text-white">{{ item.product?.product_name }}</p>
                                            <p class="text-xs text-gray-500 font-mono mt-0.5">{{ item.product?.product_code }}</p>
                                        </td>
                                        <td class="p-3 text-sm text-center text-gray-700 dark:text-gray-300 align-top font-semibold">{{ Number(item.expected_quantity) }} {{ item.product?.unit?.name }}</td>
                                        <td class="p-3 text-sm text-center text-emerald-700 dark:text-emerald-400 align-top font-bold bg-emerald-50/30 dark:bg-emerald-900/10">
                                            {{ Number(item.received_quantity) }} {{ item.product?.unit?.name }}
                                        </td>
                                        <td class="p-3 text-sm text-center text-rose-700 dark:text-rose-400 align-top font-bold bg-rose-50/30 dark:bg-rose-900/10">
                                            {{ Number(item.rejected_quantity) }} {{ item.product?.unit?.name }}
                                        </td>
                                        <td class="p-3 text-sm text-gray-600 dark:text-gray-400 align-top italic">{{ item.notes || '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Keterangan Tambahan -->
                        <div v-if="grn.notes" class="border-t border-gray-200 dark:border-gray-800 pt-6">
                            <div class="p-3 bg-yellow-50 dark:bg-yellow-900/10 rounded-lg border border-yellow-100 dark:border-yellow-900/20 w-fit">
                                <p class="text-xs font-bold text-yellow-800 dark:text-yellow-600 flex items-center gap-1.5 mb-1"><Info class="w-3.5 h-3.5" /> Catatan Tambahan:</p>
                                <p class="text-sm text-yellow-900 dark:text-yellow-500 whitespace-pre-wrap">{{ grn.notes }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Side: Info Tambahan -->
                <div class="lg:col-span-1 space-y-6">
                    <CardWrapper>
                        <CardHeader title="Informasi Dokumen" icon="Info" />
                        <CardSection>
                            <div class="space-y-4">
                                <div>
                                    <p class="text-xs text-gray-500 mb-0.5">Dibuat Oleh</p>
                                    <p class="font-medium text-sm">{{ grn.creator ? `${grn.creator.first_name} ${grn.creator.last_name || ''}`.trim() : 'Sistem' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 mb-0.5">Dibuat Pada</p>
                                    <p class="font-medium text-sm">{{ new Date(grn.created_at).toLocaleString('id-ID') }}</p>
                                </div>
                                <div v-if="grn.updated_at !== grn.created_at">
                                    <p class="text-xs text-gray-500 mb-0.5">Terakhir Diubah</p>
                                    <p class="font-medium text-sm">{{ new Date(grn.updated_at).toLocaleString('id-ID') }}</p>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
