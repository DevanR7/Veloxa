<script setup>
import { ref, computed, useId } from 'vue';
import InputText from 'primevue/inputtext';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import Popover from 'primevue/popover';
import { Lock, Eye, EyeOff, Check, Circle, AlertCircle } from 'lucide-vue-next';

const model = defineModel();

const props = defineProps({
    label: { type: String, default: null },
    errorMessage: { type: String, default: null },
    placeholder: { type: String, default: 'Masukkan kata sandi...' },
    required: { type: Boolean, default: false },
    showStrengthMeter: { type: Boolean, default: true }
});

const autoId = useId();
const popoverRef = ref();
const showPassword = ref(false);
const isFocused = ref(false);

const togglePasswordVisibility = () => {
    showPassword.value = !showPassword.value;
};

// Logika Evaluasi Persyaratan Kata Sandi
const requirements = computed(() => {
    const val = model.value || '';
    return [
        { label: 'Minimal 8 karakter', met: val.length >= 8 },
        { label: 'Huruf besar (A-Z)', met: /[A-Z]/.test(val) },
        { label: 'Huruf kecil (a-z)', met: /[a-z]/.test(val) },
        { label: 'Angka (0-9)', met: /[0-9]/.test(val) },
        { label: 'Simbol khusus (@, #, $, %, dll)', met: /[^A-Za-z0-9]/.test(val) },
    ];
});

// Hitung Skor Kekuatan (0 - 100%)
const strengthScore = computed(() => {
    const metCount = requirements.value.filter(r => r.met).length;
    return (metCount / requirements.value.length) * 100;
});

// Label Kekuatan Sandi & Warna
const strengthMeta = computed(() => {
    const score = strengthScore.value;
    if (score === 0) return { label: 'Belum diisi', colorClass: 'text-gray-400', barClass: 'bg-gray-300', width: '0%' };
    if (score <= 40) return { label: 'Sangat Lemah', colorClass: 'text-red-500', barClass: 'bg-red-500', width: `${score}%` };
    if (score <= 60) return { label: 'Sedang', colorClass: 'text-amber-500', barClass: 'bg-amber-500', width: `${score}%` };
    if (score <= 80) return { label: 'Kuat', colorClass: 'text-blue-500', barClass: 'bg-blue-500', width: `${score}%` };
    return { label: 'Sangat Kuat', colorClass: 'text-emerald-500', barClass: 'bg-emerald-500', width: '100%' };
});

const onFocus = (event) => {
    isFocused.value = true;
    if (props.showStrengthMeter && popoverRef.value) {
        popoverRef.value.show(event);
    }
};

const onBlur = () => {
    isFocused.value = false;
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

        <IconField>
            <!-- Left Lock Icon -->
            <InputIcon class="!mt-0 absolute top-1/2 -translate-y-1/2 flex items-center left-3 z-10 pointer-events-none">
                <div class="flex items-center border-r border-gray-200 dark:border-gray-700 pr-2.5 py-0.5 text-gray-400 dark:text-gray-500">
                    <Lock :size="20" />
                </div>
            </InputIcon>
            
            <!-- Main Input Field -->
            <InputText
                :id="$attrs.id || autoId"
                v-model="model"
                :type="showPassword ? 'text' : 'password'"
                :invalid="!!errorMessage"
                :placeholder="placeholder"
                fluid
                @focus="onFocus"
                @blur="onBlur"
                v-bind="{ ...$attrs, class: undefined }" 
                :class="[ 
                    '!pl-12 !pr-12 !text-sm',
                    errorMessage ? '!border-red-500 focus:!ring-red-500 dark:!border-red-400' : ''
                ]"
            />
            
            <!-- Right Eye Toggle Icon -->
            <InputIcon class="!mt-0 absolute top-1/2 -translate-y-1/2 flex items-center right-3 z-10">
                <button 
                    type="button" 
                    @click.prevent="togglePasswordVisibility" 
                    class="flex items-center border-l border-gray-200 dark:border-gray-700 pl-2.5 py-0.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors focus:outline-none"
                    tabindex="-1"
                    :title="showPassword ? 'Sembunyikan Kata Sandi' : 'Tampilkan Kata Sandi'"
                >
                    <EyeOff v-if="showPassword" :size="18" />
                    <Eye v-else :size="18" />
                </button>
            </InputIcon>
        </IconField>

        <!-- Error Message -->
        <small v-if="errorMessage" class="text-red-500 flex items-center gap-1 mt-0.5 font-medium">
            <AlertCircle :size="14" class="shrink-0" /> {{ errorMessage }}
        </small>

        <!-- PrimeVue Popover untuk Strength Meter & Checklist -->
        <Popover 
            v-if="showStrengthMeter" 
            ref="popoverRef" 
            :pt="{ 
                content: { class: '!p-3.5 w-72 bg-white dark:bg-gray-900 shadow-xl rounded-xl border border-gray-100 dark:border-gray-800' } 
            }"
        >
            <div class="space-y-3 select-none">
                <!-- Header Status & Progress Bar -->
                <div>
                    <div class="flex justify-between items-center text-xs mb-1.5">
                        <span class="font-semibold text-gray-600 dark:text-gray-400">Kekuatan Kata Sandi</span>
                        <span class="font-bold uppercase tracking-wider text-[11px]" :class="strengthMeta.colorClass">
                            {{ strengthMeta.label }}
                        </span>
                    </div>
                    <!-- Meter Bar -->
                    <div class="w-full bg-gray-100 dark:bg-gray-800 h-1.5 rounded-full overflow-hidden">
                        <div 
                            class="h-full transition-all duration-300 rounded-full" 
                            :class="strengthMeta.barClass" 
                            :style="{ width: strengthMeta.width }"
                        ></div>
                    </div>
                </div>

                <!-- Requirement Checklist -->
                <div class="pt-2 border-t border-gray-100 dark:border-gray-800/80">
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2">Persyaratan Keamanan:</p>
                    <ul class="space-y-1.5 text-xs">
                        <li 
                            v-for="(req, index) in requirements" 
                            :key="index"
                            class="flex items-center gap-2 transition-colors duration-200"
                            :class="req.met ? 'text-emerald-600 dark:text-emerald-400 font-medium' : 'text-gray-400 dark:text-gray-500'"
                        >
                            <span class="w-4 h-4 rounded-full flex items-center justify-center shrink-0" :class="req.met ? 'bg-emerald-100 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-400' : 'bg-gray-100 dark:bg-gray-800 text-gray-400'">
                                <Check v-if="req.met" :size="10" stroke-width="3" />
                                <Circle v-else :size="8" />
                            </span>
                            <span>{{ req.label }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </Popover>
    </div>
</template>

<script>
export default { inheritAttrs: false };
</script>
