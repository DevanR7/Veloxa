<script setup>
import { ref, watch, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader       from '@/Components/UI/PageHeader.vue';
import CardWrapper      from '@/Components/Card/CardWrapper.vue';
import CardHeader       from '@/Components/Card/CardHeader.vue';
import CardSection      from '@/Components/Card/CardSection.vue';
import StatCard         from '@/Components/Dashboard/StatCard.vue';
import TabSwitcher      from '@/Components/UI/TabSwitcher.vue';
import PrimaryButton    from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton  from '@/Components/UI/SecondaryButton.vue';
import SelectInput      from '@/Components/Form/SelectInput.vue';
import DateInput        from '@/Components/Form/DateInput.vue';

import {
    FileDown, RefreshCw, BarChart2, BookOpen, Waves, Filter,
    TrendingUp, TrendingDown, Landmark, PiggyBank, ArrowUpRight, ArrowDownRight,
    DollarSign, Layers, Wallet, Building2
} from 'lucide-vue-next';

import Modal from '@/Components/UI/Modal.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    startDate: String,
    endDate: String,
    branches: Array,
    selectedBranchId: [Number, String],
    // Laba Rugi
    labaRugi_pendapatan: [Array, Object],
    totalPendapatan: Number,
    labaRugi_hpp: [Array, Object],
    totalHPP: Number,
    labaKotor: Number,
    labaRugi_beban: [Array, Object],
    totalBeban: Number,
    labaBersih: Number,
    // Neraca
    neraca_aset: [Array, Object],
    totalAset: Number,
    neraca_liabilitas: [Array, Object],
    totalLiabilitas: Number,
    neraca_ekuitas_non_pl: [Array, Object],
    ekuitas_labaRugiAkumulasi: Number,
    totalEkuitas: Number,
    totalLiabilitasDanEkuitas: Number,
    // Arus Kas
    cf_operating_net_income: Number,
    cf_operating_depreciation: Number,
    cf_change_ar: Number,
    cf_change_inventory: Number,
    cf_change_ap: Number,
    cf_change_supplier_deposit: Number,
    cf_change_client_deposit: Number,
    total_cash_from_operations: Number,
    cf_investing_purchase_asset: Number,
    total_cash_from_investing: Number,
    cf_financing_capital_in: Number,
    cf_financing_drawing: Number,
    cf_financing_loan_in: Number,
    cf_financing_loan_pay: Number,
    total_cash_from_financing: Number,
    cf_internal_transfer_net: Number,
    net_increase_cash: Number,
    cash_beginning: Number,
    cash_ending: Number,
    availableYears: Array,
});

const filterForm = ref({
    start_date: props.startDate || '',
    end_date:   props.endDate   || '',
    branch_id:  props.selectedBranchId || null,
});

const activeTab = ref('laba-rugi');
const tabOptions = [
    { label: 'Laba Rugi',  value: 'laba-rugi', icon: BarChart2  },
    { label: 'Neraca',     value: 'neraca',     icon: Layers     },
    { label: 'Arus Kas',   value: 'arus-kas',   icon: Waves      },
];

const branchOptions = computed(() => {
    const opts = [{ label: 'Semua Cabang (Konsolidasi)', value: null }];
    props.branches?.forEach(b => opts.push({ label: b.name, value: b.branch_id }));
    return opts;
});

watch(filterForm, throttle(() => {
    router.get(route('admin.reports.index'), filterForm.value, { preserveState: true, preserveScroll: true });
}, 800), { deep: true });

const resetFilter = () => {
    filterForm.value = { start_date: '', end_date: '', branch_id: null };
};

const fmt = (v) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(v ?? 0);
const fmtSign = (v) => (v < 0 ? `(${fmt(-v)})` : fmt(v));

const grossMargin = computed(() => props.totalPendapatan > 0 ? ((props.labaKotor / props.totalPendapatan) * 100).toFixed(1) : 0);
const netMargin   = computed(() => props.totalPendapatan > 0 ? ((props.labaBersih / props.totalPendapatan) * 100).toFixed(1) : 0);

const currentYear = new Date().getFullYear();
const currentMonth = new Date().getMonth() + 1;

const monthOptions = [
    { label: 'Januari', value: 1 }, { label: 'Februari', value: 2 },
    { label: 'Maret', value: 3 }, { label: 'April', value: 4 },
    { label: 'Mei', value: 5 }, { label: 'Juni', value: 6 },
    { label: 'Juli', value: 7 }, { label: 'Agustus', value: 8 },
    { label: 'September', value: 9 }, { label: 'Oktober', value: 10 },
    { label: 'November', value: 11 }, { label: 'Desember', value: 12 },
];

const showDownloadModal = ref(false);

const downloadForm = ref({
    month: currentMonth,
    year: currentYear,
    branch_id: props.selectedBranchId || '',
});

const openDownloadModal = () => {
    downloadForm.value.branch_id = filterForm.value.branch_id || '';
    showDownloadModal.value = true;
};

const closeDownloadModal = () => {
    showDownloadModal.value = false;
};

const submitDownload = () => {
    const dMonth = String(downloadForm.value.month).padStart(2, '0');
    const start_date = `${downloadForm.value.year}-${dMonth}-01`;
    const lastDay = new Date(downloadForm.value.year, downloadForm.value.month, 0).getDate();
    const end_date = `${downloadForm.value.year}-${dMonth}-${String(lastDay).padStart(2, '0')}`;

    const params = new URLSearchParams();
    params.append('start_date', start_date);
    params.append('end_date', end_date);
    if (downloadForm.value.branch_id) params.append('branch_id', downloadForm.value.branch_id);

    window.open(route('admin.reports.pdf') + '?' + params.toString(), '_blank');
    closeDownloadModal();
};

const printPDF = () => window.open(route('admin.reports.pdf', filterForm.value), '_blank');
</script>

<template>
    <Head title="Pusat Laporan Keuangan" />
    <AuthenticatedLayout>

        <!-- Page Header -->
        <PageHeader
            title="Pusat Laporan Keuangan"
            subtitle="Laba Rugi, Neraca, dan Arus Kas perusahaan secara komprehensif."
        >
            <SecondaryButton :icon="RefreshCw" label="Reset" @click="resetFilter" />
            <PrimaryButton :icon="FileDown" label="Cetak PDF" @click="openDownloadModal" />
        </PageHeader>

        <!-- Main Card -->
        <CardWrapper>
            <!-- Header: Tab + Filters -->
            <CardHeader title="Laporan Keuangan" description="Gunakan filter di bawah untuk mempersempit rentang laporan.">
                <template #icon><BookOpen :size="20" class="text-indigo-500" /></template>
                <template #actions>
                    <div class="flex flex-wrap items-center gap-2">
                        <DateInput v-model="filterForm.start_date" placeholder="Dari Tanggal" class="w-36" />
                        <DateInput v-model="filterForm.end_date"   placeholder="Sampai Tanggal" class="w-36" />
                        <SelectInput
                            v-if="$page.props.auth.user.is_global"
                            v-model="filterForm.branch_id"
                            :options="branchOptions"
                            placeholder="Semua Cabang"
                            class="w-52"
                        />
                    </div>
                </template>
            </CardHeader>

            <!-- Tab Switcher Bar -->
            <div class="px-5 py-3 border-b border-gray-100 dark:border-gray-800 bg-gray-50/40 dark:bg-gray-800/20">
                <TabSwitcher v-model="activeTab" :options="tabOptions" />
            </div>

            <!-- Body -->
            <div class="p-5 space-y-6">

                <!-- ============================================================ -->
                <!-- TAB: LABA RUGI                                                -->
                <!-- ============================================================ -->
                <template v-if="activeTab === 'laba-rugi'">

                    <!-- KPI Row -->
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                        <StatCard title="Total Pendapatan"  :value="totalPendapatan" :icon="TrendingUp"    color="green"   isCurrency />
                        <StatCard title="Total HPP"         :value="totalHPP"        :icon="ArrowDownRight" color="orange"  isCurrency />
                        <StatCard title="Total Beban"       :value="totalBeban"      :icon="TrendingDown"  color="red"     isCurrency />
                        <StatCard
                            title="Laba Bersih"
                            :value="labaBersih"
                            :icon="labaBersih >= 0 ? ArrowUpRight : ArrowDownRight"
                            :color="labaBersih >= 0 ? 'primary' : 'red'"
                            isCurrency
                            :trendValue="`Margin ${netMargin}%`"
                            :trendUp="labaBersih >= 0"
                        />
                    </div>

                    <!-- Laba Kotor highlight -->
                    <div class="grid grid-cols-2 gap-4">
                        <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4 flex items-center justify-between bg-gray-50 dark:bg-gray-800/40">
                            <div>
                                <p class="text-xs text-gray-500 uppercase tracking-wider font-semibold mb-1">Laba Kotor</p>
                                <p class="text-2xl font-bold" :class="labaKotor >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600'">{{ fmt(labaKotor) }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-gray-400">Gross Margin</p>
                                <p class="text-lg font-bold text-gray-700 dark:text-gray-300">{{ grossMargin }}%</p>
                            </div>
                        </div>
                        <div class="rounded-lg border border-indigo-200 dark:border-indigo-800 p-4 flex items-center justify-between bg-indigo-50 dark:bg-indigo-900/20">
                            <div>
                                <p class="text-xs text-indigo-600 dark:text-indigo-400 uppercase tracking-wider font-semibold mb-1">Laba Bersih (Net Income)</p>
                                <p class="text-2xl font-bold" :class="labaBersih >= 0 ? 'text-indigo-700 dark:text-indigo-300' : 'text-red-600'">{{ fmt(labaBersih) }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-indigo-400">Net Margin</p>
                                <p class="text-lg font-bold text-indigo-700 dark:text-indigo-300">{{ netMargin }}%</p>
                            </div>
                        </div>
                    </div>

                    <!-- Detail Table -->
                    <div class="rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden text-sm">
                        <!-- Pendapatan -->
                        <table class="w-full">
                            <thead class="bg-green-50 dark:bg-green-900/20">
                                <tr>
                                    <th class="py-2.5 px-4 text-left font-bold text-green-800 dark:text-green-300 text-xs uppercase tracking-wider">Pendapatan (Revenue)</th>
                                    <th class="py-2.5 px-4 text-right font-bold text-green-800 dark:text-green-300 text-xs uppercase tracking-wider w-40">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                <tr v-for="acc in labaRugi_pendapatan" :key="acc.account_id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <td class="py-2.5 px-4 pl-8 text-gray-600 dark:text-gray-400">
                                        <span class="font-mono text-xs text-indigo-500 mr-2">{{ acc.account_number }}</span>{{ acc.account_name }}
                                    </td>
                                    <td class="py-2.5 px-4 text-right font-mono font-semibold text-gray-900 dark:text-gray-100">{{ fmt(acc.total_credit - acc.total_debit) }}</td>
                                </tr>
                                <tr class="bg-green-50 dark:bg-green-900/10">
                                    <td class="py-3 px-4 font-bold text-green-800 dark:text-green-400">Total Pendapatan</td>
                                    <td class="py-3 px-4 text-right font-bold font-mono text-green-700 dark:text-green-400 text-base">{{ fmt(totalPendapatan) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <!-- HPP -->
                        <table class="w-full border-t border-gray-200 dark:border-gray-700 mt-0">
                            <thead class="bg-orange-50 dark:bg-orange-900/20">
                                <tr>
                                    <th class="py-2.5 px-4 text-left font-bold text-orange-800 dark:text-orange-300 text-xs uppercase tracking-wider">Harga Pokok Penjualan (HPP / COGS)</th>
                                    <th class="py-2.5 px-4 text-right font-bold text-orange-800 dark:text-orange-300 text-xs uppercase tracking-wider w-40"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                <tr v-for="acc in labaRugi_hpp" :key="acc.account_id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <td class="py-2.5 px-4 pl-8 text-gray-600 dark:text-gray-400">
                                        <span class="font-mono text-xs text-indigo-500 mr-2">{{ acc.account_number }}</span>{{ acc.account_name }}
                                    </td>
                                    <td class="py-2.5 px-4 text-right font-mono font-semibold text-gray-900 dark:text-gray-100">{{ fmt(acc.total_debit - acc.total_credit) }}</td>
                                </tr>
                                <tr class="bg-orange-50 dark:bg-orange-900/10">
                                    <td class="py-3 px-4 font-bold text-orange-800 dark:text-orange-400">Total HPP</td>
                                    <td class="py-3 px-4 text-right font-bold font-mono text-orange-700 dark:text-orange-400 text-base">({{ fmt(totalHPP) }})</td>
                                </tr>
                                <!-- Laba Kotor sub-total -->
                                <tr class="bg-gray-100 dark:bg-gray-800">
                                    <td class="py-3 px-4 font-bold text-gray-800 dark:text-gray-200 text-base">= Laba Kotor (Gross Profit)</td>
                                    <td class="py-3 px-4 text-right font-bold font-mono text-base" :class="labaKotor >= 0 ? 'text-green-600' : 'text-red-600'">{{ fmt(labaKotor) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <!-- Beban -->
                        <table class="w-full border-t border-gray-200 dark:border-gray-700">
                            <thead class="bg-red-50 dark:bg-red-900/20">
                                <tr>
                                    <th class="py-2.5 px-4 text-left font-bold text-red-800 dark:text-red-300 text-xs uppercase tracking-wider">Beban Operasional (Operating Expenses)</th>
                                    <th class="py-2.5 px-4 text-right w-40"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                <tr v-for="acc in labaRugi_beban" :key="acc.account_id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <td class="py-2.5 px-4 pl-8 text-gray-600 dark:text-gray-400">
                                        <span class="font-mono text-xs text-indigo-500 mr-2">{{ acc.account_number }}</span>{{ acc.account_name }}
                                    </td>
                                    <td class="py-2.5 px-4 text-right font-mono font-semibold text-gray-900 dark:text-gray-100">{{ fmt(acc.total_debit - acc.total_credit) }}</td>
                                </tr>
                                <tr class="bg-red-50 dark:bg-red-900/10">
                                    <td class="py-3 px-4 font-bold text-red-800 dark:text-red-400">Total Beban Operasional</td>
                                    <td class="py-3 px-4 text-right font-bold font-mono text-red-700 dark:text-red-400 text-base">({{ fmt(totalBeban) }})</td>
                                </tr>
                                <!-- Laba Bersih final -->
                                <tr class="bg-indigo-600 dark:bg-indigo-800">
                                    <td class="py-4 px-4 font-extrabold text-white text-base">= LABA BERSIH (NET INCOME)</td>
                                    <td class="py-4 px-4 text-right font-extrabold font-mono text-white text-lg">{{ fmt(labaBersih) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </template>

                <!-- ============================================================ -->
                <!-- TAB: NERACA                                                   -->
                <!-- ============================================================ -->
                <template v-if="activeTab === 'neraca'">

                    <!-- KPI Row -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <StatCard title="Total Aset"       :value="totalAset"       :icon="Landmark"   color="blue"    isCurrency />
                        <StatCard title="Total Liabilitas" :value="totalLiabilitas" :icon="TrendingDown" color="red"   isCurrency />
                        <StatCard title="Total Ekuitas"    :value="totalEkuitas"    :icon="PiggyBank"  color="green"   isCurrency />
                    </div>

                    <!-- Balance Check Banner -->
                    <div
                        class="rounded-lg px-4 py-3 flex items-center gap-3 text-sm font-semibold border"
                        :class="totalAset === totalLiabilitasDanEkuitas
                            ? 'bg-green-50 border-green-200 text-green-800 dark:bg-green-900/20 dark:border-green-800 dark:text-green-300'
                            : 'bg-red-50 border-red-200 text-red-800 dark:bg-red-900/20 dark:border-red-800 dark:text-red-300'"
                    >
                        <span class="text-lg">{{ totalAset === totalLiabilitasDanEkuitas ? '✅' : '⚠️' }}</span>
                        <span v-if="totalAset === totalLiabilitasDanEkuitas">Neraca Seimbang (Balance). Total Aset = Total Liabilitas + Ekuitas</span>
                        <span v-else>Neraca Tidak Seimbang! Periksa kembali jurnal Anda. Selisih: {{ fmt(Math.abs(totalAset - totalLiabilitasDanEkuitas)) }}</span>
                    </div>

                    <!-- Two column layout: ASET vs LIAB+EKUITAS -->
                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
                        <!-- ASET Column -->
                        <div class="rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden text-sm">
                            <div class="bg-blue-600 py-2.5 px-4">
                                <p class="text-white font-bold text-xs uppercase tracking-wider flex items-center gap-2"><Landmark :size="14" /> ASET</p>
                            </div>
                            <div class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                <div v-for="acc in neraca_aset" :key="acc.account_id" class="flex justify-between py-2.5 px-4 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <span class="text-gray-600 dark:text-gray-400">
                                        <span class="font-mono text-xs text-indigo-500 mr-2">{{ acc.account_number }}</span>{{ acc.account_name }}
                                    </span>
                                    <span class="font-mono font-semibold text-gray-900 dark:text-gray-100 ml-4 shrink-0">{{ fmt(acc.balance) }}</span>
                                </div>
                                <div class="flex justify-between py-3 px-4 bg-blue-50 dark:bg-blue-900/20 font-bold">
                                    <span class="text-blue-800 dark:text-blue-300">TOTAL ASET</span>
                                    <span class="font-mono text-blue-700 dark:text-blue-400 text-base">{{ fmt(totalAset) }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- LIABILITAS + EKUITAS Column -->
                        <div class="rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden text-sm">
                            <div class="bg-purple-600 py-2.5 px-4">
                                <p class="text-white font-bold text-xs uppercase tracking-wider flex items-center gap-2"><Layers :size="14" /> LIABILITAS & EKUITAS</p>
                            </div>
                            <div class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                <!-- Liabilitas Sub-header -->
                                <div class="py-2 px-4 bg-gray-50 dark:bg-gray-800/50">
                                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Liabilitas</p>
                                </div>
                                <div v-for="acc in neraca_liabilitas" :key="acc.account_id" class="flex justify-between py-2.5 px-4 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <span class="text-gray-600 dark:text-gray-400">
                                        <span class="font-mono text-xs text-indigo-500 mr-2">{{ acc.account_number }}</span>{{ acc.account_name }}
                                    </span>
                                    <span class="font-mono font-semibold text-gray-900 dark:text-gray-100 ml-4 shrink-0">{{ fmt(acc.balance) }}</span>
                                </div>
                                <div class="flex justify-between py-2.5 px-4 bg-red-50 dark:bg-red-900/10 font-bold">
                                    <span class="text-red-700 dark:text-red-400 text-xs">Sub-total Liabilitas</span>
                                    <span class="font-mono text-red-600 dark:text-red-400">{{ fmt(totalLiabilitas) }}</span>
                                </div>
                                <!-- Ekuitas Sub-header -->
                                <div class="py-2 px-4 bg-gray-50 dark:bg-gray-800/50">
                                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Ekuitas</p>
                                </div>
                                <div v-for="acc in neraca_ekuitas_non_pl" :key="acc.account_id" class="flex justify-between py-2.5 px-4 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <span class="text-gray-600 dark:text-gray-400">
                                        <span class="font-mono text-xs text-indigo-500 mr-2">{{ acc.account_number }}</span>{{ acc.account_name }}
                                    </span>
                                    <span class="font-mono font-semibold text-gray-900 dark:text-gray-100 ml-4 shrink-0">{{ fmt(acc.balance) }}</span>
                                </div>
                                <div class="flex justify-between py-2.5 px-4 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <span class="text-gray-600 dark:text-gray-400 italic">Laba Rugi Tahun Berjalan</span>
                                    <span class="font-mono font-semibold ml-4 shrink-0" :class="ekuitas_labaRugiAkumulasi >= 0 ? 'text-green-600' : 'text-red-500'">{{ fmt(ekuitas_labaRugiAkumulasi) }}</span>
                                </div>
                                <div class="flex justify-between py-2.5 px-4 bg-green-50 dark:bg-green-900/10 font-bold">
                                    <span class="text-green-700 dark:text-green-400 text-xs">Sub-total Ekuitas</span>
                                    <span class="font-mono text-green-600 dark:text-green-400">{{ fmt(totalEkuitas) }}</span>
                                </div>
                                <div class="flex justify-between py-3 px-4 bg-purple-50 dark:bg-purple-900/20 font-bold">
                                    <span class="text-purple-800 dark:text-purple-300">TOTAL LIABILITAS & EKUITAS</span>
                                    <span class="font-mono text-purple-700 dark:text-purple-400 text-base">{{ fmt(totalLiabilitasDanEkuitas) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- ============================================================ -->
                <!-- TAB: ARUS KAS                                                 -->
                <!-- ============================================================ -->
                <template v-if="activeTab === 'arus-kas'">

                    <!-- KPI Row -->
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                        <StatCard title="Kas Operasi"   :value="total_cash_from_operations"  :icon="TrendingUp"    :color="total_cash_from_operations  >= 0 ? 'green' : 'red'" isCurrency />
                        <StatCard title="Kas Investasi" :value="total_cash_from_investing"   :icon="Landmark"      :color="total_cash_from_investing    >= 0 ? 'blue' : 'red'" isCurrency />
                        <StatCard title="Kas Pendanaan" :value="total_cash_from_financing"   :icon="Building2"     :color="total_cash_from_financing    >= 0 ? 'purple' : 'red'" isCurrency />
                        <StatCard title="Saldo Kas Akhir" :value="cash_ending"               :icon="DollarSign"    color="primary" isCurrency />
                    </div>

                    <!-- Waterfall visual summary -->
                    <div class="rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
                        <div class="grid grid-cols-3 divide-x divide-gray-200 dark:divide-gray-700 text-sm">
                            <div class="p-4 text-center">
                                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Kas Awal</p>
                                <p class="text-lg font-bold text-gray-800 dark:text-gray-100 font-mono">{{ fmt(cash_beginning) }}</p>
                            </div>
                            <div class="p-4 text-center">
                                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Perubahan Kas Bersih</p>
                                <p class="text-lg font-bold font-mono" :class="net_increase_cash >= 0 ? 'text-green-600' : 'text-red-500'">
                                    {{ net_increase_cash >= 0 ? '+' : '' }}{{ fmt(net_increase_cash) }}
                                </p>
                            </div>
                            <div class="p-4 text-center bg-indigo-50 dark:bg-indigo-900/20">
                                <p class="text-xs text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-1 font-bold">Kas Akhir</p>
                                <p class="text-lg font-bold text-indigo-700 dark:text-indigo-300 font-mono">{{ fmt(cash_ending) }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Detail Tables -->
                    <div class="space-y-4">
                        <!-- Operasi -->
                        <div class="rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden text-sm">
                            <div class="bg-blue-600 py-2.5 px-4 flex justify-between items-center">
                                <p class="text-white font-bold text-xs uppercase tracking-wider">Arus Kas dari Aktivitas Operasi</p>
                                <span class="font-mono text-white text-sm font-bold" :class="total_cash_from_operations >= 0 ? 'text-green-200' : 'text-red-200'">{{ fmt(total_cash_from_operations) }}</span>
                            </div>
                            <div class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                <div v-for="[label, val] in [
                                    ['Laba Bersih',                 cf_operating_net_income],
                                    ['(+) Penyusutan Aset Tetap',   cf_operating_depreciation],
                                    ['(+/-) Perubahan Piutang Usaha', cf_change_ar],
                                    ['(+/-) Perubahan Persediaan',  cf_change_inventory],
                                    ['(+/-) Perubahan Hutang Usaha', cf_change_ap],
                                    ['(+/-) Perubahan Deposit Klien', cf_change_client_deposit],
                                    ['(+/-) Perubahan Deposit Supplier', cf_change_supplier_deposit],
                                ]" :key="label" class="flex justify-between py-2.5 px-4 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <span class="text-gray-600 dark:text-gray-400 pl-4">{{ label }}</span>
                                    <span class="font-mono font-semibold ml-4 shrink-0" :class="val >= 0 ? 'text-gray-900 dark:text-gray-100' : 'text-red-500'">{{ fmtSign(val) }}</span>
                                </div>
                            </div>
                        </div>
                        <!-- Investasi -->
                        <div class="rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden text-sm">
                            <div class="bg-orange-500 py-2.5 px-4 flex justify-between items-center">
                                <p class="text-white font-bold text-xs uppercase tracking-wider">Arus Kas dari Aktivitas Investasi</p>
                                <span class="font-mono text-white text-sm font-bold">{{ fmt(total_cash_from_investing) }}</span>
                            </div>
                            <div class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                <div class="flex justify-between py-2.5 px-4 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <span class="text-gray-600 dark:text-gray-400 pl-4">(-) Pembelian Aset Tetap</span>
                                    <span class="font-mono font-semibold text-red-500 ml-4 shrink-0">{{ fmtSign(-cf_investing_purchase_asset) }}</span>
                                </div>
                            </div>
                        </div>
                        <!-- Pendanaan -->
                        <div class="rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden text-sm">
                            <div class="bg-purple-600 py-2.5 px-4 flex justify-between items-center">
                                <p class="text-white font-bold text-xs uppercase tracking-wider">Arus Kas dari Aktivitas Pendanaan</p>
                                <span class="font-mono text-white text-sm font-bold">{{ fmt(total_cash_from_financing) }}</span>
                            </div>
                            <div class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                <div v-for="[label, val] in [
                                    ['(+) Setoran Modal',                cf_financing_capital_in],
                                    ['(-) Prive / Penarikan Modal',      -cf_financing_drawing],
                                    ['(+) Pencairan Pinjaman',           cf_financing_loan_in],
                                    ['(-) Pembayaran Pokok Pinjaman',    -cf_financing_loan_pay],
                                ]" :key="label" class="flex justify-between py-2.5 px-4 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <span class="text-gray-600 dark:text-gray-400 pl-4">{{ label }}</span>
                                    <span class="font-mono font-semibold ml-4 shrink-0" :class="val >= 0 ? 'text-gray-900 dark:text-gray-100' : 'text-red-500'">{{ fmtSign(val) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

            </div>
        </CardWrapper>

    </AuthenticatedLayout>

    <Modal :show="showDownloadModal" header="Download Laporan Keuangan (PDF)" maxWidth="sm" @close="closeDownloadModal">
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
                <div class="text-xs text-gray-500 mt-2">
                    Data PDF akan di-generate dari tanggal 1 hingga akhir bulan yang dipilih.
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <SecondaryButton @click="closeDownloadModal" label="Batal" />
                <PrimaryButton @click="submitDownload" :icon="FileDown" label="Download PDF" />
            </div>
        </div>
    </Modal>
</template>

