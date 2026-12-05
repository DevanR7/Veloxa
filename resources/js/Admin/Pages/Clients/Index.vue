<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Badge from '@/Components/Badge.vue';
import Column from 'primevue/column';

import { 
    Search, Plus, Eye, Edit, Trash2, ShieldCheck, Lock, Unlock, 
    RefreshCw, Users, Clock, Archive, Power, PowerOff, FilterX,
    Building2, CheckCircle2, AlertTriangle, Wallet, ExternalLink, Phone
} from 'lucide-vue-next';
import { usePermissions } from '@/Admin/Composables/usePermissions';

const props = defineProps({
    clients: Object,
    counts: {
        type: Object,
        default: () => ({ active: 0, inactive: 0, unapproved: 0, locked: 0, deleted: 0 })
    },
    kpis: {
        type: Object,
        default: () => ({ total_clients: 0, active_clients: 0, unapproved_clients: 0, total_piutang: 0 })
    },
    filters: {
        type: Object,
        default: () => ({ search: '', status: 'active', branch_id: null, employee_id_sales: null })
    },
    allowRegistration: Boolean,
    branches: {
        type: Array,
        default: () => []
    },
    employees: {
        type: Array,
        default: () => []
    },
});

const { hasRole: currentHasRole } = usePermissions();

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || 'active');
const branch_id = ref(props.filters.branch_id || null);
const employee_id_sales = ref(props.filters.employee_id_sales || null);

// Semantic Confirmation BottomSheet State (design.md Poin 7)
const confirmState = ref({
    show: false,
    type: 'danger', // 'danger' | 'warning' | 'success'
    title: '',
    subtitle: '',
    description: '',
    confirmButtonText: 'Ya, Lanjutkan',
    isLoading: false,
    onConfirm: null,
});

const openSemanticConfirm = ({ type = 'danger', title, subtitle, description, confirmButtonText, onConfirm }) => {
    confirmState.value = {
        show: true,
        type,
        title,
        subtitle: subtitle || (type === 'danger' ? 'Tindakan ini berisiko atau mengubah status secara kritis.' : 'Silakan konfirmasi tindakan berikut.'),
        description,
        confirmButtonText: confirmButtonText || (type === 'danger' ? 'Ya, Lanjutkan' : (type === 'warning' ? 'Ya, Lanjutkan' : 'Ya, Setujui')),
        isLoading: false,
        onConfirm
    };
};

const handleSemanticConfirm = () => {
    if (confirmState.value.onConfirm) {
        confirmState.value.isLoading = true;
        confirmState.value.onConfirm(() => {
            confirmState.value.isLoading = false;
            confirmState.value.show = false;
        });
    } else {
        confirmState.value.show = false;
    }
};

const statusOptions = computed(() => [
    { label: 'Aktif', value: 'active', count: props.counts?.active ?? 0, icon: Users, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Nonaktif', value: 'inactive', count: props.counts?.inactive ?? 0, icon: PowerOff, badgeColor: 'bg-slate-500 text-white' },
    { label: 'Unapproved', value: 'unapproved', count: props.counts?.unapproved ?? 0, icon: Clock, badgeColor: 'bg-amber-600 text-white' },
    { label: 'Dibekukan', value: 'locked', count: props.counts?.locked ?? 0, icon: Lock, badgeColor: 'bg-rose-600 text-white' },
    { label: 'Diarsipkan', value: 'deleted', count: props.counts?.deleted ?? 0, icon: Archive, badgeColor: 'bg-gray-500 text-white' },
]);

const branchOptions = computed(() => [
    { label: 'Semua Cabang', value: null },
    ...props.branches.map(b => ({ label: b.name, value: b.id }))
]);

const employeeOptions = computed(() => [
    { label: 'Semua Sales', value: null },
    ...props.employees.map(e => ({ label: e.name, value: e.id }))
]);

const hasActiveFilters = computed(() => {
    return !!(search.value || branch_id.value || employee_id_sales.value);
});

const applyFilters = () => {
    router.get(route('admin.clients.index'), {
        search: search.value || undefined,
        status: status.value,
        branch_id: branch_id.value || undefined,
        employee_id_sales: employee_id_sales.value || undefined,
    }, { preserveState: true, replace: true });
};

const resetFilters = () => {
    search.value = '';
    branch_id.value = null;
    employee_id_sales.value = null;
    applyFilters();
};

watch(status, () => {
    applyFilters();
});

watch([search, branch_id, employee_id_sales], throttle(() => {
    applyFilters();
}, 300));

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

// Actions with Semantic Confirmation
const confirmToggleActive = (client) => {
    const isNowActive = client.is_active;
    openSemanticConfirm({
        type: isNowActive ? 'warning' : 'success',
        title: isNowActive ? 'Nonaktifkan Klien?' : 'Aktifkan Kembali Klien?',
        subtitle: isNowActive ? 'Klien akan disembunyikan dari transaksi baru' : 'Klien akan dapat dipilih kembali pada transaksi baru',
        description: isNowActive
            ? `Apakah Anda yakin ingin menonaktifkan klien "${client.client_name}"? Klien ini tidak akan muncul di daftar pilihan pembuatan transaksi baru.`
            : `Apakah Anda yakin ingin mengaktifkan kembali klien "${client.client_name}"?`,
        confirmButtonText: isNowActive ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan',
        onConfirm: (done) => {
            router.post(route('admin.clients.toggle-active', client.client_id), {}, {
                preserveScroll: true,
                onFinish: done
            });
        }
    });
};

const confirmApprove = (client) => {
    openSemanticConfirm({
        type: 'success',
        title: 'Setujui Akses Portal Klien?',
        subtitle: 'Klien akan memiliki izin masuk dan bertransaksi di portal',
        description: `Berikan persetujuan akses portal untuk klien "${client.client_name}". Klien dapat mulai menggunakan portal mandiri.`,
        confirmButtonText: 'Ya, Setujui Klien',
        onConfirm: (done) => {
            router.patch(route('admin.clients.approve', client.client_id), {}, {
                preserveScroll: true,
                onFinish: done
            });
        }
    });
};

const confirmLock = (client) => {
    openSemanticConfirm({
        type: 'danger',
        title: 'Bekukan Akses Portal Klien?',
        subtitle: 'Seluruh akun user klien ini akan terkunci secara instan',
        description: `Apakah Anda yakin ingin membekukan akses portal klien "${client.client_name}"? Semua pengguna di bawah perusahaan ini tidak akan dapat login ke portal.`,
        confirmButtonText: 'Ya, Bekukan Akses',
        onConfirm: (done) => {
            router.patch(route('admin.clients.lock', client.client_id), {}, {
                preserveScroll: true,
                onFinish: done
            });
        }
    });
};

const confirmUnlock = (client) => {
    openSemanticConfirm({
        type: 'success',
        title: 'Buka Pembekuan Akses Portal?',
        subtitle: 'Akun user klien dapat kembali login normal',
        description: `Apakah Anda ingin membuka kembali pembekuan akses portal klien "${client.client_name}"?`,
        confirmButtonText: 'Ya, Buka Akses',
        onConfirm: (done) => {
            router.patch(route('admin.clients.unlock', client.client_id), {}, {
                preserveScroll: true,
                onFinish: done
            });
        }
    });
};

const confirmArchive = (client) => {
    openSemanticConfirm({
        type: 'danger',
        title: 'Arsipkan Data Klien?',
        subtitle: 'Data akan dipindahkan ke folder arsip (Soft Delete)',
        description: `Apakah Anda yakin ingin mengarsipkan data klien "${client.client_name}"? Data masih dapat dipulihkan kembali dari tab Diarsipkan.`,
        confirmButtonText: 'Ya, Arsipkan Data',
        onConfirm: (done) => {
            router.delete(route('admin.clients.destroy', client.client_id), {
                preserveScroll: true,
                onFinish: done
            });
        }
    });
};

const confirmRestore = (client) => {
    openSemanticConfirm({
        type: 'success',
        title: 'Pulihkan Klien dari Arsip?',
        subtitle: 'Data klien akan kembali aktif di sistem',
        description: `Apakah Anda yakin ingin memulihkan kembali data klien "${client.client_name}" dari arsip?`,
        confirmButtonText: 'Ya, Pulihkan Klien',
        onConfirm: (done) => {
            router.patch(route('admin.clients.restore', client.client_id), {}, {
                preserveScroll: true,
                onFinish: done
            });
        }
    });
};

const toggleRegistration = () => {
    const isClosing = props.allowRegistration;
    openSemanticConfirm({
        type: isClosing ? 'warning' : 'success',
        title: isClosing ? 'Tutup Pendaftaran Klien Baru?' : 'Buka Pendaftaran Klien Baru?',
        subtitle: isClosing ? 'Pendaftaran mandiri di portal klien akan ditutup' : 'Pendaftaran mandiri di portal klien akan dibuka untuk umum',
        description: isClosing 
            ? 'Jika ditutup, calon klien baru tidak akan dapat mendaftarkan akun mandiri secara publik melalui portal.' 
            : 'Jika dibuka, calon klien baru dapat melakukan pendaftaran akun secara publik di portal klien.',
        confirmButtonText: isClosing ? 'Ya, Tutup Pendaftaran' : 'Ya, Buka Pendaftaran',
        onConfirm: (done) => {
            router.post(route('admin.clients.toggle-registration'), {}, {
                preserveScroll: true,
                onFinish: done
            });
        }
    });
};

const getInitials = (name) => {
    if (!name) return '?';
    const words = name.trim().split(/\s+/);
    if (words.length >= 2) {
        return (words[0][0] + words[1][0]).toUpperCase();
    }
    return name.charAt(0).toUpperCase();
};

const getWaLink = (phone) => {
    if (!phone) return '#';
    let clean = phone.replace(/\D/g, '');
    if (clean.startsWith('0')) {
        clean = '62' + clean.substring(1);
    }
    return `https://wa.me/${clean}`;
};
</script>

<template>
    <Head title="Manajemen Klien" />

    <AuthenticatedLayout>
        <PageHeader title="Database Klien Resmi" subtitle="Kelola pelanggan perusahaan, pengaturan limit piutang, dan akses portal.">
            <div class="flex gap-2">
                <SecondaryButton 
                    v-if="currentHasRole('administrator')"
                    :icon="props.allowRegistration ? Unlock : Lock" 
                    :label="props.allowRegistration ? 'Tutup Pendaftaran' : 'Buka Pendaftaran'" 
                    @click="toggleRegistration"
                    :severity="props.allowRegistration ? 'warn' : 'success'"
                />
                <Link :href="route('admin.clients.create')">
                    <PrimaryButton :icon="Plus" label="Daftarkan Klien Baru" />
                </Link>
            </div>
        </PageHeader>

        <!-- 4 Metric KPI Summary Cards (design.md Poin 10) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
            <!-- Card 1: Total Klien -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Total Klien</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-gray-900 dark:text-white">{{ kpis.total_clients || 0 }}</span>
                        <span class="text-xs text-gray-400">Entitas</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <Building2 :size="20" />
                </div>
            </div>

            <!-- Card 2: Klien Aktif -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Klien Aktif</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ kpis.active_clients || 0 }}</span>
                        <span class="text-xs text-emerald-500 font-medium">Bisa Transaksi</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <CheckCircle2 :size="20" />
                </div>
            </div>

            <!-- Card 3: Menunggu Approval -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Menunggu Approval</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-amber-600 dark:text-amber-400">{{ kpis.unapproved_clients || 0 }}</span>
                        <span class="text-xs text-amber-500 font-medium">Akses Portal</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <Clock :size="20" />
                </div>
            </div>

            <!-- Card 4: Piutang Berjalan -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Total Piutang Berjalan</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-rose-600 dark:text-rose-400">{{ formatCurrency(kpis.total_piutang) }}</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-rose-50 dark:bg-rose-900/30 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                    <Wallet :size="20" />
                </div>
            </div>
        </div>

        <!-- Jendolan Folder Tab: Indikator Data (Melandai di Kiri, Rata Kanan - design.md Poin 8) -->
        <FolderTabCounter 
            :current="clients.data?.length || 0" 
            :total="clients.total || 0" 
            label="Klien" 
        />

        <!-- Container Utama Modern Classic ERP -->
        <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none border border-gray-200/90 dark:border-gray-800 shadow-xs relative">
            <div class="bg-gray-50/50 dark:bg-gray-800/30 rounded-tl-md">
                <!-- Baris 1: TabSwitcher cakupan global di bagian atas -->
                <div class="p-4 flex justify-between items-center flex-wrap gap-3">
                    <TabSwitcher v-model="status" :options="statusOptions" />
                </div>

                <!-- Garis Pembatas Tipis (Divider - design.md Poin 4) -->
                <div class="border-t border-gray-200 dark:border-gray-800"></div>

                <!-- Baris 2: Filter Dinamis & Kotak Pencarian -->
                <div class="p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    <div class="sm:col-span-6 lg:col-span-5">
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Pencarian</label>
                        <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama klien, email, PIC, atau no HP..." />
                    </div>
                    <div class="sm:col-span-3 lg:col-span-3">
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Filter Cabang</label>
                        <SelectInput v-model="branch_id" :options="branchOptions" placeholder="Semua Cabang" />
                    </div>
                    <div class="sm:col-span-3 lg:col-span-3">
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Filter Sales PIC</label>
                        <SelectInput v-model="employee_id_sales" :options="employeeOptions" placeholder="Semua Sales" />
                    </div>
                    <div v-if="hasActiveFilters" class="sm:col-span-12 lg:col-span-1 flex items-end">
                        <SecondaryButton 
                            :icon="FilterX" 
                            label="Reset" 
                            @click="resetFilters" 
                            severity="danger" 
                            class="w-full justify-center !text-xs !py-2.5" 
                            title="Reset Filter" 
                        />
                    </div>
                </div>
            </div>

            <ResponsiveTable :items="clients.data">
                <template #desktop>
                    <DataTable :value="clients.data" dataKey="client_id" :paginator="false" hoverableRows>
                        <Column header="Profil Klien">
                            <template #body="{ data }">
                                <div class="flex items-center gap-3">
                                    <div v-if="!data.avatar_url" class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center font-bold text-sm select-none shadow-sm shrink-0">
                                        {{ getInitials(data.client_name) }}
                                    </div>
                                    <img v-else :src="data.avatar_url" class="w-10 h-10 rounded-full bg-gray-100 object-cover shadow-sm shrink-0" @error="data.avatar_url = null" />
                                    <div class="flex flex-col">
                                        <Link :href="route('admin.clients.show', data.client_id)" class="font-bold text-gray-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 transition-colors">
                                            {{ data.client_name }}
                                        </Link>
                                        <span class="text-xs text-gray-500 font-mono">{{ data.email || 'Tidak ada email' }}</span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column header="Kontak / PIC">
                            <template #body="{ data }">
                                <div class="flex flex-col">
                                    <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">{{ data.person_in_charge || '-' }}</span>
                                    <span class="text-xs text-gray-500 font-mono">{{ data.phone_number || (data.phone_numbers && data.phone_numbers[0]) || '-' }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Cabang & Sales">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span v-if="data.branch" class="text-xs font-bold text-gray-800 dark:text-gray-200">
                                        {{ data.branch.name }}
                                    </span>
                                    <span v-else class="text-[10px] bg-red-50 text-red-600 px-1.5 py-0.5 rounded font-bold w-max dark:bg-red-950/40 dark:text-red-400">
                                        Belum Set Cabang
                                    </span>
                                    <span v-if="data.salesperson" class="text-[11px] text-gray-500">
                                        Sales: {{ data.salesperson.first_name }} {{ data.salesperson.last_name }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Plafon Kredit (Limit)">
                            <template #body="{ data }">
                                <div v-if="data.has_credit_limit">
                                    <span class="font-bold font-mono text-gray-900 dark:text-white">{{ formatCurrency(data.credit_limit) }}</span>
                                </div>
                                <Badge v-else variant="success">Tanpa Limit</Badge>
                            </template>
                        </Column>

                        <Column header="Status Portal" align="center">
                            <template #body="{ data }">
                                <Badge v-if="!data.is_approved" variant="warning" class="animate-pulse">Menunggu Approval</Badge>
                                <Badge v-else-if="data.is_locked" variant="danger"><Lock :size="11" class="inline mr-1"/> Dibekukan</Badge>
                                <Badge v-else variant="info"><ShieldCheck :size="11" class="inline mr-1"/> Akses Aktif</Badge>
                            </template>
                        </Column>
                        
                        <Column header="Status Klien" align="center">
                            <template #body="{ data }">
                                <Badge v-if="data.deleted_at" variant="secondary"><Archive :size="11" class="inline mr-1"/> Diarsipkan</Badge>
                                <Badge v-else-if="!data.is_active" variant="secondary"><PowerOff :size="11" class="inline mr-1"/> Nonaktif</Badge>
                                <Badge v-else variant="success"><Power :size="11" class="inline mr-1"/> Aktif</Badge>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 10rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <template v-if="!data.deleted_at">
                                        <TableActionButton :icon="Eye" :href="route('admin.clients.show', data.client_id)" title="Lihat Dasbor Klien" severity="info" />
                                        <TableActionButton :icon="Edit" :href="route('admin.clients.edit', data.client_id)" title="Edit Profil" severity="warn" />
                                        
                                        <TableActionButton 
                                            v-if="data.is_active" 
                                            :icon="PowerOff" 
                                            @click="confirmToggleActive(data)" 
                                            title="Nonaktifkan Klien" 
                                            severity="warn" 
                                        />
                                        <TableActionButton 
                                            v-else 
                                            :icon="Power" 
                                            @click="confirmToggleActive(data)" 
                                            title="Aktifkan Klien" 
                                            severity="success" 
                                        />

                                        <TableActionButton 
                                            v-if="!data.is_approved" 
                                            :icon="ShieldCheck" 
                                            @click="confirmApprove(data)" 
                                            title="Setujui Akses Portal" 
                                            severity="success" 
                                        />
                                        <TableActionButton 
                                            v-else-if="data.is_locked" 
                                            :icon="Unlock" 
                                            @click="confirmUnlock(data)" 
                                            title="Buka Pembekuan Portal" 
                                            severity="success" 
                                        />
                                        <TableActionButton 
                                            v-else 
                                            :icon="Lock" 
                                            @click="confirmLock(data)" 
                                            title="Bekukan Akses Portal" 
                                            severity="danger" 
                                        />
                                        
                                        <TableActionButton 
                                            :icon="Trash2" 
                                            @click="confirmArchive(data)" 
                                            title="Arsipkan Klien" 
                                            severity="danger" 
                                        />
                                    </template>
                                    <template v-else>
                                        <TableActionButton 
                                            :icon="RefreshCw" 
                                            @click="confirmRestore(data)" 
                                            title="Pulihkan dari Arsip" 
                                            severity="info" 
                                        />
                                    </template>
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 flex flex-col gap-3" :class="{'opacity-60': item.deleted_at}">
                        <div class="flex justify-between items-start">
                            <div class="flex items-center gap-3">
                                <div v-if="!item.avatar_url" class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center font-bold text-sm select-none shadow-sm shrink-0">
                                    {{ getInitials(item.client_name) }}
                                </div>
                                <img v-else :src="item.avatar_url" class="w-10 h-10 rounded-full shadow-sm shrink-0 object-cover" @error="item.avatar_url = null" />
                                <div class="flex flex-col">
                                    <Link :href="route('admin.clients.show', item.client_id)" class="font-bold text-gray-900 dark:text-white">
                                        {{ item.client_name }}
                                    </Link>
                                    <span class="text-xs text-gray-500 font-mono">{{ item.email || 'Tidak ada email' }}</span>
                                </div>
                            </div>
                            <div class="flex flex-col gap-1 items-end">
                                <Badge v-if="item.deleted_at" variant="secondary">Arsip</Badge>
                                <Badge v-else-if="!item.is_active" variant="secondary">Nonaktif</Badge>
                                <Badge v-else variant="success">Aktif</Badge>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-xs text-gray-600 dark:text-gray-300 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <div>
                                <span class="text-gray-400 block text-[10px] uppercase">PIC</span>
                                <span class="font-semibold">{{ item.person_in_charge || '-' }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block text-[10px] uppercase">Cabang</span>
                                <span class="font-semibold">{{ item.branch?.name || '-' }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block text-[10px] uppercase">Telepon / WhatsApp</span>
                                <a 
                                    v-if="item.phone_number || (item.phone_numbers && item.phone_numbers[0])" 
                                    :href="getWaLink(item.phone_number || item.phone_numbers[0])" 
                                    target="_blank" 
                                    class="text-emerald-600 font-mono font-medium inline-flex items-center gap-1"
                                >
                                    <Phone :size="11" />
                                    {{ item.phone_number || item.phone_numbers[0] }}
                                    <ExternalLink :size="10" />
                                </a>
                                <span v-else class="text-gray-400">-</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block text-[10px] uppercase">Plafon Kredit</span>
                                <span v-if="item.has_credit_limit" class="font-bold font-mono text-gray-900 dark:text-white">{{ formatCurrency(item.credit_limit) }}</span>
                                <span v-else class="text-emerald-600 font-bold">Tanpa Limit</span>
                            </div>
                        </div>

                        <div class="flex justify-between items-center mt-2 pt-3 border-t border-gray-100 dark:border-gray-800 gap-1.5">
                            <div class="flex items-center gap-1.5">
                                <Badge v-if="!item.is_approved" variant="warning">Unapproved</Badge>
                                <Badge v-else-if="item.is_locked" variant="danger">Locked</Badge>
                                <Badge v-else variant="info">Portal OK</Badge>
                            </div>
                            <div class="flex items-center gap-1">
                                <template v-if="!item.deleted_at">
                                    <TableActionButton :icon="Eye" :href="route('admin.clients.show', item.client_id)" title="Lihat Dasbor Klien" severity="info" />
                                    <TableActionButton :icon="Edit" :href="route('admin.clients.edit', item.client_id)" title="Edit Profil" severity="warn" />
                                    <TableActionButton 
                                        v-if="item.is_active" 
                                        :icon="PowerOff" 
                                        @click="confirmToggleActive(item)" 
                                        title="Nonaktifkan" 
                                        severity="warn" 
                                    />
                                    <TableActionButton 
                                        v-else 
                                        :icon="Power" 
                                        @click="confirmToggleActive(item)" 
                                        title="Aktifkan" 
                                        severity="success" 
                                    />
                                    <TableActionButton :icon="Trash2" @click="confirmArchive(item)" title="Arsipkan" severity="danger" />
                                </template>
                                <template v-else>
                                    <TableActionButton :icon="RefreshCw" @click="confirmRestore(item)" title="Pulihkan" severity="info" />
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator 
                :totalRecords="clients.total" 
                :rows="clients.per_page" 
                :first="(clients.current_page - 1) * clients.per_page" 
                @page="(e) => router.get(route('admin.clients.index', { ...route().params, page: e.page + 1, per_page: e.rows }), {}, { preserveState: true, preserveScroll: true })" 
            />
        </div>

        <!-- Semantic Confirmation BottomSheet (Standard Modern Classic ERP - design.md Poin 7) -->
        <BottomSheet 
            :show="confirmState.show" 
            :header="confirmState.title" 
            maxWidth="32rem" 
            @close="confirmState.show = false"
        >
            <div class="p-6 space-y-4">
                <div 
                    class="flex items-center gap-3"
                    :class="{
                        'text-red-600 dark:text-red-400': confirmState.type === 'danger',
                        'text-amber-600 dark:text-amber-400': confirmState.type === 'warning',
                        'text-emerald-600 dark:text-emerald-400': confirmState.type === 'success'
                    }"
                >
                    <div 
                        class="w-10 h-10 rounded-full flex items-center justify-center shrink-0"
                        :class="{
                            'bg-red-100 dark:bg-red-900/30': confirmState.type === 'danger',
                            'bg-amber-100 dark:bg-amber-900/30': confirmState.type === 'warning',
                            'bg-emerald-100 dark:bg-emerald-900/30': confirmState.type === 'success'
                        }"
                    >
                        <Trash2 v-if="confirmState.type === 'danger'" :size="20" />
                        <AlertTriangle v-else-if="confirmState.type === 'warning'" :size="20" />
                        <CheckCircle2 v-else :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">{{ confirmState.title }}</h4>
                        <p class="text-xs text-gray-500">{{ confirmState.subtitle }}</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    {{ confirmState.description }}
                </p>

                <div class="flex justify-end gap-3 pt-3 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="confirmState.show = false" :disabled="confirmState.isLoading" />
                    <PrimaryButton 
                        :label="confirmState.confirmButtonText" 
                        @click="handleSemanticConfirm" 
                        :severity="confirmState.type === 'danger' ? 'danger' : (confirmState.type === 'warning' ? 'warn' : 'success')" 
                        :loading="confirmState.isLoading" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
