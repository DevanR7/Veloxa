$basePath = "D:\0_Project\Veloxa\resources\js\Admin\Pages"

# --- PresenceSchedules/Create.vue ---
$content = @"
<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import Checkbox from '@/Components/Form/Checkbox.vue';

const form = useForm({
    name: '',
    day_of_week: '1',
    start_time: '',
    end_time: '',
    is_auto_close: true,
    is_active: true,
});

const submit = () => {
    form.post(route('admin.presence-schedules.store'));
};
</script>

<template>
    <Head title="Tambah Jadwal" />
    <AuthenticatedLayout>
        <PageHeader title="Tambah Jadwal" subtitle="Tambah jadwal presensi baru." showBack :backUrl="route('admin.presence-schedules.index')" />
        <CardWrapper class="p-6">
            <form @submit.prevent="submit" class="space-y-6 max-w-2xl">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Nama Jadwal</label>
                    <TextInput v-model="form.name" class="w-full" placeholder="Contoh: Shift Pagi Senin" required />
                    <div v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Hari</label>
                    <select v-model="form.day_of_week" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm" required>
                        <option value="1">Senin</option>
                        <option value="2">Selasa</option>
                        <option value="3">Rabu</option>
                        <option value="4">Kamis</option>
                        <option value="5">Jumat</option>
                        <option value="6">Sabtu</option>
                        <option value="7">Minggu</option>
                    </select>
                    <div v-if="form.errors.day_of_week" class="text-red-500 text-xs mt-1">{{ form.errors.day_of_week }}</div>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Jam Mulai</label>
                        <input type="time" v-model="form.start_time" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm" required />
                        <div v-if="form.errors.start_time" class="text-red-500 text-xs mt-1">{{ form.errors.start_time }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Jam Selesai</label>
                        <input type="time" v-model="form.end_time" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm" required />
                        <div v-if="form.errors.end_time" class="text-red-500 text-xs mt-1">{{ form.errors.end_time }}</div>
                    </div>
                </div>

                <div class="space-y-3">
                    <label class="flex items-center">
                        <Checkbox v-model:checked="form.is_auto_close" />
                        <span class="ml-2 text-sm text-gray-600 dark:text-gray-400">Tutup Otomatis saat Jam Selesai</span>
                    </label>
                    
                    <label class="flex items-center">
                        <Checkbox v-model:checked="form.is_active" />
                        <span class="ml-2 text-sm text-gray-600 dark:text-gray-400">Status Aktif</span>
                    </label>
                </div>

                <div class="pt-4 flex justify-end">
                    <PrimaryButton type="submit" label="Simpan" :isLoading="form.processing" />
                </div>
            </form>
        </CardWrapper>
    </AuthenticatedLayout>
</template>
"@
Set-Content -Path "$basePath\PresenceSchedules\Create.vue" -Value $content

# --- PresenceSchedules/Edit.vue ---
$content = @"
<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import Checkbox from '@/Components/Form/Checkbox.vue';

const props = defineProps({
    schedule: Object,
});

const form = useForm({
    name: props.schedule.name,
    day_of_week: props.schedule.day_of_week,
    start_time: props.schedule.start_time.substring(0, 5),
    end_time: props.schedule.end_time.substring(0, 5),
    is_auto_close: props.schedule.is_auto_close === 1,
    is_active: props.schedule.is_active === 1,
});

const submit = () => {
    form.put(route('admin.presence-schedules.update', props.schedule.id));
};
</script>

<template>
    <Head title="Edit Jadwal" />
    <AuthenticatedLayout>
        <PageHeader title="Edit Jadwal" subtitle="Ubah jadwal presensi." showBack :backUrl="route('admin.presence-schedules.index')" />
        <CardWrapper class="p-6">
            <form @submit.prevent="submit" class="space-y-6 max-w-2xl">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Nama Jadwal</label>
                    <TextInput v-model="form.name" class="w-full" required />
                    <div v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Hari</label>
                    <select v-model="form.day_of_week" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm" required>
                        <option value="1">Senin</option>
                        <option value="2">Selasa</option>
                        <option value="3">Rabu</option>
                        <option value="4">Kamis</option>
                        <option value="5">Jumat</option>
                        <option value="6">Sabtu</option>
                        <option value="7">Minggu</option>
                    </select>
                    <div v-if="form.errors.day_of_week" class="text-red-500 text-xs mt-1">{{ form.errors.day_of_week }}</div>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Jam Mulai</label>
                        <input type="time" v-model="form.start_time" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm" required />
                        <div v-if="form.errors.start_time" class="text-red-500 text-xs mt-1">{{ form.errors.start_time }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Jam Selesai</label>
                        <input type="time" v-model="form.end_time" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm" required />
                        <div v-if="form.errors.end_time" class="text-red-500 text-xs mt-1">{{ form.errors.end_time }}</div>
                    </div>
                </div>

                <div class="space-y-3">
                    <label class="flex items-center">
                        <Checkbox v-model:checked="form.is_auto_close" />
                        <span class="ml-2 text-sm text-gray-600 dark:text-gray-400">Tutup Otomatis saat Jam Selesai</span>
                    </label>
                    
                    <label class="flex items-center">
                        <Checkbox v-model:checked="form.is_active" />
                        <span class="ml-2 text-sm text-gray-600 dark:text-gray-400">Status Aktif</span>
                    </label>
                </div>

                <div class="pt-4 flex justify-end">
                    <PrimaryButton type="submit" label="Simpan Perubahan" :isLoading="form.processing" />
                </div>
            </form>
        </CardWrapper>
    </AuthenticatedLayout>
</template>
"@
Set-Content -Path "$basePath\PresenceSchedules\Edit.vue" -Value $content
