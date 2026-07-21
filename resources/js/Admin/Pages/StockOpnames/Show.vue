<script setup>
import { ref, computed } from 'vue';
import { Head, router, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import Column from 'primevue/column';
import BackButton from '@/Components/UI/BackButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';

import { ClipboardCheck, Store, Calendar, User, Sigma, AlertTriangle, Info, Trash2, XCircle, Edit, CheckCircle, Clock } from 'lucide-vue-next';

const props = defineProps({
    stockOpname: Object,
    canApprove: Boolean
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const discrepancyItems = props.stockOpname.items.filter(i => Math.abs(i.difference) > 0);

const isCancelled = computed(() => props.stockOpname.status === 'cancelled');
const isDraft = computed(() => props.stockOpname.status === 'draft');
const isPending = computed(() => props.stockOpname.status === 'pending_approval');
const isCompleted = computed(() => props.stockOpname.status === 'completed');

const cancelForm = useForm({
    cancel_reason: ''
});

const rejectForm = useForm({
    reject_reason: ''
});

const approveForm = useForm({});

const showCancelModal = ref(false);
const showForceDeleteModal = ref(false);
const showApproveModal = ref(false);
const showRejectModal = ref(false);

const openCancelModal = () => {
    cancelForm.reset();
    showCancelModal.value = true;
};

const submitCancel = () => {
    cancelForm.delete(route('admin.stock-opnames.destroy', props.stockOpname.opname_id), {
        preserveScroll: true,
        onSuccess: () => {
            showCancelModal.value = false;
        }
    });
};

const submitApprove = () => {
    approveForm.post(route('admin.stock-opnames.approve', props.stockOpname.opname_id), {
        onSuccess: () => {
            showApproveModal.value = false;
        }
    });
};

const submitReject = () => {
    rejectForm.post(route('admin.stock-opnames.reject', props.stockOpname.opname_id), {
        onSuccess: () => {
            showRejectModal.value = false;
        }
    });
};

const executeForceDelete = () => {
    router.delete(route('admin.stock-opnames.forceDelete', props.stockOpname.opname_id), {
        onSuccess: () => {
            showForceDeleteModal.value = false;
        }
    });
};

const actionMenuItems = computed(() => {
    const items = [];

    if (isDraft.value) {
        items.push({
            label: 'Lanjutkan Input Fisik',
            icon: Edit,
            command: () => router.visit(route('admin.stock-opnames.edit', props.stockOpname.opname_id))
        });
        items.push({
            label: 'Batalkan Draft',
            icon: XCircle,
            class: 'text-red-600 dark:text-red-400',
            command: openCancelModal
        });
    } else if (isPending.value) {
        if (props.canApprove) {
            items.push({
                label: 'Setujui (Approve & Post)',
                icon: CheckCircle,
                class: 'text-emerald-600 dark:text-emerald-400 font-bold',
                command: () => { showApproveModal.value = true; }
            });
            items.push({
                label: 'Tolak Pengajuan (Reject)',
                icon: XCircle,
                class: 'text-red-600 dark:text-red-400',
                command: () => { showRejectModal.value = true; }
            });
        }
        items.push({
            label: 'Batalkan Dokumen',
            icon: Trash2,
            class: 'text-red-600 dark:text-red-400',
            command: openCancelModal
        });
    } else if (isCancelled.value) {
        items.push({
            label: 'Hapus Permanen',
            icon: Trash2,
            command: () => { showForceDeleteModal.value = true; },
            class: 'text-red-600 dark:text-red-400 font-bold'
        });
    } else {
        items.push({
            label: 'Batalkan/Reversal',
            icon: XCircle,
            class: 'text-red-600 dark:text-red-400',
            command: openCancelModal
        });
    }

    return items;
});
</script>

<template>
    <Head :title="`Detail Opname ${stockOpname.opname_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Lembar Opname: ${stockOpname.opname_number}`" subtitle="Rincian penyesuaian stok dan nilai jurnal akuntansi yang tercipta.">
            <div class="flex items-center gap-2">
                <ActionMenu :items="actionMenuItems" label="Opsi" />
                <BackButton :href="route('admin.stock-opnames.index')" label="Kembali ke Riwayat" />
            </div>
        </PageHeader>

        <!-- Banner Status Pending Approval -->
        <div v-if="isPending" class="mb-6 bg-indigo-50 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-900/50 p-4 rounded-lg flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex items-start gap-3 flex-1">
                <Clock class="text-indigo-500 shrink-0 mt-0.5" />
                <div>
                    <h4 class="font-bold text-indigo-900 dark:text-indigo-300 text-sm">Stock Opname Menunggu Approval Manajer</h4>
                    <p class="text-xs text-indigo-700 dark:text-indigo-400 mt-0.5">Hasil hitung fisik telah diajukan dan sedang menunggu verifikasi/persetujuan Manajer. Stock Freeze tetap aktif.</p>
                </div>
            </div>
            <div v-if="canApprove" class="flex items-center gap-2">
                <SecondaryButton label="Tolak" @click="showRejectModal = true" severity="danger" :icon="XCircle" class="!text-xs" />
                <PrimaryButton label="Setujui & Post Jurnal" @click="showApproveModal = true" :icon="CheckCircle" class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 !text-xs" />
            </div>
        </div>

        <!-- Banner Status Cancelled -->
        <div v-if="isCancelled" class="mb-6 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-900/50 p-4 rounded-lg flex flex-col md:flex-row items-start gap-4">
            <div class="flex items-start gap-3 flex-1">
                <XCircle class="text-red-500 shrink-0 mt-0.5" />
                <div>
                    <h4 class="font-bold text-red-800 dark:text-red-400 text-sm">Stock Opname Dibatalkan (Void)</h4>
                    <p class="text-xs text-red-700 dark:text-red-300 mt-0.5">Dokumen ini telah divoid. Penyesuaian stok telah dikembalikan dan jurnal terkait telah di-reverse otomatis.</p>
                    
                    <div v-if="stockOpname.cancellation_log" class="mt-3 bg-white/70 dark:bg-slate-900/70 p-3 rounded-md border border-red-100 dark:border-red-900/50 text-xs">
                        <div class="grid grid-cols-[100px_1fr] gap-1">
                            <span class="text-red-800/70 dark:text-red-400/70 font-medium">Dibatalkan Oleh:</span>
                            <span class="text-red-900 dark:text-red-300 font-bold">{{ stockOpname.cancellation_log.user?.full_name || 'Sistem' }}</span>
                            
                            <span class="text-red-800/70 dark:text-red-400/70 font-medium">Tanggal Batal:</span>
                            <span class="text-red-900 dark:text-red-300">{{ new Date(stockOpname.cancellation_log.created_at).toLocaleString('id-ID') }}</span>
                            
                            <span class="text-red-800/70 dark:text-red-400/70 font-medium">Alasan:</span>
                            <span class="text-red-900 dark:text-red-300 italic">"{{ stockOpname.cancellation_log.cancel_reason }}"</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Banner Status Draft -->
        <div v-if="isDraft" class="mb-6 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50 p-4 rounded-lg flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex items-start gap-3 flex-1">
                <AlertTriangle class="text-amber-500 shrink-0 mt-0.5" />
                <div>
                    <h4 class="font-bold text-amber-800 dark:text-amber-400 text-sm">Stock Opname Belum Selesai (Draft)</h4>
                    <p class="text-xs text-amber-700 dark:text-amber-300 mt-0.5">Dokumen ini masih dalam status draft dan Stock Freeze sedang aktif. Jurnal dan selisih stok belum terhitung.</p>
                </div>
            </div>
            <Link :href="route('admin.stock-opnames.edit', stockOpname.opname_id)">
                <PrimaryButton label="Lanjutkan Input Fisik" :icon="Edit" />
            </Link>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            
            <div class="lg:col-span-1 space-y-6">
                
                <div v-if="isCompleted" class="p-4 bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-900/50 rounded-lg flex items-start gap-3">
                    <Info class="text-sky-500 shrink-0 mt-0.5" :size="18" />
                    <div>
                        <h4 class="text-xs font-bold text-sky-800 dark:text-sky-400">Informasi Jurnal Otomatis</h4>
                        <p class="text-xs text-sky-700 dark:text-sky-300 mt-1 leading-relaxed">
                            Selisih lebih dicatat sebagai pendapatan lain-lain, sedangkan selisih kurang dibebankan sebagai kerugian selisih stok sesuai metode <strong>Average Cost</strong> saat snapshot dibuat.
                        </p>
                    </div>
                </div>
                
                <CardWrapper class="p-5">
                    <div class="flex items-center gap-2 mb-4 border-b pb-2.5 dark:border-slate-800">
                        <ClipboardCheck class="text-sky-500" :size="18"/>
                        <h3 class="font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider text-xs">Header Dokumen</h3>
                    </div>

                    <div class="space-y-4 text-xs">
                        <div class="flex items-start gap-3">
                            <Calendar class="text-slate-400 mt-0.5" :size="16" />
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-0.5">Tanggal Pelaksanaan</p>
                                <p class="font-semibold text-slate-900 dark:text-white">{{ formatDate(stockOpname.opname_date) }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <Store class="text-slate-400 mt-0.5" :size="16" />
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-0.5">Lokasi Gudang</p>
                                <p class="font-semibold text-slate-900 dark:text-white">{{ stockOpname.branch?.name || 'Kantor Pusat (HQ)' }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <User class="text-slate-400 mt-0.5" :size="16" />
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-0.5">Petugas Input</p>
                                <p class="font-semibold text-slate-900 dark:text-white">{{ stockOpname.user?.full_name || 'Sistem' }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <ClipboardCheck class="text-slate-400 mt-0.5" :size="16" />
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-0.5">Status Dokumen</p>
                                <p class="font-semibold">
                                    <span v-if="isDraft" class="text-amber-600 dark:text-amber-400">Draft (Stock Freeze)</span>
                                    <span v-else-if="isPending" class="text-indigo-600 dark:text-indigo-400">Pending Approval</span>
                                    <span v-else-if="isCancelled" class="text-red-600 dark:text-red-400">Cancelled (Void)</span>
                                    <span v-else class="text-emerald-600 dark:text-emerald-400">Completed (Posted)</span>
                                </p>
                            </div>
                        </div>
                    </div>
                </CardWrapper>

                <CardWrapper class="p-5" :class="stockOpname.total_adjustment_value === 0 ? 'bg-slate-50 dark:bg-slate-850/50' : (stockOpname.total_adjustment_value > 0 ? 'bg-emerald-50 border-emerald-200 dark:bg-emerald-950/20' : 'bg-red-50 border-red-200 dark:bg-red-950/20')">
                    <div class="flex items-center gap-2 mb-2">
                        <Sigma :size="18" :class="stockOpname.total_adjustment_value === 0 ? 'text-slate-500' : (stockOpname.total_adjustment_value > 0 ? 'text-emerald-500' : 'text-red-500')" />
                        <h3 class="font-bold uppercase tracking-wider text-xs" :class="stockOpname.total_adjustment_value === 0 ? 'text-slate-700 dark:text-slate-300' : (stockOpname.total_adjustment_value > 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-700 dark:text-red-400')">
                            Nilai Penyesuaian (Jurnal)
                        </h3>
                    </div>
                    <p class="text-2xl font-mono font-black mt-2" :class="stockOpname.total_adjustment_value === 0 ? 'text-slate-900 dark:text-white' : (stockOpname.total_adjustment_value > 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-700 dark:text-red-400')">
                        {{ formatCurrency(Math.abs(stockOpname.total_adjustment_value)) }}
                    </p>
                    <p class="text-[10px] font-bold mt-2 px-2 py-0.5 rounded-md w-fit uppercase" :class="stockOpname.total_adjustment_value === 0 ? 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-300' : (stockOpname.total_adjustment_value > 0 ? 'bg-emerald-200 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300' : 'bg-red-200 text-red-800 dark:bg-red-900/50 dark:text-red-300')">
                        {{ stockOpname.total_adjustment_value === 0 ? 'Balance' : (stockOpname.total_adjustment_value > 0 ? 'SURPLUS / GAIN' : 'DEFISIT / LOSS') }}
                    </p>
                </CardWrapper>

                <div v-if="stockOpname.notes" class="p-4 bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900/40 rounded-lg">
                    <p class="text-[10px] font-bold text-amber-700 dark:text-amber-400 uppercase tracking-widest mb-1 flex items-center gap-1.5"><AlertTriangle :size="14" /> Catatan Dokumen</p>
                    <p class="text-xs text-amber-800 dark:text-amber-300 leading-relaxed whitespace-pre-line">{{ stockOpname.notes }}</p>
                </div>
            </div>

            <div class="lg:col-span-2">
                <CardWrapper class="p-5 h-full">
                    <div class="flex items-center justify-between mb-4 border-b pb-2.5 dark:border-slate-800">
                        <h3 class="font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider text-xs flex items-center gap-2">
                            <AlertTriangle class="text-amber-500" :size="16" /> Rincian Ketidaksesuaian Fisik (Discrepancy)
                        </h3>
                    </div>

                    <div v-if="discrepancyItems.length === 0" class="flex flex-col items-center justify-center py-16 text-center border border-dashed rounded-lg border-emerald-300 bg-emerald-50 dark:bg-emerald-950/10 dark:border-emerald-900">
                        <ClipboardCheck :size="40" class="text-emerald-400 mb-2" />
                        <h4 class="font-bold text-emerald-700 dark:text-emerald-400 text-sm">Pengecekan Sempurna!</h4>
                        <p class="text-xs text-emerald-600 dark:text-emerald-500 mt-0.5">Tidak ditemukan selisih barang pada proses opname ini.</p>
                    </div>

                    <DataTable v-else :value="discrepancyItems" dataKey="opname_item_id" :paginator="false" class="text-xs">
                        <Column header="Produk">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-bold text-slate-900 dark:text-slate-100">{{ data.product?.product_name }}</span>
                                    <span class="text-[10px] font-mono text-slate-400">{{ data.product?.product_code }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column header="Sistem" align="center">
                            <template #body="{ data }"><span class="text-slate-500 font-mono font-medium">{{ data.system_qty }}</span></template>
                        </Column>
                        <Column header="Fisik" align="center">
                            <template #body="{ data }"><span class="font-mono font-bold text-slate-900 dark:text-white">{{ data.physical_qty }}</span></template>
                        </Column>
                        <Column header="Selisih Qty" align="center">
                            <template #body="{ data }">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-mono font-bold" :class="data.difference < 0 ? 'text-red-600 bg-red-50 dark:bg-red-950/40 dark:text-red-400' : (data.difference > 0 ? 'text-emerald-600 bg-emerald-50 dark:bg-emerald-950/40 dark:text-emerald-400' : 'text-slate-500 bg-slate-100 dark:bg-slate-800')">
                                    {{ data.difference > 0 ? '+' : '' }}{{ data.difference }} {{ data.product?.unit?.name }}
                                </span>
                            </template>
                        </Column>
                        <Column header="HPP/Unit" align="right">
                            <template #body="{ data }"><span class="text-slate-500 font-mono text-[11px]">{{ formatCurrency(data.cost_per_unit) }}</span></template>
                        </Column>
                        <Column header="Nilai Selisih" align="right">
                            <template #body="{ data }">
                                <span class="font-mono font-bold" :class="data.adjustment_value < 0 ? 'text-red-600 dark:text-red-400' : (data.adjustment_value > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-600')">
                                    {{ data.adjustment_value > 0 ? '+' : '' }}{{ formatCurrency(data.adjustment_value) }}
                                </span>
                            </template>
                        </Column>
                    </DataTable>

                </CardWrapper>
            </div>

        </div>

        <!-- Approval Responsive BottomSheet -->
        <BottomSheet :show="showApproveModal" header="Setujui & Post Jurnal Stock Opname" maxWidth="32rem" @close="showApproveModal = false">
            <div class="space-y-3 text-xs text-slate-600 dark:text-slate-400">
                <div class="flex items-start gap-3 p-3 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900/50 rounded-md text-emerald-800 dark:text-emerald-300">
                    <CheckCircle :size="18" class="shrink-0 mt-0.5" />
                    <p>
                        Dengan menyetujui dokumen ini, kuantitas stok fisik gudang akan diperbarui dan <strong>Jurnal Akuntansi Penyesuaian Persediaan</strong> akan diposting otomatis.
                    </p>
                </div>
            </div>

            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showApproveModal = false" :disabled="approveForm.processing" />
                    <PrimaryButton 
                        label="Setujui & Posting" 
                        @click="submitApprove" 
                        :icon="CheckCircle" 
                        :isLoading="approveForm.processing"
                        class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600"
                    />
                </div>
            </template>
        </BottomSheet>

        <!-- Rejection Responsive BottomSheet -->
        <BottomSheet :show="showRejectModal" header="Tolak Pengajuan Stock Opname" maxWidth="32rem" @close="showRejectModal = false">
            <div class="space-y-4">
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    Dokumen akan dikembalikan ke status <strong>Draft</strong> agar staf gudang dapat melakukan penghitungan ulang fisik.
                </p>

                <form @submit.prevent="submitReject" id="rejectForm">
                    <TextareaInput 
                        v-model="rejectForm.reject_reason" 
                        label="Alasan Penolakan *" 
                        placeholder="Contoh: Hasil selisih terlalu besar, mohon dihitung ulang pada rak B3..." 
                        :rows="3"
                        :errorMessage="rejectForm.errors.reject_reason"
                        required
                    />
                </form>
            </div>

            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Tutup" @click="showRejectModal = false" :disabled="rejectForm.processing" />
                    <PrimaryButton 
                        form="rejectForm"
                        type="submit" 
                        label="Konfirmasi Tolak" 
                        :icon="XCircle"
                        :isLoading="rejectForm.processing"
                        class="!bg-red-600 hover:!bg-red-700 !border-red-600"
                    />
                </div>
            </template>
        </BottomSheet>

        <!-- Cancellation Responsive BottomSheet -->
        <BottomSheet :show="showCancelModal" header="Batalkan Stock Opname (Void)" maxWidth="32rem" @close="showCancelModal = false">
            <div class="space-y-4">
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    Tindakan ini akan membatalkan dokumen <strong>#{{ stockOpname.opname_number }}</strong>, mengembalikan kuantitas stok fisik, dan melakukan <strong>Reversal Jurnal Akuntansi</strong>.
                </p>

                <form @submit.prevent="submitCancel" id="cancelForm">
                    <TextareaInput 
                        v-model="cancelForm.cancel_reason" 
                        label="Alasan Pembatalan *" 
                        placeholder="Contoh: Kesalahan fisik lapangan / dokumen ganda..." 
                        :rows="3"
                        :errorMessage="cancelForm.errors.cancel_reason"
                        required
                    />
                </form>
            </div>

            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Tutup" @click="showCancelModal = false" :disabled="cancelForm.processing" />
                    <PrimaryButton 
                        form="cancelForm"
                        type="submit" 
                        label="Konfirmasi Pembatalan" 
                        :icon="XCircle"
                        :isLoading="cancelForm.processing"
                        class="!bg-red-600 hover:!bg-red-700 !border-red-600"
                    />
                </div>
            </template>
        </BottomSheet>

        <!-- Force Delete Responsive BottomSheet -->
        <BottomSheet :show="showForceDeleteModal" header="Hapus Permanen Dokumen" maxWidth="32rem" @close="showForceDeleteModal = false">
            <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                Apakah Anda yakin ingin menghapus secara permanen dokumen Stock Opname <strong>#{{ stockOpname.opname_number }}</strong> dari database? Tindakan ini bersifat ireversibel.
            </p>

            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showForceDeleteModal = false" />
                    <PrimaryButton 
                        label="Hapus Permanen" 
                        @click="executeForceDelete" 
                        :icon="Trash2" 
                        class="!bg-red-600 hover:!bg-red-700 !border-red-600"
                    />
                </div>
            </template>
        </BottomSheet>

    </AuthenticatedLayout>
</template>
