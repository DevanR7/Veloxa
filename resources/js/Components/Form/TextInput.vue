<script setup>
import { useId } from 'vue';
import InputText from 'primevue/inputtext';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import { AlertCircle } from 'lucide-vue-next'; // Ikon error Lucide
import * as Lucide from 'lucide-vue-next';

const model = defineModel();

defineProps({
    label: { type: String, default: null },
    errorMessage: { type: String, default: null },
    helpText: { type: String, default: null },
    leftIcon: { type: [String, Object, Function], default: null },
    rightIcon: { type: [String, Object, Function], default: null },
    required: { type: Boolean, default: false }
});

const autoId = useId(); 

const getIconComponent = (icon) => {
    if (typeof icon === 'object' || typeof icon === 'function') {
        return icon;
    }
    if (typeof icon === 'string') {
        const mapping = {
            'mail': 'Mail',
            'lock': 'Lock',
            'lock_reset': 'KeyRound',
            'person': 'User',
            'user': 'User',
            'visibility': 'Eye',
            'visibility_off': 'EyeOff',
            'search': 'Search',
            'close': 'X',
            'arrow_back': 'ArrowLeft',
            'key': 'Key',
            'badge': 'Contact',
            'lock_person': 'UserCheck',
        };
        const lucideName = mapping[icon.toLowerCase()] || icon;
        const pascalName = lucideName.charAt(0).toUpperCase() + lucideName.slice(1);
        return Lucide[pascalName] || Lucide.HelpCircle;
    }
    return null;
};
</script>

<template>
    <div class="flex flex-col gap-1.5 w-full" :class="$attrs.class">
        <label v-if="label" :for="$attrs.id || autoId" 
            :class="[
                'text-sm font-medium transition-colors duration-200',
                errorMessage ? 'text-red-500 dark:text-red-400' : 'text-gray-700 dark:text-gray-300'
            ]"
        >
            {{ label }} <span v-if="required" class="text-red-500">*</span>
        </label>

        <IconField v-if="leftIcon || rightIcon || errorMessage">
            
            <InputIcon v-if="leftIcon" class="!mt-0 absolute top-1/2 -translate-y-1/2 flex items-center left-3 z-10 pointer-events-none">
                <div class="flex items-center border-r border-gray-200 dark:border-gray-700 pr-2.5 py-0.5 text-gray-400 dark:text-gray-500">
                    <component :is="getIconComponent(leftIcon)" :size="20" />
                </div>
            </InputIcon>
            
            <InputText
                :id="$attrs.id || autoId"
                v-model="model"
                :invalid="!!errorMessage"
                fluid
                v-bind="{ ...$attrs, class: undefined }" 
                :class="[ 
                    leftIcon ? '!pl-12' : '', 
                    (rightIcon || errorMessage) ? '!pr-12' : '',
                    errorMessage ? '!border-red-500 focus:!ring-red-500 dark:!border-red-400' : ''
                ]"
            />
            
            <InputIcon v-if="rightIcon || errorMessage" class="!mt-0 absolute top-1/2 -translate-y-1/2 flex items-center right-3 z-10 pointer-events-none">
                <div class="flex items-center border-l border-gray-200 dark:border-gray-700 pl-2.5 py-0.5">
                    <AlertCircle v-if="errorMessage" :size="20" class="text-red-500" />
                    
                    <template v-else>
                        <component :is="getIconComponent(rightIcon)" :size="20" class="text-gray-400 dark:text-gray-500" />
                    </template>
                </div>
            </InputIcon>
            
        </IconField>

        <InputText
            v-else
            :id="$attrs.id || autoId"
            v-model="model"
            :invalid="!!errorMessage"
            fluid
            v-bind="{ ...$attrs, class: undefined }"
            :class="errorMessage ? '!border-red-500 focus:!ring-red-500 dark:!border-red-400' : ''"
        />

        <small v-if="errorMessage" class="text-red-500 flex items-center gap-1 mt-0.5 font-medium">
            <AlertCircle :size="14" class="shrink-0" /> {{ errorMessage }}
        </small>
        <p v-else-if="helpText" class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
            {{ helpText }}
        </p>
    </div>
</template>
<script>
export default { inheritAttrs: false };
</script>
