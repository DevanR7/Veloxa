<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Badge from '@/Components/Badge.vue';
import { 
    Printer, Plus, Edit, Trash2, Star, RotateCcw, 
    FileText, CheckCircle2, ExternalLink, Sliders, AlertCircle,
    ClipboardCheck, Receipt, Truck, ShoppingBag, Check, Layers
} from 'lucide-vue-next';

const props = defineProps({
    activeModule: String,
    supportedModules: Array,
    templates: Array,
});

const moduleIcons = {
    'stock_opname': ClipboardCheck,
    'stock_card': Layers,
    'invoice': Receipt,
    'delivery_order': Truck,
    'purchase_order': ShoppingBag,
};

// Map supported modules to TabSwitcher options format
const moduleTabOptions = computed(() => {
    return (props.supportedModules || []).map(mod => ({
        value: mod.key,
        label: mod.label,
        icon: moduleIcons[mod.key] || FileText,
        count: mod.key === props.activeModule ? props.templates?.length : null,
    }));
});

const activeModuleInfo = computed(() => {
    return props.supportedModules?.find(m => m.key === props.activeModule) || null;
});

const activeModuleIcon = computed(() => {
    return moduleIcons[props.activeModule] || FileText;
});

const onModuleChange = (newModule) => {
    if (newModule !== props.activeModule) {
        router.visit(route('admin.print-templates.index', { module: newModule }));
    }
};

// Delete Modal State
const showDeleteModal = ref(false);
const templateToDelete = ref(null);
const isDeleting = ref(false);

const confirmDelete = (template) => {
    templateToDelete.value = template;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    if (!templateToDelete.value) return;
    isDeleting.value = true;
    router.delete(route('admin.print-templates.destroy', templateToDelete.value.id), {
        onSuccess: () => {
            showDeleteModal.value = false;
            templateToDelete.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        }
    });
};

// Reset Modal State (Rule 7: Amber Warning Dialog)
const showResetModal = ref(false);
const templateToReset = ref(null);
const isResetting = ref(false);

const confirmReset = (template) => {
    templateToReset.value = template;
    showResetModal.value = true;
};

const executeReset = () => {
    if (!templateToReset.value) return;
    isResetting.value = true;
    router.post(route('admin.print-templates.reset-default', templateToReset.value.id), {}, {
        onSuccess: () => {
            showResetModal.value = false;
            templateToReset.value = null;
        },
        onFinish: () => {
            isResetting.value = false;
        }
    });
};

// Set Default Modal State (Rule 7: Green Success / Confirmation Dialog)
const showSetDefaultModal = ref(false);
const templateToSetDefault = ref(null);
const isSettingDefault = ref(false);

const confirmSetDefault = (template) => {
    templateToSetDefault.value = template;
    showSetDefaultModal.value = true;
};

const executeSetDefault = () => {
    if (!templateToSetDefault.value) return;
    isSettingDefault.value = true;
    router.post(route('admin.print-templates.set-default', templateToSetDefault.value.id), {}, {
        onSuccess: () => {
            showSetDefaultModal.value = false;
            templateToSetDefault.value = null;
        },
        onFinish: () => {
            isSettingDefault.value = false;
        }
    });
};

const openPreview = (template) => {
    window.open(route('admin.print-templates.preview', template.id), '_blank');
};
</script>

<template>
    <Head title="Format Cetak Dokumen" />

    <AuthenticatedLayout>
        <!-- PAGE HEADER -->
        <PageHeader 
            title="Format Cetak Dokumen" 
            subtitle="Atur tata letak kertas, kop surat, visibilitas kolom tabel, dan tanda tangan dokumen cetak PDF."
        >
            <Link 
                v-if="$can('create-print-templates')" 
                :href="route('admin.print-templates.create', { module: activeModule })"
            >
                <PrimaryButton :icon="Plus" label="Tambah Varian Format" />
            </Link>
        </PageHeader>

        <!-- MAIN CARD WRAPPER -->
        <CardWrapper class="overflow-hidden">
            <!-- TOOLBAR: TABSWITCHER + DIVIDER + MODULE INFO (Rule 4 & 5) -->
            <div class="p-4 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 space-y-4 rounded-t-lg">
                <!-- Switcher Row: Flex-wrap tanpa horizontal scroll -->
                <div class="flex items-center">
                    <TabSwitcher 
                        :modelValue="activeModule" 
                        :options="moduleTabOptions" 
                        @update:modelValue="onModuleChange" 
                    />
                </div>
                
                <!-- Divider tipis -->
                <div class="border-t border-gray-150 dark:border-gray-800 -mx-4"></div>
                
                <!-- Filters / Info Row -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 pt-0.5">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-md bg-sky-50 dark:bg-sky-950/40 border border-sky-100 dark:border-sky-900/40 flex items-center justify-center text-sky-600 dark:text-sky-400 shrink-0">
                            <component :is="activeModuleIcon" :size="16" />
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-gray-900 dark:text-white">
                                {{ activeModuleInfo?.label }}
                            </h4>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                {{ activeModuleInfo?.description }}
                            </p>
                        </div>
                    </div>

                    <div class="text-xs font-medium text-slate-500 dark:text-slate-400 flex items-center gap-1.5 shrink-0">
                        <span>Total:</span>
                        <span class="px-2 py-0.5 rounded-md bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 font-bold text-gray-900 dark:text-white font-mono text-[11px]">
                            {{ templates.length }} Varian
                        </span>
                    </div>
                </div>
            </div>

            <!-- TEMPLATES GRID -->
            <div class="p-5">
                <div v-if="templates.length > 0" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    <div 
                        v-for="template in templates" 
                        :key="template.id"
                        class="bg-white dark:bg-gray-800 rounded-lg border transition-all duration-200 flex flex-col justify-between shadow-xs hover:shadow-sm"
                        :class="[
                            template.is_default 
                                ? 'border-sky-400 dark:border-sky-700 ring-1 ring-sky-500/20' 
                                : 'border-gray-200 dark:border-gray-700'
                        ]"
                    >
                        <!-- Card Content -->
                        <div class="p-4">
                            <div class="flex items-start justify-between gap-2.5 mb-2">
                                <div>
                                    <h4 class="font-bold text-sm text-gray-900 dark:text-white tracking-tight">
                                        {{ template.name }}
                                    </h4>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 line-clamp-2 leading-relaxed">
                                        {{ template.description || 'Tidak ada catatan deskripsi tambahan.' }}
                                    </p>
                                </div>
                                <span 
                                    v-if="template.is_default" 
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/30 dark:text-emerald-400 dark:border-emerald-800 shrink-0"
                                >
                                    <CheckCircle2 :size="11" />
                                    Default
                                </span>
                            </div>

                            <!-- Specification Metrics Grid (Data-Dense) -->
                            <div class="mt-3 pt-3 border-t border-gray-100 dark:border-gray-700/60 grid grid-cols-2 gap-2 text-xs">
                                <div class="bg-gray-50/60 dark:bg-gray-900/40 p-2 rounded-md border border-gray-100 dark:border-gray-800">
                                    <span class="text-[10px] text-gray-400 block">Kertas & Orientasi:</span>
                                    <span class="font-semibold text-gray-800 dark:text-gray-200 text-xs">
                                        {{ template.paper_size }} ({{ template.orientation === 'P' ? 'Portrait' : 'Landscape' }})
                                    </span>
                                </div>
                                <div class="bg-gray-50/60 dark:bg-gray-900/40 p-2 rounded-md border border-gray-100 dark:border-gray-800">
                                    <span class="text-[10px] text-gray-400 block">Batas Margin:</span>
                                    <span class="font-medium text-gray-800 dark:text-gray-200 text-xs font-mono">
                                        {{ template.margins?.top || 6 }}mm / {{ template.margins?.left || 6 }}mm
                                    </span>
                                </div>
                                <div class="bg-gray-50/60 dark:bg-gray-900/40 p-2 rounded-md border border-gray-100 dark:border-gray-800">
                                    <span class="text-[10px] text-gray-400 block">Kolom Tabel Aktif:</span>
                                    <span class="font-semibold text-sky-600 dark:text-sky-400 text-xs">
                                        {{ (template.columns_config || []).filter(c => c.visible !== false).length }} Kolom
                                    </span>
                                </div>
                                <div class="bg-gray-50/60 dark:bg-gray-900/40 p-2 rounded-md border border-gray-100 dark:border-gray-800">
                                    <span class="text-[10px] text-gray-400 block">Gaya Tinta Cetak:</span>
                                    <span class="font-medium text-gray-800 dark:text-gray-200 text-xs">
                                        {{ template.styling_config?.theme === 'classic' ? 'Klasik Lembut' : 'Ink-Saver' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Card Actions Footer -->
                        <div class="px-4 py-2.5 bg-gray-50/80 dark:bg-gray-850 border-t border-gray-100 dark:border-gray-700/60 rounded-b-lg flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5">
                                <button
                                    v-if="!template.is_default && $can('edit-print-templates')"
                                    @click="confirmSetDefault(template)"
                                    type="button"
                                    title="Jadikan Template Utama Bawaan"
                                    class="inline-flex items-center gap-1 px-2 py-1 text-xs font-medium text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100/60 dark:hover:bg-emerald-950/40 rounded-md transition-colors border border-emerald-200 dark:border-emerald-800/50"
                                >
                                    <Star :size="12" />
                                    Default
                                </button>
                                <button
                                    @click="openPreview(template)"
                                    type="button"
                                    title="Preview Dokumen PDF"
                                    class="inline-flex items-center gap-1 px-2 py-1 text-xs font-medium text-gray-700 dark:text-gray-300 hover:bg-white dark:hover:bg-gray-700 rounded-md transition-colors border border-gray-200 dark:border-gray-700"
                                >
                                    <ExternalLink :size="12" />
                                    Preview
                                </button>
                                <button
                                    v-if="$can('edit-print-templates')"
                                    @click="confirmReset(template)"
                                    type="button"
                                    title="Kembalikan ke standar sistem"
                                    class="p-1 text-gray-500 hover:text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-950/40 rounded-md transition-colors"
                                >
                                    <RotateCcw :size="13" />
                                </button>
                            </div>

                            <div class="flex items-center gap-1">
                                <Link
                                    v-if="$can('edit-print-templates')"
                                    :href="route('admin.print-templates.edit', template.id)"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-sky-700 dark:text-sky-300 bg-sky-50 dark:bg-sky-950/40 hover:bg-sky-100/80 rounded-md transition-colors border border-sky-200 dark:border-sky-800/50"
                                >
                                    <Edit :size="12" />
                                    Ubah
                                </Link>
                                <button
                                    v-if="!template.is_default && $can('delete-print-templates')"
                                    @click="confirmDelete(template)"
                                    type="button"
                                    title="Hapus Varian"
                                    class="p-1 text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-md transition-colors"
                                >
                                    <Trash2 :size="14" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="text-center py-12">
                    <div class="w-12 h-12 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-400 flex items-center justify-center mx-auto mb-3">
                        <FileText :size="24" />
                    </div>
                    <h4 class="font-bold text-sm text-gray-800 dark:text-gray-200">Belum Ada Varian Format</h4>
                    <p class="text-xs text-gray-500 mt-1 max-w-sm mx-auto">
                        Belum ada template cetak kustom untuk modul ini. Silakan buat varian format baru.
                    </p>
                </div>
            </div>
        </CardWrapper>

        <!-- DELETE CONFIRMATION BOTTOM SHEET (Rule 4 & Rule 7: Responsive Desktop Modal / Mobile BottomSheet) -->
        <BottomSheet 
            :show="showDeleteModal" 
            header="Hapus Varian Format" 
            maxWidth="30rem" 
            @close="showDeleteModal = false"
        >
            <div class="p-6 space-y-4">
                <!-- Top Semantic Icon & Title -->
                <div class="flex items-center gap-3 text-red-600 dark:text-red-400">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center shrink-0">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Hapus Varian Format?</h4>
                        <p class="text-xs text-gray-500">Tindakan ini permanen dan tidak dapat dibatalkan</p>
                    </div>
                </div>

                <!-- Middle Risk Description -->
                <div class="p-3.5 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800/50 rounded-lg text-xs text-red-800 dark:text-red-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertCircle :size="14" class="shrink-0" />
                        Konfirmasi Penghapusan:
                    </p>
                    <p>
                        Apakah Anda yakin ingin menghapus varian format <strong>"{{ templateToDelete?.name }}"</strong>? Dokumen fisik yang dicetak selanjutnya tidak akan lagi dapat menggunakan format tata letak ini.
                    </p>
                </div>

                <!-- Bottom Actions -->
                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" :disabled="isDeleting" />
                    <PrimaryButton 
                        label="Ya, Hapus Varian" 
                        :icon="Trash2" 
                        :isLoading="isDeleting" 
                        @click="executeDelete" 
                        severity="danger" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- RESET CONFIRMATION BOTTOM SHEET (Rule 7: Amber Warning Dialog) -->
        <BottomSheet 
            :show="showResetModal" 
            header="Reset Rekomendasi Standar" 
            maxWidth="30rem" 
            @close="showResetModal = false"
        >
            <div class="p-6 space-y-4">
                <!-- Top Semantic Icon & Title -->
                <div class="flex items-center gap-3 text-amber-600 dark:text-amber-400">
                    <div class="w-10 h-10 rounded-full bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center shrink-0">
                        <RotateCcw :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Reset Konfigurasi Template?</h4>
                        <p class="text-xs text-gray-500">Mengembalikan tata letak ke konfigurasi standar sistem</p>
                    </div>
                </div>

                <!-- Middle Risk Description -->
                <div class="p-3.5 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50 rounded-lg text-xs text-amber-800 dark:text-amber-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertCircle :size="14" class="shrink-0" />
                        Perhatian:
                    </p>
                    <p>
                        Konfigurasi tata letak pada <strong>"{{ templateToReset?.name }}"</strong> akan ditimpa dengan pengaturan margin hemat kertas, ukuran font optimal (6.8pt), dan hairline border (0.08pt) bawaan sistem.
                    </p>
                </div>

                <!-- Bottom Actions -->
                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showResetModal = false" :disabled="isResetting" />
                    <PrimaryButton 
                        label="Ya, Kembalikan ke Standar" 
                        :icon="RotateCcw" 
                        :isLoading="isResetting" 
                        @click="executeReset" 
                        severity="warn" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- SET DEFAULT CONFIRMATION BOTTOM SHEET (Rule 7: Green Success / Confirmation Dialog) -->
        <BottomSheet 
            :show="showSetDefaultModal" 
            header="Jadikan Template Bawaan (Default)" 
            maxWidth="30rem" 
            @close="showSetDefaultModal = false"
        >
            <div class="p-6 space-y-4">
                <!-- Top Semantic Icon & Title -->
                <div class="flex items-center gap-3 text-emerald-600 dark:text-emerald-400">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center shrink-0">
                        <Star :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Jadikan Template Bawaan?</h4>
                        <p class="text-xs text-gray-500">Format ini akan otomatis menjadi pilihan utama saat mencetak</p>
                    </div>
                </div>

                <!-- Middle Risk / Confirmation Description -->
                <div class="p-3.5 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/50 rounded-lg text-xs text-emerald-800 dark:text-emerald-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <CheckCircle2 :size="14" class="shrink-0" />
                        Konfirmasi Format Bawaan:
                    </p>
                    <p>
                        Apakah Anda ingin menetapkan <strong>"{{ templateToSetDefault?.name }}"</strong> sebagai format bawaan modul <strong>{{ activeModuleInfo?.label }}</strong>? Semua cetakan dokumen fisik ke depan akan otomatis menggunakan format ini kecuali dipilih varian lain.
                    </p>
                </div>

                <!-- Bottom Actions -->
                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showSetDefaultModal = false" :disabled="isSettingDefault" />
                    <PrimaryButton 
                        label="Ya, Jadikan Default" 
                        :icon="Star" 
                        :isLoading="isSettingDefault" 
                        @click="executeSetDefault" 
                        severity="success" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
