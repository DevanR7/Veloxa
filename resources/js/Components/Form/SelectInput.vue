<script setup>
import { useId, ref, computed } from 'vue';
import Select from 'primevue/select';
import { AlertCircle } from 'lucide-vue-next';

const model = defineModel();

const props = defineProps({
    label: { type: String, default: null },
    options: { type: Array, required: true }, // Data array untuk dropdown
    optionLabel: { type: String, default: 'label' }, // Field yang ditampilkan
    optionValue: { type: String, default: 'value' }, // Field yang disimpan ke DB
    placeholder: { type: String, default: 'Pilih opsi...' },
    errorMessage: { type: String, default: null },
    required: { type: Boolean, default: false },
    filter: { type: Boolean, default: true }, // Fitur pencarian/search otomatis aktif
    showClear: { type: Boolean, default: true }, // Menampilkan tombol silang untuk mengosongkan pilihan
    virtualScrollerOptions: { type: Object, default: null }, // Override opsi virtual scroller
    itemSize: { type: Number, default: 38 }, // Tinggi per item dalam pixel (38px standar compact PrimeVue)
    enableVirtualScroll: { type: Boolean, default: null }, // Paksa aktif/nonaktif virtual scroll (default: otomatis aktif jika > 30 data)
});

const autoId = useId();
const wrapperRef = ref(null);

const resolvedItemSize = computed(() => {
    if (props.virtualScrollerOptions?.itemSize) return props.virtualScrollerOptions.itemSize;
    return props.itemSize || 38;
});

const computedVirtualScroller = computed(() => {
    if (props.virtualScrollerOptions) return props.virtualScrollerOptions;
    if (props.enableVirtualScroll === false) return undefined;
    
    // Otomatis aktifkan VirtualScroller jika data > 30 untuk menjamin performa responsif instan (6.000+ item)
    if (props.enableVirtualScroll === true || (props.options && props.options.length > 30)) {
        return { 
            itemSize: resolvedItemSize.value,
            showLoader: true,
            delay: 0
        };
    }
    return undefined;
});

const onBeforeShow = () => {
    if (wrapperRef.value) {
        // Kalkulasi lebar asli dari kotak input saat ini
        const width = wrapperRef.value.offsetWidth;
        // Terapkan sebagai variabel CSS global sesaat sebelum dropdown terbuka
        document.documentElement.style.setProperty('--dynamic-select-width', `${width}px`);
        document.documentElement.style.setProperty('--dynamic-select-item-height', `${resolvedItemSize.value}px`);
    }
};
</script>

<template>
    <div class="flex flex-col gap-1.5 w-full text-left min-w-0" ref="wrapperRef" :class="$attrs.class">
        <label v-if="label" :for="$attrs.id || autoId" 
            :class="[
                'text-sm font-medium transition-colors duration-200',
                errorMessage ? 'text-red-500 dark:text-red-400' : 'text-gray-700 dark:text-gray-300'
            ]"
        >
            {{ label }} <span v-if="required" class="text-red-500">*</span>
        </label>

        <Select
            v-model="model"
            :id="$attrs.id || autoId"
            :options="options"
            :optionLabel="optionLabel"
            :optionValue="optionValue"
            :placeholder="placeholder"
            :filter="filter"
            :showClear="showClear"
            :virtualScrollerOptions="computedVirtualScroller"
            :invalid="!!errorMessage"
            fluid
            appendTo="body"
            panelClass="mobile-safe-select-panel text-sm whitespace-normal break-words"
            :pt="{
                root: { class: 'min-w-0 max-w-full' },
                label: { class: 'truncate whitespace-nowrap min-w-0 flex-1' }
            }"
            @before-show="onBeforeShow"
            v-bind="{ ...$attrs, class: undefined }"
            :class="errorMessage ? '!border-red-500 focus:!ring-red-500 dark:!border-red-400' : ''"
        >
            <!-- Forward all slots to PrimeVue Select -->
            <template v-for="(_, name) in $slots" #[name]="slotData">
                <slot :name="name" v-bind="slotData || {}" />
            </template>
            <!-- Fallback option slot if none is provided -->
            <template v-if="!$slots.option" #option="slotProps">
                <div class="w-full text-xs sm:text-sm leading-snug truncate select-option-text pr-1">
                    {{ slotProps.option ? (typeof slotProps.option === 'object' ? slotProps.option[optionLabel] : slotProps.option) : '' }}
                </div>
            </template>
        </Select>

        <small v-if="errorMessage" class="text-red-500 flex items-center gap-1 mt-0.5 font-medium">
            <AlertCircle :size="14" class="shrink-0" /> {{ errorMessage }}
        </small>
    </div>
</template>

<style>
/* Memastikan trigger Select box dan label di dalamnya selalu terpotong elipsis jika panjang */
.p-select {
    min-width: 0 !important;
    max-width: 100% !important;
}

.p-select .p-select-label {
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    white-space: nowrap !important;
    min-width: 0 !important;
    flex: 1 1 auto !important;
}

/* CSS TANPA SCOPED: Responsif penuh tanpa scroll horizontal untuk dataset 6.000+ produk */
.mobile-safe-select-panel {
    width: var(--dynamic-select-width) !important;
    min-width: min(100%, 320px) !important;
    max-width: 95vw !important; /* Keamanan ganda untuk HP */
    overflow-x: hidden !important;
    box-sizing: border-box !important;
}

/* Mematikan scroll horizontal pada VirtualScroller */
.mobile-safe-select-panel .p-select-list-container,
.mobile-safe-select-panel .p-virtualscroller,
.mobile-safe-select-panel .p-virtualscroller-viewport {
    max-height: 280px !important;
    overflow-x: hidden !important;
    width: 100% !important;
    max-width: 100% !important;
    box-sizing: border-box !important;
}

.mobile-safe-select-panel .p-virtualscroller-content,
.mobile-safe-select-panel .p-select-list {
    width: 100% !important;
    max-width: 100% !important;
    box-sizing: border-box !important;
    padding: 4px 0 !important;
}

/* Memastikan setiap baris item proporsional dan tanpa gap berlebih */
.mobile-safe-select-panel .p-select-option {
    box-sizing: border-box !important;
    width: 100% !important;
    max-width: 100% !important;
    padding: 6px 12px !important;
    min-height: var(--dynamic-select-item-height, 38px) !important;
    display: flex !important;
    align-items: center !important;
    white-space: normal !important;
    word-break: break-word !important;
}

.mobile-safe-select-panel .p-virtualscroller-item,
.mobile-safe-select-panel .p-virtualscroller .p-select-option {
    height: var(--dynamic-select-item-height, 38px) !important;
    min-height: var(--dynamic-select-item-height, 38px) !important;
    max-height: var(--dynamic-select-item-height, 38px) !important;
    overflow: hidden !important;
}

.mobile-safe-select-panel .select-option-text {
    width: 100%;
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    line-height: 1.25;
}
</style>

<script>
export default { inheritAttrs: false };
</script>
