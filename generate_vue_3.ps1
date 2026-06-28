$basePath = "D:\0_Project\Veloxa\resources\js\Admin\Pages"

# --- PresenceLogs/Index.vue ---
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
import { Plus, Edit, Trash2, FileText, Ban } from 'lucide-vue-next';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { format } from 'date-fns';
import { id } from 'date-fns/locale';

const props = defineProps({
    logs: Object,
    sessions: Array,
    filters: Object,
});

const form = useForm({
    search: props.filters.search || '',
    session_id: props.filters.session_id || '',
});

const search = () => {
    form.get(route('admin.presence-logs.index'), {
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
    deleteForm.delete(route('admin.presence-logs.destroy', itemToDelete.value.id), {
        onSuccess: () => {
            showDeleteModal.value = false;
        }
    });
};

const cancelForm = useForm({});
const executeCancel = (item) => {
    if(confirm('Batalkan presensi ini?')) {
        cancelForm.patch(route('admin.presence-logs.cancel', item.id), {
            preserveScroll: true
        });
    }
};

const formatDateTime = (date) => {
    return format(new Date(date), 'dd MMM yyyy, HH:mm', { locale: id });
};
</script>

<template>
    <Head title="Data Presensi" />

    <AuthenticatedLayout>
        <PageHeader title="Data Presensi (Logs)" subtitle="Kelola seluruh data presensi user.">
            <Link v-if="$can('manage-presence-logs')" :href="route('admin.presence-logs.create')">
                <PrimaryButton label="Tambah Manual" :icon="Plus" />
            </Link>
        </PageHeader>

        <CardWrapper>
            <div class="p-4 flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-gray-100 dark:border-gray-800">
                <div class="w-full md:w-96 flex gap-2">
                    <SearchInput v-model="form.search" @search="search" placeholder="Cari nama user..." />
                </div>
                <div>
                    <select v-model="form.session_id" @change="search" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm text-sm">
                        <option value="">Semua Sesi</option>
                        <option v-for="ses in sessions" :key="ses.id" :value="ses.id">{{ ses.name }}</option>
                    </select>
                </div>
            </div>

            <TableWrapper>
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="p-4 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400">User</th>
                            <th class="p-4 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400">Sesi</th>
                            <th class="p-4 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400">Waktu Presensi</th>
                            <th class="p-4 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400">Status</th>
                            <th class="p-4 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="log in logs.data" :key="log.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                            <td class="p-4">
                                <div class="font-medium text-gray-900 dark:text-gray-100">{{ log.user?.name || 'Unknown' }}</div>
                            </td>
                            <td class="p-4 text-sm text-gray-600 dark:text-gray-300">
                                {{ log.session?.name || 'Unknown' }}
                            </td>
                            <td class="p-4 text-sm text-gray-600 dark:text-gray-300">
                                {{ formatDateTime(log.attended_at) }}
                            </td>
                            <td class="p-4">
                                <span v-if="log.status === 'on_time'" class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">
                                    Hadir Tepat Waktu
                                </span>
                                <span v-else-if="log.status === 'late'" class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400">
                                    Terlambat
                                </span>
                                <span v-else-if="log.status === 'cancelled'" class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400">
                                    Dibatalkan
                                </span>
                            </td>
                            <td class="p-4 text-right space-x-2">
                                <button v-if="$can('manage-presence-logs') && log.status !== 'cancelled'" @click="executeCancel(log)" title="Batalkan" class="text-orange-600 hover:text-orange-800 dark:text-orange-400 dark:hover:text-orange-300">
                                    <Ban :size="18" class="inline" />
                                </button>
                                <Link v-if="$can('manage-presence-logs')" :href="route('admin.presence-logs.edit', log.id)" class="text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300">
                                    <Edit :size="18" class="inline" />
                                </Link>
                                <button v-if="$can('manage-presence-logs')" @click="confirmDelete(log)" class="text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300">
                                    <Trash2 :size="18" class="inline" />
                                </button>
                            </td>
                        </tr>
                        <tr v-if="logs.data.length === 0">
                            <td colspan="5" class="p-8 text-center">
                                <EmptyState 
                                    :icon="FileText" 
                                    title="Belum ada data presensi" 
                                    description="Tidak ada data log presensi yang ditemukan." 
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </TableWrapper>

            <div v-if="logs.data.length > 0" class="p-4 border-t border-gray-100 dark:border-gray-800">
                <Pagination :links="logs.links" :from="logs.from" :to="logs.to" :total="logs.total" />
            </div>
        </CardWrapper>

        <!-- Delete Modal -->
        <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm">
            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Hapus Presensi</h3>
                <p class="text-gray-600 dark:text-gray-400 mb-6">Apakah Anda yakin ingin menghapus data presensi ini secara permanen?</p>
                <div class="flex justify-end gap-3">
                    <button @click="showDeleteModal = false" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition-colors">Batal</button>
                    <PrimaryButton @click="executeDelete" label="Hapus" :isLoading="deleteForm.processing" class="!bg-red-600 hover:!bg-red-700" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
"@
Set-Content -Path "$basePath\PresenceLogs\Index.vue" -Value $content

# --- PresenceLogs/Create.vue ---
$content = @"
<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';

const props = defineProps({
    sessions: Array,
    users: Array,
});

const form = useForm({
    presence_session_id: '',
    user_id: '',
    attended_at: new Date().toISOString().slice(0, 16),
    status: 'on_time',
    notes: '',
});

const submit = () => {
    form.post(route('admin.presence-logs.store'));
};
</script>

<template>
    <Head title="Tambah Presensi Manual" />
    <AuthenticatedLayout>
        <PageHeader title="Tambah Presensi Manual" subtitle="Input presensi staf secara manual." showBack :backUrl="route('admin.presence-logs.index')" />
        <CardWrapper class="p-6">
            <form @submit.prevent="submit" class="space-y-6 max-w-2xl">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Sesi Presensi</label>
                    <select v-model="form.presence_session_id" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm" required>
                        <option value="" disabled>Pilih Sesi</option>
                        <option v-for="ses in sessions" :key="ses.id" :value="ses.id">{{ ses.name }} ({{ ses.date }})</option>
                    </select>
                    <div v-if="form.errors.presence_session_id" class="text-red-500 text-xs mt-1">{{ form.errors.presence_session_id }}</div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">User / Staf</label>
                    <select v-model="form.user_id" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm" required>
                        <option value="" disabled>Pilih User</option>
                        <option v-for="user in users" :key="user.user_id" :value="user.user_id">{{ user.name }} ({{ user.role_id }})</option>
                    </select>
                    <div v-if="form.errors.user_id" class="text-red-500 text-xs mt-1">{{ form.errors.user_id }}</div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Waktu Kehadiran</label>
                    <input type="datetime-local" v-model="form.attended_at" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm" required />
                    <div v-if="form.errors.attended_at" class="text-red-500 text-xs mt-1">{{ form.errors.attended_at }}</div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Status Kehadiran</label>
                    <select v-model="form.status" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm" required>
                        <option value="on_time">Hadir Tepat Waktu</option>
                        <option value="late">Terlambat</option>
                        <option value="cancelled">Dibatalkan</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan Tambahan (Opsional)</label>
                    <TextInput v-model="form.notes" class="w-full" placeholder="Cth: Izin karena sakit" />
                </div>

                <div class="pt-4 flex justify-end">
                    <PrimaryButton type="submit" label="Simpan Data" :isLoading="form.processing" />
                </div>
            </form>
        </CardWrapper>
    </AuthenticatedLayout>
</template>
"@
Set-Content -Path "$basePath\PresenceLogs\Create.vue" -Value $content

# --- PresenceLogs/Edit.vue ---
$content = @"
<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';

const props = defineProps({
    log: Object,
    sessions: Array,
    users: Array,
});

const form = useForm({
    presence_session_id: props.log.presence_session_id,
    user_id: props.log.user_id,
    attended_at: props.log.attended_at ? new Date(props.log.attended_at).toISOString().slice(0, 16) : '',
    status: props.log.status,
    notes: props.log.notes || '',
});

const submit = () => {
    form.put(route('admin.presence-logs.update', props.log.id));
};
</script>

<template>
    <Head title="Edit Presensi" />
    <AuthenticatedLayout>
        <PageHeader title="Edit Data Presensi" subtitle="Ubah data log presensi user." showBack :backUrl="route('admin.presence-logs.index')" />
        <CardWrapper class="p-6">
            <form @submit.prevent="submit" class="space-y-6 max-w-2xl">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Sesi Presensi</label>
                    <select v-model="form.presence_session_id" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm" required>
                        <option value="" disabled>Pilih Sesi</option>
                        <option v-for="ses in sessions" :key="ses.id" :value="ses.id">{{ ses.name }} ({{ ses.date }})</option>
                    </select>
                    <div v-if="form.errors.presence_session_id" class="text-red-500 text-xs mt-1">{{ form.errors.presence_session_id }}</div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">User / Staf</label>
                    <select v-model="form.user_id" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm" required>
                        <option value="" disabled>Pilih User</option>
                        <option v-for="user in users" :key="user.user_id" :value="user.user_id">{{ user.name }}</option>
                    </select>
                    <div v-if="form.errors.user_id" class="text-red-500 text-xs mt-1">{{ form.errors.user_id }}</div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Waktu Kehadiran</label>
                    <input type="datetime-local" v-model="form.attended_at" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm" required />
                    <div v-if="form.errors.attended_at" class="text-red-500 text-xs mt-1">{{ form.errors.attended_at }}</div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Status Kehadiran</label>
                    <select v-model="form.status" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-lg shadow-sm" required>
                        <option value="on_time">Hadir Tepat Waktu</option>
                        <option value="late">Terlambat</option>
                        <option value="cancelled">Dibatalkan</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan Tambahan (Opsional)</label>
                    <TextInput v-model="form.notes" class="w-full" />
                </div>

                <div class="pt-4 flex justify-end">
                    <PrimaryButton type="submit" label="Simpan Perubahan" :isLoading="form.processing" />
                </div>
            </form>
        </CardWrapper>
    </AuthenticatedLayout>
</template>
"@
Set-Content -Path "$basePath\PresenceLogs\Edit.vue" -Value $content
