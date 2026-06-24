<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";
import Dialog from 'primevue/dialog';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DangerButton from '@/Components/UI/DangerButton.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import { Lock, FileEdit, Trash2, ShieldAlert, Calendar, User, FileText, ListTodo, Activity } from 'lucide-vue-next';

const props = defineProps({ manualJournal: Object });

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const confirm = useConfirm();

const cancelForm = useForm({
    cancel_reason: ''
});
const isCancelModalVisible = ref(false);

const openCancelModal = () => {
    cancelForm.reset();
    isCancelModalVisible.value = true;
};

const submitCancel = () => {
    cancelForm.delete(route('admin.manual-journals.destroy', props.manualJournal.journal_id), {
        preserveScroll: true,
        onSuccess: () => {
            isCancelModalVisible.value = false;
        }
    });
};

const forceDeleteJournal = (id, number) => {
    confirm.require({
        message: `HAPUS PERMANEN Jurnal Manual ${number}? Data dan log pembatalannya akan dihapus secara fisik dari database. Tindakan ini tidak dapat dibatalkan.`,
        header: 'Force Delete Jurnal',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.manual-journals.forceDelete', id))
    });
};
</script>

<template>
    <Head :title="`Jurnal: ${manualJournal.journal_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Bukti Memorial: ${manualJournal.journal_number}`" subtitle="Dokumen fisik pencatatan jurnal akuntansi.">
            <div class="flex items-center gap-2">
                <BackButton :href="route('admin.manual-journals.index')" />
                <template v-if="manualJournal.is_cancelled">
                    <PrimaryButton v-if="$can('delete-manual-journals')" type="button" :icon="Trash2" label="Hapus Permanen" severity="danger" @click="forceDeleteJournal(manualJournal.journal_id, manualJournal.journal_number)" />
                </template>
                <template v-else-if="!manualJournal.is_locked">
                    <Link v-if="$can('edit-manual-journals')" :href="route('admin.manual-journals.edit', manualJournal.journal_id)">
                        <PrimaryButton :icon="FileEdit" label="Edit Jurnal" class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-sm" />
                    </Link>
                    <PrimaryButton v-if="$can('delete-manual-journals')" type="button" :icon="Trash2" label="Batalkan Jurnal" severity="danger" @click="openCancelModal" />
                </template>
            </div>
        </PageHeader>

        <!-- Cancelled Banner -->
        <div v-if="manualJournal.is_cancelled" class="mb-6 p-4 max-w-5xl mx-auto bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-900 text-red-800 dark:text-red-400 rounded-xl flex items-center gap-3">
            <ShieldAlert :size="24" class="shrink-0" />
            <div>
                <p class="font-bold text-sm">DOKUMEN DIBATALKAN</p>
                <p class="text-xs mt-0.5">Alasan: <strong>{{ manualJournal.cancellation_log?.cancel_reason || 'Tidak ada alasan.' }}</strong> (Oleh: {{ manualJournal.cancellation_log?.user?.full_name || 'Sistem' }})</p>
            </div>
        </div>

        <!-- Lock Banner -->
        <div v-else-if="manualJournal.is_locked" class="mb-6 p-4 max-w-5xl mx-auto bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900 text-amber-800 dark:text-amber-400 rounded-xl flex items-center gap-3">
            <Lock :size="20" class="shrink-0" />
            <div>
                <p class="font-bold text-sm">Dokumen Terkunci</p>
                <p class="text-xs mt-0.5">Jurnal ini tidak dapat diubah atau dihapus karena: <strong>{{ manualJournal.lock_reason }}</strong></p>
            </div>
        </div>

        <!-- Info Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-5xl mx-auto mb-6">
            <!-- Card 1: Nomor Jurnal -->
            <div class="bg-white dark:bg-gray-900 p-5 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <Activity :size="24" />
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Nomor Jurnal</p>
                    <p class="text-lg font-black text-gray-900 dark:text-white font-mono mt-0.5">{{ manualJournal.journal_number }}</p>
                </div>
            </div>

            <!-- Card 2: Tanggal Input -->
            <div class="bg-white dark:bg-gray-900 p-5 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <Calendar :size="24" />
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Tanggal Input</p>
                    <p class="text-base font-bold text-gray-900 dark:text-white mt-0.5">{{ formatDate(manualJournal.entry_date) }}</p>
                </div>
            </div>

            <!-- Card 3: Pembuat -->
            <div class="bg-white dark:bg-gray-900 p-5 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <User :size="24" />
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Dibuat Oleh</p>
                    <p class="text-base font-bold text-gray-900 dark:text-white mt-0.5">{{ manualJournal.user?.full_name || 'System' }}</p>
                </div>
            </div>
        </div>

        <!-- Deskripsi Transaksi -->
        <div class="bg-white dark:bg-gray-900 p-6 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm max-w-5xl mx-auto mb-6">
            <div class="flex items-center gap-2 mb-3">
                <FileText :size="18" class="text-gray-400" />
                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest">Deskripsi & Keterangan Transaksi</h3>
            </div>
            <p class="text-sm font-semibold text-gray-800 dark:text-gray-200 leading-relaxed border-l-4 border-indigo-500 pl-4 py-1">
                {{ manualJournal.description }}
            </p>
        </div>

        <!-- Entries Table Wrapper -->
        <CardWrapper class="mb-6 overflow-hidden bg-white dark:bg-gray-900 max-w-5xl mx-auto shadow-lg border border-gray-100 dark:border-gray-800 rounded-2xl">
            <div class="p-6 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30">
                <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300 flex items-center gap-2">
                    <ListTodo :size="18" class="text-indigo-600" />
                    Rincian Entri Jurnal Ganda (Compound Entry)
                </h3>
            </div>

            <div class="p-0 overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap border-collapse">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-gray-800/50 text-xs font-bold text-gray-600 dark:text-gray-400 border-b border-gray-200 dark:border-gray-800">
                            <th class="py-3.5 px-6">KODE AKUN</th>
                            <th class="py-3.5 px-6">NAMA AKUN / KETERANGAN BARIS</th>
                            <th class="py-3.5 px-6 text-right">DEBIT</th>
                            <th class="py-3.5 px-6 text-right">KREDIT</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="entry in manualJournal.entries" :key="entry.entry_id" class="border-b border-gray-100 dark:border-gray-800 text-gray-800 dark:text-gray-300 hover:bg-gray-50/50 dark:hover:bg-gray-800/20 transition-colors">
                            <td class="py-4 px-6 font-mono font-semibold" :class="{ 'pl-12': entry.credit > 0 }">
                                <div class="flex items-center gap-1.5">
                                    <span v-if="entry.credit > 0" class="text-gray-400">↳</span>
                                    {{ entry.account?.account_number }}
                                </div>
                            </td>
                            <td class="py-4 px-6" :class="{ 'pl-12': entry.credit > 0 }">
                                <div class="font-bold text-gray-900 dark:text-white">{{ entry.account?.account_name }}</div>
                                <div v-if="entry.description && entry.description !== manualJournal.description" class="text-[11px] text-gray-500 mt-1 italic max-w-sm truncate" :title="entry.description">
                                    Catatan: {{ entry.description }}
                                </div>
                            </td>
                            <!-- DEBIT -->
                            <td class="py-4 px-6 text-right font-mono font-bold">
                                <span v-if="entry.debit > 0" class="text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 px-2.5 py-1 rounded-md text-xs border border-indigo-100 dark:border-indigo-900/30">
                                    {{ formatCurrency(entry.debit) }}
                                </span>
                                <span v-else class="text-gray-300 dark:text-gray-700">-</span>
                            </td>
                            <!-- KREDIT -->
                            <td class="py-4 px-6 text-right font-mono font-bold">
                                <span v-if="entry.credit > 0" class="text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-900/20 px-2.5 py-1 rounded-md text-xs border border-rose-100 dark:border-rose-900/30">
                                    {{ formatCurrency(entry.credit) }}
                                </span>
                                <span v-else class="text-gray-300 dark:text-gray-700">-</span>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="bg-gray-900 dark:bg-gray-800 text-white dark:text-gray-100 font-mono">
                            <td colspan="2" class="py-4 px-6 text-right font-sans font-bold uppercase tracking-wider text-[11px] text-gray-400 dark:text-gray-500">Total Keseimbangan</td>
                            <td class="py-4 px-6 text-right font-black text-blue-400 text-sm border-t border-gray-800">{{ formatCurrency(manualJournal.total_debit) }}</td>
                            <td class="py-4 px-6 text-right font-black text-red-400 text-sm border-t border-gray-800">{{ formatCurrency(manualJournal.total_credit) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </CardWrapper>

        <Dialog v-model:visible="isCancelModalVisible" modal header="Batalkan Jurnal Manual" :style="{ width: '30rem' }" :closable="false">
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                Dokumen ini akan dibatalkan, GL Entries akan dihapus, dan nomor jurnal akan ditandai (-CANC).
            </p>
            <form @submit.prevent="submitCancel">
                <div class="mb-4">
                    <TextareaInput 
                        id="cancel_reason"
                        v-model="cancelForm.cancel_reason"
                        label="Alasan Pembatalan"
                        placeholder="Masukkan alasan kenapa jurnal ini dibatalkan"
                        :errorMessage="cancelForm.errors.cancel_reason"
                        required
                    />
                </div>
                <div class="flex justify-end gap-2">
                    <SecondaryButton type="button" @click="isCancelModalVisible = false" label="Tutup" />
                    <DangerButton type="submit" :disabled="cancelForm.processing || !cancelForm.cancel_reason" label="Konfirmasi Batal" />
                </div>
            </form>
        </Dialog>
    </AuthenticatedLayout>
</template>