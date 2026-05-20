<script setup>
import { useId } from 'vue';
import InputText from 'primevue/inputtext';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';

const model = defineModel();

defineProps({
    label: { type: String, default: null },
    errorMessage: { type: String, default: null },
    leftIcon: { type: String, default: null },
    rightIcon: { type: String, default: null },
    required: { type: Boolean, default: false }
});

const autoId = useId(); 
</script>

<template>
    <div class="flex flex-col gap-1.5 w-full">
        <!-- 1. LABEL -->
        <label v-if="label" :for="$attrs.id || autoId" class="text-sm font-medium text-gray-700 dark:text-gray-300">
            {{ label }} <span v-if="required" class="text-red-500">*</span>
        </label>

        <!-- 2. RENDER DENGAN ICON -->
        <IconField v-if="leftIcon || rightIcon">
            
            <!-- KIRI: Icon dengan Vertical Divider -->
            <InputIcon v-if="leftIcon" class="!mt-0 absolute top-1/2 -translate-y-1/2 flex items-center left-3 z-10 pointer-events-none">
                <div class="flex items-center border-r border-gray-200 dark:border-gray-700 pr-2.5 py-0.5">
                    <i class="material-symbols-rounded text-[20px] leading-none text-gray-400 dark:text-gray-500">
                        {{ leftIcon }}
                    </i>
                </div>
            </InputIcon>
            
            <InputText
                :id="$attrs.id || autoId"
                v-model="model"
                :invalid="!!errorMessage"
                fluid
                v-bind="$attrs" 
                :class="[
                    leftIcon ? '!pl-12' : '', 
                    (rightIcon || errorMessage) ? '!pr-12' : ''
                ]"
            />
            
            <!-- KANAN: Icon / Error dengan Vertical Divider -->
            <InputIcon v-if="rightIcon || errorMessage" class="!mt-0 absolute top-1/2 -translate-y-1/2 flex items-center right-3 z-10 pointer-events-none">
                <div class="flex items-center border-l border-gray-200 dark:border-gray-700 pl-2.5 py-0.5">
                    <i v-if="errorMessage" class="material-symbols-rounded text-[20px] leading-none text-red-500">
                        error
                    </i>
                    <i v-else class="material-symbols-rounded text-[20px] leading-none text-gray-400 dark:text-gray-500">
                        {{ rightIcon }}
                    </i>
                </div>
            </InputIcon>
            
        </IconField>

        <!-- 3. RENDER POLOS -->
        <InputText
            v-else
            :id="$attrs.id || autoId"
            v-model="model"
            :invalid="!!errorMessage"
            fluid
            v-bind="$attrs"
        />

        <!-- 4. ERROR MESSAGE -->
        <small v-if="errorMessage" class="text-red-500 flex items-center gap-1 mt-0.5">
            <i class="material-symbols-rounded text-[14px] leading-none">error</i> {{ errorMessage }}
        </small>
    </div>
</template>

<script>
export default { inheritAttrs: false };
</script>