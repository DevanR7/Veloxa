<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TimeInput from '@/Components/Form/TimeInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import { router } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    day_of_week: 1,
    start_time: '',
    end_time: '',
    is_auto_close: true,
    is_active: true,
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

const submit = () => {
    form.post(route('admin.presence-schedules.store'));
};
</script>

<template>
    <Head title="Tambah Jadwal Presensi" />
    <AuthenticatedLayout>
        <PageHeader title="Tambah Jadwal Presensi" subtitle="Buat jadwal presensi rutin baru.">
            <SecondaryButton label="Kembali" @click="router.get(route('admin.presence-schedules.index'))" />
        </PageHeader>

        <CardWrapper>
            <form @submit.prevent="submit" class="p-6 space-y-6 max-w-2xl">
                <TextInput
                    v-model="form.name"
                    label="Nama Jadwal"
                    placeholder="Contoh: Shift Pagi Senin"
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
                    <PrimaryButton label="Simpan Jadwal" type="submit" :isLoading="form.processing" />
                </div>
            </form>
        </CardWrapper>
    </AuthenticatedLayout>
</template>
