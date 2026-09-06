<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import { CreditCard, ArrowLeft, Upload, X } from 'lucide-vue-next';

const props = defineProps({
    employees: Array,
    expenseAccounts: Array
});

const form = useForm({
    employee_id: '',
    date: new Date().toISOString().split('T')[0],
    description: '',
    amount: '',
    expense_account_id: '',
    attachments: []
});

const fileInput = ref(null);

const handleFileUpload = (e) => {
    const files = e.target.files;
    for(let i = 0; i < files.length; i++) {
        form.attachments.push(files[i]);
    }
    // reset input so same file can be selected again if removed
    fileInput.value.value = '';
};

const removeAttachment = (index) => {
    form.attachments.splice(index, 1);
};

const submit = () => {
    form.post(route('admin.reimbursements.store'));
};
</script>

<template>
    <Head title="Buat Reimbursement" />
    <AuthenticatedLayout>
        <PageHeader title="Buat Reimbursement" subtitle="Ajukan klaim biaya baru">
            <template #icon>
                <CreditCard class="w-6 h-6 text-primary" />
            </template>
            <template #actions>
                <Link :href="route('admin.reimbursements.index')" class="btn btn-light">
                    <ArrowLeft class="w-4 h-4 mr-2" /> Kembali
                </Link>
            </template>
        </PageHeader>

        <div class="card mt-6 max-w-3xl mx-auto">
            <form @submit.prevent="submit" class="p-6 space-y-6">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="form-label">Karyawan (Pengaju) <span class="text-danger">*</span></label>
                        <select v-model="form.employee_id" class="form-select" required>
                            <option value="" disabled>Pilih Karyawan...</option>
                            <option v-for="emp in employees" :key="emp.id" :value="emp.id">
                                {{ emp.employee_code }} - {{ emp.first_name }} {{ emp.last_name }}
                            </option>
                        </select>
                        <div v-if="form.errors.employee_id" class="text-sm text-danger mt-1">{{ form.errors.employee_id }}</div>
                    </div>

                    <div>
                        <label class="form-label">Tanggal Pengajuan <span class="text-danger">*</span></label>
                        <input type="date" v-model="form.date" class="form-input" required />
                        <div v-if="form.errors.date" class="text-sm text-danger mt-1">{{ form.errors.date }}</div>
                    </div>
                </div>

                <div>
                    <label class="form-label">Keterangan / Tujuan Klaim <span class="text-danger">*</span></label>
                    <textarea v-model="form.description" rows="3" class="form-input" required placeholder="Cth: Pembelian tiket pesawat meeting klien A"></textarea>
                    <div v-if="form.errors.description" class="text-sm text-danger mt-1">{{ form.errors.description }}</div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="form-label">Jumlah Klaim (Rp) <span class="text-danger">*</span></label>
                        <input type="number" v-model="form.amount" class="form-input" required step="1" min="1" placeholder="0" />
                        <div v-if="form.errors.amount" class="text-sm text-danger mt-1">{{ form.errors.amount }}</div>
                    </div>

                    <div>
                        <label class="form-label">Beban Akun Jurnal (Expense COA) <span class="text-danger">*</span></label>
                        <select v-model="form.expense_account_id" class="form-select" required>
                            <option value="" disabled>Pilih Akun Beban...</option>
                            <option v-for="acc in expenseAccounts" :key="acc.account_id" :value="acc.account_id">
                                {{ acc.account_number }} - {{ acc.account_name }}
                            </option>
                        </select>
                        <div v-if="form.errors.expense_account_id" class="text-sm text-danger mt-1">{{ form.errors.expense_account_id }}</div>
                    </div>
                </div>

                <div>
                    <label class="form-label">Lampiran Bukti (Struk/Nota)</label>
                    <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-slate-300 border-dashed rounded-md hover:bg-slate-50 transition-colors">
                        <div class="space-y-1 text-center">
                            <Upload class="mx-auto h-12 w-12 text-slate-400" />
                            <div class="flex text-sm text-slate-600 justify-center">
                                <label for="file-upload" class="relative cursor-pointer bg-white rounded-md font-medium text-primary hover:text-primary-dark focus-within:outline-none focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-primary">
                                    <span>Upload file bukti</span>
                                    <input id="file-upload" type="file" multiple class="sr-only" ref="fileInput" @change="handleFileUpload" accept="image/*,.pdf">
                                </label>
                                <p class="pl-1">atau drag and drop</p>
                            </div>
                            <p class="text-xs text-slate-500">PNG, JPG, PDF up to 5MB</p>
                        </div>
                    </div>
                    
                    <!-- File List -->
                    <ul v-if="form.attachments.length > 0" class="mt-4 border rounded-md divide-y divide-slate-200">
                        <li v-for="(file, index) in form.attachments" :key="index" class="pl-3 pr-4 py-3 flex items-center justify-between text-sm">
                            <div class="w-0 flex-1 flex items-center">
                                <FileText class="flex-shrink-0 h-5 w-5 text-slate-400" />
                                <span class="ml-2 flex-1 w-0 truncate">{{ file.name }}</span>
                            </div>
                            <div class="ml-4 flex-shrink-0">
                                <button type="button" @click="removeAttachment(index)" class="font-medium text-danger hover:text-red-500">
                                    <X class="w-4 h-4" />
                                </button>
                            </div>
                        </li>
                    </ul>
                </div>

                <div class="pt-4 flex justify-end">
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Draft' }}
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
