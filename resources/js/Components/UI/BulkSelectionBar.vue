<script setup>
import { CheckSquare, AlertCircle } from 'lucide-vue-next';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false
    },
    itemCount: {
        type: Number,
        default: 0
    },
    itemLabel: {
        type: String,
        default: 'Item Terpilih'
    },
    totalAmount: {
        type: Number,
        default: 0
    },
    errorMsg: {
        type: String,
        default: null
    },
    submitLabel: {
        type: String,
        default: 'Bayar Sekaligus'
    },
    submitIcon: {
        type: [Object, Function, String],
        default: null
    },
    canSubmit: {
        type: Boolean,
        default: true
    }
});

const emit = defineEmits(['submit', 'clear']);

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { 
        style: 'currency', 
        currency: 'IDR', 
        minimumFractionDigits: 0 
    }).format(val || 0);
};
</script>

<template>
    <transition 
        enter-active-class="transition ease-out duration-300 transform" 
        enter-from-class="translate-y-full opacity-0" 
        enter-to-class="translate-y-0 opacity-100" 
        leave-active-class="transition ease-in duration-200 transform" 
        leave-from-class="translate-y-0 opacity-100" 
        leave-to-class="translate-y-full opacity-0"
    >
        <div v-if="show" class="fixed bottom-0 left-0 lg:left-64 right-0 z-50 p-4 md:p-6 pointer-events-none">
            <div 
                class="max-w-4xl mx-auto bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xl p-4 md:p-5 flex flex-col md:flex-row items-center justify-between gap-4 pointer-events-auto rounded-lg relative overflow-hidden transition-all duration-300 border-l-4"
                :class="errorMsg ? 'border-l-rose-500 dark:border-l-rose-500' : 'border-l-slate-900 dark:border-l-slate-400'"
            >
                <!-- Left Section: Status & Details -->
                <div class="flex items-center gap-4 relative z-10 w-full md:w-auto">
                    <!-- Icon Container -->
                    <div 
                        class="w-12 h-12 rounded-lg flex items-center justify-center shrink-0 border transition-colors duration-300"
                        :class="errorMsg 
                            ? 'bg-rose-50 dark:bg-rose-950/20 text-rose-500 dark:text-rose-400 border-rose-200 dark:border-rose-900/30' 
                            : 'bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700'"
                    >
                        <AlertCircle v-if="errorMsg" :size="24" />
                        <CheckSquare v-else :size="24" />
                    </div>

                    <!-- Label & Value -->
                    <div class="text-left">
                        <p class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-0.5">
                            {{ itemCount }} {{ itemLabel }}
                        </p>
                        <p v-if="errorMsg" class="text-sm font-semibold text-rose-600 dark:text-rose-400 leading-tight">
                            {{ errorMsg }}
                        </p>
                        <p v-else class="text-xl font-extrabold font-mono text-slate-900 dark:text-white tracking-tight">
                            {{ formatCurrency(totalAmount) }}
                        </p>
                    </div>
                </div>

                <!-- Right Section: Actions -->
                <div class="flex items-center gap-3 w-full md:w-auto relative z-10 justify-end">
                    <button 
                        @click="emit('clear')" 
                        type="button"
                        class="text-xs font-bold text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white uppercase px-4 py-2.5 transition-colors rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800"
                    >
                        Batal
                    </button>
                    
                    <slot name="actions"></slot>
                    
                    <PrimaryButton 
                        @click="emit('submit')" 
                        :disabled="!canSubmit"
                        :label="submitLabel"
                        :icon="submitIcon"
                        class="flex-1 md:flex-none py-2.5 px-5 text-sm"
                    />
                </div>
            </div>
        </div>
    </transition>
</template>

