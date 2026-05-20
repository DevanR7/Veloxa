<script setup>
import { useId } from 'vue';
import FileUpload from 'primevue/fileupload';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DangerButton from '@/Components/UI/DangerButton.vue';

const model = defineModel();
const props = defineProps({
    label: { type: String, default: null },
    errorMessage: { type: String, default: null },
    required: { type: Boolean, default: false },
    mode: { type: String, default: 'advanced' }, 
    multiple: { type: Boolean, default: false },
    accept: { type: String, default: 'image/*' }, 
    maxFileSize: { type: Number, default: 2000000 }, 
    helpText: { type: String, default: 'Lepaskan file di sini atau klik tombol Pilih File.' }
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
            @select="onSelect"
            @remove="onRemove"
            @clear="onRemove"
            :invalid="!!errorMessage"
            :pt="{
                pcButtonbar: { class: 'hidden' }, // MEMAKSA SEMBUNYIKAN TOMBOL BAWAAN
                content: { class: '!border-0 !p-0 !bg-transparent' },
                root: { class: '!border-0' }
            }"
        >
            <template #header="{ chooseCallback, clearCallback, files }">
                <div class="flex items-center gap-2 mb-3 border-b dark:border-gray-800 pb-3" v-if="mode === 'advanced'">
                    <SecondaryButton icon="folder_open" label="Pilih File" @click="chooseCallback()" />
                    <DangerButton v-if="files.length > 0" icon="delete" label="Bersihkan" outlined @click="clearCallback()" />
                </div>
            </template>

            <template #empty v-if="mode === 'advanced' && (!model || model.length === 0)">
                <div class="flex flex-col items-center justify-center py-10 border-2 border-dashed border-gray-300 dark:border-gray-700 rounded-2xl bg-gray-50/50 dark:bg-gray-800/20 hover:bg-gray-50 dark:hover:bg-gray-800 transition-all cursor-pointer">
                    <span class="material-symbols-rounded text-5xl text-gray-300 mb-3">cloud_upload</span>
                    <p class="text-sm text-gray-500 dark:text-gray-400 px-4 text-center">{{ helpText }}</p>
                    <p class="text-[10px] font-bold text-gray-400 mt-2 uppercase tracking-widest">Maks {{ maxFileSize / 1000000 }}MB</p>
                </div>
            </template>

            <template #content v-if="mode === 'basic' && model">
                <div class="mt-2 text-xs text-primary-600 font-medium flex items-center gap-1">
                    <span class="material-symbols-rounded text-sm">check_circle</span>
                    Terpilih: {{ multiple ? model.length + ' file' : model.name }}
                </div>
            </template>
        </FileUpload>

        <small v-if="errorMessage" class="text-red-500 flex items-center gap-1 mt-0.5">
            <i class="material-symbols-rounded text-[14px] leading-none">error</i> {{ errorMessage }}
        </small>
    </div>
</template>