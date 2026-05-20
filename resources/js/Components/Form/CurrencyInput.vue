<script setup>
import { useId } from 'vue';
import InputNumber from 'primevue/inputnumber';

const model = defineModel();

defineProps({
    label: { type: String, default: null },
    placeholder: { type: String, default: '0' },
    errorMessage: { type: String, default: null },
    required: { type: Boolean, default: false },
    prefix: { type: String, default: 'Rp ' }, // Bisa diubah jadi kosong jika untuk input Stok
});

const autoId = useId();
</script>

<template>
    <div class="flex flex-col gap-1.5 w-full text-left">
        <label v-if="label" :for="$attrs.id || autoId" class="text-sm font-medium text-gray-700 dark:text-gray-300">
            {{ label }} <span v-if="required" class="text-red-500">*</span>
        </label>

        <InputNumber
            v-model="model"
            :id="$attrs.id || autoId"
            :placeholder="placeholder"
            :invalid="!!errorMessage"
            :prefix="prefix"
            mode="decimal"
            :minFractionDigits="0"
            locale="id-ID" 
            fluid
            v-bind="$attrs"
        />

        <small v-if="errorMessage" class="text-red-500 flex items-center gap-1 mt-0.5">
            <i class="material-symbols-rounded text-[14px] leading-none">error</i> {{ errorMessage }}
        </small>
    </div>
</template>