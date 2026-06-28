<script setup>
import { Head, useForm, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { computed } from 'vue';

const props = defineProps({
    accounts: Array,
});

const form = useForm({
    name: '',
    description: '',
    frequency: 'monthly',
    start_date: new Date().toISOString().substr(0, 10),
    end_date: '',
    items: [
        { chart_of_account_id: '', debit: 0, credit: 0, description: '' },
        { chart_of_account_id: '', debit: 0, credit: 0, description: '' },
    ]
});

const addItem = () => {
    form.items.push({ chart_of_account_id: '', debit: 0, credit: 0, description: '' });
};

const removeItem = (index) => {
    if (form.items.length > 2) {
        form.items.splice(index, 1);
    }
};

const totalDebit = computed(() => {
    return form.items.reduce((sum, item) => sum + (parseFloat(item.debit) || 0), 0);
});

const totalCredit = computed(() => {
    return form.items.reduce((sum, item) => sum + (parseFloat(item.credit) || 0), 0);
});

const isBalanced = computed(() => {
    return Math.abs(totalDebit.value - totalCredit.value) < 0.01 && totalDebit.value > 0;
});

const submit = () => {
    if (!isBalanced.value) {
        alert('Total Debit dan Kredit harus seimbang dan tidak boleh 0.');
        return;
    }
    form.post(route('admin.recurring-journals.store'));
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(value || 0);
};
</script>

<template>
    <Head title="Buat Jurnal Berulang" />

    <AdminLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Buat Jadwal Jurnal Berulang (Recurring)</h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <form @submit.prevent="submit" class="space-y-6">
                    <!-- General Setup -->
                    <div class="bg-white shadow-sm sm:rounded-lg p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4 border-b pb-2">Informasi Jadwal</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Nama Jadwal Jurnal</label>
                                <input type="text" v-model="form.name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="Contoh: Sewa Gedung Bulanan">
                                <p v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</p>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Frekuensi</label>
                                <select v-model="form.frequency" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                    <option value="daily">Harian</option>
                                    <option value="weekly">Mingguan</option>
                                    <option value="monthly">Bulanan</option>
                                    <option value="yearly">Tahunan</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700">Tanggal Mulai (Start Date)</label>
                                <input type="date" v-model="form.start_date" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700">Tanggal Selesai (End Date) - Opsional</label>
                                <input type="date" v-model="form.end_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                <p class="text-xs text-gray-500 mt-1">Biarkan kosong jika berlaku seterusnya.</p>
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">Keterangan Umum</label>
                                <textarea v-model="form.description" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Journal Items -->
                    <div class="bg-white shadow-sm sm:rounded-lg p-6">
                        <div class="flex justify-between items-center mb-4 border-b pb-2">
                            <h3 class="text-lg font-medium text-gray-900">Ayat Jurnal (Template)</h3>
                            <button type="button" @click="addItem" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">+ Tambah Baris</button>
                        </div>
                        
                        <div class="space-y-4">
                            <div v-for="(item, index) in form.items" :key="index" class="flex gap-4 items-start">
                                <div class="w-1/3">
                                    <label v-if="index === 0" class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Akun</label>
                                    <select v-model="item.chart_of_account_id" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        <option value="" disabled>Pilih Akun</option>
                                        <option v-for="acc in accounts" :key="acc.account_id" :value="acc.account_id">
                                            {{ acc.account_number }} - {{ acc.account_name }}
                                        </option>
                                    </select>
                                </div>
                                <div class="w-1/4">
                                    <label v-if="index === 0" class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Keterangan</label>
                                    <input type="text" v-model="item.description" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="Keterangan baris (opsional)">
                                </div>
                                <div class="w-1/6">
                                    <label v-if="index === 0" class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Debit</label>
                                    <input type="number" step="0.01" min="0" v-model="item.debit" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                </div>
                                <div class="w-1/6">
                                    <label v-if="index === 0" class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Kredit</label>
                                    <input type="number" step="0.01" min="0" v-model="item.credit" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                </div>
                                <div class="w-auto pt-2" :class="{'mt-5': index === 0}">
                                    <button type="button" @click="removeItem(index)" v-if="form.items.length > 2" class="text-red-500 hover:text-red-700">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" /></svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="mt-8 border-t pt-4">
                            <div class="flex justify-end gap-16 mr-12 text-sm font-medium">
                                <div class="text-gray-500">Total Debit: <span class="text-gray-900 font-bold ml-2">{{ formatCurrency(totalDebit) }}</span></div>
                                <div class="text-gray-500">Total Kredit: <span class="text-gray-900 font-bold ml-2">{{ formatCurrency(totalCredit) }}</span></div>
                            </div>
                            <div v-if="!isBalanced && (totalDebit > 0 || totalCredit > 0)" class="text-right mt-2 text-red-500 text-sm mr-12">
                                Total Debit dan Kredit harus seimbang! Selisih: {{ formatCurrency(Math.abs(totalDebit - totalCredit)) }}
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-4">
                        <Link :href="route('admin.recurring-journals.index')" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">
                            Batal
                        </Link>
                        <button type="submit" :disabled="form.processing || !isBalanced" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 disabled:opacity-50">
                            Simpan Jadwal Jurnal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
