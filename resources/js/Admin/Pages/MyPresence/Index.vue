<script setup>
import { ref, computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import { CalendarClock, CheckCircle, Clock, ClipboardList } from 'lucide-vue-next';

const props = defineProps({
    logs: Object,
    active_sessions: Array,
});

const formatDateTime = (date) => {
    if (!date) return '-';
    return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(date));
};

const getLogStatusSeverity = (status) => {
    switch (status) {
        case 'on_time': return 'success';
        case 'late': return 'warn';
        case 'cancelled': return 'danger';
        default: return 'secondary';
    }
};

const getLogStatusLabel = (status) => {
    switch (status) {
        case 'on_time': return 'Tepat Waktu';
        case 'late': return 'Terlambat';
        case 'cancelled': return 'Dibatalkan';
        default: return status;
    }
};

const paginatorFirst = computed(() => ((props.logs.current_page - 1) * props.logs.per_page));

const presenceForm = useForm({ presence_session_id: '' });

const submitPresence = (sessionId) => {
    presenceForm.presence_session_id = sessionId;
    presenceForm.post(route('admin.my-presence.store'), { preserveScroll: true });
};
</script>

<template>
    <Head title="Presensi Saya" />

    <AuthenticatedLayout>
        <PageHeader title="Presensi Saya" subtitle="Catat kehadiran Anda pada sesi presensi yang sedang aktif." />

        <!-- Active Sessions Panel -->
        <CardWrapper class="mb-6">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center">
                    <Clock :size="16" class="text-indigo-600 dark:text-indigo-400" />
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white text-sm">Sesi Aktif Hari Ini</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Klik tombol untuk mencatat kehadiran Anda</p>
                </div>
            </div>

            <div class="p-4">
                <div v-if="active_sessions && active_sessions.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div
                        v-for="session in active_sessions"
                        :key="session.id"
                        class="bg-gray-50 dark:bg-gray-800 rounded-lg p-5 border border-gray-100 dark:border-gray-700 flex flex-col justify-between gap-4"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-2 mb-1">
                                <h4 class="font-bold text-gray-900 dark:text-white">{{ session.name }}</h4>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-widest bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400 shrink-0">
                                    Buka
                                </span>
                            </div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                <CalendarClock :size="14" class="inline mr-1" />
                                {{ session.start_time?.substring(0, 5) }} – {{ session.end_time?.substring(0, 5) }} WIB
                            </p>
                        </div>

                        <!-- Sudah Presensi -->
                        <div v-if="session.has_attended" class="flex items-center gap-2 text-sm font-semibold">
                            <CheckCircle :size="18" class="text-green-500 shrink-0" />
                            <span v-if="session.log_status === 'on_time'" class="text-green-600 dark:text-green-400">
                                Sudah Presensi (Tepat Waktu)
                            </span>
                            <span v-else-if="session.log_status === 'late'" class="text-yellow-600 dark:text-yellow-400">
                                Sudah Presensi (Terlambat)
                            </span>
                            <span v-else class="text-gray-500">Sudah Presensi</span>
                        </div>
                        <!-- Belum Presensi -->
                        <div v-else>
                            <PrimaryButton
                                label="Presensi Sekarang"
                                class="w-full justify-center"
                                :isLoading="presenceForm.processing && presenceForm.presence_session_id === session.id"
                                @click="submitPresence(session.id)"
                            />
                        </div>
                    </div>
                </div>

                <div v-else class="text-center py-10 text-gray-500 dark:text-gray-400">
                    <Clock :size="40" class="mx-auto mb-3 opacity-30" />
                    <p class="font-medium">Tidak ada sesi presensi aktif saat ini.</p>
                    <p class="text-sm text-gray-400 mt-1">Sesi akan muncul di sini saat dibuka oleh admin.</p>
                </div>
            </div>
        </CardWrapper>

        <!-- Attendance History -->
        <CardWrapper>
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-gray-100 dark:bg-gray-800 flex items-center justify-center">
                    <ClipboardList :size="16" class="text-gray-600 dark:text-gray-400" />
                </div>
                <h3 class="font-semibold text-gray-900 dark:text-white text-sm">Riwayat Kehadiran Saya</h3>
            </div>

            <ResponsiveTable :items="logs.data">
                <template #desktop>
                    <DataTable :value="logs.data" dataKey="id" :paginator="false" hoverableRows>
                        <Column header="Sesi Presensi">
                            <template #body="{ data }">
                                <span class="font-medium text-gray-900 dark:text-gray-100">{{ data.session?.name ?? '-' }}</span>
                            </template>
                        </Column>
                        <Column header="Waktu Presensi">
                            <template #body="{ data }">{{ formatDateTime(data.attended_at) }}</template>
                        </Column>
                        <Column header="Status" style="width:12rem">
                            <template #body="{ data }">
                                <Tag :value="getLogStatusLabel(data.status)" :severity="getLogStatusSeverity(data.status)" />
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 space-y-1">
                        <p class="font-semibold text-gray-900 dark:text-white">{{ item.session?.name ?? '-' }}</p>
                        <p class="text-sm text-gray-500">{{ formatDateTime(item.attended_at) }}</p>
                        <Tag :value="getLogStatusLabel(item.status)" :severity="getLogStatusSeverity(item.status)" class="mt-1" />
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator
                v-if="logs.total > 0"
                :totalRecords="logs.total"
                :rows="logs.per_page"
                :first="paginatorFirst"
                @page="(e) => router.get(route('admin.my-presence.index'), { page: e.page + 1, per_page: e.rows }, { preserveScroll: true })"
            />
        </CardWrapper>
    </AuthenticatedLayout>
</template>


