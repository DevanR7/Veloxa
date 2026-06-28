<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import Modal from '@/Components/UI/Modal.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import DataTable from 'primevue/datatable'; // Gunakan import langsung PrimeVue Datatable
import Column from 'primevue/column';

import { 
    CalendarDays, Building2, CheckCircle2, XCircle, 
    Trash2, MoreVertical, Save, FileCheck, Ban, ArrowRightLeft, ShieldAlert
} from 'lucide-vue-next';

const props = defineProps({
    bankReconciliation: Object,
    clearedEntries: Array,
    unreconciledEntries: Array,
    closingBalance: Number,
    statementBalance: Number,
    difference: Number,
    calcOpeningBalance: Number
});

const confirm = useConfirm();
const showCancelModal = ref(false);
const cancelForm = useForm({ cancel_reason: '' });

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

// --- INTERACTIVE WORKSHEET STATE ---
// 1. Gabungkan semua entri (yang sudah dicentang/cleared + yang belum) untuk ditampilkan di tabel
const allEntries = computed(() => {
    return [...props.clearedEntries, ...props.unreconciledEntries].sort((a, b) => new Date(a.entry_date) - new Date(b.entry_date));
});

// 2. State untuk PrimeVue v-model:selection
const selectedEntries = ref([...props.clearedEntries]);

// 3. Kalkulator Live (Dihitung di browser langsung tanpa lempar ke server)
const dynamicClosingBalance = computed(() => {
    const selectedNet = selectedEntries.value.reduce((sum, entry) => sum + (Number(entry.debit) - Number(entry.credit)), 0);
    return Number(props.calcOpeningBalance) + selectedNet;
});

const dynamicDifference = computed(() => {
    return Number(props.statementBalance) - dynamicClosingBalance.value;
});

const isReadyToReconcile = computed(() => {
    // Tombol selesaikan aktif jika selisihnya 0 (toleransi 1 sen/0.01)
    return Math.abs(dynamicDifference.value) <= 0.01;
});

// --- SUBMISSION FORM ---
const updateForm = useForm({
    cleared_entries: [],
    action: 'save_draft'
});

const saveWorksheet = (actionType) => {
    updateForm.action = actionType;
    // Map object menjadi array ID saja untuk dikirim ke backend
    updateForm.cleared_entries = selectedEntries.value.map(e => e.ledger_id);
    
    if (actionType === 'reconcile') {
        confirm.require({
            message: 'Selisih sudah Rp 0. Apakah Anda yakin ingin mengunci rekonsiliasi bulan ini?',
            header: 'Selesaikan Rekonsiliasi', icon: 'pi pi-check-circle', acceptClass: 'p-button-success',
            accept: () => updateForm.put(route('admin.bank-reconciliations.update', props.bankReconciliation.reconciliation_id), { preserveScroll: true })
        });
    } else {
        updateForm.put(route('admin.bank-reconciliations.update', props.bankReconciliation.reconciliation_id), { preserveScroll: true });
    }
};

const submitCancel = () => {
    cancelForm.delete(route('admin.bank-reconciliations.cancel', props.bankReconciliation.reconciliation_id), { 
        preserveScroll: true, 
        onSuccess: () => showCancelModal.value = false 
    });
};

const actionMenuItems = computed(() => {
    const items = [];
    if (['draft', 'reconciled'].includes(props.bankReconciliation.status)) {
        items.push({ label: 'Batalkan Dokumen (Void)', icon: XCircle, class: 'text-amber-600', command: () => showCancelModal.value = true });
    }
    return items;
});

const isEditable = computed(() => props.bankReconciliation.status === 'draft');
</script>

<template>
    <Head :title="`Rekon - ${bankReconciliation.reconciliation_number}`" />
    <AuthenticatedLayout>
        
        <PageHeader title="Kertas Kerja Rekonsiliasi Bank" subtitle="Centang transaksi sistem yang angkanya sudah muncul / cocok di dalam Rekening Koran fisik bank Anda.">
            <div class="flex items-center gap-2">
                <ActionMenu v-if="actionMenuItems.length > 0" :items="actionMenuItems" label="Opsi Lain" :icon="MoreVertical" />
                <BackButton :href="route('admin.bank-reconciliations.index')" />
            </div>
        </PageHeader>

        <div v-if="bankReconciliation.status === 'cancelled'" class="mb-6 bg-red-50 border border-red-200 rounded-2xl p-4 flex items-start gap-4 shadow-sm">
            <div class="mt-0.5 bg-red-100 text-red-600 p-2 rounded-full shrink-0"><XCircle :size="20" /></div>
            <div>
                <h3 class="text-red-800 font-bold text-base mb-1">Dokumen Dibatalkan (Void)</h3>
                <p class="text-red-700 text-sm leading-relaxed"><strong class="font-semibold uppercase tracking-wider text-xs">Alasan:</strong><br/>{{ bankReconciliation.cancellation_log?.cancel_reason || '-' }}</p>
            </div>
        </div>
        
        <div v-if="bankReconciliation.status === 'reconciled'" class="mb-6 bg-green-50 border border-green-200 rounded-2xl p-4 flex items-start gap-4 shadow-sm">
            <div class="mt-0.5 bg-green-100 text-green-600 p-2 rounded-full shrink-0"><CheckCircle2 :size="20" /></div>
            <div>
                <h3 class="text-green-800 font-bold text-base mb-1">Rekonsiliasi Selesai</h3>
                <p class="text-green-700 text-sm leading-relaxed">Kertas kerja ini sudah dikunci (Reconciled). Jurnal yang tercentang telah dianggap valid dan cocok dengan fisik bank.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 pb-10">
            
            <div class="lg:col-span-8 space-y-6">
                
                <CardWrapper class="p-5 flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-gray-50/50 dark:bg-gray-800/30">
                    <div>
                        <h2 class="text-xl font-bold font-mono tracking-tight text-gray-900 dark:text-white" :class="{'line-through': bankReconciliation.status === 'cancelled'}">{{ bankReconciliation.reconciliation_number }}</h2>
                        <p class="text-xs text-gray-500 mt-1 flex items-center gap-1.5 font-medium"><CalendarDays :size="14" class="text-indigo-500"/> Tanggal Statement: {{ formatDate(bankReconciliation.statement_date) }}</p>
                    </div>
                    <div class="text-left md:text-right">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1">Rekening Bank Dicocokkan</span>
                        <div class="font-bold text-gray-800 dark:text-gray-200 text-sm">{{ bankReconciliation.company_bank_account?.bank_name || bankReconciliation.companyBankAccount?.bank_name || '-' }}</div>
                        <div class="text-xs font-mono text-gray-500 mt-0.5">{{ bankReconciliation.company_bank_account?.account_number || bankReconciliation.companyBankAccount?.account_number || '-' }}</div>
                    </div>
                </CardWrapper>

                <CardWrapper class="overflow-hidden p-0">
                    <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-white dark:bg-gray-900 flex justify-between items-center">
                        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-widest flex items-center gap-2"><ArrowRightLeft :size="14"/> Arus Kas di Sistem (Ledger)</h3>
                        <span class="text-xs bg-blue-50 text-blue-600 px-2 py-1 rounded font-bold">{{ selectedEntries.length }} Dicentang</span>
                    </div>

                    <DataTable 
                        :value="allEntries" 
                        v-model:selection="selectedEntries" 
                        dataKey="ledger_id" 
                        :paginator="false" 
                        class="text-sm border-0" 
                        stripedRows
                        :rowClass="(data) => ({ 'opacity-60': bankReconciliation.status !== 'draft' })"
                    >
                        <Column selectionMode="multiple" headerStyle="width: 3rem" v-if="isEditable" class="bg-gray-50 dark:bg-gray-800 border-r"></Column>
                        
                        <Column headerStyle="width: 3rem" v-if="!isEditable" class="bg-gray-50 dark:bg-gray-800 border-r">
                            <template #body="{ data }">
                                <div class="flex justify-center w-full">
                                    <CheckCircle2 v-if="data.bank_reconciliation_id" :size="16" class="text-green-500" />
                                </div>
                            </template>
                        </Column>

                        <Column header="Tgl & No. Ref" style="width: 25%">
                            <template #body="{ data }">
                                <div class="flex flex-col">
                                    <span class="font-medium text-gray-900 dark:text-white">{{ formatDate(data.entry_date) }}</span>
                                    <span class="text-[10px] text-gray-400 font-mono mt-0.5">{{ data.journal_group_id }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column header="Deskripsi Jurnal">
                            <template #body="{ data }">
                                <span class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">{{ data.description }}</span>
                            </template>
                        </Column>
                        <Column header="Kas Masuk (Db)" align="right">
                            <template #body="{ data }">
                                <span v-if="data.debit > 0" class="font-mono font-bold text-green-600 dark:text-green-400">{{ formatCurrency(data.debit) }}</span>
                                <span v-else class="text-gray-300 dark:text-gray-700">-</span>
                            </template>
                        </Column>
                        <Column header="Kas Keluar (Cr)" align="right">
                            <template #body="{ data }">
                                <span v-if="data.credit > 0" class="font-mono font-bold text-red-600 dark:text-red-400">{{ formatCurrency(data.credit) }}</span>
                                <span v-else class="text-gray-300 dark:text-gray-700">-</span>
                            </template>
                        </Column>
                        <template #empty>
                            <div class="p-8 text-center text-gray-400 text-xs bg-gray-50/50 dark:bg-gray-800/20">Tidak ada transaksi sistem di akun ini sebelum tanggal statement.</div>
                        </template>
                    </DataTable>
                </CardWrapper>
            </div>

            <div class="lg:col-span-4 sticky top-6 space-y-6">
                
                <CardWrapper class="overflow-hidden border-t-4" 
                    :class="[
                        bankReconciliation.status === 'cancelled' ? 'border-t-red-500' : '',
                        bankReconciliation.status === 'reconciled' ? 'border-t-green-500' : '',
                        bankReconciliation.status === 'draft' && isReadyToReconcile ? 'border-t-indigo-500' : '',
                        bankReconciliation.status === 'draft' && !isReadyToReconcile ? 'border-t-amber-500' : ''
                    ]">
                    
                    <div class="bg-gray-50 dark:bg-gray-800/50 p-4 border-b border-gray-100 dark:border-gray-800">
                        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-widest flex items-center gap-2"><FileCheck :size="14"/> Ringkasan Hitungan</h3>
                    </div>

                    <div class="p-5 space-y-5" :class="{'opacity-50 grayscale': bankReconciliation.status === 'cancelled'}">
                        
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-500 font-medium text-xs">Saldo Buku Besar (Dicocokkan)</span>
                            <span class="font-bold text-gray-900 dark:text-white font-mono">{{ formatCurrency(dynamicClosingBalance) }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-500 font-medium text-xs">Saldo Statement Bank</span>
                            <span class="font-bold text-indigo-600 dark:text-indigo-400 font-mono">{{ formatCurrency(statementBalance) }}</span>
                        </div>

                        <div class="border-t border-dashed border-gray-200 dark:border-gray-700 pt-4">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest block mb-1">Selisih Belum Cocok (Difference)</span>
                            <div class="flex items-center justify-between">
                                <h3 class="text-3xl font-black font-mono tracking-tight" :class="isReadyToReconcile ? 'text-green-500' : 'text-red-500'">
                                    {{ formatCurrency(dynamicDifference) }}
                                </h3>
                                <div v-if="isReadyToReconcile" class="w-10 h-10 rounded-full bg-green-100 text-green-500 flex items-center justify-center shrink-0">
                                    <CheckCircle2 :size="20"/>
                                </div>
                            </div>
                            <p v-if="!isReadyToReconcile" class="text-[10px] text-red-500 mt-2 font-medium">Selisih harus <strong>Rp 0</strong> agar tombol Selesai aktif.</p>
                            <p v-else class="text-[10px] text-green-600 mt-2 font-medium">Selisih Rp 0. Kertas kerja siap dikunci.</p>
                        </div>

                    </div>
                </CardWrapper>

                <div v-if="bankReconciliation.status === 'draft'" class="text-xs text-amber-700 bg-amber-50 flex items-start gap-2 p-3 border border-amber-200 rounded-xl shadow-sm leading-relaxed">
                    <ShieldAlert :size="18" class="shrink-0 mt-0.5"/> 
                    Peringatan: Seluruh data centangan akan disimpan ke dalam database. Pastikan tidak ada jurnal penting yang terlewat.
                </div>
            </div>

            <div v-if="isEditable" class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-t border-gray-200 dark:border-gray-800 shadow-md flex items-center justify-end gap-3">
                <PrimaryButton type="button" @click="saveWorksheet('save_draft')" :icon="Save" label="Simpan Draf" :isLoading="updateForm.processing && updateForm.action === 'save_draft'" class="!bg-gray-600 hover:!bg-gray-700 shadow-sm" />
                <PrimaryButton type="button" @click="saveWorksheet('reconcile')" :icon="CheckCircle2" label="Kunci & Selesaikan Rekonsiliasi" :disabled="!isReadyToReconcile" :isLoading="updateForm.processing && updateForm.action === 'reconcile'" class="!bg-green-600 hover:!bg-green-700 !border-green-600 shadow-md" />
            </div>

        </div>

        <Modal :show="showCancelModal" header="Batalkan Dokumen Rekonsiliasi (Void)" maxWidth="md" @close="showCancelModal = false">
            <form @submit.prevent="submitCancel" class="p-2">
                <div class="mb-4 p-4 bg-amber-50 border border-amber-200 rounded-xl text-sm">
                    <p class="font-bold text-amber-800 mb-1">Pelepasan Tanda Jurnal!</p>
                    <p class="text-amber-700 text-xs">Seluruh jurnal buku besar yang sebelumnya telah ditandai (reconciled) di dalam dokumen ini akan <strong>dilepaskan kembali</strong> ke antrean Unreconciled. Nomor dokumen akan dilepas (Gapless).</p>
                </div>
                <TextareaInput v-model="cancelForm.cancel_reason" label="Alasan Pembatalan *" required placeholder="Cth: Salah bulan / Human error centang..." :rows="3" />
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton label="Tutup" @click="showCancelModal = false" type="button" />
                    <PrimaryButton type="submit" :icon="XCircle" label="Konfirmasi Void" :isLoading="cancelForm.processing" class="!bg-red-600 hover:!bg-red-700 !border-red-600" />
                </div>
            </form>
        </Modal>

    </AuthenticatedLayout>
</template>