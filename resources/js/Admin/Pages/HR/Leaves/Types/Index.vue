<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Modal from '@/Components/UI/Modal.vue';
import Badge from '@/Components/Badge.vue';
import { CalendarRange, Plus, Edit, Trash2 } from 'lucide-vue-next';

const props = defineProps({
    leaveTypes: Object
});

const isModalOpen = ref(false);
const isEditing = ref(false);
const editingId = ref(null);

const form = useForm({
    name: '',
    code: '',
    is_paid: true,
    is_half_day_allowed: true,
    accrual_type: 'yearly_upfront',
    accrual_rate: 12,
    max_balance: 12,
    is_active: true
});

const openCreateModal = () => {
    form.reset();
    isEditing.value = false;
    isModalOpen.value = true;
};

const openEditModal = (type) => {
    isEditing.value = true;
    editingId.value = type.leave_type_id;
    form.name = type.name;
    form.code = type.code;
    form.is_paid = type.is_paid;
    form.is_half_day_allowed = type.is_half_day_allowed;
    form.accrual_type = type.accrual_type;
    form.accrual_rate = type.accrual_rate;
    form.max_balance = type.max_balance;
    form.is_active = type.is_active;
    isModalOpen.value = true;
};

const submit = () => {
    if (isEditing.value) {
        form.put(route('admin.leaves.types.update', editingId.value), {
            onSuccess: () => {
                isModalOpen.value = false;
            }
        });
    } else {
        form.post(route('admin.leaves.types.store'), {
            onSuccess: () => {
                isModalOpen.value = false;
            }
        });
    }
};

const deleteType = (id) => {
    if (confirm('Yakin ingin menghapus tipe cuti ini?')) {
        router.delete(route('admin.leaves.types.destroy', id));
    }
};
</script>

<template>
    <Head title="Master Tipe Cuti" />
    <AuthenticatedLayout>
        <PageHeader title="Master Tipe Cuti" subtitle="Kelola jenis cuti, hak cuti (paid/unpaid) dan limit saldo">
            <template #icon>
                <CalendarRange class="w-6 h-6 text-primary" />
            </template>
            <template #actions>
                <button @click="openCreateModal" class="btn btn-primary">
                    <Plus class="w-4 h-4 mr-2" /> Tambah Tipe Cuti
                </button>
            </template>
        </PageHeader>

        <div class="card mt-6">
            <div class="table-responsive">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Tipe Cuti</th>
                            <th>Tipe Accrual</th>
                            <th>Rate (Hari)</th>
                            <th>Paid Leave</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="type in leaveTypes.data" :key="type.leave_type_id">
                            <td class="font-bold text-slate-700">{{ type.code }}</td>
                            <td>{{ type.name }}</td>
                            <td>
                                <span v-if="type.accrual_type === 'yearly_upfront'">Tahunan di Awal</span>
                                <span v-else-if="type.accrual_type === 'monthly_accrual'">Bulanan Pro-rata</span>
                                <span v-else>Tidak Ada Saldo</span>
                            </td>
                            <td>{{ type.accrual_rate }}</td>
                            <td>
                                <Badge :variant="type.is_paid ? 'success' : 'danger'">
                                    {{ type.is_paid ? 'Ya (Paid)' : 'Tidak (Unpaid)' }}
                                </Badge>
                            </td>
                            <td>
                                <Badge :variant="type.is_active ? 'success' : 'secondary'">
                                    {{ type.is_active ? 'Aktif' : 'Nonaktif' }}
                                </Badge>
                            </td>
                            <td class="text-right space-x-2">
                                <button @click="openEditModal(type)" class="btn btn-sm btn-light p-2">
                                    <Edit class="w-4 h-4" />
                                </button>
                                <button @click="deleteType(type.leave_type_id)" class="btn btn-sm btn-outline-danger p-2">
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </td>
                        </tr>
                        <tr v-if="leaveTypes.data.length === 0">
                            <td colspan="7" class="text-center py-6 text-slate-500">Belum ada data tipe cuti.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Form Modal -->
        <Modal :show="isModalOpen" @close="isModalOpen = false" maxWidth="md">
            <form @submit.prevent="submit" class="p-6">
                <h3 class="text-lg font-bold text-slate-900 mb-6">
                    {{ isEditing ? 'Edit Tipe Cuti' : 'Tambah Tipe Cuti' }}
                </h3>

                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">Kode Cuti</label>
                            <input type="text" v-model="form.code" class="form-input" required placeholder="Cth: CT" />
                            <div v-if="form.errors.code" class="text-sm text-danger mt-1">{{ form.errors.code }}</div>
                        </div>
                        <div>
                            <label class="form-label">Nama Cuti</label>
                            <input type="text" v-model="form.name" class="form-input" required placeholder="Cth: Cuti Tahunan" />
                            <div v-if="form.errors.name" class="text-sm text-danger mt-1">{{ form.errors.name }}</div>
                        </div>
                    </div>

                    <div>
                        <label class="form-label">Tipe Accrual (Generasi Saldo)</label>
                        <select v-model="form.accrual_type" class="form-select">
                            <option value="yearly_upfront">Diberikan Penuh di Awal Tahun (Yearly)</option>
                            <option value="monthly_accrual">Di-generate Bulanan Pro-rata (Monthly)</option>
                            <option value="none">Tanpa Saldo Maksimal (Unlimited)</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-4" v-if="form.accrual_type !== 'none'">
                        <div>
                            <label class="form-label">Jumlah Saldo / Accrual Rate</label>
                            <input type="number" step="0.5" v-model="form.accrual_rate" class="form-input" />
                            <small class="text-slate-500 block mt-1" v-if="form.accrual_type === 'monthly_accrual'">*Per bulan</small>
                            <small class="text-slate-500 block mt-1" v-if="form.accrual_type === 'yearly_upfront'">*Per tahun</small>
                        </div>
                        <div>
                            <label class="form-label">Maksimal Saldo (Cap)</label>
                            <input type="number" step="0.5" v-model="form.max_balance" class="form-input" />
                        </div>
                    </div>

                    <div class="flex items-center mt-4">
                        <input type="checkbox" id="is_paid" v-model="form.is_paid" class="w-4 h-4 text-primary rounded border-slate-300 focus:ring-primary" />
                        <label for="is_paid" class="ml-2 text-sm text-slate-700">Paid Leave (Gaji tidak dipotong)</label>
                    </div>

                    <div class="flex items-center">
                        <input type="checkbox" id="is_half_day" v-model="form.is_half_day_allowed" class="w-4 h-4 text-primary rounded border-slate-300 focus:ring-primary" />
                        <label for="is_half_day" class="ml-2 text-sm text-slate-700">Izinkan Cuti Setengah Hari</label>
                    </div>

                    <div class="flex items-center pt-2 border-t mt-4">
                        <input type="checkbox" id="is_active" v-model="form.is_active" class="w-4 h-4 text-primary rounded border-slate-300 focus:ring-primary" />
                        <label for="is_active" class="ml-2 text-sm font-medium text-slate-700">Status Aktif</label>
                    </div>
                </div>

                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" @click="isModalOpen = false" class="btn btn-light">Batal</button>
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">Simpan</button>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
