<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import ProgressBar from 'primevue/progressbar';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';

// Mengimpor ikon dari Lucide
import { 
    Package, Users, Download, UploadCloud, CheckCircle2, 
    AlertTriangle, Loader2, ShieldAlert, FileSpreadsheet, 
    HelpCircle, RefreshCw, XCircle, Lock, Copy, Check
} from 'lucide-vue-next';

// Mengimpor Komponen Standar Veloxa
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardHeader from '@/Components/Card/CardHeader.vue';
import FileInput from '@/Components/Form/FileInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Badge from '@/Components/Badge.vue';

// Active Tab State: 'products' | 'clients'
const activeTab = ref('products');

const tabOptions = [
    { label: 'Import Master Produk', value: 'products', icon: Package },
    { label: 'Import Master Klien', value: 'clients', icon: Users },
];

// Form File States
const selectedFile = ref(null);
const fileError = ref('');

// Reset file input when switching tabs
watch(activeTab, () => {
    selectedFile.value = null;
    fileError.value = '';
});

// Batch Import Modal & Engine States
const isUploading = ref(false);
const isImporting = ref(false);
const importFinished = ref(false);
const importType = ref('products'); // 'products' | 'clients'
const fileName = ref('');
const tempId = ref('');
const totalRows = ref(0);
const processedRows = ref(0);
const currentChunk = ref(0);
const totalChunks = ref(0);
const chunkSize = ref(50);
const generalError = ref('');
const navigationWarningNotice = ref(false);
const copiedErrorLog = ref(false);

const stats = ref({
    inserted: 0,
    updated: 0,
    failed: 0,
});

const errorLog = ref([]);

// Copy Error Log to Clipboard
const copyErrorLog = () => {
    if (errorLog.value.length === 0) return;
    const textToCopy = errorLog.value.join('\n');
    
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(textToCopy).then(() => {
            copiedErrorLog.value = true;
            setTimeout(() => {
                copiedErrorLog.value = false;
            }, 3000);
        }).catch(() => fallbackCopy(textToCopy));
    } else {
        fallbackCopy(textToCopy);
    }
};

const fallbackCopy = (text) => {
    const textArea = document.createElement('textarea');
    textArea.value = text;
    textArea.style.top = "0";
    textArea.style.left = "0";
    textArea.style.position = "fixed";
    
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    
    try {
        document.execCommand('copy');
        copiedErrorLog.value = true;
        setTimeout(() => {
            copiedErrorLog.value = false;
        }, 3000);
    } catch (err) {
        console.error('Fallback: Oops, unable to copy', err);
    }
    
    document.body.removeChild(textArea);
};

// Inertia Router Navigation Guard (Clean in-app guard without native browser alert popup)
let unregisterRouterGuard = null;

const handleBeforeUnload = (e) => {
    if (isImporting.value && !importFinished.value) {
        e.preventDefault();
        e.returnValue = 'Proses import data sedang berlangsung! Harap tidak menutup browser hingga selesai.';
        return e.returnValue;
    }
};

onMounted(() => {
    unregisterRouterGuard = router.on('before', (event) => {
        if (isImporting.value && !importFinished.value) {
            event.preventDefault();
            navigationWarningNotice.value = true;
            setTimeout(() => {
                navigationWarningNotice.value = false;
            }, 5000);
        }
    });

    window.addEventListener('beforeunload', handleBeforeUnload);
});

onUnmounted(() => {
    if (unregisterRouterGuard) unregisterRouterGuard();
    window.removeEventListener('beforeunload', handleBeforeUnload);
});

// Calculate Percentage Progress
const progressPercentage = computed(() => {
    if (totalRows.value === 0) return 0;
    const pct = Math.round((processedRows.value / totalRows.value) * 100);
    return Math.min(pct, 100);
});

// Open Help Drawer
const openHelpDrawer = () => {
    window.dispatchEvent(new CustomEvent('open-admin-help'));
};

// Start Upload & Preview Process
const startImport = async () => {
    if (!selectedFile.value) return;

    const type = activeTab.value;
    fileError.value = '';
    generalError.value = '';
    navigationWarningNotice.value = false;
    copiedErrorLog.value = false;
    isUploading.value = true;
    importType.value = type;
    fileName.value = selectedFile.value.name;
    
    // Reset stats & log
    stats.value = { inserted: 0, updated: 0, failed: 0 };
    errorLog.value = [];
    processedRows.value = 0;
    currentChunk.value = 0;
    totalRows.value = 0;
    totalChunks.value = 0;
    importFinished.value = false;

    const formData = new FormData();
    formData.append('file', selectedFile.value);
    formData.append('type', type);

    try {
        const previewRes = await axios.post(route('admin.migration.upload-preview'), formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });

        if (previewRes.data.status === 'success') {
            tempId.value = previewRes.data.temp_id;
            totalRows.value = previewRes.data.total_rows;
            totalChunks.value = previewRes.data.total_chunks;
            chunkSize.value = previewRes.data.chunk_size;

            isUploading.value = false;
            isImporting.value = true;

            // Execute Sequential Chunk Loop
            await runChunkLoop();
        }
    } catch (err) {
        isUploading.value = false;
        fileError.value = err.response?.data?.message || 'Gagal mengunggah file. Pastikan format file Excel sesuai template.';
    }
};

// Sequential Chunk Execution Loop
const runChunkLoop = async () => {
    for (let chunkIdx = 0; chunkIdx < totalChunks.value; chunkIdx++) {
        currentChunk.value = chunkIdx + 1;

        try {
            const chunkRes = await axios.post(route('admin.migration.process-chunk'), {
                temp_id: tempId.value,
                chunk_index: chunkIdx,
                chunk_size: chunkSize.value,
            });

            if (chunkRes.data.status === 'success') {
                processedRows.value = chunkRes.data.processed_rows;
                
                if (chunkRes.data.stats) {
                    stats.value.inserted += chunkRes.data.stats.inserted || 0;
                    stats.value.updated += chunkRes.data.stats.updated || 0;
                    stats.value.failed += chunkRes.data.stats.failed || 0;
                }

                if (chunkRes.data.errors && chunkRes.data.errors.length > 0) {
                    errorLog.value.push(...chunkRes.data.errors);
                }

                if (chunkRes.data.is_finished) {
                    break;
                }
            }
        } catch (err) {
            generalError.value = err.response?.data?.message || `Gagal memproses batch #${chunkIdx + 1}.`;
            stats.value.failed += (totalRows.value - processedRows.value);
            break;
        }
    }

    importFinished.value = true;
};

// Close & Refresh Page upon completion
const finishAndReload = () => {
    isImporting.value = false;
    importFinished.value = false;
    selectedFile.value = null;
    router.reload({ preserveScroll: true });
};
</script>

<template>
    <Head title="Migrasi Data (Excel)" />

    <AuthenticatedLayout>
        <!-- Page Header -->
        <PageHeader 
            title="Terowongan Migrasi Data (Excel)" 
            subtitle="Fasilitas impor data massal Produk & Klien dengan pemrosesan batch bertahap (buffering) tanpa batas ukuran baris."
        />

        <!-- Main Layout Split: 2 Columns Left (Unified Form Card with Tabs) + 1 Column Right (Guidance/Checklist) -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-6 items-start">
            
            <!-- LEFT SECTION (lg:col-span-2): UNIFIED FORM CARD WITH TAB SWITCHER -->
            <div class="lg:col-span-2">
                <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-250 dark:border-gray-800 overflow-hidden">
                    
                    <!-- TAB SWITCHER HEADER (DESIGN.MD RULE 4 & 5) -->
                    <div class="p-4 bg-gray-50/70 dark:bg-gray-800/40">
                        <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    </div>

                    <!-- DIVIDER LINE -->
                    <div class="border-t border-gray-200 dark:border-gray-800"></div>

                    <!-- ACTIVE FORM SECTION -->
                    <div class="p-6 space-y-6">
                        
                        <!-- Header Banner for Selected Tab -->
                        <div class="flex items-center gap-3 pb-4 border-b border-gray-150 dark:border-gray-800">
                            <div 
                                class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 border"
                                :class="activeTab === 'products' ? 'bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 border-sky-200 dark:border-sky-900/40' : 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border-emerald-200 dark:border-emerald-900/40'"
                            >
                                <Package v-if="activeTab === 'products'" :size="24" :stroke-width="2.2" />
                                <Users v-else :size="24" :stroke-width="2.2" />
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-900 dark:text-white text-base">
                                    {{ activeTab === 'products' ? 'Import Master Produk' : 'Import Master Klien' }}
                                </h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ activeTab === 'products' ? 'Unggah katalog produk, harga jual/beli, kategori, merek, unit & stok awal.' : 'Unggah data pelanggan, alamat bisnis, kontak PIC, email & plafon kredit.' }}
                                </p>
                            </div>
                        </div>

                        <!-- Step 1: Download Template -->
                        <div class="bg-gray-50/80 dark:bg-gray-800/50 p-4 rounded-xl border border-gray-200/80 dark:border-gray-800 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 flex items-center gap-1.5">
                                    <span class="w-5 h-5 rounded-full bg-slate-900 text-white dark:bg-white dark:text-slate-900 flex items-center justify-center text-[10px] font-black">1</span>
                                    Unduh Format Template Excel
                                </span>
                                <Badge variant="info">Format Resmi Veloxa</Badge>
                            </div>
                            <p class="text-xs text-gray-600 dark:text-gray-400">
                                Pastikan Anda menggunakan file template resmi agar nama header kolom dan struktur data teridentifikasi otomatis oleh mesin sistem.
                            </p>
                            <a :href="route('admin.migration.template', activeTab)" class="block pt-1">
                                <SecondaryButton 
                                    :label="activeTab === 'products' ? 'Download Template Produk (.xlsx)' : 'Download Template Klien (.xlsx)'" 
                                    :icon="Download" 
                                    class="w-full justify-center" 
                                />
                            </a>
                        </div>

                        <!-- Step 2: Upload File -->
                        <div class="bg-gray-50/80 dark:bg-gray-800/50 p-4 rounded-xl border border-gray-200/80 dark:border-gray-800 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 flex items-center gap-1.5">
                                    <span class="w-5 h-5 rounded-full bg-slate-900 text-white dark:bg-white dark:text-slate-900 flex items-center justify-center text-[10px] font-black">2</span>
                                    Unggah File Data Excel (.xlsx / .xls)
                                </span>
                                <span class="text-[11px] text-gray-400 font-mono">Maksimal 10MB</span>
                            </div>

                            <form @submit.prevent="startImport" class="flex flex-col gap-3.5">
                                <FileInput 
                                    v-model="selectedFile" 
                                    accept=".xlsx, .xls"
                                    helpText="Lepaskan file Excel (.xlsx / .xls) di sini atau klik Pilih File."
                                    :errorMessage="fileError"
                                    :disabled="isUploading || isImporting"
                                />
                                
                                <PrimaryButton 
                                    type="submit" 
                                    :label="activeTab === 'products' ? 'Mulai Import Produk Massal' : 'Mulai Import Klien Massal'" 
                                    :icon="isUploading ? Loader2 : UploadCloud" 
                                    :severity="activeTab === 'products' ? 'primary' : 'success'"
                                    :isLoading="isUploading"
                                    :disabled="!selectedFile || isUploading || isImporting"
                                    class="w-full justify-center py-3" 
                                />
                            </form>
                        </div>

                    </div>
                </div>
            </div>

            <!-- RIGHT SECTION (lg:col-span-1): GUIDANCE & CHECKLIST CARD -->
            <div class="space-y-6">
                <CardWrapper>
                    <CardHeader title="Panduan & Ketentuan" description="Logika & Auto-handling Sistem">
                        <template #icon>
                            <div class="w-8 h-8 rounded-lg bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 flex items-center justify-center border border-sky-100 dark:border-sky-900/40 shrink-0">
                                <FileSpreadsheet :size="18" />
                            </div>
                        </template>
                    </CardHeader>

                    <div class="p-5 space-y-4 text-xs leading-relaxed text-gray-700 dark:text-gray-300">
                        <div class="space-y-3">
                            <div class="flex items-start gap-2.5">
                                <CheckCircle2 :size="16" class="text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" />
                                <span><b class="text-gray-900 dark:text-white">Pencegahan Duplikasi:</b> Jika Kode/Nama data sudah terdaftar, sistem melakukan <b>UPDATE</b> otomatis tanpa membuat data ganda.</span>
                            </div>

                            <div class="flex items-start gap-2.5">
                                <CheckCircle2 :size="16" class="text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" />
                                <span><b class="text-gray-900 dark:text-white">Smart Auto-Create:</b> Kategori, Merek, Unit, atau Pemasok baru pada file Excel yang belum ada di database akan dibuatkan otomatis.</span>
                            </div>

                            <div class="flex items-start gap-2.5">
                                <CheckCircle2 :size="16" class="text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" />
                                <span><b class="text-gray-900 dark:text-white">Fallback Status `is_active`:</b> Produk baru yang dikosongkan statusnya otomatis diisi <b class="text-emerald-700 dark:text-emerald-300">true (Aktif)</b>. Saat update, status lama dipertahankan.</span>
                            </div>

                            <div class="flex items-start gap-2.5">
                                <CheckCircle2 :size="16" class="text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" />
                                <span><b class="text-gray-900 dark:text-white">Isolasi Stok Cabang:</b> Stok awal hasil impor otomatis dialokasikan ke cabang pengimpor.</span>
                            </div>
                        </div>

                        <div class="p-3.5 bg-amber-50/70 dark:bg-amber-950/30 rounded-xl border border-amber-200/80 dark:border-amber-900/40 space-y-1 text-amber-900 dark:text-amber-300">
                            <div class="flex items-center gap-1.5 font-bold text-amber-800 dark:text-amber-400 text-xs">
                                <AlertTriangle :size="14" />
                                <span>Mekanisme Buffering Lock</span>
                            </div>
                            <p class="text-[11px] leading-relaxed text-amber-800/90 dark:text-amber-300/90">
                                Impor diproses dalam pecahan batch 50 baris per siklus. Selama proses berlangsung, layar akan terkunci untuk mencegah bentrok transaksi.
                            </p>
                        </div>

                        <button 
                            @click="openHelpDrawer" 
                            type="button" 
                            class="w-full flex items-center justify-center gap-2 py-2.5 px-3 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-lg transition-colors text-xs shadow-sm cursor-pointer"
                        >
                            <HelpCircle :size="16" />
                            Buka Ensiklopedia Panduan Lengkap
                        </button>
                    </div>
                </CardWrapper>
            </div>

        </div>

        <!-- LOCKED BUFFERING IMPORT PROGRESS MODAL OVERLAY -->
        <Teleport to="body">
            <transition
                enter-active-class="ease-out duration-300"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="ease-in duration-200"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div 
                    v-if="isImporting" 
                    class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-sm select-none"
                    aria-modal="true"
                    role="dialog"
                >
                    <div class="w-full max-w-xl bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200/80 dark:border-slate-800 overflow-hidden transform transition-all relative">
                        
                        <!-- Clean In-App Navigation Lock Toast Notice -->
                        <transition
                            enter-active-class="ease-out duration-200"
                            enter-from-class="-translate-y-4 opacity-0"
                            enter-to-class="translate-y-0 opacity-100"
                            leave-active-class="ease-in duration-150"
                            leave-from-class="translate-y-0 opacity-100"
                            leave-to-class="-translate-y-4 opacity-0"
                        >
                            <div v-if="navigationWarningNotice" class="absolute top-3 left-3 right-3 z-50 bg-amber-500 text-white p-3 rounded-xl shadow-lg flex items-center gap-2.5 text-xs font-bold animate-bounce">
                                <ShieldAlert :size="18" class="shrink-0" />
                                <span>Navigasi Dikunci: Harap tunggu hingga seluruh batch selesai diproses sebelum meninggalkan halaman.</span>
                            </div>
                        </transition>

                        <!-- Modal Header -->
                        <div class="bg-slate-900 dark:bg-slate-950 px-6 py-5 text-white flex items-center justify-between border-b border-slate-800">
                            <div class="flex items-center gap-3.5">
                                <div class="w-10 h-10 rounded-xl bg-sky-500/20 text-sky-400 flex items-center justify-center border border-sky-500/30 shrink-0">
                                    <RefreshCw v-if="!importFinished" :size="20" class="animate-spin text-sky-400" />
                                    <CheckCircle2 v-else :size="20" class="text-emerald-400" />
                                </div>
                                <div>
                                    <h3 class="font-black text-base tracking-tight text-white">
                                        {{ !importFinished ? 'Proses Import Data Sedang Berlangsung' : 'Proses Import Data Selesai!' }}
                                    </h3>
                                    <p class="text-xs text-slate-400 font-mono truncate max-w-xs mt-0.5">
                                        {{ fileName }} ({{ importType === 'products' ? 'Master Produk' : 'Master Klien' }})
                                    </p>
                                </div>
                            </div>
                            
                            <div class="flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold shrink-0" :class="!importFinished ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30' : 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30'">
                                <Lock v-if="!importFinished" :size="13" />
                                <span>{{ !importFinished ? 'Layar Terkunci' : 'Selesai' }}</span>
                            </div>
                        </div>

                        <!-- Modal Body -->
                        <div class="p-6 space-y-6">
                            
                            <!-- Progress Bar Container -->
                            <div class="space-y-2">
                                <div class="flex items-center justify-between text-xs font-bold">
                                    <span class="text-gray-700 dark:text-gray-300 flex items-center gap-2">
                                        <span>Progres Pemrosesan</span>
                                        <span class="text-[11px] font-mono text-gray-500 dark:text-gray-400">({{ processedRows }} / {{ totalRows }} baris)</span>
                                    </span>
                                    <span class="text-sky-600 dark:text-sky-400 font-mono text-sm font-black">{{ progressPercentage }}%</span>
                                </div>
                                
                                <ProgressBar :value="progressPercentage" :showValue="false" style="height: 12px;" class="!bg-gray-100 dark:!bg-gray-800 rounded-full" />
                                
                                <div class="flex items-center justify-between text-[11px] text-gray-500 dark:text-gray-400">
                                    <span>Batch {{ currentChunk }} dari {{ totalChunks }} (Ukuran Chunk: {{ chunkSize }} baris)</span>
                                    <span v-if="!importFinished" class="text-amber-600 dark:text-amber-400 font-bold animate-pulse">Memproses data...</span>
                                    <span v-else class="text-emerald-600 dark:text-emerald-400 font-bold">Pemrosesan 100% Selesai</span>
                                </div>
                            </div>

                            <!-- Live Statistics Grid -->
                            <div class="grid grid-cols-3 gap-3 text-center">
                                <div class="bg-emerald-50/80 dark:bg-emerald-950/40 p-3.5 rounded-xl border border-emerald-200/80 dark:border-emerald-900/50">
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Data Baru</span>
                                    <span class="text-2xl font-black text-emerald-800 dark:text-emerald-300 font-mono mt-0.5 block">{{ stats.inserted }}</span>
                                </div>

                                <div class="bg-sky-50/80 dark:bg-sky-950/40 p-3.5 rounded-xl border border-sky-200/80 dark:border-sky-900/50">
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-sky-700 dark:text-sky-400">Diperbarui</span>
                                    <span class="text-2xl font-black text-sky-800 dark:text-sky-300 font-mono mt-0.5 block">{{ stats.updated }}</span>
                                </div>

                                <div class="bg-rose-50/80 dark:bg-rose-950/40 p-3.5 rounded-xl border border-rose-200/80 dark:border-rose-900/50">
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-rose-700 dark:text-rose-400">Gagal</span>
                                    <span class="text-2xl font-black text-rose-800 dark:text-rose-300 font-mono mt-0.5 block">{{ stats.failed }}</span>
                                </div>
                            </div>

                            <!-- Lock Warning / Status Notice -->
                            <div v-if="!importFinished" class="p-3.5 bg-amber-50/80 dark:bg-amber-950/40 rounded-xl border border-amber-200/80 dark:border-amber-900/50 flex items-start gap-2.5 text-xs text-amber-900 dark:text-amber-300">
                                <ShieldAlert :size="16" class="text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
                                <div class="leading-relaxed text-[11px]">
                                    <b>Penting:</b> Harap tidak berpindah halaman atau menutup browser sebelum seluruh batch selesai diproses demi keamanan transaksi data.
                                </div>
                            </div>

                            <div v-else-if="generalError" class="p-3.5 bg-rose-50/80 dark:bg-rose-950/40 rounded-xl border border-rose-200/80 dark:border-rose-900/50 flex items-start gap-2.5 text-xs text-rose-900 dark:text-rose-300">
                                <XCircle :size="16" class="text-rose-600 dark:text-rose-400 shrink-0 mt-0.5" />
                                <div class="leading-relaxed text-[11px]">
                                    <b>Terjadi Kendala:</b> {{ generalError }}
                                </div>
                            </div>

                            <!-- Row Errors Breakdown with Copy Button -->
                            <div v-if="errorLog.length > 0" class="space-y-2.5 pt-2 border-t border-gray-150 dark:border-gray-800">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-xs font-bold text-rose-600 dark:text-rose-400 flex items-center gap-1.5">
                                        <AlertTriangle :size="15" /> Catatan Baris Gagal ({{ errorLog.length }} Baris):
                                    </h4>
                                    
                                    <!-- COPY ERROR LOG BUTTON -->
                                    <button 
                                        @click="copyErrorLog" 
                                        type="button" 
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-lg border transition-all cursor-pointer shadow-sm"
                                        :class="copiedErrorLog ? 'bg-emerald-600 border-emerald-600 text-white dark:bg-emerald-500 dark:border-emerald-500' : 'bg-gray-100 dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700'"
                                    >
                                        <Check v-if="copiedErrorLog" :size="13" />
                                        <Copy v-else :size="13" />
                                        <span>{{ copiedErrorLog ? 'Berhasil Disalin!' : 'Salin Log Error' }}</span>
                                    </button>
                                </div>

                                <div class="max-h-36 overflow-y-auto bg-slate-900 text-slate-200 p-3.5 rounded-xl text-[11px] font-mono space-y-1.5 border border-slate-800 custom-scrollbar select-text">
                                    <div v-for="(err, idx) in errorLog" :key="idx" class="text-rose-400 leading-relaxed">
                                        • {{ err }}
                                    </div>
                                </div>
                            </div>

                        </div>

                        <!-- Modal Footer -->
                        <div class="bg-gray-50/80 dark:bg-slate-950/60 px-6 py-4 border-t border-gray-200 dark:border-slate-800 flex justify-end">
                            <button 
                                v-if="importFinished"
                                @click="finishAndReload"
                                type="button"
                                class="px-5 py-2.5 bg-slate-900 hover:bg-black text-white dark:bg-white dark:hover:bg-slate-100 dark:text-slate-900 font-bold rounded-xl text-xs transition-all shadow-md flex items-center gap-2 cursor-pointer"
                            >
                                <CheckCircle2 :size="16" />
                                Selesai & Muat Ulang Halaman
                            </button>
                            <div v-else class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-2 font-medium">
                                <Loader2 :size="14" class="animate-spin text-sky-500" />
                                <span>Menunggu pemrosesan seluruh batch...</span>
                            </div>
                        </div>

                    </div>
                </div>
            </transition>
        </Teleport>
    </AuthenticatedLayout>
</template>
