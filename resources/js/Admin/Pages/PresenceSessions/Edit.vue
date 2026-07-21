<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TimeInput from '@/Components/Form/TimeInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import { CalendarClock } from 'lucide-vue-next';

const props = defineProps({
    session: Object,
    branches: Array,
});

const statusOptions = [
    { label: 'Buka (Berjalan)', value: 'open' },
    { label: 'Tutup (Selesai)',  value: 'closed' },
];

const form = useForm({
    branch_id: props.session.branch_id,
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
            <BackButton :href="route('admin.presence-sessions.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <!-- Form Inputs -->
            <div class="lg:col-span-2 space-y-6">
                <CardWrapper>
                    <div class="p-6 space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div v-if="branches && branches.length > 0" class="flex flex-col gap-1 w-full">
                                <SelectInput
                                    v-model="form.branch_id"
                                    label="Cabang"
                                    :options="branches"
                                    optionLabel="name"
                                    optionValue="id"
                                    placeholder="Pilih Cabang (Pusat)..."
                                    :errorMessage="form.errors.branch_id"
                                    showClear
                                />
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-normal">
                                    <b>Catatan Cabang:</b> Jika memilih cabang tertentu, sesi presensi ini hanya akan muncul untuk karyawan yang terdaftar di cabang tersebut. Kosongkan pilihan jika ingin membuat sesi presensi tingkat global/pusat.
                                </p>
                            </div>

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

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-4 border-t border-gray-150 dark:border-gray-800">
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

                            <div class="flex items-center pt-6">
                                <CheckboxInput v-model="form.is_auto_close" label="Tutup Otomatis saat Jam Selesai" />
                            </div>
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
                            <span class="text-sm">Panduan Sesi Presensi</span>
                        </div>
                        <div class="space-y-3.5 text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                            <p>Sesi presensi digunakan untuk membuka gerbang kehadiran (check-in/check-out) bagi pegawai pada hari tertentu.</p>
                            <ul class="list-disc pl-4 space-y-2">
                                <li><b>Sesi Manual</b>: Sesi ini dibuat khusus untuk keperluan di luar rutinitas (misalnya rapat umum, dinas luar, atau shift lembur).</li>
                                <li><b>Penyaringan Cabang</b>: Jika memilih cabang, pastikan data karyawan yang Anda targetkan juga terdaftar di cabang yang sama agar mereka dapat melakukan presensi.</li>
                                <li><b>Tutup Otomatis</b>: Jika aktif, status sesi akan otomatis berubah menjadi closed begitu jam selesai terlewati.</li>
                            </ul>
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Perubahan"
                :cancelHref="route('admin.presence-sessions.index')"
                class="lg:col-span-3 w-full"
            />
        </form>
    </AuthenticatedLayout>
</template>
