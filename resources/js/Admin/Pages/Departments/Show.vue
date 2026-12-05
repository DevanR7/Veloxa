<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import Tag from 'primevue/tag';
import { usePermissions } from '@/Admin/Composables/usePermissions';
import { 
    Building2, FolderTree, Users, Edit, CheckCircle2, 
    XCircle, Briefcase, ChevronRight, CornerDownRight 
} from 'lucide-vue-next';

const props = defineProps({
    department: {
        type: Object,
        required: true
    },
    employeesCount: {
        type: Number,
        default: 0
    }
});

const { hasPermission } = usePermissions();

const toggleStatus = () => {
    router.patch(route('admin.departments.toggle-status', props.department.id), {}, {
        preserveScroll: true
    });
};
</script>

<template>
    <Head :title="`Departemen: ${department.name}`" />

    <AuthenticatedLayout>
        <PageHeader 
            :title="department.name" 
            :subtitle="`Informasi detail unit kerja ${department.code ? '(' + department.code + ')' : ''} dan penempatan karyawan.`"
        >
            <div class="flex items-center gap-2">
                <BackButton :href="route('admin.departments.index')" />
                <Link 
                    v-if="hasPermission('edit-departments')"
                    :href="route('admin.departments.edit', department.id)"
                >
                    <PrimaryButton label="Edit Departemen" :icon="Edit" />
                </Link>
            </div>
        </PageHeader>

        <!-- KPI Cards Info Unit -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Status Unit</span>
                    <div>
                        <Tag 
                            :value="department.is_active ? 'Aktif' : 'Non-aktif'" 
                            :severity="department.is_active ? 'success' : 'secondary'" 
                        />
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <CheckCircle2 :size="20" v-if="department.is_active" />
                    <XCircle :size="20" v-else class="text-gray-400" />
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Tingkat Hierarki</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-sky-600 dark:text-sky-400">Level {{ department.level }}</span>
                        <span class="text-xs text-gray-400">{{ department.level === 0 ? 'Direktorat Induk' : 'Sub-Unit' }}</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-sky-50 dark:bg-sky-900/30 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                    <FolderTree :size="20" />
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Total Karyawan</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-purple-600 dark:text-purple-400">{{ employeesCount }}</span>
                        <span class="text-xs text-gray-400">Orang</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                    <Users :size="20" />
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <!-- Kolom Kiri: Detail & Sub-Departemen (lg:col-span-2) -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Card Informasi Dasar -->
                <CardWrapper>
                    <CardSection title="Profil Unit Kerja" :icon="Building2">
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                                <div>
                                    <span class="text-xs text-gray-500 block mb-0.5">Nama Departemen</span>
                                    <span class="font-semibold text-gray-900 dark:text-white">{{ department.name }}</span>
                                </div>
                                <div>
                                    <span class="text-xs text-gray-500 block mb-0.5">Kode Singkatan</span>
                                    <span class="font-mono font-bold text-gray-900 dark:text-white">{{ department.code || '-' }}</span>
                                </div>
                                <div class="sm:col-span-2">
                                    <span class="text-xs text-gray-500 block mb-0.5">Departemen Induk</span>
                                    <div v-if="department.parent" class="flex items-center gap-1.5 font-medium text-gray-900 dark:text-white">
                                        <FolderTree :size="15" class="text-indigo-600" />
                                        <span>{{ department.parent.name }}</span>
                                        <span v-if="department.parent.code" class="text-xs text-gray-400 font-mono">({{ department.parent.code }})</span>
                                    </div>
                                    <span v-else class="text-gray-400 italic">Merupakan Direktorat / Unit Induk Paling Atas (Level 0)</span>
                                </div>
                                <div class="sm:col-span-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                                    <span class="text-xs text-gray-500 block mb-1">Deskripsi & Tanggung Jawab</span>
                                    <p class="text-gray-700 dark:text-gray-300 leading-relaxed">{{ department.description || 'Tidak ada deskripsi tambahan untuk unit kerja ini.' }}</p>
                                </div>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- Card Sub-Departemen Turunan -->
                <CardWrapper>
                    <CardSection title="Sub-Departemen Terdaftar" :icon="FolderTree">
                        <div v-if="department.children && department.children.length > 0" class="divide-y divide-gray-100 dark:divide-gray-800">
                            <div 
                                v-for="child in department.children" 
                                :key="child.id" 
                                class="py-3 flex items-center justify-between hover:bg-gray-50/50 dark:hover:bg-gray-800/30 px-2 rounded-md transition-colors"
                            >
                                <div class="flex items-center gap-2.5">
                                    <CornerDownRight :size="16" class="text-indigo-500 shrink-0" />
                                    <div>
                                        <span class="font-semibold text-gray-900 dark:text-white text-sm">{{ child.name }}</span>
                                        <span v-if="child.code" class="text-xs text-gray-400 font-mono ml-2">({{ child.code }})</span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3 text-xs">
                                    <span class="text-gray-500">{{ child.employees ? child.employees.length : 0 }} Karyawan</span>
                                    <Link :href="route('admin.departments.show', child.id)" class="text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 font-semibold">
                                        Lihat
                                    </Link>
                                </div>
                            </div>
                        </div>
                        <div v-else class="py-6 text-center text-xs text-gray-400">
                            Unit ini tidak memiliki sub-departemen bawahan langsung.
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <!-- Kolom Kanan: Daftar Staf Karyawan (1 col) -->
            <div class="space-y-6">
                <CardWrapper>
                    <CardSection title="Daftar Karyawan di Unit Ini" :icon="Users">
                        <div v-if="department.employees && department.employees.length > 0" class="divide-y divide-gray-100 dark:divide-gray-800 max-h-[500px] overflow-y-auto pr-1">
                            <div 
                                v-for="emp in department.employees" 
                                :key="emp.id" 
                                class="py-3 flex items-center justify-between"
                            >
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-full bg-indigo-100 dark:bg-indigo-900/50 text-indigo-600 dark:text-indigo-400 font-bold flex items-center justify-center text-xs shrink-0">
                                        {{ emp.first_name ? emp.first_name.charAt(0) : '?' }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-semibold text-xs text-gray-900 dark:text-white truncate">
                                            {{ emp.first_name }} {{ emp.last_name || '' }}
                                        </div>
                                        <div class="text-[11px] text-gray-400 truncate flex items-center gap-1">
                                            <Briefcase :size="10" />
                                            <span>{{ emp.job_title?.name || '-' }}</span>
                                        </div>
                                    </div>
                                </div>
                                <Link :href="route('admin.employees.show', emp.id)" class="text-[11px] text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 font-medium shrink-0 ml-2">
                                    Detail
                                </Link>
                            </div>
                        </div>
                        <div v-else class="py-8 text-center text-xs text-gray-400">
                            Belum ada karyawan yang ditempatkan di departemen ini.
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
