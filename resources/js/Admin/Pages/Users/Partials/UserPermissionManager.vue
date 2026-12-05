<script setup>
import { ref, computed, watch } from 'vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import { 
    KeyRound, 
    Search, 
    X,
    CheckSquare, 
    Square, 
    Eye, 
    Settings, 
    Database, 
    Users, 
    ShoppingCart, 
    Truck, 
    Package, 
    Landmark, 
    Briefcase, 
    Hammer, 
    BarChart3,
    Sparkles,
    Check,
    ChevronLeft,
    ChevronRight,
    RotateCcw,
    ShieldCheck,
    Lock,
    Info,
    Filter
} from 'lucide-vue-next';

const props = defineProps({
    modelValue: {
        type: Array,
        default: () => []
    },
    permissionDomains: {
        type: Array,
        default: () => []
    },
    rolePermissionsMap: {
        type: Object,
        default: () => ({})
    },
    selectedRole: {
        type: String,
        default: null
    },
    errors: {
        type: String,
        default: null
    }
});

const emit = defineEmits(['update:modelValue']);

const searchQuery = ref('');
const activeDomainKey = ref('all');
const statusFilter = ref('all'); // 'all' | 'inherited' | 'direct' | 'available'
const chipsContainer = ref(null);
const rightPaneRef = ref(null);

// Izin yang diwarisi secara otomatis dari Role Utama yang sedang dipilih
const activeRolePermissions = computed(() => {
    if (!props.selectedRole || !props.rolePermissionsMap) return [];
    return props.rolePermissionsMap[props.selectedRole] || [];
});

const isInherited = (permName) => {
    return activeRolePermissions.value.includes(permName);
};

const isDirect = (permName) => {
    return props.modelValue.includes(permName);
};

// Map Ikon Domain
const domainIconMap = {
    Settings,
    Database,
    Users,
    ShoppingCart,
    Truck,
    Package,
    Landmark,
    Briefcase,
    Hammer,
    BarChart3
};

const getDomainIcon = (iconName) => {
    return domainIconMap[iconName] || KeyRound;
};

// Flatten semua permissions
const allPermissionsList = computed(() => {
    const list = [];
    props.permissionDomains.forEach(domain => {
        domain.modules.forEach(mod => {
            mod.permissions.forEach(p => {
                list.push({
                    ...p,
                    domain_key: domain.key,
                    domain_label: domain.label,
                    module_key: mod.key,
                    module_label: mod.label
                });
            });
        });
    });
    return list;
});

const totalPermissionsCount = computed(() => allPermissionsList.value.length);
const inheritedCount = computed(() => {
    return allPermissionsList.value.filter(p => isInherited(p.name)).length;
});
const directCount = computed(() => {
    // Direct permissions yang bukan inherited (agar tidak overlap)
    return props.modelValue.filter(name => !isInherited(name)).length;
});
const totalActiveCount = computed(() => {
    const set = new Set([...activeRolePermissions.value, ...props.modelValue]);
    return set.size;
});
const totalActivePercentage = computed(() => {
    if (totalPermissionsCount.value === 0) return 0;
    return Math.round((totalActiveCount.value / totalPermissionsCount.value) * 100);
});

// Toggle individual permission
const togglePermission = (permName) => {
    if (isInherited(permName)) return; // Bawaan role tidak bisa di-toggle manual

    let updated = [...props.modelValue];
    if (updated.includes(permName)) {
        updated = updated.filter(name => name !== permName);
    } else {
        updated.push(permName);
    }
    emit('update:modelValue', updated);
};

// Toggle all in module (hanya yang bukan inherited)
const getModuleDirectCount = (mod) => {
    const directNames = mod.permissions.filter(p => !isInherited(p.name)).map(p => p.name);
    return props.modelValue.filter(name => directNames.includes(name)).length;
};

const isModuleAllDirectSelected = (mod) => {
    const assignablePerms = mod.permissions.filter(p => !isInherited(p.name));
    if (assignablePerms.length === 0) return true; // Semuanya sudah dari role
    return assignablePerms.every(p => props.modelValue.includes(p.name));
};

const toggleModule = (mod, isChecked) => {
    const assignableNames = mod.permissions.filter(p => !isInherited(p.name)).map(p => p.name);
    let updated = [...props.modelValue];
    if (isChecked) {
        assignableNames.forEach(name => {
            if (!updated.includes(name)) updated.push(name);
        });
    } else {
        updated = updated.filter(name => !assignableNames.includes(name));
    }
    emit('update:modelValue', updated);
};

// Quick Actions
const selectAllDirect = () => {
    const allAssignable = allPermissionsList.value
        .filter(p => !isInherited(p.name))
        .map(p => p.name);
    emit('update:modelValue', [...allAssignable]);
};

const resetDirect = () => {
    emit('update:modelValue', []);
};

// Action badge color styling
const getActionBadgeClass = (action) => {
    switch (action) {
        case 'view':
            return 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800';
        case 'create':
            return 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800';
        case 'edit':
        case 'update':
            return 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800';
        case 'delete':
        case 'destroy':
        case 'cancel':
        case 'void':
            return 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800';
        case 'approve':
            return 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800';
        case 'restore':
            return 'bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-950/40 dark:text-teal-300 dark:border-teal-800';
        default:
            return 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800';
    }
};

// Horizontal scroll chip handler
const scrollChips = (direction) => {
    if (!chipsContainer.value) return;
    const scrollAmount = 240;
    chipsContainer.value.scrollBy({
        left: direction === 'left' ? -scrollAmount : scrollAmount,
        behavior: 'smooth'
    });
};

const handleChipWheel = (event) => {
    if (!chipsContainer.value) return;
    if (event.deltaY !== 0) {
        chipsContainer.value.scrollLeft += event.deltaY;
    }
};

const selectDomain = (domainKey) => {
    activeDomainKey.value = domainKey;
    if (rightPaneRef.value) {
        rightPaneRef.value.scrollTop = 0;
    }
};

// Filtered Domains & Modules
const filteredDomains = computed(() => {
    const query = searchQuery.value.toLowerCase().trim();

    return props.permissionDomains
        .map(domain => {
            const matchingModules = domain.modules
                .map(mod => {
                    const matchingPerms = mod.permissions.filter(p => {
                        // 1. Text Search Filter
                        const matchesText = !query || 
                            p.name.toLowerCase().includes(query) ||
                            p.label.toLowerCase().includes(query) ||
                            p.action.toLowerCase().includes(query) ||
                            mod.label.toLowerCase().includes(query);

                        if (!matchesText) return false;

                        // 2. Status Filter
                        if (statusFilter.value === 'inherited') {
                            return isInherited(p.name);
                        } else if (statusFilter.value === 'direct') {
                            return !isInherited(p.name) && isDirect(p.name);
                        } else if (statusFilter.value === 'available') {
                            return !isInherited(p.name) && !isDirect(p.name);
                        }
                        return true;
                    });

                    if (matchingPerms.length > 0) {
                        return { ...mod, permissions: matchingPerms };
                    }
                    return null;
                })
                .filter(Boolean);

            return {
                ...domain,
                modules: matchingModules
            };
        })
        .filter(domain => domain.modules.length > 0);
});

// Domain object aktif (jika bukan 'all')
const currentActiveDomain = computed(() => {
    if (activeDomainKey.value === 'all') return null;
    return filteredDomains.value.find(d => d.key === activeDomainKey.value) || null;
});

watch(searchQuery, (newVal) => {
    if (newVal.trim() && activeDomainKey.value !== 'all') {
        activeDomainKey.value = 'all';
    }
});
</script>

<template>
    <div class="space-y-4">
        
        <!-- CALLOUT PENJELASAN ARSITEKTUR HAK AKSES -->
        <div class="p-3.5 bg-sky-50/80 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-800/60 rounded-md flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-xs">
            <div class="flex items-start gap-2.5">
                <ShieldCheck :size="20" class="text-sky-600 dark:text-sky-400 shrink-0 mt-0.5" />
                <div class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed">
                    <span>Role Utama Staf: </span>
                    <strong class="font-bold text-sky-700 dark:text-sky-300 uppercase tracking-wider bg-sky-100/70 dark:bg-sky-900/50 px-2 py-0.5 rounded-md border border-sky-200 dark:border-sky-800 font-mono text-[11px]">
                        {{ selectedRole || 'Belum Dipilih' }}
                    </strong>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        Seluruh wewenang yang diwarisi dari role ini ditandai dengan badge hijau <span class="font-semibold text-emerald-600 dark:text-emerald-400">Bawaan Role</span> dan otomatis aktif. Centang izin di bawah untuk menambahkan <span class="font-semibold text-sky-600 dark:text-sky-400">Hak Khusus Tambahan</span> tanpa mengubah wewenang role global.
                    </p>
                </div>
            </div>
            <div class="shrink-0 flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-md text-[11px] font-bold text-slate-700 dark:text-slate-200 shadow-2xs">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    {{ inheritedCount }} Bawaan Role
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-md text-[11px] font-bold text-sky-600 dark:text-sky-400 shadow-2xs">
                    <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                    {{ directCount }} Hak Khusus
                </span>
            </div>
        </div>

        <!-- TOP CONTROL BAR: Search, Filter Status, Quick Actions & Live Stats -->
        <div class="bg-white dark:bg-slate-900 rounded-md border border-slate-200 dark:border-slate-800 p-4 shadow-xs space-y-3">
            
            <!-- Row 1: Search Box & Global Summary -->
            <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
                <!-- Search Box -->
                <div class="relative flex-1 max-w-xl">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                    <input
                        type="text"
                        v-model="searchQuery"
                        placeholder="Cari hak akses, nama modul, atau kata kunci (mis: invoice, edit, payroll)..."
                        class="w-full pl-9 pr-8 py-2 text-xs rounded-md border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/50 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-sky-500 focus:border-sky-500 transition-colors"
                    />
                    <button
                        v-if="searchQuery"
                        type="button"
                        @click="searchQuery = ''"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 p-0.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                        title="Hapus pencarian"
                    >
                        <X :size="14" />
                    </button>
                </div>

                <!-- Stats Counter & Progress Bar -->
                <div class="flex items-center gap-3 shrink-0 self-end lg:self-center">
                    <div class="text-right">
                        <div class="text-[11px] font-bold text-slate-700 dark:text-slate-300">
                            Total Wewenang Aktif: <span class="text-sky-600 dark:text-sky-400 font-mono text-xs">{{ totalActiveCount }}</span> / {{ totalPermissionsCount }}
                        </div>
                        <div class="text-[10px] text-slate-500 font-medium">
                            ({{ totalActivePercentage }}% cakupan akses sistem)
                        </div>
                    </div>
                    <div class="w-20 bg-slate-100 dark:bg-slate-800 rounded-full h-2 overflow-hidden shrink-0">
                        <div 
                            class="bg-sky-600 dark:bg-sky-500 h-2 rounded-full transition-all duration-300"
                            :style="{ width: `${totalActivePercentage}%` }"
                        ></div>
                    </div>
                </div>
            </div>

            <!-- Row 2: Status Filter Tabs & Quick Action Buttons -->
            <div class="flex flex-wrap items-center justify-between gap-2 pt-2.5 border-t border-slate-150 dark:border-slate-800">
                
                <!-- Status Filter Pills -->
                <div class="flex items-center gap-1 bg-slate-100 dark:bg-slate-800/60 p-0.5 rounded-md border border-slate-200 dark:border-slate-700 text-xs">
                    <button
                        type="button"
                        @click="statusFilter = 'all'"
                        class="px-2.5 py-1 font-semibold rounded-md transition-all text-xs"
                        :class="statusFilter === 'all' ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 shadow-2xs' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-200'"
                    >
                        Semua ({{ totalPermissionsCount }})
                    </button>
                    <button
                        type="button"
                        @click="statusFilter = 'inherited'"
                        class="px-2.5 py-1 font-semibold rounded-md transition-all text-xs flex items-center gap-1"
                        :class="statusFilter === 'inherited' ? 'bg-white dark:bg-slate-700 text-emerald-700 dark:text-emerald-300 shadow-2xs' : 'text-slate-600 hover:text-emerald-700 dark:text-slate-400'"
                    >
                        <ShieldCheck :size="12" class="text-emerald-500" /> Bawaan Role ({{ inheritedCount }})
                    </button>
                    <button
                        type="button"
                        @click="statusFilter = 'direct'"
                        class="px-2.5 py-1 font-semibold rounded-md transition-all text-xs flex items-center gap-1"
                        :class="statusFilter === 'direct' ? 'bg-white dark:bg-slate-700 text-sky-700 dark:text-sky-300 shadow-2xs' : 'text-slate-600 hover:text-sky-700 dark:text-slate-400'"
                    >
                        <KeyRound :size="12" class="text-sky-500" /> Hak Khusus ({{ directCount }})
                    </button>
                    <button
                        type="button"
                        @click="statusFilter = 'available'"
                        class="px-2.5 py-1 font-semibold rounded-md transition-all text-xs"
                        :class="statusFilter === 'available' ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 shadow-2xs' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400'"
                    >
                        Belum Diizinkan
                    </button>
                </div>

                <!-- Quick Action Buttons -->
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="selectAllDirect"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold rounded-md border border-slate-200 dark:border-slate-700 bg-slate-50 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-300 dark:bg-slate-800 dark:hover:bg-sky-950/40 dark:hover:text-sky-300 text-slate-700 dark:text-slate-200 transition-colors"
                        title="Beri seluruh izin yang belum dimiliki role sebagai hak khusus"
                    >
                        <CheckSquare :size="13" class="text-sky-600" />
                        <span>Pilih Semua Hak Tambahan</span>
                    </button>
                    <button
                        type="button"
                        @click="resetDirect"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold rounded-md border border-slate-200 dark:border-slate-700 bg-slate-50 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-300 dark:bg-slate-800 dark:hover:bg-rose-950/40 dark:hover:text-rose-300 text-slate-700 dark:text-slate-200 transition-colors"
                        title="Hapus seluruh hak khusus tambahan (kembali murni ke bawaan role)"
                    >
                        <RotateCcw :size="13" class="text-slate-500" />
                        <span>Reset Hak Tambahan</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- HORIZONTAL DOMAIN CHIPS BAR (Identik dengan Roles) -->
        <div class="relative bg-white dark:bg-slate-900 rounded-md border border-slate-200 dark:border-slate-800 p-2 shadow-xs">
            <button
                type="button"
                @click="scrollChips('left')"
                class="absolute left-1 top-1/2 -translate-y-1/2 z-10 w-7 h-7 flex items-center justify-center rounded-md bg-white/90 dark:bg-slate-800/90 text-slate-600 dark:text-slate-300 shadow-md border border-slate-200 dark:border-slate-700 hover:bg-slate-100 transition-colors"
                title="Gulir kiri"
            >
                <ChevronLeft :size="16" />
            </button>

            <div
                ref="chipsContainer"
                @wheel.prevent="handleChipWheel"
                class="flex items-center gap-1.5 overflow-x-auto scrollbar-none px-7 py-1 select-none scroll-smooth"
            >
                <!-- Chip: Semua Domain -->
                <button
                    type="button"
                    @click="selectDomain('all')"
                    class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold transition-all border"
                    :class="activeDomainKey === 'all'
                        ? 'bg-sky-600 text-white border-sky-600 shadow-xs'
                        : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700 dark:hover:bg-slate-700'"
                >
                    <Sparkles :size="14" />
                    <span>Semua Domain</span>
                </button>

                <!-- Chips: 10 Kategori Domain ERP -->
                <button
                    v-for="domain in permissionDomains"
                    :key="domain.key"
                    type="button"
                    @click="selectDomain(domain.key)"
                    class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold transition-all border"
                    :class="activeDomainKey === domain.key
                        ? 'bg-sky-600 text-white border-sky-600 shadow-xs'
                        : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700 dark:hover:bg-slate-700'"
                >
                    <component :is="getDomainIcon(domain.icon)" :size="14" />
                    <span>{{ domain.label }}</span>
                </button>
            </div>

            <button
                type="button"
                @click="scrollChips('right')"
                class="absolute right-1 top-1/2 -translate-y-1/2 z-10 w-7 h-7 flex items-center justify-center rounded-md bg-white/90 dark:bg-slate-800/90 text-slate-600 dark:text-slate-300 shadow-md border border-slate-200 dark:border-slate-700 hover:bg-slate-100 transition-colors"
                title="Gulir kanan"
            >
                <ChevronRight :size="16" />
            </button>
        </div>

        <!-- MAIN PERMISSIONS CONTAINER -->
        <div 
            ref="rightPaneRef" 
            class="bg-white dark:bg-slate-900 rounded-md border border-slate-200 dark:border-slate-800 p-5 shadow-xs max-h-[70vh] overflow-y-auto space-y-6"
        >
            <!-- Tampilan Kosong Jika Tidak Ada Yang Cocok -->
            <div v-if="filteredDomains.length === 0" class="py-12 flex flex-col items-center justify-center text-center">
                <Search :size="36" class="text-slate-300 dark:text-slate-600 mb-2" />
                <h4 class="text-sm font-bold text-slate-700 dark:text-slate-300">Tidak ada hak akses yang cocok</h4>
                <p class="text-xs text-slate-400 mt-1 max-w-sm">
                    Silakan ubah filter status atau kata kunci pencarian Anda.
                </p>
            </div>

            <!-- Loop Kategori Domain yang Aktif / Sesuai Filter -->
            <div 
                v-for="domain in (activeDomainKey === 'all' ? filteredDomains : [currentActiveDomain].filter(Boolean))" 
                :key="domain.key" 
                class="space-y-4"
            >
                <!-- Header Domain -->
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-2.5">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-md bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 flex items-center justify-center border border-sky-100 dark:border-sky-900">
                            <component :is="getDomainIcon(domain.icon)" :size="16" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                                {{ domain.label }}
                            </h3>
                            <span class="text-[11px] text-slate-500">
                                {{ domain.modules.length }} modul terdaftar
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Modul-Modul di Dalam Domain -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div
                        v-for="mod in domain.modules"
                        :key="mod.key"
                        class="bg-slate-50/70 dark:bg-slate-800/40 rounded-md border border-slate-200 dark:border-slate-800 p-3.5 space-y-3 hover:border-slate-300 dark:hover:border-slate-700 transition-colors"
                    >
                        <!-- Header Modul -->
                        <div class="flex items-center justify-between border-b border-slate-200/80 dark:border-slate-700/80 pb-2 gap-2">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-200">
                                    {{ mod.label }}
                                </span>
                            </div>
                            
                            <!-- Checkbox Pilih Semua di Modul Ini (Hanya untuk yang bukan inherited) -->
                            <div class="shrink-0" v-if="mod.permissions.some(p => !isInherited(p.name))">
                                <CheckboxInput
                                    label="Pilih Semua Modul"
                                    :modelValue="isModuleAllDirectSelected(mod)"
                                    @update:modelValue="(val) => toggleModule(mod, val)"
                                />
                            </div>
                        </div>

                        <!-- Daftar Permissions Modul -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                            <div
                                v-for="perm in mod.permissions"
                                :key="perm.id"
                                class="flex items-center justify-between p-2 rounded-md border transition-all text-left group"
                                :class="[
                                    isInherited(perm.name)
                                        ? 'bg-emerald-50/50 dark:bg-emerald-950/20 border-emerald-200 dark:border-emerald-800/60'
                                        : isDirect(perm.name)
                                            ? 'bg-sky-50/60 dark:bg-sky-950/30 border-sky-200 dark:border-sky-800 cursor-pointer'
                                            : 'bg-white dark:bg-slate-800/80 border-slate-200 dark:border-slate-700/70 hover:border-sky-300 cursor-pointer'
                                ]"
                                @click="togglePermission(perm.name)"
                            >
                                <div class="flex items-center gap-2 min-w-0 pr-1">
                                    <!-- Indikator Checkbox / Lock Icon -->
                                    <div class="shrink-0">
                                        <div v-if="isInherited(perm.name)" class="w-4 h-4 rounded bg-emerald-500 text-white flex items-center justify-center shadow-2xs" title="Bawaan Role">
                                            <Check :size="12" stroke-width="3" />
                                        </div>
                                        <div v-else-if="isDirect(perm.name)" class="w-4 h-4 rounded bg-sky-600 text-white flex items-center justify-center shadow-2xs">
                                            <Check :size="12" stroke-width="3" />
                                        </div>
                                        <div v-else class="w-4 h-4 rounded border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 group-hover:border-sky-400 transition-colors"></div>
                                    </div>

                                    <div class="flex flex-col min-w-0">
                                        <span class="text-xs font-semibold text-slate-800 dark:text-slate-200 truncate">
                                            {{ perm.label }}
                                        </span>
                                        <span class="text-[10px] font-mono text-slate-400 dark:text-slate-500 truncate">
                                            {{ perm.name }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Badge Status: Bawaan Role vs Hak Khusus vs Tipe Aksi -->
                                <div class="shrink-0 flex items-center gap-1">
                                    <span 
                                        v-if="isInherited(perm.name)"
                                        class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-300 dark:bg-emerald-950 dark:text-emerald-300 dark:border-emerald-800"
                                        title="Izin ini otomatis aktif dari Role Utama"
                                    >
                                        <ShieldCheck :size="10" /> Bawaan Role
                                    </span>
                                    <span 
                                        v-else-if="isDirect(perm.name)"
                                        class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-sky-100 text-sky-800 border border-sky-300 dark:bg-sky-950 dark:text-sky-300 dark:border-sky-800"
                                        title="Hak akses khusus eksklusif staf ini"
                                    >
                                        <KeyRound :size="10" /> Hak Khusus
                                    </span>
                                    <span 
                                        v-else
                                        class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider border"
                                        :class="getActionBadgeClass(perm.action)"
                                    >
                                        {{ perm.action }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</template>
