<script setup>
import { Link } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import { Save, X, Cloud } from 'lucide-vue-next';

const props = defineProps({
    isProcessing: {
        type: Boolean,
        default: false
    },
    saveLabel: {
        type: String,
        default: 'Simpan Data'
    },
    cancelLabel: {
        type: String,
        default: 'Batal'
    },
    cancelHref: {
        type: String,
        default: null
    },
    cancelType: {
        type: String,
        default: 'link' // 'link' or 'button'
    },
    // Draft integration props
    lastSaved: {
        type: String,
        default: ''
    },
    hasDraftLoaded: {
        type: Boolean,
        default: false
    }
});

defineEmits(['cancel', 'clearDraft']);
</script>

<template>
    <div class="sticky bottom-4 z-40 bg-white/95 dark:bg-gray-900/95 backdrop-blur-sm border border-gray-250 dark:border-gray-800 p-4 mt-6 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-[0_4px_20px_-4px_rgba(0,0,0,0.1)] dark:shadow-[0_4px_20px_-4px_rgba(0,0,0,0.3)]">
        
        <!-- Left Side: Draft Indicator & Actions -->
        <div class="flex items-center gap-2 text-xs">
            <template v-if="hasDraftLoaded">
                <span class="inline-flex items-center gap-1.5 bg-amber-50 dark:bg-amber-950/20 text-amber-700 dark:text-amber-400 px-2.5 py-1 rounded-md border border-amber-200/50 dark:border-amber-900/30">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                    Draft dipulihkan ({{ lastSaved }})
                </span>
                <button 
                    type="button" 
                    @click="$emit('clearDraft')" 
                    class="text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300 font-semibold underline ml-1 cursor-pointer transition-colors"
                >
                    Buang Draft
                </button>
            </template>
            <template v-else-if="lastSaved">
                <span class="inline-flex items-center gap-1.5 text-gray-400 dark:text-gray-500 font-medium">
                    <Cloud class="w-3.5 h-3.5" />
                    Draft disimpan {{ lastSaved }}
                </span>
            </template>
        </div>

        <!-- Right Side: Action Buttons -->
        <div class="flex flex-col-reverse sm:flex-row items-center gap-3 w-full sm:w-auto justify-end">
            <slot name="prefix"></slot>

            <!-- Cancel Link -->
            <Link 
                v-if="cancelType === 'link' && cancelHref" 
                :href="cancelHref" 
                class="w-full sm:w-auto"
            >
                <SecondaryButton :label="cancelLabel" :icon="X" class="w-full justify-center" />
            </Link>

            <!-- Cancel Button (Emits Event) -->
            <SecondaryButton 
                v-else-if="cancelType === 'button' || !cancelHref" 
                @click="$emit('cancel')" 
                :label="cancelLabel" 
                :icon="X" 
                class="w-full sm:w-auto justify-center" 
            />
            
            <!-- Save Button -->
            <PrimaryButton 
                type="submit" 
                :class="{ 'opacity-70 cursor-not-allowed': isProcessing }" 
                :disabled="isProcessing" 
                :isLoading="isProcessing" 
                :label="saveLabel" 
                :icon="Save" 
                class="w-full sm:w-auto justify-center" 
            />
        </div>
    </div>
</template>
