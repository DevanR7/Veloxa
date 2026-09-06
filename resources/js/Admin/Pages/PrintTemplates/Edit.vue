<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import { useToast } from 'primevue/usetoast';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import SignaturePadModal from '@/Components/Form/SignaturePadModal.vue';
import { 
    Save, ExternalLink, FileText, Sparkles, 
    Columns3, Stamp, Palette, Trash2, AlertCircle 
} from 'lucide-vue-next';

// Modular Tab Partials
import TabPaperMargins from './Partials/TabPaperMargins.vue';
import TabHeaderKop from './Partials/TabHeaderKop.vue';
import TabColumns from './Partials/TabColumns.vue';
import TabSignatures from './Partials/TabSignatures.vue';
import TabStyling from './Partials/TabStyling.vue';

const toast = useToast();

const props = defineProps({
    template: {
        type: Object,
        required: true,
    },
    moduleInfo: Object,
    availableColumns: Array,
    paperOptions: Array,
});

const activeTab = ref('kertas');

// Helper to ensure signature and stamp schema
const initFooterConfig = (cfg) => {
    const config = JSON.parse(JSON.stringify(cfg || {}));
    if (!config.company_stamp) {
        config.company_stamp = {
            image_path: null,
            width: 28,
            opacity: 85,
        };
    }
    
    // Normalisasi opasitas: jika tersimpan sebagai desimal 0.0 - 1.0 (misal 0.85), ubah ke integer persen (85)
    let stampOpacity = config.company_stamp.opacity;
    if (stampOpacity !== undefined && stampOpacity !== null) {
        if (Number(stampOpacity) <= 1.0 && Number(stampOpacity) > 0) {
            stampOpacity = Math.round(Number(stampOpacity) * 100);
        }
    } else {
        stampOpacity = 85;
    }
    config.company_stamp.opacity = Number(stampOpacity) || 85;

    if (config.company_stamp.width === undefined || !config.company_stamp.width) {
        config.company_stamp.width = 28;
    }

    if (!config.signatures || !Array.isArray(config.signatures)) {
        config.signatures = [
            { title: 'Petugas Gudang,', subtitle: '(Petugas Lapangan)', has_stamp: false, stamp_offset_x: 0, stamp_offset_y: -10, stamp_size: 28, signature_image: null, signature_width: 38, signature_height: null, signature_offset_x: 0, signature_offset_y: 0 },
            { title: 'Supervisor / Auditor,', subtitle: '(Verifikator)', has_stamp: false, stamp_offset_x: 0, stamp_offset_y: -10, stamp_size: 28, signature_image: null, signature_width: 38, signature_height: null, signature_offset_x: 0, signature_offset_y: 0 },
            { title: 'Kepala Bagian / Pimpinan,', subtitle: '(Penanggung Jawab)', has_stamp: true, stamp_offset_x: 0, stamp_offset_y: -10, stamp_size: 28, signature_image: null, signature_width: 38, signature_height: null, signature_offset_x: 0, signature_offset_y: 0 },
        ];
    } else {
        config.signatures.forEach(sig => {
            if (sig.has_stamp === undefined) sig.has_stamp = false;
            if (sig.stamp_offset_x === undefined) sig.stamp_offset_x = 0;
            if (sig.stamp_offset_y === undefined) sig.stamp_offset_y = -10;
            if (sig.stamp_size === undefined) sig.stamp_size = 28;
            if (sig.signature_image === undefined) sig.signature_image = null;
            if (sig.signature_width === undefined) sig.signature_width = 38;
            if (sig.signature_height === undefined) sig.signature_height = null;
            if (sig.signature_offset_x === undefined) sig.signature_offset_x = 0;
            if (sig.signature_offset_y === undefined) sig.signature_offset_y = 0;
        });
    }

    if (config.show_signatures === undefined) config.show_signatures = true;
    if (config.custom_notes === undefined) config.custom_notes = '';

    return config;
};

const form = useForm({
    module: props.template?.module || 'stock_opname',
    name: props.template?.name || 'Varian Format Dokumen',
    description: props.template?.description || '',
    paper_size: props.template?.paper_size || 'A4',
    orientation: props.template?.orientation || 'P',
    margins: props.template?.margins || { top: 6, bottom: 6, left: 6, right: 6 },
    header_config: props.template?.header_config || {
        custom_title: 'DOKUMEN CETAK',
        show_logo: false,
        show_company_info: true,
        show_metadata: true,
        metadata_subtitle: 'Sistem Kontrol Audit & Manajemen Persediaan Gudang',
    },
    columns_config: props.template?.columns_config || [],
    footer_config: initFooterConfig(props.template?.footer_config),
    styling_config: props.template?.styling_config || {
        theme: 'ink_saver',
        font_size: 6.8,
        border_width: 0.08,
        border_color: '#333333',
    },
    is_default: props.template?.is_default || false,
    is_active: props.template?.is_active ?? true,
});

// Total column percentage calculation
const totalVisibleWidthPct = computed(() => {
    return (form.columns_config || [])
        .filter(c => c.visible !== false)
        .reduce((sum, c) => sum + (parseFloat(c.width_pct) || 0), 0);
});

// Asset uploading state
const isUploadingStamp = ref(false);
const uploadingSigIdx = ref(null);
const stampInputRef = ref(null);

// Error tracking for stamp image loading (fallback to dashed guide if fails)
const stampImgError = ref(false);
watch(() => form.footer_config?.company_stamp?.image_path, () => {
    stampImgError.value = false;
});

// Normalized stamp preview opacity (ensures 0.1 - 1.0)
const stampPreviewOpacity = computed(() => {
    let op = Number(form.footer_config?.company_stamp?.opacity);
    if (isNaN(op) || op <= 0) return 0.85;
    if (op > 1) op = op / 100;
    return Math.max(0.1, Math.min(1.0, op));
});

// Manual Signature Pad Modal state
const showSignaturePad = ref(false);
const activeSigPadIdx = ref(null);

// Safe triggers for stamp file input
const triggerStampUpload = () => {
    if (stampInputRef.value) {
        stampInputRef.value.click();
    }
};

const openSignaturePad = (sIdx) => {
    activeSigPadIdx.value = sIdx;
    showSignaturePad.value = true;
};

const handleManualSignatureSave = async ({ blob }) => {
    if (activeSigPadIdx.value === null) return;
    const sIdx = activeSigPadIdx.value;

    const formData = new FormData();
    formData.append('file', blob, `manual_signature_${Date.now()}.png`);
    formData.append('type', 'signature');

    const pageToken = usePage().props.csrf_token;
    const metaToken = window.document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const csrfToken = pageToken || metaToken;

    try {
        uploadingSigIdx.value = sIdx;
        const res = await fetch(route('admin.print-templates.upload-asset'), {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
        });
        const data = await res.json();
        if (data.success) {
            if (form.footer_config?.signatures?.[sIdx]) {
                form.footer_config.signatures[sIdx].signature_image = data.path;
            }
            toast.add({
                severity: 'success',
                summary: 'Tanda Tangan Tersimpan',
                detail: 'Goresan tanda tangan manual berhasil diterapkan ke kolom.',
                life: 3000
            });
        } else {
            toast.add({
                severity: 'error',
                summary: 'Gagal Menyimpan',
                detail: data.message || 'Gagal menyimpan tanda tangan manual.',
                life: 4000
            });
        }
    } catch (e) {
        console.error(e);
        toast.add({
            severity: 'error',
            summary: 'Kesalahan Sistem',
            detail: 'Terjadi kesalahan saat mengunggah tanda tangan manual.',
            life: 4000
        });
    } finally {
        uploadingSigIdx.value = null;
        activeSigPadIdx.value = null;
        showSignaturePad.value = false;
    }
};

// Resolve preview asset url
const getAssetUrl = (path) => {
    if (!path) return null;
    if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('/')) {
        return path;
    }
    return `/storage/${path}`;
};

const handleStampUpload = async (event) => {
    const file = event.target.files?.[0];
    if (!file) return;

    const formData = new FormData();
    formData.append('file', file);
    formData.append('type', 'stamp');

    const pageToken = usePage().props.csrf_token;
    const metaToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const csrfToken = pageToken || metaToken;

    try {
        isUploadingStamp.value = true;
        const res = await fetch(route('admin.print-templates.upload-asset'), {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
        });
        const data = await res.json();
        if (data.success) {
            form.footer_config.company_stamp.image_path = data.path;
            toast.add({
                severity: 'success',
                summary: 'Cap Terunggah',
                detail: 'Berkas cap stempel perusahaan berhasil diperbarui.',
                life: 3000
            });
        } else {
            toast.add({
                severity: 'error',
                summary: 'Gagal Unggah',
                detail: data.message || 'Gagal mengunggah berkas cap perusahaan.',
                life: 4000
            });
        }
    } catch (e) {
        console.error(e);
        toast.add({
            severity: 'error',
            summary: 'Kesalahan Sistem',
            detail: 'Terjadi kesalahan saat mengunggah cap perusahaan.',
            life: 4000
        });
    } finally {
        isUploadingStamp.value = false;
        if (event.target) event.target.value = '';
    }
};

const removeStamp = () => {
    form.footer_config.company_stamp.image_path = null;
    toast.add({
        severity: 'info',
        summary: 'Cap Dilepas',
        detail: 'Berkas cap resmi perusahaan telah dilepas.',
        life: 3000
    });
};

// Upload signature scan image per signature
const handleSignatureUpload = async (event, sIdx) => {
    const file = event.target.files?.[0];
    if (!file) return;

    const formData = new FormData();
    formData.append('file', file);
    formData.append('type', 'signature');

    const pageToken = usePage().props.csrf_token;
    const metaToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const csrfToken = pageToken || metaToken;

    try {
        uploadingSigIdx.value = sIdx;
        const res = await fetch(route('admin.print-templates.upload-asset'), {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
        });
        const data = await res.json();
        if (data.success) {
            form.footer_config.signatures[sIdx].signature_image = data.path;
            toast.add({
                severity: 'success',
                summary: 'Tanda Tangan Terunggah',
                detail: 'Berkas scan tanda tangan berhasil diperbarui.',
                life: 3000
            });
        } else {
            toast.add({
                severity: 'error',
                summary: 'Gagal Unggah',
                detail: data.message || 'Gagal mengunggah gambar tanda tangan.',
                life: 4000
            });
        }
    } catch (e) {
        console.error(e);
        toast.add({
            severity: 'error',
            summary: 'Kesalahan Sistem',
            detail: 'Terjadi kesalahan saat mengunggah tanda tangan.',
            life: 4000
        });
    } finally {
        uploadingSigIdx.value = null;
        if (event.target) event.target.value = '';
    }
};

const removeSignatureImage = (sIdx) => {
    form.footer_config.signatures[sIdx].signature_image = null;
    toast.add({
        severity: 'info',
        summary: 'Tanda Tangan Dilepas',
        detail: 'Gambar tanda tangan telah dilepas dari kolom.',
        life: 3000
    });
};

// Add a signature block
const addSignature = () => {
    if (!form.footer_config.signatures) {
        form.footer_config.signatures = [];
    }
    if (form.footer_config.signatures.length >= 4) {
        toast.add({
            severity: 'warn',
            summary: 'Batas Kolom Tanda Tangan',
            detail: 'Maksimal 4 kolom penanda tangan diperbolehkan per dokumen.',
            life: 3500
        });
        return;
    }
    form.footer_config.signatures.push({
        title: 'Penanggung Jawab Tambahan,',
        subtitle: '(Verifikator)',
        has_stamp: false,
        stamp_offset_x: 0,
        stamp_offset_y: -10,
        stamp_size: 28,
        signature_image: null,
        signature_width: 38,
        signature_height: null,
        signature_offset_x: 0,
        signature_offset_y: 0,
    });
    toast.add({
        severity: 'success',
        summary: 'Kolom Ditambahkan',
        detail: `Kolom penanda tangan #${form.footer_config.signatures.length} berhasil ditambahkan.`,
        life: 2500
    });
};

// Semantic confirmation dialog for removing a signer (Rule 7: Danger)
const showDeleteSignerModal = ref(false);
const signerToDeleteIdx = ref(null);
const signerToDelete = computed(() => {
    if (signerToDeleteIdx.value === null) return null;
    return form.footer_config.signatures[signerToDeleteIdx.value] || null;
});

const removeSignature = (index) => {
    if (form.footer_config.signatures.length <= 1) {
        toast.add({
            severity: 'warn',
            summary: 'Batas Kolom Tanda Tangan',
            detail: 'Minimal harus ada 1 kolom penanda tangan pada dokumen fisik.',
            life: 3500
        });
        return;
    }
    signerToDeleteIdx.value = index;
    showDeleteSignerModal.value = true;
};

const executeRemoveSignature = () => {
    if (signerToDeleteIdx.value === null) return;
    form.footer_config.signatures.splice(signerToDeleteIdx.value, 1);
    showDeleteSignerModal.value = false;
    signerToDeleteIdx.value = null;
    toast.add({
        severity: 'success',
        summary: 'Kolom Dihapus',
        detail: 'Kolom penanda tangan berhasil dilepas dari lembar cetak.',
        life: 3000
    });
};

// Submit form
const submit = () => {
    form.put(route('admin.print-templates.update', props.template.id));
};

// Open live preview in new tab using a temporary hidden form POST
const openLivePreview = () => {
    const previewUrl = props.template?.id 
        ? route('admin.print-templates.preview', props.template.id)
        : route('admin.print-templates.preview');

    const hiddenForm = document.createElement('form');
    hiddenForm.method = 'POST';
    hiddenForm.action = previewUrl;
    hiddenForm.target = '_blank';

    const pageToken = usePage().props.csrf_token;
    const metaToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const csrfToken = pageToken || metaToken;
    if (csrfToken) {
        const tokenInput = document.createElement('input');
        tokenInput.type = 'hidden';
        tokenInput.name = '_token';
        tokenInput.value = csrfToken;
        hiddenForm.appendChild(tokenInput);
    }

    const fields = [
        'module', 'name', 'paper_size', 'orientation', 
        'margins', 'header_config', 'columns_config', 
        'footer_config', 'styling_config'
    ];

    fields.forEach(field => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = field;
        const val = form[field];
        input.value = typeof val === 'object' ? JSON.stringify(val) : val;
        hiddenForm.appendChild(input);
    });

    document.body.appendChild(hiddenForm);
    hiddenForm.submit();
    document.body.removeChild(hiddenForm);
};

const tabs = [
    { value: 'kertas', label: '1. Kertas & Margin', icon: FileText },
    { value: 'kop', label: '2. Kop Surat & Judul', icon: Sparkles },
    { value: 'kolom', label: '3. Kolom Tabel', icon: Columns3 },
    { value: 'tanda_tangan', label: '4. Tanda Tangan & Cap', icon: Stamp },
    { value: 'gaya', label: '5. Tema & Tinta', icon: Palette },
];
</script>

<template>
    <Head :title="`Ubah Tata Letak: ${form.name}`" />

    <AuthenticatedLayout>
        <!-- PAGE HEADER -->
        <PageHeader 
            :title="`Ubah Tata Letak: ${form.name}`" 
            :subtitle="`Modul: ${moduleInfo?.label || form.module} — Sesuaikan tata letak dokumen fisik agar hemat kertas dan presisi.`"
        >
            <div class="flex items-center gap-2">
                <PrimaryButton 
                    v-if="$can('edit-print-templates')"
                    :icon="Save" 
                    label="Simpan Konfigurasi" 
                    @click="submit" 
                    :isLoading="form.processing" 
                />

                <BackButton :href="route('admin.print-templates.index', { module: form.module })" label="Kembali" />
            </div>
        </PageHeader>

        <!-- FORM CONTAINER: Wrapped in CardWrapper (design.md) -->
        <CardWrapper class="overflow-hidden">
            <!-- TAB SWITCHER HEADER -->
            <div class="p-4 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 rounded-t-lg">
                <TabSwitcher 
                    v-model="activeTab" 
                    :options="tabs" 
                />
            </div>

            <!-- TAB CONTENT PANELS (novalidate to avoid browser focusing hidden inputs) -->
            <form @submit.prevent="submit" novalidate class="p-5 sm:p-6">
                <!-- TAB 1: KERTAS & MARGIN -->
                <TabPaperMargins 
                    v-show="activeTab === 'kertas'" 
                    :form="form" 
                    :moduleInfo="moduleInfo" 
                    :paperOptions="paperOptions"
                />

                <!-- TAB 2: KOP SURAT & JUDUL -->
                <TabHeaderKop 
                    v-show="activeTab === 'kop'" 
                    :form="form" 
                />

                <!-- TAB 3: KOLOM TABEL -->
                <TabColumns 
                    v-show="activeTab === 'kolom'" 
                    :form="form" 
                    :totalVisibleWidthPct="totalVisibleWidthPct" 
                />

                <!-- TAB 4: TANDA TANGAN & CAP -->
                <TabSignatures 
                    v-show="activeTab === 'tanda_tangan'" 
                    :footerConfig="form.footer_config" 
                    :isUploadingStamp="isUploadingStamp" 
                    :uploadingSigIdx="uploadingSigIdx" 
                    :stampPreviewOpacity="stampPreviewOpacity" 
                    :stampImgError="stampImgError" 
                    :getAssetUrl="getAssetUrl" 
                    @trigger-stamp-upload="triggerStampUpload" 
                    @remove-stamp="removeStamp" 
                    @trigger-sig-upload="handleSignatureUpload" 
                    @open-sig-pad="openSignaturePad" 
                    @remove-sig-image="removeSignatureImage" 
                    @add-signer="addSignature" 
                    @remove-signer="removeSignature" 
                    @stamp-error="stampImgError = true" 
                />

                <!-- TAB 5: GAYA & TINTA -->
                <TabStyling 
                    v-show="activeTab === 'gaya'" 
                    :form="form" 
                />

                <!-- FOOTER ACTIONS -->
                <div class="mt-8 pt-4 border-t border-gray-150 dark:border-gray-800 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="openLivePreview"
                            class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-md text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 shadow-xs hover:bg-gray-50 transition-colors"
                        >
                            <ExternalLink :size="13" class="text-sky-600 dark:text-sky-400" />
                            Live Preview PDF
                        </button>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <Link :href="route('admin.print-templates.index', { module: form.module })">
                            <SecondaryButton label="Batal" />
                        </Link>
                        <PrimaryButton 
                            v-if="$can('edit-print-templates')"
                            :icon="Save" 
                            label="Simpan Konfigurasi" 
                            type="submit" 
                            :isLoading="form.processing" 
                        />
                    </div>
                </div>
            </form>
        </CardWrapper>

        <!-- Hidden input for Stamp File Upload -->
        <input 
            ref="stampInputRef" 
            type="file" 
            accept="image/png,image/jpeg,image/webp,image/svg+xml" 
            class="hidden" 
            @change="handleStampUpload" 
        />

        <!-- MODAL DIGITAL SIGNATURE PAD (GORES LANGSUNG) -->
        <SignaturePadModal
            :show="showSignaturePad"
            title="Goreskan Tanda Tangan Manual"
            :subtitle="`Bubuhkan tanda tangan untuk ${activeSigPadIdx !== null ? (form.footer_config.signatures[activeSigPadIdx]?.title || 'Penanggung Jawab') : ''}`"
            @close="showSignaturePad = false"
            @save="handleManualSignatureSave"
        />

        <!-- DELETE SIGNER CONFIRMATION BOTTOM SHEET (Rule 7: Semantic Danger) -->
        <BottomSheet
            :show="showDeleteSignerModal"
            header="Hapus Kolom Penanda Tangan"
            maxWidth="30rem"
            @close="showDeleteSignerModal = false"
        >
            <div class="p-6 space-y-4">
                <!-- Top Semantic Icon & Title -->
                <div class="flex items-center gap-3 text-red-600 dark:text-red-400">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center shrink-0">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Hapus Kolom Penanda Tangan?</h4>
                        <p class="text-xs text-gray-500">Kolom ini akan dilepas dari tata letak dokumen fisik</p>
                    </div>
                </div>

                <!-- Middle Risk Description -->
                <div class="p-3.5 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800/50 rounded-lg text-xs text-red-800 dark:text-red-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertCircle :size="14" class="shrink-0" />
                        Konfirmasi Penghapusan:
                    </p>
                    <p>
                        Apakah Anda yakin ingin menghapus kolom penanda tangan <strong>"{{ signerToDelete?.title || ('Kolom #' + (signerToDeleteIdx + 1)) }}"</strong>? Seluruh konfigurasi gambar tanda tangan dan stempel pada kolom ini akan dihilangkan dari format cetak.
                    </p>
                </div>

                <!-- Bottom Actions -->
                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showDeleteSignerModal = false" />
                    <PrimaryButton 
                        label="Ya, Hapus Kolom" 
                        :icon="Trash2" 
                        @click="executeRemoveSignature" 
                        severity="danger" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
