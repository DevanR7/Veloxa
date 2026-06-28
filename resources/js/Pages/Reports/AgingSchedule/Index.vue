<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatCard from '@/Components/Dashboard/StatCard.vue';
import { CheckCircle, CalendarClock, AlertTriangle, AlertCircle, Ban, Landmark } from 'lucide-vue-next';

const props = defineProps({
    arAging: Object,
    apAging: Object,
    branchId: [String, Number],
    branches: Array,
});

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(value || 0);
};

const filterForm = useForm({
    branch_id: props.branchId || '',
});

const applyFilter = () => {
    filterForm.get(route('admin.reports.aging-schedule'), { preserveState: true });
};
</script>

<template>
    <Head title="Aging Schedule" />

    <AdminLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Jadwal Umur Piutang & Hutang</h2>
                <a :href="route('admin.reports.aging-schedule.pdf', filterForm.data())" target="_blank" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                    Cetak PDF
                </a>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- Filter -->
                <div class="bg-white p-6 shadow-sm sm:rounded-lg flex gap-4 items-end">
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-gray-700">Cabang</label>
                        <select v-model="filterForm.branch_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            <option value="">Semua Cabang (Konsolidasi)</option>
                            <option v-for="branch in branches" :key="branch.branch_id" :value="branch.branch_id">{{ branch.name }}</option>
                        </select>
                    </div>
                    <div>
                        <button @click="applyFilter" class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm font-medium hover:bg-gray-700">Filter</button>
                    </div>
                </div>

                <!-- Piutang (AR) -->
                <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                    <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-bold text-gray-900">Piutang Usaha (Accounts Receivable)</h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                            <StatCard title="Lancar"        :value="arAging.current"    :icon="CheckCircle"     color="green"   isCurrency />
                            <StatCard title="1 - 30 Hari"   :value="arAging['1_30']"    :icon="CalendarClock"   color="blue"    isCurrency />
                            <StatCard title="31 - 60 Hari"  :value="arAging['31_60']"   :icon="AlertTriangle"   color="orange"  isCurrency />
                            <StatCard title="61 - 90 Hari"  :value="arAging['61_90']"   :icon="AlertCircle"     color="red"     isCurrency />
                            <StatCard title="> 90 Hari"     :value="arAging['90_plus']" :icon="Ban"             color="purple"  isCurrency />
                            <StatCard title="Total Piutang" :value="arAging.total"      :icon="Landmark"        color="primary" isCurrency />
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Klien</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No. Invoice</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tgl Tagihan</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jatuh Tempo</th>
                                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Overdue (Hari)</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Saldo</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <tr v-for="item in arAging.details" :key="item.number">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ item.party }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ item.number }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ item.date }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ item.due_date }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                                            <span :class="{'text-green-600 font-bold': item.days_overdue <= 0, 'text-red-600 font-bold': item.days_overdue > 0}">
                                                {{ item.days_overdue }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">{{ formatCurrency(item.amount) }}</td>
                                    </tr>
                                    <tr v-if="arAging.details.length === 0">
                                        <td colspan="6" class="px-6 py-4 text-center text-gray-500 text-sm">Tidak ada piutang.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Hutang (AP) -->
                <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                    <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-bold text-gray-900">Hutang Usaha (Accounts Payable)</h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                            <StatCard title="Lancar"        :value="apAging.current"    :icon="CheckCircle"     color="green"   isCurrency />
                            <StatCard title="1 - 30 Hari"   :value="apAging['1_30']"    :icon="CalendarClock"   color="blue"    isCurrency />
                            <StatCard title="31 - 60 Hari"  :value="apAging['31_60']"   :icon="AlertTriangle"   color="orange"  isCurrency />
                            <StatCard title="61 - 90 Hari"  :value="apAging['61_90']"   :icon="AlertCircle"     color="red"     isCurrency />
                            <StatCard title="> 90 Hari"     :value="apAging['90_plus']" :icon="Ban"             color="purple"  isCurrency />
                            <StatCard title="Total Hutang"  :value="apAging.total"      :icon="Landmark"        color="primary" isCurrency />
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Supplier</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No. PO</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tgl Order</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jatuh Tempo</th>
                                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Overdue (Hari)</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Saldo</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <tr v-for="item in apAging.details" :key="item.number">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ item.party }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ item.number }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ item.date }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ item.due_date }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                                            <span :class="{'text-green-600 font-bold': item.days_overdue <= 0, 'text-red-600 font-bold': item.days_overdue > 0}">
                                                {{ item.days_overdue }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">{{ formatCurrency(item.amount) }}</td>
                                    </tr>
                                    <tr v-if="apAging.details.length === 0">
                                        <td colspan="6" class="px-6 py-4 text-center text-gray-500 text-sm">Tidak ada hutang.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AdminLayout>
</template>
