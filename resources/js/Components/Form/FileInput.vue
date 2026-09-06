<script setup>
import { useId, ref, computed } from 'vue';
import FileUpload from 'primevue/fileupload';
import { AlertCircle, Paperclip, X, FileText, Image as ImageIcon } from 'lucide-vue-next';

const model = defineModel();

const props = defineProps({
    label: { type: String, default: null },
    errorMessage: { type: String, default: null },
    required: { type: Boolean, default: false },
    mode: { type: String, default: 'basic' },
    multiple: { type: Boolean, default: false },
    accept: { type: String, default: 'image/*,application/pdf' },
    maxFileSize: { type: Number, default: 10000000 }, // Default 10MB
    chooseLabel: { type: String, default: 'Pilih Berkas' },
    placeholder: { type: String, default: 'Belum ada berkas dipilih' },
    disabled: { type: Boolean, default: false },
});

const autoId = useId();
const fileUploadRef = ref(null);

const onSelect = (event) => {
    model.value = props.multiple ? event.files : event.files[0];
};

const onRemove = () => {
    model.value = props.multiple ? [] : null;
    if (fileUploadRef.value) {
        fileUploadRef.value.clear();
    }
};

const fileDisplayName = computed(() => {
    if (!model.value) return null;
    if (props.multiple && Array.isArray(model.value)) {
        if (model.value.length === 0) return null;
        if (model.value.length === 1) return model.value[0].name || '1 file dipilih';
        return `${model.value.length} berkas dipilih`;
    }
    if (typeof model.value === 'string') {
        const parts = model.value.split('/');
        return parts[parts.length - 1];
    }
    return model.value.name || 'File terpilih';
});

const fileIcon = computed(() => {
    if (!model.value) return Paperclip;
    const name = typeof model.value === 'string' ? model.value : (Array.isArray(model.value) ? model.value[0]?.name : model.value.name);
    if (name && (name.endsWith('.png') || name.endsWith('.jpg') || name.endsWith('.jpeg') || name.endsWith('.webp') || name.endsWith('.gif'))) {
        return ImageIcon;
    }
    return FileText;
});
</script>

<template>
    <div class="flex flex-col gap-1.5 w-full text-left" :class="$attrs.class">
        <label
            v-if="label"
            :for="$attrs.id || autoId"
            :class="[
                'text-sm font-medium transition-colors duration-200 flex items-center gap-1',
                errorMessage ? 'text-red-500 dark:text-red-400' : 'text-gray-700 dark:text-gray-300'
            ]"
        >
            {{ label }} <span v-if="required" class="text-red-500">*</span>
        </label>

        <!-- Compact Basic Mode Input -->
        <div class="flex items-center gap-2 w-full">
            <FileUpload
                ref="fileUploadRef"
                :id="$attrs.id || autoId"
                :multiple="multiple"
                :accept="accept"
                :maxFileSize="maxFileSize"
                :mode="mode"
                :auto="true"
                :customUpload="true"
                :chooseLabel="chooseLabel"
                :disabled="disabled"
                @select="onSelect"
                @clear="onRemove"
                :invalid="!!errorMessage"
                v-bind="{ ...$attrs, class: undefined }"
                class="shrink-0"
            >
                <template #chooseicon>
                    <Paperclip :size="16" class="mr-1.5" />
                </template>
            </FileUpload>

            <!-- File Display / Placeholder -->
            <div
                class="flex-1 flex items-center justify-between px-3 py-2 text-sm border rounded-lg transition-all duration-200 min-w-0"
                :class="[
                    errorMessage
                        ? 'border-red-300 dark:border-red-600/50 bg-red-50/50 dark:bg-red-950/20 text-red-700 dark:text-red-300'
                        : model
                        ? 'border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800 text-gray-800 dark:text-gray-200'
                        : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-400 dark:text-gray-500'
                ]"
            >
                <div class="flex items-center gap-2 min-w-0 truncate">
                    <component :is="fileIcon" :size="16" class="shrink-0 text-gray-400 dark:text-gray-500" />
                    <span class="truncate">{{ fileDisplayName || placeholder }}</span>
                </div>

                <button
                    v-if="model && !disabled"
                    type="button"
                    @click="onRemove"
                    class="p-1 text-gray-400 hover:text-red-500 dark:hover:text-red-400 rounded-md transition-colors shrink-0 ml-2"
                    title="Hapus berkas"
                >
                    <X :size="15" />
                </button>
            </div>
        </div>

        <small v-if="errorMessage" class="text-red-500 dark:text-red-400 flex items-center gap-1 mt-0.5 font-medium text-xs">
            <AlertCircle :size="14" class="shrink-0" /> {{ errorMessage }}
        </small>
    </div>
</template>

<script>
export default { inheritAttrs: false };
</script>
