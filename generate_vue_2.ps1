$basePath = "D:\0_Project\Veloxa\resources\js\Admin\Pages"

# --- PresenceSessions/Index.vue ---
$content = @"
<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import TableWrapper from '@/Components/Table/TableWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SearchInput from '@/Components/Form/SearchInput.vue';
import Pagination from '@/Components/UI/Pagination.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import { Plus, Edit, Trash2, CalendarClock } from 'lucide-vue-next';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { format } from 'date-fns';
import { id } from 'date-fns/locale';

const props = defineProps({
    sessions: Object,
    filters: Object,
});

const form = useForm({
    search: props.filters.search || '',
});

const search = () => {
    form.get(route('admin.presence-sessions.index'), {
        preserveState: true,
        preserveScroll: true,
    });
};

const deleteForm = useForm({});
const showDeleteModal = ref(false);
const itemToDelete = ref(null);

const confirmDelete = (item) => {
    itemToDelete.value = item;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    deleteForm.delete(route('admin.presence-sessions.destroy', itemToDelete.value.id), {
        onSuccess: () => {
            showDeleteModal.value = false;
        }
    });
};

const formatDate = (date) => {
    return format(new Date(date), 'dd MMMM yyyy', { locale: id });
};
</script>

<template>
    <Head title="Sesi Presensi" />

    <AuthenticatedLayout>
        <PageHeader title="Sesi Presensi" subtitle="Sesi presensi aktif atau manual.">
            <Link v-if="$can('manage-presence-sessions')" :href="route('admin.presence-sessions.create')">
                <PrimaryButton label="Tambah Sesi" :icon="Plus" />
            </Link>
        </PageHeader>

        <CardWrapper>
            <div class="p-4 flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-gray-100 dark:border-gray-800">
                <div class="w-full md:w-96">
                    <SearchInput v-model="form.search" @search="search" placeholder="Cari nama sesi..." />
                </div>
            </div>

            <TableWrapper>
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="p-4 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400">Nama Sesi</th>
                            <th class="p-4 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400">Tanggal</th>
                            <th class="p-4 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400">Waktu</th>
                            <th class="p-4 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400">Tutup Otomatis</th>
                            <th class="p-4 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400">Status</th>
                            <th class="p-4 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="session in sessions.data" :key="session.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                            <td class="p-4">
                                <div class="font-medium text-gray-900 dark:text-gray-100">{{ session.name }}</div>
                            </td>
                            <td class="p-4 text-sm text-gray-600 dark:text-gray-300">
                                {{ formatDate(session.date) }}
                            </td>
                            <td class="p-4 text-sm text-gray-600 dark:text-gray-300">
                                {{ session.start_time.substring(0,5) }} - {{ session.end_time.substring(0,5) }}
                            </td>
                            <td class="p-4">
                                <span v-if="session.is_auto_close" class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">
                                    Ya
                                </span>
                                <span v-else class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-400">
                                    Tidak
                                </span>
                            </td>
                            <td class="p-4">
                                <span v-if="session.status === 'open'" class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">
                                    Buka
                                </span>
                                <span v-else class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400">
                                    Tutup
                                </span>
                            </td>
                            <td class="p-4 text-right space-x-2">
                                <Link v-if="$can('manage-presence-sessions')" :href="route('admin.presence-sessions.edit', session.id)" class="text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300">
                                    <Edit :size="18" class="inline" />
                                </Link>
                                <button v-if="$can('manage-presence-sessions')" @click="confirmDelete(session)" class="text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300">
                                    <Trash2 :size="18" class="inline" />
                                </button>
                            </td>
                        </tr>
                        <tr v-if="sessions.data.length === 0">
                            <td colspan="6" class="p-8 text-center">
                                <EmptyState 
                                    :icon="CalendarClock" 
                                    title="Belum ada sesi" 
                                    description="Tidak ada sesi presensi yang ditemukan." 
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </TableWrapper>

            <div v-if="sessions.data.length > 0" class="p-4 border-t border-gray-100 dark:border-gray-800">
                <Pagination :links="sessions.links" :from="sessions.from" :to="sessions.to" :total="sessions.total" />
            </div>
        </CardWrapper>

        <!-- Delete Modal -->
        <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm">
            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Hapus Sesi</h3>
                <p class="text-gray-600 dark:text-gray-400 mb-6">Apakah Anda yakin ingin menghapus sesi "{{ itemToDelete?.name }}"? Data logs presensi yang terkait juga akan dihapus.</p>
                <div class="flex justify-end gap-3">
                    <button @click="showDeleteModal = false" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition-colors">Batal</button>
                    <PrimaryButton @click="executeDelete" label="Hapus" :isLoading="deleteForm.processing" class="!bg-red-600 hover:!bg-red-700" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
"@
Set-Content -Path "$basePath\PresenceSessions\Index.vue" -Value $content

# --- PresenceSessions/Create.vue ---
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
    date: '',
    start_time: '',
    end_time: '',
    is_auto_close: true,
    status: 'open',
});

const submit = () => {
    form.post(route('admin.presence-sessions.store'));
};
</script>

<template>
    <Head title="Tambah Sesi" />
    <AuthenticatedLayout>
        <PageHeader title="Tambah Sesi Manual" subtitle="Buat sesi presensi khusus." showBack :backUrl="route('admin.presence-sessions.index')" />
        <CardWrapper class="p-6">
            <form @submit.prevent="submit" class="space-y-6 max-w-2xl">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Nama Sesi</label>
                    <TextInput v-model="form.name" class="w-full" placeholder="Contoh: Rapat Paripurna" required />
                    <div v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Tanggal</label>
                    <input type="date" v-model="form.date" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm" required />
                    <div v-if="form.errors.date" class="text-red-500 text-xs mt-1">{{ form.errors.date }}</div>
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
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Status Sesi</label>
                    <select v-model="form.status" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm" required>
                        <option value="open">Buka (Berjalan)</option>
                        <option value="closed">Tutup (Selesai)</option>
                    </select>
                </div>

                <div class="pt-4 flex justify-end">
                    <PrimaryButton type="submit" label="Simpan" :isLoading="form.processing" />
                </div>
            </form>
        </CardWrapper>
    </AuthenticatedLayout>
</template>
"@
Set-Content -Path "$basePath\PresenceSessions\Create.vue" -Value $content

# --- PresenceSessions/Edit.vue ---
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
    session: Object,
});

const form = useForm({
    name: props.session.name,
    date: props.session.date,
    start_time: props.session.start_time.substring(0, 5),
    end_time: props.session.end_time.substring(0, 5),
    is_auto_close: props.session.is_auto_close === 1,
    status: props.session.status,
});

const submit = () => {
    form.put(route('admin.presence-sessions.update', props.session.id));
};
</script>

<template>
    <Head title="Edit Sesi" />
    <AuthenticatedLayout>
        <PageHeader title="Edit Sesi" subtitle="Ubah data sesi presensi." showBack :backUrl="route('admin.presence-sessions.index')" />
        <CardWrapper class="p-6">
            <form @submit.prevent="submit" class="space-y-6 max-w-2xl">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Nama Sesi</label>
                    <TextInput v-model="form.name" class="w-full" required />
                    <div v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Tanggal</label>
                    <input type="date" v-model="form.date" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm" required />
                    <div v-if="form.errors.date" class="text-red-500 text-xs mt-1">{{ form.errors.date }}</div>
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
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Status Sesi</label>
                    <select v-model="form.status" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm" required>
                        <option value="open">Buka (Berjalan)</option>
                        <option value="closed">Tutup (Selesai)</option>
                    </select>
                </div>

                <div class="pt-4 flex justify-end">
                    <PrimaryButton type="submit" label="Simpan Perubahan" :isLoading="form.processing" />
                </div>
            </form>
        </CardWrapper>
    </AuthenticatedLayout>
</template>
"@
Set-Content -Path "$basePath\PresenceSessions\Edit.vue" -Value $content
