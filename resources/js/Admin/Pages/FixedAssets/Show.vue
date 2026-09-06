<script setup>
import { computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";

// Layout & UI Components
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import Divider from 'primevue/divider';

import { 
    Building2, Calendar, Calculator, BookOpen, User, 
    ArrowDownRight, ShieldCheck, FileText, FileEdit, Trash2, Clock
} from 'lucide-vue-next';

const props = defineProps({
    fixedAsset: Object
});

const confirm = useConfirm();

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

// Hitung total akumulasi penyusutan yang sudah terjadi
const totalDepreciation = computed(() => {
    return Math.max(0, props.fixedAsset.purchase_cost - props.fixedAsset.current_book_value);
});

const deleteAsset = () => {
    confirm.require({
        message: `Hapus aset "${props.fixedAsset.asset_name}"? Jurnal pembelian aset ini akan dibalikkan (Reversal) otomatis.`,
        header: 'Konfirmasi Penghapusan',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.fixed-assets.destroy', props.fixedAsset.asset_id))
    });
};

const actionMenuItems = computed(() => {
    const items = [];
    
    // Hanya bisa diedit / dihapus jika belum memiliki riwayat penyusutan berjalan
    if (props.fixedAsset.depreciations?.length === 0) {
        items.push({
            label: 'Ubah Data Aset',
            icon: FileEdit,
            command: () => router.get(route('admin.fixed-assets.edit', props.fixedAsset.asset_id))
        });
        items.push({
            label: 'Hapus Aset (Void)',
            icon: Trash2,
            command: deleteAsset,
            class: 'text-red-600 dark:text-red-400'
        });
    }

    if (props.fixedAsset.status === 'active') {
        items.push({
            label: 'Pelepasan / Jual Aset (Dispose)',
            icon: ArrowDownRight,
            command: () => isDisposeModalOpen.value = true,
            class: 'text-amber-600 dark:text-amber-400'
        });
    }
    
    return items;
});

const isDisposeModalOpen = ref(false);
import { useForm } from '@inertiajs/vue3';
import Modal from '@/Components/UI/Modal.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';

const disposeForm = useForm({
    disposal_date: new Date().toISOString().slice(0, 10),
    disposal_price: 0,
    disposal_notes: ''
});

const submitDispose = () => {
    disposeForm.post(route('admin.fixed-assets.dispose', props.fixedAsset.asset_id), {
        onSuccess: () => isDisposeModalOpen.value = false
    });
};

const getBookValueAfter = (index) => {
    // Current book value + sum of all depreciations after this one
    let bv = parseFloat(props.fixedAsset.current_book_value);
    for (let i = 0; i < index; i++) {
        bv += parseFloat(props.fixedAsset.depreciations[i].amount);
    }
    return bv;
};
</script>

<template>
    <Head :title="`Detail Aset: ${fixedAsset.asset_name}`" />

    <AuthenticatedLayout>
        <PageHeader :title="fixedAsset.asset_name" subtitle="Informasi perolehan nilai, pemetaan COA akuntansi, dan kartu penyusutan aset.">
            <div class="flex items-center gap-2">
                <ActionMenu v-if="actionMenuItems.length > 0" :items="actionMenuItems" label="Opsi Dokumen" />
                <BackButton :href="route('admin.fixed-assets.index')" />
            </div>
        </PageHeader>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-lg p-5 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-blue-50 dark:bg-blue-900/20 text-blue-600 flex items-center justify-center shrink-0">
                    <Building2 :size="24" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Harga Perolehan Awal</p>
                    <p class="text-xl font-black text-gray-900 dark:text-white font-mono">{{ formatCurrency(fixedAsset.purchase_cost) }}</p>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-lg p-5 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-red-50 dark:bg-red-900/20 text-red-600 flex items-center justify-center shrink-0">
                    <ArrowDownRight :size="24" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Akumulasi Penyusutan</p>
                    <p class="text-xl font-black text-red-600 dark:text-red-400 font-mono">{{ formatCurrency(totalDepreciation) }}</p>
                </div>
            </div>

            <div class="bg-gradient-to-br from-emerald-50 to-teal-50 dark:from-emerald-950/20 dark:to-teal-950/20 border border-emerald-200 dark:border-emerald-900 rounded-lg p-5 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-900/40 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <ShieldCheck :size="24" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-widest">Nilai Buku Saat Ini (Book Value)</p>
                    <p class="text-2xl font-black text-emerald-600 dark:text-emerald-400 font-mono tracking-tight">{{ formatCurrency(fixedAsset.current_book_value) }}</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            
            <div class="lg:col-span-7 space-y-6">
                <CardWrapper>
                    <CardSection title="Spesifikasi & Parameter Penyusutan" :icon="Calculator">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3.5 text-sm p-2">
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2 sm:col-span-2">
                                <span class="text-gray-500">Metode Depresiasi:</span>
                                <span class="font-bold text-gray-900 dark:text-white uppercase tracking-wider text-xs bg-gray-100 px-2 py-0.5 rounded">
                                    {{ fixedAsset.depreciation_method === 'straight_line' ? 'Garis Lurus (Straight Line)' : 'Saldo Menurun Ganda' }}
                                </span>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <span class="text-gray-500">Tanggal Perolehan:</span>
                                <span class="font-semibold text-gray-800 dark:text-gray-200">{{ formatDate(fixedAsset.purchase_date) }}</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <span class="text-gray-500">Masa Pakai Efektif:</span>
                                <span class="font-bold text-gray-800 dark:text-gray-200 font-mono">{{ fixedAsset.useful_life_months }} Bulan</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2 sm:col-span-2">
                                <span class="text-gray-500">Nilai Residu (Sisa):</span>
                                <span class="font-bold text-gray-900 dark:text-white font-mono">{{ formatCurrency(fixedAsset.salvage_value) }}</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2 sm:col-span-2">
                                <span class="text-gray-500">Gudang / Cabang Penempatan:</span>
                                <span class="font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wide text-xs">{{ fixedAsset.branch?.name || 'Kantor Pusat (HQ)' }}</span>
                            </div>
                            <div class="flex justify-between sm:col-span-2">
                                <span class="text-gray-500">Penanggung Jawab (User):</span>
                                <span class="font-medium text-gray-800 dark:text-gray-200 flex items-center gap-1"><User :size="14"/> {{ fixedAsset.user?.full_name || 'System' }}</span>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <CardWrapper v-if="fixedAsset.description">
                    <CardSection title="Keterangan & Catatan Kondisi" :icon="FileText">
                        <div class="p-4 bg-gray-50 dark:bg-gray-800/40 rounded-lg border text-sm text-gray-700 dark:text-gray-300 min-h-[80px] whitespace-pre-wrap leading-relaxed">
                            {{ fixedAsset.description }}
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <div class="lg:col-span-5">
                <CardWrapper class="bg-indigo-50/20 dark:bg-indigo-950/10 border border-indigo-100 dark:border-indigo-900/50">
                    <CardSection title="Pemetaan Akun Akuntansi (COA)" :icon="BookOpen">
                        <div class="space-y-3.5 text-xs font-mono">
                            <div class="flex flex-col p-2.5 bg-white dark:bg-gray-900 rounded-lg border shadow-sm">
                                <span class="text-[9px] text-indigo-500 font-bold uppercase tracking-widest mb-1">Akun Utama Aset Tetap</span>
                                <span class="font-bold text-gray-900 dark:text-gray-200 truncate">{{ fixedAsset.asset_account?.account_number }} - {{ fixedAsset.asset_account?.account_name }}</span>
                            </div>
                            <div class="flex flex-col p-2.5 bg-white dark:bg-gray-900 rounded-lg border shadow-sm">
                                <span class="text-[9px] text-red-500 font-bold uppercase tracking-widest mb-1">Akun Kas / Bank Pengeluar</span>
                                <span class="font-bold text-gray-900 dark:text-gray-200 truncate">{{ fixedAsset.cash_bank_account?.account_number }} - {{ fixedAsset.cash_bank_account?.account_name }}</span>
                            </div>

                            <Divider class="!my-1" />

                            <div class="flex flex-col p-2.5 bg-white dark:bg-gray-900 rounded-lg border shadow-sm">
                                <span class="text-[9px] text-amber-500 font-bold uppercase tracking-widest mb-1">Akun Beban Penyusutan Bulanan</span>
                                <span class="font-bold text-gray-900 dark:text-gray-200 truncate">{{ fixedAsset.depreciation_expense_account?.account_number }} - {{ fixedAsset.depreciation_expense_account?.account_name }}</span>
                            </div>
                            <div class="flex flex-col p-2.5 bg-white dark:bg-gray-900 rounded-lg border shadow-sm">
                                <span class="text-[9px] text-blue-500 font-bold uppercase tracking-widest mb-1">Akun Akumulasi Penyusutan (Kontra Aset)</span>
                                <span class="font-bold text-gray-900 dark:text-gray-200 truncate">{{ fixedAsset.accumulated_depreciation_account?.account_number }} - {{ fixedAsset.accumulated_depreciation_account?.account_name }}</span>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>
        </div>

        <CardWrapper class="mt-6 mb-20">
            <CardSection title="Kartu Penyusutan Aset (Depreciation Ledger)" :icon="Clock">
                <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg mt-3">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
                        <thead class="text-[11px] text-gray-500 uppercase bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="p-3 w-12 text-center">Periode</th>
                                <th class="p-3">Tanggal Penyusutan</th>
                                <th class="p-3 font-mono">No. Jurnal Sistem</th>
                                <th class="p-3 text-right">Nilai Depresiasi Bulan Ini</th>
                                <th class="p-3 text-right">Sisa Nilai Buku (Book Value)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                            <tr v-for="(dep, idx) in fixedAsset.depreciations" :key="dep.depreciation_id" class="hover:bg-gray-50/50">
                                <td class="p-3 text-center font-bold text-gray-400">#{{ fixedAsset.depreciations.length - idx }}</td>
                                <td class="p-3 font-medium text-gray-900 dark:text-white">{{ formatDate(dep.depreciation_date) }}</td>
                                <td class="p-3 font-mono text-xs text-indigo-600 dark:text-indigo-400 font-bold">DEPR-{{ fixedAsset.asset_id }}-{{ dep.depreciation_id }}</td>
                                <td class="p-3 text-right font-bold text-red-500 font-mono">{{ formatCurrency(dep.amount) }}</td>
                                <td class="p-3 text-right font-black text-gray-900 dark:text-gray-100 font-mono">{{ formatCurrency(getBookValueAfter(idx)) }}</td>
                            </tr>
                            <tr v-if="fixedAsset.depreciations?.length === 0">
                                <td colspan="5" class="py-12 text-center text-gray-400 italic">
                                    Aset ini baru didaftarkan dan belum pernah mengalami proses akumulasi penyusutan bulanan bulanan (Closing Period Depreciation).
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardSection>
        </CardWrapper>

        <!-- Modal Pelepasan Aset -->
        <Modal :show="isDisposeModalOpen" @close="isDisposeModalOpen = false" maxWidth="md">
            <form @submit.prevent="submitDispose">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">Pelepasan Aset (Disposal)</h2>
                    <p class="text-sm text-gray-500 mt-1">Sistem akan secara otomatis membuat jurnal pembalikan akumulasi penyusutan, pencatatan kas (jika dijual), dan pengakuan Laba/Rugi Pelepasan Aset.</p>
                </div>
                <div class="p-6 space-y-4">
                    <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-lg mb-4">
                        <div class="flex justify-between text-sm mb-2">
                            <span class="text-gray-500">Nilai Buku Saat Ini:</span>
                            <span class="font-bold text-gray-900 dark:text-white">{{ formatCurrency(fixedAsset.current_book_value) }}</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500">Akumulasi Penyusutan:</span>
                            <span class="font-bold text-red-600">{{ formatCurrency(totalDepreciation) }}</span>
                        </div>
                    </div>

                    <TextInput 
                        type="date" 
                        v-model="disposeForm.disposal_date" 
                        label="Tanggal Pelepasan *" 
                        :error="disposeForm.errors.disposal_date" 
                        required 
                    />

                    <CurrencyInput 
                        v-model="disposeForm.disposal_price" 
                        label="Nilai Jual Aset (Rp) - Isi 0 jika Dibuang (Write-off)" 
                        :error="disposeForm.errors.disposal_price" 
                        required 
                    />

                    <TextInput 
                        v-model="disposeForm.disposal_notes" 
                        label="Catatan / Alasan Pelepasan" 
                        :error="disposeForm.errors.disposal_notes" 
                    />
                </div>
                <div class="px-6 py-4 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-200 dark:border-gray-700 flex justify-end gap-3 rounded-b-lg">
                    <button type="button" @click="isDisposeModalOpen = false" class="px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg">Batal</button>
                    <PrimaryButton type="submit" label="Proses Pelepasan (Disposal)" :isLoading="disposeForm.processing" class="!bg-amber-600 hover:!bg-amber-700 focus:!ring-amber-500" />
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
