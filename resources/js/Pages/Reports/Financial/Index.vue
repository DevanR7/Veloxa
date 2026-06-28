<script setup>
import { Head, useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { ref, watch } from 'vue';

const props = defineProps({
    startDate: String,
    endDate: String,
    branchId: [String, Number],
    branches: Array,
    
    // Profit & Loss
    labaRugi_pendapatan: Array,
    totalPendapatan: Number,
    labaRugi_hpp: Array,
    totalHPP: Number,
    labaKotor: Number,
    labaRugi_beban: Array,
    totalBeban: Number,
    labaBersih: Number,
    
    // Balance Sheet
    neraca_aset: Array,
    totalAset: Number,
    neraca_liabilitas: Array,
    totalLiabilitas: Number,
    neraca_ekuitas_non_pl: Array,
    ekuitas_labaRugiAkumulasi: Number,
    totalEkuitas: Number,
    totalLiabilitasDanEkuitas: Number,
    
    // Cash Flow
    total_cash_from_operations: Number,
    total_cash_from_investing: Number,
    total_cash_from_financing: Number,
    cf_internal_transfer_net: Number,
    net_increase_cash: Number,
    cash_beginning: Number,
    cash_ending: Number,
});

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(value || 0);
};

const filterForm = useForm({
    start_date: props.startDate,
    end_date: props.endDate,
    branch_id: props.branchId || '',
});

const applyFilter = () => {
    filterForm.get(route('admin.reports.financial.index'), { preserveState: true });
};
</script>

<template>
    <Head title="Laporan Keuangan" />

    <AdminLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Laporan Keuangan</h2>
                <a :href="route('admin.reports.financial.pdf', filterForm.data())" target="_blank" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                    Cetak PDF
                </a>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                
                <!-- Filter -->
                <div class="bg-white p-6 shadow-sm sm:rounded-lg flex gap-4 items-end">
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-gray-700">Tanggal Mulai</label>
                        <input type="date" v-model="filterForm.start_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    </div>
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-gray-700">Tanggal Akhir</label>
                        <input type="date" v-model="filterForm.end_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    </div>
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-gray-700">Cabang</label>
                        <select v-model="filterForm.branch_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            <option value="">Semua Cabang (Konsolidasi)</option>
                            <option v-for="branch in branches" :key="branch.branch_id" :value="branch.branch_id">{{ branch.name }}</option>
                        </select>
                    </div>
                    <div>
                        <button @click="applyFilter" class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm font-medium hover:bg-gray-700">Filter</button>
                    </div>
                </div>

                <!-- Laba Rugi -->
                <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                    <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-bold text-gray-900">Laba Rugi (Profit & Loss)</h3>
                    </div>
                    <div class="p-6">
                        <h4 class="font-bold text-gray-700 mb-2">Pendapatan</h4>
                        <div v-for="acc in labaRugi_pendapatan" :key="acc.account_id" class="flex justify-between text-sm py-1 border-b border-gray-100">
                            <span>{{ acc.account_number }} - {{ acc.account_name }}</span>
                            <span>{{ formatCurrency(acc.total_credit - acc.total_debit) }}</span>
                        </div>
                        <div class="flex justify-between font-bold text-sm py-2 bg-gray-50 px-2 mt-2">
                            <span>Total Pendapatan</span>
                            <span>{{ formatCurrency(totalPendapatan) }}</span>
                        </div>

                        <h4 class="font-bold text-gray-700 mt-6 mb-2">Harga Pokok Penjualan (HPP)</h4>
                        <div v-for="acc in labaRugi_hpp" :key="acc.account_id" class="flex justify-between text-sm py-1 border-b border-gray-100">
                            <span>{{ acc.account_number }} - {{ acc.account_name }}</span>
                            <span>{{ formatCurrency(acc.total_debit - acc.total_credit) }}</span>
                        </div>
                        <div class="flex justify-between font-bold text-sm py-2 bg-gray-50 px-2 mt-2">
                            <span>Total HPP</span>
                            <span>{{ formatCurrency(totalHPP) }}</span>
                        </div>

                        <div class="flex justify-between font-bold text-base py-3 bg-indigo-50 text-indigo-900 px-4 mt-4 rounded">
                            <span>Laba Kotor</span>
                            <span>{{ formatCurrency(labaKotor) }}</span>
                        </div>

                        <h4 class="font-bold text-gray-700 mt-6 mb-2">Beban Operasional</h4>
                        <div v-for="acc in labaRugi_beban" :key="acc.account_id" class="flex justify-between text-sm py-1 border-b border-gray-100">
                            <span>{{ acc.account_number }} - {{ acc.account_name }}</span>
                            <span>{{ formatCurrency(acc.total_debit - acc.total_credit) }}</span>
                        </div>
                        <div class="flex justify-between font-bold text-sm py-2 bg-gray-50 px-2 mt-2">
                            <span>Total Beban</span>
                            <span>{{ formatCurrency(totalBeban) }}</span>
                        </div>

                        <div class="flex justify-between font-bold text-lg py-4 bg-green-100 text-green-900 px-4 mt-6 rounded">
                            <span>Laba Bersih (Net Income)</span>
                            <span>{{ formatCurrency(labaBersih) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Neraca -->
                <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                    <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-bold text-gray-900">Neraca (Balance Sheet)</h3>
                    </div>
                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div>
                            <h4 class="font-bold text-gray-700 mb-2 border-b pb-2">Aset</h4>
                            <div v-for="acc in neraca_aset" :key="acc.account_id" class="flex justify-between text-sm py-1 border-b border-gray-100">
                                <span>{{ acc.account_number }} - {{ acc.account_name }}</span>
                                <span>{{ formatCurrency(acc.balance) }}</span>
                            </div>
                            <div class="flex justify-between font-bold text-sm py-2 bg-gray-50 px-2 mt-4 rounded border">
                                <span>Total Aset</span>
                                <span>{{ formatCurrency(totalAset) }}</span>
                            </div>
                        </div>
                        
                        <div>
                            <h4 class="font-bold text-gray-700 mb-2 border-b pb-2">Liabilitas & Ekuitas</h4>
                            
                            <h5 class="font-semibold text-gray-600 mt-4 text-xs uppercase tracking-wider">Liabilitas</h5>
                            <div v-for="acc in neraca_liabilitas" :key="acc.account_id" class="flex justify-between text-sm py-1 border-b border-gray-100">
                                <span>{{ acc.account_number }} - {{ acc.account_name }}</span>
                                <span>{{ formatCurrency(acc.balance) }}</span>
                            </div>
                            <div class="flex justify-between font-bold text-sm py-2 bg-gray-50 px-2 mt-2">
                                <span>Total Liabilitas</span>
                                <span>{{ formatCurrency(totalLiabilitas) }}</span>
                            </div>

                            <h5 class="font-semibold text-gray-600 mt-6 text-xs uppercase tracking-wider">Ekuitas</h5>
                            <div v-for="acc in neraca_ekuitas_non_pl" :key="acc.account_id" class="flex justify-between text-sm py-1 border-b border-gray-100">
                                <span>{{ acc.account_number }} - {{ acc.account_name }}</span>
                                <span>{{ formatCurrency(acc.balance) }}</span>
                            </div>
                            <div class="flex justify-between text-sm py-1 border-b border-gray-100 text-indigo-700 font-medium">
                                <span>Laba Berjalan / Akumulasi (Net Income)</span>
                                <span>{{ formatCurrency(ekuitas_labaRugiAkumulasi) }}</span>
                            </div>
                            <div class="flex justify-between font-bold text-sm py-2 bg-gray-50 px-2 mt-2">
                                <span>Total Ekuitas</span>
                                <span>{{ formatCurrency(totalEkuitas) }}</span>
                            </div>

                            <div class="flex justify-between font-bold text-sm py-2 bg-gray-100 px-2 mt-6 rounded border border-gray-300">
                                <span>Total Liabilitas & Ekuitas</span>
                                <span>{{ formatCurrency(totalLiabilitasDanEkuitas) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AdminLayout>
</template>
