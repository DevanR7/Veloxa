<script setup>
import { ref, computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DangerButton from '@/Components/UI/DangerButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import WorkflowActionCard from '@/Components/UI/WorkflowActionCard.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import InputNumber from 'primevue/inputnumber';
import Badge from '@/Components/Badge.vue';

import { 
    ClipboardList, 
    Edit, 
    Trash2, 
    CheckCircle2, 
    XCircle, 
    PlayCircle, 
    Send, 
    Clock, 
    Building2, 
    Package, 
    Calendar, 
    User, 
    Layers, 
    Boxes, 
    FileText, 
    Printer,
    AlertCircle,
    Check,
    FileEdit,
    Coins,
    RotateCcw
} from 'lucide-vue-next';

const props = defineProps({
    order: Object,
});

const toast = useToast();

const isDraft = computed(() => props.order.status === 'draft');
const isWaitingApproval = computed(() => props.order.status === 'waiting_approval');
const isApproved = computed(() => props.order.status === 'approved');
const isInProgress = computed(() => props.order.status === 'in_progress');
const isCompleted = computed(() => props.order.status === 'completed');
const isCancelled = computed(() => props.order.status === 'cancelled');
const isVoid = computed(() => props.order.status === 'void' || props.order.status === 'cancelled');

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
};

const formatNumber = (val) => {
    return Number(val || 0).toLocaleString('id-ID', { maximumFractionDigits: 4 });
};

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const costPerUnit = computed(() => {
    const total = Number(props.order.total_cost) || 0;
    const qty = Number(props.order.quantity) || 1;
    return qty > 0 ? total / qty : 0;
});

const showStatusModal = ref(false);
const targetStatus = ref('');
const statusModalTitle = ref('');
const statusModalDescription = ref('');
const statusReason = ref('');

const openStatusModal = (status, title, desc) => {
    targetStatus.value = status;
    statusModalTitle.value = title;
    statusModalDescription.value = desc;
    statusReason.value = '';
    showStatusModal.value = true;
};

const isSubmittingStatus = ref(false);

const executeStatusChange = () => {
    if (isSubmittingStatus.value) return;
    isSubmittingStatus.value = true;
    router.patch(route('admin.production-orders.status', props.order.id), {
        action: targetStatus.value,
        reason: statusReason.value
    }, {
        preserveScroll: true,
        onSuccess: () => {
            showStatusModal.value = false;
        },
        onFinish: () => {
            isSubmittingStatus.value = false;
        }
    });
};

// Modal Selesaikan Produksi
const showCompleteModal = ref(false);
const actualQuantitiesForm = useForm({
    status: 'completed',
    actual_quantities: {}
});

const openCompleteModal = () => {
    const map = {};
    props.order.items?.forEach(item => {
        map[item.id] = Number(item.planned_quantity);
    });
    actualQuantitiesForm.actual_quantities = map;
    showCompleteModal.value = true;
};

const submitCompleteProduction = () => {
    actualQuantitiesForm.transform((data) => ({
        ...data,
        action: 'complete',
    })).patch(route('admin.production-orders.status', props.order.id), {
        preserveScroll: true,
        onSuccess: () => {
            showCompleteModal.value = false;
        }
    });
};

// Modal Hapus SPK
const showDeleteModal = ref(false);
const isDeleting = ref(false);

const executeDelete = () => {
    if (isDeleting.value) return;
    isDeleting.value = true;
    router.delete(route('admin.production-orders.destroy', props.order.id), {
        onSuccess: () => {
            showDeleteModal.value = false;
        },
        onFinish: () => {
            isDeleting.value = false;
        }
    });
};

const printOrder = () => {
    window.print();
};

const actionMenuItems = computed(() => {
    const items = [];

    if (isDraft.value && props.order.can_edit !== false) {
        items.push({
            label: 'Edit Draf SPK',
            icon: Edit,
            command: () => router.visit(route('admin.production-orders.edit', props.order.id))
        });
    }

    items.push({
        label: 'Cetak Lembar SPK',
        icon: Printer,
        command: printOrder
    });

    if (isWaitingApproval.value && ($can('submit-production-orders') || $can('edit-production-orders') || $can('update-status-production-orders'))) {
        items.push({
            label: 'Tarik Pengajuan (Kembali ke Draf)',
            icon: RotateCcw,
            command: () => openStatusModal(
                'draft', 
                'Tarik Kembali Pengajuan?', 
                'Apakah Anda yakin ingin menarik kembali pengajuan persetujuan ini dan mengubah status dokumen menjadi Draf?'
            )
        });
    }

    if (isDraft.value || isWaitingApproval.value || isApproved.value || isInProgress.value || isCompleted.value || props.order.status === 'rejected') {
        items.push({
            label: 'Void / Batalkan SPK',
            icon: XCircle,
            class: 'text-red-600 dark:text-red-400',
            command: () => openStatusModal(
                'void', 
                'Void Perintah Produksi?', 
                'Apakah Anda yakin ingin membatalkan SPK ini secara permanen? Jika statusnya sudah selesai, maka stok akan direversal otomatis.'
            )
        });
    }

    if (isVoid.value) {
        items.push({
            label: 'Hapus Dokumen',
            icon: Trash2,
            class: 'text-red-600 dark:text-red-400 font-semibold',
            command: () => { showDeleteModal.value = true; }
        });
    }

    return items;
});
</script>

<template>
    <Head :title="`SPK Produksi: ${order.po_number}`" />

    <AuthenticatedLayout>
        <div class="print:hidden">
            <PageHeader 
                :title="`Perintah Produksi: ${order.po_number}`" 
                subtitle="Detail Surat Perintah Kerja (SPK), alokasi bahan baku komponen, dan konversi barang jadi."
            >
                <div class="flex items-center gap-2">
                    <ActionMenu :items="actionMenuItems" label="Opsi" />
                    <BackButton :href="route('admin.production-orders.index')" />
                </div>
            </PageHeader>
        </div>

        <div class="space-y-6">
            
            <!-- WORKFLOW ACTION CARD (RULE 6 IN DESIGN.MD) -->
            <div class="print:hidden">
                <!-- DRAFT STATUS -->
                <WorkflowActionCard 
                    v-if="isDraft"
                    title="Draf Surat Perintah Kerja (SPK)"
                    description="SPK produksi baru disusun sebagai draf. Periksa alokasi kebutuhan bahan baku dan ajukan dokumen untuk diverifikasi serta disetujui supervisor."
                    variant="slate"
                    :icon="FileEdit"
                >
                    <template #actions>
                        <PrimaryButton 
                            v-if="$can('update-status-production-orders') || $can('submit-production-orders') || $can('edit-production-orders')"
                            @click="openStatusModal(
                                'waiting_approval', 
                                'Ajukan SPK untuk Persetujuan?', 
                                'Dokumen SPK akan dikirimkan ke supervisor untuk diverifikasi sebelum proses kerja fisik dimulai.'
                            )" 
                            :icon="Send" 
                            label="Ajukan Persetujuan" 
                            class="!bg-sky-600 !border-sky-600 hover:!bg-sky-700 shadow-sm w-full sm:w-auto justify-center" 
                        />
                    </template>
                </WorkflowActionCard>

                <!-- WAITING APPROVAL STATUS -->
                <WorkflowActionCard 
                    v-else-if="isWaitingApproval"
                    title="Menunggu Persetujuan Supervisor"
                    description="SPK telah diajukan dan sedang menunggu verifikasi supervisor. Setujui dokumen untuk memulai proses pengerjaan produksi fisik di lantai pabrik/gudang."
                    variant="amber"
                    :icon="Clock"
                >
                    <template #actions>
                        <div class="w-full md:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                            <PrimaryButton 
                                v-if="$can('approve-production-orders')"
                                @click="openStatusModal(
                                    'approve', 
                                    'Setujui SPK?', 
                                    'Setujui dokumen ini agar siap untuk mulai dikerjakan (Posting).'
                                )" 
                                :icon="CheckCircle2" 
                                label="Setujui" 
                                class="!bg-emerald-600 !border-emerald-600 hover:!bg-emerald-700 shadow-sm w-full sm:w-auto justify-center"
                            />
                            <SecondaryButton 
                                v-if="$can('reject-production-orders')"
                                @click="openStatusModal(
                                    'reject', 
                                    'Tolak SPK?', 
                                    'Apakah Anda yakin ingin menolak SPK produksi ini?'
                                )" 
                                :icon="XCircle" 
                                label="Tolak SPK" 
                                class="!text-rose-600 !border-rose-200 hover:!bg-rose-50 w-full sm:w-auto justify-center"
                            />
                        </div>
                    </template>
                </WorkflowActionCard>

                <!-- APPROVED STATUS -->
                <WorkflowActionCard 
                    v-else-if="isApproved"
                    title="SPK Disetujui (Menunggu Posting)"
                    description="SPK produksi telah disetujui. Posting (mulai pengerjaan) jika pekerjaan di lantai pabrik siap dilakukan."
                    variant="emerald"
                    :icon="CheckCircle2"
                >
                    <template #actions>
                        <PrimaryButton 
                            v-if="$can('post-production-orders')"
                            @click="openStatusModal(
                                'post', 
                                'Posting & Mulai Produksi?', 
                                'Status akan berubah menjadi In Progress dan tim produksi dapat mulai mengerjakan perakitan barang fisik.'
                            )" 
                            :icon="PlayCircle" 
                            label="Posting (In Progress)" 
                            class="!bg-amber-600 !border-amber-600 hover:!bg-amber-700 shadow-sm w-full sm:w-auto justify-center"
                        />
                    </template>
                </WorkflowActionCard>

                <!-- IN PROGRESS STATUS -->
                <WorkflowActionCard 
                    v-else-if="isInProgress"
                    title="Proses Produksi Sedang Berjalan"
                    description="Pengerjaan manufaktur sedang berlangsung. Setelah seluruh proses fisik selesai, lakukan finalisasi untuk mencatat kuantitas bahan riil dan menambah stok barang jadi."
                    variant="sky"
                    :icon="PlayCircle"
                >
                    <template #actions>
                        <PrimaryButton 
                            v-if="$can('post-production-orders')"
                            @click="openCompleteModal" 
                            :icon="CheckCircle2" 
                            label="Selesaikan Produksi & Update Stok" 
                            class="!bg-emerald-600 !border-emerald-600 hover:!bg-emerald-700 shadow-sm w-full sm:w-auto justify-center" 
                        />
                    </template>
                </WorkflowActionCard>

                <!-- COMPLETED STATUS -->
                <WorkflowActionCard 
                    v-else-if="isCompleted"
                    title="Produksi Selesai (Stok & Jurnal Terupdate)"
                    description="Seluruh proses manufaktur telah selesai. Kuantitas barang jadi telah ditambahkan ke persediaan gudang dan pemakaian bahan baku telah dikurangkan dari stok secara otomatis."
                    variant="emerald"
                    :icon="CheckCircle2"
                />

                <!-- REJECTED STATUS -->
                <WorkflowActionCard 
                    v-else-if="order.status === 'rejected'"
                    title="Surat Perintah Kerja Ditolak"
                    description="Dokumen SPK ini telah ditolak oleh Supervisor."
                    variant="rose"
                    :icon="XCircle"
                >
                    <div v-if="order.rejection_reason" class="mt-3 p-3 bg-rose-50 dark:bg-rose-900/20 border border-rose-100 dark:border-rose-900/30 rounded-lg text-xs">
                        <strong class="text-rose-700 dark:text-rose-400 block mb-1">Catatan Penolakan:</strong>
                        <span class="text-rose-600 dark:text-rose-300">{{ order.rejection_reason }}</span>
                    </div>
                </WorkflowActionCard>

                <!-- VOID STATUS -->
                <WorkflowActionCard 
                    v-else-if="isVoid"
                    title="Surat Perintah Kerja Dibatalkan (Void)"
                    description="Dokumen SPK ini telah dibatalkan (Void). Jika sebelumnya statusnya sudah selesai, maka seluruh mutasi stok bahan baku dan barang jadi telah direversal otomatis oleh sistem."
                    variant="slate"
                    :icon="XCircle"
                />
            </div>

            <!-- SUMMARY KEY METRICS CARDS -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex flex-col justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Nomor SPK Produksi</p>
                    <p class="text-lg font-bold font-mono text-gray-900 dark:text-white mt-1">{{ order.po_number }}</p>
                    <p class="text-[11px] text-gray-400 font-mono">Tgl: {{ formatDate(order.start_date) }}</p>
                </div>

                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex flex-col justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Target Kuantitas</p>
                    <p class="text-lg font-bold font-mono text-sky-600 dark:text-sky-400 mt-1">
                        {{ formatNumber(order.quantity) }} {{ order.product?.unit?.name || 'Unit' }}
                    </p>
                    <p class="text-[11px] text-gray-400">Produk Hasil Jadi</p>
                </div>

                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex flex-col justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Biaya Bahan (HPP)</p>
                    <p class="text-lg font-bold font-mono text-gray-900 dark:text-white mt-1">
                        {{ formatCurrency(order.total_cost) }}
                    </p>
                    <p class="text-[11px] text-gray-400">Kalkulasi bahan baku</p>
                </div>

                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex flex-col justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Estimasi HPP Per Unit</p>
                    <p class="text-lg font-bold font-mono text-emerald-600 dark:text-emerald-400 mt-1">
                        {{ formatCurrency(costPerUnit) }}
                    </p>
                    <p class="text-[11px] text-emerald-600 dark:text-emerald-400 font-medium">HPP Pokok Satuan</p>
                </div>
            </div>

            <!-- DETAIL INFORMATION CARD -->
            <CardWrapper>
                <CardSection title="Rincian Surat Perintah Kerja (SPK)" :icon="FileText">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-y-5 gap-x-8 text-xs">
                        <div>
                            <span class="text-gray-500 font-medium uppercase tracking-wider text-[10px]">Produk Jadi Target:</span>
                            <div class="font-bold text-gray-900 dark:text-white text-sm mt-1 flex items-center gap-1.5">
                                <Package :size="16" class="text-sky-500 shrink-0" />
                                <span>{{ order.product?.product_name }}</span>
                            </div>
                            <span class="text-[11px] text-gray-400 font-mono">Kode: {{ order.product?.product_code || '-' }}</span>
                        </div>

                        <div>
                            <span class="text-gray-500 font-medium uppercase tracking-wider text-[10px]">Formula BOM Referensi:</span>
                            <div class="font-semibold text-purple-700 dark:text-purple-300 mt-1 flex items-center gap-1.5">
                                <Layers :size="15" class="text-purple-500 shrink-0" />
                                <span class="text-xs">{{ order.bill_of_material?.name || 'Formula Manual (Tanpa BOM)' }}</span>
                            </div>
                        </div>

                        <div>
                            <span class="text-gray-500 font-medium uppercase tracking-wider text-[10px]">Cabang / Lokasi Pabrik:</span>
                            <div class="font-semibold text-gray-800 dark:text-gray-200 mt-1 flex items-center gap-1.5">
                                <Building2 :size="15" class="text-gray-400 shrink-0" />
                                <span class="text-xs">{{ order.branch?.name || 'Kantor Pusat / Gudang Utama (HQ)' }}</span>
                            </div>
                        </div>

                        <div>
                            <span class="text-gray-500 font-medium uppercase tracking-wider text-[10px]">Tanggal Mulai Produksi:</span>
                            <div class="font-semibold text-gray-800 dark:text-gray-200 mt-1 font-mono text-xs">
                                {{ formatDate(order.start_date) }}
                            </div>
                        </div>

                        <div>
                            <span class="text-gray-500 font-medium uppercase tracking-wider text-[10px]">Tanggal Selesai Produksi:</span>
                            <div class="font-semibold mt-1 font-mono text-xs" :class="order.completion_date ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400 italic'">
                                {{ formatDate(order.completion_date) }}
                            </div>
                        </div>

                        <div>
                            <span class="text-gray-500 font-medium uppercase tracking-wider text-[10px]">Dibuat & Diverifikasi:</span>
                            <div class="font-medium text-gray-800 dark:text-gray-200 mt-1 flex items-center gap-1">
                                <User :size="13" class="text-gray-400" />
                                <span>{{ order.created_by?.full_name || order.createdBy?.full_name || order.created_by?.username || order.createdBy?.username || 'Admin' }}</span>
                            </div>
                            <div v-if="order.approved_by?.full_name || order.approvedBy?.full_name" class="text-[11px] text-emerald-600 dark:text-emerald-400 mt-0.5 flex items-center gap-1 font-semibold">
                                <Check :size="12" /> Disetujui: {{ order.approved_by?.full_name || order.approvedBy?.full_name }}
                            </div>
                        </div>

                        <div v-if="order.notes" class="md:col-span-3 pt-2">
                            <span class="text-gray-500 font-medium uppercase tracking-wider text-[10px]">Catatan & Instruksi Kerja:</span>
                            <div class="bg-gray-50 dark:bg-gray-800/60 p-3 rounded-md border border-gray-200 dark:border-gray-700 text-xs text-gray-700 dark:text-gray-300 mt-1 leading-relaxed">
                                {{ order.notes }}
                            </div>
                        </div>
                    </div>
                </CardSection>

                <!-- SECTION: MATERIAL BREAKDOWN -->
                <CardSection title="Rincian Pemakaian Bahan Baku & Biaya HPP" :icon="Boxes">
                    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-md">
                        <table class="w-full text-xs text-left">
                            <thead class="text-[11px] font-bold uppercase bg-gray-50 dark:bg-gray-800/80 border-b border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300">
                                <tr>
                                    <th class="px-4 py-3 w-12 text-center">#</th>
                                    <th class="px-4 py-3">Nama Bahan Baku</th>
                                    <th class="px-4 py-3 text-right">Kuantitas Rencana</th>
                                    <th class="px-4 py-3 text-right">Kuantitas Realisasi</th>
                                    <th class="px-4 py-3 text-center">Satuan</th>
                                    <th class="px-4 py-3 text-right">Biaya Satuan HPP</th>
                                    <th class="px-4 py-3 text-right">Subtotal Biaya</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="(item, index) in order.items" :key="item.id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/40">
                                    <td class="px-4 py-3 text-center text-gray-400 font-mono font-medium">
                                        {{ index + 1 }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-gray-900 dark:text-white">
                                            {{ item.product?.product_name }}
                                        </div>
                                        <span class="text-[10px] text-gray-400 font-mono">
                                            {{ item.product?.product_code || '-' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono font-semibold text-gray-700 dark:text-gray-300">
                                        {{ formatNumber(item.planned_quantity) }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono font-bold" :class="order.status === 'completed' ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400'">
                                        {{ order.status === 'completed' ? formatNumber(item.actual_quantity) : '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-center text-gray-600 dark:text-gray-300">
                                        {{ item.unit?.name || 'Unit' }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono text-gray-600 dark:text-gray-300">
                                        {{ order.status === 'completed' ? formatCurrency(item.unit_cost) : '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono font-bold text-gray-900 dark:text-white">
                                        {{ order.status === 'completed' ? formatCurrency(item.total_cost) : '-' }}
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="bg-gray-50/80 dark:bg-gray-800/80 font-bold border-t border-gray-200 dark:border-gray-700 text-gray-900 dark:text-white">
                                    <td colspan="6" class="px-4 py-3 text-right text-xs uppercase tracking-wider">
                                        Total Biaya Bahan Baku (HPP):
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm text-sky-600 dark:text-sky-400 font-mono font-black">
                                        {{ formatCurrency(order.total_cost) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- APPROVAL HISTORY -->
            <CardWrapper v-if="order.approvals && order.approvals.length > 0">
                <CardSection title="Riwayat Persetujuan (Approval Logs)" :icon="Clock">
                    <div class="space-y-4">
                        <div v-for="approval in order.approvals" :key="approval.approval_id" class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-100 dark:border-gray-800 text-sm">
                            <div class="flex items-center gap-2 mb-2 font-bold">
                                <span v-if="approval.status === 'approved'" class="text-emerald-600"><CheckCircle2 :size="16" class="inline" /> Disetujui</span>
                                <span v-else-if="approval.status === 'rejected'" class="text-rose-600"><XCircle :size="16" class="inline" /> Ditolak</span>
                                <span class="text-gray-500">oleh {{ approval.approver?.full_name || 'System' }}</span>
                            </div>
                            <p class="text-xs text-gray-500 mb-2 font-mono">{{ formatDate(approval.created_at) }}</p>
                            <p v-if="approval.notes" class="text-gray-700 dark:text-gray-300 italic">"{{ approval.notes }}"</p>
                        </div>
                    </div>
                </CardSection>
            </CardWrapper>

        </div>

        <!-- BOTTOM SHEET KONFIRMASI STATUS (RULE 4 DESIGN.MD) -->
        <BottomSheet 
            :show="showStatusModal" 
            :header="statusModalTitle" 
            maxWidth="30rem" 
            @close="showStatusModal = false"
        >
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <div 
                        class="w-10 h-10 rounded-md flex items-center justify-center shrink-0 shadow-2xs"
                        :class="['reject', 'rejected', 'cancelled', 'void'].includes(targetStatus) ? 'bg-rose-100 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400' : 'bg-sky-100 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400'"
                    >
                        <PlayCircle v-if="targetStatus === 'in_progress'" :size="20" />
                        <Send v-else-if="targetStatus === 'waiting_approval'" :size="20" />
                        <CheckCircle2 v-else-if="targetStatus === 'approve' || targetStatus === 'approved'" :size="20" />
                        <RotateCcw v-else-if="targetStatus === 'draft'" :size="20" />
                        <XCircle v-else :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">{{ statusModalTitle }}</h4>
                        <p class="text-xs text-gray-500 font-mono">SPK #{{ order.po_number }}</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    {{ statusModalDescription }}
                </p>

                <div v-if="['approve', 'approved', 'reject', 'rejected', 'void', 'cancelled'].includes(targetStatus)">
                    <TextareaInput 
                        v-model="statusReason" 
                        :label="['reject', 'rejected', 'void', 'cancelled'].includes(targetStatus) ? 'Catatan / Alasan' : 'Catatan / Alasan'" 
                        :placeholder="['reject', 'rejected'].includes(targetStatus) ? 'Tuliskan alasan penolakan secara jelas...' : 'Tuliskan catatan tambahan (opsional)...'" 
                        :rows="3"
                        :required="['reject', 'rejected', 'void', 'cancelled'].includes(targetStatus)"
                    />
                </div>

                <div class="flex justify-end gap-3 border-t border-gray-150 dark:border-gray-800 pt-4">
                    <SecondaryButton label="Batal" @click="showStatusModal = false" type="button" :disabled="isSubmittingStatus" />
                    <DangerButton 
                        v-if="['reject', 'rejected', 'cancelled', 'void'].includes(targetStatus)"
                        @click="executeStatusChange" 
                        :label="['reject', 'rejected'].includes(targetStatus) ? 'Ya, Tolak SPK' : 'Ya, Batalkan SPK'" 
                        :icon="XCircle"
                        :loading="isSubmittingStatus"
                        :disabled="isSubmittingStatus"
                    />
                    <PrimaryButton 
                        v-else
                        @click="executeStatusChange" 
                        label="Ya, Konfirmasi" 
                        :icon="CheckCircle2"
                        class="!bg-sky-600 hover:!bg-sky-700 !border-sky-600"
                        :loading="isSubmittingStatus"
                        :disabled="isSubmittingStatus"
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- BOTTOM SHEET SELESAIKAN PRODUKSI (RULE 4 DESIGN.MD) -->
        <BottomSheet 
            :show="showCompleteModal" 
            header="Selesaikan Produksi & Finalisasi Stok" 
            maxWidth="38rem" 
            @close="showCompleteModal = false"
        >
            <form @submit.prevent="submitCompleteProduction" class="space-y-4">
                <div class="p-3 bg-sky-50 dark:bg-sky-950/30 rounded-lg text-xs text-sky-800 dark:text-sky-300 flex items-start gap-2 border border-sky-200 dark:border-sky-800">
                    <AlertCircle :size="18" class="shrink-0 mt-0.5 text-sky-600 dark:text-sky-400" />
                    <div>
                        <p class="font-bold">Konfirmasi Realisasi Pemakaian Bahan:</p>
                        <p class="mt-0.5 text-[11px]">Sistem akan memotong stok bahan baku berdasarkan kuantitas aktual terpakai dan menambahkan <strong>{{ formatNumber(order.quantity) }} {{ order.product?.unit?.name || 'Unit' }} {{ order.product?.product_name }}</strong> ke stok gudang.</p>
                    </div>
                </div>

                <div class="space-y-3 max-h-72 overflow-y-auto pr-1">
                    <div v-for="item in order.items" :key="item.id" class="p-3 bg-gray-50 dark:bg-gray-800/80 rounded-lg border border-gray-200 dark:border-gray-700 text-xs">
                        <div class="flex justify-between items-center mb-2">
                            <div>
                                <p class="font-bold text-gray-800 dark:text-gray-200">{{ item.product?.product_name }}</p>
                                <p class="text-[10px] text-gray-400 font-mono">Rencana: {{ formatNumber(item.planned_quantity) }} {{ item.unit?.name }}</p>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Kuantitas Aktual Terpakai *</label>
                            <InputNumber 
                                v-model="actualQuantitiesForm.actual_quantities[item.id]" 
                                :min="0" 
                                :minFractionDigits="0" 
                                :maxFractionDigits="4" 
                                fluid 
                                required 
                                :pt="{ pcInputText: { root: { class: '!font-bold !text-emerald-700 dark:!text-emerald-400 !py-1.5 !text-xs !font-mono' } } }" 
                            />
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showCompleteModal = false" type="button" />
                    <PrimaryButton 
                        type="submit"
                        label="Konfirmasi Selesai & Update Stok" 
                        class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600" 
                        :loading="actualQuantitiesForm.processing"
                        :icon="CheckCircle2"
                    />
                </div>
            </form>
        </BottomSheet>

        <!-- BOTTOM SHEET KONFIRMASI HAPUS SPK -->
        <BottomSheet 
            :show="showDeleteModal" 
            header="Hapus Perintah Produksi" 
            maxWidth="30rem" 
            @close="showDeleteModal = false"
        >
            <div class="space-y-4">
                <div class="flex items-center gap-3 text-rose-600 dark:text-rose-400">
                    <div class="w-10 h-10 rounded-md bg-rose-100 dark:bg-rose-900/30 flex items-center justify-center shrink-0 shadow-2xs">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Hapus Surat Perintah Kerja (SPK)?</h4>
                        <p class="text-xs text-gray-500">Tindakan ini tidak dapat dibatalkan.</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Apakah Anda yakin ingin menghapus SPK Produksi <strong>"{{ order.po_number }}"</strong>?
                </p>

                <div class="flex justify-end gap-3 border-t border-gray-150 dark:border-gray-800 pt-4">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" type="button" :disabled="isDeleting" />
                    <DangerButton @click="executeDelete" :icon="Trash2" label="Ya, Hapus SPK" :loading="isDeleting" :disabled="isDeleting" />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
