<script setup>
import { Head, useForm, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';

const props = defineProps({
    sessions: Array,
    employees: Array,
});

// Build SelectInput-compatible options
const sessionOptions = computed(() =>
    (props.sessions ?? []).map(s => ({ label: `${s.name} (${s.date})`, value: s.id }))
);
const employeeOptions = computed(() =>
    (props.employees ?? []).map(e => ({ label: `${e.first_name} ${e.last_name || ''}`.trim(), value: e.id }))
);
const statusOptions = [
    { label: 'Hadir Tepat Waktu', value: 'on_time' },
    { label: 'Terlambat',         value: 'late' },
    { label: 'Dibatalkan',        value: 'cancelled' },
];

const form = useForm({
    presence_session_id: null,
    employee_id: null,
    attended_at: new Date(),
    status: 'on_time',
    notes: '',
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        attended_at: data.attended_at ? new Date(data.attended_at.getTime() - (data.attended_at.getTimezoneOffset() * 60000)).toISOString().slice(0, 19).replace('T', ' ') : null
    })).post(route('admin.presence-logs.store'));
};
</script>

<template>
    <Head title="Tambah Data Presensi Manual" />
    <AuthenticatedLayout>
        <PageHeader title="Tambah Presensi Manual" subtitle="Input data kehadiran staf secara manual.">
            <SecondaryButton label="Kembali" @click="router.get(route('admin.presence-logs.index'))" />
        </PageHeader>

        <CardWrapper>
            <form @submit.prevent="submit" class="p-6 space-y-6 max-w-2xl">
                <SelectInput
                    v-model="form.presence_session_id"
                    label="Sesi Presensi"
                    :options="sessionOptions"
                    optionLabel="label"
                    optionValue="value"
                    placeholder="Pilih Sesi..."
                    :errorMessage="form.errors.presence_session_id"
                    required
                />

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

                <DateInput
                    v-model="form.attended_at"
                    label="Waktu Kehadiran"
                    showTime
                    hourFormat="24"
                    :errorMessage="form.errors.attended_at"
                    required
                />

                <SelectInput
                    v-model="form.status"
                    label="Status Kehadiran"
                    :options="statusOptions"
                    optionLabel="label"
                    optionValue="value"
                    :filter="false"
                    :showClear="false"
                    :errorMessage="form.errors.status"
                    required
                />

                <TextareaInput
                    v-model="form.notes"
                    label="Catatan Tambahan (Opsional)"
                    placeholder="Contoh: Izin karena sakit"
                    :errorMessage="form.errors.notes"
                />

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" type="button" @click="router.get(route('admin.presence-logs.index'))" />
                    <PrimaryButton label="Simpan Data" type="submit" :isLoading="form.processing" />
                </div>
            </form>
        </CardWrapper>
    </AuthenticatedLayout>
</template>

