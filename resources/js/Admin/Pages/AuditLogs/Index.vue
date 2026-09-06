<script setup>
import { ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';

import Column from 'primevue/column';
import Select from 'primevue/select';
import Button from 'primevue/button';
import throttle from 'lodash/throttle';

// DAUR ULANG: Import komponen SVG resmi dari Lucide
import { RefreshCw, Bot, User, Eye } from 'lucide-vue-next';

import DataTable from '@/Components/UI/DataTable.vue'; 
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import Modal from '@/Components/UI/Modal.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import DateInput from '@/Components/Form/DateInput.vue'; 
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';

const props = defineProps({
    logs: Object,
    users: Array,
    subjects: Array,
    filters: Object,
});

const form = ref({
    user_id: props.filters.user_id || null,
    user_type: props.filters.user_type || null,
    action: props.filters.action || null,
    subject_type: props.filters.subject_type || null,
    date_range: (props.filters.start_date && props.filters.end_date) 
        ? [new Date(props.filters.start_date), new Date(props.filters.end_date)] 
        : null,
});

const isDetailModalOpen = ref(false);
const selectedLog = ref(null);

const actionOptions = [
    { label: 'Create', value: 'create' },
    { label: 'Update', value: 'update' },
    { label: 'Delete', value: 'delete' },
    { label: 'Login', value: 'login' },
    { label: 'Logout', value: 'logout' },
];

const userTypeOptions = [
    { label: 'Semua Tipe', value: null },
    { label: 'User Admin', value: 'admin' },
    { label: 'User Klien', value: 'client' },
];

const getSeverityClass = (action) => {
    switch (action?.toLowerCase()) {
        case 'create': return 'bg-green-50 text-green-600 border-green-200 dark:bg-green-900/30 dark:text-green-400 dark:border-green-800';
        case 'update': return 'bg-blue-50 text-blue-600 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800';
        case 'delete': return 'bg-red-50 text-red-600 border-red-200 dark:bg-red-900/30 dark:text-red-400 dark:border-red-800';
        case 'login': return 'bg-orange-50 text-orange-600 border-orange-200 dark:bg-orange-900/30 dark:text-orange-400 dark:border-orange-800';
        default: return 'bg-gray-50 text-gray-600 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700';
    }
};

const formatDate = (date) => date ? new Date(date.getTime() - (date.getTimezoneOffset() * 60000)).toISOString().split('T')[0] : null;

const getFiltersPayload = (overrides = {}) => {
    let start = null;
    let end = null;

    if (form.value.date_range && form.value.date_range.length > 0) {
        start = formatDate(form.value.date_range[0]);
        end = form.value.date_range[1] ? formatDate(form.value.date_range[1]) : start;
    }

    return {
        user_id: form.value.user_id,
        user_type: form.value.user_type,
        action: form.value.action,
        subject_type: form.value.subject_type,
        start_date: start,
        end_date: end,
        ...overrides
    };
};

watch(form, throttle(() => {
    router.get(route('admin.audit-logs.index'), getFiltersPayload({ per_page: props.logs.per_page }), {
        preserveState: true,
        preserveScroll: false,
        replace: true
    });
}, 300), { deep: true });

const resetFilters = () => {
    form.value = { user_id: null, user_type: null, action: null, subject_type: null, date_range: null };
};

const showDetail = (log) => {
    selectedLog.value = log;
    isDetailModalOpen.value = true;
};

const formatDateTime = (dateString) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' });
};

const onPageChange = (event) => {
    router.get(route('admin.audit-logs.index'), getFiltersPayload({
        page: event.page + 1,
        per_page: event.rows
    }), {
        preserveState: true,
        preserveScroll: false,
    });
};
</script>

<template>
    <Head title="Audit Logs" />

    <AuthenticatedLayout>
        
        <PageHeader 
            title="Audit Logs" 
            subtitle="Lacak semua aktivitas sistem dan perubahan data secara real-time."
        />

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 grid grid-cols-1 md:grid-cols-6 gap-4 rounded-t-2xl">
                <Select v-model="form.user_type" :options="userTypeOptions" optionLabel="label" optionValue="value" placeholder="Tipe User" class="w-full" showClear />
                <Select v-model="form.user_id" :options="users" optionLabel="label" optionValue="value" placeholder="Filter User" class="w-full" showClear filter />
                <Select v-model="form.subject_type" :options="subjects" optionLabel="label" optionValue="value" placeholder="Filter Modul" class="w-full" showClear filter />
                <Select v-model="form.action" :options="actionOptions" optionLabel="label" optionValue="value" placeholder="Tipe Aksi" class="w-full" showClear />
                
                <div class="flex gap-2 col-span-1 md:col-span-2">
                    
                    <DateInput 
                        v-model="form.date_range" 
                        selectionMode="range" 
                        placeholder="Rentang Waktu" 
                        :manualInput="false"
                        class="w-full"
                    />
                    
                    <Button severity="secondary" outlined @click="resetFilters" v-tooltip.top="'Reset Filter'" class="w-10 h-10 p-0 flex items-center justify-center shrink-0">
                        <template #icon>
                            <RefreshCw :size="16" class="shrink-0" />
                        </template>
                    </Button>
                </div>
            </div>

            <ResponsiveTable :items="logs.data">
                
                <template #desktop>
                    <DataTable :value="logs.data" dataKey="id" :paginator="false" hoverableRows>
                        
                        <Column field="created_at" header="Waktu">
                            <template #body="{ data }">
                                <span class="text-sm font-normal text-gray-600 dark:text-gray-400">{{ formatDateTime(data.created_at) }}</span>
                            </template>
                        </Column>

                        <Column field="user.full_name" header="Pengguna">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1">
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 rounded-md bg-gray-200 dark:bg-gray-700 flex items-center justify-center overflow-hidden shrink-0">
                                            <img v-if="data.user?.avatar_url" :src="data.user.avatar_url" class="w-full h-full object-cover">
                                            <Bot v-else-if="!data.user" :size="14" class="text-gray-500 dark:text-gray-400" />
                                            <User v-else :size="14" class="text-gray-500 dark:text-gray-400" />
                                        </div>
                                        <span 
                                            v-tooltip.top="data.user?.full_name || data.user?.name || 'System Auto'" 
                                            class="text-sm font-medium text-gray-800 dark:text-gray-200 truncate max-w-[120px] cursor-pointer"
                                        >
                                            {{ data.user?.full_name || data.user?.name || 'System Auto' }}
                                        </span>
                                    </div>
                                    <div v-if="data.user_type" class="ml-8">
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400 border border-gray-200 dark:border-gray-700">
                                            {{ data.user_type === 'admin' ? 'Admin' : 'Client' }}
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column field="action" header="Aksi">
                            <template #body="{ data }">
                                <span class="px-2.5 py-1 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm" :class="getSeverityClass(data.action)">
                                    {{ data.action }}
                                </span>
                            </template>
                        </Column>

                        <Column field="subject_type" header="Modul (Target)">
                            <template #body="{ data }">
                                <span class="text-xs text-gray-600 dark:text-gray-400 font-mono bg-gray-50 dark:bg-gray-800 px-2 py-1 rounded-md border border-gray-200 dark:border-gray-700">
                                    {{ data.subject_type ? data.subject_type.split('\\').pop() : '-' }}
                                    <span v-if="data.subject_id" class="text-blue-600 dark:text-blue-400 font-semibold ml-1">#{{ data.subject_id }}</span>
                                </span>
                            </template>
                        </Column>

                        <Column field="ip_address" header="IP / Detail">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1">
                                    <span class="text-xs font-mono text-gray-500">{{ data.ip_address || 'N/A' }}</span>
                                    <span class="text-xs text-gray-400 truncate max-w-[200px]">{{ data.description }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="" :exportable="false" style="width: 4rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex justify-end pr-2">
                                    <TableActionButton :icon="Eye" severity="secondary" title="Lihat Detail Log" @click="showDetail(data)" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-center">
                            <span class="text-xs font-normal text-gray-500 dark:text-gray-400">{{ formatDateTime(data.created_at) }}</span>
                            <span class="px-2 py-0.5 rounded border text-[10px] tracking-widest font-bold uppercase shadow-sm" :class="getSeverityClass(data.action)">
                                {{ data.action }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center overflow-hidden shrink-0 shadow-sm">
                                    <img v-if="data.user?.avatar_url" :src="data.user.avatar_url" class="w-full h-full object-cover">
                                    <Bot v-else-if="!data.user" :size="18" class="text-gray-500 dark:text-gray-400" />
                                    <User v-else :size="18" class="text-gray-500 dark:text-gray-400" />
                                </div>
                                <div class="flex flex-col">
                                    <span 
                                        v-tooltip.top="data.user?.full_name || data.user?.name || 'System Auto'" 
                                        class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate max-w-[120px] cursor-pointer"
                                    >
                                        {{ data.user?.full_name || data.user?.name || 'System Auto' }}
                                    </span>
                                    <span class="text-xs font-mono text-gray-500">
                                        <span v-if="data.user_type" class="mr-1 px-1 py-0.5 rounded text-[8px] font-bold uppercase tracking-wider bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400 border border-gray-200 dark:border-gray-700">
                                            {{ data.user_type === 'admin' ? 'Admin' : 'Client' }}
                                        </span>
                                        {{ data.ip_address || 'N/A' }}
                                    </span>
                                </div>
                            </div>
                            <TableActionButton :icon="Eye" severity="secondary" @click="showDetail(data)" />
                        </div>

                        <div class="bg-gray-50 dark:bg-gray-800/50 p-2.5 rounded-lg border border-gray-100 dark:border-gray-800">
                            <div class="flex items-center gap-1.5 mb-1">
                                <span class="text-xs font-normal text-gray-500 dark:text-gray-400">Modul:</span>
                                <span class="text-xs font-mono bg-white dark:bg-gray-900 px-1.5 py-0.5 rounded border border-gray-200 dark:border-gray-700 shadow-sm text-gray-600 dark:text-gray-400">
                                    {{ data.subject_type ? data.subject_type.split('\\').pop() : '-' }}
                                    <span v-if="data.subject_id" class="text-blue-600 dark:text-blue-400 font-semibold ml-0.5">#{{ data.subject_id }}</span>
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 line-clamp-2 leading-relaxed">{{ data.description }}</p>
                        </div>
                    </div>
                </template>

            </ResponsiveTable>

            <DataTablePaginator 
                :totalRecords="logs.total"
                :rows="logs.per_page"
                :first="(logs.current_page - 1) * logs.per_page"
                @page="onPageChange"
            />
            
        </div>

        <Modal :show="isDetailModalOpen" header="Detail Aktivitas Sistem" maxWidth="40rem" @close="isDetailModalOpen = false">
            <div v-if="selectedLog" class="p-2 space-y-5">
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div class="bg-gray-50 dark:bg-gray-800/50 p-3 rounded-lg border border-gray-100 dark:border-gray-800">
                        <span class="block text-[10px] uppercase tracking-widest text-gray-400 mb-1">Waktu Aksi</span>
                        <span class="font-medium text-gray-800 dark:text-gray-200">{{ formatDateTime(selectedLog.created_at) }}</span>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-800/50 p-3 rounded-lg border border-gray-100 dark:border-gray-800">
                        <span class="block text-[10px] uppercase tracking-widest text-gray-400 mb-1">IP Address</span>
                        <span class="font-mono text-blue-600 dark:text-blue-400">{{ selectedLog.ip_address || 'Tidak Terlacak' }}</span>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-800/50 p-3 rounded-lg border border-gray-100 dark:border-gray-800">
                        <span class="block text-[10px] uppercase tracking-widest text-gray-400 mb-1">Pengguna (Aktor)</span>
                        <div class="flex items-center gap-2">
                            <span class="font-medium text-gray-800 dark:text-gray-200">{{ selectedLog.user?.full_name || selectedLog.user?.name || 'System Auto' }}</span>
                            <span v-if="selectedLog.user_type" class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                {{ selectedLog.user_type === 'admin' ? 'Admin' : 'Client' }}
                            </span>
                        </div>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-800/50 p-3 rounded-lg border border-gray-100 dark:border-gray-800">
                        <span class="block text-[10px] uppercase tracking-widest text-gray-400 mb-1">Modul / ID Terpengaruh</span>
                        <span class="font-mono text-gray-800 dark:text-gray-200">
                            {{ selectedLog.subject_type ? selectedLog.subject_type.split('\\').pop() : 'N/A' }} 
                            <span v-if="selectedLog.subject_id" class="text-blue-500 font-semibold">#{{ selectedLog.subject_id }}</span>
                        </span>
                    </div>
                </div>
                
                <div>
                    <span class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Keterangan Aktivitas</span>
                    <p class="text-sm text-gray-600 dark:text-gray-400 border-l-4 border-blue-500 pl-3 py-1 bg-blue-50/50 dark:bg-blue-900/10 rounded-r-md">{{ selectedLog.description }}</p>
                </div>
                
                <div>
                    <span class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Rekaman Data Mentah (JSON)</span>
                    
                    <div v-if="selectedLog.properties && Object.keys(selectedLog.properties).length > 0" 
                         class="bg-gray-900 dark:bg-black rounded-lg p-4 overflow-x-auto border border-gray-800 shadow-inner">
                        <pre class="text-[11px] font-mono text-green-400 leading-relaxed">{{ JSON.stringify(selectedLog.properties, null, 2) }}</pre>
                    </div>
                    
                    <div v-else 
                         class="text-xs text-gray-400 italic bg-gray-50 dark:bg-gray-800/20 p-4 rounded-lg border border-dashed border-gray-200 dark:border-gray-700 text-center select-none">
                        Tidak ada rekaman perubahan data mentah untuk aktivitas ini.
                    </div>
                </div>
            </div>
            
            <template #footer>
                <div class="flex justify-end mt-2">
                    <Button label="Tutup Jendela" severity="secondary" outlined @click="isDetailModalOpen = false" class="!px-6" />
                </div>
            </template>
        </Modal>

    </AuthenticatedLayout>
</template>

