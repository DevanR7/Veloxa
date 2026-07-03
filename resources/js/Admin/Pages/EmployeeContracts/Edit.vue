<script setup>
import { Head, useForm, router, Link } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import FileInput from '@/Components/Form/FileInput.vue';
import { Download } from 'lucide-vue-next';

const props = defineProps({
    contract: Object,
    employees: Array,
});

const employeeOptions = computed(() =>
    (props.employees ?? []).map(e => ({ label: `${e.first_name} ${e.last_name || ''}`.trim(), value: e.id }))
);

const typeOptions = [
    { label: 'PKWT (Kontrak)', value: 'pkwt' },
    { label: 'PKWTT (Tetap)', value: 'pkwtt' },
    { label: 'Magang (Internship)', value: 'internship' },
    { label: 'Harian (Daily)', value: 'daily' },
    { label: 'Freelance', value: 'freelance' }
];

const statusOptions = [
    { label: 'Aktif', value: 'active' },
    { label: 'Kedaluwarsa', value: 'expired' },
    { label: 'Dihentikan', value: 'terminated' }
];

const form = useForm({
    _method: 'PUT',
    employee_id: props.contract.employee_id,
    contract_number: props.contract.contract_number,
    contract_type: props.contract.contract_type,
    start_date: props.contract.start_date ? new Date(props.contract.start_date) : null,
    end_date: props.contract.end_date ? new Date(props.contract.end_date) : null,
    status: props.contract.status,
    notes: props.contract.notes ?? '',
    document_file: null,
});

watch(() => form.contract_type, (newVal) => {
    if (newVal === 'pkwtt') {
        form.end_date = null;
    }
});

const submit = () => {
    form.post(route('admin.employee-contracts.update', props.contract.contract_id), {
        preserveScroll: true
    });
};
</script>

<template>
    <Head title="Edit Kontrak Kerja" />
    <AuthenticatedLayout>
        <PageHeader title="Edit Kontrak Kerja" subtitle="Perbarui data perjanjian kerja karyawan.">
            <SecondaryButton label="Kembali" @click="router.get(route('admin.employee-contracts.index'))" />
        </PageHeader>

        <CardWrapper>
            <form @submit.prevent="submit" class="p-6 space-y-6 max-w-2xl">
                <SelectInput
                    v-model="form.employee_id"
                    label="Karyawan / Staf"
                    :options="employeeOptions"
                    optionLabel="label"
                    optionValue="value"
                    placeholder="Pilih Karyawan..."
                    :errorMessage="form.errors.employee_id"
                    required
                />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <TextInput
                        v-model="form.contract_number"
                        label="No. Surat Kontrak"
                        placeholder="Cth: KONT/HR/2026/001"
                        :errorMessage="form.errors.contract_number"
                        required
                    />

                    <SelectInput
                        v-model="form.contract_type"
                        label="Tipe Kontrak"
                        :options="typeOptions"
                        optionLabel="label"
                        optionValue="value"
                        :filter="false"
                        :showClear="false"
                        :errorMessage="form.errors.contract_type"
                        required
                    />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <DateInput
                        v-model="form.start_date"
                        label="Tanggal Mulai"
                        :errorMessage="form.errors.start_date"
                        required
                    />

                    <DateInput
                        v-model="form.end_date"
                        label="Tanggal Selesai (Berakhir)"
                        :disabled="form.contract_type === 'pkwtt'"
                        :errorMessage="form.errors.end_date"
                        :required="form.contract_type !== 'pkwtt'"
                    />
                </div>

                <SelectInput
                    v-model="form.status"
                    label="Status Kontrak"
                    :options="statusOptions"
                    optionLabel="label"
                    optionValue="value"
                    :filter="false"
                    :showClear="false"
                    :errorMessage="form.errors.status"
                    required
                />

                <div class="space-y-1">
                    <FileInput
                        v-model="form.document_file"
                        label="Ganti Lampiran Dokumen Kontrak (Opsional)"
                        accept=".pdf,.jpg,.jpeg,.png"
                        :errorMessage="form.errors.document_file"
                    />
                    <div v-if="props.contract.document_path" class="text-sm mt-2 flex items-center gap-2">
                        <span class="text-gray-600 dark:text-gray-400">File saat ini:</span>
                        <a :href="`/storage/${props.contract.document_path}`" target="_blank" class="inline-flex items-center gap-1 text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 hover:underline">
                            <Download class="w-4 h-4" /> Buka/Unduh
                        </a>
                    </div>
                </div>

                <TextareaInput
                    v-model="form.notes"
                    label="Catatan Tambahan (Opsional)"
                    :errorMessage="form.errors.notes"
                />

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" type="button" @click="router.get(route('admin.employee-contracts.index'))" />
                    <PrimaryButton label="Simpan Perubahan" type="submit" :isLoading="form.processing" />
                </div>
            </form>
        </CardWrapper>
    </AuthenticatedLayout>
</template>
