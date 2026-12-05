<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Menu, Check } from 'lucide-vue-next';

const props = defineProps({
    modelValue: {
        required: true
    },
    options: {
        type: Array,
        default: null
    },
    tabs: {
        type: Array,
        default: null
    },
    size: {
        type: String,
        default: 'md', // 'sm' | 'md'
    }
});

const sizeClasses = computed(() => {
    if (props.size === 'sm') {
        return {
            button: 'px-2.5 py-1 text-xs font-semibold rounded-md gap-1.5',
            icon: 14,
            badge: 'min-w-[18px] h-4.5 px-1 text-[10px]'
        };
    }
    return {
        button: 'px-3.5 py-1.5 text-xs sm:text-sm font-semibold rounded-md gap-2',
        icon: 16,
        badge: 'min-w-[20px] h-5 px-1.5 text-[11px]'
    };
});

const resolvedOptions = computed(() => {
    return props.options || props.tabs || [];
});

const emit = defineEmits(['update:modelValue']);

const isOpen = ref(false);
const dropdownRef = ref(null);
const scrollContainer = ref(null);

// Drag-to-scroll state
let isMouseDown = false;
let startX = 0;
let scrollLeftStart = 0;
let isDragging = false;

const startDrag = (e) => {
    if (!scrollContainer.value) return;
    isMouseDown = true;
    isDragging = false;
    startX = e.pageX - scrollContainer.value.offsetLeft;
    scrollLeftStart = scrollContainer.value.scrollLeft;
};

const onDrag = (e) => {
    if (!isMouseDown || !scrollContainer.value) return;
    const x = e.pageX - scrollContainer.value.offsetLeft;
    const distance = Math.abs(x - startX);
    if (distance > 4) {
        isDragging = true;
    }
    if (isDragging) {
        e.preventDefault();
        const walk = (x - startX) * 1.2;
        scrollContainer.value.scrollLeft = scrollLeftStart - walk;
    }
};

const stopDrag = () => {
    isMouseDown = false;
    setTimeout(() => {
        isDragging = false;
    }, 50);
};

const handleOptionClick = (value) => {
    if (isDragging) return;
    selectOption(value);
};

const handleWheel = (e) => {
    if (!scrollContainer.value) return;
    // Translate vertical scroll wheel to horizontal scrolling if overflow exists
    if (scrollContainer.value.scrollWidth > scrollContainer.value.clientWidth) {
        if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
            e.preventDefault();
            scrollContainer.value.scrollLeft += e.deltaY;
        }
    }
};

const selectedOption = computed(() => {
    const list = resolvedOptions.value;
    return list.find(opt => opt.value === props.modelValue) || list[0] || {};
});

const selectOption = (value) => {
    emit('update:modelValue', value);
    isOpen.value = false;
};

const handleClickOutside = (event) => {
    if (dropdownRef.value && !dropdownRef.value.contains(event.target)) {
        isOpen.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});
</script>

<template>
    <div class="w-full sm:w-auto sm:max-w-full min-w-0">
        <!-- MODE MOBILE (Hamburger Menu) -->
        <div class="sm:hidden relative w-full" ref="dropdownRef">
            <button
                type="button"
                @click="isOpen = !isOpen"
                class="w-full flex items-center justify-between px-3.5 py-2.5 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 text-sm font-semibold text-gray-900 dark:text-white transition-all focus:outline-none focus:ring-2 focus:ring-primary-500"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <Menu :size="20" class="shrink-0 text-gray-600 dark:text-gray-300" />
                    <span class="truncate">{{ selectedOption?.label }}</span>
                    <span
                        v-if="selectedOption?.count !== undefined && selectedOption?.count !== null"
                        class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 text-[11px] font-bold font-mono rounded-full shrink-0 leading-none"
                        :class="[
                            selectedOption.badgeColor ? selectedOption.badgeColor : 'bg-gray-900 text-white dark:bg-white dark:text-gray-900',
                            selectedOption.pulse && selectedOption.count > 0 ? 'ring-2 ring-amber-400/50 shadow-xs' : ''
                        ]"
                    >
                        <span v-if="selectedOption.pulse && selectedOption.count > 0" class="w-1.5 h-1.5 rounded-full bg-amber-300 mr-1 animate-ping"></span>
                        {{ selectedOption.count }}
                    </span>
                </div>
                <div v-if="selectedOption?.icon" class="flex items-center justify-center text-gray-400 bg-gray-50 dark:bg-gray-700 rounded p-1">
                    <component :is="selectedOption.icon" :size="16" />
                </div>
            </button>

            <!-- Dropdown Menu items -->
            <Transition
                enter-active-class="transition duration-100 ease-out"
                enter-from-class="transform scale-95 opacity-0"
                enter-to-class="transform scale-100 opacity-100"
                leave-active-class="transition duration-75 ease-in"
                leave-from-class="transform scale-100 opacity-100"
                leave-to-class="transform scale-95 opacity-0"
            >
                <div
                    v-if="isOpen"
                    class="absolute left-0 right-0 mt-1.5 z-40 bg-white dark:bg-gray-800 rounded-lg shadow-xl border border-gray-200 dark:border-gray-700 py-1 overflow-hidden"
                >
                    <button
                        v-for="option in resolvedOptions"
                        :key="String(option.value)"
                        type="button"
                        @click="selectOption(option.value)"
                        class="w-full flex items-center justify-between px-3.5 py-2.5 text-xs font-medium transition-colors border-b border-gray-100 dark:border-gray-700/50 last:border-0"
                        :class="[
                            modelValue === option.value
                                ? 'bg-primary-50 dark:bg-primary-900/20 text-primary-600 dark:text-primary-400 font-bold'
                                : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50'
                        ]"
                    >
                        <div class="flex items-center gap-2.5 min-w-0">
                            <component v-if="option.icon" :is="option.icon" :size="16" class="shrink-0" :class="modelValue === option.value ? 'text-primary-600 dark:text-primary-400' : 'text-gray-400'" />
                            <span class="truncate">{{ option.label }}</span>
                        </div>

                        <div class="flex items-center gap-2 shrink-0 ml-2">
                            <span
                                v-if="option.count !== undefined && option.count !== null"
                                class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 text-[11px] font-bold font-mono rounded-full shrink-0 leading-none"
                                :class="[
                                    option.badgeColor ? option.badgeColor : (modelValue === option.value ? 'bg-primary-600 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300'),
                                    option.pulse && option.count > 0 ? 'ring-2 ring-amber-400/50 shadow-xs' : ''
                                ]"
                            >
                                <span v-if="option.pulse && option.count > 0" class="w-1.5 h-1.5 rounded-full bg-amber-300 mr-1 animate-ping"></span>
                                {{ option.count }}
                            </span>
                            <Check v-if="modelValue === option.value" :size="16" class="text-primary-600 dark:text-primary-400" />
                        </div>
                    </button>
                </div>
            </Transition>
        </div>

        <!-- MODE DESKTOP (Tab Switcher Bar dengan Drag-to-Scroll & Mousewheel) -->
        <div 
            ref="scrollContainer"
            @mousedown="startDrag"
            @mousemove="onDrag"
            @mouseup="stopDrag"
            @mouseleave="stopDrag"
            @wheel="handleWheel"
            class="hidden sm:flex items-center max-w-full overflow-x-auto no-scrollbar py-0.5 select-none cursor-grab active:cursor-grabbing"
        >
            <div class="inline-flex items-center p-1 bg-gray-100/90 dark:bg-gray-900/60 rounded-lg shadow-inner border border-gray-200/80 dark:border-gray-800 gap-1 shrink-0">
                <button
                    v-for="option in resolvedOptions"
                    :key="String(option.value)"
                    @click="handleOptionClick(option.value)"
                    type="button"
                    class="flex items-center justify-center transition-all duration-150 outline-none focus-visible:ring-2 focus-visible:ring-primary-500 whitespace-nowrap shrink-0"
                    :class="[
                        sizeClasses.button,
                        modelValue === option.value
                            ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-white shadow-xs ring-1 ring-gray-200/80 dark:ring-gray-700 font-bold'
                            : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100 hover:bg-gray-200/60 dark:hover:bg-gray-800/60 font-medium'
                    ]"
                >
                    <component v-if="option.icon" :is="option.icon" :size="sizeClasses.icon" class="shrink-0" />
                    <span>{{ option.label }}</span>

                    <!-- INDIKATOR BADGE SISA TUGAS BELUM SELESAI / COUNTER -->
                    <span 
                        v-if="option.count !== undefined && option.count !== null" 
                        class="ml-0.5 inline-flex items-center justify-center font-bold font-mono rounded-full shrink-0 leading-none transition-all"
                        :class="[
                            sizeClasses.badge,
                            option.badgeColor ? option.badgeColor : (modelValue === option.value ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300'),
                            option.pulse && option.count > 0 ? 'ring-2 ring-amber-400/50 shadow-xs' : ''
                        ]"
                    >
                        <span v-if="option.pulse && option.count > 0" class="w-1.5 h-1.5 rounded-full bg-amber-300 mr-1 animate-ping"></span>
                        {{ option.count }}
                    </span>
                </button>
            </div>
        </div>
    </div>
</template>
