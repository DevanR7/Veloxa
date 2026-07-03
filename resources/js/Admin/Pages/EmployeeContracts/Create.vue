<script setup>
import { Head, useForm, router } from '@inertiajs/vue3';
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

const props = defineProps({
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
    employee_id: null,
    contract_number: '',
    contract_type: 'pkwt',
    start_date: null,
    end_date: null,
    status: 'active',
    notes: '',
    document_file: null,
});

// Auto-adjust end_date requirement based on contract type
watch(() => form.contract_type, (newVal) => {
    if (newVal === 'pkwtt') {
        form.end_date = null;
    }
});

const submit = () => {
    form.post(route('admin.employee-contracts.store'), {
        preserveScroll: true
    });
};
</script>

<template>
    <Head title="Tambah Kontrak Kerja" />
    <AuthenticatedLayout>
        <PageHeader title="Tambah Kontrak Kerja" subtitle="Input data perjanjian kerja karyawan baru.">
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

                <FileInput
                    v-model="form.document_file"
                    label="Lampiran Dokumen Kontrak (Opsional)"
                    accept=".pdf,.jpg,.jpeg,.png"
                    :errorMessage="form.errors.document_file"
                />

                <TextareaInput
                    v-model="form.notes"
                    label="Catatan Tambahan (Opsional)"
                    placeholder="Cth: Kontrak perpanjangan ke-2"
                    :errorMessage="form.errors.notes"
                />

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" type="button" @click="router.get(route('admin.employee-contracts.index'))" />
                    <PrimaryButton label="Simpan Kontrak" type="submit" :isLoading="form.processing" />
                </div>
            </form>
        </CardWrapper>
    </AuthenticatedLayout>
</template>
