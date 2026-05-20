<script setup>
import { ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';

// Import Komponen PrimeVue
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Select from 'primevue/select';
import Button from 'primevue/button';
import throttle from 'lodash/throttle';

// Import Komponen Custom/UI
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import Modal from '@/Components/UI/Modal.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import DateInput from '@/Components/Form/DateInput.vue'; 
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue'; // <-- Komponen baru kita

const props = defineProps({
    logs: Object,
    users: Array,
    subjects: Array,
    filters: Object,
});

const form = ref({
    user_id: props.filters.user_id || null,
    action: props.filters.action || null,
    subject_type: props.filters.subject_type || null,
    start_date: props.filters.start_date ? new Date(props.filters.start_date) : null,
    end_date: props.filters.end_date ? new Date(props.filters.end_date) : null,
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

// Watcher Filter Atas
watch(form, throttle((newValues) => {
    router.get(route('admin.audit-logs.index'), {
        user_id: newValues.user_id,
        action: newValues.action,
        subject_type: newValues.subject_type,
        start_date: formatDate(newValues.start_date),
        end_date: formatDate(newValues.end_date),
        per_page: props.logs.per_page
    }, {
        preserveState: true,
        preserveScroll: false,
        replace: true
    });
}, 300), { deep: true });

const resetFilters = () => {
    form.value = { user_id: null, action: null, subject_type: null, start_date: null, end_date: null };
};

const showDetail = (log) => {
    selectedLog.value = log;
    isDetailModalOpen.value = true;
};

const formatDateTime = (dateString) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

const onPageChange = (event) => {
    router.get(route('admin.audit-logs.index'), {
        user_id: form.value.user_id,
        action: form.value.action,
        subject_type: form.value.subject_type,
        start_date: formatDate(form.value.start_date),
        end_date: formatDate(form.value.end_date),
        page: event.page + 1,
        per_page: event.rows
    }, {
        preserveState: true,
        preserveScroll: false,
    });
};
</script>

<template>
    <Head title="Audit Logs" />

    <AuthenticatedLayout>
        
        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Audit Logs</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Lacak semua aktivitas sistem dan perubahan data secara real-time.</p>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
            
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 grid grid-cols-1 md:grid-cols-5 gap-4 rounded-t-2xl">
                <Select v-model="form.user_id" :options="users" optionLabel="label" optionValue="value" placeholder="Filter User" class="w-full" showClear filter />
                <Select v-model="form.subject_type" :options="subjects" optionLabel="label" optionValue="value" placeholder="Filter Modul" class="w-full" showClear filter />
                <Select v-model="form.action" :options="actionOptions" optionLabel="label" optionValue="value" placeholder="Tipe Aksi" class="w-full" showClear />
                
                <div class="flex gap-2 col-span-1 md:col-span-2">
                    <DateInput v-model="form.start_date" placeholder="Mulai Tanggal" />
                    <DateInput v-model="form.end_date" placeholder="Sampai Tanggal" />
                    
                    <Button severity="secondary" outlined @click="resetFilters" v-tooltip.top="'Reset Filter'" class="w-10 h-10 p-0 flex items-center justify-center shrink-0">
                        <template #icon>
                            <span class="material-symbols-rounded text-lg">refresh</span>
                        </template>
                    </Button>
                </div>
            </div>

            <ResponsiveTable :items="logs.data">
                
                <template #desktop>
                    <DataTable :value="logs.data" dataKey="id" stripedRows hoverableRows class="p-datatable-sm" 
                               :pt="{ table: { class: 'min-w-full' }, headerRow: { class: 'bg-gray-50 dark:bg-gray-800' } }">
                               
                        <template #empty>
                            <div class="p-8 text-center text-gray-500">Tidak ada aktivitas yang tercatat.</div>
                        </template>

                        <Column field="created_at" header="Waktu">
                            <template #body="{ data }">
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ formatDateTime(data.created_at) }}</span>
                            </template>
                        </Column>

                        <Column field="user.full_name" header="Pengguna">
                            <template #body="{ data }">
                                <div class="flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-md bg-gray-200 dark:bg-gray-700 flex items-center justify-center overflow-hidden shrink-0">
                                        <img v-if="data.user?.avatar_url" :src="data.user.avatar_url" class="w-full h-full object-cover">
                                        <span v-else-if="!data.user" class="material-symbols-rounded text-[14px] text-gray-500 dark:text-gray-400">smart_toy</span>
                                        <span v-else class="material-symbols-rounded text-[14px] text-gray-500 dark:text-gray-400">person</span>
                                    </div>
                                    <span class="text-sm font-semibold text-gray-800 dark:text-gray-200 truncate max-w-[120px]">{{ data.user?.full_name || 'System' }}</span>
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
                                    <span v-if="data.subject_id" class="text-blue-600 dark:text-blue-400 font-bold ml-1">#{{ data.subject_id }}</span>
                                end_date</span>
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
                                    <TableActionButton icon="visibility" severity="secondary" title="Lihat Detail Log" @click="showDetail(data)" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-center">
                            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ formatDateTime(data.created_at) }}</span>
                            <span class="px-2 py-0.5 rounded border text-[10px] tracking-widest font-bold uppercase shadow-sm" :class="getSeverityClass(data.action)">
                                {{ data.action }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center overflow-hidden shrink-0 shadow-sm">
                                    <img v-if="data.user?.avatar_url" :src="data.user.avatar_url" class="w-full h-full object-cover">
                                    <span v-else-if="!data.user" class="material-symbols-rounded text-[18px] text-gray-500 dark:text-gray-400">smart_toy</span>
                                    <span v-else class="material-symbols-rounded text-[18px] text-gray-500 dark:text-gray-400">person</span>
                                </div>
                                <div class="flex flex-col">
                                    <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ data.user?.full_name || 'System Auto' }}</span>
                                    <span class="text-xs font-mono text-gray-500">{{ data.ip_address || 'N/A' }}</span>
                                </div>
                            </div>
                            <TableActionButton icon="visibility" severity="secondary" @click="showDetail(data)" />
                        </div>

                        <div class="bg-gray-50 dark:bg-gray-800/50 p-2.5 rounded-lg border border-gray-100 dark:border-gray-800">
                            <div class="flex items-center gap-1.5 mb-1">
                                <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">Modul:</span>
                                <span class="text-xs font-mono bg-white dark:bg-gray-900 px-1.5 py-0.5 rounded border border-gray-200 dark:border-gray-700 shadow-sm text-gray-600 dark:text-gray-400">
                                    {{ data.subject_type ? data.subject_type.split('\\').pop() : '-' }}
                                    <span v-if="data.subject_id" class="text-blue-600 dark:text-blue-400 font-bold ml-0.5">#{{ data.subject_id }}</span>
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 line-clamp-2 leading-relaxed">{{ data.description }}</p>
                        </div>
                    </div>
                </template>

                <template #empty>
                    <div class="p-8 text-center text-gray-500 dark:text-gray-400 text-sm">Tidak ada aktivitas yang tercatat.</div>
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
                    <div class="bg-gray-50 dark:bg-gray-800/50 p-3 rounded-xl border border-gray-100 dark:border-gray-800">
                        <span class="block text-[10px] uppercase tracking-widest text-gray-400 mb-1">Waktu Aksi</span>
                        <span class="font-semibold text-gray-800 dark:text-gray-200">{{ formatDateTime(selectedLog.created_at) }}</span>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-800/50 p-3 rounded-xl border border-gray-100 dark:border-gray-800">
                        <span class="block text-[10px] uppercase tracking-widest text-gray-400 mb-1">IP Address</span>
                        <span class="font-mono text-blue-600 dark:text-blue-400">{{ selectedLog.ip_address || 'Tidak Terlacak' }}</span>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-800/50 p-3 rounded-xl border border-gray-100 dark:border-gray-800">
                        <span class="block text-[10px] uppercase tracking-widest text-gray-400 mb-1">Pengguna (Aktor)</span>
                        <div class="flex items-center gap-2">
                            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ selectedLog.user?.full_name || 'System Auto' }}</span>
                        </div>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-800/50 p-3 rounded-xl border border-gray-100 dark:border-gray-800">
                        <span class="block text-[10px] uppercase tracking-widest text-gray-400 mb-1">Modul / ID Terpengaruh</span>
                        <span class="font-mono text-gray-800 dark:text-gray-200">
                            {{ selectedLog.subject_type ? selectedLog.subject_type.split('\\').pop() : 'N/A' }} 
                            <span v-if="selectedLog.subject_id" class="text-blue-500 font-bold">#{{ selectedLog.subject_id }}</span>
                        </span>
                    </div>
                </div>
                
                <div>
                    <span class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Keterangan Aktivitas</span>
                    <p class="text-sm text-gray-600 dark:text-gray-400 border-l-4 border-blue-500 pl-3 py-1 bg-blue-50/50 dark:bg-blue-900/10 rounded-r-md">{{ selectedLog.description }}</p>
                </div>
                
                <div v-if="selectedLog.properties && Object.keys(selectedLog.properties).length > 0">
                    <span class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Rekaman Data Mentah (JSON)</span>
                    <div class="bg-gray-900 dark:bg-black rounded-xl p-4 overflow-x-auto border border-gray-800 shadow-inner">
                        <pre class="text-[11px] font-mono text-green-400 leading-relaxed">{{ JSON.stringify(selectedLog.properties, null, 2) }}</pre>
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