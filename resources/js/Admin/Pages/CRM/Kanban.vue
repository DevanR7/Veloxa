<script setup>
import { ref, computed, watch } from 'vue';
import { Head, router, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import Modal from '@/Components/UI/Modal.vue';
import StatCard from '@/Components/Dashboard/StatCard.vue';
import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Badge from '@/Components/Badge.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';

import { 
    Plus, 
    GripVertical, 
    Phone, 
    User, 
    TrendingUp, 
    Users, 
    CircleDollarSign, 
    Award, 
    Search, 
    X, 
    Calendar, 
    Tag,
    Loader2,
    CheckCircle2,
    XCircle,
    SlidersHorizontal,
    RotateCcw
} from 'lucide-vue-next';

const props = defineProps({
    stages: Array,
    employees: Array,
    metrics: Object,
    tabCounts: Object,
    filters: Object,
});

// Format Currency
const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

// Filter & Tab State
const activeTab = ref(props.filters?.tab || 'all');
const searchQuery = ref(props.filters?.search || '');
const selectedEmployee = ref(props.filters?.employee_id || '');
let searchDebounceTimeout = null;

// TabSwitcher Options (Rule 4 & 5)
const tabOptions = computed(() => [
    { label: 'Semua Prospek', value: 'all', count: props.tabCounts?.all || 0, icon: Users },
    { label: 'Pipeline Berjalan', value: 'open', count: props.tabCounts?.open || 0, icon: TrendingUp },
    { label: 'Deals Menang', value: 'won', count: props.tabCounts?.won || 0, icon: CheckCircle2 },
    { label: 'Deals Kalah', value: 'lost', count: props.tabCounts?.lost || 0, icon: XCircle },
]);

const applyFilters = () => {
    router.get(route('admin.crm.leads.index'), {
        search: searchQuery.value || undefined,
        employee_id: selectedEmployee.value || undefined,
        tab: activeTab.value !== 'all' ? activeTab.value : undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

watch(activeTab, () => {
    applyFilters();
});

const onSearchInput = () => {
    clearTimeout(searchDebounceTimeout);
    searchDebounceTimeout = setTimeout(() => {
        applyFilters();
    }, 300);
};

const onEmployeeChange = () => {
    applyFilters();
};

const resetFilters = () => {
    searchQuery.value = '';
    selectedEmployee.value = '';
    activeTab.value = 'all';
    applyFilters();
};

const hasActiveFilters = computed(() => {
    return Boolean(searchQuery.value || selectedEmployee.value || activeTab.value !== 'all');
});

// Total count of leads currently visible on board
const currentLeadsCount = computed(() => {
    if (!props.stages) return 0;
    return props.stages.reduce((sum, s) => sum + (s.leads?.length || 0), 0);
});

// Create Lead Form
const isCreateModalOpen = ref(false);
const form = useForm({
    company_name: '',
    first_name: '',
    last_name: '',
    email: '',
    phone_number: '',
    lead_source: '',
    lead_stage_id: '',
    expected_value: 0,
    expected_closing_date: null,
    assigned_employee_id: '',
    notes: '',
});

const openCreateModal = (stageId = null) => {
    form.reset();
    form.lead_stage_id = stageId || (props.stages[0]?.lead_stage_id ?? '');
    isCreateModalOpen.value = true;
};

const submitCreate = () => {
    form.post(route('admin.crm.leads.store'), {
        preserveScroll: true,
        onSuccess: () => {
            isCreateModalOpen.value = false;
            form.reset();
        }
    });
};

// Drag and Drop Logic
const draggedLeadId = ref(null);
const dragOverStageId = ref(null);
const isUpdatingStage = ref(false);

const onDragStart = (leadId) => {
    draggedLeadId.value = leadId;
};

const onDragOver = (e, stageId) => {
    e.preventDefault();
    dragOverStageId.value = stageId;
};

const onDragLeave = (stageId) => {
    if (dragOverStageId.value === stageId) {
        dragOverStageId.value = null;
    }
};

const onDrop = (stageId) => {
    dragOverStageId.value = null;
    if (!draggedLeadId.value) return;

    const leadId = draggedLeadId.value;
    draggedLeadId.value = null;
    isUpdatingStage.value = true;

    router.patch(route('admin.crm.leads.update-stage', leadId), {
        lead_stage_id: stageId
    }, {
        preserveScroll: true,
        onFinish: () => {
            isUpdatingStage.value = false;
        }
    });
};

// Compute Stage Total Value
const getStageTotalValue = (stage) => {
    if (!stage.leads || stage.leads.length === 0) return 0;
    return stage.leads.reduce((sum, l) => sum + (parseFloat(l.expected_value) || 0), 0);
};

// Lead Source Options
const leadSourceOptions = [
    { value: '', label: 'Pilih Sumber Prospek (Opsional)' },
    { value: 'Website', label: '🌐 Website Perusahaan' },
    { value: 'WhatsApp', label: '💬 WhatsApp / Chat' },
    { value: 'Telepon / Cold Call', label: '📞 Telepon / Cold Call' },
    { value: 'Pameran / Event', label: '🎪 Pameran / Event' },
    { value: 'Referensi / Rekomendasi', label: '🤝 Referensi / Rekomendasi' },
    { value: 'Media Sosial', label: '📱 Media Sosial' },
    { value: 'Lainnya', label: '📄 Lainnya' },
];
</script>

<template>
    <Head title="CRM & Pipeline Penjualan" />

    <AuthenticatedLayout>
        <PageHeader 
            title="CRM Pipeline" 
            subtitle="Pantau dan kelola prospek bisnis dari kontak pertama hingga kesepakatan berhasil."
        >
            <PrimaryButton :icon="Plus" label="Tambah Lead" @click="openCreateModal(stages[0]?.lead_stage_id)" />
        </PageHeader>

        <!-- Rule 10: 4 Metric KPI Summary Cards using StatCard Component -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
            <StatCard 
                title="Total Prospek" 
                :value="metrics?.total_leads ?? 0" 
                :icon="Users" 
                color="blue" 
            />
            <StatCard 
                title="Forecast Terbobot" 
                :value="metrics?.weighted_pipeline ?? 0" 
                :icon="TrendingUp" 
                color="purple" 
                :isCurrency="true" 
            />
            <StatCard 
                title="Nilai Total Pipeline" 
                :value="metrics?.unweighted_pipeline ?? 0" 
                :icon="CircleDollarSign" 
                color="green" 
                :isCurrency="true" 
            />
            <StatCard 
                title="Deals Menang (Won)" 
                :value="`${metrics?.won_deals_count ?? 0} Deals`" 
                :icon="Award" 
                color="orange" 
            />
        </div>

        <!-- Rule 8: FolderTabCounter Pattern (Menempel di kanan atas container tabel/board) -->
        <FolderTabCounter 
            :current="currentLeadsCount" 
            :total="metrics?.total_leads ?? 0" 
            label="Prospek" 
        />

        <!-- Container Utama Modern Classic ERP (rounded-b-md rounded-tl-md rounded-tr-none) -->
        <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none border border-gray-200/90 dark:border-gray-800 shadow-2xs relative overflow-hidden">
            
            <!-- Toolbar Wrapper dengan Hierarki 2 Baris (Rule 4 & 5) -->
            <div class="bg-gray-50/60 dark:bg-gray-800/40 rounded-tl-md">
                <!-- Baris Atas: TabSwitcher (Filter Cakupan Global) -->
                <div class="p-3.5 flex justify-between items-center flex-wrap gap-3">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                </div>

                <!-- Pembatas Tipis (Divider Border) -->
                <div class="border-t border-gray-200/80 dark:border-gray-800"></div>

                <!-- Baris Bawah: Filter Kondisional Dinamis Menggunakan TextInput & SelectInput -->
                <div class="p-3 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full">
                        <!-- Search Box Menggunakan TextInput Component -->
                        <div class="w-full sm:w-80">
                            <TextInput 
                                v-model="searchQuery" 
                                @input="onSearchInput"
                                :leftIcon="Search"
                                placeholder="Cari perusahaan, kontak, email, telepon..." 
                            />
                        </div>

                        <!-- Sales PIC Filter Menggunakan SelectInput Component -->
                        <div class="w-full sm:w-64">
                            <SelectInput 
                                v-model="selectedEmployee" 
                                @change="onEmployeeChange"
                                :options="[{ value: '', label: 'Semua Sales PIC' }, ...employees.map(e => ({ value: e.id, label: `${e.first_name} ${e.last_name || ''}` }))]" 
                            />
                        </div>

                        <!-- Reset Filter Button -->
                        <button 
                            v-if="hasActiveFilters" 
                            @click="resetFilters" 
                            class="inline-flex items-center gap-1 text-xs font-semibold text-rose-600 dark:text-rose-400 hover:text-rose-700 dark:hover:text-rose-300 py-1.5 px-2.5 rounded-md hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors self-center shrink-0"
                            title="Reset seluruh filter pencarian dan tab"
                        >
                            <RotateCcw class="w-3.5 h-3.5" />
                            Reset Filter
                        </button>
                    </div>
                </div>
            </div>

            <!-- Kanban Board Area -->
            <div class="p-4 border-t border-gray-200/80 dark:border-gray-800 relative bg-gray-100/40 dark:bg-gray-950/20">
                <!-- Loading Overlay during Stage Update -->
                <div 
                    v-if="isUpdatingStage" 
                    class="absolute inset-0 z-30 bg-white/50 dark:bg-gray-900/50 backdrop-blur-[1px] flex items-center justify-center rounded-md"
                >
                    <div class="bg-white dark:bg-gray-800 px-4 py-2.5 rounded-md shadow-md border border-gray-200 dark:border-gray-700 flex items-center gap-2 text-xs font-semibold text-gray-700 dark:text-gray-200">
                        <Loader2 class="w-4 h-4 animate-spin text-blue-600" />
                        Memperbarui tahap prospek...
                    </div>
                </div>

                <div class="flex gap-4 overflow-x-auto pb-4 snap-x">
                    <div 
                        v-for="stage in stages" 
                        :key="stage.lead_stage_id"
                        class="min-w-[320px] w-[320px] bg-white dark:bg-gray-900 border border-gray-200/90 dark:border-gray-800 rounded-md flex flex-col snap-center shrink-0 shadow-2xs transition-colors duration-150"
                        :class="{ 'ring-2 ring-blue-500/50 bg-blue-50/20 dark:bg-blue-950/20': dragOverStageId === stage.lead_stage_id }"
                        @dragover="onDragOver($event, stage.lead_stage_id)"
                        @dragleave="onDragLeave(stage.lead_stage_id)"
                        @drop="onDrop(stage.lead_stage_id)"
                    >
                        <!-- Stage Header -->
                        <div 
                            class="p-3 border-b border-gray-200/80 dark:border-gray-700/60 flex justify-between items-center bg-gray-50/70 dark:bg-gray-800/60 rounded-t-md" 
                            :style="`border-top: 4px solid ${stage.color_hex}`"
                        >
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <h3 class="font-bold text-sm text-gray-900 dark:text-white">{{ stage.name }}</h3>
                                    <Badge variant="secondary" class="!text-[10px] !px-1.5 !py-0">
                                        {{ stage.probability_percent }}%
                                    </Badge>
                                </div>
                                <span class="text-[11px] font-mono text-gray-500 dark:text-gray-400 font-medium">
                                    {{ formatCurrency(getStageTotalValue(stage)) }}
                                </span>
                            </div>
                            <span class="bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300 text-xs font-bold font-mono px-2 py-0.5 rounded-full border border-gray-200 dark:border-gray-600 shadow-2xs">
                                {{ stage.leads?.length || 0 }}
                            </span>
                        </div>

                        <!-- Stage Cards Container -->
                        <div class="p-2.5 flex-1 overflow-y-auto space-y-2.5 min-h-[360px] max-h-[calc(100vh-340px)] bg-gray-50/30 dark:bg-gray-900/40">
                            <div 
                                v-for="lead in stage.leads" 
                                :key="lead.lead_id"
                                draggable="true"
                                @dragstart="onDragStart(lead.lead_id)"
                                class="bg-white dark:bg-gray-800/90 p-3 rounded-md shadow-2xs border border-gray-200/80 dark:border-gray-700/60 cursor-grab active:cursor-grabbing hover:border-blue-300 dark:hover:border-blue-600 hover:shadow-xs transition-all relative group"
                                :class="{ 'opacity-40': draggedLeadId === lead.lead_id }"
                            >
                                <!-- Clickable Card Body -->
                                <Link :href="route('admin.crm.leads.show', lead.lead_id)" class="absolute inset-0 z-10"></Link>
                                
                                <div class="flex justify-between items-start gap-2 mb-1.5">
                                    <h4 class="font-bold text-sm text-gray-900 dark:text-white line-clamp-1 flex-1 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors">
                                        {{ lead.company_name }}
                                    </h4>
                                    <div class="text-gray-400 cursor-move shrink-0 z-20 group-hover:text-gray-600 dark:group-hover:text-gray-200">
                                        <GripVertical class="w-4 h-4" />
                                    </div>
                                </div>

                                <!-- Contact info -->
                                <div class="space-y-0.5 text-xs text-gray-600 dark:text-gray-400 mb-2">
                                    <div v-if="lead.first_name || lead.last_name" class="flex items-center gap-1.5">
                                        <User class="w-3.5 h-3.5 text-gray-400 shrink-0" />
                                        <span class="truncate">{{ lead.first_name }} {{ lead.last_name }}</span>
                                    </div>
                                    <div v-if="lead.phone_number" class="flex items-center gap-1.5 font-mono">
                                        <Phone class="w-3.5 h-3.5 text-gray-400 shrink-0" />
                                        <span class="truncate">{{ lead.phone_number }}</span>
                                    </div>
                                </div>

                                <!-- Badges: Source & Target Date using Badge Component -->
                                <div v-if="lead.lead_source || lead.expected_closing_date" class="flex flex-wrap items-center gap-1 mb-2">
                                    <Badge v-if="lead.lead_source" variant="secondary" class="!text-[10px] !px-1.5 !py-0">
                                        <Tag class="w-2.5 h-2.5 mr-1 text-gray-400" />
                                        {{ lead.lead_source }}
                                    </Badge>
                                    <Badge v-if="lead.expected_closing_date" variant="warning" class="!text-[10px] !px-1.5 !py-0 font-mono">
                                        <Calendar class="w-2.5 h-2.5 mr-1 text-amber-500" />
                                        {{ new Date(lead.expected_closing_date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' }) }}
                                    </Badge>
                                </div>

                                <!-- Card Footer: Expected Value & PIC Avatar -->
                                <div class="flex justify-between items-center pt-2 border-t border-gray-100 dark:border-gray-700/60">
                                    <span class="font-bold font-mono text-xs sm:text-sm text-blue-600 dark:text-blue-400">
                                        {{ formatCurrency(lead.expected_value) }}
                                    </span>
                                    <div class="flex items-center">
                                        <div 
                                            v-if="lead.pic_employee" 
                                            class="w-5 h-5 rounded-full bg-indigo-100 dark:bg-indigo-900/70 flex items-center justify-center text-[9px] font-bold text-indigo-700 dark:text-indigo-300 ring-1 ring-white dark:ring-gray-900" 
                                            :title="`PIC: ${lead.pic_employee.first_name} ${lead.pic_employee.last_name || ''}`"
                                        >
                                            {{ lead.pic_employee.first_name?.charAt(0) || 'P' }}
                                        </div>
                                        <span v-else class="text-[9px] text-gray-400 italic">No PIC</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Add Lead Button in Stage -->
                            <button 
                                @click="openCreateModal(stage.lead_stage_id)" 
                                class="w-full py-2 rounded-md border border-dashed border-gray-300 dark:border-gray-700 text-gray-500 dark:text-gray-400 hover:text-blue-600 hover:border-blue-400 hover:bg-blue-50/50 dark:hover:bg-blue-950/20 text-xs font-medium transition-colors flex items-center justify-center gap-1.5"
                            >
                                <Plus class="w-3.5 h-3.5" /> Tambah di Tahap Ini
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Create Lead Modal -->
        <Modal :show="isCreateModalOpen" @close="isCreateModalOpen = false" maxWidth="lg">
            <form @submit.prevent="submitCreate">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center bg-gray-50/50 dark:bg-gray-800/40 rounded-t-md">
                    <div>
                        <h2 class="text-base font-bold text-gray-900 dark:text-white">Tambah Lead Baru</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Daftarkan prospek klien baru ke dalam pipeline CRM.</p>
                    </div>
                    <button type="button" @click="isCreateModalOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto">
                    <!-- Company Name -->
                    <TextInput 
                        v-model="form.company_name" 
                        label="Nama Perusahaan *" 
                        placeholder="Contoh: PT Sumber Rezeki Sentosa"
                        :errorMessage="form.errors.company_name" 
                        required 
                    />
                    
                    <!-- Contact Names -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <TextInput 
                            v-model="form.first_name" 
                            label="Nama Depan Kontak" 
                            placeholder="Contoh: Budi"
                            :errorMessage="form.errors.first_name" 
                        />
                        <TextInput 
                            v-model="form.last_name" 
                            label="Nama Belakang Kontak" 
                            placeholder="Contoh: Santoso"
                            :errorMessage="form.errors.last_name" 
                        />
                    </div>
                    
                    <!-- Phone & Email -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <TextInput 
                            v-model="form.phone_number" 
                            label="No. Telepon / WhatsApp" 
                            placeholder="Contoh: 081234567890"
                            :errorMessage="form.errors.phone_number" 
                        />
                        <TextInput 
                            v-model="form.email" 
                            label="Alamat Email" 
                            type="email" 
                            placeholder="budi@perusahaan.com"
                            :errorMessage="form.errors.email" 
                        />
                    </div>

                    <!-- Source & Target Closing -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <SelectInput 
                            v-model="form.lead_source" 
                            label="Sumber Prospek" 
                            :options="leadSourceOptions" 
                            :errorMessage="form.errors.lead_source" 
                        />
                        <DateInput 
                            v-model="form.expected_closing_date" 
                            label="Target Tanggal Closing" 
                            placeholder="Pilih target closing..."
                            :errorMessage="form.errors.expected_closing_date" 
                        />
                    </div>

                    <!-- Stage & Expected Value -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <SelectInput 
                            v-model="form.lead_stage_id" 
                            label="Tahap Pipeline *" 
                            :options="stages.map(s => ({ value: s.lead_stage_id, label: `${s.name} (${s.probability_percent}%)` }))" 
                            :errorMessage="form.errors.lead_stage_id" 
                            required 
                        />
                        <CurrencyInput 
                            v-model="form.expected_value" 
                            label="Estimasi Nilai Prospek *" 
                            :errorMessage="form.errors.expected_value" 
                            required 
                        />
                    </div>

                    <!-- Assigned PIC -->
                    <SelectInput 
                        v-model="form.assigned_employee_id" 
                        label="Assigned PIC (Sales)" 
                        :options="[{ value: '', label: 'Pilih Sales PIC (Opsional)' }, ...employees.map(e => ({ value: e.id, label: `${e.first_name} ${e.last_name || ''}` }))]" 
                        :errorMessage="form.errors.assigned_employee_id" 
                    />

                    <!-- Notes -->
                    <TextareaInput 
                        v-model="form.notes" 
                        label="Catatan Awal Prospek" 
                        placeholder="Detail kebutuhan klien, referensi pembicaraan awal, dll..."
                        rows="2"
                        :errorMessage="form.errors.notes" 
                    />
                </div>

                <div class="px-6 py-3.5 bg-gray-50 dark:bg-gray-800/60 border-t border-gray-200 dark:border-gray-700 flex justify-end gap-2.5 rounded-b-md">
                    <SecondaryButton label="Batal" @click="isCreateModalOpen = false" :disabled="form.processing" />
                    <PrimaryButton 
                        type="submit" 
                        label="Simpan Lead" 
                        :isLoading="form.processing" 
                        :disabled="form.processing" 
                    />
                </div>
            </form>
        </Modal>

    </AuthenticatedLayout>
</template>
