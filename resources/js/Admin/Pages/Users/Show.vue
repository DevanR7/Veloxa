<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { usePermissions } from '@/Admin/Composables/usePermissions';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Tag from 'primevue/tag';
import { 
    ArrowLeft, Edit, User, ShieldCheck, Mail, Lock, Unlock, 
    KeyRound, Activity, UserCog, Building2, ExternalLink,
    AlertCircle, FileText, CheckCircle2, UserCheck, MapPin, Archive,
    Search, X
} from 'lucide-vue-next';

const props = defineProps({
    user: Object,
    userRole: String,
    directPermissions: Array,
    allPermissions: Array
});

const page = usePage();
const { hasRole: currentHasRole, hasPermission } = usePermissions();

const showArchiveModal = ref(false);
const isArchiving = ref(false);
const showLockModal = ref(false);
const isTogglingLock = ref(false);
const permissionSearch = ref('');

const approveUser = () => {
    router.patch(route('admin.users.approve', props.user.user_id), {}, {
        preserveScroll: true
    });
};

const promptToggleLock = () => {
    showLockModal.value = true;
};

const executeToggleLock = () => {
    isTogglingLock.value = true;
    router.patch(route('admin.users.toggle-lock', props.user.user_id), {}, {
        preserveScroll: true,
        onFinish: () => {
            isTogglingLock.value = false;
            showLockModal.value = false;
        }
    });
};

const confirmArchive = () => {
    showArchiveModal.value = true;
};

const handleArchive = () => {
    isArchiving.value = true;
    router.delete(route('admin.users.archive', props.user.user_id), {
        onSuccess: () => {
            showArchiveModal.value = false;
            router.visit(route('admin.users.index'));
        },
        onFinish: () => {
            isArchiving.value = false;
        }
    });
};

const canLockUser = computed(() => {
    const targetUser = props.user;
    const authId = page.props.auth.user.user_id;
    if (targetUser.user_id === authId) return false;

    const targetRole = props.userRole;
    if (targetRole === 'administrator') return false;

    if (targetRole === 'executive_admin') {
        return currentHasRole('administrator');
    }

    return true;
});

const isLockable = computed(() => canLockUser.value);

const actionItems = computed(() => {
    const items = [];
    
    // 1. Edit Staf
    if (hasPermission('edit-users')) {
        items.push({
            label: 'Edit Akun',
            icon: Edit,
            command: () => router.visit(route('admin.users.edit', props.user.user_id))
        });
    }

    // 2. Setujui Akun (jika belum disetujui)
    if (!props.user.is_approved && hasPermission('edit-users')) {
        items.push({
            label: 'Setujui Akun',
            icon: UserCheck,
            class: 'text-green-600 dark:text-green-400 font-semibold',
            command: () => approveUser()
        });
    }

    // 3. Kunci / Buka Kunci (jika isLockable)
    if (isLockable.value && hasPermission('edit-users')) {
        items.push({
            label: props.user.is_locked ? 'Buka Kunci Akun' : 'Kunci Akun',
            icon: props.user.is_locked ? Unlock : Lock,
            class: props.user.is_locked ? 'text-green-600 dark:text-green-400 font-semibold' : 'text-orange-600 dark:text-orange-400 font-semibold',
            command: () => promptToggleLock()
        });
    }

    // 4. Nonaktifkan (jika bukan diri sendiri dan bukan administrator)
    if (props.user.user_id !== page.props.auth.user.user_id && props.userRole !== 'administrator' && hasPermission('delete-users')) {
        items.push({
            label: 'Nonaktifkan Akun',
            icon: Archive,
            class: 'text-red-600 dark:text-red-400 font-semibold',
            command: () => confirmArchive()
        });
    }

    return items;
});

// Format nama modul menjadi rapi
const formatModuleName = (name) => {
    if (!name) return '';
    return name.split(/[-_]/).map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ');
};

// Pengelompokan permission berdasarkan modul sebenarnya
const groupPermissions = (permsList) => {
    if (!permsList || permsList.length === 0) return {};
    const query = permissionSearch.value.toLowerCase().trim();
    const grouped = {};
    permsList.forEach(permName => {
        if (query && !permName.toLowerCase().includes(query)) {
            return;
        }
        const parts = permName.split('-');
        const action = parts[0];
        const module = parts.length > 1 ? parts.slice(1).join('-') : 'umum';
        if (!grouped[module]) {
            grouped[module] = [];
        }
        grouped[module].push({
            name: permName,
            action: action
        });
    });
    return grouped;
};

const groupedDirect = computed(() => groupPermissions(props.directPermissions));
const groupedAll = computed(() => groupPermissions(props.allPermissions));

const hasDirectPermissions = computed(() => props.directPermissions && props.directPermissions.length > 0);

const getActionBadgeClass = (action, isDirect = false) => {
    if (isDirect) {
        return 'bg-sky-50 text-sky-700 dark:bg-sky-950/30 dark:text-sky-400 border-sky-200 dark:border-sky-800';
    }
    switch (action) {
        case 'view':
            return 'bg-blue-50 text-blue-700 dark:bg-blue-950/30 dark:text-blue-400 border-blue-200 dark:border-blue-800';
        case 'create':
            return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800';
        case 'edit':
        case 'update':
            return 'bg-amber-50 text-amber-700 dark:bg-amber-950/30 dark:text-amber-400 border-amber-200 dark:border-amber-800';
        case 'delete':
        case 'destroy':
        case 'cancel':
        case 'void':
            return 'bg-rose-50 text-rose-700 dark:bg-rose-950/30 dark:text-rose-400 border-rose-200 dark:border-rose-800';
        case 'approve':
            return 'bg-purple-50 text-purple-700 dark:bg-purple-950/30 dark:text-purple-400 border-purple-200 dark:border-purple-800';
        case 'restore':
            return 'bg-teal-50 text-teal-700 dark:bg-teal-950/30 dark:text-teal-400 border-teal-200 dark:border-teal-800';
        default:
            return 'bg-slate-50 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border-slate-200 dark:border-slate-700';
    }
};

const handleAvatarError = (event) => {
    if (event.target.dataset.failed) return;
    event.target.dataset.failed = "true";
    event.target.src = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='100' height='100' viewBox='0 0 24 24' fill='none' stroke='%239CA3AF' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'><path d='M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2'/><circle cx='12' cy='7' r='4'/></svg>";
    event.target.classList.add('bg-gray-100', 'dark:bg-gray-800', 'p-4');
};
</script>

<template>
    <Head title="Detail Staf & Pengguna" />

    <AuthenticatedLayout>
        <PageHeader title="Detail Akun Staf" subtitle="Informasi kredensial login, wewenang akses, dan relasi profil karyawan.">
            <template #default>
                <div class="flex gap-3">
                    <Link :href="route('admin.users.index')">
                        <SecondaryButton :icon="ArrowLeft" label="Kembali" />
                    </Link>
                    
                    <!-- Dropdown Menu Aksi Staf -->
                    <ActionMenu label="Aksi Staf" :items="actionItems" />
                </div>
            </template>
        </PageHeader>

        <div class="w-full pb-12 space-y-6">
            <!-- Grid Layout Utama: 8 Kiri (Form/Data Detail), 4 Kanan (Foto & Metadata Ringkas) -->
            <!-- Mobile: Kolom Foto/Status (order-1) tampil di atas, Kredensial & Hak Akses (order-2) di bawah -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                
                <!-- KIRI: Detail Akun & Hak Akses (col-span-8) -->
                <div class="lg:col-span-8 space-y-6 order-2 lg:order-1">
                    
                    <!-- Card 1: Informasi Kredensial Portal -->
                    <CardWrapper>
                        <CardSection title="Kredensial & Akun Portal" :icon="User">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                                <div>
                                    <span class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider block mb-1">Nama Lengkap</span>
                                    <span class="font-bold text-gray-800 dark:text-gray-200 text-base">{{ user.full_name }}</span>
                                </div>

                                <div>
                                    <span class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider block mb-1">Username Portal</span>
                                    <span class="font-mono font-semibold text-gray-800 dark:text-gray-200 bg-gray-50 dark:bg-gray-800 px-2 py-0.5 rounded-md border border-gray-100 dark:border-gray-700/80">{{ user.username }}</span>
                                </div>

                                <div>
                                    <span class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider block mb-1">Alamat Email</span>
                                    <span class="font-semibold text-gray-800 dark:text-gray-200 flex items-center gap-1.5">
                                        <Mail :size="16" class="text-gray-400" />
                                        {{ user.email }}
                                    </span>
                                </div>

                                <div>
                                    <span class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider block mb-1">Waktu Pendaftaran</span>
                                    <span class="text-gray-600 dark:text-gray-400">{{ new Date(user.created_at).toLocaleString('id-ID', { dateStyle: 'long', timeStyle: 'short' }) }}</span>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- Card 2: Hak Akses Khusus Tambahan (Direct Permissions) -->
                    <CardWrapper>
                        <CardSection title="Hak Akses Khusus Tambahan (Direct Permissions)" :icon="KeyRound">
                            <div v-if="!hasDirectPermissions" class="p-4 bg-gray-50 dark:bg-gray-800/30 border border-gray-100 dark:border-gray-800 rounded-md text-center">
                                <p class="text-xs text-gray-500 leading-relaxed">
                                    Akun staf ini tidak memiliki hak akses khusus tambahan secara langsung. Seluruh wewenang akses sepenuhnya diwariskan dari Role Utama.
                                </p>
                            </div>

                            <div v-else class="space-y-4">
                                <p class="text-xs text-gray-500 leading-relaxed">
                                    Berikut adalah daftar wewenang akses eksklusif yang melekat langsung pada staf ini di luar wewenang Role utamanya:
                                </p>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div v-for="(perms, module) in groupedDirect" :key="module" class="bg-gray-50/50 dark:bg-gray-800/20 p-3 rounded-md border border-gray-100 dark:border-gray-800">
                                        <h4 class="font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider text-[11px] border-b border-gray-200 dark:border-gray-700 pb-1.5 mb-2 flex items-center justify-between">
                                            <span class="flex items-center gap-1.5">
                                                <ShieldCheck :size="14" class="text-sky-500" />
                                                {{ formatModuleName(module) }}
                                            </span>
                                            <span class="text-[10px] text-gray-400 font-mono font-normal">{{ perms.length }} izin</span>
                                        </h4>
                                        <div class="flex flex-wrap gap-1.5">
                                            <span v-for="item in perms" :key="item.name" :class="['px-2 py-0.5 rounded-md text-[10px] font-medium font-mono border', getActionBadgeClass(item.action, true)]">
                                                {{ item.name }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- Card 3: Seluruh Hak Akses Aktif (Combined Permissions) -->
                    <CardWrapper>
                        <CardSection title="Seluruh Wewenang Akses Aktif" :icon="ShieldCheck">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                                <p class="text-xs text-gray-500 leading-relaxed">
                                    Total <strong class="text-gray-700 dark:text-gray-300 font-bold">{{ allPermissions ? allPermissions.length : 0 }}</strong> wewenang aktif (akumulasi Role Utama & Hak Khusus):
                                </p>
                                <!-- Live Permission Search Input -->
                                <div class="relative w-full sm:w-64">
                                    <Search class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400" />
                                    <input 
                                        type="text" 
                                        v-model="permissionSearch" 
                                        placeholder="Cari wewenang..." 
                                        class="w-full pl-8 pr-7 py-1.5 text-xs rounded-md border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-800 dark:text-gray-100 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-sky-500 focus:border-sky-500 transition-colors"
                                    />
                                    <button 
                                        v-if="permissionSearch" 
                                        type="button" 
                                        @click="permissionSearch = ''" 
                                        class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                                    >
                                        <X :size="12" />
                                    </button>
                                </div>
                            </div>

                            <div v-if="Object.keys(groupedAll).length === 0" class="p-6 bg-gray-50 dark:bg-gray-800/30 border border-gray-100 dark:border-gray-800 rounded-md text-center">
                                <p class="text-xs text-gray-500">Tidak ada wewenang yang cocok dengan kata kunci pencarian "{{ permissionSearch }}".</p>
                            </div>

                            <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div v-for="(perms, module) in groupedAll" :key="module" class="bg-gray-50/50 dark:bg-gray-800/20 p-3 rounded-md border border-gray-100 dark:border-gray-800">
                                    <h4 class="font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider text-[11px] border-b border-gray-200 dark:border-gray-700 pb-1.5 mb-2 flex items-center justify-between">
                                        <span class="flex items-center gap-1.5">
                                            <ShieldCheck :size="14" class="text-emerald-500" />
                                            {{ formatModuleName(module) }}
                                        </span>
                                        <span class="text-[10px] text-gray-400 font-mono font-normal">{{ perms.length }}</span>
                                    </h4>
                                    <div class="flex flex-wrap gap-1.5">
                                        <span v-for="item in perms" :key="item.name" :class="['px-2 py-0.5 rounded-md text-[10px] font-medium font-mono border', getActionBadgeClass(item.action)]">
                                            {{ item.name }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                </div>

                <!-- KANAN: Foto Profil & Informasi Administratif (col-span-4) -->
                <div class="lg:col-span-4 space-y-6 order-1 lg:order-2">
                    
                    <!-- Card 4: Avatar Viewer -->
                    <CardWrapper>
                        <CardSection title="Foto Profil" :icon="User">
                            <div class="flex flex-col items-center justify-center py-4">
                                <img 
                                    :src="user.avatar_url" 
                                    @error="handleAvatarError" 
                                    class="w-28 h-28 rounded-full border-2 border-dashed border-gray-200 dark:border-gray-700 object-cover shadow-inner bg-white dark:bg-gray-900"
                                    alt="Avatar Staf"
                                />
                                <h3 class="font-bold text-gray-800 dark:text-gray-200 mt-3 text-base">{{ user.full_name }}</h3>
                                <p class="text-xs text-gray-500 mt-1 font-mono">@{{ user.username }}</p>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- Card 5: Otorisasi & Penempatan -->
                    <CardWrapper>
                        <CardSection title="Otorisasi & Penempatan" :icon="ShieldCheck">
                            <div class="space-y-4 text-sm">
                                <div>
                                    <span class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider block mb-1">Role Utama</span>
                                    <span class="px-2.5 py-0.5 rounded-md border text-[10px] font-bold uppercase tracking-widest bg-blue-50 text-blue-600 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800 inline-block">
                                        {{ userRole }}
                                    </span>
                                </div>

                                <div>
                                    <span class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider block mb-1">Penempatan Cabang</span>
                                    <span class="font-semibold text-gray-700 dark:text-gray-300 flex items-center gap-1.5">
                                        <Building2 :size="16" class="text-gray-400" />
                                        {{ user.branch_id === null ? 'Pusat / Headquarter (HQ)' : (user.branch?.name || 'Unknown') }}
                                    </span>
                                </div>

                                <div class="pt-3 border-t border-gray-100 dark:border-gray-800">
                                    <span class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider block mb-1">Status Keaktifan Portal</span>
                                    
                                    <div v-if="user.is_locked" class="px-2.5 py-1 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-red-50 text-red-600 border-red-200 dark:bg-red-950/20 dark:text-red-400 dark:border-red-800 inline-flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse animate-duration-1000"></span>
                                        <span>Terkunci / Ditangguhkan</span>
                                    </div>
                                    <div v-else-if="!user.is_approved" class="px-2.5 py-1 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-orange-50 text-orange-600 border-orange-200 dark:bg-orange-950/20 dark:text-orange-400 dark:border-orange-800 inline-flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-orange-500 animate-pulse"></span>
                                        <span>Menunggu Persetujuan</span>
                                    </div>
                                    <div v-else class="px-2.5 py-1 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-green-50 text-green-600 border-green-200 dark:bg-green-950/20 dark:text-green-400 dark:border-green-800 inline-flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                                        <span>Aktif / Normal</span>
                                    </div>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- Card 6: Profil Karyawan Terhubung -->
                    <CardWrapper>
                        <CardSection title="Profil Karyawan (Employee)" :icon="MapPin">
                            <div v-if="!user.employee" class="p-4 bg-yellow-50 dark:bg-yellow-900/10 border border-yellow-200 dark:border-yellow-800 rounded-md space-y-3">
                                <p class="text-xs text-yellow-700 dark:text-yellow-500 font-medium leading-relaxed flex items-start gap-1.5">
                                    <AlertCircle :size="16" class="shrink-0 text-yellow-600 mt-0.5" />
                                    Akun staf ini belum terhubung dengan profil Karyawan di modul HR.
                                </p>
                                <Link :href="route('admin.employees.create')" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-yellow-600 hover:bg-yellow-700 text-white text-[11px] font-bold uppercase tracking-wider rounded-md transition-colors shadow-sm w-full justify-center">
                                    Buat Profil Karyawan
                                </Link>
                            </div>
                            <div v-else class="space-y-4 text-sm">
                                <div class="p-3 bg-green-50/50 dark:bg-green-950/10 border border-green-100 dark:border-green-800/80 rounded-md">
                                    <p class="text-xs text-green-700 dark:text-green-500 font-bold flex items-center gap-1">
                                        <CheckCircle2 :size="14" />
                                        Terhubung dengan Profil Karyawan
                                    </p>
                                </div>
                                
                                <div class="space-y-2">
                                    <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-1.5">
                                        <span class="text-xs text-gray-400 dark:text-gray-500">Kode Karyawan:</span>
                                        <span class="font-bold text-gray-700 dark:text-gray-300 font-mono text-xs">{{ user.employee.employee_code }}</span>
                                    </div>
                                    <div v-if="user.employee.agent_code" class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-1.5">
                                        <span class="text-xs text-gray-400 dark:text-gray-500">Kode Agen:</span>
                                        <span class="font-bold text-gray-700 dark:text-gray-300 font-mono text-xs">{{ user.employee.agent_code }}</span>
                                    </div>
                                    <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-1.5">
                                        <span class="text-xs text-gray-400 dark:text-gray-500">Jabatan:</span>
                                        <span class="font-semibold text-gray-700 dark:text-gray-300">{{ user.employee.position || '-' }}</span>
                                    </div>
                                </div>

                                <Link :href="route('admin.employees.show', user.employee.id)" class="inline-flex items-center gap-1.5 px-3 py-2 bg-green-600 hover:bg-green-700 text-white text-[11px] font-bold uppercase tracking-wider rounded-md transition-colors shadow-sm w-full justify-center">
                                    <ExternalLink :size="14" />
                                    Buka Detail Karyawan
                                </Link>
                            </div>
                        </CardSection>
                    </CardWrapper>

                </div>

            </div>
        </div>

        <!-- Semantic Confirmation Modals (Rule 7: Standardized BottomSheet) -->
        <!-- 1. BottomSheet Kunci / Buka Kunci Akun -->
        <BottomSheet v-model:visible="showLockModal" :title="user.is_locked ? 'Buka Kunci Akun Staf' : 'Kunci Akun Staf'">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full flex items-center justify-center mb-4 ring-8"
                    :class="user.is_locked ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 ring-emerald-50/50 dark:ring-emerald-950/20' : 'bg-orange-50 dark:bg-orange-950/40 text-orange-600 dark:text-orange-400 ring-orange-50/50 dark:ring-orange-950/20'"
                >
                    <component :is="user.is_locked ? Unlock : Lock" :size="28" />
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    {{ user.is_locked ? 'Buka Kunci Akun Staf?' : 'Kunci / Tangguhkan Akun Staf?' }}
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-sm mb-6 leading-relaxed">
                    <span v-if="user.is_locked">
                        Akun staf <strong class="text-gray-800 dark:text-gray-200">{{ user.full_name }}</strong> akan dibuka kembali sehingga staf dapat login dan mengakses portal admin seperti biasa.
                    </span>
                    <span v-else>
                        Staf <strong class="text-gray-800 dark:text-gray-200">{{ user.full_name }}</strong> tidak akan dapat login ke sistem portal admin selagi status akun ditangguhkan.
                    </span>
                </p>
                <div class="flex items-center justify-center gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showLockModal = false" class="w-full sm:w-auto justify-center" />
                    <PrimaryButton 
                        :label="user.is_locked ? 'Ya, Buka Kunci' : 'Ya, Kunci Akun'" 
                        :severity="user.is_locked ? 'success' : 'warn'" 
                        :loading="isTogglingLock" 
                        @click="executeToggleLock" 
                        class="w-full sm:w-auto justify-center" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- 2. BottomSheet Nonaktifkan Akun Staf -->
        <BottomSheet v-model:visible="showArchiveModal" title="Nonaktifkan Akun Staf">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-4 ring-8 ring-amber-50/50 dark:ring-amber-950/20">
                    <Archive :size="28" />
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    Nonaktifkan Akun Staf?
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-sm mb-6 leading-relaxed">
                    Staf <strong class="text-gray-800 dark:text-gray-200">{{ user.full_name }}</strong> tidak akan dapat login atau mengakses sistem portal admin hingga akun diaktifkan kembali.
                </p>
                <div class="flex items-center justify-center gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showArchiveModal = false" class="w-full sm:w-auto justify-center" />
                    <PrimaryButton 
                        label="Ya, Nonaktifkan" 
                        severity="warn" 
                        :loading="isArchiving" 
                        @click="handleArchive" 
                        class="w-full sm:w-auto justify-center !bg-amber-600 hover:!bg-amber-700 !border-amber-600" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
