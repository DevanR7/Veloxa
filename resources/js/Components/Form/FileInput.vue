<script setup>
import { useId } from 'vue';
import FileUpload from 'primevue/fileupload';
import { AlertCircle } from 'lucide-vue-next';

const model = defineModel();

const props = defineProps({
    label: { type: String, default: null },
    errorMessage: { type: String, default: null },
    required: { type: Boolean, default: false },
    mode: { type: String, default: 'advanced' }, 
    multiple: { type: Boolean, default: false },
    accept: { type: String, default: 'image/*' }, 
    maxFileSize: { type: Number, default: 2000000 }, 
});

const autoId = useId();

const onSelect = (event) => {
    model.value = props.multiple ? event.files : event.files[0];
};

const onRemove = () => {
    model.value = props.multiple ? [] : null;
};
</script>

<template>
    <div class="flex flex-col gap-1.5 w-full text-left">
        <label v-if="label" :for="$attrs.id || autoId" class="text-sm font-medium text-gray-700 dark:text-gray-300">
            {{ label }} <span v-if="required" class="text-red-500">*</span>
        </label>

        <FileUpload
            :id="$attrs.id || autoId"
            :multiple="multiple"
            :accept="accept"
            :maxFileSize="maxFileSize"
            :mode="mode"
            :showUploadButton="false"
            :showCancelButton="false"
            @select="onSelect"
            @remove="onRemove"
            @clear="onRemove"
            :invalid="!!errorMessage"
            v-bind="$attrs"
        >
            <template #empty v-if="mode === 'advanced' && (!model || model.length === 0)">
                <div class="flex items-center justify-center p-6 text-gray-500 dark:text-gray-400">
                    Tarik dan lepas file ke sini untuk mengunggah.
                </div>
            </template>
        </FileUpload>

        <small v-if="errorMessage" class="text-red-500 flex items-center gap-1 mt-0.5">
            <AlertCircle :size="14" class="shrink-0" /> {{ errorMessage }}
        </small>
    </div>
</template>

<script>
export default { inheritAttrs: false };
</script>

<style scoped>
/* Membasmi garis Progress Bar PrimeVue */
:deep(.p-progressbar) {
    display: none !important;
}

/* Membasmi tulisan "Pending" warna oranye yang tidak relevan di Inertia */
:deep(.p-badge), 
:deep(.p-fileupload-file-badge) {
    display: none !important;
}

/* Memperbaiki jarak kosong yang ditinggalkan oleh progress bar */
:deep(.p-fileupload-header) {
    border-bottom: none !important;
    padding-bottom: 0.5rem !important;
}
</style>
