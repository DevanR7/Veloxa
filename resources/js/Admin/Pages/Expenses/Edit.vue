<script setup>
import { computed } from "vue";
import { Head, useForm } from "@inertiajs/vue3";

import AuthenticatedLayout from "@/Admin/Layouts/AuthenticatedLayout.vue";
import PageHeader from "@/Components/UI/PageHeader.vue";
import BackButton from "@/Components/UI/BackButton.vue";
import CardWrapper from "@/Components/Card/CardWrapper.vue";
import PrimaryButton from "@/Components/UI/PrimaryButton.vue";
import TextInput from "@/Components/Form/TextInput.vue";
import TextareaInput from "@/Components/Form/TextareaInput.vue";
import DateInput from "@/Components/Form/DateInput.vue";
import SelectInput from "@/Components/Form/SelectInput.vue";
import CurrencyInput from "@/Components/Form/CurrencyInput.vue";
import ImageCropperInput from "@/Components/Form/ImageCropperInput.vue"; // <-- IMPOR KOMPONEN ANDA

import {
    Save,
    ReceiptText,
    Tag,
    Banknote,
    Building2,
    Paperclip,
    FileCheck,
} from "lucide-vue-next";

const props = defineProps({
    expense: Object,
    expenseAccounts: Array,
    cashAccounts: Array,
    costCenters: Array,
    employees: Array,
    projects: Array,
});

const formattedDate = props.expense.expense_date
    ? props.expense.expense_date.split("T")[0]
    : "";

const form = useForm({
    _method: "put",
    expense_date: formattedDate,
    amount: parseFloat(props.expense.amount) || 0,
    description: props.expense.description || "",
    chart_of_account_id: props.expense.chart_of_account_id || null,
    cash_bank_account_id: props.expense.cash_bank_account_id || null,
    cost_center_id: props.expense.cost_center_id || null,
    reference_number: props.expense.reference_number || "",
    employee_id: props.expense.employee_id || null,
    project_id: props.expense.project_id || null,
    attachment: null,
});

// Mengecek URL Attachment Lama (jika ada)
const hasOldAttachment = computed(() => !!props.expense.attachment_path);
const oldAttachmentUrl = computed(() =>
    hasOldAttachment.value ? `/storage/${props.expense.attachment_path}` : null,
);
const isOldAttachmentPdf = computed(
    () =>
        hasOldAttachment.value &&
        props.expense.attachment_path.toLowerCase().endsWith(".pdf"),
);

const submit = () => {
    form.post(route("admin.expenses.update", props.expense.expense_id));
};
</script>

<template>
    <Head title="Edit Pengeluaran" />
    <AuthenticatedLayout>
        <PageHeader
            title="Edit Draf Pengeluaran"
            subtitle="Perbarui rincian atau alokasi akun pengeluaran operasional."
        >
            <BackButton
                :href="route('admin.expenses.show', expense.expense_id)"
            />
        </PageHeader>

        <form
            @submit.prevent="submit"
            class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start pb-24 text-sm"
        >
            <div class="lg:col-span-8 space-y-6">
                <CardWrapper class="p-5 border-t-4 border-t-red-500">
                    <h3
                        class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-widest mb-4 flex items-center gap-2"
                    >
                        <ReceiptText :size="16" class="text-red-500" />
                        Informasi Pengeluaran
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <DateInput
                            v-model="form.expense_date"
                            label="Tanggal Pengeluaran *"
                            required
                            :errorMessage="form.errors.expense_date"
                        />
                        <TextInput
                            v-model="form.reference_number"
                            label="Nomor Referensi Struk/Nota"
                            :leftIcon="Tag"
                            :errorMessage="form.errors.reference_number"
                        />
                        <div class="sm:col-span-2">
                            <SelectInput
                                v-model="form.employee_id"
                                :options="
                                    employees.map((e) => ({
                                        value: e.id,
                                        label: `${e.first_name} ${e.last_name || ''}`.trim(),
                                    }))
                                "
                                label="Karyawan Pengaju (Claimant)"
                                placeholder="Pilih Karyawan..."
                                filter
                                :errorMessage="form.errors.employee_id"
                            />
                        </div>
                        <div class="sm:col-span-2">
                            <CurrencyInput
                                v-model="form.amount"
                                label="Nominal Pengeluaran *"
                                required
                                :errorMessage="form.errors.amount"
                                class="!text-xl font-bold text-gray-900"
                            />
                        </div>
                        <TextareaInput
                            v-model="form.description"
                            label="Untuk Keperluan (Deskripsi Lengkap) *"
                            required
                            :rows="2"
                            class="sm:col-span-2"
                            :errorMessage="form.errors.description"
                        />
                    </div>
                </CardWrapper>

                <CardWrapper class="p-5 border-t-4 border-t-blue-500">
                    <h3
                        class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-widest mb-4 flex items-center gap-2"
                    >
                        <Building2 :size="16" class="text-blue-500" /> Pemetaan
                        Akuntansi & Cost Center
                    </h3>
                    <div
                        class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-gray-50/50 dark:bg-gray-800/20 p-4 rounded-lg border border-gray-100 dark:border-gray-800"
                    >
                        <SelectInput
                            v-model="form.cash_bank_account_id"
                            :options="
                                cashAccounts.map((c) => ({
                                    value: c.account_id,
                                    label: `[${c.account_number}] ${c.account_name}`,
                                }))
                            "
                            label="Kredit Akun (Sumber Dana) *"
                            required
                            filter
                            :errorMessage="form.errors.cash_bank_account_id"
                        />
                        <SelectInput
                            v-model="form.chart_of_account_id"
                            :options="
                                expenseAccounts.map((e) => ({
                                    value: e.account_id,
                                    label: `[${e.account_number}] ${e.account_name}`,
                                }))
                            "
                            label="Debit Akun (Pos Beban) *"
                            required
                            filter
                            :errorMessage="form.errors.chart_of_account_id"
                        />
                        <div
                            class="sm:col-span-1 border-t border-gray-100 dark:border-gray-800 pt-3"
                        >
                            <SelectInput
                                v-model="form.cost_center_id"
                                :options="
                                    costCenters.map((cc) => ({
                                        value: cc.id,
                                        label: `[${cc.code}] ${cc.name}`,
                                    }))
                                "
                                label="Cost Center / Departemen"
                                filter
                                :errorMessage="form.errors.cost_center_id"
                            />
                        </div>
                        <div
                            class="sm:col-span-1 border-t border-gray-100 dark:border-gray-800 pt-3"
                        >
                            <SelectInput
                                v-model="form.project_id"
                                :options="
                                    projects.map((p) => ({
                                        value: p.project_id,
                                        label: `${p.project_number} - ${p.name}`,
                                    }))
                                "
                                label="Proyek (Opsional)"
                                filter
                                :errorMessage="form.errors.project_id"
                            />
                        </div>
                    </div>
                </CardWrapper>

                <CardWrapper class="p-5">
                    <h3
                        class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-widest mb-4 flex items-center gap-2"
                    >
                        <Paperclip :size="16" class="text-gray-400" /> Nota
                        Fisik / Lampiran Bukti
                    </h3>

                    <div
                        v-if="isOldAttachmentPdf"
                        class="mb-5 p-3 bg-amber-50 dark:bg-amber-900/30 border border-amber-200 dark:border-amber-800 rounded-lg flex gap-3 sm:col-span-2"
                    >
                        <FileCheck :size="20" class="text-amber-500 shrink-0" />
                        <div class="text-xs text-amber-800 dark:text-amber-400">
                            <strong>Nota Tersimpan:</strong> File nota Anda
                            sebelumnya adalah PDF. Anda dapat mengunggah file
                            gambar baru di bawah ini untuk menggantikannya.
                        </div>
                    </div>

                    <ImageCropperInput
                        v-model="form.attachment"
                        label="Unggah Nota Baru (Opsional)"
                        :currentImageUrl="
                            isOldAttachmentPdf ? null : oldAttachmentUrl
                        "
                        :errorMessage="form.errors.attachment"
                        shape="square"
                    />
                </CardWrapper>
            </div>

            <div class="lg:col-span-4 sticky top-6 space-y-6">
                <CardWrapper
                    class="bg-red-50/40 dark:bg-red-900/10 border border-red-100 dark:border-red-900/30"
                >
                    <div class="p-5 space-y-4">
                        <h4
                            class="font-black text-red-700 dark:text-red-400 flex items-center gap-1.5 uppercase tracking-wider text-xs"
                        >
                            <Banknote :size="16" /> Entri Buku Besar (ERP)
                        </h4>
                        <div
                            class="bg-white dark:bg-gray-900 p-4 rounded-lg border border-red-100 dark:border-red-900/40 shadow-sm"
                        >
                            <span
                                class="text-[10px] text-gray-400 font-bold uppercase tracking-wider block mb-1"
                                >Total Pengeluaran Kas</span
                            >
                            <div
                                class="text-2xl font-black font-mono text-red-600 dark:text-red-400 tracking-tight"
                            >
                                {{
                                    new Intl.NumberFormat("id-ID", {
                                        style: "currency",
                                        currency: "IDR",
                                        minimumFractionDigits: 0,
                                    }).format(form.amount || 0)
                                }}
                            </div>
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <div
                class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-t border-gray-200 dark:border-gray-800 shadow-md flex items-center justify-end gap-3"
            >
                <BackButton
                    :href="route('admin.expenses.show', expense.expense_id)"
                    label="Batal"
                />
                <PrimaryButton
                    type="submit"
                    :icon="Save"
                    label="Simpan Perubahan"
                    :isLoading="form.processing"
                    class="!bg-indigo-600 hover:!bg-indigo-700 shadow-md"
                />
            </div>
        </form>
    </AuthenticatedLayout>
</template>
