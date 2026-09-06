<script setup>
import { computed } from 'vue';
import { FileEdit, Clock, CheckCircle2, XCircle, Check } from 'lucide-vue-next';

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
            { label: 'Draf Fisik', desc: 'Pembuatan Dokumen', state: 'completed', icon: FileEdit },
            { label: 'Dibatalkan', desc: 'Dokumen Void (Batal)', state: 'cancelled', icon: XCircle }
        ];
    }

    // Step 1: Draft (Hitung Fisik Lapangan)
    const step1State = props.status !== 'draft' ? 'completed' : 'active';
    
    // Step 2: Pengajuan (Menunggu Approval)
    let step2State = 'pending';
    let step2Label = 'Verifikasi';
    let step2Desc = 'Menunggu Approval';
    let step2Icon = Clock;

    if (props.status === 'pending_approval') {
        step2State = 'active';
        step2Label = 'Menunggu Approval';
        step2Desc = 'Verifikasi Manajer';
        step2Icon = Clock;
    } else if (props.status === 'completed') {
        step2State = 'completed';
        step2Label = 'Disetujui';
        step2Desc = 'Telah Diverifikasi';
        step2Icon = CheckCircle2;
    }

    // Step 3: Selesai & Diposting
    let step3State = 'pending';
    let step3Label = 'Posting Selesai';
    let step3Desc = 'Stok & Jurnal Diperbarui';
    let step3Icon = CheckCircle2;

    if (props.status === 'completed') {
        step3State = 'completed';
    }

    return [
        { label: 'Draf Fisik', desc: 'Hitung Lapangan & Freeze', state: step1State, icon: FileEdit },
        { label: step2Label, desc: step2Desc, state: step2State, icon: step2Icon },
        { label: step3Label, desc: step3Desc, state: step3State, icon: step3Icon }
    ];
});
</script>

<template>
    <div class="w-full bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-5 shadow-xs">
        <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-6 md:gap-0 select-none relative">
            <div 
                v-for="(step, idx) in steps" 
                :key="idx" 
                class="flex-1 min-w-0 flex flex-row md:flex-col items-center gap-4 md:gap-2.5 relative group"
            >
                <!-- Line Connector (Desktop) -->
                <div 
                    v-if="idx < steps.length - 1" 
                    class="hidden md:block absolute top-6 -translate-y-1/2 left-[calc(50%+28px)] w-[calc(100%-56px)] h-1 bg-gray-100 dark:bg-gray-800 rounded-full z-0 transition-colors duration-500 overflow-hidden"
                >
                    <div 
                        class="h-full rounded-full transition-all duration-500"
                        :class="[
                            step.state === 'completed'
                                ? 'w-full bg-gradient-to-r from-emerald-500 to-teal-500'
                                : step.state === 'active' && steps[idx+1].state === 'pending'
                                    ? 'w-1/2 bg-gradient-to-r from-sky-500 to-indigo-600'
                                    : 'w-0 bg-gray-200 dark:bg-gray-700'
                        ]"
                    ></div>
                </div>

                <!-- Step Circle -->
                <div 
                    class="w-12 h-12 rounded-full flex items-center justify-center shrink-0 border-2 z-10 transition-all duration-300 shadow-sm"
                    :class="[
                        step.state === 'completed' 
                            ? 'bg-gradient-to-br from-emerald-500 to-teal-600 border-emerald-500 text-white shadow-emerald-100 dark:shadow-none' 
                            : step.state === 'active'
                                ? 'bg-gradient-to-br from-sky-500 to-indigo-600 border-indigo-500 text-white shadow-indigo-100 dark:shadow-none ring-4 ring-indigo-50 dark:ring-indigo-950/40 animate-pulse'
                                : step.state === 'cancelled'
                                    ? 'bg-gradient-to-br from-red-500 to-rose-600 border-rose-500 text-white'
                                    : 'bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-400 dark:text-gray-500'
                    ]"
                >
                    <Check v-if="step.state === 'completed'" :size="20" class="stroke-[3px]" />
                    <component v-else :is="step.icon" :size="20" class="stroke-[2px]" />
                </div>

                <!-- Text Labels -->
                <div class="flex flex-col text-left md:text-center">
                    <span 
                        class="font-bold text-sm transition-colors duration-300"
                        :class="[
                            step.state === 'completed' 
                                ? 'text-emerald-600 dark:text-emerald-400' 
                                : step.state === 'active'
                                    ? 'text-indigo-600 dark:text-indigo-400'
                                    : step.state === 'cancelled'
                                        ? 'text-red-600 dark:text-red-400'
                                        : 'text-gray-500 dark:text-gray-400'
                        ]"
                    >
                        {{ step.label }}
                    </span>
                    <span class="text-xs text-gray-400 dark:text-gray-500 mt-0.5 max-w-[160px] leading-tight">{{ step.desc }}</span>
                </div>
            </div>
        </div>
    </div>
</template>
