<script setup>
import { ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import ImageCropperInput from '@/Components/Form/ImageCropperInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import { 
    User, UserCheck, Save, Mail, Phone, CreditCard, 
    UploadCloud, Building2, BadgeCheck, Shield, Trash2,
    ShieldCheck, Info, Camera, CheckCircle2,
    Lock, Unlock, RotateCcw
} from 'lucide-vue-next';

const props = defineProps({
    user: Object,
});

// Mode proteksi profil: default terkunci untuk mencegah perubahan tidak disengaja
const isLocked = ref(true);

const toggleLock = () => {
    if (isLocked.value) {
        isLocked.value = false;
    } else {
        cancelEdit();
    }
};

const cancelEdit = () => {
    // Reset seluruh isian form ke kondisi semula sesuai data props
    form.full_name = props.user.full_name;
    form.username = props.user.username;
    form.email = props.user.email;
    form.nik = props.user.nik || '';
    form.phone_number = props.user.phone_number || '';
    form.address = props.user.address || '';
    form.avatar = null;
    form.remove_avatar = false;
    form.clearErrors();
    avatarPreview.value = props.user.avatar_path ? props.user.avatar_url : defaultAvatar;
    isLocked.value = true;
};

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

const defaultAvatar = `https://ui-avatars.com/api/?name=${encodeURIComponent(props.user.full_name)}&color=1591DC&background=E0F2FE`;
const avatarPreview = ref(props.user.avatar_path ? props.user.avatar_url : defaultAvatar);

// Ref untuk memicu komponen Cropper secara programmatif
const avatarCropper = ref(null);

const triggerFileInput = () => {
    if (isLocked.value) {
        // Jika sedang terkunci, buka kunci terlebih dahulu secara otomatis
        isLocked.value = false;
    }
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
    if (isLocked.value) {
        isLocked.value = false;
    }
    if (avatarCropper.value) {
        avatarCropper.value.removeImage();
    }
};

const updateProfile = () => {
    if (isLocked.value) return;

    form.post(route('admin.profile.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.avatar = null;
            form.remove_avatar = false;
            isLocked.value = true; // Otomatis kunci kembali setelah berhasil disimpan
        },
    });
};

const formatDate = (dateStr) => {
    if (!dateStr) return '';
    const date = new Date(dateStr);
    return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
};
</script>

<template>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        
        <!-- KOLOM KIRI (lg:col-span-2): Banner Identitas & Formulir Personal -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- Banner Identitas Staf (Modern Classic ERP) -->
            <div class="bg-white dark:bg-gray-900 rounded-md p-5 md:p-6 border border-gray-150 dark:border-gray-800 shadow-sm flex flex-col sm:flex-row items-center sm:items-start gap-5">
                
                <!-- Avatar Circle with Hover Overlay Trigger -->
                <div 
                    class="relative group cursor-pointer shrink-0" 
                    @click="isLocked ? (isLocked = false) : triggerFileInput()" 
                    :title="isLocked ? 'Klik untuk membuka kunci profil & ganti foto' : 'Ubah Foto Profil'"
                >
                    <div class="w-24 h-24 md:w-28 md:h-28 rounded-full overflow-hidden border-2 border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 shadow-sm relative">
                        <img 
                            :src="avatarPreview" 
                            alt="Avatar" 
                            class="w-full h-full object-cover" 
                        />
                        <div class="absolute inset-0 bg-slate-900/70 opacity-0 group-hover:opacity-100 transition-opacity duration-200 flex flex-col items-center justify-center text-[10.5px] font-bold text-white backdrop-blur-[1px]">
                            <template v-if="isLocked">
                                <Lock :size="18" class="mb-0.5 text-amber-400" />
                                <span>BUKA KUNCI</span>
                            </template>
                            <template v-else>
                                <UploadCloud :size="18" class="mb-0.5 text-skybrand-400" />
                                <span>UBAH FOTO</span>
                            </template>
                        </div>
                    </div>
                    <button 
                        type="button" 
                        @click.stop="toggleLock"
                        class="absolute bottom-0 right-0 p-1.5 rounded-full shadow-md border-2 border-white dark:border-gray-900 transition-transform active:scale-95"
                        :class="isLocked ? 'bg-amber-500 hover:bg-amber-600 text-white' : 'bg-skybrand-600 hover:bg-skybrand-700 text-white'"
                        :title="isLocked ? 'Klik untuk membuka kunci profil' : 'Unggah Foto Baru'"
                    >
                        <Lock v-if="isLocked" :size="13" />
                        <Camera v-else :size="13" />
                    </button>
                </div>

                <!-- Komponen Cropper Standar (Tersembunyi secara visual tetapi aktif penuh) -->
                <ImageCropperInput 
                    ref="avatarCropper"
                    v-model="form.avatar"
                    :currentImageUrl="user.avatar_path ? user.avatar_url : null"
                    class="hidden"
                    @remove="handleAvatarRemove"
                />

                <!-- Info Identitas Utama -->
                <div class="text-center sm:text-left flex-1 min-w-0">
                    <div class="flex items-center justify-center sm:justify-start gap-2 flex-wrap mb-1">
                        <h2 class="text-xl md:text-2xl font-bold text-gray-900 dark:text-white truncate">
                            {{ user.full_name }}
                        </h2>
                        <BadgeCheck v-if="user.is_approved" :size="20" class="text-skybrand-600 dark:text-skybrand-400 shrink-0" title="Akun Terverifikasi" />
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 font-mono mb-3">
                        @{{ user.username }}
                    </p>

                    <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mb-3">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700">
                            <Building2 :size="12" class="text-gray-500" /> {{ user.branch?.name || 'Kantor Pusat (HQ)' }}
                        </span>
                        <span v-for="role in user.roles" :key="role.id" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-skybrand-50 dark:bg-skybrand-950/40 text-skybrand-700 dark:text-skybrand-300 border border-skybrand-200 dark:border-skybrand-800/60 uppercase">
                            <Shield :size="11" /> {{ role.name }}
                        </span>
                    </div>

                    <!-- Indikator Aksi Avatar -->
                    <div class="flex items-center justify-center sm:justify-start gap-2 pt-1 border-t border-gray-100 dark:border-gray-800 text-xs">
                        <template v-if="!isLocked">
                            <button 
                                type="button" 
                                @click="triggerFileInput"
                                class="text-xs font-semibold text-skybrand-600 dark:text-skybrand-400 hover:underline inline-flex items-center gap-1"
                            >
                                <UploadCloud :size="13" /> Ganti Foto
                            </button>
                            <span v-if="user.avatar_path || form.avatar" class="text-gray-300 dark:text-gray-700">•</span>
                            <button 
                                v-if="user.avatar_path || form.avatar"
                                type="button" 
                                @click="removeAvatar" 
                                class="text-xs font-semibold text-red-600 dark:text-red-400 hover:underline inline-flex items-center gap-1"
                            >
                                <Trash2 :size="12" /> Hapus Foto
                            </button>
                            <span v-if="form.avatar || form.remove_avatar" class="ml-2 px-2 py-0.5 rounded text-[10.5px] font-semibold bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                Foto siap disimpan
                            </span>
                        </template>
                        <template v-else>
                            <span class="text-xs text-gray-400 dark:text-gray-500 inline-flex items-center gap-1.5">
                                <Lock :size="12" class="text-amber-500" /> Foto & identitas terkunci (buka kunci untuk mengubah)
                            </span>
                        </template>
                    </div>
                </div>

            </div>

            <!-- Formulir Informasi Personal -->
            <CardWrapper>
                <CardSection>
                    <template #title>
                        <div class="flex items-center justify-between flex-wrap gap-3">
                            <div class="flex items-center gap-2">
                                <User :size="18" class="text-gray-400 dark:text-gray-500" />
                                <h3 class="font-semibold text-gray-800 dark:text-gray-200 text-sm">Informasi Personal</h3>
                            </div>
                            
                            <!-- Tombol Kunci / Buka Kunci Profil -->
                            <button
                                type="button"
                                @click="toggleLock"
                                :class="[
                                    'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold transition-all duration-150 border shadow-2xs cursor-pointer',
                                    isLocked 
                                        ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border-amber-300 dark:border-amber-700/60 hover:bg-amber-100 dark:hover:bg-amber-900/60'
                                        : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 border-gray-300 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-750'
                                ]"
                            >
                                <component 
                                    :is="isLocked ? Lock : Unlock" 
                                    :size="13" 
                                    :class="isLocked ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400'" 
                                />
                                <span>{{ isLocked ? 'Buka Kunci Profil' : 'Kunci Kembali' }}</span>
                            </button>
                        </div>
                    </template>

                    <form @submit.prevent="updateProfile" class="space-y-6">
                        
                        <!-- Alert Status Proteksi Profil -->
                        <div 
                            v-if="isLocked"
                            class="p-3 rounded-md bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/70 flex items-center justify-between gap-3 text-xs"
                        >
                            <div class="flex items-center gap-2.5 text-slate-600 dark:text-slate-300">
                                <div class="p-1.5 rounded bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300 shrink-0">
                                    <Lock :size="14" class="text-amber-600 dark:text-amber-400" />
                                </div>
                                <div>
                                    <span class="font-bold text-slate-800 dark:text-slate-200">Mode Proteksi Profil Aktif</span>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                        Data profil dikunci dalam mode baca saja untuk mencegah perubahan yang tidak disengaja.
                                    </p>
                                </div>
                            </div>
                            <button 
                                type="button" 
                                @click="isLocked = false"
                                class="shrink-0 text-xs font-bold text-skybrand-600 dark:text-skybrand-400 hover:text-skybrand-700 hover:underline inline-flex items-center gap-1 cursor-pointer"
                            >
                                <Unlock :size="13" /> Buka Kunci
                            </button>
                        </div>

                        <div 
                            v-else
                            class="p-3 rounded-md bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/50 flex items-center justify-between gap-3 text-xs"
                        >
                            <div class="flex items-center gap-2.5 text-amber-900 dark:text-amber-200">
                                <div class="p-1.5 rounded bg-amber-200 dark:bg-amber-800/60 text-amber-800 dark:text-amber-200 shrink-0">
                                    <Unlock :size="14" class="text-amber-700 dark:text-amber-300" />
                                </div>
                                <div>
                                    <span class="font-bold text-amber-900 dark:text-amber-100">Mode Pengeditan Aktif</span>
                                    <p class="text-[11px] text-amber-700 dark:text-amber-300/80 mt-0.5">
                                        Formulir dan foto profil dapat diubah. Klik 'Batal & Kunci' jika ingin membatalkan perubahan.
                                    </p>
                                </div>
                            </div>
                            <button 
                                type="button" 
                                @click="cancelEdit"
                                class="shrink-0 text-xs font-semibold text-gray-700 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white inline-flex items-center gap-1 bg-white dark:bg-gray-800 border border-amber-300 dark:border-amber-700/60 px-2 py-1 rounded cursor-pointer"
                            >
                                <RotateCcw :size="12" /> Batalkan
                            </button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            
                            <TextInput 
                                label="Nama Lengkap" 
                                v-model="form.full_name" 
                                :leftIcon="User"
                                :errorMessage="form.errors.full_name" 
                                placeholder="Ketik nama lengkap Anda..."
                                :disabled="isLocked"
                                required 
                            />
                            
                            <TextInput 
                                label="Username" 
                                v-model="form.username" 
                                :leftIcon="UserCheck"
                                :errorMessage="form.errors.username" 
                                placeholder="Ketik username unik..."
                                :disabled="isLocked"
                                required 
                            />
                            
                            <TextInput 
                                label="Alamat Email" 
                                type="email" 
                                v-model="form.email" 
                                :leftIcon="Mail" 
                                :errorMessage="form.errors.email" 
                                placeholder="Contoh: user@domain.com"
                                :disabled="isLocked"
                                required 
                            />
                            
                            <TextInput 
                                label="Nomor Telepon / WhatsApp" 
                                v-model="form.phone_number" 
                                :leftIcon="Phone" 
                                :errorMessage="form.errors.phone_number" 
                                placeholder="Contoh: 081234567890"
                                :disabled="isLocked"
                            />
                            
                            <TextInput 
                                label="NIK (Nomor Induk Kependudukan)" 
                                v-model="form.nik" 
                                :leftIcon="CreditCard" 
                                :errorMessage="form.errors.nik" 
                                placeholder="16 digit NIK..."
                                :disabled="isLocked"
                            />

                            <div class="md:col-span-2">
                                <TextareaInput 
                                    label="Alamat Lengkap Domisili" 
                                    v-model="form.address" 
                                    :errorMessage="form.errors.address" 
                                    placeholder="Alamat tempat tinggal lengkap saat ini..."
                                    :rows="3" 
                                    :disabled="isLocked"
                                />
                            </div>

                        </div>

                        <div class="flex items-center justify-between gap-4 border-t border-gray-150 dark:border-gray-800 pt-5">
                            <div>
                                <p v-if="form.recentlySuccessful" class="text-xs text-emerald-600 dark:text-emerald-400 font-bold inline-flex items-center gap-1.5">
                                    <CheckCircle2 :size="16" /> Perubahan profil berhasil disimpan dan profil kembali dikunci.
                                </p>
                                <span v-else-if="isLocked" class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                                    <Lock :size="13" class="text-amber-500" /> Profil terkunci. Buka kunci untuk melakukan perubahan.
                                </span>
                                <span v-else class="text-xs text-amber-600 dark:text-amber-400 flex items-center gap-1.5">
                                    <Unlock :size="13" /> Silakan simpan setelah selesai mengedit data.
                                </span>
                            </div>

                            <div class="flex items-center gap-2">
                                <template v-if="isLocked">
                                    <SecondaryButton 
                                        type="button" 
                                        :icon="Unlock" 
                                        label="Buka Kunci untuk Mengubah" 
                                        @click="isLocked = false" 
                                    />
                                </template>
                                <template v-else>
                                    <SecondaryButton 
                                        type="button" 
                                        :icon="RotateCcw" 
                                        label="Batal & Kunci" 
                                        @click="cancelEdit" 
                                        :disabled="form.processing"
                                    />
                                    <PrimaryButton 
                                        type="submit" 
                                        :icon="Save" 
                                        label="Simpan Perubahan" 
                                        :isLoading="form.processing" 
                                    />
                                </template>
                            </div>
                        </div>
                    </form>
                </CardSection>
            </CardWrapper>

        </div>

        <!-- KOLOM KANAN (lg:col-span-1): Ringkasan Status Akun & Panduan Kontekstual -->
        <div class="lg:col-span-1 space-y-5">
            
            <!-- Card 1: Ringkasan Otorisasi & Akun -->
            <CardWrapper>
                <CardSection title="Status & Otorisasi Akun" :icon="ShieldCheck">
                    <div class="space-y-3.5 text-xs text-gray-600 dark:text-gray-300">
                        
                        <div class="flex items-center justify-between border-b border-gray-150 dark:border-gray-800 pb-2.5">
                            <span class="text-gray-500 dark:text-gray-400">Wilayah Tugas</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">
                                {{ user.branch?.name || 'Kantor Pusat (HQ)' }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between border-b border-gray-150 dark:border-gray-800 pb-2.5">
                            <span class="text-gray-500 dark:text-gray-400">Status Staf</span>
                            <span class="inline-flex items-center gap-1.5 font-semibold text-emerald-600 dark:text-emerald-400">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Aktif & Terverifikasi
                            </span>
                        </div>

                        <div class="flex items-center justify-between border-b border-gray-150 dark:border-gray-800 pb-2.5">
                            <span class="text-gray-500 dark:text-gray-400">Proteksi Profil</span>
                            <span 
                                :class="[
                                    'inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold',
                                    isLocked 
                                        ? 'bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800'
                                        : 'bg-emerald-100 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800'
                                ]"
                            >
                                <component :is="isLocked ? Lock : Unlock" :size="11" />
                                {{ isLocked ? 'Terkunci (Aman)' : 'Dapat Diedit' }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between border-b border-gray-150 dark:border-gray-800 pb-2.5">
                            <span class="text-gray-500 dark:text-gray-400">Bergabung Sejak</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">
                                {{ formatDate(user.created_at) }}
                            </span>
                        </div>

                        <div>
                            <span class="text-gray-500 dark:text-gray-400 block mb-1.5">Hak Akses Sistem (Roles):</span>
                            <div class="flex flex-wrap gap-1.5">
                                <span 
                                    v-for="role in user.roles" 
                                    :key="role.id" 
                                    class="px-2 py-0.5 rounded text-[11px] font-semibold bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700"
                                >
                                    {{ role.name }}
                                </span>
                            </div>
                        </div>

                    </div>
                </CardSection>
            </CardWrapper>

            <!-- Card 2: Panduan Foto & Kontak -->
            <CardWrapper>
                <CardSection title="Ketentuan Data & Avatar" :icon="Info">
                    <div class="space-y-3 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                        
                        <!-- Tip Proteksi Kunci Profil -->
                        <div class="p-2.5 bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/60 rounded-md space-y-1">
                            <strong class="text-emerald-800 dark:text-emerald-300 block text-[11.5px] flex items-center gap-1.5">
                                <Lock :size="12" /> Proteksi Kunci Profil (Safeguard)
                            </strong>
                            <p class="text-[11px]">
                                Profil dikunci secara default dalam mode baca saja untuk mencegah data tertimpa atau terhapus secara tidak sengaja. Buka kunci saat hendak melakukan pembaruan data.
                            </p>
                        </div>

                        <div class="p-2.5 bg-sky-50/70 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-800/60 rounded-md space-y-1">
                            <strong class="text-sky-800 dark:text-sky-300 block text-[11.5px]">Foto Profil Resmi (Avatar)</strong>
                            <p class="text-[11px]">
                                Disarankan menggunakan foto formal/semi-formal berasio 1:1 (persegi) berformat JPG, PNG, atau WebP dengan resolusi jelas (maksimal 2 MB).
                            </p>
                        </div>

                        <div class="p-2.5 bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/60 rounded-md space-y-1">
                            <strong class="text-amber-800 dark:text-amber-300 block text-[11.5px]">Perubahan Alamat Email</strong>
                            <p class="text-[11px]">
                                Jika Anda mengganti email, status verifikasi akun akan di-reset dan sistem akan meminta konfirmasi ulang ke alamat email baru.
                            </p>
                        </div>

                    </div>
                </CardSection>
            </CardWrapper>

        </div>

    </div>
</template>
