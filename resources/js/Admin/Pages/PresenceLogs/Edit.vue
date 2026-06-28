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
    log: Object,
    sessions: Array,
    users: Array,
});

const sessionOptions = computed(() =>
    (props.sessions ?? []).map(s => ({ label: `${s.name} (${s.date})`, value: s.id }))
);
const userOptions = computed(() =>
    (props.users ?? []).map(u => ({ label: u.full_name ?? u.name, value: u.user_id ?? u.id }))
);
const statusOptions = [
    { label: 'Hadir Tepat Waktu', value: 'on_time' },
    { label: 'Terlambat',         value: 'late' },
    { label: 'Dibatalkan',        value: 'cancelled' },
];

const form = useForm({
    presence_session_id: props.log.presence_session_id,
    user_id: props.log.user_id,
    attended_at: props.log.attended_at ? new Date(props.log.attended_at) : null,
    status: props.log.status,
    notes: props.log.notes ?? '',
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        attended_at: data.attended_at ? new Date(data.attended_at.getTime() - (data.attended_at.getTimezoneOffset() * 60000)).toISOString().slice(0, 19).replace('T', ' ') : null
    })).put(route('admin.presence-logs.update', props.log.id));
};
</script>

<template>
    <Head title="Edit Data Presensi" />
    <AuthenticatedLayout>
        <PageHeader title="Edit Data Presensi" subtitle="Ubah data log kehadiran staf.">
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
                    v-model="form.user_id"
                    label="User / Staf"
                    :options="userOptions"
                    optionLabel="label"
                    optionValue="value"
                    placeholder="Pilih Staf..."
                    :errorMessage="form.errors.user_id"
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
                    :errorMessage="form.errors.notes"
                />

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" type="button" @click="router.get(route('admin.presence-logs.index'))" />
                    <PrimaryButton label="Simpan Perubahan" type="submit" :isLoading="form.processing" />
                </div>
            </form>
        </CardWrapper>
    </AuthenticatedLayout>
</template>

