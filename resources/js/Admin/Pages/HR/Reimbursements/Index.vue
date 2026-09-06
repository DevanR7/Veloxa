<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Badge from '@/Components/Badge.vue';
import { FileText, Plus, CheckCircle, Search, CreditCard } from 'lucide-vue-next';

const props = defineProps({
    reimbursements: Object
});

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(val || 0);
};

const getStatusColor = (status) => {
    const colors = {
        'draft': 'secondary',
        'submitted': 'info',
        'pending_approval': 'warning',
        'approved': 'primary',
        'paid': 'success',
        'void': 'danger',
        'rejected': 'danger',
    };
    return colors[status] || 'secondary';
};
</script>

<template>
    <Head title="Reimbursement Pegawai" />
    <AuthenticatedLayout>
        <PageHeader title="Reimbursement Pegawai" subtitle="Kelola klaim biaya operasional pegawai">
            <template #icon>
                <CreditCard class="w-6 h-6 text-primary" />
            </template>
            <template #actions>
                <Link :href="route('admin.reimbursements.create')" class="btn btn-primary">
                    <Plus class="w-4 h-4 mr-2" /> Buat Reimbursement
                </Link>
            </template>
        </PageHeader>

        <div class="card mt-6">
            <div class="table-responsive">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th>No. Referensi</th>
                            <th>Pegawai</th>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Jumlah</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="reim in reimbursements.data" :key="reim.reimbursement_id">
                            <td class="font-medium text-primary">{{ reim.reimbursement_number }}</td>
                            <td>{{ reim.employee?.full_name }}</td>
                            <td>{{ reim.date }}</td>
                            <td class="truncate max-w-xs">{{ reim.description }}</td>
                            <td class="font-bold">{{ formatCurrency(reim.amount) }}</td>
                            <td>
                                <Badge :variant="getStatusColor(reim.status)" class="uppercase text-xs">
                                    {{ reim.status.replace('_', ' ') }}
                                </Badge>
                            </td>
                            <td class="text-right">
                                <Link :href="route('admin.reimbursements.show', reim.reimbursement_id)" class="btn btn-sm btn-light">
                                    <FileText class="w-4 h-4 mr-1" /> Detail
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="reimbursements.data.length === 0">
                            <td colspan="7" class="text-center py-8 text-slate-500">Belum ada data reimbursement.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div v-if="reimbursements.links?.length > 3" class="p-4 border-t flex justify-center space-x-1">
                <Link v-for="(link, i) in reimbursements.links" :key="i"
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
