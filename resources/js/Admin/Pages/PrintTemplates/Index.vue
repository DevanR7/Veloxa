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
import PrintTemplateCard from './Partials/PrintTemplateCard.vue';
import { 
    Plus, RotateCcw, Trash2, Star,
    FileText, CheckCircle2, AlertCircle,
    ClipboardCheck, Receipt, Truck, ShoppingBag, Layers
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
            <div class="p-4 border-b border-slate-150 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30 space-y-4 rounded-t-md">
                <!-- Switcher Row: Flex-wrap tanpa horizontal scroll (Rule 5) -->
                <div class="flex items-center">
                    <TabSwitcher 
                        :modelValue="activeModule" 
                        :options="moduleTabOptions" 
                        @update:modelValue="onModuleChange" 
                    />
                </div>
                
                <!-- Divider tipis -->
                <div class="border-t border-slate-150 dark:border-slate-800 -mx-4"></div>
                
                <!-- Filters / Info Row -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 pt-0.5">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-md bg-sky-50 dark:bg-sky-950/40 border border-sky-100 dark:border-sky-900/40 flex items-center justify-center text-sky-600 dark:text-sky-400 shrink-0">
                            <component :is="activeModuleIcon" :size="16" />
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-slate-900 dark:text-white">
                                {{ activeModuleInfo?.label }}
                            </h4>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                {{ activeModuleInfo?.description }}
                            </p>
                        </div>
                    </div>

                    <div class="text-xs font-medium text-slate-500 dark:text-slate-400 flex items-center gap-1.5 shrink-0">
                        <span>Total Varian:</span>
                        <span class="px-2 py-0.5 rounded-md bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold text-slate-900 dark:text-white font-mono text-[11px]">
                            {{ templates.length }} Varian
                        </span>
                    </div>
                </div>
            </div>

            <!-- TEMPLATES GRID -->
            <div class="p-5">
                <div v-if="templates.length > 0" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    <PrintTemplateCard 
                        v-for="template in templates" 
                        :key="template.id"
                        :template="template"
                        @set-default="confirmSetDefault"
                        @preview="openPreview"
                        @reset="confirmReset"
                        @delete="confirmDelete"
                    />
                </div>

                <!-- Empty State (Modern Classic ERP) -->
                <div v-else class="text-center py-12">
                    <div class="w-12 h-12 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mx-auto mb-3">
                        <FileText :size="24" />
                    </div>
                    <h4 class="font-bold text-sm text-slate-800 dark:text-slate-200">Belum Ada Varian Format</h4>
                    <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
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
