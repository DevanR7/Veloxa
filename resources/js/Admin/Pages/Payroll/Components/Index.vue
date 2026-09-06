<script setup>
import { ref } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Badge from '@/Components/Badge.vue';
import Modal from '@/Components/UI/Modal.vue';
import { Settings, Plus, Edit, Trash2 } from 'lucide-vue-next';

const props = defineProps({
    components: Object,
    accounts: Array,
    filters: Object
});

const isCreating = ref(false);
const isEditing = ref(false);
const showDeleteConfirm = ref(false);
const selectedComponent = ref(null);

const form = useForm({
    name: '',
    type: 'earning',
    amount_type: 'fixed',
    default_amount: '',
    formula: '',
    prorate_method: 'working_days',
    is_taxable: true,
    account_id: '',
    is_active: true
});

const openCreate = () => {
    form.reset();
    isCreating.value = true;
};

const openEdit = (comp) => {
    selectedComponent.value = comp;
    form.name = comp.name;
    form.type = comp.type;
    form.amount_type = comp.amount_type;
    form.default_amount = comp.default_amount;
    form.formula = comp.formula;
    form.prorate_method = comp.prorate_method;
    form.is_taxable = comp.is_taxable;
    form.account_id = comp.account_id;
    form.is_active = comp.is_active;
    isEditing.value = true;
};

const save = () => {
    if (isEditing.value) {
        form.put(route('admin.payroll.components.update', selectedComponent.value.component_id), {
            onSuccess: () => {
                isEditing.value = false;
            }
        });
    } else {
        form.post(route('admin.payroll.components.store'), {
            onSuccess: () => {
                isCreating.value = false;
            }
        });
    }
};

const openDelete = (comp) => {
    selectedComponent.value = comp;
    showDeleteConfirm.value = true;
};

const deleteComponent = () => {
    router.delete(route('admin.payroll.components.destroy', selectedComponent.value.component_id), {
        onSuccess: () => {
            showDeleteConfirm.value = false;
        }
    });
};
</script>

<template>
    <Head title="Master Komponen Gaji" />
    <AuthenticatedLayout>
        <PageHeader title="Master Komponen Gaji" subtitle="Kelola komponen penambah dan pengurang gaji karyawan">
            <template #icon>
                <Settings class="w-6 h-6 text-primary" />
            </template>
            <template #actions>
                <button @click="openCreate" class="btn btn-primary">
                    <Plus class="w-4 h-4 mr-2" />
                    Tambah Komponen
                </button>
            </template>
        </PageHeader>

        <div class="card mt-6">
            <div class="table-responsive">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th>Nama Komponen</th>
                            <th>Tipe</th>
                            <th>Tipe Nilai</th>
                            <th>Nilai Default</th>
                            <th>Metode Prorata</th>
                            <th>Akun GL</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="comp in components.data" :key="comp.component_id">
                            <td>
                                <div class="font-medium text-slate-900">{{ comp.name }}</div>
                                <div v-if="comp.is_taxable" class="text-xs text-slate-500">Taxable (PPh 21)</div>
                            </td>
                            <td>
                                <Badge :variant="comp.type === 'earning' ? 'success' : 'danger'">
                                    {{ comp.type === 'earning' ? 'Pendapatan' : 'Potongan' }}
                                </Badge>
                            </td>
                            <td>
                                <span class="capitalize">{{ comp.amount_type }}</span>
                                <div v-if="comp.amount_type === 'formula'" class="text-xs text-slate-500">
                                    {{ comp.formula }}
                                </div>
                            </td>
                            <td>
                                <span v-if="comp.amount_type !== 'formula'">
                                    Rp {{ new Intl.NumberFormat('id-ID').format(comp.default_amount || 0) }}
                                </span>
                                <span v-else>-</span>
                            </td>
                            <td>
                                <Badge variant="secondary" class="capitalize">
                                    {{ comp.prorate_method.replace('_', ' ') }}
                                </Badge>
                            </td>
                            <td>
                                <span v-if="comp.account">
                                    {{ comp.account.account_number }} - {{ comp.account.account_name }}
                                </span>
                                <span v-else class="text-slate-400 italic">Belum Diatur</span>
                            </td>
                            <td>
                                <Badge :variant="comp.is_active ? 'success' : 'secondary'">
                                    {{ comp.is_active ? 'Aktif' : 'Nonaktif' }}
                                </Badge>
                            </td>
                            <td class="text-right">
                                <button @click="openEdit(comp)" class="btn btn-sm btn-light btn-icon mr-2">
                                    <Edit class="w-4 h-4 text-slate-600" />
                                </button>
                                <button @click="openDelete(comp)" class="btn btn-sm btn-light btn-icon" v-if="comp.is_active">
                                    <Trash2 class="w-4 h-4 text-danger" />
                                </button>
                            </td>
                        </tr>
                        <tr v-if="components.data.length === 0">
                            <td colspan="8" class="text-center py-6 text-slate-500">Belum ada komponen gaji.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Form Modal -->
        <Modal :show="isCreating || isEditing" @close="isCreating = false; isEditing = false" maxWidth="lg">
            <div class="p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-4">
                    {{ isEditing ? 'Edit Komponen Gaji' : 'Tambah Komponen Gaji' }}
                </h2>
                
                <form @submit.prevent="save">
                    <div class="space-y-4">
                        <div>
                            <label class="form-label">Nama Komponen <span class="text-danger">*</span></label>
                            <input v-model="form.name" type="text" class="form-input" required />
                            <div v-if="form.errors.name" class="text-sm text-danger mt-1">{{ form.errors.name }}</div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="form-label">Tipe <span class="text-danger">*</span></label>
                                <select v-model="form.type" class="form-select" required>
                                    <option value="earning">Pendapatan (Earning)</option>
                                    <option value="deduction">Potongan (Deduction)</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Tipe Nilai <span class="text-danger">*</span></label>
                                <select v-model="form.amount_type" class="form-select" required>
                                    <option value="fixed">Nominal Tetap (Fixed)</option>
                                    <option value="percentage">Persentase</option>
                                    <option value="formula">Formula (Khusus)</option>
                                </select>
                            </div>
                        </div>

                        <div v-if="form.amount_type !== 'formula'">
                            <label class="form-label">Nilai Default (Rp) / Persentase</label>
                            <input v-model="form.default_amount" type="number" class="form-input" step="0.01" />
                        </div>

                        <div v-if="form.amount_type === 'formula'">
                            <label class="form-label">Formula Dasar</label>
                            <input v-model="form.formula" type="text" class="form-input" placeholder="e.g. basic_salary * 0.05" />
                        </div>

                        <div>
                            <label class="form-label">Metode Prorata <span class="text-danger">*</span></label>
                            <select v-model="form.prorate_method" class="form-select" required>
                                <option value="working_days">Hari Kerja (Presensi)</option>
                                <option value="full_month">Full Bulan (Tanpa Prorata)</option>
                                <option value="calendar_days">Hari Kalender</option>
                            </select>
                            <p class="text-xs text-slate-500 mt-1">Menentukan bagaimana komponen ini dihitung jika karyawan masuk/keluar di tengah bulan.</p>
                        </div>

                        <div>
                            <label class="form-label">Pemetaan Akun Jurnal (GL)</label>
                            <select v-model="form.account_id" class="form-select">
                                <option value="">-- Tidak Dipetakan (Masuk ke akun default THP) --</option>
                                <option v-for="acc in accounts" :key="acc.account_id" :value="acc.account_id">
                                    {{ acc.account_number }} - {{ acc.account_name }}
                                </option>
                            </select>
                        </div>

                        <div class="flex items-center space-x-4">
                            <label class="flex items-center">
                                <input type="checkbox" v-model="form.is_taxable" class="form-checkbox" />
                                <span class="ml-2 text-sm text-slate-700">Dikenakan Pajak (Taxable)</span>
                            </label>
                            
                            <label class="flex items-center" v-if="isEditing">
                                <input type="checkbox" v-model="form.is_active" class="form-checkbox" />
                                <span class="ml-2 text-sm text-slate-700">Aktif</span>
                            </label>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end space-x-3">
                        <button type="button" @click="isCreating = false; isEditing = false" class="btn btn-light">Batal</button>
                        <button type="submit" class="btn btn-primary" :disabled="form.processing">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Delete Modal -->
        <Modal :show="showDeleteConfirm" @close="showDeleteConfirm = false" maxWidth="sm">
            <div class="p-6">
                <h3 class="text-lg font-medium text-slate-900 mb-2">Nonaktifkan Komponen?</h3>
                <p class="text-sm text-slate-500 mb-6">
                    Anda yakin ingin menonaktifkan komponen <strong>{{ selectedComponent?.name }}</strong>? Komponen yang sudah dinonaktifkan tidak akan digunakan dalam perhitungan gaji selanjutnya.
                </p>
                
                <div class="flex justify-end space-x-3">
                    <button @click="showDeleteConfirm = false" class="btn btn-light">Batal</button>
                    <button @click="deleteComponent" class="btn btn-danger">Ya, Nonaktifkan</button>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
