<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import WorkflowActionCard from '@/Components/UI/WorkflowActionCard.vue';
import StatCard from '@/Components/Dashboard/StatCard.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardHeader from '@/Components/Card/CardHeader.vue';
import Badge from '@/Components/Badge.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';

import { 
    Boxes, 
    ArrowLeft, 
    XCircle, 
    CheckCircle2, 
    Briefcase, 
    Calendar, 
    UserCheck, 
    FileText, 
    Coins, 
    Layers, 
    AlertTriangle,
    Send,
    ExternalLink
} from 'lucide-vue-next';

const props = defineProps({
    usage: { type: Object, required: true },
    summary: { type: Object, default: () => ({}) },
});

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const getStatusBadge = (status) => {
    switch (status) {
        case 'posted':
            return { type: 'success', label: 'Terposting' };
        case 'draft':
            return { type: 'default', label: 'Draf' };
        case 'cancelled':
            return { type: 'danger', label: 'Dibatalkan (VOID)' };
        default:
            return { type: 'default', label: status };
    }
};

// Post Action
const isPosting = ref(false);
const executePost = () => {
    if (confirm(`Posting dokumen PMU ${props.usage.usage_number}? Stok barang di gudang akan langsung dipotong.`)) {
        isPosting.value = true;
        router.patch(route('admin.project-material-usages.post', props.usage.project_material_usage_id), {}, {
            onFinish: () => {
                isPosting.value = false;
            }
        });
    }
};

// Cancel Modal State
const showCancelModal = ref(false);
const cancelReason = ref('');
const isSubmittingCancel = ref(false);

const openCancelModal = () => {
    cancelReason.value = '';
    showCancelModal.value = true;
};

const executeCancel = () => {
    isSubmittingCancel.value = true;
    router.patch(route('admin.project-material-usages.cancel', props.usage.project_material_usage_id), {
        reason: cancelReason.value,
    }, {
        onSuccess: () => {
            showCancelModal.value = false;
            isSubmittingCancel.value = false;
        },
        onError: () => {
            isSubmittingCancel.value = false;
        }
    });
};
</script>

<template>
    <Head :title="`Detail PMU: ${usage.usage_number}`" />

    <AuthenticatedLayout>
        <PageHeader 
            :title="`Pemakaian Material: ${usage.usage_number}`" 
            :subtitle="`Rincian alokasi pemakaian material gudang untuk proyek '${usage.project?.name}'.`"
        >
            <div class="flex items-center gap-2">
                <Link :href="route('admin.project-material-usages.index')">
                    <SecondaryButton :icon="ArrowLeft" label="Kembali ke Daftar" />
                </Link>
            </div>
        </PageHeader>

        <div class="space-y-6">
            <!-- WORKFLOW ACTION CARD (RULE 6 DESIGN.MD) -->
            <WorkflowActionCard 
                v-if="usage.status === 'draft'"
                title="Dokumen PMU Berstatus Draf (SOP Late Numbering)"
                description="Dokumen pemakaian material ini masih berstatus draf. Stok barang di gudang belum dipotong. Anda dapat memeriksa rincian sebelum memposting dokumen untuk memotong stok dan menerbitkan nomor resmi ERP."
                variant="slate"
                :icon="FileText"
            >
                <template #actions>
                    <button 
                        @click="executePost"
                        :disabled="isPosting"
                        class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md text-xs font-semibold flex items-center gap-1.5 shadow-xs transition-colors disabled:opacity-50"
                    >
                        <Send :size="14" />
                        <span>{{ isPosting ? 'Memposting...' : 'Posting Sekarang (Potong Stok)' }}</span>
                    </button>
                    <button 
                        @click="openCancelModal"
                        class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400 border border-rose-200 dark:border-rose-900 rounded-md text-xs font-semibold flex items-center gap-1.5 transition-colors"
                    >
                        <XCircle :size="14" />
                        <span>Batalkan</span>
                    </button>
                </template>
            </WorkflowActionCard>

            <WorkflowActionCard 
                v-else-if="usage.status === 'posted'"
                title="Dokumen PMU Terposting (Stok Terpotong)"
                description="Dokumen pemakaian material telah terposting resmi ke sistem ERP. Stok barang telah dikurangi dari persediaan gudang dan biaya material telah dibebankan ke laporan Job Costing P&L proyek."
                variant="emerald"
                :icon="CheckCircle2"
            >
                <template #actions>
                    <button 
                        @click="openCancelModal"
                        class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400 border border-rose-200 dark:border-rose-900 rounded-md text-xs font-semibold flex items-center gap-1.5 transition-colors"
                    >
                        <XCircle :size="14" />
                        <span>Batalkan PMU (Stock Reversal)</span>
                    </button>
                </template>
            </WorkflowActionCard>

            <WorkflowActionCard 
                v-else-if="usage.status === 'cancelled'"
                title="Dokumen PMU Dibatalkan (VOID)"
                description="Dokumen pemakaian material ini telah dibatalkan secara resmi. Kuantitas stok barang yang sebelumnya terpotong telah dipulihkan kembali ke persediaan gudang secara otomatis."
                variant="rose"
                :icon="XCircle"
            />

            <!-- 3 METRIC CARDS -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <StatCard 
                    title="Total Biaya Material (HPP)" 
                    :value="summary?.totalCost || 0" 
                    :icon="Coins" 
                    color="orange" 
                    :isCurrency="true" 
                />
                <StatCard 
                    title="Jumlah Item Komponen" 
                    :value="`${summary?.totalItems || 0} Barang`" 
                    :icon="Boxes" 
                    color="primary" 
                />
                <StatCard 
                    title="Total Kuantitas Fisik" 
                    :value="`${Number(summary?.totalQty || 0).toLocaleString('id-ID')} Satuan`" 
                    :icon="Layers" 
                    color="blue" 
                />
            </div>

            <!-- KARTU INFORMASI DOKUMEN & PROYEK -->
            <CardWrapper>
                <CardHeader 
                    title="Informasi Dokumen & Proyek" 
                    description="Identitas dokumen pemakaian material, proyek tujuan, dan petugas pencatat."
                    :icon="FileText"
                />

                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 text-xs">
                        <div>
                            <span class="text-gray-400 block mb-0.5">Nomor PMU</span>
                            <span class="font-mono font-bold text-gray-900 dark:text-white text-sm">{{ usage.usage_number }}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block mb-0.5">Status Dokumen</span>
                            <Badge :type="getStatusBadge(usage.status).type">
                                {{ getStatusBadge(usage.status).label }}
                            </Badge>
                        </div>
                        <div>
                            <span class="text-gray-400 block mb-0.5">Tanggal Pemakaian</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ formatDate(usage.usage_date) }}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block mb-0.5">Proyek Tujuan</span>
                            <Link 
                                :href="route('admin.projects.show', usage.project_id)"
                                class="font-semibold text-sky-600 dark:text-sky-400 hover:underline flex items-center gap-1"
                            >
                                <span>{{ usage.project?.project_number }} - {{ usage.project?.name }}</span>
                                <ExternalLink :size="12" />
                            </Link>
                        </div>
                        <div>
                            <span class="text-gray-400 block mb-0.5">Klien Proyek</span>
                            <span class="font-medium text-gray-700 dark:text-gray-300">
                                {{ usage.project?.client?.client_name || '-' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-gray-400 block mb-0.5">Dicatat Oleh</span>
                            <span class="font-medium text-gray-700 dark:text-gray-300">
                                {{ usage.issuer?.name || usage.issuer?.first_name || 'System' }}
                            </span>
                        </div>
                    </div>

                    <div v-if="usage.notes" class="mt-4 pt-4 border-t border-gray-150 dark:border-gray-800">
                        <span class="text-xs text-gray-400 block mb-1">Catatan Dokumen:</span>
                        <p class="text-xs text-gray-700 dark:text-gray-300 bg-gray-50/70 dark:bg-gray-800/40 p-3 rounded-md border border-gray-200 dark:border-gray-700 whitespace-pre-line">
                            {{ usage.notes }}
                        </p>
                    </div>
                </div>
            </CardWrapper>

            <!-- KARTU RINCIAN MATERIAL -->
            <CardWrapper>
                <CardHeader 
                    title="Rincian Material & Komponen yang Digunakan" 
                    description="Daftar barang persediaan gudang beserta kuantitas dan kalkulasi HPP pemakaian."
                    :icon="Boxes"
                />

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="text-[11px] text-gray-700 dark:text-gray-300 uppercase bg-gray-50 dark:bg-gray-800/60 border-b border-gray-200 dark:border-gray-700">
                            <tr>
                                <th class="px-6 py-3 w-12 text-center">No</th>
                                <th class="px-6 py-3">Kode & Nama Material</th>
                                <th class="px-6 py-3 text-right">Kuantitas</th>
                                <th class="px-6 py-3 text-right">HPP Satuan</th>
                                <th class="px-6 py-3 text-right">Subtotal HPP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="(item, idx) in usage.items" :key="item.project_material_usage_item_id || idx" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                <td class="px-6 py-3 text-center text-gray-400 font-mono">{{ idx + 1 }}</td>
                                <td class="px-6 py-3">
                                    <span class="font-mono font-bold text-sky-600 dark:text-sky-400 block">{{ item.product?.product_code }}</span>
                                    <span class="text-gray-900 dark:text-white font-medium">{{ item.product?.product_name }}</span>
                                </td>
                                <td class="px-6 py-3 text-right font-mono font-medium text-gray-900 dark:text-white">
                                    {{ Number(item.quantity).toLocaleString('id-ID') }} {{ item.unit?.name || item.unit?.short_name || 'Unit' }}
                                </td>
                                <td class="px-6 py-3 text-right font-mono text-gray-600 dark:text-gray-400">
                                    {{ formatCurrency(item.unit_cost) }}
                                </td>
                                <td class="px-6 py-3 text-right font-mono font-bold text-gray-900 dark:text-white">
                                    {{ formatCurrency(item.subtotal) }}
                                </td>
                            </tr>
                            <tr v-if="usage.items.length === 0">
                                <td colspan="5" class="px-6 py-8 text-center text-gray-400">
                                    Tidak ada rincian material pada dokumen ini.
                                </td>
                            </tr>
                        </tbody>
                        <tfoot v-if="usage.items.length > 0">
                            <tr class="bg-gray-50 dark:bg-gray-800/80 font-bold border-t border-gray-200 dark:border-gray-700">
                                <td colspan="4" class="px-6 py-3 text-right text-gray-700 dark:text-gray-300">
                                    Total Biaya Pemakaian Material:
                                </td>
                                <td class="px-6 py-3 text-right font-mono text-base text-sky-600 dark:text-sky-400">
                                    {{ formatCurrency(usage.total_cost) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </CardWrapper>
        </div>

        <!-- MODAL CANCEL / VOID PMU -->
        <div 
            v-if="showCancelModal" 
            class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div class="bg-white dark:bg-gray-900 rounded-lg shadow-xl border border-gray-200 dark:border-gray-800 max-w-md w-full p-6 space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                        <AlertTriangle :size="20" />
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Batalkan Dokumen PMU</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Konfirmasi pembatalan pemakaian material {{ usage.usage_number }}.</p>
                    </div>
                </div>

                <div class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50 rounded-md p-3 text-xs text-amber-800 dark:text-amber-300">
                    <p class="font-medium">SOP Pembatalan & Pemulihan Stok:</p>
                    <p class="mt-1">
                        Nomor PMU <strong>{{ usage.usage_number }}</strong> akan dimutasi menjadi status VOID. Jika status saat ini terposting, seluruh kuantitas material akan dikembalikan ke stok gudang secara otomatis (*stock reversal*).
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                        Alasan Pembatalan <span class="text-rose-500">*</span>
                    </label>
                    <textarea 
                        v-model="cancelReason" 
                        rows="3" 
                        class="w-full text-xs rounded-md border border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white p-2.5 focus:ring-2 focus:ring-rose-500 focus:outline-none"
                        placeholder="Tuliskan alasan pembatalan PMU ini..."
                        required
                    ></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <SecondaryButton 
                        @click="showCancelModal = false" 
                        label="Kembali" 
                        :disabled="isSubmittingCancel"
                    />
                    <button 
                        @click="executeCancel" 
                        :disabled="isSubmittingCancel || !cancelReason.trim()"
                        class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-md shadow-xs transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-1.5"
                    >
                        <XCircle :size="14" />
                        <span>{{ isSubmittingCancel ? 'Memproses...' : 'Ya, Batalkan PMU' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
