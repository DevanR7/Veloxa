<script setup>
import { computed } from 'vue';
import { FileText, Clock, Truck, CheckCircle2, XCircle, Check } from 'lucide-vue-next';

const props = defineProps({
    status: {
        type: String,
        required: true,
        default: 'draft'
    }
});

const isCancelled = computed(() => props.status === 'cancelled');

const steps = computed(() => {
    if (isCancelled.value) {
        return [
            { label: 'Drafting', desc: 'Pembuatan Dokumen', state: 'completed', icon: FileText },
            { label: 'Batal', desc: 'Pengiriman Dibatalkan', state: 'cancelled', icon: XCircle }
        ];
    }

    // Step 1: Draft
    const step1State = props.status !== 'draft' ? 'completed' : 'active';
    
    // Step 2: Pengajuan (Menunggu Persetujuan)
    let step2State = 'pending';
    if (['pending_approval', 'pending'].includes(props.status)) {
        step2State = 'active';
    } else if (['shipped', 'delivered'].includes(props.status)) {
        step2State = 'completed';
    }

    // Step 3: Posted / Shipped (Barang Dikirim / Dalam Perjalanan)
    let step3State = 'pending';
    if (props.status === 'shipped') {
        step3State = 'active';
    } else if (props.status === 'delivered') {
        step3State = 'completed';
    }

    // Step 4: Delivered (Terkirim / Selesai)
    const step4State = props.status === 'delivered' ? 'completed' : 'pending';

    return [
        { label: 'Drafting', desc: 'Pembuatan Dokumen', state: step1State, icon: FileText },
        { label: 'Pengajuan', desc: 'Menunggu Persetujuan', state: step2State, icon: Clock },
        { label: 'Posting & Dikirim', desc: 'Dalam Perjalanan (Shipped)', state: step3State, icon: Truck },
        { label: 'Selesai', desc: 'Diterima Klien (Delivered)', state: step4State, icon: CheckCircle2 }
    ];
});
</script>

<template>
    <div class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-xs mb-6">
        <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-6 md:gap-0 select-none relative">
            <div 
                v-for="(step, idx) in steps" 
                :key="idx" 
                class="flex-1 min-w-0 flex flex-row md:flex-col items-center gap-4 md:gap-2.5 relative group"
            >
                <!-- Line Connector (Desktop) -->
                <div 
                    v-if="idx < steps.length - 1" 
                    class="hidden md:block absolute top-6 -translate-y-1/2 left-[calc(50%+32px)] w-[calc(100%-64px)] h-1 bg-slate-100 dark:bg-slate-800 rounded-full z-0 transition-colors duration-500 overflow-hidden"
                >
                    <div 
                        class="h-full rounded-full transition-all duration-500"
                        :class="[
                            step.state === 'completed'
                                ? 'w-full bg-gradient-to-r from-emerald-500 to-teal-500'
                                : step.state === 'active' && steps[idx+1].state === 'pending'
                                    ? 'w-1/2 bg-gradient-to-r from-sky-500 to-indigo-600'
                                    : 'w-0 bg-slate-200 dark:bg-slate-700'
                        ]"
                    ></div>
                </div>

                <!-- Step Circle -->
                <div 
                    class="w-12 h-12 rounded-full flex items-center justify-center shrink-0 border-2 z-10 transition-all duration-300 shadow-xs"
                    :class="[
                        step.state === 'completed' 
                            ? 'bg-gradient-to-br from-emerald-500 to-teal-600 border-emerald-500 text-white shadow-emerald-100 dark:shadow-none' 
                            : step.state === 'active'
                                ? 'bg-gradient-to-br from-sky-500 to-indigo-600 border-indigo-500 text-white shadow-indigo-100 dark:shadow-none ring-4 ring-sky-50 dark:ring-sky-950/40 animate-pulse'
                                : step.state === 'cancelled'
                                    ? 'bg-gradient-to-br from-rose-500 to-red-600 border-rose-500 text-white'
                                    : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-400 dark:text-slate-500'
                    ]"
                >
                    <!-- Show Checkmark if Completed -->
                    <Check v-if="step.state === 'completed'" :size="20" class="stroke-[3px]" />
                    <component v-else :is="step.icon" :size="20" class="stroke-[2px]" />
                </div>

                <!-- Text Labels -->
                <div class="flex flex-col text-left md:text-center">
                    <span 
                        class="font-bold text-xs transition-colors duration-300"
                        :class="[
                            step.state === 'completed' 
                                ? 'text-emerald-600 dark:text-emerald-400' 
                                : step.state === 'active'
                                    ? 'text-sky-600 dark:text-sky-400'
                                    : step.state === 'cancelled'
                                        ? 'text-rose-600 dark:text-rose-400'
                                        : 'text-slate-500 dark:text-slate-400'
                        ]"
                    >
                        {{ step.label }}
                    </span>
                    <span class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5 max-w-[150px] leading-tight">{{ step.desc }}</span>
                </div>
            </div>
        </div>
    </div>
</template>
