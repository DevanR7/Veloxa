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
import { Plus, Edit, Trash2, Search, Building, Hash, Activity, Users } from 'lucide-vue-next';
import throttle from 'lodash/throttle';

const props = defineProps({
    departments: Object,
    departmentTree: Array,
    allDepartments: Array,
    filters: Object,
});

const search = ref(props.filters.search || '');

const searchData = throttle(() => {
    router.get(route('admin.departments.index'), { search: search.value }, { preserveState: true, replace: true });
}, 300);

// Modal Logic
const isModalOpen = ref(false);
const modalMode = ref('create'); // 'create' or 'edit'
const editingId = ref(null);

const form = useForm({
    name: '',
    code: '',
    parent_department_id: null,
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

const openEditModal = (department) => {
    modalMode.value = 'edit';
    editingId.value = department.id;
    form.name = department.name;
    form.code = department.code || '';
    form.parent_department_id = department.parent_department_id || null;
    form.is_active = (department.is_active === 1 || department.is_active === true) ? '1' : '0';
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
        parent_department_id: form.parent_department_id,
        is_active: form.is_active === '1'
    };

    if (modalMode.value === 'create') {
        router.post(route('admin.departments.store'), submitData, {
            onSuccess: () => closeModal(),
        });
    } else {
        router.put(route('admin.departments.update', editingId.value), submitData, {
            onSuccess: () => closeModal(),
        });
    }
};

const deleteDepartment = (id) => {
    if (confirm('Apakah Anda yakin ingin menghapus departemen ini?')) {
        router.delete(route('admin.departments.destroy', id), {
            preserveScroll: true
        });
    }
};
</script>

<template>
    <Head title="Manajemen Departemen" />

    <AuthenticatedLayout>
        <PageHeader title="Manajemen Departemen" subtitle="Kelola struktur departemen dan divisi perusahaan.">
            <PrimaryButton v-if="$page.props.auth.user?.permissions.includes('create-departments')" label="Tambah Departemen" :icon="Plus" @click="openCreateModal" />
        </PageHeader>

        <CardWrapper>
            <!-- Toolbar -->
            <div class="p-4 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-t-2xl">
                <div class="flex items-center gap-3 w-full sm:w-auto">
                    <!-- Additional filters can go here -->
                </div>
                <div class="w-full sm:w-80 shrink-0">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari departemen atau kode..." @input="searchData" />
                </div>
            </div>

            <ResponsiveTable :items="departments.data">
                <template #desktop>
                    <DataTable :value="departments.data" dataKey="id" :paginator="false" hoverableRows>
                        <Column field="name" header="Nama Departemen" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-2">
                                    <Building class="w-4 h-4 text-gray-400 shrink-0" />
                                    <span class="font-medium text-gray-900 dark:text-gray-100">{{ data.name }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column field="code" header="Kode" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-2">
                                    <Hash class="w-4 h-4 text-gray-400 shrink-0" />
                                    <span class="text-gray-600 dark:text-gray-400">{{ data.code || '-' }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column field="parent.name" header="Induk Departemen" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-2">
                                    <span class="text-gray-600 dark:text-gray-400">
                                        {{ data.parent ? data.parent.name : '-' }}
                                    </span>
                                </div>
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
                                    <TableActionButton v-if="$page.props.auth.user?.permissions.includes('edit-departments')" :icon="Edit" @click="openEditModal(data)" title="Edit" severity="info" />
                                    <TableActionButton v-if="$page.props.auth.user?.permissions.includes('delete-departments')" :icon="Trash2" @click="deleteDepartment(data.id)" title="Hapus" severity="danger" />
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
                                <p class="text-xs text-gray-500">{{ item.code || '-' }}</p>
                            </div>
                            <Tag :value="item.is_active ? 'Aktif' : 'Non-aktif'" :severity="item.is_active ? 'success' : 'danger'" />
                        </div>
                        <div class="text-sm">
                            <span class="text-gray-500">Jumlah Karyawan: </span>
                            <span class="font-medium text-gray-900 dark:text-gray-100">{{ item.employees_count }}</span>
                        </div>
                        <div class="flex gap-2 pt-2">
                            <TableActionButton v-if="$page.props.auth.user?.permissions.includes('edit-departments')" :icon="Edit" @click="openEditModal(item)" title="Edit" severity="info" class="flex-1 justify-center" />
                            <TableActionButton v-if="$page.props.auth.user?.permissions.includes('delete-departments')" :icon="Trash2" @click="deleteDepartment(item.id)" title="Hapus" severity="danger" class="flex-1 justify-center" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator
                v-if="departments.total > 0"
                :totalRecords="departments.total"
                :rows="departments.per_page"
                :first="(departments.current_page - 1) * departments.per_page"
                @page="(e) => router.get(route('admin.departments.index'), { search: search.value, page: e.page + 1, per_page: e.rows }, { preserveState: true })"
            />
        </CardWrapper>

        <!-- Create/Edit Modal -->
        <Modal :show="isModalOpen" :header="modalMode === 'create' ? 'Tambah Departemen' : 'Edit Departemen'" maxWidth="md" @close="closeModal">
            <form @submit.prevent="submit" class="space-y-5 p-2">
                <TextInput
                    v-model="form.name"
                    label="Nama Departemen"
                    :leftIcon="Building"
                    placeholder="Contoh: HRD & General Affair"
                    :errorMessage="form.errors.name"
                    required
                />

                <TextInput
                    v-model="form.code"
                    label="Kode Departemen (Opsional)"
                    :leftIcon="Hash"
                    placeholder="Contoh: HRD"
                    :errorMessage="form.errors.code"
                />

                <SelectInput
                    v-model="form.parent_department_id"
                    label="Induk Departemen (Parent)"
                    :leftIcon="Building"
                    :options="allDepartments.filter(d => d.id !== editingId)"
                    optionLabel="name"
                    optionValue="id"
                    placeholder="Pilih Induk (Paling atas jika kosong)"
                    :errorMessage="form.errors.parent_department_id"
                />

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
