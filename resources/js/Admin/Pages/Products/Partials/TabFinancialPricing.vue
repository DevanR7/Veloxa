<script setup>
import { computed } from 'vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import { 
    Coins, 
    TrendingUp, 
    Calculator, 
    CheckCircle2, 
    AlertTriangle, 
    XCircle,
    Layers
} from 'lucide-vue-next';

const props = defineProps({
    form: { type: Object, required: true },
    isEdit: { type: Boolean, default: false }
});

const purchasePrice = computed(() => Number(props.form.purchase_price || 0));
const sellingPrice = computed(() => Number(props.form.selling_price || 0));

const marginPerUnit = computed(() => sellingPrice.value - purchasePrice.value);
const marginPercentage = computed(() => {
    if (sellingPrice.value <= 0) return 0;
    return (marginPerUnit.value / sellingPrice.value) * 100;
});
const markupPercentage = computed(() => {
    if (purchasePrice.value <= 0) return 100;
    return (marginPerUnit.value / purchasePrice.value) * 100;
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { 
    style: 'currency', 
    currency: 'IDR', 
    minimumFractionDigits: 0 
}).format(val || 0);

const marginStatus = computed(() => {
    if (sellingPrice.value === 0 && purchasePrice.value === 0) return 'neutral';
    if (marginPerUnit.value < 0) return 'loss';
    if (marginPercentage.value < 10) return 'thin';
    return 'healthy';
});
</script>

<template>
    <div class="space-y-6">
        
        <!-- CARD INPUT HARGA -->
        <CardWrapper>
            <CardSection title="Penetapan Harga & HPP Pokok" :icon="Coins">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    
                    <!-- Harga Beli / HPP -->
                    <div class="space-y-2">
                        <CurrencyInput 
                            label="Harga Beli Pokok (HPP / Biaya Masuk)" 
                            v-model="form.purchase_price" 
                            :errorMessage="form.errors.purchase_price" 
                        />
                        <p class="text-xs text-gray-400">
                            Dasar estimasi biaya modal untuk perhitungan rata-rata biaya persediaan (*Average Cost*).
                        </p>
                    </div>

                    <!-- Harga Jual Standar -->
                    <div class="space-y-2">
                        <CurrencyInput 
                            label="Harga Jual Standar Katalog" 
                            v-model="form.selling_price" 
                            :errorMessage="form.errors.selling_price" 
                        />
                        <p class="text-xs text-gray-400">
                            Harga dasar yang otomatis terisi ketika barang dimasukkan ke Faktur Penjualan (Invoice) atau Kasir.
                        </p>
                    </div>

                </div>
            </CardSection>
        </CardWrapper>

        <!-- CARD REAL-TIME MARGIN & PROFITABILITY ANALYZER -->
        <CardWrapper>
            <CardSection title="Analisis Margin Keuntungan & Markup (Real-time)" :icon="Calculator">
                <div class="space-y-5">
                    
                    <!-- Status Banner Kesehatan Margin -->
                    <div 
                        v-if="marginStatus === 'loss'" 
                        class="p-4 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 flex items-center gap-3 text-rose-800 dark:text-rose-300"
                    >
                        <XCircle :size="20" class="shrink-0 text-rose-600" />
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider">Peringatan: Harga Jual Di Bawah Modal (Potensi Rugi)</p>
                            <p class="text-xs">Harga jual saat ini lebih rendah daripada harga beli pokok sebesar <strong>{{ formatCurrency(Math.abs(marginPerUnit)) }}</strong> per unit.</p>
                        </div>
                    </div>

                    <div 
                        v-else-if="marginStatus === 'thin'" 
                        class="p-4 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 flex items-center gap-3 text-amber-800 dark:text-amber-300"
                    >
                        <AlertTriangle :size="20" class="shrink-0 text-amber-600" />
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider">Perhatian: Margin Keuntungan Sangat Tipis (&lt; 10%)</p>
                            <p class="text-xs">Gross profit margin berada di angka <strong>{{ marginPercentage.toFixed(1) }}%</strong>. Pastikan sudah menutup biaya operasional logistik.</p>
                        </div>
                    </div>

                    <div 
                        v-else-if="marginStatus === 'healthy'" 
                        class="p-4 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 flex items-center gap-3 text-emerald-800 dark:text-emerald-300"
                    >
                        <CheckCircle2 :size="20" class="shrink-0 text-emerald-600" />
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider">Margin Sehat & Menguntungkan</p>
                            <p class="text-xs">Penetapan harga menghasilkan keuntungan kotor sebesar <strong>{{ formatCurrency(marginPerUnit) }}</strong> ({{ marginPercentage.toFixed(1) }}%) per unit.</p>
                        </div>
                    </div>

                    <!-- 3 KPI Kartu Analisis -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        
                        <!-- Margin Nominal Per Unit -->
                        <div class="p-4 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/60 space-y-1">
                            <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Margin / Unit</span>
                            <p class="text-xl font-black font-mono" :class="marginPerUnit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'">
                                {{ formatCurrency(marginPerUnit) }}
                            </p>
                            <span class="text-[11px] text-gray-400">Keuntungan per 1 unit barang</span>
                        </div>

                        <!-- Gross Margin % -->
                        <div class="p-4 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/60 space-y-1">
                            <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Gross Margin (%)</span>
                            <p class="text-xl font-black font-mono text-sky-600 dark:text-sky-400">
                                {{ marginPercentage.toFixed(1) }}%
                            </p>
                            <span class="text-[11px] text-gray-400">Rasio laba kotor terhadap omzet</span>
                        </div>

                        <!-- Markup % -->
                        <div class="p-4 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/60 space-y-1">
                            <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Markup Pokok (%)</span>
                            <p class="text-xl font-black font-mono text-indigo-600 dark:text-indigo-400">
                                {{ markupPercentage.toFixed(1) }}%
                            </p>
                            <span class="text-[11px] text-gray-400">Kenaikan harga di atas modal HPP</span>
                        </div>

                    </div>

                    <!-- Simulasi Keuntungan Berdasarkan Volume Penjualan -->
                    <div class="p-4 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-gray-900 space-y-3">
                        <div class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-gray-500">
                            <TrendingUp :size="14" class="text-sky-500" />
                            <span>Proyeksi Laba Kotor Penjualan</span>
                        </div>
                        <div class="grid grid-cols-3 gap-3 text-center text-xs font-mono">
                            <div class="p-2.5 rounded bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800">
                                <span class="text-gray-400 block text-[10px]">10 Unit</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ formatCurrency(marginPerUnit * 10) }}</span>
                            </div>
                            <div class="p-2.5 rounded bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800">
                                <span class="text-gray-400 block text-[10px]">50 Unit</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ formatCurrency(marginPerUnit * 50) }}</span>
                            </div>
                            <div class="p-2.5 rounded bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800">
                                <span class="text-gray-400 block text-[10px]">100 Unit</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ formatCurrency(marginPerUnit * 100) }}</span>
                            </div>
                        </div>
                    </div>

                </div>
            </CardSection>
        </CardWrapper>

    </div>
</template>
