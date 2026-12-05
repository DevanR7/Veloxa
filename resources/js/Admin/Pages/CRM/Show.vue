<script setup>
import { ref } from 'vue';
import { Head, router, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import WorkflowActionCard from '@/Components/UI/WorkflowActionCard.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Badge from '@/Components/Badge.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardHeader from '@/Components/Card/CardHeader.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import dayjs from 'dayjs';

import { 
    Building, 
    Phone, 
    Mail, 
    MapPin, 
    User, 
    Calendar, 
    Activity, 
    CheckCircle2, 
    Tag, 
    FileText, 
    Clock, 
    ArrowUpDown,
    Check,
    MessageSquare,
    ExternalLink
} from 'lucide-vue-next';

const props = defineProps({
    lead: Object,
    stages: Array,
});

// Format Currency
const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

// Stage Badge Variant for Badge.vue
const getStageBadgeVariant = (stage) => {
    if (!stage) return 'secondary';
    if (stage.is_won_state) return 'success';
    if (stage.is_terminal_state && !stage.is_won_state) return 'danger';
    return 'info';
};

// Activity Form
const activityForm = useForm({
    type: 'note',
    description: '',
    due_date: null,
});

const submitActivity = () => {
    activityForm.post(route('admin.crm.lead-activities.store', props.lead.lead_id), {
        preserveScroll: true,
        onSuccess: () => {
            activityForm.reset();
        }
    });
};

// Convert to Client Modal / Bottom Sheet (Rule 7: Semantic Confirmation Dialog)
const showConvertModal = ref(false);
const convertForm = useForm({
    actual_value: props.lead.expected_value || 0,
    notes: '',
});

const openConvertModal = () => {
    convertForm.actual_value = props.lead.expected_value || 0;
    convertForm.notes = '';
    showConvertModal.value = true;
};

const submitConvert = () => {
    convertForm.post(route('admin.crm.leads.convert', props.lead.lead_id), {
        preserveScroll: true,
        onSuccess: () => {
            showConvertModal.value = false;
        }
    });
};

// Update Stage Modal / Bottom Sheet
const showStageModal = ref(false);
const stageForm = useForm({
    lead_stage_id: props.lead.lead_stage_id,
});

const openStageModal = () => {
    stageForm.lead_stage_id = props.lead.lead_stage_id;
    showStageModal.value = true;
};

const submitUpdateStage = () => {
    stageForm.patch(route('admin.crm.leads.update-stage', props.lead.lead_id), {
        preserveScroll: true,
        onSuccess: () => {
            showStageModal.value = false;
        }
    });
};

// Activity Type Badge Variant for Badge.vue
const getActivityBadgeVariant = (type) => {
    switch (type) {
        case 'call': return 'primary';
        case 'whatsapp': return 'success';
        case 'meeting': return 'info';
        case 'email': return 'primary';
        case 'task': return 'warning';
        case 'system': return 'secondary';
        default: return 'secondary';
    }
};

const getActivityLabel = (type) => {
    switch (type) {
        case 'call': return 'Panggilan';
        case 'whatsapp': return 'WhatsApp';
        case 'meeting': return 'Meeting';
        case 'email': return 'Email';
        case 'task': return 'Tugas';
        case 'system': return 'Sistem';
        default: return 'Catatan';
    }
};
</script>

<template>
    <Head :title="`Lead: ${lead.company_name}`" />

    <AuthenticatedLayout>
        <PageHeader 
            :title="lead.company_name" 
            :subtitle="`Kontak: ${lead.first_name || ''} ${lead.last_name || ''} ${lead.phone_number ? '• ' + lead.phone_number : ''}`" 
            :backUrl="route('admin.crm.leads.index')"
        >
            <div class="flex items-center gap-2">
                <Badge :variant="getStageBadgeVariant(lead.stage)" class="!font-mono !text-xs !px-3 !py-1">
                    {{ lead.stage?.name || 'Tanpa Stage' }} ({{ lead.stage?.probability_percent || 0 }}%)
                </Badge>
            </div>
        </PageHeader>

        <!-- Rule 6: Pipeline Workflow Action Card -->
        <WorkflowActionCard 
            title="Status Pipeline & Alur Prospek" 
            :description="`Tahap saat ini: ${lead.stage?.name || '-'} (${lead.stage?.probability_percent || 0}% peluang keberhasilan).`"
            variant="sky"
        >
            <template #actions>
                <div class="w-full md:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <!-- Ubah Tahap Pipeline Button -->
                    <SecondaryButton 
                        label="Ubah Tahap" 
                        :icon="ArrowUpDown"
                        @click="openStageModal"
                        class="shadow-2xs text-xs justify-center" 
                    />

                    <!-- Convert to Client Button (Active when not converted) -->
                    <PrimaryButton 
                        v-if="!lead.converted_client_id" 
                        label="Konversi ke Klien" 
                        :icon="CheckCircle2"
                        @click="openConvertModal"
                        class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-2xs text-xs justify-center" 
                    />
                    
                    <!-- Converted Badge -->
                    <div 
                        v-if="lead.converted_client_id" 
                        class="px-3 py-2 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 rounded-md text-xs font-semibold border border-emerald-200 dark:border-emerald-800 flex items-center justify-center gap-2 w-full sm:w-auto shadow-2xs"
                    >
                        <CheckCircle2 class="w-4 h-4 text-emerald-500" />
                        <span>Telah Menjadi Klien Resmi</span>
                    </div>
                </div>
            </template>
        </WorkflowActionCard>

        <!-- Main Detail Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-6">
            
            <!-- Left Column: Lead & Deal Information using Card Components -->
            <div class="lg:col-span-1 space-y-6">
                <!-- Lead Information Card -->
                <CardWrapper>
                    <CardHeader title="Informasi Prospek" :icon="Building" />
                    <div class="p-4 space-y-3.5 text-xs text-gray-700 dark:text-gray-300">
                        <div>
                            <span class="text-gray-400 font-medium block mb-0.5">Nama Perusahaan</span>
                            <span class="font-semibold text-sm text-gray-900 dark:text-white">{{ lead.company_name }}</span>
                        </div>

                        <div>
                            <span class="text-gray-400 font-medium block mb-0.5">Contact Person</span>
                            <div class="flex items-center gap-1.5 font-medium">
                                <User class="w-3.5 h-3.5 text-gray-400" />
                                <span>{{ lead.first_name || '' }} {{ lead.last_name || '' }}</span>
                                <span v-if="!lead.first_name && !lead.last_name" class="text-gray-400 italic">-</span>
                            </div>
                        </div>

                        <div>
                            <span class="text-gray-400 font-medium block mb-0.5">No. Telepon / WhatsApp</span>
                            <div class="flex items-center gap-1.5 font-mono">
                                <Phone class="w-3.5 h-3.5 text-gray-400" />
                                <span>{{ lead.phone_number || '-' }}</span>
                            </div>
                        </div>

                        <div>
                            <span class="text-gray-400 font-medium block mb-0.5">Alamat Email</span>
                            <div class="flex items-center gap-1.5">
                                <Mail class="w-3.5 h-3.5 text-gray-400" />
                                <span>{{ lead.email || '-' }}</span>
                            </div>
                        </div>

                        <div>
                            <span class="text-gray-400 font-medium block mb-0.5">Sumber Prospek</span>
                            <div class="flex items-center gap-1.5">
                                <Tag class="w-3.5 h-3.5 text-gray-400" />
                                <Badge v-if="lead.lead_source" variant="secondary">{{ lead.lead_source }}</Badge>
                                <span v-else class="text-gray-400 italic">Tidak dispesifikasikan</span>
                            </div>
                        </div>

                        <div>
                            <span class="text-gray-400 font-medium block mb-0.5">Alamat Kantor / Domisili</span>
                            <div class="flex items-start gap-1.5">
                                <MapPin class="w-3.5 h-3.5 text-gray-400 shrink-0 mt-0.5" />
                                <span class="leading-relaxed">{{ lead.address || '-' }}</span>
                            </div>
                        </div>

                        <div v-if="lead.notes">
                            <span class="text-gray-400 font-medium block mb-0.5">Catatan Awal</span>
                            <div class="p-2.5 bg-gray-50 dark:bg-gray-800/60 rounded border border-gray-100 dark:border-gray-700/60 text-gray-600 dark:text-gray-300 leading-relaxed italic">
                                {{ lead.notes }}
                            </div>
                        </div>
                    </div>
                </CardWrapper>

                <!-- Deal Information Card -->
                <CardWrapper>
                    <CardHeader title="Rincian Nilai & Sales" :icon="Tag" />
                    <div class="p-4 space-y-3.5 text-xs text-gray-700 dark:text-gray-300">
                        <div>
                            <span class="text-gray-400 font-medium block mb-0.5 uppercase tracking-wider text-[10px]">Expected Value (Estimasi Nilai)</span>
                            <span class="font-bold font-mono text-lg text-blue-600 dark:text-blue-400">
                                {{ formatCurrency(lead.expected_value) }}
                            </span>
                        </div>

                        <div v-if="lead.actual_value > 0">
                            <span class="text-gray-400 font-medium block mb-0.5 uppercase tracking-wider text-[10px]">Actual Value (Nilai Akhir Kesepakatan)</span>
                            <span class="font-bold font-mono text-lg text-emerald-600 dark:text-emerald-400">
                                {{ formatCurrency(lead.actual_value) }}
                            </span>
                        </div>

                        <div>
                            <span class="text-gray-400 font-medium block mb-0.5">Sales PIC Ditugaskan</span>
                            <div v-if="lead.pic_employee" class="flex items-center gap-2 font-medium">
                                <div class="w-6 h-6 rounded-full bg-indigo-100 dark:bg-indigo-900/60 flex items-center justify-center text-[10px] font-bold text-indigo-700 dark:text-indigo-300">
                                    {{ lead.pic_employee.first_name?.charAt(0) || 'P' }}
                                </div>
                                <span>{{ lead.pic_employee.first_name }} {{ lead.pic_employee.last_name || '' }}</span>
                            </div>
                            <span v-else class="text-gray-400 italic">Belum ditugaskan</span>
                        </div>

                        <div>
                            <span class="text-gray-400 font-medium block mb-0.5">Target Tanggal Closing</span>
                            <div class="flex items-center gap-1.5 font-medium">
                                <Calendar class="w-3.5 h-3.5 text-gray-400" />
                                <span>{{ lead.expected_closing_date ? dayjs(lead.expected_closing_date).format('DD MMMM YYYY') : '-' }}</span>
                            </div>
                        </div>

                        <div v-if="lead.actual_closing_date">
                            <span class="text-gray-400 font-medium block mb-0.5">Tanggal Closing Nyata</span>
                            <div class="flex items-center gap-1.5 font-medium text-emerald-600 dark:text-emerald-400">
                                <Check class="w-3.5 h-3.5" />
                                <span>{{ dayjs(lead.actual_closing_date).format('DD MMMM YYYY, HH:mm') }}</span>
                            </div>
                        </div>

                        <div>
                            <span class="text-gray-400 font-medium block mb-0.5">Cabang / Entitas</span>
                            <span>{{ lead.branch?.name || 'Kantor Pusat (HQ)' }}</span>
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <!-- Right Column: Activities & Timeline using Card Components -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Add New Activity Card -->
                <CardWrapper>
                    <CardHeader title="Catat Aktivitas & Tindak Lanjut" :icon="MessageSquare" />
                    <div class="p-4">
                        <form @submit.prevent="submitActivity" class="space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="sm:col-span-1">
                                    <SelectInput 
                                        v-model="activityForm.type" 
                                        label="Jenis Aktivitas" 
                                        :options="[
                                            { value: 'note', label: '📝 Catatan Internal' },
                                            { value: 'call', label: '📞 Panggilan Telepon' },
                                            { value: 'whatsapp', label: '💬 Pesan WhatsApp' },
                                            { value: 'meeting', label: '🤝 Pertemuan / Meeting' },
                                            { value: 'email', label: '✉️ Email' },
                                            { value: 'task', label: '📌 Tugas Tindak Lanjut' }
                                        ]" 
                                        :errorMessage="activityForm.errors.type"
                                        required 
                                    />
                                </div>
                                <div class="sm:col-span-2">
                                    <DateInput 
                                        v-model="activityForm.due_date" 
                                        label="Jadwal / Tenggat Waktu (Opsional)" 
                                        placeholder="Atur tanggal tindak lanjut..."
                                        :errorMessage="activityForm.errors.due_date" 
                                    />
                                </div>
                            </div>

                            <TextareaInput 
                                v-model="activityForm.description" 
                                label="Deskripsi / Hasil Aktivitas *" 
                                placeholder="Tuliskan rangkuman pembicaraan, hasil rapat, atau rencana aksi berikutnya..." 
                                rows="2"
                                :errorMessage="activityForm.errors.description"
                                required 
                            />

                            <div class="flex justify-end pt-1">
                                <PrimaryButton 
                                    type="submit" 
                                    label="Simpan Aktivitas" 
                                    :isLoading="activityForm.processing" 
                                    :disabled="activityForm.processing"
                                    class="shadow-2xs text-xs" 
                                />
                            </div>
                        </form>
                    </div>
                </CardWrapper>

                <!-- Activity Timeline Card -->
                <CardWrapper>
                    <CardHeader title="Riwayat Aktivitas & Interaksi" :icon="Activity">
                        <template #actions>
                            <span class="text-xs font-mono text-gray-500 font-medium">
                                {{ lead.activities?.length || 0 }} Riwayat
                            </span>
                        </template>
                    </CardHeader>

                    <div class="p-4 sm:p-6">
                        <div v-if="!lead.activities || lead.activities.length === 0" class="text-center text-gray-500 py-10 text-xs">
                            Belum ada riwayat aktivitas yang tercatat untuk prospek ini.
                        </div>
                        <div v-else class="relative border-l border-gray-200 dark:border-gray-700 ml-3.5 space-y-6">
                            <div v-for="act in lead.activities" :key="act.lead_activity_id" class="ml-6 relative group">
                                <!-- Marker dot -->
                                <span class="absolute flex items-center justify-center w-6 h-6 bg-blue-100 rounded-full -left-[37px] ring-4 ring-white dark:ring-gray-900 dark:bg-blue-900 text-blue-700 dark:text-blue-300">
                                    <Activity class="w-3 h-3" />
                                </span>

                                <div class="bg-gray-50/90 dark:bg-gray-800/70 p-3.5 rounded-md border border-gray-200/70 dark:border-gray-700/60 shadow-2xs">
                                    <div class="flex flex-wrap justify-between items-start gap-2 mb-1.5">
                                        <div class="flex items-center gap-2">
                                            <Badge :variant="getActivityBadgeVariant(act.type)" class="!text-[10px] !px-2 !py-0.5 uppercase tracking-wider font-bold">
                                                {{ getActivityLabel(act.type) }}
                                            </Badge>
                                            <span class="text-xs font-bold text-gray-900 dark:text-white">
                                                {{ act.user ? act.user.name : 'Sistem TDS' }}
                                            </span>
                                        </div>
                                        <time class="text-[11px] text-gray-400 font-mono">
                                            {{ dayjs(act.created_at).format('DD MMM YYYY, HH:mm') }}
                                        </time>
                                    </div>

                                    <p class="text-xs text-gray-700 dark:text-gray-300 leading-relaxed whitespace-pre-line">
                                        {{ act.description }}
                                    </p>

                                    <!-- Due Date / Follow up badge if present -->
                                    <div v-if="act.due_date" class="mt-2 pt-2 border-t border-gray-200/60 dark:border-gray-700/50 flex items-center gap-2 text-[11px]">
                                        <Clock class="w-3.5 h-3.5 text-amber-500" />
                                        <span class="text-gray-500">Tenggat Tindak Lanjut:</span>
                                        <span class="font-semibold text-gray-800 dark:text-gray-200 font-mono">
                                            {{ dayjs(act.due_date).format('DD MMMM YYYY') }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </CardWrapper>

            </div>
        </div>

        <!-- CONVERT TO CLIENT BOTTOM SHEET (Rule 7: Semantic Confirmation Dialog) -->
        <BottomSheet 
            :show="showConvertModal" 
            header="Konversi Lead ke Klien Resmi" 
            maxWidth="32rem" 
            @close="showConvertModal = false"
        >
            <div class="space-y-4">
                <div class="p-3.5 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 rounded-md flex items-start gap-3">
                    <div class="p-2 bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 rounded-md shrink-0 mt-0.5">
                        <CheckCircle2 class="w-5 h-5" />
                    </div>
                    <div class="text-xs space-y-1 text-emerald-900 dark:text-emerald-200">
                        <p class="font-bold">Konfirmasi Pembuatan Profil Klien Baru</p>
                        <p class="text-emerald-700 dark:text-emerald-300 leading-relaxed">
                            Prospek ini akan resmi dikonversi menjadi data master <strong>Klien</strong>. Seluruh riwayat kontak, alamat, dan PIC penjualan akan disinkronkan secara otomatis.
                        </p>
                    </div>
                </div>

                <div class="bg-gray-50 dark:bg-gray-800/60 p-3 rounded-md space-y-2 text-xs border border-gray-200/60 dark:border-gray-700/60">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Perusahaan / Klien:</span>
                        <span class="font-bold text-gray-900 dark:text-white">{{ lead.company_name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Contact Person:</span>
                        <span class="font-medium text-gray-800 dark:text-gray-200">{{ lead.first_name || '' }} {{ lead.last_name || '' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Email & Telepon:</span>
                        <span class="text-gray-800 dark:text-gray-200 font-mono">{{ lead.email || '-' }} • {{ lead.phone_number || '-' }}</span>
                    </div>
                </div>

                <CurrencyInput 
                    v-model="convertForm.actual_value" 
                    label="Nilai Akhir Kesepakatan (Actual Closing Value) *" 
                    :errorMessage="convertForm.errors.actual_value"
                    required 
                />

                <TextareaInput 
                    v-model="convertForm.notes" 
                    label="Catatan Konversi (Opsional)" 
                    placeholder="Tuliskan catatan tambahan terkait kesepakatan akhir..." 
                    rows="2"
                    :errorMessage="convertForm.errors.notes" 
                />
            </div>
            <template #footer>
                <SecondaryButton label="Batal" @click="showConvertModal = false" :disabled="convertForm.processing" />
                <PrimaryButton 
                    label="Konfirmasi Konversi ke Klien" 
                    :icon="CheckCircle2" 
                    class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-2xs" 
                    @click="submitConvert" 
                    :isLoading="convertForm.processing"
                    :disabled="convertForm.processing" 
                />
            </template>
        </BottomSheet>

        <!-- UPDATE STAGE BOTTOM SHEET -->
        <BottomSheet 
            :show="showStageModal" 
            header="Ubah Tahap Pipeline Prospek" 
            maxWidth="28rem" 
            @close="showStageModal = false"
        >
            <div class="space-y-4">
                <p class="text-xs text-gray-600 dark:text-gray-400">
                    Pilih tahap pipeline baru untuk prospek <strong>{{ lead.company_name }}</strong>.
                </p>

                <SelectInput 
                    v-model="stageForm.lead_stage_id" 
                    label="Tahap Pipeline Baru *" 
                    :options="stages.map(s => ({ value: s.lead_stage_id, label: `${s.name} (${s.probability_percent}%)` }))" 
                    :errorMessage="stageForm.errors.lead_stage_id"
                    required 
                />
            </div>
            <template #footer>
                <SecondaryButton label="Batal" @click="showStageModal = false" :disabled="stageForm.processing" />
                <PrimaryButton 
                    label="Simpan Perubahan Tahap" 
                    :icon="Check" 
                    class="shadow-2xs" 
                    @click="submitUpdateStage" 
                    :isLoading="stageForm.processing"
                    :disabled="stageForm.processing" 
                />
            </template>
        </BottomSheet>

    </AuthenticatedLayout>
</template>
