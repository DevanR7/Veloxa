<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TimeInput from '@/Components/Form/TimeInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import { CalendarClock } from 'lucide-vue-next';

const props = defineProps({
    schedule: Object,
    branches: Array,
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
    branch_id: props.schedule.branch_id,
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
            <BackButton :href="route('admin.presence-schedules.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <!-- Form Inputs -->
            <div class="lg:col-span-2 space-y-6">
                <CardWrapper>
                    <div class="p-6 space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <SelectInput
                                v-if="branches && branches.length > 0"
                                v-model="form.branch_id"
                                label="Cabang"
                                :options="branches"
                                optionLabel="name"
                                optionValue="id"
                                placeholder="Pilih Cabang (Pusat)..."
                                :errorMessage="form.errors.branch_id"
                                showClear
                            />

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

                        <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-8 pt-4 border-t border-gray-150 dark:border-gray-800">
                            <CheckboxInput v-model="form.is_auto_close" label="Tutup Otomatis saat Jam Selesai" />
                            <CheckboxInput v-model="form.is_active" label="Jadwal Aktif" />
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <!-- Informational Sidebar / Guide Card -->
            <div class="lg:col-span-1 space-y-6">
                <CardWrapper>
                    <div class="p-6 space-y-4">
                        <div class="flex items-center gap-2 text-indigo-650 dark:text-indigo-400 font-bold border-b border-gray-100 dark:border-gray-800 pb-3">
                            <CalendarClock :size="18" />
                            <span class="text-sm">Panduan Jadwal Presensi</span>
                        </div>
                        <div class="space-y-3.5 text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                            <p>Jadwal presensi digunakan untuk mendefinisikan waktu kerja rutin mingguan pegawai.</p>
                            <ul class="list-disc pl-4 space-y-2">
                                <li><b>Otomatisasi Sesi</b>: Sistem akan otomatis men-generate sesi presensi setiap hari pada pukul <b>00:00</b> berdasarkan jadwal aktif hari tersebut.</li>
                                <li><b>Penyaringan Cabang</b>: Jika menargetkan cabang tertentu, jadwal ini hanya akan men-generate sesi presensi yang khusus diikuti oleh staf cabang tersebut.</li>
                                <li><b>Tutup Otomatis</b>: Sesi presensi akan otomatis ditutup saat jam selesai tercapai, sehingga staf tidak dapat check-in terlambat.</li>
                            </ul>
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Perubahan"
                :cancelHref="route('admin.presence-schedules.index')"
                class="lg:col-span-3 w-full"
            />
        </form>
    </AuthenticatedLayout>
</template>
