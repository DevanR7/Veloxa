<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Badge from '@/Components/Badge.vue';
import { Banknote, FileText, CheckCircle, Search, RefreshCw, HandCoins } from 'lucide-vue-next';

const props = defineProps({
    payrolls: Object,
    period: String
});

const currentPeriod = ref(props.period);
const isGenerating = ref(false);

watch(currentPeriod, (val) => {
    router.get(route('admin.payroll.index'), { period: val }, { preserveState: true });
});

const generatePayroll = () => {
    if (!confirm(`Generate payroll untuk periode ${currentPeriod.value}? Ini akan membuat draft untuk semua karyawan aktif yang belum digenerate.`)) return;
    
    isGenerating.value = true;
    router.post(route('admin.payroll.generate'), { period: currentPeriod.value }, {
        onFinish: () => {
            isGenerating.value = false;
        }
    });
};

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(val || 0);
};

const getStatusColor = (status) => {
    const colors = {
        'draft': 'secondary',
        'calculated': 'info',
        'pending_approval': 'warning',
        'approved': 'primary',
        'paid': 'success',
        'void': 'danger',
        'rejected': 'danger',
        'closed': 'secondary'
    };
    return colors[status] || 'secondary';
};
</script>

<template>
    <Head title="Penggajian (Payroll)" />
    <AuthenticatedLayout>
        <PageHeader title="Penggajian Karyawan" subtitle="Kelola dan proses gaji karyawan tiap periode">
            <template #icon>
                <Banknote class="w-6 h-6 text-primary" />
            </template>
            <template #actions>
                <div class="flex items-center space-x-3">
                    <input type="month" v-model="currentPeriod" class="form-input w-40" />
                    
                    <button @click="generatePayroll" :disabled="isGenerating" class="btn btn-primary">
                        <RefreshCw class="w-4 h-4 mr-2" :class="{'animate-spin': isGenerating}" />
                        Generate Payroll
                    </button>
                </div>
            </template>
        </PageHeader>

        <div class="card mt-6">
            <div class="table-responsive">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            <th>Periode</th>
                            <th>Gaji Pokok</th>
                            <th>Total Pendapatan</th>
                            <th>Total Potongan</th>
                            <th>Take Home Pay (THP)</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="payroll in payrolls.data" :key="payroll.payroll_id">
                            <td>
                                <div class="font-medium text-slate-900">{{ payroll.employee?.full_name }}</div>
                                <div class="text-xs text-slate-500">{{ payroll.employee?.employee_code }}</div>
                            </td>
                            <td>{{ payroll.period }}</td>
                            <td>{{ formatCurrency(payroll.basic_salary) }}</td>
                            <td class="text-success">+ {{ formatCurrency(payroll.total_earnings) }}</td>
                            <td class="text-danger">- {{ formatCurrency(payroll.total_deductions) }}</td>
                            <td class="font-bold text-slate-900">{{ formatCurrency(payroll.take_home_pay) }}</td>
                            <td>
                                <Badge :variant="getStatusColor(payroll.status)" class="uppercase text-xs">
                                    {{ payroll.status.replace('_', ' ') }}
                                </Badge>
                            </td>
                            <td class="text-right">
                                <Link :href="route('admin.payroll.show', payroll.payroll_id)" class="btn btn-sm btn-light">
                                    <FileText class="w-4 h-4 mr-1" /> Detail
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="payrolls.data.length === 0">
                            <td colspan="8" class="text-center py-10">
                                <div class="text-slate-500 mb-2">Belum ada data payroll untuk periode {{ currentPeriod }}.</div>
                                <button @click="generatePayroll" class="btn btn-sm btn-outline-primary">Generate Sekarang</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <div v-if="payrolls.links?.length > 3" class="p-4 border-t border-slate-200">
                <!-- Simple pagination handling -->
                <div class="flex justify-center space-x-1">
                    <Link v-for="(link, i) in payrolls.links" :key="i"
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
        </div>
    </AuthenticatedLayout>
</template>
