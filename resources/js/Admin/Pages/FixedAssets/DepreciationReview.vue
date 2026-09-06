<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import { PlayCircle, CheckCircle } from 'lucide-vue-next';
import { toast } from 'vue-sonner';

const props = defineProps({
    simulations: Array,
    selectedPeriod: String,
    periods: Array,
    summary: Object
});

const form = ref({
    period: props.selectedPeriod
});

const isLoading = ref(false);

const changePeriod = () => {
    router.get(route('admin.fixed-assets.depreciation.review'), { period: form.value.period }, {
        preserveState: true,
        preserveScroll: true
    });
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(value);
};

const runDepreciation = () => {
    if (!confirm(`Anda yakin ingin mengeksekusi penyusutan untuk periode ini? Jurnal akan diposting secara otomatis.`)) {
        return;
    }
    
    isLoading.value = true;
    router.post(route('admin.fixed-assets.depreciation.run'), { period: form.value.period }, {
        onSuccess: () => {
            toast.success('Penyusutan berhasil dieksekusi.');
        },
        onFinish: () => {
            isLoading.value = false;
        }
    });
};
</script>

<template>
    <Head title="Review Penyusutan Aset" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Review Penyusutan Aset (Draft)" 
            subtitle="Pratinjau penyusutan aset sebelum mengeksekusi dan memposting jurnal ke buku besar."
        />

        <div class="mb-6 flex items-center justify-between bg-white dark:bg-gray-800 p-4 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="w-64">
                <SelectInput 
                    v-model="form.period" 
                    :options="periods" 
                    @change="changePeriod"
                    class="!mb-0"
                />
            </div>
            
            <div class="flex items-center gap-6">
                <div class="text-right">
                    <p class="text-sm text-gray-500">Total Aset</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ summary.total_assets }} Aset</p>
                </div>
                <div class="text-right border-l pl-6 border-gray-200 dark:border-gray-700">
                    <p class="text-sm text-gray-500">Estimasi Beban Penyusutan</p>
                    <p class="text-xl font-bold text-red-600 dark:text-red-400">{{ formatCurrency(summary.total_amount) }}</p>
                </div>
                <PrimaryButton 
                    v-if="summary.total_assets > 0"
                    @click="runDepreciation" 
                    :icon="PlayCircle" 
                    label="Approve & Post Jurnal" 
                    class="ml-4"
                    :isLoading="isLoading"
                />
            </div>
        </div>

        <div v-if="simulations.length > 0" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400">
                    <thead class="bg-gray-50 dark:bg-gray-800/50 text-xs uppercase text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="px-6 py-4 font-semibold">Nama Aset</th>
                            <th class="px-6 py-4 font-semibold">Tgl Digunakan</th>
                            <th class="px-6 py-4 font-semibold text-right">Nilai Buku (Sblm)</th>
                            <th class="px-6 py-4 font-semibold text-right">Nilai Penyusutan</th>
                            <th class="px-6 py-4 font-semibold text-right">Nilai Buku (Stlh)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        <tr v-for="(sim, index) in simulations" :key="index" class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-medium text-gray-900 dark:text-white">{{ sim.asset.asset_name }}</div>
                                <div class="text-xs text-gray-500">{{ sim.asset.asset_code }}</div>
                            </td>
                            <td class="px-6 py-4">
                                {{ sim.asset.placed_in_service_date || sim.asset.purchase_date }}
                            </td>
                            <td class="px-6 py-4 text-right font-medium">
                                {{ formatCurrency(sim.asset.current_book_value) }}
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-red-600 dark:text-red-400">
                                - {{ formatCurrency(sim.amount) }}
                            </td>
                            <td class="px-6 py-4 text-right font-medium">
                                {{ formatCurrency(sim.asset.current_book_value - sim.amount) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-else class="text-center py-16 bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
            <CheckCircle class="w-16 h-16 text-green-500 mx-auto mb-4" />
            <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">Semua Sudah Disusutkan</h3>
            <p class="text-gray-500">Tidak ada aset yang perlu disusutkan untuk periode ini, atau seluruh penyusutan bulan ini sudah di-posting.</p>
        </div>

    </AuthenticatedLayout>
</template>
