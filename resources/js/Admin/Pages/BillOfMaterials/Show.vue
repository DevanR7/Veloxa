<script setup>
import { ref, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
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
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import Badge from '@/Components/Badge.vue';

import { 
    FileSpreadsheet, 
    Edit, 
    Trash2, 
    CheckCircle2, 
    XCircle, 
    Send, 
    Clock, 
    Building2, 
    Package, 
    User, 
    Boxes, 
    FileText, 
    Printer,
    Check,
    FileEdit,
    RotateCcw
} from 'lucide-vue-next';

const props = defineProps({
    bom: Object,
});

const toast = useToast();

const isDraft = computed(() => props.bom.status === 'draft');
const isWaitingApproval = computed(() => props.bom.status === 'waiting_approval');
const isApproved = computed(() => props.bom.status === 'approved');
const isActive = computed(() => props.bom.status === 'active');
const isRejected = computed(() => props.bom.status === 'rejected');
const isVoid = computed(() => props.bom.status === 'void' || props.bom.status === 'cancelled' || props.bom.status === 'inactive');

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
const isDeleting = ref(false);

const executeStatusChange = () => {
    isSubmittingStatus.value = true;
    router.patch(route('admin.bill-of-materials.status', props.bom.id), {
        action: targetStatus.value,
        reason: statusReason.value
    }, {
        preserveScroll: true,
        onSuccess: () => {
            showStatusModal.value = false;
            isSubmittingStatus.value = false;
        },
        onError: () => {
            isSubmittingStatus.value = false;
        }
    });
};

// Modal Hapus BOM
const showDeleteModal = ref(false);
const executeDelete = () => {
    isDeleting.value = true;
    router.delete(route('admin.bill-of-materials.destroy', props.bom.id), {
        onSuccess: () => {
            showDeleteModal.value = false;
            isDeleting.value = false;
        },
        onError: () => {
            isDeleting.value = false;
        }
    });
};

const printBOM = () => {
    window.print();
};

const actionMenuItems = computed(() => {
    const items = [];

    if (isDraft.value && props.bom.can_edit !== false) {
        items.push({
            label: 'Edit Formula',
            icon: Edit,
            command: () => router.visit(route('admin.bill-of-materials.edit', props.bom.id))
        });
    }

    items.push({
        label: 'Cetak Formula',
        icon: Printer,
        command: printBOM
    });

    if (isWaitingApproval.value && ($can('withdraw-approval-boms') || $can('submit-boms') || $can('edit-boms'))) {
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

    if (isActive.value || isApproved.value || isDraft.value || isWaitingApproval.value || isRejected.value) {
        items.push({
            label: 'Void / Batalkan Formula',
            icon: XCircle,
            class: 'text-rose-600 dark:text-rose-400',
            command: () => openStatusModal(
                'void', 
                'Batalkan Formula BOM (Void)?', 
                'Formula BOM ini akan dibatalkan secara permanen (Void) dan tidak dapat digunakan lagi dalam pembuatan SPK Produksi.'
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
    <Head :title="`BOM: ${bom.bom_number || bom.name}`" />

    <AuthenticatedLayout>
        <div class="print:hidden">
            <PageHeader 
                :title="`Formula BOM: ${bom.bom_number || bom.name}`" 
                subtitle="Detail komponen komposisi bahan baku (Bill of Materials) untuk produksi manufaktur."
            >
                <div class="flex items-center gap-2">
                    <ActionMenu :items="actionMenuItems" label="Opsi" />
                    <BackButton :href="route('admin.bill-of-materials.index')" />
                </div>
            </PageHeader>
        </div>

        <div class="space-y-6">
            
            <!-- WORKFLOW ACTION CARD -->
            <div class="print:hidden">
                <!-- DRAFT STATUS -->
                <WorkflowActionCard 
                    v-if="isDraft"
                    title="Draf Formula BOM"
                    description="Formula BOM baru disusun sebagai draf. Periksa rincian komposisi sebelum mengajukan ke supervisor untuk persetujuan (approval)."
                    variant="slate"
                    :icon="FileEdit"
                >
                    <template #actions>
                        <PrimaryButton 
                            v-if="$can('request-approval-boms') || $can('submit-boms') || $can('edit-boms')"
                            @click="openStatusModal(
                                'waiting_approval', 
                                'Ajukan Persetujuan?', 
                                'Formula BOM akan dikirimkan ke supervisor untuk divalidasi dan disetujui penggunaannya dalam produksi.'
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
                    description="Formula BOM ini sedang menunggu validasi dan persetujuan dari pihak supervisor sebelum dapat digunakan secara aktif pada proses produksi."
                    variant="amber"
                    :icon="Clock"
                >
                    <template #actions>
                        <div class="w-full md:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                            <PrimaryButton 
                                v-if="$can('approve-boms')"
                                @click="openStatusModal(
                                    'approved', 
                                    'Setujui Formula BOM?', 
                                    'Formula BOM ini akan disetujui dan siap untuk diposting/digunakan.'
                                )" 
                                :icon="CheckCircle2" 
                                label="Setujui Formula" 
                                class="!bg-emerald-600 !border-emerald-600 hover:!bg-emerald-700 shadow-sm w-full sm:w-auto justify-center" 
                            />
                            <SecondaryButton 
                                v-if="$can('reject-boms')"
                                @click="openStatusModal(
                                    'rejected', 
                                    'Tolak Formula BOM?', 
                                    'Apakah Anda yakin ingin menolak formula BOM ini? Anda dapat menambahkan catatan penolakan.'
                                )" 
                                :icon="XCircle" 
                                label="Tolak" 
                                class="!text-rose-600 !border-rose-200 hover:!bg-rose-50 w-full sm:w-auto justify-center" 
                            />
                        </div>
                    </template>
                </WorkflowActionCard>

                <!-- APPROVED STATUS -->
                <WorkflowActionCard 
                    v-else-if="isApproved"
                    title="Formula Disetujui (Menunggu Posting)"
                    description="Formula BOM telah disetujui. Posting dokumen ini agar aktif dan siap digunakan."
                    variant="emerald"
                    :icon="CheckCircle2"
                >
                    <template #actions>
                        <PrimaryButton 
                            v-if="$can('post-boms')"
                            @click="openStatusModal(
                                'post', 
                                'Posting & Aktifkan?', 
                                'Formula BOM ini akan diaktifkan secara resmi.'
                            )" 
                            :icon="CheckCircle2" 
                            label="Posting Formula" 
                            class="!bg-emerald-600 !border-emerald-600 hover:!bg-emerald-700 shadow-sm w-full sm:w-auto justify-center" 
                        />
                    </template>
                </WorkflowActionCard>

                <!-- ACTIVE STATUS -->
                <WorkflowActionCard 
                    v-else-if="isActive"
                    title="Formula BOM Aktif"
                    description="Formula BOM ini telah diposting dan aktif. Formula ini siap digunakan sebagai referensi pembuatan Surat Perintah Kerja (SPK) Produksi."
                    variant="emerald"
                    :icon="CheckCircle2"
                >
                    <template #actions>
                        <PrimaryButton 
                            v-if="$can('create-production-orders')"
                            @click="router.visit(route('admin.production-orders.create', { bill_of_material_id: bom.id }))" 
                            :icon="FileText" 
                            label="Buat Perintah Produksi (SPK)" 
                            class="!bg-sky-600 !border-sky-600 hover:!bg-sky-700 shadow-sm w-full sm:w-auto justify-center" 
                        />
                    </template>
                </WorkflowActionCard>

                <!-- REJECTED STATUS -->
                <WorkflowActionCard 
                    v-else-if="isRejected"
                    title="Pengajuan Formula Ditolak"
                    description="Formula BOM ini telah ditolak oleh supervisor. Silakan buat ulang jika diperlukan atau hapus dokumen ini."
                    variant="rose"
                    :icon="XCircle"
                >
                    <div v-if="bom.rejection_reason" class="mt-3 p-3 bg-rose-50 dark:bg-rose-900/20 border border-rose-100 dark:border-rose-900/30 rounded-md text-xs">
                        <strong class="text-rose-700 dark:text-rose-400 block mb-1">Catatan Penolakan:</strong>
                        <span class="text-rose-600 dark:text-rose-300">{{ bom.rejection_reason }}</span>
                    </div>
                </WorkflowActionCard>

                <!-- VOID STATUS -->
                <WorkflowActionCard 
                    v-else-if="isVoid"
                    title="Formula BOM Dibatalkan (Void)"
                    description="Formula BOM ini telah dibatalkan (Void) secara permanen dan tidak dapat digunakan lagi dalam pembuatan SPK Produksi."
                    variant="slate"
                    :icon="XCircle"
                />
            </div>

            <!-- DETAIL INFORMATION CARD -->
            <CardWrapper>
                <CardSection title="Informasi Bill of Materials" :icon="FileText">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-y-5 gap-x-8 text-xs">
                        <div class="md:col-span-1">
                            <span class="text-gray-500 font-medium uppercase tracking-wider text-[10px]">Nomor Dokumen:</span>
                            <div class="font-bold text-gray-900 dark:text-white text-sm mt-1 font-mono">
                                {{ bom.bom_number || '-' }}
                            </div>
                            <span class="text-[11px] text-gray-400 font-mono">Tgl. Dokumen: {{ formatDate(bom.bom_date || bom.created_at) }}</span>
                        </div>

                        <div class="md:col-span-2">
                            <span class="text-gray-500 font-medium uppercase tracking-wider text-[10px]">Nama Formula:</span>
                            <div class="font-bold text-gray-900 dark:text-white text-sm mt-1">
                                {{ bom.name }}
                            </div>
                        </div>

                        <div>
                            <span class="text-gray-500 font-medium uppercase tracking-wider text-[10px]">Produk Jadi Target:</span>
                            <div class="font-bold text-sky-700 dark:text-sky-300 mt-1 flex items-center gap-1.5 text-sm">
                                <Package :size="16" class="text-sky-500 shrink-0" />
                                <span>{{ bom.product?.product_name }}</span>
                            </div>
                            <span class="text-[11px] text-gray-400 font-mono">Kode: {{ bom.product?.product_code || '-' }}</span>
                        </div>

                        <div>
                            <span class="text-gray-500 font-medium uppercase tracking-wider text-[10px]">Cabang / Lokasi Produksi:</span>
                            <div class="font-semibold text-gray-800 dark:text-gray-200 mt-1 flex items-center gap-1.5 text-sm">
                                <Building2 :size="15" class="text-gray-400 shrink-0" />
                                <span>{{ bom.branch?.name || 'Semua Cabang (Global)' }}</span>
                            </div>
                        </div>

                        <div>
                            <span class="text-gray-500 font-medium uppercase tracking-wider text-[10px]">Estimasi Total Biaya Baku:</span>
                            <div class="font-semibold text-emerald-600 dark:text-emerald-400 mt-1 font-mono text-sm">
                                {{ formatCurrency(bom.estimated_cost) }}
                            </div>
                        </div>

                        <div>
                            <span class="text-gray-500 font-medium uppercase tracking-wider text-[10px]">Dibuat & Disusun:</span>
                            <div class="font-medium text-gray-800 dark:text-gray-200 mt-1 flex items-center gap-1">
                                <User :size="13" class="text-gray-400" />
                                <span>{{ bom.created_by?.full_name || bom.createdBy?.full_name || bom.created_by?.username || bom.createdBy?.username || 'Admin' }}</span>
                            </div>
                            <div class="text-[11px] text-gray-400 mt-0.5">
                                {{ formatDate(bom.created_at) }}
                            </div>
                        </div>

                        <div>
                            <span class="text-gray-500 font-medium uppercase tracking-wider text-[10px]">Status Persetujuan:</span>
                            <div v-if="bom.approved_by?.full_name || bom.approvedBy?.full_name" class="text-[11px] text-emerald-600 dark:text-emerald-400 mt-1 flex items-center gap-1 font-semibold">
                                <Check :size="12" /> Disetujui: {{ bom.approved_by?.full_name || bom.approvedBy?.full_name }}
                            </div>
                            <div v-else-if="isRejected" class="text-[11px] text-rose-600 dark:text-rose-400 mt-1 flex items-center gap-1 font-semibold">
                                <XCircle :size="12" /> Ditolak
                            </div>
                            <div v-else class="text-[11px] text-gray-400 mt-1 flex items-center gap-1 italic">
                                Belum disetujui
                            </div>
                        </div>

                        <div v-if="bom.notes" class="md:col-span-3 pt-2">
                            <span class="text-gray-500 font-medium uppercase tracking-wider text-[10px]">Catatan / Deskripsi:</span>
                            <div class="bg-gray-50 dark:bg-gray-800/60 p-3 rounded-md border border-gray-200 dark:border-gray-700 text-xs text-gray-700 dark:text-gray-300 mt-1 leading-relaxed">
                                {{ bom.notes }}
                            </div>
                        </div>
                    </div>
                </CardSection>

                <!-- SECTION: MATERIAL BREAKDOWN -->
                <CardSection title="Komposisi Bahan Baku (BOM Items)" :icon="Boxes">
                    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-md">
                        <table class="w-full text-xs text-left">
                            <thead class="text-[11px] font-bold uppercase bg-gray-50 dark:bg-gray-800/80 border-b border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300">
                                <tr>
                                    <th class="px-4 py-3 w-12 text-center">#</th>
                                    <th class="px-4 py-3">Nama Komponen Bahan</th>
                                    <th class="px-4 py-3 text-right">Kuantitas Kebutuhan</th>
                                    <th class="px-4 py-3 text-center">Satuan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="(item, index) in bom.items" :key="item.id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/40">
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
                                    <td class="px-4 py-3 text-right font-mono font-bold text-gray-700 dark:text-gray-300">
                                        {{ formatNumber(item.quantity) }}
                                    </td>
                                    <td class="px-4 py-3 text-center font-medium text-gray-600 dark:text-gray-300">
                                        {{ item.unit?.name || 'Unit' }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- APPROVAL HISTORY -->
            <CardWrapper v-if="bom.approvals && bom.approvals.length > 0">
                <CardSection title="Riwayat Persetujuan (Approval Logs)" :icon="Clock">
                    <div class="space-y-4">
                        <div v-for="approval in bom.approvals" :key="approval.approval_id" class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-md border border-gray-100 dark:border-gray-800 text-sm">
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

        <!-- BOTTOM SHEET KONFIRMASI STATUS -->
        <BottomSheet 
            :show="showStatusModal" 
            :header="statusModalTitle" 
            maxWidth="30rem" 
            @close="showStatusModal = false"
        >
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <div 
                        class="w-10 h-10 rounded-full flex items-center justify-center shrink-0"
                        :class="['rejected', 'inactive', 'void'].includes(targetStatus) ? 'bg-rose-100 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400' : 'bg-sky-100 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400'"
                    >
                        <CheckCircle2 v-if="targetStatus === 'active' || targetStatus === 'approved'" :size="20" />
                        <Send v-else-if="targetStatus === 'waiting_approval'" :size="20" />
                        <RotateCcw v-else-if="targetStatus === 'draft'" :size="20" />
                        <XCircle v-else :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">{{ statusModalTitle }}</h4>
                        <p class="text-xs text-gray-500 font-mono">BOM #{{ bom.bom_number || bom.name }}</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    {{ statusModalDescription }}
                </p>

                <div v-if="['approve', 'approved', 'reject', 'rejected', 'void', 'inactive'].includes(targetStatus)">
                    <TextareaInput 
                        v-model="statusReason" 
                        :label="['reject', 'rejected', 'void', 'inactive'].includes(targetStatus) ? 'Catatan / Alasan' : 'Catatan / Alasan'" 
                        :placeholder="['reject', 'rejected'].includes(targetStatus) ? 'Tuliskan alasan penolakan secara jelas...' : 'Tuliskan catatan tambahan (opsional)...'" 
                        :rows="3"
                        :required="['reject', 'rejected', 'void', 'inactive'].includes(targetStatus)"
                    />
                </div>

                <div class="flex justify-end gap-3 border-t border-gray-150 dark:border-gray-800 pt-4">
                    <SecondaryButton label="Batal" @click="showStatusModal = false" :disabled="isSubmittingStatus" type="button" />
                    <DangerButton 
                        v-if="['rejected', 'inactive', 'void'].includes(targetStatus)"
                        @click="executeStatusChange" 
                        :label="targetStatus === 'rejected' ? 'Ya, Tolak Dokumen' : 'Ya, Batalkan Formula'"
                        :icon="XCircle"
                        :isLoading="isSubmittingStatus"
                        :disabled="isSubmittingStatus"
                    />
                    <PrimaryButton 
                        v-else
                        @click="executeStatusChange" 
                        label="Ya, Lanjutkan" 
                        :icon="CheckCircle2"
                        :isLoading="isSubmittingStatus"
                        :disabled="isSubmittingStatus"
                        class="!bg-sky-600 hover:!bg-sky-700 !border-sky-600"
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- BOTTOM SHEET KONFIRMASI HAPUS BOM -->
        <BottomSheet 
            :show="showDeleteModal" 
            header="Hapus Formula BOM" 
            maxWidth="30rem" 
            @close="showDeleteModal = false"
        >
            <div class="space-y-4">
                <div class="flex items-center gap-3 text-rose-600 dark:text-rose-400">
                    <div class="w-10 h-10 rounded-full bg-rose-100 dark:bg-rose-900/30 flex items-center justify-center shrink-0">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Hapus Formula Bill of Material?</h4>
                        <p class="text-xs text-gray-500">Tindakan ini tidak dapat dibatalkan.</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Apakah Anda yakin ingin menghapus formula BOM <strong>"{{ bom.bom_number || bom.name }}"</strong>?
                </p>

                <div class="flex justify-end gap-3 border-t border-gray-150 dark:border-gray-800 pt-4">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" :disabled="isDeleting" type="button" />
                    <DangerButton @click="executeDelete" :icon="Trash2" label="Ya, Hapus Formula" :isLoading="isDeleting" :disabled="isDeleting" />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
