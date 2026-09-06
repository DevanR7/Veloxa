<script setup>
import { computed } from 'vue';
import { FileText, ShieldCheck, Receipt, CheckCircle2, XCircle, Check } from 'lucide-vue-next';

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
            { label: 'Draft', desc: 'Faktur Baru Dibuat', state: 'completed', icon: FileText },
            { label: 'Dibatalkan', desc: 'Faktur Dibatalkan (Void)', state: 'rejected', icon: XCircle }
        ];
    }

    // Step 1: Draft
    const step1State = props.status !== 'draft' ? 'completed' : 'active';

    // Step 2: Persetujuan / Approval
    let step2State = 'pending';
    if (props.status === 'pending_approval') {
        step2State = 'active';
    } else if (['unpaid', 'partially_paid', 'paid'].includes(props.status)) {
        step2State = 'completed';
    }

    // Step 3: Faktur Terbit / Tagihan Aktif
    let step3State = 'pending';
    if (['unpaid', 'partially_paid'].includes(props.status)) {
        step3State = 'active';
    } else if (props.status === 'paid') {
        step3State = 'completed';
    }

    // Step 4: Lunas
    const step4State = props.status === 'paid' ? 'completed' : 'pending';

    return [
        { label: 'Draft', desc: 'Faktur Baru Dibuat', state: step1State, icon: FileText },
        { label: 'Persetujuan', desc: 'Tinjauan & Approval', state: step2State, icon: ShieldCheck },
        { label: 'Tagihan Aktif', desc: 'Siap Ditagihkan', state: step3State, icon: Receipt },
        { label: 'Lunas', desc: 'Pembayaran Selesai', state: step4State, icon: CheckCircle2 }
    ];
});
</script>

<template>
    <div class="w-full bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-lg p-5 shadow-sm">
        <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-6 md:gap-0 select-none relative">
            <div 
                v-for="(step, idx) in steps" 
                :key="idx" 
                class="flex-1 min-w-0 flex flex-row md:flex-col items-center gap-4 md:gap-2.5 relative group"
            >
                <!-- Line Connector (Desktop) -->
                <div 
                    v-if="idx < steps.length - 1" 
                    class="hidden md:block absolute top-6 -translate-y-1/2 left-[calc(50%+32px)] w-[calc(100%-64px)] h-1 bg-gray-100 dark:bg-gray-800 rounded-full z-0 transition-colors duration-500 overflow-hidden"
                >
                    <div 
                        class="h-full rounded-full transition-all duration-500"
                        :class="[
                            step.state === 'completed'
                                ? 'w-full bg-gradient-to-r from-emerald-500 to-teal-500'
                                : step.state === 'active' && steps[idx+1].state === 'pending'
                                    ? 'w-1/2 bg-gradient-to-r from-blue-500 to-indigo-600'
                                    : 'w-0 bg-gray-200 dark:bg-gray-700'
                        ]"
                    ></div>
                </div>

                <!-- Step Circle -->
                <div 
                    class="w-12 h-12 rounded-full flex items-center justify-center shrink-0 border-2 z-10 transition-all duration-300 shadow-sm"
                    :class="[
                        step.state === 'completed' 
                            ? 'bg-gradient-to-br from-green-400 to-emerald-600 border-emerald-500 text-white shadow-emerald-100 dark:shadow-none' 
                            : step.state === 'active'
                                ? 'bg-gradient-to-br from-blue-500 to-indigo-600 border-indigo-500 text-white shadow-indigo-100 dark:shadow-none ring-4 ring-indigo-50 dark:ring-indigo-950/40 animate-pulse'
                                : step.state === 'rejected'
                                    ? 'bg-gradient-to-br from-red-500 to-rose-600 border-rose-500 text-white shadow-red-100 dark:shadow-none'
                                    : 'bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-400 dark:text-gray-500'
                    ]"
                >
                    <!-- Show Checkmark if Completed -->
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
                                    : step.state === 'rejected'
                                        ? 'text-red-600 dark:text-red-400'
                                        : 'text-gray-500 dark:text-gray-400'
                        ]"
                    >
                        {{ step.label }}
                    </span>
                    <span class="text-xs text-gray-400 dark:text-gray-500 mt-0.5 max-w-[150px] leading-tight">{{ step.desc }}</span>
                </div>
            </div>
        </div>
    </div>
</template>

