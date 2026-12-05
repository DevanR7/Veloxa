<script setup>
import { ref, computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';

// Partials
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';

// Icons
import { User, Lock, Trash2 } from 'lucide-vue-next';

const props = defineProps({
    user: Object,
    status: String,
});

// Check if user has administrative roles (admin or superadmin)
const isAdmin = computed(() => {
    return props.user.roles?.some(role => ['administrator', 'executive_admin'].includes(role.name)) || false;
});

// Tab Switcher Setup
const activeTab = ref('profile');

const tabOptions = computed(() => {
    const options = [
        { label: 'Informasi Profil', value: 'profile', icon: User },
        { label: 'Keamanan Sandi', value: 'security', icon: Lock },
    ];
    
    // Only show Delete Account option if the user is an admin or superadmin
    if (isAdmin.value) {
        options.push({ label: 'Hapus Akun', value: 'delete', icon: Trash2 });
    }
    
    return options;
});
</script>

<template>
    <Head title="Profil Akun" />

    <AuthenticatedLayout>
        <PageHeader title="Pengaturan Profil" subtitle="Kelola informasi pribadi, foto profil, dan keamanan akun Anda." />

        <div class="space-y-6 pb-20">
            
            <!-- Toolbar TabSwitcher (Rule 4 & 5: Modern Classic ERP) -->
            <div class="bg-white dark:bg-gray-900 rounded-md shadow-sm border border-gray-150 dark:border-gray-800 p-4">
                <div class="flex items-center justify-between flex-wrap gap-3">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <span class="text-xs text-gray-500 dark:text-gray-400 font-medium hidden sm:inline">
                        Portal Layanan Mandiri Staf (Self-Service)
                    </span>
                </div>
            </div>

            <!-- Tab Contents with Smooth Micro-Animations -->
            <div class="relative">
                <Transition name="fade-slide" mode="out-in">
                    <div :key="activeTab">
                        <UpdateProfileInformationForm v-if="activeTab === 'personal'" :user="user" />
                        <UpdatePasswordForm v-else-if="activeTab === 'security'" />
                        <DeleteUserForm v-else-if="activeTab === 'delete' && isAdmin" />
                    </div>
                </Transition>
            </div>

        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.fade-slide-enter-active,
.fade-slide-leave-active {
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}
.fade-slide-enter-from {
    opacity: 0;
    transform: translateY(6px);
}
.fade-slide-leave-to {
    opacity: 0;
    transform: translateY(-6px);
}
</style>
