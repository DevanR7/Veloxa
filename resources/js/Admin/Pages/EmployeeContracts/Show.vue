<script setup>
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import { 
    FileText, Calendar, Clock, AlertTriangle, 
    Download, ArrowLeft, Fingerprint, FileSignature, 
    Eye, Trash2, Edit, Check, XCircle, Send, RotateCcw,
    Building2, Briefcase, Activity
} from 'lucide-vue-next';
import Tag from 'primevue/tag';
import Modal from '@/Components/UI/Modal.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import { usePermissions } from '@/Admin/Composables/usePermissions';
import dayjs from 'dayjs';
import 'dayjs/locale/id';

dayjs.locale('id');

const props = defineProps({
    contract: Object,
    contractChain: Array,
});

const { hasPermission } = usePermissions();

const showDocumentModal = ref(false);
const activeDocumentPreview = ref(null);

const deleteForm = useForm({});
const showDeleteModal = ref(false);

const confirmDelete = () => {
    showDeleteModal.value = true;
};

const executeDelete = () => {
    deleteForm.delete(route('admin.employee-contracts.destroy', props.contract.contract_id), {
        onSuccess: () => { 
            showDeleteModal.value = false;
        },
    });
};

const openPreview = (path) => {
    activeDocumentPreview.value = path;
    showDocumentModal.value = true;
};

const actionForm = useForm({});

const executeSubmit = () => {
    actionForm.patch(route('admin.employee-contracts.submit', props.contract.contract_id));
};

const executeApprove = () => {
    actionForm.patch(route('admin.employee-contracts.approve', props.contract.contract_id));
};

const executeReject = () => {
    actionForm.patch(route('admin.employee-contracts.reject', props.contract.contract_id));
};

const executeRevert = () => {
    actionForm.patch(route('admin.employee-contracts.revert-to-draft', props.contract.contract_id));
};

const executeRenew = () => {
    actionForm.post(route('admin.employee-contracts.renew', props.contract.contract_id));
};

const executeAddendum = () => {
    actionForm.post(route('admin.employee-contracts.addendum', props.contract.contract_id));
};

const actionMenuItems = computed(() => {
    const items = [];

    if (['draft', 'rejected'].includes(props.contract.status) && hasPermission('edit-employee-contracts')) {
        items.push({
            label: 'Edit Kontrak',
            icon: Edit,
            command: () => router.get(route('admin.employee-contracts.edit', props.contract.contract_id)),
            visible: true
        });
    }

    if (props.contract.status === 'active' && hasPermission('edit-employee-contracts')) {
        items.push({
            label: 'Kembalikan ke Draft',
            icon: RotateCcw,
            command: executeRevert,
            visible: true
        });
    }

    if (['expired', 'active', 'terminated'].includes(props.contract.status) && hasPermission('create-employee-contracts')) {
        items.push({
            label: 'Buat Addendum',
            icon: FileSignature,
            command: executeAddendum,
            visible: true
        });
    }

    if (hasPermission('delete-employee-contracts')) {
        items.push({
            label: 'Hapus Kontrak',
            icon: Trash2,
            class: 'text-red-600 dark:text-red-400',
            command: confirmDelete,
            visible: true
        });
    }

    return items;
});

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return dayjs(dateString).format('DD MMMM YYYY');
};

const formatDateTime = (dateString) => {
    if (!dateString) return '-';
    return dayjs(dateString).format('DD MMMM YYYY, HH:mm');
};

const formatCurrency = (amount) => {
    if (!amount && amount !== 0) return '-';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(amount);
};

const getStatusSeverity = (status) => {
    const colors = {
        'active': 'success',
        'pending': 'warning',
        'draft': 'secondary',
        'rejected': 'danger',
        'expired': 'danger',
        'terminated': 'secondary',
    };
    return colors[status] || 'info';
};

const getStatusLabel = (status) => {
    const labels = {
        'active': 'Aktif',
        'pending': 'Pending Approval',
        'draft': 'Draft',
        'rejected': 'Ditolak',
        'expired': 'Kedaluwarsa',
        'terminated': 'Dihentikan',
    };
    return labels[status] || status;
};

const getTypeLabel = (type) => {
    const labels = {
        'pkwt': 'PKWT (Kontrak)',
        'pkwtt': 'PKWTT (Tetap)',
        'internship': 'Magang',
        'daily': 'Harian',
        'freelance': 'Freelance',
    };
    return labels[type] || type?.toUpperCase();
};

const getCategoryLabel = (category) => {
    const labels = {
        'new': 'Kontrak Baru',
        'renewal': 'Perpanjangan',
        'addendum': 'Addendum',
        'amendment': 'Amandemen',
    };
    return labels[category] || (category ? category.toUpperCase() : 'NEW');
};
</script>

<template>
    <Head title="Detail Kontrak Kerja" />

    <AuthenticatedLayout>
        <PageHeader 
            :title="`Detail Kontrak: ${contract.contract_number}`" 
            :subtitle="`Karyawan: ${contract.employee?.first_name} ${contract.employee?.last_name || ''}`"
        >
            <div class="flex gap-2">
                <Link :href="route('admin.employee-contracts.index')">
                    <SecondaryButton label="Kembali" :icon="ArrowLeft" />
                </Link>

                <template v-if="['draft', 'rejected'].includes(props.contract.status)">
                    <PrimaryButton v-if="hasPermission('edit-employee-contracts')" label="Ajukan Approval" :icon="Send" @click="executeSubmit" />
                </template>

                <template v-if="props.contract.status === 'pending'">
                    <PrimaryButton v-if="hasPermission('edit-employee-contracts')" label="Setujui" :icon="Check" severity="success" @click="executeApprove" />
                    <PrimaryButton v-if="hasPermission('edit-employee-contracts')" label="Tolak" :icon="XCircle" severity="danger" @click="executeReject" />
                </template>

                <template v-if="['expired', 'active', 'terminated'].includes(props.contract.status)">
                    <PrimaryButton v-if="hasPermission('create-employee-contracts')" label="Perpanjang" :icon="FileSignature" severity="info" @click="executeRenew" />
                </template>

                <ActionMenu v-if="actionMenuItems.length > 0" :items="actionMenuItems" label="Aksi" />
            </div>
        </PageHeader>

        <!-- Modern Two-Column Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start pb-12">
            
            <!-- Left Side: Employee Brief, Documents & History -->
            <div class="lg:col-span-1 space-y-6">
                <!-- Profile Summary Card -->
                <CardWrapper class="p-6 flex flex-col items-center text-center">
                    <div class="w-24 h-24 rounded-lg bg-skybrand-50 border border-skybrand-200 overflow-hidden flex items-center justify-center shadow-inner mb-4">
                        <span class="text-3xl font-bold text-skybrand-600 select-none">
                            {{ props.contract.employee ? props.contract.employee.first_name.charAt(0) : '?' }}
                        </span>
                    </div>

                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100 flex items-center justify-center gap-2">
                        {{ props.contract.employee ? `${props.contract.employee.first_name} ${props.contract.employee.last_name || ''}`.trim() : 'Unknown' }}
                    </h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 font-mono mt-1 bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded">
                        {{ props.contract.employee?.employee_code }}
                    </p>

                    <div class="mt-4">
                        <Tag 
                            :value="props.contract.employee?.status === 'active' ? 'Pegawai Aktif' : 'Pegawai Non-Aktif'" 
                            :severity="props.contract.employee?.status === 'active' ? 'success' : 'secondary'" 
                            class="text-xs font-semibold px-2.5 py-0.5" 
                        />
                    </div>
                </CardWrapper>

                <!-- Document Files Card -->
                <CardWrapper v-if="props.contract.document_path">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100 border-b border-gray-100 dark:border-gray-800 px-6 py-4 flex items-center gap-2 uppercase tracking-wider">
                        <FileSignature class="w-4 h-4 text-skybrand-500" />
                        Dokumen Perjanjian
                    </h3>
                    <div class="p-4">
                        <div v-if="props.contract.document_path && props.contract.document_path.length > 0" class="space-y-2">
                            <button v-for="(path, index) in props.contract.document_path" :key="index" type="button" @click="openPreview(path)" class="w-full flex justify-between items-center gap-2 p-3 bg-skybrand-50 hover:bg-skybrand-100 dark:bg-skybrand-900/30 dark:hover:bg-skybrand-900/50 text-skybrand-700 dark:text-skybrand-400 text-sm font-medium rounded border border-skybrand-100 dark:border-skybrand-800/50 transition-colors focus:outline-none">
                                <span class="flex items-center gap-2 truncate">
                                    <FileText class="w-4 h-4 shrink-0" />
                                    <span class="truncate">Dokumen {{ index + 1 }}</span>
                                </span>
                                <Eye class="w-4 h-4 shrink-0" />
                            </button>
                        </div>
                        <div v-else class="text-center text-xs text-gray-500 py-4 bg-gray-50 dark:bg-gray-800/50 rounded border border-dashed border-gray-200 dark:border-gray-700">
                            Tidak ada dokumen.
                        </div>
                    </div>
                </CardWrapper>

                <!-- Riwayat & Rantai Kontrak (Scrollable) -->
                <CardWrapper v-if="props.contractChain && props.contractChain.length > 0" class="p-6">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100 border-b border-gray-100 dark:border-gray-800 pb-3 mb-4 flex items-center gap-2 uppercase tracking-wider">
                        <RotateCcw class="w-4 h-4 text-skybrand-500" />
                        Riwayat & Addendum Kontrak
                    </h3>
                    
                    <div class="max-h-64 overflow-y-auto pr-1 scrollbar-thin scrollbar-thumb-gray-200 dark:scrollbar-thumb-gray-800">
                        <div class="relative border-l-2 border-skybrand-100 dark:border-skybrand-800/50 ml-2 space-y-3 py-2">
                            <div v-for="(item, index) in props.contractChain" :key="item.contract_id" class="relative pl-6">
                                <!-- Timeline Dot -->
                                <div class="absolute -left-[9px] top-1.5 w-4 h-4 rounded-full border-2 border-white dark:border-gray-900" 
                                    :class="[
                                        item.contract_id === props.contract.contract_id ? 'bg-skybrand-500 ring-4 ring-skybrand-50 dark:ring-skybrand-900' : 
                                        (item.status === 'active' ? 'bg-green-400' : 'bg-gray-300')
                                    ]">
                                </div>
                                
                                <div class="flex flex-col gap-1 p-2.5 rounded border transition-colors"
                                    :class="item.contract_id === props.contract.contract_id ? 'border-skybrand-200 bg-skybrand-50/50 dark:border-skybrand-800/50 dark:bg-skybrand-900/20' : 'border-gray-100 bg-white hover:border-gray-200 dark:border-gray-800 dark:bg-gray-850 dark:hover:border-gray-700'">
                                    <div class="flex items-center justify-between gap-2">
                                        <Link :href="route('admin.employee-contracts.show', item.contract_id)" class="font-semibold text-xs truncate" 
                                            :class="item.contract_id === props.contract.contract_id ? 'text-skybrand-700 dark:text-skybrand-400 cursor-default pointer-events-none' : 'text-gray-900 dark:text-gray-200 hover:text-skybrand-600 dark:hover:text-skybrand-400'">
                                            {{ item.contract_number }}
                                        </Link>
                                        <Tag :value="getStatusLabel(item.status)" :severity="getStatusSeverity(item.status)" class="!text-[9px] px-1.5 py-0.5" />
                                    </div>
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-[10px] text-gray-500 dark:text-gray-400 truncate">
                                            {{ formatDate(item.start_date) }}<template v-if="item.end_date"> - {{ formatDate(item.end_date) }}</template>
                                        </p>
                                        <Tag :value="getCategoryLabel(item.contract_category)" severity="secondary" class="!text-[9px] px-1.5 py-0.5" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <!-- Right Side: Unified Contract Details in Dense Layout -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Unified Contract Details Card -->
                <CardWrapper class="p-6">
                    <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-4 mb-6">
                        <div class="flex items-center gap-2">
                            <Activity class="w-5 h-5 text-skybrand-500" />
                            <div>
                                <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100 uppercase tracking-wider">
                                    Rincian Perjanjian Kerja
                                </h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Informasi masa berlaku, penempatan jabatan, dan kompensasi</p>
                            </div>
                        </div>
                        <Tag :value="getStatusLabel(props.contract.status)" :severity="getStatusSeverity(props.contract.status)" class="text-xs font-semibold px-2.5 py-0.5" />
                    </div>

                    <!-- Details Dense Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 text-sm">
                        <!-- Nomor Kontrak -->
                        <div class="bg-gray-50/50 dark:bg-gray-800/20 p-3.5 rounded-xl border border-gray-100 dark:border-gray-800/50">
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-1">Nomor Kontrak</span>
                            <span class="font-bold font-mono text-gray-800 dark:text-gray-200">{{ props.contract.contract_number }}</span>
                        </div>
                        <!-- Tipe Perjanjian -->
                        <div class="bg-gray-50/50 dark:bg-gray-800/20 p-3.5 rounded-xl border border-gray-100 dark:border-gray-800/50">
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-1">Tipe Perjanjian</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ getTypeLabel(props.contract.contract_type) }}</span>
                        </div>
                        <!-- Kategori Kontrak -->
                        <div class="bg-gray-50/50 dark:bg-gray-800/20 p-3.5 rounded-xl border border-gray-100 dark:border-gray-800/50">
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-1">Kategori Kontrak</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ getCategoryLabel(props.contract.contract_category) }}</span>
                        </div>

                        <!-- Periode Mulai -->
                        <div class="bg-gray-50/50 dark:bg-gray-800/20 p-3.5 rounded-xl border border-gray-100 dark:border-gray-800/50">
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-1.5 flex items-center gap-1">
                                <Calendar class="w-3.5 h-3.5" /> Periode Mulai
                            </span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ formatDateTime(props.contract.start_date) }}</span>
                        </div>
                        <!-- Periode Selesai -->
                        <div class="bg-gray-50/50 dark:bg-gray-800/20 p-3.5 rounded-xl border border-gray-100 dark:border-gray-800/50">
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-1.5 flex items-center gap-1">
                                <Calendar class="w-3.5 h-3.5" /> Periode Selesai
                            </span>
                            <span class="font-semibold" :class="{'text-red-500': props.contract.status === 'expired', 'text-gray-800 dark:text-gray-200': props.contract.status !== 'expired'}">
                                {{ props.contract.end_date ? formatDateTime(props.contract.end_date) : 'Tidak Terbatas (PKWTT)' }}
                            </span>
                        </div>
                        <!-- Tanggal Efektif -->
                        <div class="bg-gray-50/50 dark:bg-gray-800/20 p-3.5 rounded-xl border border-gray-100 dark:border-gray-800/50">
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-1.5 flex items-center gap-1">
                                <Clock class="w-3.5 h-3.5" /> Tanggal Efektif Berlaku
                            </span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ formatDateTime(props.contract.effective_date) }}</span>
                        </div>

                        <!-- Departemen -->
                        <div v-if="props.contract.department" class="bg-gray-50/50 dark:bg-gray-800/20 p-3.5 rounded-xl border border-gray-100 dark:border-gray-800/50">
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-1.5 flex items-center gap-1">
                                <Building2 class="w-3.5 h-3.5" /> Departemen
                            </span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ props.contract.department.name }}</span>
                        </div>
                        <!-- Jabatan -->
                        <div v-if="props.contract.jobTitle" class="bg-gray-50/50 dark:bg-gray-800/20 p-3.5 rounded-xl border border-gray-100 dark:border-gray-800/50">
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-1.5 flex items-center gap-1">
                                <Briefcase class="w-3.5 h-3.5" /> Jabatan
                            </span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ props.contract.jobTitle.name }}</span>
                        </div>
                        <!-- Gaji Pokok -->
                        <div v-if="props.contract.basic_salary" class="bg-gray-50/50 dark:bg-gray-800/20 p-3.5 rounded-xl border border-gray-100 dark:border-gray-800/50">
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-1.5 flex items-center gap-1">
                                <Fingerprint class="w-3.5 h-3.5" /> Gaji Pokok
                            </span>
                            <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ formatCurrency(props.contract.basic_salary) }}</span>
                        </div>

                        <!-- Probation End Date -->
                        <div v-if="props.contract.contract_type === 'pkwtt' && props.contract.probation_end_date" class="bg-gray-50/50 dark:bg-gray-800/20 p-3.5 rounded-xl border border-gray-100 dark:border-gray-800/50 md:col-span-2 lg:col-span-1">
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-1.5 flex items-center gap-1">
                                <Clock class="w-3.5 h-3.5" /> Batas Masa Percobaan
                            </span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ formatDateTime(props.contract.probation_end_date) }}</span>
                        </div>
                    </div>

                    <!-- Catatan Tambahan -->
                    <div v-if="props.contract.notes" class="mt-6 pt-6 border-t border-gray-100 dark:border-gray-800">
                        <span class="block text-gray-400 dark:text-gray-500 text-xs mb-2">Catatan Tambahan</span>
                        <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-line bg-gray-50 dark:bg-gray-850 p-4 rounded-xl border border-gray-100 dark:border-gray-800">
                            {{ props.contract.notes }}
                        </p>
                    </div>
                </CardWrapper>
            </div>

        </div>

        <!-- Document Preview Modal -->
        <Modal :show="showDocumentModal" header="Pratinjau Dokumen Kontrak" maxWidth="3xl" @close="showDocumentModal = false">
            <div class="w-full flex justify-center bg-gray-100 dark:bg-gray-900 rounded border border-gray-200 dark:border-gray-800 overflow-hidden" style="min-height: 60vh;">
                <iframe 
                    v-if="activeDocumentPreview?.endsWith('.pdf')" 
                    :src="`/private-files/${activeDocumentPreview}`" 
                    class="w-full h-[70vh] border-0"
                ></iframe>
                <img 
                    v-else-if="activeDocumentPreview"
                    :src="`/private-files/${activeDocumentPreview}`" 
                    class="max-w-full max-h-[70vh] object-contain"
                />
                <div v-else class="flex items-center justify-center h-[60vh] text-gray-400">
                    Dokumen tidak ditemukan atau format tidak dapat ditampilkan.
                </div>
            </div>
            
            <template #footer>
                <div class="flex justify-end gap-3 w-full mt-4">
                    <SecondaryButton label="Tutup" @click="showDocumentModal = false" />
                    <a v-if="activeDocumentPreview" :href="`/private-files/${activeDocumentPreview}`" download class="inline-flex items-center gap-2 px-4 py-2 bg-skybrand-600 border border-transparent rounded font-semibold text-xs text-white tracking-widest hover:bg-skybrand-700 focus:bg-skybrand-700 active:bg-skybrand-900 focus:outline-none focus:ring-2 focus:ring-skybrand-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        <Download class="w-4 h-4" /> Unduh File
                    </a>
                </div>
            </template>
        </Modal>

        <!-- Delete Confirmation Modal -->
        <Modal :show="showDeleteModal" header="Hapus Kontrak" maxWidth="sm" @close="showDeleteModal = false">
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Apakah Anda yakin ingin menghapus data kontrak ini? File dokumen (jika ada) juga akan dihapus. Tindakan ini tidak dapat dibatalkan.
            </p>
            <template #footer>
                <div class="flex justify-end gap-3 mt-4">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" />
                    <PrimaryButton label="Hapus" :isLoading="deleteForm.processing" @click="executeDelete" severity="danger" />
                </div>
            </template>
        </Modal>

    </AuthenticatedLayout>
</template>
