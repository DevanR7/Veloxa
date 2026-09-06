<script setup>
import { ref } from 'vue';
import { useForm, router, Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import Modal from '@/Components/UI/Modal.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import { Plus, Edit, Trash2, Search, Briefcase, Activity, Users } from 'lucide-vue-next';
import throttle from 'lodash/throttle';

const props = defineProps({
    jobTitles: Object,
    levelOptions: Array,
    filters: Object,
});

const search = ref(props.filters.search || '');

const searchData = throttle(() => {
    router.get(route('admin.job-titles.index'), { search: search.value }, { preserveState: true, replace: true });
}, 300);

// Modal Logic
const isModalOpen = ref(false);
const modalMode = ref('create'); // 'create' or 'edit'
const editingId = ref(null);

const form = useForm({
    name: '',
    code: '',
    level: 1,
    min_salary: null,
    max_salary: null,
    description: '',
    is_active: '1',
});

const statusOptions = [
    { label: 'Aktif', value: '1' },
    { label: 'Non-aktif', value: '0' }
];

const openCreateModal = () => {
    modalMode.value = 'create';
    form.reset();
    form.clearErrors();
    form.is_active = '1';
    isModalOpen.value = true;
};

const openEditModal = (jobTitle) => {
    modalMode.value = 'edit';
    editingId.value = jobTitle.id;
    form.name = jobTitle.name;
    form.code = jobTitle.code || '';
    form.level = jobTitle.level || 1;
    form.min_salary = jobTitle.min_salary;
    form.max_salary = jobTitle.max_salary;
    form.description = jobTitle.description || '';
    form.is_active = (jobTitle.is_active === 1 || jobTitle.is_active === true) ? '1' : '0';
    form.clearErrors();
    isModalOpen.value = true;
};

const closeModal = () => {
    isModalOpen.value = false;
    form.reset();
};

const submit = () => {
    const submitData = {
        name: form.name,
        code: form.code,
        level: form.level,
        min_salary: form.min_salary,
        max_salary: form.max_salary,
        description: form.description,
        is_active: form.is_active === '1'
    };

    if (modalMode.value === 'create') {
        router.post(route('admin.job-titles.store'), submitData, {
            onSuccess: () => closeModal(),
        });
    } else {
        router.put(route('admin.job-titles.update', editingId.value), submitData, {
            onSuccess: () => closeModal(),
        });
    }
};

const deleteJobTitle = (id) => {
    if (confirm('Apakah Anda yakin ingin menghapus jabatan ini?')) {
        router.delete(route('admin.job-titles.destroy', id), {
            preserveScroll: true
        });
    }
};
</script>

<template>
    <Head title="Manajemen Jabatan" />

    <AuthenticatedLayout>
        <PageHeader title="Manajemen Jabatan" subtitle="Kelola posisi dan role jabatan karyawan perusahaan.">
            <PrimaryButton v-if="$page.props.auth.user?.permissions.includes('create-job-titles')" label="Tambah Jabatan" :icon="Plus" @click="openCreateModal" />
        </PageHeader>

        <CardWrapper>
            <!-- Toolbar -->
            <div class="p-4 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-t-2xl">
                <div class="flex items-center gap-3 w-full sm:w-auto">
                    <!-- Additional filters can go here -->
                </div>
                <div class="w-full sm:w-80 shrink-0">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama jabatan..." @input="searchData" />
                </div>
            </div>

            <ResponsiveTable :items="jobTitles.data">
                <template #desktop>
                    <DataTable :value="jobTitles.data" dataKey="id" :paginator="false" hoverableRows>
                        <Column field="code" header="Kode" sortable>
                            <template #body="{ data }">
                                <span class="text-gray-600 dark:text-gray-400">{{ data.code || '-' }}</span>
                            </template>
                        </Column>
                        <Column field="name" header="Nama Jabatan" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-2">
                                    <Briefcase class="w-4 h-4 text-gray-400 shrink-0" />
                                    <span class="font-medium text-gray-900 dark:text-gray-100">{{ data.name }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column field="level" header="Level (Grade)" sortable>
                            <template #body="{ data }">
                                <Tag :value="data.level_label || ('Level ' + data.level)" severity="info" class="!text-xs" />
                            </template>
                        </Column>
                        <Column field="employees_count" header="Jml. Karyawan" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-2">
                                    <Users class="w-4 h-4 text-gray-400 shrink-0" />
                                    <span class="text-gray-900 dark:text-gray-100">{{ data.employees_count }} Orang</span>
                                </div>
                            </template>
                        </Column>
                        <Column field="is_active" header="Status" sortable>
                            <template #body="{ data }">
                                <Tag :value="data.is_active ? 'Aktif' : 'Non-aktif'" :severity="data.is_active ? 'success' : 'danger'" />
                            </template>
                        </Column>
                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <TableActionButton v-if="$page.props.auth.user?.permissions.includes('edit-job-titles')" :icon="Edit" @click="openEditModal(data)" title="Edit" severity="info" />
                                    <TableActionButton v-if="$page.props.auth.user?.permissions.includes('delete-job-titles')" :icon="Trash2" @click="deleteJobTitle(data.id)" title="Hapus" severity="danger" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 space-y-3">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-white">{{ item.name }}</p>
                                <p class="text-sm text-gray-500 mt-1">Jml: {{ item.employees_count }} Karyawan</p>
                            </div>
                            <Tag :value="item.is_active ? 'Aktif' : 'Non-aktif'" :severity="item.is_active ? 'success' : 'danger'" />
                        </div>
                        <div class="flex gap-2 pt-2">
                            <TableActionButton v-if="$page.props.auth.user?.permissions.includes('edit-job-titles')" :icon="Edit" @click="openEditModal(item)" title="Edit" severity="info" class="flex-1 justify-center" />
                            <TableActionButton v-if="$page.props.auth.user?.permissions.includes('delete-job-titles')" :icon="Trash2" @click="deleteJobTitle(item.id)" title="Hapus" severity="danger" class="flex-1 justify-center" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator
                v-if="jobTitles.total > 0"
                :totalRecords="jobTitles.total"
                :rows="jobTitles.per_page"
                :first="(jobTitles.current_page - 1) * jobTitles.per_page"
                @page="(e) => router.get(route('admin.job-titles.index'), { search: search.value, page: e.page + 1, per_page: e.rows }, { preserveState: true })"
            />
        </CardWrapper>

        <!-- Create/Edit Modal -->
        <Modal :show="isModalOpen" :header="modalMode === 'create' ? 'Tambah Jabatan' : 'Edit Jabatan'" maxWidth="md" @close="closeModal">
            <form @submit.prevent="submit" class="space-y-4 p-2">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <TextInput
                        v-model="form.code"
                        label="Kode Jabatan"
                        placeholder="Contoh: MGR"
                        :errorMessage="form.errors.code"
                    />

                    <TextInput
                        v-model="form.name"
                        label="Nama Jabatan"
                        :leftIcon="Briefcase"
                        placeholder="Contoh: Manager Operasional"
                        :errorMessage="form.errors.name"
                        required
                    />
                </div>

                <SelectInput
                    v-model="form.level"
                    label="Level / Grade"
                    :options="levelOptions"
                    optionLabel="label"
                    optionValue="value"
                    :showClear="false"
                    :errorMessage="form.errors.level"
                    required
                />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <TextInput
                        v-model="form.min_salary"
                        label="Gaji Minimum (Opsional)"
                        type="number"
                        placeholder="0"
                        :errorMessage="form.errors.min_salary"
                    />

                    <TextInput
                        v-model="form.max_salary"
                        label="Gaji Maksimum (Opsional)"
                        type="number"
                        placeholder="0"
                        :errorMessage="form.errors.max_salary"
                    />
                </div>

                <SelectInput
                    v-model="form.is_active"
                    label="Status"
                    :leftIcon="Activity"
                    :options="statusOptions"
                    optionLabel="label"
                    optionValue="value"
                    :showClear="false"
                    :errorMessage="form.errors.is_active"
                />
            </form>
            <template #footer>
                <div class="flex justify-end gap-3">
                    <SecondaryButton label="Batal" @click="closeModal" />
                    <PrimaryButton :label="modalMode === 'create' ? 'Simpan' : 'Simpan Perubahan'" :isLoading="form.processing" @click="submit" />
                </div>
            </template>
        </Modal>
    </AuthenticatedLayout>
</template>
