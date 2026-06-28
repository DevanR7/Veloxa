$basePath = "D:\0_Project\Veloxa\resources\js\Admin\Pages"

# --- MyPresence/Index.vue ---
$content = @"
<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import TableWrapper from '@/Components/Table/TableWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import Pagination from '@/Components/UI/Pagination.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import { CalendarClock, CheckCircle, Clock } from 'lucide-vue-next';
import { format } from 'date-fns';
import { id } from 'date-fns/locale';
import { ref } from 'vue';

const props = defineProps({
    logs: Object,
    active_sessions: Array,
});

const formatDateTime = (date) => {
    return format(new Date(date), 'dd MMMM yyyy, HH:mm', { locale: id });
};

const presenceForm = useForm({
    presence_session_id: '',
});

const submitPresence = (sessionId) => {
    if(confirm('Lakukan presensi sekarang?')) {
        presenceForm.presence_session_id = sessionId;
        presenceForm.post(route('admin.my-presence.store'), {
            preserveScroll: true
        });
    }
};

</script>

<template>
    <Head title="Presensi Saya" />

    <AuthenticatedLayout>
        <PageHeader title="Presensi Saya" subtitle="Catat kehadiran Anda pada sesi aktif hari ini." />

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <!-- Active Sessions Panel -->
            <div class="lg:col-span-3">
                <CardWrapper class="p-6 bg-gradient-to-br from-indigo-50 to-blue-50 dark:from-gray-800 dark:to-gray-900 border border-indigo-100 dark:border-gray-700">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 flex items-center">
                        <Clock class="mr-2 text-indigo-600 dark:text-indigo-400" />
                        Sesi Presensi Hari Ini
                    </h3>
                    
                    <div v-if="active_sessions.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div v-for="session in active_sessions" :key="session.id" class="bg-white dark:bg-gray-800 p-5 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 flex flex-col justify-between">
                            <div>
                                <h4 class="font-bold text-gray-900 dark:text-white mb-1">{{ session.name }}</h4>
                                <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">
                                    {{ session.start_time.substring(0,5) }} - {{ session.end_time.substring(0,5) }} WIB
                                </p>
                            </div>
                            
                            <div v-if="session.has_attended" class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                                <div class="flex items-center text-sm font-medium">
                                    <span v-if="session.log_status === 'on_time'" class="text-green-600 dark:text-green-400 flex items-center">
                                        <CheckCircle :size="16" class="mr-1" /> Sudah Presensi (Tepat Waktu)
                                    </span>
                                    <span v-else-if="session.log_status === 'late'" class="text-yellow-600 dark:text-yellow-400 flex items-center">
                                        <CheckCircle :size="16" class="mr-1" /> Sudah Presensi (Terlambat)
                                    </span>
                                </div>
                            </div>
                            <div v-else class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                                <PrimaryButton @click="submitPresence(session.id)" label="Presensi Sekarang" class="w-full justify-center" :isLoading="presenceForm.processing && presenceForm.presence_session_id === session.id" />
                            </div>
                        </div>
                    </div>
                    <div v-else class="bg-white dark:bg-gray-800 p-6 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 text-center">
                        <p class="text-gray-500 dark:text-gray-400">Tidak ada sesi presensi yang sedang aktif untuk saat ini.</p>
                    </div>
                </CardWrapper>
            </div>
        </div>

        <CardWrapper>
            <div class="p-4 border-b border-gray-100 dark:border-gray-800">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Riwayat Kehadiran Anda</h3>
            </div>
            
            <TableWrapper>
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="p-4 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400">Sesi</th>
                            <th class="p-4 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400">Waktu Presensi</th>
                            <th class="p-4 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="log in logs.data" :key="log.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                            <td class="p-4">
                                <div class="font-medium text-gray-900 dark:text-gray-100">{{ log.session?.name || 'Unknown' }}</div>
                            </td>
                            <td class="p-4 text-sm text-gray-600 dark:text-gray-300">
                                {{ formatDateTime(log.attended_at) }}
                            </td>
                            <td class="p-4">
                                <span v-if="log.status === 'on_time'" class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">
                                    Hadir Tepat Waktu
                                </span>
                                <span v-else-if="log.status === 'late'" class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400">
                                    Terlambat
                                </span>
                                <span v-else-if="log.status === 'cancelled'" class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400">
                                    Dibatalkan
                                </span>
                            </td>
                        </tr>
                        <tr v-if="logs.data.length === 0">
                            <td colspan="3" class="p-8 text-center">
                                <EmptyState 
                                    :icon="CalendarClock" 
                                    title="Belum ada riwayat" 
                                    description="Anda belum memiliki riwayat presensi." 
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </TableWrapper>

            <div v-if="logs.data.length > 0" class="p-4 border-t border-gray-100 dark:border-gray-800">
                <Pagination :links="logs.links" :from="logs.from" :to="logs.to" :total="logs.total" />
            </div>
        </CardWrapper>

    </AuthenticatedLayout>
</template>
"@
Set-Content -Path "$basePath\MyPresence\Index.vue" -Value $content
