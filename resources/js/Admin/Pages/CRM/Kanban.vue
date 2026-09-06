<script setup>
import { ref, computed } from 'vue';
import { Head, router, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import Modal from '@/Components/UI/Modal.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';

import { Plus, GripVertical, Building, Phone, User, TrendingUp } from 'lucide-vue-next';

const props = defineProps({
    stages: Array,
    employees: Array,
});

// Format Currency
const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

// Forecasting
const pipelineValue = computed(() => {
    let total = 0;
    props.stages.forEach(stage => {
        stage.leads.forEach(lead => {
            total += parseFloat(lead.expected_value || 0) * (stage.probability_percent / 100);
        });
    });
    return total;
});

// Create Form
const isCreateModalOpen = ref(false);
const form = useForm({
    company_name: '',
    first_name: '',
    last_name: '',
    email: '',
    phone_number: '',
    expected_value: 0,
    lead_stage_id: '',
    assigned_employee_id: '',
});

const openCreateModal = (stageId = null) => {
    form.reset();
    if (stageId) form.lead_stage_id = stageId;
    isCreateModalOpen.value = true;
};

const submitCreate = () => {
    form.post(route('admin.crm.leads.store'), {
        onSuccess: () => {
            isCreateModalOpen.value = false;
        }
    });
};

// Drag and Drop Logic
const draggedLeadId = ref(null);

const onDragStart = (leadId) => {
    draggedLeadId.value = leadId;
};

const onDrop = (stageId) => {
    if (!draggedLeadId.value) return;
    
    router.patch(route('admin.crm.leads.update-stage', draggedLeadId.value), {
        lead_stage_id: stageId
    }, {
        preserveScroll: true,
        onFinish: () => {
            draggedLeadId.value = null;
        }
    });
};
</script>

<template>
    <Head title="CRM & Pipeline" />

    <AuthenticatedLayout>
        <PageHeader title="CRM Pipeline" subtitle="Kelola prospek dari kontak pertama hingga kesepakatan berhasil.">
            <PrimaryButton :icon="Plus" label="Tambah Lead" @click="openCreateModal(stages[0]?.lead_stage_id)" />
        </PageHeader>

        <!-- Forecasting Banner -->
        <div class="mb-6 bg-gradient-to-r from-blue-600 to-indigo-700 rounded-xl p-4 md:p-6 text-white shadow-lg flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="p-3 bg-white/20 rounded-lg backdrop-blur-sm">
                    <TrendingUp class="w-8 h-8 text-white" />
                </div>
                <div>
                    <h3 class="text-sm font-medium text-blue-100 uppercase tracking-wider">Estimasi Nilai Pipeline (Forecasting)</h3>
                    <p class="text-2xl md:text-3xl font-black mt-1">{{ formatCurrency(pipelineValue) }}</p>
                </div>
            </div>
            <div class="text-right text-sm text-blue-100 max-w-sm hidden md:block">
                Forecasting dihitung berdasarkan peluang (probability) dari masing-masing stage dikali nilai prospek (expected value).
            </div>
        </div>

        <!-- Kanban Board -->
        <div class="flex gap-4 overflow-x-auto pb-4 snap-x">
            <div 
                v-for="stage in stages" 
                :key="stage.lead_stage_id"
                class="min-w-[320px] w-[320px] bg-gray-100/50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-xl flex flex-col snap-center shrink-0"
                @dragover.prevent
                @drop="onDrop(stage.lead_stage_id)"
            >
                <!-- Stage Header -->
                <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center bg-white/50 dark:bg-gray-900/50 rounded-t-xl" :style="`border-top: 4px solid ${stage.color_hex}`">
                    <div>
                        <h3 class="font-bold text-gray-900 dark:text-white">{{ stage.name }}</h3>
                        <span class="text-xs text-gray-500 font-medium">{{ stage.probability_percent }}% Probability</span>
                    </div>
                    <span class="bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 text-xs font-bold px-2.5 py-1 rounded-full">
                        {{ stage.leads.length }}
                    </span>
                </div>

                <!-- Stage Cards -->
                <div class="p-3 flex-1 overflow-y-auto space-y-3 min-h-[300px]">
                    <div 
                        v-for="lead in stage.leads" 
                        :key="lead.lead_id"
                        draggable="true"
                        @dragstart="onDragStart(lead.lead_id)"
                        class="bg-white dark:bg-gray-900 p-4 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 cursor-grab active:cursor-grabbing hover:shadow-md transition-shadow relative group"
                    >
                        <Link :href="route('admin.crm.leads.show', lead.lead_id)" class="absolute inset-0 z-10"></Link>
                        
                        <div class="flex justify-between items-start mb-2">
                            <h4 class="font-bold text-gray-900 dark:text-white line-clamp-1 flex-1">{{ lead.company_name }}</h4>
                            <div class="text-gray-400 cursor-move shrink-0 ml-2 z-20">
                                <GripVertical class="w-4 h-4" />
                            </div>
                        </div>

                        <div class="space-y-1.5 text-xs text-gray-600 dark:text-gray-400 mb-3">
                            <div v-if="lead.first_name || lead.last_name" class="flex items-center gap-1.5">
                                <User class="w-3.5 h-3.5" />
                                <span>{{ lead.first_name }} {{ lead.last_name }}</span>
                            </div>
                            <div v-if="lead.phone_number" class="flex items-center gap-1.5">
                                <Phone class="w-3.5 h-3.5" />
                                <span>{{ lead.phone_number }}</span>
                            </div>
                        </div>

                        <div class="flex justify-between items-center pt-3 border-t border-gray-100 dark:border-gray-800">
                            <span class="font-bold text-blue-600 dark:text-blue-400">{{ formatCurrency(lead.expected_value) }}</span>
                            <div class="flex -space-x-2">
                                <div v-if="lead.pic_employee" class="w-6 h-6 rounded-full bg-indigo-100 dark:bg-indigo-900 flex items-center justify-center text-[10px] font-bold text-indigo-700 dark:text-indigo-300 ring-2 ring-white dark:ring-gray-900" :title="lead.pic_employee.first_name">
                                    {{ lead.pic_employee.first_name.charAt(0) }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <button @click="openCreateModal(stage.lead_stage_id)" class="w-full py-2.5 rounded-lg border-2 border-dashed border-gray-300 dark:border-gray-600 text-gray-500 dark:text-gray-400 hover:text-blue-600 hover:border-blue-500 hover:bg-blue-50 dark:hover:bg-blue-900/20 text-sm font-medium transition-colors flex items-center justify-center gap-2">
                        <Plus class="w-4 h-4" /> Tambah Lead
                    </button>
                </div>
            </div>
        </div>

        <!-- Create Lead Modal -->
        <Modal :show="isCreateModalOpen" @close="isCreateModalOpen = false" maxWidth="lg">
            <form @submit.prevent="submitCreate">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">Tambah Lead Baru</h2>
                </div>
                <div class="p-6 space-y-4">
                    <TextInput v-model="form.company_name" label="Nama Perusahaan *" :error="form.errors.company_name" required />
                    
                    <div class="grid grid-cols-2 gap-4">
                        <TextInput v-model="form.first_name" label="Nama Depan" :error="form.errors.first_name" />
                        <TextInput v-model="form.last_name" label="Nama Belakang" :error="form.errors.last_name" />
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <TextInput v-model="form.phone_number" label="No. Telepon" :error="form.errors.phone_number" />
                        <TextInput v-model="form.email" label="Email" type="email" :error="form.errors.email" />
                    </div>

                    <SelectInput 
                        v-model="form.lead_stage_id" 
                        label="Stage *" 
                        :options="stages.map(s => ({ value: s.lead_stage_id, label: s.name }))" 
                        :error="form.errors.lead_stage_id" 
                        required 
                    />

                    <CurrencyInput v-model="form.expected_value" label="Expected Value (Estimasi Nilai) *" :error="form.errors.expected_value" required />

                    <SelectInput 
                        v-model="form.assigned_employee_id" 
                        label="Assigned PIC (Sales)" 
                        :options="employees.map(e => ({ value: e.id, label: `${e.first_name} ${e.last_name || ''}` }))" 
                        :error="form.errors.assigned_employee_id" 
                    />
                </div>
                <div class="px-6 py-4 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-200 dark:border-gray-700 flex justify-end gap-3 rounded-b-lg">
                    <button type="button" @click="isCreateModalOpen = false" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">Batal</button>
                    <PrimaryButton type="submit" label="Simpan Lead" :isLoading="form.processing" />
                </div>
            </form>
        </Modal>

    </AuthenticatedLayout>
</template>
