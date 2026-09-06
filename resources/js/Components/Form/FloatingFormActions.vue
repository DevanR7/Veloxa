<script setup>
import { computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import { Save, X, Cloud } from 'lucide-vue-next';

const props = defineProps({
    // Support all loading/processing prop variants
    isProcessing: { type: Boolean, default: false },
    processing: { type: Boolean, default: false },
    isLoading: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },

    // Support all save/submit label variants
    saveLabel: { type: String, default: null },
    submitLabel: { type: String, default: null },
    submitText: { type: String, default: null },
    saveText: { type: String, default: null },
    label: { type: String, default: null },

    // Support icon customization
    saveIcon: { type: [String, Object, Function], default: null },
    submitIcon: { type: [String, Object, Function], default: null },
    icon: { type: [String, Object, Function], default: null },

    // Cancel customization
    cancelLabel: { type: String, default: 'Batal' },
    cancelText: { type: String, default: null },
    cancelIcon: { type: [String, Object, Function], default: null },
    cancelHref: { type: String, default: null },
    cancelUrl: { type: String, default: null },
    backUrl: { type: String, default: null },
    cancelType: { type: String, default: 'link' }, // 'link' or 'button'

    // Draft integration props
    lastSaved: { type: String, default: '' },
    hasDraftLoaded: { type: Boolean, default: false }
});

const emit = defineEmits(['cancel', 'clearDraft', 'submit']);

const computedIsProcessing = computed(() => {
    return Boolean(props.isProcessing || props.processing || props.isLoading || props.loading);
});

const computedIsDisabled = computed(() => {
    return Boolean(props.disabled || computedIsProcessing.value);
});

const computedSaveLabel = computed(() => {
    return props.saveLabel || props.submitLabel || props.submitText || props.saveText || props.label || 'Simpan Data';
});

const computedSaveIcon = computed(() => {
    return props.saveIcon || props.submitIcon || props.icon || Save;
});

const computedCancelLabel = computed(() => {
    return props.cancelText || props.cancelLabel || 'Batal';
});

const computedCancelIcon = computed(() => {
    return props.cancelIcon || X;
});

const computedCancelHref = computed(() => {
    return props.cancelHref || props.cancelUrl || props.backUrl || null;
});

const handleCancel = () => {
    emit('cancel');
    if (computedCancelHref.value) {
        router.visit(computedCancelHref.value);
    }
};
</script>

<template>
    <div class="sticky bottom-4 z-40 bg-white/95 dark:bg-gray-900/95 backdrop-blur-sm border border-gray-250 dark:border-gray-800 p-4 mt-6 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-[0_4px_20px_-4px_rgba(0,0,0,0.1)] dark:shadow-[0_4px_20px_-4px_rgba(0,0,0,0.3)]">
        
        <!-- Left Side: Draft Indicator & Actions -->
        <div class="flex items-center gap-2 text-xs">
            <template v-if="hasDraftLoaded || lastSaved">
                <span class="inline-flex items-center gap-1.5 bg-amber-50 dark:bg-amber-950/20 text-amber-700 dark:text-amber-400 px-2.5 py-1 rounded-md border border-amber-200/50 dark:border-amber-900/30">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                    {{ hasDraftLoaded ? 'Draft dipulihkan' : 'Draft tersimpan' }} ({{ lastSaved }})
                </span>
                <button 
                    type="button" 
                    @click="$emit('clearDraft')" 
                    class="text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300 font-semibold underline ml-1 cursor-pointer transition-colors"
                >
                    Buang Draft
                </button>
            </template>
        </div>

        <!-- Right Side: Action Buttons -->
        <div class="flex flex-col-reverse sm:flex-row items-center gap-3 w-full sm:w-auto justify-end">
            <slot name="left"></slot>
            <slot name="prefix"></slot>

            <template v-if="!$slots.right">
                <!-- Cancel Button -->
                <SecondaryButton 
                    type="button"
                    @click="handleCancel" 
                    :label="computedCancelLabel" 
                    :icon="computedCancelIcon" 
                    class="w-full sm:w-auto justify-center" 
                />
                
                <!-- Save Button with integrated Loading Spinner -->
                <PrimaryButton 
                    type="submit" 
                    :class="{ 'opacity-70 cursor-not-allowed': computedIsDisabled }" 
                    :disabled="computedIsDisabled" 
                    :isLoading="computedIsProcessing" 
                    :label="computedSaveLabel" 
                    :icon="computedSaveIcon" 
                    class="w-full sm:w-auto justify-center min-w-[140px]" 
                />
            </template>
            <slot name="right"></slot>
        </div>
    </div>
</template>
