<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';

import { History, Plus, PlayCircle, CheckCircle2, Clock, AlertTriangle, RefreshCcw, Pencil, Trash2, Power } from 'lucide-vue-next';

const props = defineProps({
    schedules: Object,
    pendingLogs: Array,
});

const confirm = useConfirm();
const toast = useToast();

const isPosting = ref(null);

const postLog = (log) => {
    confirm.require({
        message: `Posting jurnal otomatis untuk jadwal "${log.recurring_journal?.name}"?`,
        header: 'Konfirmasi Posting',
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: 'Ya, Posting Sekarang',
        rejectLabel: 'Batal',
        accept: () => {
            isPosting.value = log.log_id;
            router.post(route('admin.recurring-journals.postLog', log.log_id), {}, {
                onSuccess: () => toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Jurnal berhasil di-posting.', life: 3000 }),
                onError: (e) => toast.add({ severity: 'error', summary: 'Gagal', detail: Object.values(e)[0] ?? 'Terjadi kesalahan.', life: 4000 }),
                onFinish: () => { isPosting.value = null; },
            });
        }
    });
};

const toggleStatus = (id) => {
    router.patch(route('admin.recurring-journals.toggleStatus', id), {}, {
        preserveScroll: true,
        onSuccess: () => toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Status jadwal berhasil diubah.', life: 3000 })
    });
};

const deleteJournal = (schedule) => {
    confirm.require({
        message: `Apakah Anda yakin ingin menghapus jadwal "${schedule.name}"?`,
        header: 'Konfirmasi Hapus',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        acceptLabel: 'Ya, Hapus',
        rejectLabel: 'Batal',
        accept: () => {
            router.delete(route('admin.recurring-journals.destroy', schedule.recurring_journal_id), {
                onSuccess: () => toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Jadwal berhasil dihapus.', life: 3000 })
            });
        }
    });
};

const frequencyLabel = (f) => {
    const map = { daily: 'Harian', weekly: 'Mingguan', monthly: 'Bulanan', yearly: 'Tahunan' };
    return map[f] ?? f;
};

const statusColor = (isActive) => isActive
    ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'
    : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400';
</script>

<template>
    <Head title="Jurnal Berulang (Recurring Journals)" />
    <AuthenticatedLayout>

            <PageHeader
                title="Jurnal Berulang (Recurring Journals)"
                subtitle="Atur jadwal jurnal otomatis yang berulang secara periodik."
                :icon="History"
            >
                <Link :href="route('admin.recurring-journals.create')">
                    <PrimaryButton label="Buat Jadwal Baru" :icon="Plus" />
                </Link>
            </PageHeader>


        <div class="p-6 max-w-7xl mx-auto space-y-8">

            <!-- Pending Logs Card -->
            <CardWrapper v-if="pendingLogs.length > 0">
                <CardSection title="Antrian Posting (Jatuh Tempo)" :icon="Clock">
                    <div class="space-y-3">
                        <div
                            v-for="log in pendingLogs"
                            :key="log.log_id"
                            class="flex items-center justify-between p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg"
                        >
                            <div class="flex items-center gap-3">
                                <AlertTriangle :size="18" class="text-amber-500 flex-shrink-0" />
                                <div>
                                    <p class="font-semibold text-gray-800 dark:text-white text-sm">{{ log.recurring_journal?.name }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Jadwal: {{ log.run_date }}</p>
                                </div>
                            </div>
                            <SecondaryButton 
                                size="sm" 
                                @click="postLog(log)" 
                                :disabled="isPosting === log.log_id"
                                :label="isPosting === log.log_id ? 'Memposting...' : 'Posting'"
                                :icon="PlayCircle"
                            />
                        </div>
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- Schedules Table -->
            <CardWrapper>
                <CardSection title="Daftar Jadwal Jurnal Berulang" :icon="RefreshCcw">
                    <div class="overflow-x-auto w-full">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr>
                                    <th class="text-left py-3 px-4 text-xs font-semibold uppercase tracking-wider text-gray-500">Nama Jadwal</th>
                                    <th class="text-left py-3 px-4 text-xs font-semibold uppercase tracking-wider text-gray-500">Frekuensi</th>
                                    <th class="text-left py-3 px-4 text-xs font-semibold uppercase tracking-wider text-gray-500">Mulai</th>
                                    <th class="text-left py-3 px-4 text-xs font-semibold uppercase tracking-wider text-gray-500">Run Berikutnya</th>
                                    <th class="text-left py-3 px-4 text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                                    <th class="text-right py-3 px-4 text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="!schedules.data?.length">
                                    <td colspan="6" class="py-12 text-center text-gray-400 dark:text-gray-500">
                                        Belum ada jadwal jurnal berulang. Klik "Buat Jadwal Baru" untuk memulai.
                                    </td>
                                </tr>
                                <tr v-for="s in schedules.data" :key="s.recurring_journal_id" class="border-b dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="py-3 px-4">
                                        <p class="font-semibold text-gray-800 dark:text-white">{{ s.name }}</p>
                                        <p class="text-xs text-gray-400 mt-0.5">{{ s.description }}</p>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                                            {{ frequencyLabel(s.frequency) }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-sm text-gray-500">{{ s.start_date }}</td>
                                    <td class="py-3 px-4 text-sm text-gray-500">{{ s.next_run_date ?? '-' }}</td>
                                    <td class="py-3 px-4">
                                        <span :class="['inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold', statusColor(s.is_active)]">
                                            <CheckCircle2 v-if="s.is_active" :size="12" />
                                            {{ s.is_active ? 'Aktif' : 'Tidak Aktif' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <TableActionButton 
                                                @click="toggleStatus(s.recurring_journal_id)" 
                                                :icon="Power" 
                                                :title="s.is_active ? 'Nonaktifkan' : 'Aktifkan'" 
                                                :severity="s.is_active ? 'success' : 'secondary'" 
                                            />
                                            <TableActionButton 
                                                :href="route('admin.recurring-journals.edit', s.recurring_journal_id)" 
                                                :icon="Pencil" 
                                                title="Edit" 
                                                severity="warn" 
                                            />
                                            <TableActionButton 
                                                @click="deleteJournal(s)" 
                                                :icon="Trash2" 
                                                title="Hapus" 
                                                severity="danger" 
                                            />
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4" v-if="schedules.last_page > 1">
                        <DataTablePaginator :links="schedules.links" />
                    </div>
                </CardSection>
            </CardWrapper>

        </div>
    </AuthenticatedLayout>
</template>

