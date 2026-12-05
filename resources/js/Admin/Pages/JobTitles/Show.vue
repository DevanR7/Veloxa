<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import Tag from 'primevue/tag';
import { usePermissions } from '@/Admin/Composables/usePermissions';
import { 
    Briefcase, Award, Users, Edit, CheckCircle2, 
    XCircle, Coins, Building2 
} from 'lucide-vue-next';

const props = defineProps({
    jobTitle: {
        type: Object,
        required: true
    },
    employeesCount: {
        type: Number,
        default: 0
    }
});

const { hasPermission } = usePermissions();

const formatCurrency = (val) => {
    if (!val || val == 0) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);
};

const getLevelBadge = (level) => {
    switch (level) {
        case 5:
            return { label: 'Level 5: Direktur', class: 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300' };
        case 4:
            return { label: 'Level 4: Manajer', class: 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300' };
        case 3:
            return { label: 'Level 3: Supervisor', class: 'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300' };
        case 2:
            return { label: 'Level 2: Senior Staff', class: 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300' };
        default:
            return { label: 'Level 1: Staff', class: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' };
    }
};
</script>

<template>
    <Head :title="`Jabatan: ${jobTitle.name}`" />

    <AuthenticatedLayout>
        <PageHeader 
            :title="jobTitle.name" 
            :subtitle="`Informasi kualifikasi jabatan ${jobTitle.code ? '(' + jobTitle.code + ')' : ''}, tingkat hierarki, dan staf pemegang posisi.`"
        >
            <div class="flex items-center gap-2">
                <BackButton :href="route('admin.job-titles.index')" />
                <Link 
                    v-if="hasPermission('edit-job-titles')"
                    :href="route('admin.job-titles.edit', jobTitle.id)"
                >
                    <PrimaryButton label="Edit Jabatan" :icon="Edit" />
                </Link>
            </div>
        </PageHeader>

        <!-- KPI Cards Info Jabatan -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Status Jabatan</span>
                    <div>
                        <Tag 
                            :value="jobTitle.is_active ? 'Aktif' : 'Non-aktif'" 
                            :severity="jobTitle.is_active ? 'success' : 'secondary'" 
                        />
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <CheckCircle2 :size="20" v-if="jobTitle.is_active" />
                    <XCircle :size="20" v-else class="text-gray-400" />
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Klasifikasi Grade</span>
                    <div class="flex items-baseline gap-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold" :class="getLevelBadge(jobTitle.level).class">
                            {{ getLevelBadge(jobTitle.level).label }}
                        </span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-md bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <Award :size="20" />
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-md p-4 border border-gray-150 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Total Pemegang Posisi</span>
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
            <!-- Kolom Kiri: Detail Profil Posisi (lg:col-span-2) -->
            <div class="lg:col-span-2 space-y-6">
                <CardWrapper>
                    <CardSection title="Profil Jabatan & Remunerasi" :icon="Briefcase">
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                                <div>
                                    <span class="text-xs text-gray-500 block mb-0.5">Nama Jabatan</span>
                                    <span class="font-semibold text-gray-900 dark:text-white">{{ jobTitle.name }}</span>
                                </div>
                                <div>
                                    <span class="text-xs text-gray-500 block mb-0.5">Kode Singkatan</span>
                                    <span class="font-mono font-bold text-gray-900 dark:text-white">{{ jobTitle.code || '-' }}</span>
                                </div>
                                <div class="sm:col-span-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                                    <span class="text-xs text-gray-500 block mb-1">Standar Rentang Gaji (Range)</span>
                                    <div class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-150 dark:border-gray-700/60">
                                        <Coins :size="20" class="text-emerald-600 dark:text-emerald-400 shrink-0" />
                                        <div>
                                            <div class="font-mono font-bold text-gray-900 dark:text-white text-sm">
                                                {{ formatCurrency(jobTitle.min_salary) }} &mdash; {{ formatCurrency(jobTitle.max_salary) }}
                                            </div>
                                            <div class="text-[11px] text-gray-500">
                                                Panduan kompensasi minimum hingga maksimum untuk level posisi ini.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="sm:col-span-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                                    <span class="text-xs text-gray-500 block mb-1">Deskripsi & Kualifikasi</span>
                                    <p class="text-gray-700 dark:text-gray-300 leading-relaxed">{{ jobTitle.description || 'Tidak ada deskripsi tambahan untuk posisi jabatan ini.' }}</p>
                                </div>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <!-- Kolom Kanan: Daftar Staf Pemegang Posisi (1 col) -->
            <div class="space-y-6">
                <CardWrapper>
                    <CardSection title="Karyawan di Posisi Ini" :icon="Users">
                        <div v-if="jobTitle.employees && jobTitle.employees.length > 0" class="divide-y divide-gray-100 dark:divide-gray-800 max-h-[500px] overflow-y-auto pr-1">
                            <div 
                                v-for="emp in jobTitle.employees" 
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
                                            <Building2 :size="10" />
                                            <span>{{ emp.department?.name || '-' }}</span>
                                        </div>
                                    </div>
                                </div>
                                <Link :href="route('admin.employees.show', emp.id)" class="text-[11px] text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 font-medium shrink-0 ml-2">
                                    Detail
                                </Link>
                            </div>
                        </div>
                        <div v-else class="py-8 text-center text-xs text-gray-400">
                            Belum ada karyawan aktif yang menduduki jabatan ini.
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
