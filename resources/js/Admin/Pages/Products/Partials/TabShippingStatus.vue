<script setup>
import { computed } from 'vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import Badge from '@/Components/Badge.vue';
import { 
    Truck, 
    Box, 
    Scale, 
    Power, 
    Layers, 
    Info 
} from 'lucide-vue-next';

const props = defineProps({
    form: { type: Object, required: true }
});

const length = computed(() => Number(props.form.length_cm || 0));
const width = computed(() => Number(props.form.width_cm || 0));
const height = computed(() => Number(props.form.height_cm || 0));
const weightGram = computed(() => Number(props.form.weight_gram || 0));

const volumetricWeightKg = computed(() => {
    if (length.value <= 0 || width.value <= 0 || height.value <= 0) return 0;
    return (length.value * width.value * height.value) / 6000;
});

const actualWeightKg = computed(() => weightGram.value / 1000);
</script>

<template>
    <div class="space-y-6">
        
        <!-- CARD 1: BERAT & DIMENSI LOGISTIK -->
        <CardWrapper>
            <CardSection title="Spesifikasi Logistik & Ekspedisi" :icon="Truck">
                <div class="space-y-6">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        
                        <!-- Berat Produk -->
                        <div class="space-y-1.5">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Berat Produk (Gram)
                            </label>
                            <div class="relative flex items-center">
                                <input 
                                    type="number" 
                                    min="0"
                                    v-model.number="form.weight_gram" 
                                    placeholder="Contoh: 1500" 
                                    class="w-full pr-14 pl-3.5 py-2 border border-gray-250 dark:border-gray-800 rounded-md dark:bg-gray-900 text-gray-900 dark:text-white font-mono text-sm focus:ring-1 focus:ring-sky-500"
                                />
                                <span class="absolute right-3 text-xs font-bold text-gray-400 font-mono">gram</span>
                            </div>
                            <p class="text-xs text-gray-400">
                                Setara dengan <strong class="text-gray-700 dark:text-gray-300 font-mono">{{ actualWeightKg.toFixed(2) }} kg</strong> untuk tarif ongkir kurir.
                            </p>
                        </div>

                        <!-- Kalkulator Volumetrik Otomatis -->
                        <div class="p-3.5 bg-slate-50 dark:bg-slate-800/60 rounded-lg border border-slate-200 dark:border-slate-700/60 space-y-1">
                            <span class="text-xs font-bold uppercase tracking-wider text-gray-500 flex items-center gap-1">
                                <Scale :size="13" class="text-sky-500" /> Estimasi Berat Volumetrik
                            </span>
                            <p class="text-lg font-black font-mono text-sky-600 dark:text-sky-400">
                                {{ volumetricWeightKg.toFixed(2) }} kg
                            </p>
                            <p class="text-[11px] text-gray-400">
                                Rumus Standar Kurir: (P × L × T) / 6000
                            </p>
                        </div>

                    </div>

                    <!-- Dimensi Paket (P x L x T) -->
                    <div class="pt-4 border-t border-gray-150 dark:border-gray-800 space-y-3">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Dimensi Kemasan Barang (Sentimeter)
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            
                            <!-- Panjang -->
                            <div>
                                <label class="text-xs text-gray-500 mb-1 block">Panjang (cm)</label>
                                <div class="relative flex items-center">
                                    <input 
                                        type="number" 
                                        step="0.1" 
                                        min="0"
                                        v-model.number="form.length_cm" 
                                        placeholder="0.0" 
                                        class="w-full pr-10 pl-3 py-2 border border-gray-250 dark:border-gray-800 rounded-md dark:bg-gray-900 font-mono text-sm focus:ring-1 focus:ring-sky-500"
                                    />
                                    <span class="absolute right-2.5 text-xs text-gray-400">cm</span>
                                </div>
                            </div>

                            <!-- Lebar -->
                            <div>
                                <label class="text-xs text-gray-500 mb-1 block">Lebar (cm)</label>
                                <div class="relative flex items-center">
                                    <input 
                                        type="number" 
                                        step="0.1" 
                                        min="0"
                                        v-model.number="form.width_cm" 
                                        placeholder="0.0" 
                                        class="w-full pr-10 pl-3 py-2 border border-gray-250 dark:border-gray-800 rounded-md dark:bg-gray-900 font-mono text-sm focus:ring-1 focus:ring-sky-500"
                                    />
                                    <span class="absolute right-2.5 text-xs text-gray-400">cm</span>
                                </div>
                            </div>

                            <!-- Tinggi -->
                            <div>
                                <label class="text-xs text-gray-500 mb-1 block">Tinggi (cm)</label>
                                <div class="relative flex items-center">
                                    <input 
                                        type="number" 
                                        step="0.1" 
                                        min="0"
                                        v-model.number="form.height_cm" 
                                        placeholder="0.0" 
                                        class="w-full pr-10 pl-3 py-2 border border-gray-250 dark:border-gray-800 rounded-md dark:bg-gray-900 font-mono text-sm focus:ring-1 focus:ring-sky-500"
                                    />
                                    <span class="absolute right-2.5 text-xs text-gray-400">cm</span>
                                </div>
                            </div>

                        </div>
                    </div>

                </div>
            </CardSection>
        </CardWrapper>

        <!-- CARD 2: STATUS KEAKTIFAN MASTER PRODUK -->
        <CardWrapper>
            <CardSection title="Status Keaktifan Operasional" :icon="Power">
                <div class="p-4 bg-slate-50/80 dark:bg-slate-900/50 rounded-lg border border-slate-200 dark:border-slate-800 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Status Produk ERP</span>
                        <Badge v-if="form.is_active" variant="success">Produk Aktif</Badge>
                        <Badge v-else variant="danger">Non-Aktif</Badge>
                    </div>

                    <label class="flex items-center justify-between p-3 rounded-md border transition-all cursor-pointer select-none bg-white dark:bg-gray-900 border-gray-200 dark:border-gray-800">
                        <div class="flex items-center gap-2.5">
                            <input type="checkbox" v-model="form.is_active" class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 cursor-pointer" />
                            <span class="text-xs font-bold text-gray-900 dark:text-white">
                                Aktifkan Produk Dalam Transaksi
                            </span>
                        </div>
                    </label>

                    <p class="text-[11px] text-gray-400 leading-relaxed">
                        Produk yang dinonaktifkan tidak akan muncul pada pilihan pencarian Faktur Penjualan, Surat Jalan, atau Purchase Order baru.
                    </p>
                </div>
            </CardSection>
        </CardWrapper>

    </div>
</template>
