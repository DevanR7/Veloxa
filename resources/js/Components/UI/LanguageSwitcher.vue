<script setup>
import { ref, computed } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import { Globe, Check, ChevronDown } from 'lucide-vue-next';

const page = usePage();
const isOpen = ref(false);

const currentLocale = computed(() => page.props.locale || 'id');

const languages = [
    { 
        code: 'id', 
        name: 'Bahasa Indonesia', 
        flag: '🇮🇩', 
        short: 'ID',
        svg: `<svg class="w-4 h-3 rounded-xs shadow-xs object-cover" viewBox="0 0 640 480"><path fill="#e70011" d="M0 0h640v240H0z"/><path fill="#ffffff" d="M0 240h640v240H0z"/></svg>`
    },
    { 
        code: 'en', 
        name: 'English (US)', 
        flag: '🇺🇸', 
        short: 'EN',
        svg: `<svg class="w-4 h-3 rounded-xs shadow-xs object-cover" viewBox="0 0 640 480"><path fill="#bd3d44" d="M0 0h640v480H0z"/><path stroke="#fff" stroke-width="37" d="M0 55.5h640M0 130h640M0 203.5h640M0 277h640M0 350.5h640M0 424h640"/><path fill="#192f5d" d="M0 0h288v258.5H0z"/></svg>`
    },
];

const selectedLang = computed(() => {
    return languages.find((l) => l.code === currentLocale.value) || languages[0];
});

const switchLanguage = (code) => {
    isOpen.value = false;
    if (code === currentLocale.value) return;

    router.post('/locale', { locale: code }, {
        preserveScroll: true,
        preserveState: false,
    });
};
</script>

<template>
    <div class="relative inline-block text-left">
        <!-- Toggle Button -->
        <button
            @click="isOpen = !isOpen"
            type="button"
            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-semibold tracking-wide transition-all duration-200 border border-slate-200 dark:border-slate-700 bg-white/80 dark:bg-slate-800/80 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/60 shadow-sm hover:shadow focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
        >
            <Globe class="w-3.5 h-3.5 text-indigo-500 dark:text-indigo-400" />
            <span class="inline-flex items-center gap-1.5 text-xs font-semibold">
                <span v-html="selectedLang.svg" class="inline-flex shrink-0"></span>
                <span>{{ selectedLang.short }}</span>
            </span>
            <ChevronDown class="w-3.5 h-3.5 opacity-60 transition-transform duration-200" :class="{ 'rotate-180': isOpen }" />
        </button>

        <!-- Backdrop -->
        <div
            v-if="isOpen"
            @click="isOpen = false"
            class="fixed inset-0 z-40 bg-transparent"
        ></div>

        <!-- Dropdown Menu -->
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
                class="absolute right-0 z-50 mt-2 w-48 rounded-xl shadow-xl bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/80 py-1.5 ring-1 ring-black/5 divide-y divide-slate-100 dark:divide-slate-700/50"
            >
                <div class="px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                    Pilih Bahasa / Language
                </div>
                <div class="py-1">
                    <button
                        v-for="lang in languages"
                        :key="lang.code"
                        @click="switchLanguage(lang.code)"
                        class="w-full flex items-center justify-between px-3 py-2 text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors"
                        :class="{ 'bg-indigo-50/70 dark:bg-indigo-950/30 text-indigo-600 dark:text-indigo-400 font-semibold': lang.code === currentLocale }"
                    >
                        <div class="flex items-center gap-2.5">
                            <span v-html="lang.svg" class="inline-flex shrink-0"></span>
                            <span>{{ lang.name }}</span>
                        </div>
                        <Check v-if="lang.code === currentLocale" class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400" />
                    </button>
                </div>
            </div>
        </Transition>
    </div>
</template>

