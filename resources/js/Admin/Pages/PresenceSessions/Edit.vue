<script setup>
import { Head, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TimeInput from '@/Components/Form/TimeInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';

const props = defineProps({
    session: Object,
});

const statusOptions = [
    { label: 'Buka (Berjalan)', value: 'open' },
    { label: 'Tutup (Selesai)',  value: 'closed' },
];

const form = useForm({
    name: props.session.name,
    date: props.session.date ? new Date(props.session.date) : null,
    start_time: props.session.start_time?.substring(0, 5),
    end_time: props.session.end_time?.substring(0, 5),
    is_auto_close: Boolean(props.session.is_auto_close),
    status: props.session.status,
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        date: data.date ? new Date(data.date.getTime() - (data.date.getTimezoneOffset() * 60000)).toISOString().split('T')[0] : null
    })).put(route('admin.presence-sessions.update', props.session.id));
};
</script>

<template>
    <Head title="Edit Sesi Presensi" />
    <AuthenticatedLayout>
        <PageHeader title="Edit Sesi Presensi" subtitle="Ubah data sesi presensi.">
            <SecondaryButton label="Kembali" @click="router.get(route('admin.presence-sessions.index'))" />
        </PageHeader>

        <CardWrapper>
            <form @submit.prevent="submit" class="p-6 space-y-6 max-w-2xl">
                <TextInput
                    v-model="form.name"
                    label="Nama Sesi"
                    :errorMessage="form.errors.name"
                    required
                />

                <DateInput
                    v-model="form.date"
                    label="Tanggal"
                    :errorMessage="form.errors.date"
                    required
                />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <TimeInput
                        v-model="form.start_time"
                        label="Jam Mulai"
                        :errorMessage="form.errors.start_time"
                        required
                    />
                    <TimeInput
                        v-model="form.end_time"
                        label="Jam Selesai"
                        :errorMessage="form.errors.end_time"
                        required
                    />
                </div>

                <div class="space-y-3">
                    <CheckboxInput v-model="form.is_auto_close" label="Tutup Otomatis saat Jam Selesai" />
                </div>

                <SelectInput
                    v-model="form.status"
                    label="Status Sesi"
                    :options="statusOptions"
                    optionLabel="label"
                    optionValue="value"
                    :filter="false"
                    :showClear="false"
                    :errorMessage="form.errors.status"
                    required
                />

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" type="button" @click="router.get(route('admin.presence-sessions.index'))" />
                    <PrimaryButton label="Simpan Perubahan" type="submit" :isLoading="form.processing" />
                </div>
            </form>
        </CardWrapper>
    </AuthenticatedLayout>
</template>
