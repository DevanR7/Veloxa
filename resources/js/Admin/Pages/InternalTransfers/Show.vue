<script setup>
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';

import { ArrowRightLeft, Building2, Calendar, FileText, CheckCircle2, XCircle, Printer, Trash2, ArrowRight } from 'lucide-vue-next';

const props = defineProps({
    transfer: Object
});

const confirm = useConfirm();

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const totalKredit = computed(() => {
    return Number(props.transfer.amount) + Number(props.transfer.admin_fee_amount || 0);
});

const forceDestroy = () => {
    confirm.require({
        message: 'Hapus permanen dokumen mutasi yang batal ini dari database?',
        header: 'Hapus Permanen',
        icon: 'pi pi-trash',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.internal-transfers.forceDelete', props.transfer.transfer_id))
    });
};

const cancelTransfer = () => {
    const reason = prompt('Masukkan alasan pembatalan mutasi:');
    if (reason) {
        router.delete(route('admin.internal-transfers.destroy', props.transfer.transfer_id), {
            data: { cancel_reason: reason }
        });
    }
};

const printDocument = () => {
    window.print();
};
const actionMenuItems = computed(() => {
    const items = [];
    if (props.transfer.status === 'completed') {
        items.push({
            label: 'Cetak Dokumen',
            icon: Printer,
            command: printDocument
        });
        items.push({
            label: 'Batalkan (Void)',
            icon: XCircle,
            class: 'text-red-600 dark:text-red-400',
            command: cancelTransfer
        });
    } else if (props.transfer.status === 'cancelled') {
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
    <Head :title="`Mutasi ${transfer.transfer_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Detail Mutasi: ${transfer.transfer_number}`" subtitle="Rincian lengkap transaksi pemindahan dana antar kas/bank.">
            <div class="flex items-center gap-2">
                <ActionMenu v-if="actionMenuItems.length > 0" :items="actionMenuItems" label="Opsi" />
                <BackButton :href="route('admin.internal-transfers.index')" />
            </div>
        </PageHeader>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 pb-20">
            <!-- Left Column: Status & Amounts -->
            <div class="lg:col-span-1 space-y-6">
                <!-- Status Card -->
                <CardWrapper class="p-6 text-center border-t-4" :class="transfer.status === 'completed' ? 'border-t-green-500' : 'border-t-red-500'">
                    <div v-if="transfer.status === 'completed'" class="flex flex-col items-center gap-3">
                        <div class="w-16 h-16 bg-green-100 dark:bg-green-900/30 text-green-600 rounded-full flex items-center justify-center">
                            <CheckCircle2 :size="32" />
                        </div>
                        <div>
                            <h3 class="text-xl font-black text-gray-900 dark:text-white uppercase tracking-wider">BERHASIL</h3>
                            <p class="text-sm text-gray-500">Mutasi kas telah diposting</p>
                        </div>
                    </div>
                    <div v-else class="flex flex-col items-center gap-3">
                        <div class="w-16 h-16 bg-red-100 dark:bg-red-900/30 text-red-600 rounded-full flex items-center justify-center">
                            <XCircle :size="32" />
                        </div>
                        <div>
                            <h3 class="text-xl font-black text-gray-900 dark:text-white uppercase tracking-wider">BATAL (VOID)</h3>
                            <p class="text-sm text-gray-500">Transaksi telah dibatalkan</p>
                        </div>
                    </div>
                </CardWrapper>

                <!-- Financial Summary -->
                <CardWrapper class="p-0 overflow-hidden">
                    <div class="bg-gray-50 dark:bg-gray-800/50 p-4 border-b border-gray-100 dark:border-gray-800">
                        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-widest flex items-center gap-2">Rincian Finansial</h3>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-500">Nominal Mutasi</span>
                            <span class="font-bold text-gray-900 dark:text-white font-mono">{{ formatCurrency(transfer.amount) }}</span>
                        </div>
                        <div v-if="transfer.admin_fee_amount > 0" class="flex justify-between items-center pb-4 border-b border-gray-100 dark:border-gray-800">
                            <span class="text-sm text-gray-500">Biaya Admin Bank</span>
                            <span class="font-bold text-red-600 font-mono">{{ formatCurrency(transfer.admin_fee_amount) }}</span>
                        </div>
                        <div v-else class="pb-4 border-b border-gray-100 dark:border-gray-800"></div>
                        
                        <div class="flex justify-between items-center pt-2">
                            <span class="text-sm font-bold text-gray-700 dark:text-gray-300">Total Keluar</span>
                            <span class="text-xl font-black text-indigo-600 dark:text-indigo-400 font-mono">{{ formatCurrency(totalKredit) }}</span>
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <!-- Right Column: Details & Route -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Routing Graphic (Classic ERP Layout) -->
                <CardWrapper class="p-0 overflow-hidden">
                    <div class="bg-gray-50 dark:bg-gray-800/50 p-4 border-b border-gray-200 dark:border-gray-800">
                        <h3 class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-widest flex items-center gap-2">
                            <ArrowRightLeft :size="16" class="text-indigo-600 dark:text-indigo-400" />
                            Detail Rute Transfer
                        </h3>
                    </div>
                    <div class="p-0">
                        <div class="grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-gray-200 dark:divide-gray-800">
                            
                            <!-- Sumber Rekening (From) -->
                            <div class="p-6 bg-white dark:bg-gray-900">
                                <span class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider block mb-3">Dari Rekening Asal (Kredit)</span>
                                <h4 class="font-black text-gray-900 dark:text-white text-lg mb-1">{{ transfer.from_account?.bank_name || '-' }}</h4>
                                <div class="text-sm text-gray-700 dark:text-gray-300 font-medium">{{ transfer.from_account?.account_name || '-' }}</div>
                                <div class="text-sm text-gray-500 dark:text-gray-400 font-mono mt-1">No. Rek: {{ transfer.from_account?.account_number || '-' }}</div>
                            </div>
                            
                            <!-- Tujuan Rekening (To) -->
                            <div class="p-6 bg-white dark:bg-gray-900">
                                <span class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider block mb-3">Ke Rekening Tujuan (Debit)</span>
                                <h4 class="font-black text-gray-900 dark:text-white text-lg mb-1">{{ transfer.to_account?.bank_name || '-' }}</h4>
                                <div class="text-sm text-gray-700 dark:text-gray-300 font-medium">{{ transfer.to_account?.account_name || '-' }}</div>
                                <div class="text-sm text-gray-500 dark:text-gray-400 font-mono mt-1">No. Rek: {{ transfer.to_account?.account_number || '-' }}</div>
                            </div>
                            
                        </div>
                    </div>
                </CardWrapper>

                <!-- Information Grid -->
                <CardWrapper class="p-0">
                    <div class="grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-gray-100 dark:divide-gray-800">
                        <div class="p-6 flex gap-4">
                            <div class="w-10 h-10 rounded-full bg-blue-50 dark:bg-blue-900/30 flex items-center justify-center shrink-0 text-blue-600">
                                <Calendar :size="20" />
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Tanggal Mutasi</h4>
                                <p class="font-bold text-gray-900 dark:text-white">{{ formatDate(transfer.transfer_date) }}</p>
                            </div>
                        </div>
                        <div class="p-6 flex gap-4">
                            <div class="w-10 h-10 rounded-full bg-purple-50 dark:bg-purple-900/30 flex items-center justify-center shrink-0 text-purple-600">
                                <Building2 :size="20" />
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Kantor / Cabang</h4>
                                <p class="font-bold text-gray-900 dark:text-white">{{ transfer.branch?.name || 'Kantor Pusat (HQ)' }}</p>
                            </div>
                        </div>
                        <div class="p-6 flex gap-4">
                            <div class="w-10 h-10 rounded-full bg-amber-50 dark:bg-amber-900/30 flex items-center justify-center shrink-0 text-amber-600">
                                <FileText :size="20" />
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">No. Referensi</h4>
                                <p class="font-bold text-gray-900 dark:text-white">{{ transfer.reference_number || '-' }}</p>
                            </div>
                        </div>
                        <div class="p-6 flex gap-4">
                            <div class="w-10 h-10 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center shrink-0 text-gray-600">
                                <FileText :size="20" />
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Dibuat Oleh</h4>
                                <p class="font-bold text-gray-900 dark:text-white">{{ transfer.user?.full_name || 'System' }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-6 border-t border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30">
                        <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Catatan / Memo</h4>
                        <p class="text-sm text-gray-700 dark:text-gray-300">{{ transfer.notes || 'Tidak ada catatan.' }}</p>
                    </div>
                </CardWrapper>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
