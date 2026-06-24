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
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import Modal from '@/Components/UI/Modal.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';

import { 
    FileEdit, XCircle, Stamp, Printer, FileSignature, 
    CheckCircle2, Paperclip, Building2, Landmark, FileText, 
    AlertCircle, ShieldAlert, ZoomIn, ZoomOut, Maximize
} from 'lucide-vue-next';

const props = defineProps({ expense: Object });
const confirm = useConfirm();

const isDraft = computed(() => props.expense.status === 'draft');
const isPendingApproval = computed(() => props.expense.status === 'pending_approval');
const isCompleted = computed(() => props.expense.status === 'completed');
const isCancelled = computed(() => props.expense.status === 'cancelled');

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

// --- LOGIKA POP-UP ZOOM LAMPIRAN ---
const showImageModal = ref(false);
const zoomLevel = ref(1);

const openImageViewer = () => {
    showImageModal.value = true;
    zoomLevel.value = 1; // Reset zoom saat dibuka
};
const zoomIn = () => zoomLevel.value += 0.25;
const zoomOut = () => { if(zoomLevel.value > 0.5) zoomLevel.value -= 0.25; };
const resetZoom = () => zoomLevel.value = 1;

// --- LOGIKA ACTION MENU (CETAK PDF & INSPEKSI) ---
const documentActions = computed(() => {
    let items = [
        {
            label: 'Cetak Bukti (PDF A5)',
            icon: Printer,
            command: () => {
                // Membuka tab baru yang langsung memanggil rute cetak PDF dari backend TCPDF
                window.open(route('admin.expenses.pdf', props.expense.expense_id), '_blank');
            }
        }
    ];

    if (props.expense.attachment_path) {
        items.push({
            label: 'Inspeksi Lampiran',
            icon: Paperclip,
            command: openImageViewer
        });
    }

    return items;
});

// --- LOGIKA APPROVAL ---
const confirmExpense = () => {
    confirm.require({
        message: 'Setujui pengeluaran ini? Uang akan otomatis terpotong dari saldo buku kas perusahaan.',
        header: 'Posting Buku Besar',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-success',
        accept: () => router.post(route('admin.expenses.confirm', props.expense.expense_id))
    });
};

const requestApproval = () => {
    confirm.require({
        message: 'Ajukan dokumen ini ke Manajer Keuangan untuk diproses pembayarannya?',
        header: 'Ajukan Persetujuan',
        icon: 'pi pi-info-circle',
        acceptClass: 'p-button-primary',
        accept: () => router.post(route('admin.expenses.requestApproval', props.expense.expense_id))
    });
};

const showRejectModal = ref(false);
const rejectForm = useForm({ reject_notes: '' });

const executeRejectApproval = () => {
    rejectForm.post(route('admin.expenses.rejectApproval', props.expense.expense_id), {
        onSuccess: () => { showRejectModal.value = false; rejectForm.reset(); }
    });
};
</script>

<template>
    <Head :title="`Pengeluaran: ${expense.expense_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Bukti Kas Keluar: ${expense.expense_number}`" subtitle="Dokumen resmi pencatatan pengeluaran operasional perusahaan.">
            <div class="flex gap-2">
                <ActionMenu v-if="isCompleted" :items="documentActions" label="Opsi Dokumen" />
                <BackButton :href="route('admin.expenses.index')" />
            </div>
        </PageHeader>

        <div class="mb-6 space-y-3 max-w-5xl mx-auto">
            <div v-if="isDraft" class="bg-gray-50 border border-gray-200 p-4 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-4 dark:bg-gray-800/40 dark:border-gray-700 shadow-sm">
                <div class="flex items-start gap-3">
                    <FileEdit class="text-gray-400 shrink-0 mt-0.5" :size="20" />
                    <div>
                        <h4 class="font-bold text-gray-800 dark:text-gray-200 text-sm">Dokumen Berstatus DRAFT</h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Pengeluaran belum diposting. Kas belum terpotong dan belum masuk pembukuan.</p>
                    </div>
                </div>
                <div class="flex gap-2 w-full sm:w-auto shrink-0">
                    <SecondaryButton @click="() => router.get(route('admin.expenses.edit', expense.expense_id))" label="Ubah Draf" :icon="FileEdit" class="w-full sm:w-auto justify-center" />
                    <PrimaryButton @click="requestApproval" :icon="FileSignature" label="Ajukan Persetujuan" class="w-full sm:w-auto justify-center !bg-indigo-600 !border-indigo-600 hover:!bg-indigo-700" />
                </div>
            </div>

            <div v-if="isPendingApproval" class="bg-blue-50 border border-blue-200 p-4 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm dark:bg-blue-900/20 dark:border-blue-800">
                <div class="flex items-start gap-3">
                    <ShieldAlert class="text-blue-500 shrink-0 mt-0.5" :size="20" />
                    <div>
                        <h4 class="font-bold text-blue-800 dark:text-blue-400 text-sm">Menunggu Persetujuan Otoritas</h4>
                        <p class="text-xs text-blue-600 dark:text-blue-500 mt-0.5">Dokumen ini memerlukan otorisasi Manajer Keuangan untuk proses pemotongan anggaran kas.</p>
                    </div>
                </div>
                <div class="flex gap-2 w-full sm:w-auto shrink-0">
                    <SecondaryButton @click="showRejectModal = true" :icon="XCircle" label="Tolak Ajuan" class="!text-red-600 !border-red-200 hover:!bg-red-50 w-full sm:w-auto justify-center" />
                    <PrimaryButton @click="confirmExpense" :icon="CheckCircle2" label="Setujui & Posting Jurnal" class="!bg-emerald-600 !border-emerald-600 hover:!bg-emerald-700 w-full sm:w-auto justify-center" />
                </div>
            </div>
        </div>

        <CardWrapper class="mb-12 relative overflow-hidden bg-white dark:bg-gray-900 max-w-5xl mx-auto border border-gray-200 dark:border-gray-800 shadow-md">
            
            <div v-if="isCancelled" class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 -rotate-12 opacity-[0.08] pointer-events-none select-none flex flex-col items-center justify-center">
                <Stamp :size="180" class="text-red-600" />
                <span class="text-6xl font-black text-red-600 tracking-widest mt-2 font-mono">VOIDED</span>
            </div>
            <div v-else-if="isCompleted" class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 -rotate-12 opacity-[0.06] pointer-events-none select-none flex flex-col items-center justify-center">
                <Stamp :size="180" class="text-green-600" />
                <span class="text-6xl font-black text-green-600 tracking-widest mt-2 font-mono">POSTED</span>
            </div>

            <div class="flex flex-col sm:flex-row justify-between p-6 md:p-8 border-b border-gray-200 dark:border-gray-800 gap-6 bg-white dark:bg-gray-900">
                <div class="space-y-1">
                    <h2 class="text-2xl font-black text-gray-900 dark:text-white uppercase tracking-wider font-sans">BKK &bull; PAYMENT VOUCHER</h2>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-widest">Pengeluaran Kas & Biaya Operasional</p>
                </div>
                
                <div class="grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs bg-gray-50/50 dark:bg-gray-800/40 p-4 rounded-xl border border-gray-100 dark:border-gray-800 w-full sm:w-auto min-w-[320px] font-sans">
                    <span class="text-gray-400 uppercase font-bold text-[9px] tracking-wider self-center">No. Dokumen</span>
                    <span class="font-bold text-gray-900 dark:text-white font-mono text-sm text-right break-words">{{ expense.expense_number }}</span>
    
                    <span class="text-gray-400 uppercase font-bold text-[9px] tracking-wider self-center">Tgl. Buku</span>
                    <span class="font-bold text-gray-900 dark:text-white text-right">{{ formatDate(expense.expense_date) }}</span>
                </div>
            </div>

            <div class="p-6 md:p-8 space-y-6 bg-white dark:bg-gray-900">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 bg-gray-50 dark:bg-gray-800/20 border border-gray-200 dark:border-gray-700 rounded-xl flex items-start gap-3">
                        <Landmark :size="18" class="text-red-500 shrink-0 mt-0.5" />
                        <div class="flex flex-col">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Kredit Akun (Sumber Dana)</span>
                            <span class="text-sm font-bold text-gray-900 dark:text-white mt-1">{{ expense.cash_bank_account?.account_name }}</span>
                            <span class="text-xs text-gray-500 font-mono mt-0.5">No. Rek: {{ expense.cash_bank_account?.account_number || '-' }}</span>
                        </div>
                    </div>

                    <div class="p-4 bg-gray-50 dark:bg-gray-800/20 border border-gray-200 dark:border-gray-700 rounded-xl flex items-start gap-3">
                        <FileText :size="18" class="text-indigo-500 shrink-0 mt-0.5" />
                        <div class="flex flex-col">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Debit Akun (Pos Anggaran Biaya)</span>
                            <span class="text-sm font-bold text-gray-900 dark:text-white mt-1">{{ expense.category }}</span>
                            <span class="text-xs text-gray-500 font-mono mt-0.5">Kode COA: {{ expense.expense_account?.account_number }}</span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between p-4 bg-red-50/50 dark:bg-red-950/10 border border-red-100 dark:border-red-900 rounded-xl gap-2">
                    <span class="text-xs font-bold text-red-800 dark:text-red-400 uppercase tracking-wider pl-2">Uang Keluar Sejumlah (IDR)</span>
                    <span class="text-3xl font-black text-red-600 dark:text-red-400 font-mono pr-2 tracking-tight">{{ formatCurrency(expense.amount) }}</span>
                </div>

                <div class="border border-gray-200 dark:border-gray-700 bg-gray-50/30 dark:bg-gray-800/10 rounded-xl p-5 text-sm space-y-4">
                    <div class="flex flex-col gap-1">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Deskripsi / Keperluan Pengeluaran:</span>
                        <p class="text-gray-800 dark:text-gray-200 leading-relaxed font-medium mt-1 whitespace-pre-wrap">{{ expense.description }}</p>
                    </div>

                    <div class="flex flex-wrap gap-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <div v-if="expense.reference_number" class="text-xs font-mono text-gray-500 flex items-center gap-1.5 bg-white dark:bg-gray-800 px-2.5 py-1 rounded border border-gray-200 dark:border-gray-700 shadow-sm">
                            <FileText :size="13" /> Ref Nota: {{ expense.reference_number }}
                        </div>
                        <div v-if="expense.cost_center" class="text-xs font-bold text-indigo-700 dark:text-indigo-400 flex items-center gap-1.5 bg-indigo-50 dark:bg-indigo-950/30 px-2.5 py-1 rounded border border-indigo-100 dark:border-indigo-900 shadow-sm">
                            <Building2 :size="13" /> Pusat Biaya: {{ expense.cost_center?.code }} - {{ expense.cost_center?.name }}
                        </div>
                    </div>
                </div>

                <div v-if="isCancelled && expense.cancellation_log" class="p-4 bg-red-50 border border-red-200 rounded-xl text-sm text-red-800 dark:bg-red-950/20 dark:border-red-900/50 dark:text-red-400 flex items-start gap-2.5">
                    <AlertCircle :size="18" class="shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold uppercase tracking-wider text-xs block mb-1">Log Pembatalan Dokumen (Voided Reason):</span>
                        <p class="font-medium leading-relaxed">{{ expense.cancellation_log.cancel_reason }}</p>
                        <span class="text-[11px] opacity-70 mt-1.5 block">Dibatalkan oleh: <strong>{{ expense.cancellation_log.user?.full_name || 'System' }}</strong> pada {{ formatDate(expense.cancellation_log.created_at) }}</span>
                    </div>
                </div>

                <div v-if="expense.attachment_path" class="border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden mt-6 bg-gray-50/30 dark:bg-gray-800/10">
                    <div class="px-4 py-3 bg-gray-50 border-b text-xs font-bold text-gray-500 uppercase tracking-widest flex items-center justify-between dark:bg-gray-800/60 dark:border-gray-700">
                        <span class="flex items-center gap-2"><Paperclip :size="14"/> Lampiran Nota Digital (Audit Trail)</span>
                        <button @click="openImageViewer" class="text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 font-sans flex items-center gap-1 bg-blue-50 dark:bg-blue-900/30 px-2 py-0.5 rounded border border-blue-100 dark:border-blue-800 transition-colors">
                            <ZoomIn :size="12" /> Inspeksi
                        </button>
                    </div>
                    <div class="p-6 flex justify-center cursor-zoom-in" @click="openImageViewer">
                        <img :src="'/storage/' + expense.attachment_path" class="max-h-48 rounded shadow-sm border border-gray-200 dark:border-gray-700 object-contain max-w-full hover:opacity-90 transition-opacity" alt="Struk Pengeluaran" />
                    </div>
                </div>

                <div class="mt-12 pt-8 flex flex-col sm:flex-row justify-between sm:px-6 text-center text-xs font-bold text-gray-500 dark:text-gray-400 gap-8 sm:gap-0">
                    <div class="space-y-14">
                        <p class="uppercase tracking-wider">Disusun Oleh</p>
                        <p class="border-t border-gray-300 dark:border-gray-700 px-6 pt-1 text-gray-800 dark:text-gray-200 font-bold font-sans">{{ expense.user?.full_name || 'Sistem' }}</p>
                    </div>
                    <div class="space-y-14">
                        <p class="uppercase tracking-wider">Diperiksa / Disetujui</p>
                        <p class="border-t border-gray-300 dark:border-gray-700 px-6 pt-1 text-gray-400 italic font-normal">Manajer Keuangan</p>
                    </div>
                    <div class="space-y-14 hidden sm:block">
                        <p class="uppercase tracking-wider">Penerima Dana</p>
                        <p class="border-t border-gray-300 dark:border-gray-700 px-6 pt-1 font-normal">( .................................... )</p>
                    </div>
                </div>

            </div>
        </CardWrapper>

        <Modal :show="showImageModal" header="Inspeksi Struk / Nota Fisik" maxWidth="2xl" @close="showImageModal = false" :draggable="false">
            <div class="flex flex-col bg-gray-100 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden mt-2">
                <div class="flex justify-center items-center gap-4 bg-white dark:bg-gray-800 p-3 border-b border-gray-200 dark:border-gray-700 shadow-sm z-10">
                    <button @click="zoomOut" class="p-2 bg-gray-100 hover:bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 rounded-lg transition-colors"><ZoomOut :size="18"/></button>
                    <span class="text-xs font-mono font-bold text-gray-500 dark:text-gray-400 w-12 text-center">{{ Math.round(zoomLevel * 100) }}%</span>
                    <button @click="zoomIn" class="p-2 bg-gray-100 hover:bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 rounded-lg transition-colors"><ZoomIn :size="18"/></button>
                    <div class="w-px h-6 bg-gray-300 dark:bg-gray-600 mx-2"></div>
                    <button @click="resetZoom" class="p-2 text-blue-600 hover:bg-blue-50 dark:text-blue-400 dark:hover:bg-blue-900/30 rounded-lg text-xs font-bold flex items-center gap-1 transition-colors"><Maximize :size="14"/> Reset</button>
                </div>
                
                <div class="overflow-auto w-full h-[60vh] flex justify-center items-start bg-gray-200/50 dark:bg-gray-900/50 p-4 custom-scrollbar cursor-move relative">
                    <img 
                        :src="'/storage/' + expense.attachment_path" 
                        alt="Bukti Lampiran" 
                        class="transition-transform duration-200 ease-out shadow-sm border border-gray-300 dark:border-gray-700 bg-white"
                        :style="{ transform: `scale(${zoomLevel})`, transformOrigin: 'top center' }"
                    />
                </div>
            </div>
        </Modal>

        <Modal :show="showRejectModal" header="Tolak Ajuan Pengeluaran" maxWidth="md" @close="showRejectModal = false">
            <form @submit.prevent="executeRejectApproval" class="p-2">
                <TextareaInput v-model="rejectForm.reject_notes" label="Alasan Penolakan *" required placeholder="Catatan revisi untuk kasir..." :rows="3" :errorMessage="rejectForm.errors.reject_notes" />
                <div class="mt-6 flex justify-end gap-2">
                    <SecondaryButton label="Batal" @click="showRejectModal = false" type="button" />
                    <PrimaryButton type="submit" :icon="XCircle" label="Tolak Dokumen" :isLoading="rejectForm.processing" class="!bg-red-600 hover:!bg-red-700 !border-red-600 shadow-md" />
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 8px; height: 8px; }
.custom-scrollbar::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 4px; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
.dark .custom-scrollbar::-webkit-scrollbar-track { background: #1e293b; }
.dark .custom-scrollbar::-webkit-scrollbar-thumb { background: #334155; }
.dark .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #475569; }
</style>