<script setup>
import { ref, watch, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader       from '@/Components/UI/PageHeader.vue';
import CardWrapper      from '@/Components/Card/CardWrapper.vue';
import CardHeader       from '@/Components/Card/CardHeader.vue';
import StatCard         from '@/Components/Dashboard/StatCard.vue';
import TabSwitcher      from '@/Components/UI/TabSwitcher.vue';
import PrimaryButton    from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton  from '@/Components/UI/SecondaryButton.vue';
import SelectInput      from '@/Components/Form/SelectInput.vue';

import { 
    FileDown, RefreshCw, Filter, Clock, CheckCircle, 
    AlertTriangle, AlertCircle, CalendarClock, Ban, Landmark, Users, Truck 
} from 'lucide-vue-next';

import Modal from '@/Components/UI/Modal.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    arAging: Object, // Piutang Klien (Accounts Receivable)
    apAging: Object, // Hutang Supplier (Accounts Payable)
    branches: Array,
    availableYears: Array,
    selectedYear: [String, Number],
    selectedMonth: [String, Number],
    selectedStatus: String,
    selectedBranchId: [Number, String],
});

const filterForm = ref({
    branch_id: props.selectedBranchId || null,
});

const activeTab = ref('ar');
const tabOptions = [
    { label: 'Piutang Klien (A/R)', value: 'ar', icon: Users },
    { label: 'Hutang Supplier (A/P)', value: 'ap', icon: Truck },
];

const branchOptions = computed(() => {
    const opts = [{ label: 'Semua Cabang (Konsolidasi Global)', value: null }];
    props.branches?.forEach(b => opts.push({ label: b.name, value: b.branch_id }));
    return opts;
});

watch(filterForm, throttle(() => { 
    router.get(route('admin.reports.aging-schedule'), filterForm.value, { preserveState: true, preserveScroll: true });
}, 800), { deep: true });

const resetFilter = () => {
    filterForm.value.branch_id = null;
};

const formatCurrency = (value) => {
    if (!value) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);
};

const monthOptions = [
    { label: 'Januari', value: 1 }, { label: 'Februari', value: 2 },
    { label: 'Maret', value: 3 }, { label: 'April', value: 4 },
    { label: 'Mei', value: 5 }, { label: 'Juni', value: 6 },
    { label: 'Juli', value: 7 }, { label: 'Agustus', value: 8 },
    { label: 'September', value: 9 }, { label: 'Oktober', value: 10 },
    { label: 'November', value: 11 }, { label: 'Desember', value: 12 },
];

const showDownloadModal = ref(false);

const downloadForm = useForm({
    branch_id: props.selectedBranchId || '',
    year: props.selectedYear || new Date().getFullYear(),
    month: props.selectedMonth || (new Date().getMonth() + 1),
    status: props.selectedStatus || 'semua',
});

const openDownloadModal = () => {
    downloadForm.branch_id = filterForm.value.branch_id || '';
    downloadForm.year = props.selectedYear || new Date().getFullYear();
    downloadForm.month = props.selectedMonth || (new Date().getMonth() + 1);
    downloadForm.status = props.selectedStatus || 'semua';
    showDownloadModal.value = true;
};

const closeDownloadModal = () => {
    showDownloadModal.value = false;
};

const printPDF = () => {
    const params = new URLSearchParams();
    if (downloadForm.branch_id) params.append('branch_id', downloadForm.branch_id);
    if (downloadForm.year) params.append('year', downloadForm.year);
    if (downloadForm.month) params.append('month', downloadForm.month);
    if (downloadForm.status) params.append('status', downloadForm.status);
    
    window.open(route('admin.reports.aging-schedule.pdf') + '?' + params.toString(), '_blank');
    closeDownloadModal();
};
</script>

<template>
    <Head title="Laporan Umur Piutang & Hutang (Aging Schedule)" />
    <AuthenticatedLayout>
        <PageHeader 
            title="Laporan Umur Piutang & Hutang" 
            subtitle="Analisis kewajiban dan tagihan berdasarkan jatuh tempo."
        >
            <SecondaryButton :icon="RefreshCw" label="Reset" @click="resetFilter" />
            <PrimaryButton :icon="FileDown" label="Cetak PDF" @click="openDownloadModal" />
        </PageHeader>
        
        <CardWrapper>
            <!-- Header: Actions & Filters -->
            <CardHeader title="Aging Schedule" description="Jadwal pembayaran dan penerimaan kas di masa depan berdasarkan histori transaksi.">
                <template #icon><CalendarClock :size="20" class="text-indigo-500" /></template>
                <template #actions>
                    <div class="flex items-center gap-2">
                        <SelectInput 
                            v-if="$page.props.auth.user.is_global" 
                            v-model="filterForm.branch_id" 
                            :options="branchOptions" 
                            placeholder="Semua Cabang" 
                            class="w-64" 
                        />
                    </div>
                </template>
            </CardHeader>
            
            <!-- Tab Switcher Bar -->
            <div class="px-5 py-3 border-b border-gray-100 dark:border-gray-800 bg-gray-50/40 dark:bg-gray-800/20">
                <TabSwitcher v-model="activeTab" :options="tabOptions" />
            </div>
            
            <div class="p-5 space-y-6">
                <!-- ============================================================ -->
                <!-- AR AGING (Accounts Receivable)                               -->
                <!-- ============================================================ -->
                <template v-if="activeTab === 'ar'">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                        <StatCard title="Lancar"        :value="arAging.current"    :icon="CheckCircle"     color="green"   isCurrency />
                        <StatCard title="1 - 30 Hari"   :value="arAging['1_30']"    :icon="CalendarClock"   color="blue"    isCurrency />
                        <StatCard title="31 - 60 Hari"  :value="arAging['31_60']"   :icon="AlertTriangle"   color="orange"  isCurrency />
                        <StatCard title="61 - 90 Hari"  :value="arAging['61_90']"   :icon="AlertCircle"     color="red"     isCurrency />
                        <StatCard title="> 90 Hari"     :value="arAging['90_plus']" :icon="Ban"             color="purple"  isCurrency />
                        <StatCard title="Total Piutang" :value="arAging.total"      :icon="Landmark"        color="primary" isCurrency />
                    </div>

                    <div class="rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden text-sm overflow-x-auto">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="py-3 px-4 text-left font-semibold">No. Invoice</th>
                                    <th class="py-3 px-4 text-left font-semibold">Klien</th>
                                    <th class="py-3 px-4 text-left font-semibold" v-if="!filterForm.branch_id && $page.props.auth.user.is_global">Cabang</th>
                                    <th class="py-3 px-4 text-left font-semibold">Tgl Transaksi</th>
                                    <th class="py-3 px-4 text-left font-semibold">Jatuh Tempo</th>
                                    <th class="py-3 px-4 text-center font-semibold">Keterlambatan (Hari)</th>
                                    <th class="py-3 px-4 text-right font-semibold">Sisa Tagihan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                <tr v-for="item in arAging.details" :key="item.number" class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="py-3 px-4 text-gray-900 dark:text-gray-100 font-medium">
                                        <span class="bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded text-xs border border-gray-200 dark:border-gray-700 font-mono">{{ item.number }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">{{ item.party }}</td>
                                    <td class="py-3 px-4" v-if="!filterForm.branch_id && $page.props.auth.user.is_global">
                                        <span class="px-2 py-1 text-xs font-semibold rounded bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800">{{ item.branch_name }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ item.date }}</td>
                                    <td class="py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">{{ item.due_date }}</td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md font-medium text-xs border" 
                                              :class="{
                                                  'bg-green-50 border-green-200 text-green-700 dark:bg-green-900/30 dark:border-green-800 dark:text-green-400': item.days_overdue <= 0,
                                                  'bg-yellow-50 border-yellow-200 text-yellow-700 dark:bg-yellow-900/30 dark:border-yellow-800 dark:text-yellow-400': item.days_overdue > 0 && item.days_overdue <= 30,
                                                  'bg-orange-50 border-orange-200 text-orange-700 dark:bg-orange-900/30 dark:border-orange-800 dark:text-orange-400': item.days_overdue > 30 && item.days_overdue <= 60,
                                                  'bg-red-50 border-red-200 text-red-700 dark:bg-red-900/30 dark:border-red-800 dark:text-red-400': item.days_overdue > 60
                                              }">
                                            <Clock :size="12" />
                                            {{ item.days_overdue > 0 ? item.days_overdue + ' hari' : 'Belum Jatuh Tempo' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono text-gray-900 dark:text-gray-100 font-bold">{{ formatCurrency(item.amount) }}</td>
                                </tr>
                                <tr v-if="!arAging.details || arAging.details.length === 0">
                                    <td :colspan="!filterForm.branch_id && $page.props.auth.user.is_global ? 7 : 6" class="py-12 text-center text-gray-500">
                                        <div class="flex flex-col items-center justify-center gap-2">
                                            <CheckCircle :size="32" class="text-green-400" />
                                            <p>Tidak ada piutang jatuh tempo pada periode ini.</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </template>

                <!-- ============================================================ -->
                <!-- AP AGING (Accounts Payable)                                  -->
                <!-- ============================================================ -->
                <template v-if="activeTab === 'ap'">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                        <StatCard title="Lancar"        :value="apAging.current"    :icon="CheckCircle"     color="green"   isCurrency />
                        <StatCard title="1 - 30 Hari"   :value="apAging['1_30']"    :icon="CalendarClock"   color="blue"    isCurrency />
                        <StatCard title="31 - 60 Hari"  :value="apAging['31_60']"   :icon="AlertTriangle"   color="orange"  isCurrency />
                        <StatCard title="61 - 90 Hari"  :value="apAging['61_90']"   :icon="AlertCircle"     color="red"     isCurrency />
                        <StatCard title="> 90 Hari"     :value="apAging['90_plus']" :icon="Ban"             color="purple"  isCurrency />
                        <StatCard title="Total Hutang"  :value="apAging.total"      :icon="Landmark"        color="primary" isCurrency />
                    </div>

                    <div class="rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden text-sm overflow-x-auto">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="py-3 px-4 text-left font-semibold">No. PO/Tagihan</th>
                                    <th class="py-3 px-4 text-left font-semibold">Supplier</th>
                                    <th class="py-3 px-4 text-left font-semibold" v-if="!filterForm.branch_id && $page.props.auth.user.is_global">Cabang</th>
                                    <th class="py-3 px-4 text-left font-semibold">Tgl Transaksi</th>
                                    <th class="py-3 px-4 text-left font-semibold">Jatuh Tempo</th>
                                    <th class="py-3 px-4 text-center font-semibold">Keterlambatan (Hari)</th>
                                    <th class="py-3 px-4 text-right font-semibold">Sisa Kewajiban</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                <tr v-for="item in apAging.details" :key="item.number" class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="py-3 px-4 text-gray-900 dark:text-gray-100 font-medium">
                                        <span class="bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded text-xs border border-gray-200 dark:border-gray-700 font-mono">{{ item.number }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">{{ item.party }}</td>
                                    <td class="py-3 px-4" v-if="!filterForm.branch_id && $page.props.auth.user.is_global">
                                        <span class="px-2 py-1 text-xs font-semibold rounded bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800">{{ item.branch_name }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ item.date }}</td>
                                    <td class="py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">{{ item.due_date }}</td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md font-medium text-xs border" 
                                              :class="{
                                                  'bg-green-50 border-green-200 text-green-700 dark:bg-green-900/30 dark:border-green-800 dark:text-green-400': item.days_overdue <= 0,
                                                  'bg-yellow-50 border-yellow-200 text-yellow-700 dark:bg-yellow-900/30 dark:border-yellow-800 dark:text-yellow-400': item.days_overdue > 0 && item.days_overdue <= 30,
                                                  'bg-orange-50 border-orange-200 text-orange-700 dark:bg-orange-900/30 dark:border-orange-800 dark:text-orange-400': item.days_overdue > 30 && item.days_overdue <= 60,
                                                  'bg-red-50 border-red-200 text-red-700 dark:bg-red-900/30 dark:border-red-800 dark:text-red-400': item.days_overdue > 60
                                              }">
                                            <Clock :size="12" />
                                            {{ item.days_overdue > 0 ? item.days_overdue + ' hari' : 'Belum Jatuh Tempo' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono text-gray-900 dark:text-gray-100 font-bold">{{ formatCurrency(item.amount) }}</td>
                                </tr>
                                <tr v-if="!apAging.details || apAging.details.length === 0">
                                    <td :colspan="!filterForm.branch_id && $page.props.auth.user.is_global ? 7 : 6" class="py-12 text-center text-gray-500">
                                        <div class="flex flex-col items-center justify-center gap-2">
                                            <CheckCircle :size="32" class="text-green-400" />
                                            <p>Tidak ada hutang jatuh tempo pada periode ini.</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </template>
                
            </div>
        </CardWrapper>
    </AuthenticatedLayout>

    <Modal :show="showDownloadModal" header="Download Laporan Umur Piutang & Hutang" maxWidth="sm" @close="closeDownloadModal">
        <div class="p-6">
            <div class="space-y-4">
                <div v-if="branches && branches.length > 0">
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
                <PrimaryButton @click="printPDF" :icon="FileDown" label="Download PDF" />
            </div>
        </div>
    </Modal>
</template>

