<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    schedules: Object,
    pendingLogs: Array,
});

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(value || 0);
};

const postForm = useForm({});

const postLog = (logId) => {
    if (confirm('Apakah Anda yakin ingin memposting (Execute) Parked Journal ini ke Buku Besar?')) {
        postForm.post(route('admin.recurring-journals.post', logId), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Jurnal Berulang (Recurring Journals)" />

    <AdminLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Jurnal Berulang (Recurring)</h2>
                <Link :href="route('admin.recurring-journals.create')" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                    + Jadwal Baru
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                
                <!-- Pending Logs (Parked Documents) -->
                <div v-if="pendingLogs.length > 0" class="bg-amber-50 border-l-4 border-amber-400 p-4 mb-6 shadow-sm rounded-r-md">
                    <h3 class="text-amber-800 font-bold mb-2">Parked Documents (Perlu Approval)</h3>
                    <p class="text-amber-700 text-sm mb-4">Ada beberapa jurnal otomatis yang telah dihasilkan (Parked) dan menunggu untuk dieksekusi/di-posting ke Buku Besar.</p>
                    <div class="bg-white rounded overflow-hidden shadow-sm">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Tgl Eksekusi (Run Date)</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Nama Jadwal</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <tr v-for="log in pendingLogs" :key="log.log_id">
                                    <td class="px-4 py-3 whitespace-nowrap text-sm font-bold text-gray-900">{{ log.run_date }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-800">{{ log.recurring_journal.name }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Draft (Parked)</span>
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <button @click="postLog(log.log_id)" :disabled="postForm.processing" class="text-indigo-600 hover:text-indigo-900 font-medium">Post to GL</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Schedules List -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 border-b border-gray-200">
                        <h3 class="text-lg font-bold text-gray-900 mb-4">Daftar Jadwal Jurnal Berulang</h3>
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama & Frekuensi</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Periode</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tgl Eksekusi Berikutnya</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="schedule in schedules.data" :key="schedule.recurring_journal_id">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">{{ schedule.name }}</div>
                                        <div class="text-sm text-gray-500 capitalize">{{ schedule.frequency }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ schedule.start_date }} s/d {{ schedule.end_date || 'Tanpa Akhir' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900">
                                        {{ schedule.next_run_date }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span v-if="schedule.is_active" class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                        <span v-else class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">Inactive</span>
                                    </td>
                                </tr>
                                <tr v-if="schedules.data.length === 0">
                                    <td colspan="4" class="px-6 py-4 text-center text-gray-500">Belum ada jadwal jurnal berulang.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </AdminLayout>
</template>
