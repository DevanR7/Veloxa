<script setup>
import { ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import ImageCropperInput from '@/Components/Form/ImageCropperInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import { 
    User, UserCheck, Save, Mail, Phone, CreditCard, 
    UploadCloud, Building2, BadgeCheck, Shield, Trash2 
} from 'lucide-vue-next';

const props = defineProps({
    user: Object,
});

// Gabungkan data profil dan berkas avatar dalam SATU form agar lolos validasi required di Backend
const form = useForm({
    _method: 'patch', // Wajib untuk post file multipart/form-data via patch
    full_name: props.user.full_name,
    username: props.user.username,
    email: props.user.email,
    nik: props.user.nik || '',
    phone_number: props.user.phone_number || '',
    address: props.user.address || '',
    avatar: null,
    remove_avatar: false,
});

const defaultAvatar = `https://ui-avatars.com/api/?name=${encodeURIComponent(props.user.full_name)}&color=7F9CF5&background=EBF4FF`;
const avatarPreview = ref(props.user.avatar_path ? props.user.avatar_url : defaultAvatar);

// Ref untuk memicu komponen Cropper secara programmatif
const avatarCropper = ref(null);

const triggerFileInput = () => {
    if (avatarCropper.value) {
        avatarCropper.value.triggerFileSelect();
    }
};

// Pantau perubahan model hasil crop untuk di-preview secara langsung pada bulatan banner
watch(() => form.avatar, (newFile) => {
    if (newFile) {
        avatarPreview.value = URL.createObjectURL(newFile);
        form.remove_avatar = false;
    }
});

const handleAvatarRemove = () => {
    form.avatar = null;
    form.remove_avatar = true;
    avatarPreview.value = defaultAvatar;
};

const removeAvatar = () => {
    if (avatarCropper.value) {
        avatarCropper.value.removeImage();
    }
};

const updateProfile = () => {
    form.post(route('admin.profile.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.avatar = null;
            form.remove_avatar = false;
        },
    });
};

const formatDate = (dateStr) => {
    if (!dateStr) return '';
    const date = new Date(dateStr);
    return date.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
};
</script>

<template>
    <div class="space-y-8">
        
        <!-- Banner Profil Premium dengan Tombol Upload pada Bulatan Avatar -->
        <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 dark:from-slate-950 dark:via-slate-900 dark:to-slate-950 rounded-lg p-6 md:p-8 text-white flex flex-col md:flex-row items-center gap-6 shadow-xl border border-slate-800/50">
            <div class="relative group cursor-pointer" @click="triggerFileInput" title="Ubah Foto Profil">
                <div class="w-24 h-24 md:w-32 md:h-32 rounded-full overflow-hidden border-4 border-white/10 shadow-xl bg-slate-800 relative">
                    <img 
                        :src="avatarPreview" 
                        alt="Avatar" 
                        class="w-full h-full object-cover" 
                    />
                    <div class="absolute inset-0 bg-black/60 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center text-[11px] font-bold backdrop-blur-[2px]">
                        <UploadCloud :size="20" class="mb-1 text-blue-400" />
                        <span>UBAH FOTO</span>
                    </div>
                </div>
            </div>

            <!-- Komponen Cropper Standar (Disembunyikan secara visual tetapi berfungsi penuh di latar belakang) -->
            <ImageCropperInput 
                ref="avatarCropper"
                v-model="form.avatar"
                :currentImageUrl="user.avatar_path ? user.avatar_url : null"
                class="hidden"
                @remove="handleAvatarRemove"
            />

            <div class="text-center md:text-left flex-1">
                <div class="flex items-center justify-center md:justify-start gap-2 mb-1">
                    <h2 class="text-2xl md:text-3xl font-black tracking-tight">{{ user.full_name }}</h2>
                    <BadgeCheck v-if="user.is_approved" :size="24" class="text-blue-400" title="Akun Terverifikasi" />
                </div>
                <p class="text-slate-400 font-mono text-sm mb-3">@{{ user.username }}</p>
                <div class="flex flex-wrap items-center justify-center md:justify-start gap-2">
                    <span class="bg-white/5 border border-white/10 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-widest flex items-center gap-1.5 text-slate-300">
                        <Building2 :size="12"/> {{ user.branch?.name || 'Kantor Pusat (HQ)' }}
                    </span>
                    <span v-for="role in user.roles" :key="role.id" class="bg-blue-500/10 border border-blue-500/20 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-widest text-blue-450 dark:text-blue-400 flex items-center gap-1">
                        <Shield :size="12" /> {{ role.name }}
                    </span>
                </div>
                
                <!-- Dynamic Account Stats & Meta Info -->
                <div class="flex flex-wrap items-center justify-center md:justify-start gap-3 text-[11px] text-slate-400 font-semibold border-t border-white/5 pt-3 mt-3 w-fit mx-auto md:mx-0">
                    <div class="flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.5)]"></span>
                        <span class="text-slate-300">Staf Aktif</span>
                    </div>
                    <span class="text-slate-600">•</span>
                    <div>
                        <span>Bergabung {{ formatDate(user.created_at) }}</span>
                    </div>
                </div>
            </div>

            <!-- Indikator Perubahan Foto Baru -->
            <div v-if="form.avatar || form.remove_avatar" class="text-center md:text-right">
                <p class="text-xs text-blue-300 font-bold bg-slate-800/60 py-1.5 px-3 rounded-full border border-slate-700/30 inline-flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-400 animate-pulse"></span> Foto baru siap disimpan
                </p>
            </div>
            <div v-else-if="user.avatar_path" class="w-full md:w-auto mt-4 md:mt-0 text-center md:text-right">
                <button 
                    type="button" 
                    @click="removeAvatar" 
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold bg-red-500/10 hover:bg-red-500/20 text-red-300 border border-red-500/20 hover:border-red-500/40 transition-all shadow-sm duration-200"
                >
                    <Trash2 :size="13" />
                    <span>Hapus Foto Saat Ini</span>
                </button>
            </div>
        </div>

        <!-- Form Informasi Personal -->
        <CardWrapper>
            <CardSection title="Informasi Personal" :icon="User">
                <form @submit.prevent="updateProfile" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <TextInput 
                            label="Nama Lengkap *" 
                            v-model="form.full_name" 
                            :leftIcon="User"
                            :errorMessage="form.errors.full_name" 
                            placeholder="Ketik nama lengkap Anda..."
                            required 
                        />
                        
                        <TextInput 
                            label="Username *" 
                            v-model="form.username" 
                            :leftIcon="UserCheck"
                            :errorMessage="form.errors.username" 
                            placeholder="Ketik username unik..."
                            required 
                        />
                        
                        <TextInput 
                            label="Alamat Email *" 
                            type="email" 
                            v-model="form.email" 
                            :leftIcon="Mail" 
                            :errorMessage="form.errors.email" 
                            placeholder="Contoh: user@domain.com"
                            required 
                        />
                        
                        <TextInput 
                            label="Nomor Telepon / WA" 
                            v-model="form.phone_number" 
                            :leftIcon="Phone" 
                            :errorMessage="form.errors.phone_number" 
                            placeholder="Contoh: 081234567890"
                        />
                        
                        <TextInput 
                            label="NIK (Nomor Induk Kependudukan)" 
                            v-model="form.nik" 
                            :leftIcon="CreditCard" 
                            :errorMessage="form.errors.nik" 
                            placeholder="16 digit NIK..."
                        />
                        
                        <div class="md:col-span-2">
                            <TextareaInput 
                                label="Alamat Lengkap" 
                                v-model="form.address" 
                                :errorMessage="form.errors.address" 
                                placeholder="Alamat domisili lengkap saat ini..."
                                :rows="3" 
                            />
                        </div>
                    </div>

                    <div class="flex items-center gap-4 border-t border-gray-100 dark:border-gray-800 pt-4">
                        <PrimaryButton type="submit" :icon="Save" label="Simpan Perubahan" :isLoading="form.processing" />
                        <p v-if="form.recentlySuccessful" class="text-sm text-green-600 dark:text-green-400 font-bold transition ease-in-out">Tersimpan.</p>
                    </div>
                </form>
            </CardSection>
        </CardWrapper>
    </div>
</template>

