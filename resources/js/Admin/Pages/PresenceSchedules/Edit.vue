<script setup>
import { Head, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TimeInput from '@/Components/Form/TimeInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';

const props = defineProps({
    schedule: Object,
});

const dayOptions = [
    { label: 'Senin',   value: 1 },
    { label: 'Selasa',  value: 2 },
    { label: 'Rabu',    value: 3 },
    { label: 'Kamis',   value: 4 },
    { label: 'Jumat',   value: 5 },
    { label: 'Sabtu',   value: 6 },
    { label: 'Minggu',  value: 7 },
];

const form = useForm({
    name: props.schedule.name,
    day_of_week: props.schedule.day_of_week,
    start_time: props.schedule.start_time?.substring(0, 5),
    end_time: props.schedule.end_time?.substring(0, 5),
    is_auto_close: Boolean(props.schedule.is_auto_close),
    is_active: Boolean(props.schedule.is_active),
});

const submit = () => {
    form.put(route('admin.presence-schedules.update', props.schedule.id));
};
</script>

<template>
    <Head title="Edit Jadwal Presensi" />
    <AuthenticatedLayout>
        <PageHeader title="Edit Jadwal Presensi" subtitle="Ubah data jadwal presensi.">
            <SecondaryButton label="Kembali" @click="router.get(route('admin.presence-schedules.index'))" />
        </PageHeader>

        <CardWrapper>
            <form @submit.prevent="submit" class="p-6 space-y-6 max-w-2xl">
                <TextInput
                    v-model="form.name"
                    label="Nama Jadwal"
                    :errorMessage="form.errors.name"
                    required
                />

                <SelectInput
                    v-model="form.day_of_week"
                    label="Hari"
                    :options="dayOptions"
                    optionLabel="label"
                    optionValue="value"
                    placeholder="Pilih hari..."
                    :filter="false"
                    :showClear="false"
                    :errorMessage="form.errors.day_of_week"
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
                    <CheckboxInput v-model="form.is_active" label="Jadwal Aktif" />
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" type="button" @click="router.get(route('admin.presence-schedules.index'))" />
                    <PrimaryButton label="Simpan Perubahan" type="submit" :isLoading="form.processing" />
                </div>
            </form>
        </CardWrapper>
    </AuthenticatedLayout>
</template>
