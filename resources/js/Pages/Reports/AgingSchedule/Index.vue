<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatCard from '@/Components/Dashboard/StatCard.vue';
import Modal from '@/Components/UI/Modal.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import { CheckCircle, CalendarClock, AlertTriangle, AlertCircle, Ban, Landmark, Download } from 'lucide-vue-next';

const props = defineProps({
    arAging: Object,
    apAging: Object,
    branchId: [String, Number],
    branches: Array,
    availableYears: Array,
    selectedYear: [String, Number],
    selectedMonth: [String, Number],
    selectedStatus: String,
});

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(value || 0);
};

const filterForm = useForm({
    branch_id: props.branchId || '',
    year: props.selectedYear || new Date().getFullYear(),
    month: props.selectedMonth || (new Date().getMonth() + 1),
    status: props.selectedStatus || 'semua',
});

const applyFilter = () => {
    filterForm.get(route('admin.reports.aging-schedule'), { preserveState: true });
};

const showDownloadModal = ref(false);

const downloadForm = useForm({
    branch_id: props.branchId || '',
    year: props.selectedYear || new Date().getFullYear(),
    month: props.selectedMonth || (new Date().getMonth() + 1),
    status: props.selectedStatus || 'semua',
});

const openDownloadModal = () => {
    downloadForm.branch_id = filterForm.branch_id;
    downloadForm.year = filterForm.year;
    downloadForm.month = filterForm.month;
    downloadForm.status = filterForm.status;
    showDownloadModal.value = true;
};

const closeDownloadModal = () => {
    showDownloadModal.value = false;
};

const submitDownload = () => {
    const params = new URLSearchParams(downloadForm.data());
    window.open(route('admin.reports.aging-schedule.pdf') + '?' + params.toString(), '_blank');
    closeDownloadModal();
};

const currentYear = new Date().getFullYear();

const monthOptions = [
    { label: 'Januari', value: 1 }, { label: 'Februari', value: 2 },
    { label: 'Maret', value: 3 }, { label: 'April', value: 4 },
    { label: 'Mei', value: 5 }, { label: 'Juni', value: 6 },
    { label: 'Juli', value: 7 }, { label: 'Agustus', value: 8 },
    { label: 'September', value: 9 }, { label: 'Oktober', value: 10 },
    { label: 'November', value: 11 }, { label: 'Desember', value: 12 },
];
</script>

<template>
    <Head title="Aging Schedule" />

    <AdminLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Jadwal Umur Piutang & Hutang</h2>
                <button @click="openDownloadModal" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                    <Download class="w-4 h-4 mr-2" />
                    Cetak PDF
                </button>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- Filter -->
                <div class="bg-white p-6 shadow-sm sm:rounded-lg flex flex-wrap gap-4 items-end">
                    <div class="flex-1 min-w-[200px]">
                        <SelectInput 
                            label="Cabang" 
                            v-model="filterForm.branch_id" 
                            :options="[{ branch_id: '', name: 'Semua Cabang (Konsolidasi)' }, ...branches]" 
                            optionValue="branch_id" 
                            optionLabel="name" 
                            placeholder="Semua Cabang (Konsolidasi)" 
                            :filter="true" 
                            :showClear="false" 
                        />
                    </div>
                    <div class="w-full sm:w-auto">
                        <SelectInput 
                            label="Tahun" 
                            v-model="filterForm.year" 
                            :options="availableYears" 
                            optionValue="value"
                            optionLabel="label"
                            :filter="false" 
                            :showClear="false" 
                        />
                    </div>
                    <div class="w-full sm:w-auto">
                        <SelectInput 
                            label="Bulan" 
                            v-model="filterForm.month" 
                            :options="monthOptions" 
                            :filter="false" 
                            :showClear="false" 
                        />
                    </div>
                    <div class="w-full sm:w-auto">
                        <SelectInput 
                            label="Status" 
                            v-model="filterForm.status" 
                            :options="[
                                { label: 'Semua', value: 'semua' },
                                { label: 'Belum Jatuh Tempo', value: 'belum_jatuh_tempo' },
                                { label: 'Overdue (Jatuh Tempo)', value: 'overdue' }
                            ]" 
                            :filter="false" 
                            :showClear="false" 
                        />
                    </div>
                    <div>
                        <button @click="applyFilter" class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm font-medium hover:bg-gray-700 h-[38px]">Tampilkan Data</button>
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

            </div>
        </div>
    </AdminLayout>

    <Modal :show="showDownloadModal" header="Download Laporan Umur Piutang & Hutang" maxWidth="sm" @close="closeDownloadModal">
        <div class="p-6">
            <div class="space-y-4">
                <div>
                    <SelectInput 
                        label="Cabang" 
                        v-model="downloadForm.branch_id" 
                        :options="[{ branch_id: '', name: 'Semua Cabang (Konsolidasi)' }, ...branches]" 
                        optionValue="branch_id" 
                        optionLabel="name" 
                        placeholder="Semua Cabang (Konsolidasi)" 
                        :filter="true" 
                        :showClear="false" 
                    />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <SelectInput 
                            label="Tahun" 
                            v-model="downloadForm.year" 
                            :options="availableYears"
                            optionValue="value"
                            optionLabel="label" 
                            :filter="false" 
                            :showClear="false" 
                        />
                    </div>
                    <div>
                        <SelectInput 
                            label="Bulan" 
                            v-model="downloadForm.month" 
                            :options="monthOptions" 
                            :filter="false" 
                            :showClear="false" 
                        />
                    </div>
                </div>
                <div>
                    <SelectInput 
                        label="Status" 
                        v-model="downloadForm.status" 
                        :options="[
                            { label: 'Semua', value: 'semua' },
                            { label: 'Belum Jatuh Tempo', value: 'belum_jatuh_tempo' },
                            { label: 'Overdue (Jatuh Tempo)', value: 'overdue' }
                        ]" 
                        :filter="false" 
                        :showClear="false" 
                    />
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <SecondaryButton @click="closeDownloadModal" label="Batal" />
                <PrimaryButton @click="submitDownload" :icon="Download" label="Download PDF" />
            </div>
        </div>
    </Modal>
</template>
