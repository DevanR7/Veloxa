<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import { CalendarClock } from 'lucide-vue-next';

const props = defineProps({
    log: Object,
    sessions: Array,
    employees: Array,
});

const sessionOptions = computed(() =>
    (props.sessions ?? []).map(s => {
        const branchSuffix = s.branch ? ` - ${s.branch.name}` : ' - Global';
        return { label: `${s.name} (${s.date})${branchSuffix}`, value: s.id };
    })
);
const employeeOptions = computed(() =>
    (props.employees ?? []).map(e => {
        const branchSuffix = e.branch ? ` (${e.branch.name})` : ' (Global)';
        return { label: `${e.first_name} ${e.last_name || ''}`.trim() + branchSuffix, value: e.id };
    })
);
const statusOptions = [
    { label: 'Hadir Tepat Waktu', value: 'on_time' },
    { label: 'Terlambat',         value: 'late' },
    { label: 'Dibatalkan',        value: 'cancelled' },
];

const form = useForm({
    presence_session_id: props.log.presence_session_id,
    employee_id: props.log.employee_id,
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
            <BackButton :href="route('admin.presence-logs.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <!-- Form Inputs -->
            <div class="lg:col-span-2 space-y-6">
                <CardWrapper>
                    <div class="p-6 space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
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

                            <div class="md:col-span-2">
                                <TextareaInput
                                    v-model="form.notes"
                                    label="Catatan Tambahan (Opsional)"
                                    placeholder="Contoh: Terlambat karena kendala di jalan"
                                    :errorMessage="form.errors.notes"
                                    rows="3"
                                />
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
                            <span class="text-sm">Panduan Presensi Manual</span>
                        </div>
                        <div class="space-y-3.5 text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                            <p>Menu ini digunakan oleh Administrator untuk menambahkan atau mengubah rekaman presensi staf secara manual.</p>
                            <ul class="list-disc pl-4 space-y-2">
                                <li><b>Pencatatan Khusus</b>: Digunakan jika karyawan lupa melakukan scan, perangkatnya bermasalah, atau sedang ditugaskan secara manual.</li>
                                <li><b>Deteksi Otomatis</b>: Sistem akan mencatat rekaman ini atas nama operator administrator yang sedang login guna keperluan audit trail.</li>
                                <li><b>Waktu Kehadiran</b>: Tentukan tanggal beserta waktu jam check-in/out yang riil sesuai konfirmasi pegawai.</li>
                            </ul>
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Perubahan"
                :cancelHref="route('admin.presence-logs.index')"
                class="lg:col-span-3 w-full"
            />
        </form>
    </AuthenticatedLayout>
</template>
