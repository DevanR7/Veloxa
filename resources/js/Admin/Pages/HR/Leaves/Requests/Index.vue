<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Badge from '@/Components/Badge.vue';
import { Calendar, Plus, FileText } from 'lucide-vue-next';

const props = defineProps({
    leaveRequests: Object
});

const getStatusColor = (status) => {
    const colors = {
        'draft': 'secondary',
        'submitted': 'info',
        'pending_approval': 'warning',
        'approved': 'success',
        'rejected': 'danger',
    };
    return colors[status] || 'secondary';
};
</script>

<template>
    <Head title="Pengajuan Cuti" />
    <AuthenticatedLayout>
        <PageHeader title="Pengajuan Cuti" subtitle="Kelola permohonan cuti, izin, dan absen pegawai">
            <template #icon>
                <Calendar class="w-6 h-6 text-primary" />
            </template>
            <template #actions>
                <Link :href="route('admin.leaves.requests.create')" class="btn btn-primary">
                    <Plus class="w-4 h-4 mr-2" /> Buat Pengajuan Cuti
                </Link>
            </template>
        </PageHeader>

        <div class="card mt-6">
            <div class="table-responsive">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            <th>Tipe Cuti</th>
                            <th>Tanggal</th>
                            <th>Total Hari</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="req in leaveRequests.data" :key="req.leave_request_id">
                            <td>
                                <div class="font-medium">{{ req.employee?.full_name }}</div>
                                <div class="text-xs text-slate-500">{{ req.employee?.employee_code }}</div>
                            </td>
                            <td>
                                <div>{{ req.leave_type?.name }}</div>
                                <Badge v-if="req.leave_type?.is_paid" variant="success" class="text-[10px] uppercase">Paid</Badge>
                                <Badge v-else variant="danger" class="text-[10px] uppercase">Unpaid</Badge>
                            </td>
                            <td>
                                <span class="font-medium">{{ req.start_date }}</span> <span class="text-slate-400 text-xs">s/d</span> <span class="font-medium">{{ req.end_date }}</span>
                            </td>
                            <td class="font-bold text-center">{{ req.total_days }} Hari</td>
                            <td>
                                <Badge :variant="getStatusColor(req.status)" class="uppercase text-xs">
                                    {{ req.status.replace('_', ' ') }}
                                </Badge>
                            </td>
                            <td class="text-right">
                                <Link :href="route('admin.leaves.requests.show', req.leave_request_id)" class="btn btn-sm btn-light">
                                    <FileText class="w-4 h-4 mr-1" /> Detail
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="leaveRequests.data.length === 0">
                            <td colspan="6" class="text-center py-8 text-slate-500">Belum ada data pengajuan cuti.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div v-if="leaveRequests.links?.length > 3" class="p-4 border-t flex justify-center space-x-1">
                <Link v-for="(link, i) in leaveRequests.links" :key="i"
                    :href="link.url || '#'"
                    class="px-3 py-1 rounded border text-sm"
                    :class="[
                        link.active ? 'bg-primary text-white border-primary' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50',
                        !link.url ? 'opacity-50 cursor-not-allowed' : ''
                    ]"
                    v-html="link.label">
                </Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
