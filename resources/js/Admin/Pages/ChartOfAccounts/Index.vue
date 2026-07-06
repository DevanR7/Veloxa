<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import Column from 'primevue/column';

import { BookOpen, Plus, Edit, Trash2, ChevronRight, Search } from 'lucide-vue-next';

const props = defineProps({
    accounts: Array,
});

const confirm = useConfirm();
const searchQuery = ref('');

// ============================================================================
// SMART TREE SEARCH LOGIC
// Menjaga agar Induk (Parent) tetap tampil jika Anak (Child)-nya dicari
// ============================================================================
const filteredAccounts = computed(() => {
    if (!searchQuery.value) return props.accounts;
    
    const lowerSearch = searchQuery.value.toLowerCase();
    
    // 1. Cari semua akun yang namanya atau nomornya cocok
    const matched = props.accounts.filter(acc => 
        acc.account_name.toLowerCase().includes(lowerSearch) || 
        acc.account_number.toLowerCase().includes(lowerSearch)
    );

    // 2. Kumpulkan ID dari akun yang cocok PLUS semua ID leluhurnya (Ancestors)
    const keepIds = new Set();
    matched.forEach(acc => {
        keepIds.add(acc.account_id); // Simpan diri sendiri
        if (acc.ancestors && acc.ancestors.length > 0) {
            acc.ancestors.forEach(id => keepIds.add(id)); // Simpan semua kakek-buyutnya
        }
    });

    // 3. Kembalikan daftar akun asli, tapi HANYA yang ID-nya ada di dalam daftar keepIds
    return props.accounts.filter(acc => keepIds.has(acc.account_id));
});

const confirmDelete = (id) => {
    confirm.require({
        message: 'Apakah Anda yakin ingin menghapus akun COA ini? Tindakan ini akan divalidasi dengan riwayat jurnal.',
        header: 'Konfirmasi Penghapusan',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.chart-of-accounts.destroy', id))
    });
};

const getTypeColor = (type) => {
    const colors = {
        'Aset': 'text-blue-600 bg-blue-50 border-blue-200',
        'Liabilitas': 'text-orange-600 bg-orange-50 border-orange-200',
        'Ekuitas': 'text-purple-600 bg-purple-50 border-purple-200',
        'Pendapatan': 'text-green-600 bg-green-50 border-green-200',
        'HPP': 'text-red-600 bg-red-50 border-red-200',
        'Beban': 'text-pink-600 bg-pink-50 border-pink-200',
    };
    return colors[type] || 'text-gray-600 bg-gray-50 border-gray-200';
};
</script>

<template>
    <Head title="Bagan Akun (COA)" />

    <AuthenticatedLayout>
        <PageHeader title="Bagan Akun (COA)" subtitle="Hierarki buku besar untuk pencatatan dan jurnal akuntansi.">
            <Link :href="route('admin.chart-of-accounts.create')">
                <PrimaryButton :icon="Plus" label="Tambah Akun" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex rounded-t-2xl">
                <div class="w-full md:w-80">
                    <TextInput v-model="searchQuery" :leftIcon="Search" placeholder="Cari nomor atau nama akun..." />
                </div>
            </div>

            <ResponsiveTable :items="filteredAccounts">
                <template #desktop>
                    <DataTable :value="filteredAccounts" dataKey="account_id" :paginator="false" hoverableRows>
                        
                        <Column field="account_name" header="Nama Akun">
                            <template #body="{ data }">
                                <div class="flex items-center gap-2" :style="{ paddingLeft: (data.depth * 2) + 'rem' }">
                                    <ChevronRight v-if="data.has_children" :size="14" class="text-gray-400" />
                                    <div v-else class="w-3"></div>
                                    
                                    <span class="font-bold text-gray-900 dark:text-gray-100">{{ data.account_number }}</span>
                                    <span class="text-gray-600 dark:text-gray-400">-</span>
                                    <span :class="data.depth === 0 ? 'font-bold text-gray-800 dark:text-gray-200' : 'text-gray-600 dark:text-gray-300'">
                                        {{ data.account_name }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Tipe & Saldo Normal" style="width: 25%">
                            <template #body="{ data }">
                                <div class="flex gap-2">
                                    <span class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase" :class="getTypeColor(data.account_type)">
                                        {{ data.account_type }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase bg-gray-50 text-gray-600 border-gray-200 dark:bg-gray-800 dark:border-gray-700">
                                        {{ data.normal_balance }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Status" style="width: 10%">
                            <template #body="{ data }">
                                <span v-if="data.is_active" class="px-2.5 py-1 rounded-md border text-[10px] font-bold uppercase bg-green-50 text-green-600 border-green-200">Aktif</span>
                                <span v-else class="px-2.5 py-1 rounded-md border text-[10px] font-bold uppercase bg-red-50 text-red-600 border-red-200">Nonaktif</span>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <TableActionButton :icon="Edit" :href="route('admin.chart-of-accounts.edit', data.account_id)" title="Edit Akun" severity="info" />
                                    <TableActionButton :icon="Trash2" @click="confirmDelete(data.account_id)" title="Hapus Akun" severity="danger" />
                                </div>
                            </template>
                        </Column>
                        
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3 border-l-4" :style="{ marginLeft: (data.depth * 1) + 'rem', borderColor: data.depth === 0 ? '#3b82f6' : 'transparent' }">
                        <div class="flex justify-between items-start gap-2">
                            <div class="flex flex-col">
                                <span class="font-bold text-gray-900 dark:text-gray-100 flex items-center gap-1.5">
                                    {{ data.account_number }} - {{ data.account_name }}
                                </span>
                                <div class="flex gap-2 mt-2">
                                    <span class="px-1.5 py-0.5 rounded border text-[9px] font-bold uppercase" :class="getTypeColor(data.account_type)">{{ data.account_type }}</span>
                                    <span class="px-1.5 py-0.5 rounded border text-[9px] font-bold uppercase bg-gray-50 text-gray-600">{{ data.normal_balance }}</span>
                                </div>
                            </div>
                            <span v-if="data.is_active" class="px-2 py-0.5 rounded border text-[10px] font-bold bg-green-50 text-green-600">Aktif</span>
                            <span v-else class="px-2 py-0.5 rounded border text-[10px] font-bold bg-red-50 text-red-600">Nonaktif</span>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <SecondaryButton :icon="Edit" label="Edit" :href="route('admin.chart-of-accounts.edit', data.account_id)" class="!text-xs" />
                            <SecondaryButton :icon="Trash2" label="Hapus" @click="confirmDelete(data.account_id)" severity="danger" class="!text-xs" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>
            
            <div v-if="filteredAccounts.length === 0" class="p-8 text-center text-gray-500">
                Tidak ada akun yang cocok dengan kata kunci "{{ searchQuery }}".
            </div>
            
        </div>
    </AuthenticatedLayout>
</template>

