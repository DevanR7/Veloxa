<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";
import { usePermissions } from '@/Admin/Composables/usePermissions';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import Tag from 'primevue/tag';
import { 
    ArrowLeft, Edit, User, ShieldCheck, Mail, Lock, Unlock, 
    KeyRound, Activity, UserCog, Building2, ExternalLink,
    AlertCircle, FileText, CheckCircle2, UserCheck, MapPin, Archive
} from 'lucide-vue-next';

const props = defineProps({
    user: Object,
    userRole: String,
    directPermissions: Array,
    allPermissions: Array
});

const confirm = useConfirm();
const page = usePage();
const { hasRole: currentHasRole } = usePermissions();

const approveUser = () => {
    router.patch(route('admin.users.approve', props.user.user_id), {}, {
        preserveScroll: true
    });
};

const toggleLockUser = () => {
    router.patch(route('admin.users.toggle-lock', props.user.user_id), {}, {
        preserveScroll: true
    });
};

const confirmArchive = () => {
    confirm.require({
        message: 'Nonaktifkan akun ini? Staf tidak akan bisa login ke sistem lagi.',
        header: 'Konfirmasi Penonaktifan',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.users.archive', props.user.user_id), {
            onSuccess: () => router.visit(route('admin.users.index'))
        })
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
    items.push({
        label: 'Edit Akun',
        icon: Edit,
        command: () => router.visit(route('admin.users.edit', props.user.user_id))
    });

    // 2. Setujui Akun (jika belum disetujui)
    if (!props.user.is_approved) {
        items.push({
            label: 'Setujui Akun',
            icon: UserCheck,
            class: 'text-green-600 dark:text-green-400 font-semibold',
            command: () => approveUser()
        });
    }

    // 3. Kunci / Buka Kunci (jika isLockable)
    if (isLockable.value) {
        items.push({
            label: props.user.is_locked ? 'Buka Kunci Akun' : 'Kunci Akun',
            icon: props.user.is_locked ? Unlock : Lock,
            class: props.user.is_locked ? 'text-green-600 dark:text-green-400 font-semibold' : 'text-orange-600 dark:text-orange-400 font-semibold',
            command: () => toggleLockUser()
        });
    }

    // 4. Nonaktifkan (jika bukan diri sendiri dan bukan administrator)
    if (props.user.user_id !== page.props.auth.user.user_id && props.userRole !== 'administrator') {
        items.push({
            label: 'Nonaktifkan Akun',
            icon: Archive,
            class: 'text-red-600 dark:text-red-400 font-semibold',
            command: () => confirmArchive()
        });
    }

    return items;
});

// Format nama modul menjadi lebih rapi
const formatModuleName = (name) => {
    if (!name) return '';
    return name.split('_').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ');
};

// Pengelompokan permission berdasarkan modul
const groupPermissions = (permsList) => {
    if (!permsList || permsList.length === 0) return {};
    const grouped = {};
    permsList.forEach(permName => {
        const parts = permName.split('-');
        // Biasanya format permission: action-module (e.g. view-users, create-employees)
        const module = parts.length > 1 ? parts[1] : 'umum';
        if (!grouped[module]) {
            grouped[module] = [];
        }
        grouped[module].push(permName);
    });
    return grouped;
};

const groupedDirect = computed(() => groupPermissions(props.directPermissions));
const groupedAll = computed(() => groupPermissions(props.allPermissions));

const hasDirectPermissions = computed(() => props.directPermissions && props.directPermissions.length > 0);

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
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                
                <!-- KIRI: Detail Akun & Hak Akses (col-span-8) -->
                <div class="lg:col-span-8 space-y-6">
                    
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
                                    <span class="font-mono font-semibold text-gray-800 dark:text-gray-200 bg-gray-50 dark:bg-gray-800 px-2 py-0.5 rounded border border-gray-100 dark:border-gray-700/80">{{ user.username }}</span>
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
                            <div v-if="!hasDirectPermissions" class="p-4 bg-gray-50 dark:bg-gray-800/30 border border-gray-100 dark:border-gray-800 rounded-lg text-center">
                                <p class="text-xs text-gray-500 leading-relaxed">
                                    Akun staf ini tidak memiliki hak akses khusus tambahan secara langsung. Seluruh wewenang akses sepenuhnya diwariskan dari Role Utama.
                                </p>
                            </div>

                            <div v-else class="space-y-4">
                                <p class="text-xs text-gray-500 leading-relaxed mb-2">
                                    Berikut adalah daftar wewenang akses eksklusif yang melekat langsung pada staf ini di luar wewenang Role utamanya:
                                </p>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div v-for="(perms, module) in groupedDirect" :key="module" class="bg-gray-50/50 dark:bg-gray-800/20 p-3 rounded-lg border border-gray-100 dark:border-gray-800">
                                        <h4 class="font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider text-[11px] border-b border-gray-200 dark:border-gray-700 pb-1.5 mb-2 flex items-center gap-1.5">
                                            <ShieldCheck :size="14" class="text-sky-500" />
                                            Modul: {{ formatModuleName(module) }}
                                        </h4>
                                        <div class="flex flex-wrap gap-1.5">
                                            <span v-for="permission in perms" :key="permission" class="px-2 py-0.5 rounded bg-sky-50 text-sky-700 dark:bg-sky-950/30 dark:text-sky-400 border border-sky-100 dark:border-sky-900/40 text-[10px] font-medium font-mono">
                                                {{ permission }}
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
                            <p class="text-xs text-gray-500 leading-relaxed mb-4">
                                Daftar seluruh hak wewenang akses aktif saat ini (akumulasi hak dari Role Utama dan Hak Akses Khusus Tambahan):
                            </p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div v-for="(perms, module) in groupedAll" :key="module" class="bg-gray-50/50 dark:bg-gray-800/20 p-3 rounded-lg border border-gray-100 dark:border-gray-800">
                                    <h4 class="font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider text-[11px] border-b border-gray-200 dark:border-gray-700 pb-1.5 mb-2 flex items-center gap-1.5">
                                        <ShieldCheck :size="14" class="text-green-500" />
                                        Modul: {{ formatModuleName(module) }}
                                    </h4>
                                    <div class="flex flex-wrap gap-1.5">
                                        <span v-for="permission in perms" :key="permission" class="px-2 py-0.5 rounded bg-green-50 text-green-700 dark:bg-green-950/30 dark:text-green-400 border border-green-100 dark:border-green-900/40 text-[10px] font-medium font-mono">
                                            {{ permission }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                </div>

                <!-- KANAN: Foto Profil & Informasi Administratif (col-span-4) -->
                <div class="lg:col-span-4 space-y-6">
                    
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
                                    <span class="px-2.5 py-0.5 rounded border text-[10px] font-bold uppercase tracking-widest bg-blue-50 text-blue-600 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800 inline-block">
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
                            <div v-if="!user.employee" class="p-4 bg-yellow-50 dark:bg-yellow-900/10 border border-yellow-200 dark:border-yellow-800 rounded-lg space-y-3">
                                <p class="text-xs text-yellow-700 dark:text-yellow-500 font-medium leading-relaxed flex items-start gap-1.5">
                                    <AlertCircle :size="16" class="shrink-0 text-yellow-600 mt-0.5" />
                                    Akun staf ini belum terhubung dengan profil Karyawan di modul HR.
                                </p>
                                <Link :href="route('admin.employees.create')" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-yellow-600 hover:bg-yellow-700 text-white text-[11px] font-bold uppercase tracking-wider rounded transition-colors shadow-sm w-full justify-center">
                                    Buat Profil Karyawan
                                </Link>
                            </div>
                            <div v-else class="space-y-4 text-sm">
                                <div class="p-3 bg-green-50/50 dark:bg-green-950/10 border border-green-100 dark:border-green-800/80 rounded-lg">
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

                                <Link :href="route('admin.employees.show', user.employee.id)" class="inline-flex items-center gap-1.5 px-3 py-2 bg-green-600 hover:bg-green-700 text-white text-[11px] font-bold uppercase tracking-wider rounded transition-colors shadow-sm w-full justify-center">
                                    <ExternalLink :size="14" />
                                    Buka Detail Karyawan
                                </Link>
                            </div>
                        </CardSection>
                    </CardWrapper>

                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
