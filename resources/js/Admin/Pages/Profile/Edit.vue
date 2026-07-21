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
const activeTab = ref('personal');

const tabOptions = computed(() => {
    const options = [
        { label: 'Informasi Personal', value: 'personal', icon: User },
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

        <div class="max-w-5xl mx-auto space-y-8 pb-20">
            
            <!-- Tab Switcher Navigation -->
            <div class="flex justify-center md:justify-start">
                <TabSwitcher v-model="activeTab" :options="tabOptions" />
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
