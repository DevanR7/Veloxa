<script setup>
import { useId, ref, computed } from 'vue';
import FileUpload from 'primevue/fileupload';
import {
    UploadCloud,
    AlertCircle,
    X,
    FileText,
    Image as ImageIcon,
    FileSpreadsheet,
    FileCode,
    FileArchive,
    File as GenericFileIcon,
    Trash2
} from 'lucide-vue-next';

const model = defineModel();

const props = defineProps({
    label: { type: String, default: null },
    errorMessage: { type: String, default: null },
    required: { type: Boolean, default: false },
    multiple: { type: Boolean, default: true },
    accept: { type: String, default: 'image/*,application/pdf,.xlsx,.csv' },
    maxFileSize: { type: Number, default: 10000000 }, // Default 10MB
    chooseLabel: { type: String, default: 'Pilih Berkas' },
    dropzoneTitle: { type: String, default: 'Tarik & lepas berkas ke sini' },
    hint: { type: String, default: 'atau klik untuk menjelajah dari perangkat Anda' },
    disabled: { type: Boolean, default: false },
});

const autoId = useId();
const fileUploadRef = ref(null);

// Format Byte to Human Readable Size
const formatSize = (bytes) => {
    if (bytes === 0 || !bytes) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
};

// Return Lucide Icon based on file extension
const getFileIcon = (file) => {
    const name = typeof file === 'string' ? file : file?.name || '';
    const ext = name.split('.').pop()?.toLowerCase();

    if (['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'].includes(ext)) return ImageIcon;
    if (['xlsx', 'xls', 'csv'].includes(ext)) return FileSpreadsheet;
    if (['pdf', 'doc', 'docx', 'txt', 'rtf'].includes(ext)) return FileText;
    if (['zip', 'rar', '7z', 'tar', 'gz'].includes(ext)) return FileArchive;
    if (['js', 'vue', 'json', 'html', 'css', 'php', 'py'].includes(ext)) return FileCode;
    return GenericFileIcon;
};

// Format File List into Unified Array for Rendering
const fileList = computed(() => {
    if (!model.value) return [];
    if (Array.isArray(model.value)) return model.value;
    return [model.value];
});

const onSelect = (event) => {
    if (props.multiple) {
        const currentFiles = Array.isArray(model.value) ? [...model.value] : [];
        const newFiles = event.files.filter(
            nf => !currentFiles.some(cf => (cf.name === nf.name && cf.size === nf.size))
        );
        model.value = [...currentFiles, ...newFiles];
    } else {
        model.value = event.files[0] || null;
    }
};

const removeFile = (index) => {
    if (props.multiple && Array.isArray(model.value)) {
        const updated = [...model.value];
        updated.splice(index, 1);
        model.value = updated;
    } else {
        model.value = null;
    }
    if (fileUploadRef.value && fileList.value.length === 0) {
        fileUploadRef.value.clear();
    }
};

const clearAll = () => {
    model.value = props.multiple ? [] : null;
    if (fileUploadRef.value) {
        fileUploadRef.value.clear();
    }
};

const triggerChoose = (slotCallback) => {
    if (props.disabled) return;
    if (typeof slotCallback === 'function') {
        slotCallback();
        return;
    }
    if (fileUploadRef.value && typeof fileUploadRef.value.choose === 'function') {
        fileUploadRef.value.choose();
        return;
    }
    const el = fileUploadRef.value?.$el || fileUploadRef.value;
    if (el && typeof el.querySelector === 'function') {
        const input = el.querySelector('input[type="file"]');
        if (input) input.click();
    }
};

// Check if file is image for thumbnail preview
const isImage = (file) => {
    if (typeof file === 'string') {
        return /\.(jpg|jpeg|png|webp|gif|svg)$/i.test(file);
    }
    return file?.type?.startsWith('image/') || /\.(jpg|jpeg|png|webp|gif|svg)$/i.test(file?.name || '');
};

const previewUrlCache = new WeakMap();

const getObjectUrl = (file) => {
    if (!file) return null;
    if (typeof file === 'string') return file;
    if (file instanceof File) {
        if (!previewUrlCache.has(file)) {
            previewUrlCache.set(file, URL.createObjectURL(file));
        }
        return previewUrlCache.get(file);
    }
    return null;
};
</script>

<template>
    <div class="flex flex-col gap-1.5 w-full text-left" :class="$attrs.class">
        <div class="flex items-center justify-between">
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

            <button
                v-if="fileList.length > 0 && !disabled"
                type="button"
                @click="clearAll"
                class="text-xs text-red-500 hover:text-red-600 dark:text-red-400 dark:hover:text-red-300 font-medium flex items-center gap-1 transition-colors"
            >
                <Trash2 :size="13" /> Hapus Semua
            </button>
        </div>

        <!-- Custom Dropzone Area -->
        <FileUpload
            ref="fileUploadRef"
            :id="$attrs.id || autoId"
            :multiple="multiple"
            :accept="accept"
            :maxFileSize="maxFileSize"
            mode="advanced"
            :auto="true"
            :customUpload="true"
            :disabled="disabled"
            @select="onSelect"
            :invalid="!!errorMessage"
            v-bind="{ ...$attrs, class: undefined }"
            class="veloxa-dropzone-uploader"
        >
            <template #header>
                <div class="hidden"></div>
            </template>

            <template #content="slotProps">
                <!-- Dropzone Area -->
                <div
                    @click="triggerChoose(slotProps?.chooseCallback)"
                    :class="[
                        'relative flex flex-col items-center justify-center p-6 border-2 border-dashed rounded-xl transition-all duration-200 cursor-pointer select-none group',
                        errorMessage
                            ? 'border-red-300 dark:border-red-800 bg-red-50/40 dark:bg-red-950/10 hover:border-red-400'
                            : 'border-gray-300 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/40 hover:border-primary-500 dark:hover:border-primary-500 hover:bg-primary-50/20 dark:hover:bg-primary-950/10',
                        disabled ? 'opacity-60 cursor-not-allowed' : ''
                    ]"
                >
                    <div class="p-3 bg-white dark:bg-gray-800 rounded-full shadow-sm border border-gray-100 dark:border-gray-700 mb-3 group-hover:scale-110 transition-transform duration-200">
                        <UploadCloud :size="28" class="text-primary-600 dark:text-primary-400" />
                    </div>

                    <p class="text-sm font-semibold text-gray-800 dark:text-gray-200 text-center">
                        {{ dropzoneTitle }}
                    </p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 text-center mt-1">
                        {{ hint }}
                    </p>
                    <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-2">
                        Format: {{ accept }} (Maks. {{ formatSize(maxFileSize) }})
                    </p>
                </div>

                <!-- Selected Files List -->
                <div v-if="fileList.length > 0" class="mt-4 flex flex-col gap-2">
                    <div
                        v-for="(file, index) in fileList"
                        :key="index"
                        class="flex items-center justify-between p-2.5 bg-white dark:bg-gray-800/90 border border-gray-200 dark:border-gray-700 rounded-lg shadow-sm group hover:border-gray-300 dark:hover:border-gray-600 transition-colors"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <!-- Thumbnail Image or File Type Icon -->
                            <div class="w-10 h-10 rounded-md overflow-hidden bg-gray-100 dark:bg-gray-700 flex items-center justify-center shrink-0 border border-gray-200 dark:border-gray-600">
                                <img
                                    v-if="isImage(file) && getObjectUrl(file)"
                                    :src="getObjectUrl(file)"
                                    class="w-full h-full object-cover"
                                    alt="Preview"
                                />
                                <component
                                    v-else
                                    :is="getFileIcon(file)"
                                    :size="20"
                                    class="text-gray-500 dark:text-gray-400"
                                />
                            </div>

                            <!-- File Details -->
                            <div class="min-w-0 flex flex-col">
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200 truncate" :title="file.name || file">
                                    {{ file.name || file }}
                                </span>
                                <span class="text-xs text-gray-400 dark:text-gray-500">
                                    {{ file.size ? formatSize(file.size) : 'File' }}
                                </span>
                            </div>
                        </div>

                        <!-- Remove Action Button -->
                        <button
                            v-if="!disabled"
                            type="button"
                            @click.stop="removeFile(index)"
                            class="p-1.5 text-gray-400 hover:text-red-500 dark:hover:text-red-400 rounded-md hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shrink-0 ml-2"
                            title="Hapus berkas ini"
                        >
                            <X :size="16" />
                        </button>
                    </div>
                </div>
            </template>

            <template #empty>
                <div class="hidden"></div>
            </template>
        </FileUpload>

        <small v-if="errorMessage" class="text-red-500 dark:text-red-400 flex items-center gap-1 mt-0.5 font-medium text-xs">
            <AlertCircle :size="14" class="shrink-0" /> {{ errorMessage }}
        </small>
    </div>
</template>

<script>
export default { inheritAttrs: false };
</script>

<style>
/* Reset default PrimeVue FileUpload panel padding for dropzone */
.veloxa-dropzone-uploader .p-fileupload-content {
    padding: 0 !important;
    border: none !important;
    background: transparent !important;
}

.veloxa-dropzone-uploader .p-fileupload-header {
    display: none !important;
}
</style>
