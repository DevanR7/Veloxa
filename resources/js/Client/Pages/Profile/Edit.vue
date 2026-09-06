<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import { 
    User, 
    KeyRound, 
    Building2, 
    Phone, 
    MapPin, 
    Mail,
    ShieldCheck, 
    Camera, 
    CheckCircle2, 
    Info, 
    BadgeCheck, 
    Building, 
    Lock,
    Unlock,
    ShieldAlert
} from 'lucide-vue-next';

const props = defineProps({
    client: Object,
    clientUser: Object,
});

// State Mode Terkunci (Locked by default for protection)
const isLocked = ref(true);

// State Tab Switcher
const activeTab = ref('profile');
const tabOptions = [
    { label: 'Informasi Profil & Kontak', value: 'profile', icon: Building2 },
    { label: 'Keamanan & Kata Sandi', value: 'security', icon: KeyRound }
];

const avatarPreview = ref(null);
const fileInputRef = ref(null);

const form = useForm({
    name: props.clientUser?.name || '',
    client_name: props.client?.client_name || '',
    person_in_charge: props.client?.person_in_charge || '',
    address: props.client?.address || '',
    phone_number: (props.client?.phone_numbers && props.client.phone_numbers.length > 0) ? props.client.phone_numbers[0] : '',
    avatar: null,
    current_password: '',
    password: '',
    password_confirmation: '',
});

const getInitials = (name) => {
    if (!name) return 'K';
    const words = name.trim().split(/\s+/);
    if (words.length >= 2) return (words[0][0] + words[1][0]).toUpperCase();
    return name.substring(0, 2).toUpperCase();
};

const triggerFileInput = () => {
    if (!isLocked.value && fileInputRef.value) {
        fileInputRef.value.click();
    }
};

const handleAvatarChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        form.avatar = file;
        avatarPreview.value = URL.createObjectURL(file);
    }
};

const submit = () => {
    if (isLocked.value) return;

    if (form.avatar) {
        form.post(route('client.profile.update'), {
            preserveScroll: true,
            _method: 'patch',
            forceFormData: true,
            onSuccess: () => {
                form.reset('current_password', 'password', 'password_confirmation');
                avatarPreview.value = null;
                isLocked.value = true;
            },
        });
    } else {
        form.patch(route('client.profile.update'), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('current_password', 'password', 'password_confirmation');
                isLocked.value = true;
            },
        });
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Profil Klien" />

        <div class="max-w-7xl mx-auto space-y-6 pb-8">
            <!-- Header Halaman -->
            <PageHeader 
                title="Profil Klien" 
                subtitle="Kelola informasi identitas perusahaan, penanggung jawab (PIC), serta keamanan akun Anda."
            />

            <!-- Top Lock / Unlock Status Banner -->
            <div 
                class="rounded-xl p-4 border transition-all duration-300 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-sm"
                :class="isLocked 
                    ? 'bg-amber-50/80 dark:bg-amber-950/20 border-amber-200 dark:border-amber-900/40 text-amber-900 dark:text-amber-300' 
                    : 'bg-blue-50/80 dark:bg-blue-950/20 border-blue-200 dark:border-blue-900/40 text-blue-900 dark:text-blue-300'"
            >
                <div class="flex items-center gap-3">
                    <div 
                        class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                        :class="isLocked 
                            ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400' 
                            : 'bg-blue-500/10 text-blue-600 dark:text-blue-400'"
                    >
                        <Lock v-if="isLocked" class="w-5 h-5" />
                        <Unlock v-else class="w-5 h-5" />
                    </div>
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider flex items-center gap-2">
                            {{ isLocked ? 'Mode Terkunci (Read-Only)' : 'Mode Edit Aktif' }}
                            <span 
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                :class="isLocked ? 'bg-amber-200/60 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300' : 'bg-blue-200/60 dark:bg-blue-900/50 text-blue-800 dark:text-blue-300'"
                            >
                                {{ isLocked ? 'Dilindungi' : 'Siap Diubah' }}
                            </span>
                        </h4>
                        <p class="text-xs opacity-90 mt-0.5">
                            {{ isLocked 
                                ? 'Seluruh bidang input terkunci untuk mencegah perubahan tidak disengaja. Klik tombol Buka Kunci untuk mulai mengedit.' 
                                : 'Halaman dapat diubah. Sesuaikan data Anda lalu klik Simpan Perubahan Profil di bagian bawah.' 
                            }}
                        </p>
                    </div>
                </div>

                <button 
                    type="button" 
                    @click="isLocked = !isLocked"
                    class="px-4 py-2 rounded-lg font-bold text-xs flex items-center gap-2 shrink-0 transition-all duration-200 shadow-sm outline-none focus:ring-2"
                    :class="isLocked 
                        ? 'bg-amber-600 hover:bg-amber-700 text-white focus:ring-amber-500/30' 
                        : 'bg-gray-200 dark:bg-zinc-800 hover:bg-gray-300 dark:hover:bg-zinc-700 text-gray-800 dark:text-gray-200 focus:ring-gray-400/30'"
                >
                    <Unlock v-if="isLocked" class="w-3.5 h-3.5" />
                    <Lock v-else class="w-3.5 h-3.5" />
                    {{ isLocked ? 'Buka Kunci (Mode Edit)' : 'Kunci Kembali' }}
                </button>
            </div>

            <!-- Tab Switcher Navigation Section (design.md Standard) -->
            <div class="flex justify-start border-b border-gray-200 dark:border-zinc-800 pb-3">
                <TabSwitcher v-model="activeTab" :options="tabOptions" />
            </div>

            <!-- Form Utama -->
            <form @submit.prevent="submit">

                <!-- TAB 1: INFORMASI PROFIL & KONTAK -->
                <div v-show="activeTab === 'profile'" class="space-y-6">
                    
                    <!-- Card Banner Ringkasan Profil & Avatar -->
                    <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 rounded-xl p-6 shadow-sm flex flex-col md:flex-row items-center md:items-start gap-6 relative overflow-hidden">
                        <div class="absolute top-0 right-0 w-32 h-32 bg-blue-500/5 rounded-full blur-2xl pointer-events-none"></div>

                        <!-- Avatar Container -->
                        <div 
                            class="relative group shrink-0" 
                            :class="!isLocked ? 'cursor-pointer' : 'cursor-not-allowed'"
                            @click="triggerFileInput" 
                            :title="!isLocked ? 'Klik untuk mengubah foto profil' : 'Buka kunci halaman untuk mengubah foto profil'"
                        >
                            <input 
                                type="file" 
                                ref="fileInputRef" 
                                @change="handleAvatarChange" 
                                accept="image/*" 
                                class="hidden" 
                                :disabled="isLocked"
                            />
                            
                            <div class="w-24 h-24 rounded-full ring-4 ring-blue-500/20 dark:ring-blue-500/30 overflow-hidden bg-slate-800 flex items-center justify-center relative shadow-inner">
                                <img 
                                    v-if="avatarPreview || clientUser?.avatar_url" 
                                    :src="avatarPreview || clientUser.avatar_url" 
                                    alt="Avatar" 
                                    class="w-full h-full object-cover" 
                                />
                                <span v-else class="text-2xl font-extrabold text-slate-200">
                                    {{ getInitials(clientUser?.name) }}
                                </span>
                                
                                <!-- Overlay Hover saat un-locked -->
                                <div v-if="!isLocked" class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white">
                                    <Camera class="w-6 h-6" />
                                </div>
                            </div>

                            <button 
                                v-if="!isLocked"
                                type="button"
                                class="absolute bottom-0 right-0 w-7 h-7 bg-blue-600 hover:bg-blue-700 text-white rounded-full flex items-center justify-center shadow-md border-2 border-white dark:border-zinc-900 transition-transform group-hover:scale-110"
                            >
                                <Camera class="w-3.5 h-3.5" />
                            </button>
                        </div>

                        <!-- User Information Header -->
                        <div class="flex-1 text-center md:text-left space-y-2">
                            <div class="flex flex-wrap items-center justify-center md:justify-start gap-2.5">
                                <h2 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">
                                    {{ clientUser?.name }}
                                </h2>
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                    <CheckCircle2 class="w-3 h-3" /> Akun Terverifikasi
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center justify-center md:justify-start gap-y-1 gap-x-4 text-xs text-gray-600 dark:text-gray-400">
                                <span class="flex items-center gap-1.5">
                                    <User class="w-3.5 h-3.5 text-gray-400" /> PIC: <strong class="text-gray-800 dark:text-gray-200 font-medium">{{ client?.person_in_charge || '-' }}</strong>
                                </span>
                                <span class="flex items-center gap-1.5">
                                    <Mail class="w-3.5 h-3.5 text-gray-400" /> {{ clientUser?.email }}
                                </span>
                                <span class="flex items-center gap-1.5" v-if="client">
                                    <Phone class="w-3.5 h-3.5 text-gray-400" /> {{ (client?.phone_numbers && client.phone_numbers.length > 0) ? client.phone_numbers[0] : '-' }}
                                </span>
                            </div>

                            <p v-if="form.avatar" class="text-xs text-blue-600 dark:text-blue-400 font-medium flex items-center justify-center md:justify-start gap-1">
                                <Info class="w-3.5 h-3.5" /> Foto profil baru dipilih. Klik "Simpan Perubahan Profil" untuk menerapkan.
                            </p>
                        </div>
                    </div>

                    <!-- Hybrid Layout (Form + Info Card) -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        
                        <!-- Left Column (Identitas & Kontak) -->
                        <div class="lg:col-span-2 space-y-6">
                            <div class="bg-white dark:bg-zinc-900 rounded-xl border border-gray-200 dark:border-zinc-800 p-6 shadow-sm">
                                <div class="flex items-center justify-between pb-3 mb-5 border-b border-gray-150 dark:border-zinc-800">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 flex items-center justify-center">
                                            <Building2 class="w-4 h-4" />
                                        </div>
                                        <div>
                                            <h3 class="font-bold text-gray-900 dark:text-white text-sm">Informasi Perusahaan & Kontak</h3>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Data entitas resmi yang tercantum di dokumen pesanan.</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center gap-1.5">
                                            <User class="w-3.5 h-3.5 text-gray-400" />
                                            Nama Lengkap Anda (Login) <span class="text-red-500">*</span>
                                        </label>
                                        <InputText 
                                            v-model="form.name" 
                                            :disabled="isLocked" 
                                            class="w-full transition-colors" 
                                            :class="isLocked ? 'bg-gray-50 dark:bg-zinc-800/50 cursor-not-allowed opacity-80' : ''"
                                            placeholder="Nama Lengkap Anda" 
                                        />
                                        <Message v-if="form.errors.name" severity="error" size="small" variant="simple" class="mt-1">{{ form.errors.name }}</Message>
                                    </div>
                                    <div v-if="client">
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center gap-1.5">
                                            <Building class="w-3.5 h-3.5 text-gray-400" />
                                            Nama Perusahaan / Klien <span class="text-red-500">*</span>
                                        </label>
                                        <InputText 
                                            v-model="form.client_name" 
                                            :disabled="isLocked" 
                                            class="w-full transition-colors" 
                                            :class="isLocked ? 'bg-gray-50 dark:bg-zinc-800/50 cursor-not-allowed opacity-80' : ''"
                                            placeholder="PT... / CV..." 
                                        />
                                        <Message v-if="form.errors.client_name" severity="error" size="small" variant="simple" class="mt-1">{{ form.errors.client_name }}</Message>
                                    </div>
                                    
                                    <div v-if="client">
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center gap-1.5">
                                            <User class="w-3.5 h-3.5 text-gray-400" />
                                            Person in Charge (PIC) <span class="text-red-500">*</span>
                                        </label>
                                        <InputText 
                                            v-model="form.person_in_charge" 
                                            :disabled="isLocked" 
                                            class="w-full transition-colors" 
                                            :class="isLocked ? 'bg-gray-50 dark:bg-zinc-800/50 cursor-not-allowed opacity-80' : ''"
                                            placeholder="Nama Penanggung Jawab" 
                                        />
                                        <Message v-if="form.errors.person_in_charge" severity="error" size="small" variant="simple" class="mt-1">{{ form.errors.person_in_charge }}</Message>
                                    </div>

                                    <div v-if="client">
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center gap-1.5">
                                            <Phone class="w-3.5 h-3.5 text-gray-400" />
                                            Nomor Telepon WhatsApp / HP <span class="text-red-500">*</span>
                                        </label>
                                        <InputText 
                                            v-model="form.phone_number" 
                                            :disabled="isLocked" 
                                            class="w-full transition-colors" 
                                            :class="isLocked ? 'bg-gray-50 dark:bg-zinc-800/50 cursor-not-allowed opacity-80' : ''"
                                            placeholder="08..." 
                                        />
                                        <Message v-if="form.errors.phone_number" severity="error" size="small" variant="simple" class="mt-1">{{ form.errors.phone_number }}</Message>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center gap-1.5">
                                            <Mail class="w-3.5 h-3.5 text-gray-400" />
                                            Email Terdaftar
                                        </label>
                                        <InputText :value="clientUser?.email" disabled class="w-full bg-gray-50 dark:bg-zinc-800/60 cursor-not-allowed opacity-80" />
                                        <span class="text-[11px] text-gray-400 mt-1 block">Email digunakan sebagai username login utama.</span>
                                    </div>

                                    <div class="md:col-span-2" v-if="client">
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center gap-1.5">
                                            <MapPin class="w-3.5 h-3.5 text-gray-400" />
                                            Alamat Lengkap <span class="text-red-500">*</span>
                                        </label>
                                        <textarea 
                                            v-model="form.address" 
                                            :disabled="isLocked"
                                            rows="3" 
                                            class="w-full rounded-md border border-gray-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 sm:text-sm px-3.5 py-2.5 transition-colors" 
                                            :class="isLocked ? 'bg-gray-50 dark:bg-zinc-800/50 cursor-not-allowed opacity-80' : ''"
                                            placeholder="Alamat lengkap perusahaan / penerbitan invoice..."
                                        ></textarea>
                                        <Message v-if="form.errors.address" severity="error" size="small" variant="simple" class="mt-1">{{ form.errors.address }}</Message>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column (Panduan & Metadata) -->
                        <div class="lg:col-span-1 space-y-6">
                            <div class="bg-blue-50/70 dark:bg-blue-950/20 border border-blue-100 dark:border-blue-900/30 rounded-xl p-5 shadow-sm space-y-3">
                                <div class="flex items-center gap-2 text-blue-800 dark:text-blue-300 font-bold text-xs uppercase tracking-wider">
                                    <ShieldCheck class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                                    Panduan Pengisian Profil
                                </div>
                                <ul class="text-xs text-blue-900/80 dark:text-blue-300/80 space-y-2.5 leading-relaxed">
                                    <li class="flex items-start gap-2">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500 shrink-0 mt-1.5"></span>
                                        <span><strong>Alamat Penagihan & Pengiriman:</strong> Alamat yang Anda isi digunakan secara otomatis sebagai acuan pengiriman barang dan pencatatan Invoice.</span>
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500 shrink-0 mt-1.5"></span>
                                        <span><strong>Kontak PIC:</strong> Pastikan nama PIC dan nomor telepon aktif agar pengemudi & tim logistik dapat melakukan konfirmasi kedatangan.</span>
                                    </li>
                                </ul>
                            </div>

                            <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 rounded-xl p-5 shadow-sm space-y-4">
                                <div class="flex items-center gap-2 border-b border-gray-100 dark:border-zinc-800 pb-3">
                                    <BadgeCheck class="w-4.5 h-4.5 text-blue-600 dark:text-blue-400" />
                                    <h4 class="font-bold text-gray-900 dark:text-white text-xs uppercase tracking-wider">
                                        Informasi Keanggotaan
                                    </h4>
                                </div>

                                <div class="space-y-3 text-xs">
                                    <div class="flex justify-between items-center py-1 border-b border-gray-50 dark:border-zinc-800/60">
                                        <span class="text-gray-500">ID Entitas / Klien:</span>
                                        <span class="font-mono font-bold text-gray-900 dark:text-gray-100">#{{ client?.client_id || '-' }}</span>
                                    </div>
                                    <div class="flex justify-between items-center py-1 border-b border-gray-50 dark:border-zinc-800/60">
                                        <span class="text-gray-500">Status Verifikasi:</span>
                                        <span class="font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-1">
                                            <CheckCircle2 class="w-3 h-3" /> Disetujui
                                        </span>
                                    </div>
                                    <div class="flex justify-between items-center py-1">
                                        <span class="text-gray-500">Akses Portal:</span>
                                        <span class="font-semibold text-blue-600 dark:text-blue-400">Portal Klien Reseller</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- TAB 2: KEAMANAN & KATA SANDI -->
                <div v-show="activeTab === 'security'" class="space-y-6">
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        
                        <!-- Form Kata Sandi (Left 2 Column) -->
                        <div class="lg:col-span-2 space-y-6">
                            <div class="bg-white dark:bg-zinc-900 rounded-xl border border-gray-200 dark:border-zinc-800 p-6 shadow-sm">
                                <div class="flex items-center justify-between pb-3 mb-5 border-b border-gray-150 dark:border-zinc-800">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                            <KeyRound class="w-4 h-4" />
                                        </div>
                                        <div>
                                            <h3 class="font-bold text-gray-900 dark:text-white text-sm">Ubah Kata Sandi Akun</h3>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Perbarui kata sandi secara berkala untuk menjaga keamanan akun Anda.</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center gap-1.5">
                                            <Lock class="w-3.5 h-3.5 text-gray-400" />
                                            Kata Sandi Saat Ini
                                        </label>
                                        <Password 
                                            v-model="form.current_password" 
                                            :disabled="isLocked" 
                                            toggleMask 
                                            :feedback="false" 
                                            inputClass="w-full" 
                                            class="w-full" 
                                            placeholder="Masukkan kata sandi lama" 
                                        />
                                        <Message v-if="form.errors.current_password" severity="error" size="small" variant="simple" class="mt-1">{{ form.errors.current_password }}</Message>
                                    </div>
                                    
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center gap-1.5">
                                            <KeyRound class="w-3.5 h-3.5 text-gray-400" />
                                            Kata Sandi Baru
                                        </label>
                                        <Password 
                                            v-model="form.password" 
                                            :disabled="isLocked" 
                                            toggleMask 
                                            :feedback="true" 
                                            inputClass="w-full" 
                                            class="w-full" 
                                            placeholder="Minimal 8 karakter" 
                                        />
                                        <Message v-if="form.errors.password" severity="error" size="small" variant="simple" class="mt-1">{{ form.errors.password }}</Message>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center gap-1.5">
                                            <ShieldCheck class="w-3.5 h-3.5 text-gray-400" />
                                            Konfirmasi Kata Sandi Baru
                                        </label>
                                        <Password 
                                            v-model="form.password_confirmation" 
                                            :disabled="isLocked" 
                                            toggleMask 
                                            :feedback="false" 
                                            inputClass="w-full" 
                                            class="w-full" 
                                            placeholder="Ulangi kata sandi baru" 
                                        />
                                        <Message v-if="form.errors.password_confirmation" severity="error" size="small" variant="simple" class="mt-1">{{ form.errors.password_confirmation }}</Message>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Info Keamanan Password (Right 1 Column) -->
                        <div class="lg:col-span-1 space-y-6">
                            <div class="bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-100 dark:border-emerald-900/30 rounded-xl p-5 shadow-sm space-y-3">
                                <div class="flex items-center gap-2 text-emerald-800 dark:text-emerald-300 font-bold text-xs uppercase tracking-wider">
                                    <ShieldAlert class="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
                                    Standar Keamanan Kata Sandi
                                </div>
                                <ul class="text-xs text-emerald-900/80 dark:text-emerald-300/80 space-y-2.5 leading-relaxed">
                                    <li class="flex items-start gap-2">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0 mt-1.5"></span>
                                        <span>Gunakan kombinasi minimal 8 karakter dengan campuran huruf kapital, angka, dan simbol.</span>
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0 mt-1.5"></span>
                                        <span>Jangan bagikan kata sandi akun Anda kepada pihak manapun.</span>
                                    </li>
                                </ul>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Sticky Bottom Action Bar -->
                <FloatingFormActions 
                    v-if="!isLocked"
                    :isProcessing="form.processing"
                    saveLabel="Simpan Perubahan Profil"
                    cancelLabel="Batal & Kunci"
                    cancelType="button"
                    @cancel="isLocked = true"
                />
            </form>
        </div>
    </AuthenticatedLayout>
</template>
