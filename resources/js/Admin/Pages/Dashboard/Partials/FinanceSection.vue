<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import StatCard from '@/Components/Dashboard/StatCard.vue';
import ChartCard from '@/Components/Dashboard/ChartCard.vue';
import DrilldownModal from '@/Admin/Pages/Dashboard/Partials/DrilldownModal.vue';
import { 
    Wallet, ShieldAlert, Landmark,
    TrendingUp, PiggyBank, FileText, Banknote, Building2, CreditCard, RotateCcw, LineChart
} from 'lucide-vue-next';

const props = defineProps({
    stats: Object,
    charts: Object,
    forecast: Object,
    pendingActions: Object,
});

const formatCurrency = (val) => {
    const num = Number(val) || 0;
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(num);
};

const formatShortAmount = (v) => {
    if (v === 0) return '0';
    const absVal = Math.abs(v);
    if (absVal >= 1e9) {
        return (v / 1e9).toFixed(1).replace(/\.0$/, '') + 'B';
    }
    if (absVal >= 1e6) {
        return (v / 1e6).toFixed(1).replace(/\.0$/, '') + 'M';
    }
    if (absVal >= 1e3) {
        return (v / 1e3).toFixed(1).replace(/\.0$/, '') + 'K';
    }
    return v.toString();
};

// ==========================================
// APACHE ECHARTS CONFIGURATIONS
// ==========================================

// A. Area Chart: Arus Kas Operasional (Full-width Line)
const cashflowOption = computed(() => ({
    tooltip: { 
        trigger: 'axis',
        axisPointer: { type: 'cross' },
        formatter: (params) => {
            let html = `<div class="font-bold mb-1">${params[0]?.axisValue}</div>`;
            params.forEach(p => {
                const val = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(p.value || 0);
                html += `<div>${p.marker} ${p.seriesName}: <strong>${val}</strong></div>`;
            });
            return html;
        }
    },
    legend: { data: ['Pemasukan', 'Pengeluaran'], top: 4, left: 'center' },
    grid: { left: '3%', right: '4%', bottom: '26%', top: '14%', containLabel: true },
    xAxis: { type: 'category', boundaryGap: false, data: props.charts.months },
    yAxis: { 
        type: 'value', 
        axisLabel: { formatter: formatShortAmount },
        splitLine: { lineStyle: { type: 'dashed' } }
    },
    series: [
        { 
            name: 'Pemasukan', type: 'line', smooth: true, 
            areaStyle: { opacity: 0.15 }, 
            lineStyle: { width: 2.5 },
            itemStyle: { color: '#10b981' }, 
            data: props.charts.trend_data_income 
        },
        { 
            name: 'Pengeluaran', type: 'line', smooth: true, 
            areaStyle: { opacity: 0.15 }, 
            lineStyle: { width: 2.5 },
            itemStyle: { color: '#ef4444' }, 
            data: props.charts.trend_data_expense 
        }
    ]
}));

// B. Pie/Donut Chart: Komposisi Beban
const expensePieOption = computed(() => ({
    tooltip: { 
        trigger: 'item', 
        formatter: (p) => `${p.name}<br/>${new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(p.value)} (${p.percent}%)`
    },
    legend: { bottom: 0, icon: 'circle', itemWidth: 10, itemHeight: 10, textStyle: { fontSize: 10 } },
    series: [{
        type: 'pie',
        radius: ['55%', '85%'],
        center: ['50%', '45%'],
        minAngle: 15,
        avoidLabelOverlap: false,
        itemStyle: { borderRadius: 8, borderColor: '#fff', borderWidth: 2 },
        label: { show: false },
        emphasis: { label: { show: true, fontSize: 13, fontWeight: 'bold' } },
        labelLine: { show: false },
        data: [
            { value: props.charts.expense_composition[0], name: 'Beban Ops', itemStyle: { color: '#f59e0b' } },
            { value: props.charts.expense_composition[1], name: 'Beli Barang (PO)', itemStyle: { color: '#3b82f6' } },
            { value: props.charts.expense_composition[2], name: 'Beli Aset', itemStyle: { color: '#8b5cf6' } },
            { value: props.charts.expense_composition[3], name: 'Cicilan Pinjaman', itemStyle: { color: '#ef4444' } },
            { value: props.charts.expense_composition[4], name: 'Prive/Modal', itemStyle: { color: '#14b8a6' } }
        ]
    }]
}));
// --------------------------------------------------------
// DUAL-AXIS: Gross & Net Margin Trend
// --------------------------------------------------------
const marginTrendOption = computed(() => {
    const revenue = props.charts.trend_data_income || [];
    const expense = props.charts.trend_data_expense || [];
    const cogs = props.charts.trend_data_cogs || [];
    
    const grossMarginData = revenue.map((rev, i) => {
        if (rev === 0) return 0;
        return (((rev - (cogs[i] || 0)) / rev) * 100).toFixed(1);
    });
    
    const netMarginData = revenue.map((rev, i) => {
        if (rev === 0) return 0;
        return (((rev - (expense[i] || 0)) / rev) * 100).toFixed(1);
    });

    return {
        tooltip: {
            trigger: 'axis',
            axisPointer: { type: 'cross' },
            formatter: (params) => {
                let html = `<div class="font-bold mb-1">${params[0]?.axisValue}</div>`;
                params.forEach(p => {
                    if (p.seriesType === 'bar') {
                        const val = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(p.value || 0);
                        html += `<div>${p.marker} ${p.seriesName}: <strong>${val}</strong></div>`;
                    } else {
                        html += `<div>${p.marker} ${p.seriesName}: <strong>${p.value}%</strong></div>`;
                    }
                });
                return html;
            }
        },
        legend: { data: ['Pendapatan', 'HPP (COGS)', 'Gross Margin %', 'Net Margin %'], top: 4, left: 'center' },
        grid: { left: '3%', right: '3%', bottom: '15%', top: '15%', containLabel: true },
        xAxis: { type: 'category', data: props.charts.months, axisPointer: { type: 'shadow' } },
        yAxis: [
            { type: 'value', name: 'Nominal', axisLabel: { formatter: formatShortAmount }, splitLine: { lineStyle: { type: 'dashed' } } },
            { type: 'value', name: 'Margin (%)', min: 0, max: 100, axisLabel: { formatter: '{value} %' }, splitLine: { show: false } }
        ],
        series: [
            { name: 'Pendapatan', type: 'bar', data: revenue, itemStyle: { color: '#3b82f6', borderRadius: [4, 4, 0, 0] } },
            { name: 'HPP (COGS)', type: 'bar', data: cogs, itemStyle: { color: '#f59e0b', borderRadius: [4, 4, 0, 0] } },
            { name: 'Gross Margin %', type: 'line', yAxisIndex: 1, data: grossMarginData, itemStyle: { color: '#10b981' }, smooth: true, lineStyle: { width: 3 } },
            { name: 'Net Margin %', type: 'line', yAxisIndex: 1, data: netMarginData, itemStyle: { color: '#8b5cf6' }, smooth: true, lineStyle: { width: 3, type: 'dashed' } }
        ]
    };
});

// --------------------------------------------------------
// RADAR: Financial Health
// --------------------------------------------------------
const healthRadarOption = computed(() => {
    return {
        tooltip: { trigger: 'item' },
        radar: {
            indicator: [
                { name: 'Liquidity', max: 100 },
                { name: 'Profitability', max: 100 },
                { name: 'Growth', max: 100 },
                { name: 'Efficiency', max: 100 },
                { name: 'Solvency', max: 100 }
            ],
            center: ['50%', '55%'],
            radius: '55%',
            splitArea: { areaStyle: { color: ['rgba(59,130,246, 0.1)', 'rgba(59,130,246, 0.05)', 'rgba(59,130,246, 0.02)', 'transparent', 'transparent'] } },
            axisLine: { lineStyle: { color: 'rgba(59,130,246, 0.2)' } },
            splitLine: { lineStyle: { color: 'rgba(59,130,246, 0.2)' } }
        },
        series: [{
            name: 'Kesehatan Finansial',
            type: 'radar',
            data: [
                {
                    value: props.charts.financial_health || [0, 0, 0, 0, 0],
                    name: 'Bulan Ini',
                    symbol: 'circle',
                    symbolSize: 6,
                    itemStyle: { color: '#3b82f6' },
                    areaStyle: { color: 'rgba(59, 130, 246, 0.4)' },
                    lineStyle: { color: '#3b82f6', width: 2 }
                }
            ]
        }]
    };
});

// --------------------------------------------------------
// BUBBLE/SCATTER: AR Aging Analysis
// --------------------------------------------------------
const arAgingOption = computed(() => {
    const data = (props.charts.ar_aging || []).map(client => {
        return [
            client.total_revenue,      // X: Kontribusi Belanja
            client.avg_aging_days,     // Y: Lama Tunggakan (Hari)
            client.outstanding_ar,     // Size: Nominal AR
            client.client_name,        // Name
        ];
    });

    return {
        tooltip: {
            formatter: function (params) {
                const p = params.value;
                const rev = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(p[0]);
                const ar = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(p[2]);
                return `<div class="font-bold mb-1">${p[3]}</div>
                        <div>Total Belanja: <strong>${rev}</strong></div>
                        <div>Rata-rata Menunggak: <strong>${p[1]} Hari</strong></div>
                        <div>Total Piutang (AR): <strong><span class="text-red-500">${ar}</span></strong></div>`;
            }
        },
        grid: { left: '12%', right: '12%', bottom: '15%', top: '15%', containLabel: true },
        xAxis: { 
            name: 'Kontribusi Belanja (Rp)', 
            nameLocation: 'middle', 
            nameGap: 30,
            type: 'value', 
            scale: true,
            splitLine: { lineStyle: { type: 'dashed' } },
            axisLabel: { formatter: formatShortAmount }
        },
        yAxis: { 
            name: 'Lama Menunggak (Hari)', 
            nameLocation: 'middle', 
            nameGap: 40,
            type: 'value', 
            scale: true,
            splitLine: { lineStyle: { type: 'dashed' } }
        },
        series: [{
            name: 'Klien',
            data: data,
            type: 'scatter',
            symbolSize: function (data) {
                // Skala bubble, max 45px. Minimal 10px supaya tetap kelihatan.
                const maxSize = 45;
                const minSize = 10;
                // Kita cari max AR untuk normalisasi.
                const maxAr = Math.max(...(props.charts.ar_aging || []).map(c => c.outstanding_ar), 1);
                return Math.max(minSize, Math.min((data[2] / maxAr) * maxSize, maxSize));
            },
            itemStyle: {
                color: function (params) {
                    // Merah jika menunggak > 30 hari
                    if (params.value[1] > 30) return 'rgba(239, 68, 68, 0.7)';
                    // Kuning jika > 14 hari
                    if (params.value[1] > 14) return 'rgba(245, 158, 11, 0.7)';
                    // Hijau jika lancar
                    return 'rgba(16, 185, 129, 0.7)';
                },
                borderColor: '#fff',
                borderWidth: 1,
            }
        }]
    };
});

// C. Line Chart: Pergerakan Pinjaman (Full-width)
const loanOption = computed(() => ({
    tooltip: { trigger: 'axis' },
    legend: { data: ['Pencairan Baru', 'Cicilan Dibayar'], top: 4, left: 'center' },
    grid: { left: '3%', right: '4%', bottom: '26%', top: '14%', containLabel: true },
    xAxis: { type: 'category', data: props.charts.months },
    yAxis: { 
        type: 'value', 
        axisLabel: { formatter: formatShortAmount },
        splitLine: { lineStyle: { type: 'dashed' } }
    },
    series: [
        { name: 'Pencairan Baru', type: 'line', smooth: true, lineStyle: { width: 2.5 }, data: props.charts.loan_data_in, itemStyle: { color: '#6366f1' }, symbolSize: 7 },
        { name: 'Cicilan Dibayar', type: 'line', smooth: true, lineStyle: { width: 2.5 }, data: props.charts.loan_data_out, itemStyle: { color: '#f43f5e' }, symbolSize: 7 }
    ]
}));

// D. Budget vs Actual Utilization (Bar Chart Horizontal)
const budgetUtilizationOption = computed(() => {
    const data = props.charts.budget_utilization || [];
    const limitedData = data.slice(0, 10).reverse(); // Ambil top 10 cost center
    
    return {
        tooltip: {
            trigger: 'axis',
            axisPointer: { type: 'shadow' },
            formatter: (params) => {
                let html = `<div class="font-bold mb-1">${params[0]?.axisValue}</div>`;
                params.forEach(p => {
                    if (p.seriesName === 'Utilisasi %') {
                        html += `<div>${p.marker} ${p.seriesName}: <strong>${p.value}%</strong></div>`;
                    } else {
                        const val = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(p.value || 0);
                        html += `<div>${p.marker} ${p.seriesName}: <strong>${val}</strong></div>`;
                    }
                });
                return html;
            }
        },
        legend: { data: ['Anggaran', 'Aktual', 'Utilisasi %'], top: 4, left: 'center' },
        grid: { left: '3%', right: '4%', bottom: '3%', top: '15%', containLabel: true },
        xAxis: [
            { type: 'value', name: 'Nominal', axisLabel: { formatter: formatShortAmount }, splitLine: { lineStyle: { type: 'dashed' } } },
            { type: 'value', name: '%', min: 0, max: 150, axisLabel: { formatter: '{value} %' }, splitLine: { show: false } }
        ],
        yAxis: { type: 'category', data: limitedData.map(item => item.cost_center_name), axisLabel: { width: 120, overflow: 'truncate' } },
        series: [
            { name: 'Anggaran', type: 'bar', data: limitedData.map(item => item.budget), itemStyle: { color: '#3b82f6', borderRadius: [0, 4, 4, 0] } },
            { name: 'Aktual', type: 'bar', data: limitedData.map(item => item.actual), itemStyle: { color: '#f59e0b', borderRadius: [0, 4, 4, 0] } },
            { name: 'Utilisasi %', type: 'line', xAxisIndex: 1, data: limitedData.map(item => item.percentage), itemStyle: { color: '#ef4444' }, smooth: true, symbolSize: 8, lineStyle: { width: 2, type: 'dashed' } }
        ]
    };
});

const handleExpensePieClick = (params) => {
    let categoryMap = {
        'Beban Ops': 'operational',
        'Beli Barang (PO)': 'purchase',
        'Beli Aset': 'asset',
        'Cicilan Pinjaman': 'loan',
        'Prive/Modal': 'equity'
    };
    let category = categoryMap[params.name];
    if (category) {
        router.visit(route('expenses.index', { filter_category: category }));
    }
};

const cashflowChartRef = ref(null);
const drilldown = ref({
    show: false,
    loading: false,
    data: [],
    title: 'Rincian Data'
});

const handleCashflowClick = async (params) => {
    // Determine type and month based on click
    const type = params.seriesName === 'Pemasukan' ? 'income' : 'expense';
    const monthName = params.name; // e.g. "Jun"
    
    // Convert monthName to month index (1-12)
    const monthIndex = props.charts.months.indexOf(monthName) + 1;
    if (monthIndex === 0) return; // Invalid month

    // Assume current year for now, or derive from global filters if we had them
    const year = new Date().getFullYear();

    drilldown.value.title = `Rincian ${params.seriesName} - ${monthName} ${year}`;
    drilldown.value.show = true;
    drilldown.value.loading = true;
    drilldown.value.data = [];

    try {
        const response = await axios.get(route('dashboard.api.drilldown'), {
            params: {
                type: type,
                month: monthIndex,
                year: year,
                filter_branch_id: new URLSearchParams(window.location.search).get('filter_branch_id') || ''
            }
        });
        drilldown.value.data = response.data.data || [];
    } catch (error) {
        console.error('Failed to fetch drilldown data', error);
    } finally {
        drilldown.value.loading = false;
    }
};
</script>

<template>
    <div class="space-y-6">

        <!-- ================================================================
             ROW 1: Highlight Cards (Saldo + Kliring)
        ================================================================ -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Saldo Kas & Bank Card -->
            <div class="bg-slate-50 dark:bg-gray-800/50 border border-slate-200 dark:border-gray-700/80 rounded-md p-5 flex items-center justify-between">
                <div class="text-left">
                    <p class="text-slate-500 dark:text-gray-400 text-[11px] font-bold uppercase tracking-widest mb-1.5 flex items-center gap-1.5">
                        <Wallet :size="13" class="text-slate-400" /> Saldo Kas & Bank Aktif
                    </p>
                    <h3 class="text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight leading-none font-mono">
                        {{ formatCurrency(stats.liquidity_balance) }}
                    </h3>
                </div>
                <div class="w-14 h-14 bg-white dark:bg-gray-800 rounded-md flex items-center justify-center shrink-0 border border-slate-200 dark:border-gray-700 shadow-sm">
                    <Landmark :size="26" class="text-slate-700 dark:text-gray-200" />
                </div>
            </div>

            <!-- Menunggu Kliring Card -->
            <div class="bg-amber-50/60 dark:bg-amber-950/10 border border-amber-200 dark:border-amber-900/30 rounded-md p-5 flex items-center justify-between">
                <div class="text-left">
                    <p class="text-amber-600 dark:text-amber-500 text-[11px] font-bold uppercase tracking-widest mb-1.5 flex items-center gap-1.5">
                        <ShieldAlert :size="13" /> Menunggu Kliring
                    </p>
                    <h3 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight leading-none font-mono">
                        {{ formatCurrency(pendingActions.pending_clearance_amount) }}
                    </h3>
                    <p class="text-[11px] text-amber-600 dark:text-amber-400 font-medium mt-1">
                        {{ pendingActions.pending_clearance_count }} transaksi tertahan
                    </p>
                </div>
                <Link :href="route('admin.payment-clearance.index')" 
                    class="shrink-0 bg-amber-100 dark:bg-amber-900/30 border border-amber-300 dark:border-amber-800/50 text-amber-800 dark:text-amber-400 hover:bg-amber-200 dark:hover:bg-amber-900/50 px-4 py-2.5 rounded-md text-xs font-bold transition-colors">
                    Tinjau →
                </Link>
            </div>
        </div>

        <!-- ================================================================
             ROW 2: Financial Stat Cards (4 utama)
        ================================================================ -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-2 gap-4">
            <StatCard 
                title="Total Pemasukan" 
                :value="stats.revenue" 
                :isCurrency="true" 
                :icon="TrendingUp" 
                color="blue" 
                :trendValue="`${stats.growth_revenue}%`" 
                :trendUp="stats.growth_revenue >= 0" 
            />
            <StatCard 
                title="Laba Bersih" 
                :value="stats.net_profit" 
                :isCurrency="true" 
                :icon="PiggyBank" 
                color="green" 
                :trendValue="`${stats.growth_profit}%`" 
                :trendUp="stats.growth_profit >= 0" 
            />
            <StatCard 
                title="Piutang Usaha (AR)" 
                :value="stats.receivables_global" 
                :isCurrency="true" 
                :icon="FileText" 
                color="blue" 
            />
            <StatCard 
                title="Hutang Dagang (AP)" 
                :value="stats.payables" 
                :isCurrency="true" 
                :icon="Banknote" 
                color="orange" 
            />
        </div>

        <!-- ================================================================
             ROW 3: Financial Stat Cards (4 sekunder)
        ================================================================ -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-2 gap-4">
            <StatCard 
                title="Nilai Aset Tetap" 
                :value="stats.assets" 
                :isCurrency="true" 
                :icon="Building2" 
                color="purple" 
            />
            <StatCard 
                title="Hutang Pinjaman" 
                :value="stats.loans" 
                :isCurrency="true" 
                :icon="CreditCard" 
                color="red" 
            />
            <StatCard 
                title="Retur & Koreksi Batal" 
                :value="stats.leakage_this_month" 
                :isCurrency="true" 
                :icon="RotateCcw" 
                color="orange" 
            />
            <StatCard 
                title="Proyeksi Kas (30 Hari)" 
                :value="forecast.net_forecast" 
                :isCurrency="true" 
                :icon="LineChart" 
                :color="forecast.net_forecast >= 0 ? 'blue' : 'red'" 
            />
        </div>

        <!-- ================================================================
             ROW 3.5: Margin Trend — FULL WIDTH dual-axis chart
        ================================================================ -->
        <ChartCard 
            title="Tren Margin (Gross vs Net Margin)" 
            subtitle="Persentase Laba Kotor dan Laba Bersih terhadap Pendapatan"
            :option="marginTrendOption" 
            height="380px"

            :showDataZoom="true"
        />

        <!-- ================================================================
             ROW 3.6: Enterprise Analytics — 2 Columns (Radar & Bubble)
        ================================================================ -->
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
            <ChartCard 
                title="Kesehatan Finansial (Financial Health)" 
                subtitle="Rasio vital perusahaan saat ini"
                :option="healthRadarOption" 
                height="400px"

            />
            
            <ChartCard 
                title="Analisis Debitur (AR Aging vs Revenue)" 
                subtitle="Top 15 Klien berdasarkan total piutang dan lama menunggak"
                :option="arAgingOption" 
                height="400px"

            />
        </div>

        <!-- ================================================================
             ROW 4: Arus Kas Operasional — FULL WIDTH line chart
        ================================================================ -->
        <ChartCard 
            ref="cashflowChartRef"
            title="Tren Arus Kas Operasional (12 Bulan)" 
            :option="cashflowOption"
            height="380px"
            :showDataZoom="true"
            @chart-click="handleCashflowClick"
        >
        </ChartCard>

        <!-- ================================================================
             ROW 5: Pergerakan Pinjaman — FULL WIDTH line chart
        ================================================================ -->
        <ChartCard 
            title="Pergerakan Pinjaman" 
            subtitle="Pencairan vs cicilan yang dibayarkan"
            :option="loanOption" 
            height="380px"

            :showDataZoom="true"
        />


        <!-- ================================================================
             ROW 7: Komposisi Beban — Donut DISANDINGKAN dengan info card
        ================================================================ -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <ChartCard title="Komposisi Pengeluaran" :option="expensePieOption" height="330px" @chart-click="handleExpensePieClick">
                <template #header-actions>
                    <span class="text-xs text-gray-500 bg-gray-100 dark:bg-gray-800 px-2 py-1 rounded">M-T-D</span>
                </template>
            </ChartCard>

            <!-- Ringkasan Pertumbuhan -->
            <div class="bg-white dark:bg-gray-900 rounded-md border border-gray-100 dark:border-gray-800 p-5 shadow-sm flex flex-col justify-between">
                <div>
                    <h3 class="font-bold text-gray-800 dark:text-gray-100 text-sm flex items-center gap-2 mb-4">
                        <span class="w-1.5 h-4 bg-primary-600 rounded-full"></span>
                        Indikator Kinerja & Rasio (KPI)
                    </h3>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center py-2.5 border-b border-gray-100 dark:border-gray-800" title="(Aset Lancar / Hutang Lancar) * 100">
                            <span class="text-xs text-slate-500 dark:text-gray-400">Current Ratio (Likuiditas)</span>
                            <span class="text-sm font-bold font-mono px-2.5 py-1 rounded-md"
                                :class="stats.current_ratio >= 150 
                                    ? 'bg-green-50 text-green-700 dark:bg-green-900/20 dark:text-green-400' 
                                    : (stats.current_ratio >= 100 ? 'bg-amber-50 text-amber-700 dark:bg-amber-900/20 dark:text-amber-400' : 'bg-red-50 text-red-700 dark:bg-red-900/20 dark:text-red-400')">
                                {{ stats.current_ratio }}%
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2.5 border-b border-gray-100 dark:border-gray-800" :title="`DIO: ${stats.dio} + DSO: ${stats.dso} - DPO: ${stats.dpo}`">
                            <span class="text-xs text-slate-500 dark:text-gray-400">Cash Conversion Cycle (CCC)</span>
                            <span class="text-sm font-bold font-mono px-2.5 py-1 rounded-md text-blue-700 bg-blue-50 dark:bg-blue-900/20 dark:text-blue-400 cursor-help">
                                {{ stats.ccc }} Hari
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2.5 border-b border-gray-100 dark:border-gray-800">
                            <span class="text-xs text-slate-500 dark:text-gray-400">Pertumbuhan Pendapatan (YoY)</span>
                            <span class="text-sm font-bold font-mono px-2.5 py-1 rounded-md"
                                :class="stats.growth_revenue >= 0 
                                    ? 'bg-green-50 text-green-700 dark:bg-green-900/20 dark:text-green-400' 
                                    : 'bg-red-50 text-red-700 dark:bg-red-900/20 dark:text-red-400'">
                                {{ stats.growth_revenue >= 0 ? '+' : '' }}{{ stats.growth_revenue }}%
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2.5 border-b border-gray-100 dark:border-gray-800">
                            <span class="text-xs text-slate-500 dark:text-gray-400">Pertumbuhan Laba Bersih (YoY)</span>
                            <span class="text-sm font-bold font-mono px-2.5 py-1 rounded-md"
                                :class="stats.growth_profit >= 0 
                                    ? 'bg-green-50 text-green-700 dark:bg-green-900/20 dark:text-green-400' 
                                    : 'bg-red-50 text-red-700 dark:bg-red-900/20 dark:text-red-400'">
                                {{ stats.growth_profit >= 0 ? '+' : '' }}{{ stats.growth_profit }}%
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2.5">
                            <span class="text-xs text-slate-500 dark:text-gray-400">Target Penjualan Bulan Ini</span>
                            <span class="text-sm font-bold font-mono px-2.5 py-1 rounded-md"
                                :class="forecast.target_percentage >= 80
                                    ? 'bg-green-50 text-green-700 dark:bg-green-900/20 dark:text-green-400'
                                    : forecast.target_percentage >= 50
                                    ? 'bg-amber-50 text-amber-700 dark:bg-amber-900/20 dark:text-amber-400'
                                    : 'bg-red-50 text-red-700 dark:bg-red-900/20 dark:text-red-400'">
                                {{ forecast.target_percentage }}%
                            </span>
                        </div>
                    </div>
                </div>
                <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-800">
                    <p class="text-[11px] text-slate-400 dark:text-gray-500">Dibanding tahun {{ stats.prevYear }}</p>
                </div>
            </div>
        </div>

        <!-- ================================================================
             ROW 8: Budget vs Actual Utilization
        ================================================================ -->
        <ChartCard 
            title="Utilisasi Anggaran per Cost Center (Budget vs Actual)" 
            subtitle="Top Cost Centers berdasarkan utilisasi"
            :option="budgetUtilizationOption" 
            height="400px"
        />

        <DrilldownModal 
            :show="drilldown.show"
            :title="drilldown.title"
            :loading="drilldown.loading"
            :data="drilldown.data"
            @close="drilldown.show = false"
        />
    </div>
</template>

