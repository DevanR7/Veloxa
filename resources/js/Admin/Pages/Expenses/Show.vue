<script setup>
import { computed, ref } from "vue";
import { Head, router, useForm, usePage } from "@inertiajs/vue3";
import { useConfirm } from "primevue/useconfirm";

// Menggunakan Komponen Standar Sistem Anda
import AuthenticatedLayout from "@/Admin/Layouts/AuthenticatedLayout.vue";
import PageHeader from "@/Components/UI/PageHeader.vue";
import BackButton from "@/Components/UI/BackButton.vue";
import CardWrapper from "@/Components/Card/CardWrapper.vue";
import CardSection from "@/Components/Card/CardSection.vue";
import PrimaryButton from "@/Components/UI/PrimaryButton.vue";
import SecondaryButton from "@/Components/UI/SecondaryButton.vue";
import ActionMenu from "@/Components/UI/ActionMenu.vue";
import Modal from "@/Components/UI/Modal.vue";
import TextareaInput from "@/Components/Form/TextareaInput.vue";
import ActivityTimeline from "@/Components/UI/ActivityTimeline.vue";

import {
    CalendarDays,
    Building2,
    FileText,
    CheckCircle2,
    XCircle,
    Clock,
    Trash2,
    MoreVertical,
    Send,
    ReceiptText,
    Printer,
    Paperclip,
    ArrowRightLeft,
    ShieldCheck,
    Download,
    ExternalLink,
    Image as ImageIcon,
    ZoomIn,
    ZoomOut,
    Maximize2,
    Move,
    Check,
    Ban,
} from "lucide-vue-next";

const props = defineProps({
    expense: Object,
});

const confirm = useConfirm();
const showCancelModal = ref(false);
const showRejectModal = ref(false);
const cancelForm = useForm({ cancel_reason: "" });
const rejectForm = useForm({ reject_notes: "" });

// --- STATE INSPEKSI ZOOM & DRAG NOTA ---
const isInspectionOpen = ref(false);
const zoomScale = ref(1);
const translateX = ref(0);
const translateY = ref(0);
const isDragging = ref(false);
const startX = ref(0);
const startY = ref(0);

const openInspection = () => {
    zoomScale.value = 1;
    translateX.value = 0;
    translateY.value = 0;
    isInspectionOpen.value = true;
};
const handleZoom = (amount) =>
    (zoomScale.value = Math.max(0.5, Math.min(4, zoomScale.value + amount)));
const resetInspection = () => {
    zoomScale.value = 1;
    translateX.value = 0;
    translateY.value = 0;
};
const startDrag = (e) => {
    isDragging.value = true;
    startX.value = e.clientX - translateX.value;
    startY.value = e.clientY - translateY.value;
};
const onDrag = (e) => {
    if (!isDragging.value) return;
    translateX.value = e.clientX - startX.value;
    translateY.value = e.clientY - startY.value;
};
const stopDrag = () => (isDragging.value = false);

const formatCurrency = (val) =>
    new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
    }).format(val || 0);
const formatDateTime = (dateString) =>
    new Date(dateString).toLocaleString("id-ID", {
        day: "2-digit",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
const formatDate = (dateString) =>
    new Date(dateString).toLocaleDateString("id-ID", {
        day: "2-digit",
        month: "long",
        year: "numeric",
    });

// --- WORKFLOW BUTTONS INTERACTION ---
const requestApproval = () =>
    router.post(
        route("admin.expenses.requestApproval", props.expense.expense_id),
        {},
        { preserveScroll: true },
    );
const approveExpense = () => {
    confirm.require({
        message:
            "Setujui pengeluaran ini? Sistem akan memposting jurnal beban dan memotong saldo kas secara otomatis.",
        header: "Approve & Posting Jurnal",
        icon: "pi pi-check-circle",
        acceptClass: "p-button-success",
        accept: () =>
            router.post(
                route("admin.expenses.confirm", props.expense.expense_id),
                {},
                { preserveScroll: true },
            ),
    });
};
const submitReject = () => {
    rejectForm.post(
        route("admin.expenses.rejectApproval", props.expense.expense_id),
        {
            preserveScroll: true,
            onSuccess: () => (showRejectModal.value = false),
        },
    );
};
const submitCancel = () =>
    cancelForm.delete(
        route("admin.expenses.cancel", props.expense.expense_id),
        {
            preserveScroll: true,
            onSuccess: () => (showCancelModal.value = false),
        },
    );
const forceDestroy = () =>
    confirm.require({
        message: "Hapus data pengeluaran ini secara permanen?",
        header: "Hapus Permanen",
        icon: "pi pi-trash",
        acceptClass: "p-button-danger",
        accept: () =>
            router.delete(
                route("admin.expenses.forceDelete", props.expense.expense_id),
            ),
    });
const printDocument = () =>
    window.open(
        route("admin.expenses.pdf", props.expense.expense_id),
        "_blank",
    );
const downloadAttachment = () =>
    window.open(`/storage/${props.expense.attachment_path}`, "_blank");

const canApprove = computed(() => {
    const user = usePage().props.auth.user;
    return user?.isGlobal || user?.permissions?.includes("edit-expenses");
});

const attachmentUrl = computed(() =>
    props.expense.attachment_path
        ? `/storage/${props.expense.attachment_path}`
        : null,
);
const isImageAttachment = computed(() =>
    props.expense.attachment_path
        ? !!props.expense.attachment_path.match(/\.(jpeg|jpg|png|webp)$/i)
        : false,
);

const actionMenuItems = computed(() => {
    const items = [];
    if (["draft", "pending_approval"].includes(props.expense.status)) {
        items.push({
            label: "Edit Dokumen",
            icon: FileText,
            command: () =>
                router.get(
                    route("admin.expenses.edit", props.expense.expense_id),
                ),
        });
    }
    if (props.expense.status === "completed") {
        items.push({
            label: "Cetak Bukti Kas Keluar",
            icon: Printer,
            command: printDocument,
        });
        items.push({
            label: "Batalkan Dokumen (Void)",
            icon: XCircle,
            class: "text-amber-600",
            command: () => (showCancelModal.value = true),
        });
    }
    if (["cancelled", "draft"].includes(props.expense.status)) {
        items.push({
            label: "Hapus Permanen",
            icon: Trash2,
            class: "text-red-600",
            command: forceDestroy,
        });
    }
    return items;
});

// --- HORIZONTAL PROGRESS STEPS TRACKER ---
const steps = computed(() => {
    if (props.expense.status === "cancelled") {
        return [
            {
                label: "Draft",
                desc: "Voucher Dibuat",
                state: "completed",
                icon: FileText,
            },
            {
                label: "Batal",
                desc: "Dokumen Void",
                state: "cancelled",
                icon: XCircle,
            },
        ];
    }
    return [
        {
            label: "Draft",
            desc: "Voucher Dibuat",
            state: props.expense.status !== "draft" ? "completed" : "active",
            icon: FileText,
        },
        {
            label: "Persetujuan",
            desc: "Otorisasi Atasan",
            state:
                props.expense.status === "completed"
                    ? "completed"
                    : props.expense.status === "pending_approval"
                      ? "active"
                      : "pending",
            icon: ShieldCheck,
        },
        {
            label: "Selesai",
            desc: "Buku Besar Posted",
            state:
                props.expense.status === "completed" ? "completed" : "pending",
            icon: CheckCircle2,
        },
    ];
});

const timelineEvents = computed(() => {
    const events = [];
    events.push({
        title: "Draft Pengeluaran Dibuat",
        date: formatDateTime(props.expense.created_at),
        description: `Voucher kas operasional dibuat oleh ${props.expense.claimant ? `${props.expense.claimant.first_name} ${props.expense.claimant.last_name || ""}`.trim() : "System"}.`,
        icon: FileText,
        color: "bg-gray-500",
    });
    if (props.expense.approved_at) {
        events.push({
            title: "Pengeluaran Disetujui (Posted)",
            date: formatDateTime(props.expense.approved_at),
            description: `Di-approve oleh ${props.expense.approver?.full_name || "-"}. Saldo kas terpotong.`,
            icon: ShieldCheck,
            color: "bg-green-500",
        });
    }
    if (props.expense.status === "cancelled") {
        events.push({
            title: "Dokumen Dibatalkan (Void)",
            date: formatDateTime(props.expense.updated_at),
            description: `Alasan Batal: ${props.expense.cancellation_log?.cancel_reason || "-"}`,
            icon: XCircle,
            color: "bg-red-500",
        });
    }
    return events;
});
</script>

<template>
    <Head :title="`Pengeluaran - ${expense.expense_number}`" />
    <AuthenticatedLayout>
        <PageHeader
            title="Detail Pengeluaran Operasional"
            subtitle="Informasi pembebanan biaya kas keluar dan validasi nota fisik."
        >
            <div class="flex items-center gap-2">
                <PrimaryButton
                    v-if="expense.status === 'draft'"
                    @click="requestApproval"
                    :icon="Send"
                    label="Ajukan Approval"
                    class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-md"
                />

                <template
                    v-if="expense.status === 'pending_approval' && canApprove"
                >
                    <PrimaryButton
                        @click="approveExpense"
                        :icon="CheckCircle2"
                        label="Approve & Posting"
                        class="!bg-green-600 hover:!bg-green-700 !border-green-600 shadow-md"
                    />
                    <SecondaryButton
                        @click="showRejectModal = true"
                        :icon="Ban"
                        label="Tolak"
                        class="!text-red-500 !border-red-200 hover:!bg-red-50"
                    />
                </template>

                <ActionMenu
                    v-if="actionMenuItems.length > 0"
                    :items="actionMenuItems"
                    label="Opsi Lain"
                    :icon="MoreVertical"
                />
                <BackButton :href="route('admin.expenses.index')" />
            </div>
        </PageHeader>

        <div
            class="mb-6 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-lg p-5 shadow-sm"
        >
            <div
                class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-6 md:gap-4 select-none relative"
            >
                <div
                    v-for="(step, idx) in steps"
                    :key="idx"
                    class="flex-1 flex flex-row md:flex-col items-center gap-4 md:gap-2.5 relative group"
                >
                    <div
                        v-if="idx < steps.length - 1"
                        class="hidden md:block absolute top-6 left-[calc(50%+24px)] right-[calc(-50%+24px)] h-1 bg-gray-100 dark:bg-gray-800 rounded-full z-0 transition-colors duration-500"
                    >
                        <div
                            class="h-full bg-gradient-to-r from-red-500 to-green-500 rounded-full transition-all duration-500"
                            :class="{
                                'w-full': step.state === 'completed',
                                'w-1/2':
                                    step.state === 'active' &&
                                    steps[idx + 1].state === 'pending',
                                'w-0': step.state === 'pending',
                            }"
                        ></div>
                    </div>

                    <div
                        class="w-12 h-12 rounded-full flex items-center justify-center shrink-0 border-2 z-10 transition-all duration-300 shadow-sm"
                        :class="[
                            step.state === 'completed'
                                ? 'bg-gradient-to-br from-green-400 to-emerald-600 border-emerald-500 text-white shadow-emerald-100'
                                : '',
                            step.state === 'active'
                                ? 'bg-gradient-to-br from-blue-500 to-indigo-600 border-indigo-500 text-white shadow-indigo-100 ring-4 ring-indigo-50 dark:ring-indigo-950/40'
                                : '',
                            step.state === 'cancelled'
                                ? 'bg-gradient-to-br from-red-500 to-rose-600 border-rose-500 text-white shadow-red-100'
                                : '',
                            step.state === 'pending'
                                ? 'bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-400'
                                : '',
                        ]"
                    >
                        <Check
                            v-if="step.state === 'completed'"
                            :size="20"
                            class="stroke-[3px]"
                        />
                        <component
                            v-else
                            :is="step.icon"
                            :size="20"
                            class="stroke-[2px]"
                        />
                    </div>

                    <div class="flex flex-col text-left md:text-center">
                        <span
                            class="font-bold text-sm transition-colors duration-300"
                            :class="[
                                step.state === 'completed'
                                    ? 'text-emerald-600'
                                    : '',
                                step.state === 'active'
                                    ? 'text-indigo-600'
                                    : '',
                                step.state === 'cancelled'
                                    ? 'text-red-500'
                                    : '',
                                step.state === 'pending' ? 'text-gray-500' : '',
                            ]"
                        >
                            {{ step.label }}
                        </span>
                        <span
                            class="text-xs text-gray-400 dark:text-gray-500 mt-0.5 max-w-[150px] leading-tight md:mx-auto"
                            >{{ step.desc }}</span
                        >
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 pb-10">
            <div class="lg:col-span-8 space-y-6">
                <CardWrapper>
                    <CardSection
                        title="Informasi Dokumen Kas Keluar"
                        :icon="ReceiptText"
                    >
                        <div
                            class="grid grid-cols-1 sm:grid-cols-2 gap-6"
                            :class="{
                                'opacity-60 grayscale':
                                    expense.status === 'cancelled',
                            }"
                        >
                            <div class="sm:col-span-2">
                                <span
                                    class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1"
                                    >Keperluan Pembayaran</span
                                >
                                <div
                                    class="font-bold text-gray-900 dark:text-white text-base leading-relaxed bg-gray-50 dark:bg-gray-800/40 p-3 rounded-lg border border-gray-100 dark:border-gray-800"
                                >
                                    {{ expense.description }}
                                </div>
                                <div
                                    v-if="expense.reference_number"
                                    class="text-xs font-mono font-bold text-indigo-600 dark:text-indigo-400 mt-2"
                                >
                                    REF STRUK: {{ expense.reference_number }}
                                </div>
                            </div>

                            <div>
                                <span
                                    class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1"
                                    >Kategori Dokumen / Pos Biaya</span
                                >
                                <div
                                    class="font-bold text-gray-800 dark:text-gray-200"
                                >
                                    {{ expense.category || "-" }}
                                </div>
                                <div
                                    class="text-xs text-gray-500 font-mono mt-0.5"
                                >
                                    COA:
                                    {{
                                        expense.expense_account
                                            ?.account_number || "-"
                                    }}
                                </div>
                            </div>

                            <div>
                                <span
                                    class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1"
                                    >Pusat Biaya (Cost Center)</span
                                >
                                <div
                                    class="font-bold text-gray-800 dark:text-gray-200 flex items-center gap-1.5"
                                >
                                    <Building2
                                        :size="14"
                                        class="text-gray-400"
                                    />
                                    {{ expense.cost_center?.name || "-" }}
                                </div>
                                <div
                                    class="text-xs text-gray-500 font-mono mt-0.5"
                                >
                                    KODE: {{ expense.cost_center?.code || "-" }}
                                </div>
                            </div>

                            <div
                                class="md:col-span-2 p-4 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-lg flex flex-col sm:flex-row items-center gap-4 shadow-sm"
                            >
                                <div
                                    class="flex-1 w-full sm:text-right order-3 sm:order-1"
                                >
                                    <span
                                        class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-0.5"
                                        >Sumber Saldo (Kredit)</span
                                    >
                                    <div
                                        class="font-bold text-sm text-red-600 dark:text-red-400"
                                    >
                                        {{
                                            expense.cash_bank_account
                                                ?.account_name || "-"
                                        }}
                                    </div>
                                    <div
                                        class="text-xs font-mono text-gray-500 mt-0.5"
                                    >
                                        {{
                                            expense.cash_bank_account
                                                ?.account_number || "-"
                                        }}
                                    </div>
                                </div>
                                <div
                                    class="hidden sm:flex text-gray-300 order-2 shrink-0"
                                >
                                    <ArrowRightLeft :size="18" />
                                </div>
                                <div class="flex-1 w-full order-1 sm:order-3">
                                    <span
                                        class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-0.5"
                                        >Pembebanan Jurnal (Debit)</span
                                    >
                                    <div
                                        class="font-bold text-sm text-green-600 dark:text-green-400"
                                    >
                                        {{
                                            expense.expense_account
                                                ?.account_name || "-"
                                        }}
                                    </div>
                                    <div
                                        class="text-xs font-mono text-gray-500 mt-0.5"
                                    >
                                        {{
                                            expense.expense_account
                                                ?.account_number || "-"
                                        }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <CardWrapper>
                    <CardSection
                        title="Nota Fisik / Bukti Pengeluaran"
                        :icon="Paperclip"
                    >
                        <div
                            v-if="attachmentUrl"
                            class="rounded-lg overflow-hidden border border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30"
                        >
                            <div
                                v-if="isImageAttachment"
                                class="flex flex-col items-center justify-center p-4 bg-gray-100/30 dark:bg-gray-900/30 cursor-zoom-in group"
                                @click="openInspection"
                            >
                                <img
                                    :src="attachmentUrl"
                                    class="max-h-72 object-contain rounded-lg shadow-sm group-hover:scale-[1.01] transition-transform duration-300"
                                />
                                <span
                                    class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400 mt-3 flex items-center gap-1"
                                    ><Maximize2 :size="12" /> Klik Gambar Untuk
                                    Inspeksi Zoom & Drag</span
                                >
                            </div>
                            <div
                                v-else
                                class="flex flex-col items-center justify-center p-8 text-center gap-3 bg-white dark:bg-gray-900"
                            >
                                <FileText :size="44" class="text-red-500" />
                                <div>
                                    <p
                                        class="font-bold text-sm text-gray-800 dark:text-gray-200"
                                    >
                                        File Lampiran Dokumen PDF
                                    </p>
                                    <p class="text-xs text-gray-400 mt-0.5">
                                        Pratinjau langsung tidak tersedia untuk
                                        format berkas PDF.
                                    </p>
                                </div>
                                <SecondaryButton
                                    :icon="ExternalLink"
                                    label="Buka Dokumen PDF"
                                    size="small"
                                    @click="downloadAttachment"
                                />
                            </div>
                        </div>
                        <div
                            v-else
                            class="p-8 text-center text-gray-400 text-xs border-2 border-dashed border-gray-100 dark:border-gray-800 rounded-lg bg-gray-50/50"
                        >
                            Tidak ada berkas bukti nota fisik yang diunggah ke
                            server.
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <div class="lg:col-span-4 space-y-6">
                <CardWrapper
                    class="p-6 text-center border-t-4"
                    :class="{
                        'border-t-green-500': expense.status === 'completed',
                        'border-t-red-500': expense.status === 'cancelled',
                        'border-t-gray-400': [
                            'draft',
                            'pending_approval',
                        ].includes(expense.status),
                    }"
                >
                    <div
                        class="flex flex-col items-center gap-2"
                        :class="{
                            'opacity-50 line-through grayscale':
                                expense.status === 'cancelled',
                        }"
                    >
                        <span
                            class="text-[10px] font-black text-gray-400 uppercase tracking-widest block"
                            >Total Nilai Voucher</span
                        >
                        <h3
                            class="text-3xl font-black text-red-600 dark:text-red-400 font-mono tracking-tight"
                        >
                            {{ formatCurrency(expense.amount) }}
                        </h3>
                        <span
                            v-if="expense.status === 'completed'"
                            class="text-[9px] bg-green-50 text-green-700 border border-green-200 px-2 py-0.5 rounded font-bold ml-2 uppercase tracking-widest shadow-sm"
                            >Posted</span
                        >
                    </div>
                </CardWrapper>

                <CardWrapper class="p-6 overflow-hidden">
                    <h3
                        class="text-xs font-bold text-gray-500 uppercase tracking-widest flex items-center gap-2 mb-6"
                    >
                        <Clock :size="14" /> Riwayat Dokumen
                    </h3>
                    <ActivityTimeline :events="timelineEvents" />
                </CardWrapper>
            </div>
        </div>

        <Modal
            :show="showCancelModal"
            header="Batalkan Pengeluaran (Void)"
            maxWidth="md"
            @close="showCancelModal = false"
        >
            <form @submit.prevent="submitCancel" class="p-2">
                <div
                    class="mb-4 p-4 bg-amber-50 border border-amber-200 rounded-lg text-sm"
                >
                    <p class="font-bold text-amber-800 mb-1">
                        Perhatian Akuntansi!
                    </p>
                    <p class="text-amber-700 text-xs">
                        Jurnal akuntansi terkait pengeluaran kas ini akan
                        dibalikkan secara otomatis. Nomor dokumen
                        <span class="font-mono font-bold">{{
                            expense.expense_number
                        }}</span>
                        akan dilepas agar dapat digunakan kembali (Gapless).
                    </p>
                </div>
                <TextareaInput
                    v-model="cancelForm.cancel_reason"
                    label="Alasan Pembatalan *"
                    required
                    placeholder="Cth: Salah input nilai atau akun beban..."
                    :rows="3"
                />
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton
                        label="Tutup"
                        @click="showCancelModal = false"
                        type="button"
                    />
                    <PrimaryButton
                        type="submit"
                        :icon="XCircle"
                        label="Konfirmasi Void"
                        :isLoading="cancelForm.processing"
                        class="!bg-red-600 hover:!bg-red-700"
                    />
                </div>
            </form>
        </Modal>

        <Modal
            :show="isInspectionOpen"
            header="Inspeksi Nota Fisik Keuangan"
            maxWidth="4xl"
            @close="isInspectionOpen = false"
            :draggable="false"
        >
            <div class="p-1 flex flex-col h-[70dvh]">
                <div
                    class="flex items-center justify-between gap-4 p-2 mb-3 bg-gray-100 dark:bg-gray-800 rounded-lg border select-none shrink-0"
                >
                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            @click="handleZoom(0.25)"
                            class="p-2 bg-white dark:bg-gray-900 border rounded-lg hover:bg-gray-50 text-gray-700 dark:text-gray-300"
                            title="Perbesar"
                        >
                            <ZoomIn :size="16" />
                        </button>
                        <button
                            type="button"
                            @click="handleZoom(-0.25)"
                            class="p-2 bg-white dark:bg-gray-900 border rounded-lg hover:bg-gray-50 text-gray-700 dark:text-gray-300"
                            title="Perkecil"
                        >
                            <ZoomOut :size="16" />
                        </button>
                        <button
                            type="button"
                            @click="resetInspection"
                            class="px-3 py-1.5 bg-white dark:bg-gray-900 border rounded-lg hover:bg-gray-50 text-xs font-bold text-gray-600 dark:text-gray-400"
                        >
                            Reset Posisi
                        </button>
                    </div>
                    <div
                        class="text-xs font-mono text-gray-500 bg-white dark:bg-gray-900 px-2.5 py-1 rounded-md border font-bold"
                    >
                        Zoom: {{ Math.round(zoomScale * 100) }}%
                    </div>
                </div>

                <div
                    class="flex-1 w-full bg-slate-950 rounded-lg overflow-hidden relative cursor-grab active:cursor-grabbing border shadow-inner flex items-center justify-center select-none"
                    @mousedown="startDrag"
                    @mousemove="onDrag"
                    @mouseup="stopDrag"
                    @mouseleave="stopDrag"
                >
                    <div
                        class="absolute text-[10px] font-bold text-gray-600 top-3 left-3 bg-black/40 px-2 py-1 rounded flex items-center gap-1"
                    >
                        <Move :size="10" /> DRAG MOUSE TO MOVE
                    </div>
                    <div
                        class="transition-transform duration-75 ease-out origin-center"
                        :style="{
                            transform: `translate(${translateX}px, ${translateY}px) scale(${zoomScale})`,
                        }"
                    >
                        <img
                            :src="attachmentUrl"
                            class="max-w-full max-h-[60dvh] object-contain pointer-events-none rounded shadow-2xl border border-white/10"
                        />
                    </div>
                </div>
            </div>
            <template #footer>
                <SecondaryButton
                    label="Tutup Inspeksi"
                    @click="isInspectionOpen = false"
                    class="w-full sm:w-auto"
                />
            </template>
        </Modal>

        <Modal
            :show="showRejectModal"
            header="Tolak Pembebanan Biaya"
            maxWidth="md"
            @close="showRejectModal = false"
        >
            <form @submit.prevent="submitReject" class="p-2">
                <div
                    class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg text-sm"
                >
                    <p class="font-bold text-red-800 mb-1">Tolak Dokumen</p>
                    <p class="text-red-700 text-xs">
                        Dokumen ini akan dikembalikan menjadi Draft. Silakan
                        berikan alasan penolakan agar pembuat dokumen dapat
                        memperbaikinya.
                    </p>
                </div>

                <TextareaInput
                    v-model="rejectForm.reject_notes"
                    label="Alasan Penolakan *"
                    required
                    placeholder="Tulis catatan perbaikan form draf pengeluaran..."
                    :rows="3"
                    :errorMessage="rejectForm.errors.reject_notes"
                />

                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton
                        label="Batal"
                        @click="showRejectModal = false"
                        type="button"
                    />
                    <PrimaryButton
                        type="submit"
                        :icon="Ban"
                        label="Tolak & Balikkan Draf"
                        :isLoading="rejectForm.processing"
                        class="!bg-red-600 hover:!bg-red-700 !border-red-600 shadow-sm"
                    />
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
