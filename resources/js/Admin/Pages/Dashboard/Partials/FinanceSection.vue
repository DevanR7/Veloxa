<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import StatCard from '@/Components/Dashboard/StatCard.vue';
import ChartCard from '@/Components/Dashboard/ChartCard.vue';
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
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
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
        radius: ['38%', '68%'],
        center: ['50%', '45%'],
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

// D. Bar Chart: AR Aging (Piutang) — disandingkan dengan AP
const arAgingOption = computed(() => ({
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    grid: { left: '3%', right: '4%', bottom: '16%', top: '8%', containLabel: true },
    xAxis: { type: 'category', data: ['< 30 Hari', '30 - 60 Hari', '> 60 Hari'] },
    yAxis: { 
        type: 'value', 
        axisLabel: { formatter: formatShortAmount },
        splitLine: { lineStyle: { type: 'dashed' } }
    },
    series: [{ 
        name: 'Nilai Piutang', type: 'bar', barWidth: '45%', 
        data: props.charts.ar_aging, 
        itemStyle: { color: '#0ea5e9', borderRadius: [4, 4, 0, 0] } 
    }]
}));

// E. Bar Chart: AP Aging (Hutang) — disandingkan dengan AR
const apAgingOption = computed(() => ({
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    grid: { left: '3%', right: '4%', bottom: '16%', top: '8%', containLabel: true },
    xAxis: { type: 'category', data: ['< 30 Hari', '30 - 60 Hari', '> 60 Hari'] },
    yAxis: { 
        type: 'value', 
        axisLabel: { formatter: formatShortAmount },
        splitLine: { lineStyle: { type: 'dashed' } }
    },
    series: [{ 
        name: 'Nilai Hutang', type: 'bar', barWidth: '45%', 
        data: props.charts.ap_aging, 
        itemStyle: { color: '#f97316', borderRadius: [4, 4, 0, 0] } 
    }]
}));
</script>

<template>
    <div class="space-y-6">

        <!-- ================================================================
             ROW 1: Highlight Cards (Saldo + Kliring)
        ================================================================ -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Saldo Kas & Bank Card -->
            <div class="bg-slate-50 dark:bg-zinc-800/50 border border-slate-200 dark:border-zinc-700/80 rounded-2xl p-5 flex items-center justify-between">
                <div class="text-left">
                    <p class="text-slate-500 dark:text-zinc-400 text-[11px] font-bold uppercase tracking-widest mb-1.5 flex items-center gap-1.5">
                        <Wallet :size="13" class="text-slate-400" /> Saldo Kas & Bank Aktif
                    </p>
                    <h3 class="text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight leading-none">
                        {{ formatCurrency(stats.liquidity_balance) }}
                    </h3>
                </div>
                <div class="w-14 h-14 bg-white dark:bg-zinc-800 rounded-xl flex items-center justify-center shrink-0 border border-slate-200 dark:border-zinc-700 shadow-sm">
                    <Landmark :size="26" class="text-slate-700 dark:text-zinc-200" />
                </div>
            </div>

            <!-- Menunggu Kliring Card -->
            <div class="bg-amber-50/60 dark:bg-amber-950/10 border border-amber-200 dark:border-amber-900/30 rounded-2xl p-5 flex items-center justify-between">
                <div class="text-left">
                    <p class="text-amber-600 dark:text-amber-500 text-[11px] font-bold uppercase tracking-widest mb-1.5 flex items-center gap-1.5">
                        <ShieldAlert :size="13" /> Menunggu Kliring
                    </p>
                    <h3 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight leading-none">
                        {{ formatCurrency(pendingActions.pending_clearance_amount) }}
                    </h3>
                    <p class="text-[11px] text-amber-600 dark:text-amber-400 font-medium mt-1">
                        {{ pendingActions.pending_clearance_count }} transaksi tertahan
                    </p>
                </div>
                <Link :href="route('admin.payment-clearance.index')" 
                    class="shrink-0 bg-amber-100 dark:bg-amber-900/30 border border-amber-300 dark:border-amber-800/50 text-amber-800 dark:text-amber-400 hover:bg-amber-200 dark:hover:bg-amber-900/50 px-4 py-2.5 rounded-xl text-xs font-bold transition-colors">
                    Tinjau →
                </Link>
            </div>
        </div>

        <!-- ================================================================
             ROW 2: Financial Stat Cards (4 utama)
        ================================================================ -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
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
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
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
             ROW 4: Arus Kas Operasional — FULL WIDTH line chart
        ================================================================ -->
        <ChartCard 
            title="Arus Kas Operasional" 
            subtitle="Tren pemasukan & pengeluaran sepanjang tahun"
            :option="cashflowOption" 
            height="400px" 
            :showToolbox="true"
            :showDataZoom="true"
        />

        <!-- ================================================================
             ROW 5: Pergerakan Pinjaman — FULL WIDTH line chart
        ================================================================ -->
        <ChartCard 
            title="Pergerakan Pinjaman" 
            subtitle="Pencairan vs cicilan yang dibayarkan"
            :option="loanOption" 
            height="380px"
            :showToolbox="true"
            :showDataZoom="true"
        />

        <!-- ================================================================
             ROW 6: Aging Schedule — AR & AP DISANDINGKAN (pie-sized)
        ================================================================ -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <ChartCard 
                title="Umur Piutang (AR Aging)" 
                subtitle="Distribusi piutang berdasarkan jatuh tempo"
                :option="arAgingOption" 
                height="320px"
                :showToolbox="true"
            />
            <ChartCard 
                title="Umur Hutang (AP Aging)" 
                subtitle="Distribusi hutang dagang berdasarkan jatuh tempo"
                :option="apAgingOption" 
                height="320px"
                :showToolbox="true"
            />
        </div>

        <!-- ================================================================
             ROW 7: Komposisi Beban — Donut DISANDINGKAN dengan info card
        ================================================================ -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <ChartCard 
                title="Komposisi Beban" 
                subtitle="Breakdown pengeluaran berdasarkan kategori"
                :option="expensePieOption" 
                height="300px"
                :showToolbox="true"
            />

            <!-- Ringkasan Pertumbuhan -->
            <div class="bg-white dark:bg-zinc-900 rounded-2xl border border-gray-100 dark:border-zinc-800 p-5 shadow-sm flex flex-col justify-between">
                <div>
                    <h3 class="font-bold text-gray-800 dark:text-gray-100 text-sm flex items-center gap-2 mb-4">
                        <span class="w-1.5 h-4 bg-primary-600 rounded-full"></span>
                        Ringkasan Pertumbuhan YoY
                    </h3>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center py-2.5 border-b border-gray-100 dark:border-zinc-800">
                            <span class="text-xs text-slate-500 dark:text-zinc-400">Pertumbuhan Pendapatan</span>
                            <span class="text-sm font-bold px-2.5 py-1 rounded-lg"
                                :class="stats.growth_revenue >= 0 
                                    ? 'bg-green-50 text-green-700 dark:bg-green-900/20 dark:text-green-400' 
                                    : 'bg-red-50 text-red-700 dark:bg-red-900/20 dark:text-red-400'">
                                {{ stats.growth_revenue >= 0 ? '+' : '' }}{{ stats.growth_revenue }}%
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2.5 border-b border-gray-100 dark:border-zinc-800">
                            <span class="text-xs text-slate-500 dark:text-zinc-400">Pertumbuhan Laba Bersih</span>
                            <span class="text-sm font-bold px-2.5 py-1 rounded-lg"
                                :class="stats.growth_profit >= 0 
                                    ? 'bg-green-50 text-green-700 dark:bg-green-900/20 dark:text-green-400' 
                                    : 'bg-red-50 text-red-700 dark:bg-red-900/20 dark:text-red-400'">
                                {{ stats.growth_profit >= 0 ? '+' : '' }}{{ stats.growth_profit }}%
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2.5 border-b border-gray-100 dark:border-zinc-800">
                            <span class="text-xs text-slate-500 dark:text-zinc-400">Rasio Pelunasan Invoice</span>
                            <span class="text-sm font-bold text-blue-700 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20 px-2.5 py-1 rounded-lg">
                                {{ stats.success_rate }}%
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2.5">
                            <span class="text-xs text-slate-500 dark:text-zinc-400">Target Penjualan Bulan Ini</span>
                            <span class="text-sm font-bold px-2.5 py-1 rounded-lg"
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
                <div class="mt-4 pt-4 border-t border-gray-100 dark:border-zinc-800">
                    <p class="text-[11px] text-slate-400 dark:text-zinc-500">Dibanding tahun {{ stats.prev_year_label }}</p>
                </div>
            </div>
        </div>

    </div>
</template>
