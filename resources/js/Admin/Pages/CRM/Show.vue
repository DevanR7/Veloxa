<script setup>
import { ref } from 'vue';
import { Head, router, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import WorkflowActionCard from '@/Components/UI/WorkflowActionCard.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import dayjs from 'dayjs';

import { Building, Phone, Mail, MapPin, User, Calendar, Activity, CheckCircle2 } from 'lucide-vue-next';

const props = defineProps({
    lead: Object,
    stages: Array,
});

// Format Currency
const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

// Status Badge
const getStatusColor = (stage) => {
    if (stage.is_won_state) return 'bg-green-100 text-green-800 border-green-200';
    if (stage.is_terminal_state && !stage.is_won_state) return 'bg-red-100 text-red-800 border-red-200';
    return 'bg-blue-100 text-blue-800 border-blue-200';
};

// Activity Form
const activityForm = useForm({
    type: 'note',
    description: '',
});

const submitActivity = () => {
    activityForm.post(route('admin.crm.lead-activities.store', props.lead.lead_id), {
        onSuccess: () => activityForm.reset()
    });
};

const convertToClient = () => {
    if (confirm('Apakah Anda yakin ingin mengkonversi Lead ini menjadi Klien permanen?')) {
        router.post(route('admin.crm.leads.convert', props.lead.lead_id));
    }
};
</script>

<template>
    <Head :title="`Lead: ${lead.company_name}`" />

    <AuthenticatedLayout>
        <PageHeader 
            :title="lead.company_name" 
            :subtitle="`PIC: ${lead.first_name || ''} ${lead.last_name || ''}`" 
            :backUrl="route('admin.crm.leads.index')"
        >
            <div class="flex gap-2">
                <span :class="['px-3 py-1 text-sm font-medium border rounded-full', getStatusColor(lead.stage)]">
                    {{ lead.stage.name }} ({{ lead.stage.probability_percent }}%)
                </span>
            </div>
        </PageHeader>

        <!-- Pipeline Workflow Card -->
        <WorkflowActionCard 
            title="Pipeline Status" 
            :description="`Tahap prospek saat ini: ${lead.stage?.name || '-'}`"
            variant="sky"
        >
            <template #actions>
                <div class="w-full md:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <PrimaryButton 
                        v-if="lead.stage?.is_won_state && !lead.converted_client_id" 
                        label="Convert to Client" 
                        @click="convertToClient"
                        class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-sm w-full sm:w-auto justify-center" 
                    />
                    
                    <div v-if="lead.converted_client_id" class="px-3 py-1.5 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 rounded-lg text-xs font-semibold border border-emerald-200 dark:border-emerald-800 flex items-center justify-center gap-2 w-full sm:w-auto">
                        <CheckCircle2 class="w-4 h-4 text-emerald-500" />
                        Telah Dikonversi ke Klien
                    </div>
                </div>
            </template>
        </WorkflowActionCard>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-6">
            
            <!-- Left Column: Info -->
            <div class="lg:col-span-1 space-y-6">
                <!-- Lead Info -->
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                    <div class="p-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                        <h3 class="font-bold text-gray-900 dark:text-white">Informasi Prospek</h3>
                    </div>
                    <div class="p-4 space-y-4 text-sm text-gray-700 dark:text-gray-300">
                        <div class="flex items-start gap-3">
                            <Building class="w-5 h-5 text-gray-400 shrink-0 mt-0.5" />
                            <div>
                                <div class="font-medium">Perusahaan</div>
                                <div>{{ lead.company_name }}</div>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <User class="w-5 h-5 text-gray-400 shrink-0 mt-0.5" />
                            <div>
                                <div class="font-medium">Contact Person</div>
                                <div>{{ lead.first_name }} {{ lead.last_name }}</div>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <Phone class="w-5 h-5 text-gray-400 shrink-0 mt-0.5" />
                            <div>
                                <div class="font-medium">Telepon</div>
                                <div>{{ lead.phone_number || '-' }}</div>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <Mail class="w-5 h-5 text-gray-400 shrink-0 mt-0.5" />
                            <div>
                                <div class="font-medium">Email</div>
                                <div>{{ lead.email || '-' }}</div>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <MapPin class="w-5 h-5 text-gray-400 shrink-0 mt-0.5" />
                            <div>
                                <div class="font-medium">Alamat</div>
                                <div>{{ lead.address || '-' }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Deal Info -->
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                    <div class="p-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                        <h3 class="font-bold text-gray-900 dark:text-white">Informasi Deal</h3>
                    </div>
                    <div class="p-4 space-y-4 text-sm text-gray-700 dark:text-gray-300">
                        <div>
                            <div class="text-gray-500 text-xs uppercase font-bold tracking-wider mb-1">Expected Value</div>
                            <div class="font-bold text-lg text-blue-600 dark:text-blue-400">{{ formatCurrency(lead.expected_value) }}</div>
                        </div>
                        <div v-if="lead.pic_employee">
                            <div class="text-gray-500 text-xs uppercase font-bold tracking-wider mb-1">Assigned To (Sales)</div>
                            <div>{{ lead.pic_employee.first_name }} {{ lead.pic_employee.last_name }}</div>
                        </div>
                        <div v-if="lead.expected_closing_date">
                            <div class="text-gray-500 text-xs uppercase font-bold tracking-wider mb-1">Expected Closing Date</div>
                            <div>{{ dayjs(lead.expected_closing_date).format('DD MMM YYYY') }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Activities -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Add Activity -->
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden p-5">
                    <h3 class="font-bold text-gray-900 dark:text-white mb-4">Catat Aktivitas Baru</h3>
                    <form @submit.prevent="submitActivity" class="space-y-4">
                        <div class="flex gap-4">
                            <div class="w-1/3">
                                <SelectInput 
                                    v-model="activityForm.type" 
                                    label="Jenis Aktivitas" 
                                    :options="[
                                        {value:'note', label:'📝 Catatan Internal'},
                                        {value:'call', label:'📞 Panggilan Telepon'},
                                        {value:'whatsapp', label:'💬 Pesan WhatsApp'},
                                        {value:'email', label:'✉️ Email'},
                                        {value:'meeting', label:'🤝 Meeting / Pertemuan'}
                                    ]" 
                                />
                            </div>
                            <div class="w-2/3">
                                <TextInput 
                                    v-model="activityForm.description" 
                                    label="Deskripsi / Hasil Aktivitas" 
                                    placeholder="Tulis detail aktivitas..." 
                                    required 
                                />
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <PrimaryButton type="submit" label="Simpan Aktivitas" :isLoading="activityForm.processing" />
                        </div>
                    </form>
                </div>

                <!-- Timeline -->
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                    <div class="p-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 flex justify-between items-center">
                        <h3 class="font-bold text-gray-900 dark:text-white flex items-center gap-2">
                            <Activity class="w-5 h-5 text-gray-500" />
                            Activity Timeline
                        </h3>
                    </div>
                    <div class="p-6">
                        <div v-if="lead.activities.length === 0" class="text-center text-gray-500 py-8">
                            Belum ada aktivitas yang tercatat.
                        </div>
                        <div v-else class="relative border-l border-gray-200 dark:border-gray-700 ml-3 space-y-8">
                            <div v-for="act in lead.activities" :key="act.lead_activity_id" class="mb-8 ml-6 last:mb-0">
                                <span class="absolute flex items-center justify-center w-6 h-6 bg-blue-100 rounded-full -left-3 ring-8 ring-white dark:ring-gray-900 dark:bg-blue-900 text-blue-800 dark:text-blue-300">
                                    <Activity class="w-3 h-3" />
                                </span>
                                <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-lg border border-gray-100 dark:border-gray-700">
                                    <div class="flex justify-between items-start mb-1">
                                        <div class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                            <span class="uppercase text-xs tracking-wider text-blue-600 dark:text-blue-400">[{{ act.type }}]</span>
                                            <span v-if="act.user">{{ act.user.name }}</span>
                                            <span v-else>Sistem</span>
                                        </div>
                                        <time class="mb-1 text-xs font-normal text-gray-400">{{ dayjs(act.created_at).format('DD MMM YYYY, HH:mm') }}</time>
                                    </div>
                                    <p class="text-sm font-normal text-gray-600 dark:text-gray-300">{{ act.description }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
