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
    RotateCcw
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
    errors: {
        type: String,
        default: null
    }
});

const emit = defineEmits(['update:modelValue']);

const searchQuery = ref('');
const activeDomainKey = ref('all');
const chipsContainer = ref(null);
const rightPaneRef = ref(null);

// MAP IKON DOMAIN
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

// DAFTAR SEMUA PERMISSION TERFLATTEN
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

const allPermissionNames = computed(() => allPermissionsList.value.map(p => p.name));
const totalPermissionsCount = computed(() => allPermissionNames.value.length);
const selectedCount = computed(() => props.modelValue.length);
const selectedPercentage = computed(() => {
    if (totalPermissionsCount.value === 0) return 0;
    return Math.round((selectedCount.value / totalPermissionsCount.value) * 100);
});

// AKSI CEPAT GLOBAL
const selectAll = () => {
    emit('update:modelValue', [...allPermissionNames.value]);
};

const deselectAll = () => {
    emit('update:modelValue', []);
};

const selectViewOnly = () => {
    const viewPermissions = allPermissionsList.value
        .filter(p => p.action === 'view' || p.name.startsWith('view-') || p.name.startsWith('show-') || p.name.startsWith('access-'))
        .map(p => p.name);
    
    // Gabungkan dengan yang sudah dipilih (hanya menambahkan izin view)
    const set = new Set([...props.modelValue, ...viewPermissions]);
    emit('update:modelValue', Array.from(set));
};

// SELEKSI MODUL
const getModuleSelectedCount = (mod) => {
    const names = mod.permissions.map(p => p.name);
    return props.modelValue.filter(name => names.includes(name)).length;
};

const isModuleAllSelected = (mod) => {
    const count = getModuleSelectedCount(mod);
    return count > 0 && count === mod.permissions.length;
};

const toggleModule = (mod, isChecked) => {
    const names = mod.permissions.map(p => p.name);
    let updated = [...props.modelValue];
    if (isChecked) {
        names.forEach(name => {
            if (!updated.includes(name)) updated.push(name);
        });
    } else {
        updated = updated.filter(name => !names.includes(name));
    }
    emit('update:modelValue', updated);
};

// SELEKSI DOMAIN
const getDomainSelectedCount = (domain) => {
    let count = 0;
    domain.modules.forEach(mod => {
        count += getModuleSelectedCount(mod);
    });
    return count;
};

const isDomainAllSelected = (domain) => {
    return getDomainSelectedCount(domain) === domain.total_permissions && domain.total_permissions > 0;
};

const toggleDomain = (domain, isChecked) => {
    const domainPermNames = [];
    domain.modules.forEach(mod => {
        mod.permissions.forEach(p => domainPermNames.push(p.name));
    });

    let updated = [...props.modelValue];
    if (isChecked) {
        domainPermNames.forEach(name => {
            if (!updated.includes(name)) updated.push(name);
        });
    } else {
        updated = updated.filter(name => !domainPermNames.includes(name));
    }
    emit('update:modelValue', updated);
};

// CHECKBOX PERMISSION TUNGGAL
const isPermissionChecked = (permName) => {
    return props.modelValue.includes(permName);
};

const togglePermission = (permName, isChecked) => {
    let updated = [...props.modelValue];
    if (isChecked) {
        if (!updated.includes(permName)) updated.push(permName);
    } else {
        updated = updated.filter(name => name !== permName);
    }
    emit('update:modelValue', updated);
};

// FILTER DOMAIN & MODUL SESUAI PENCARIAN
const filteredDomains = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.permissionDomains
        .filter(domain => {
            if (activeDomainKey.value !== 'all' && domain.key !== activeDomainKey.value) {
                return false;
            }
            return true;
        })
        .map(domain => {
            const matchingModules = domain.modules
                .map(mod => {
                    if (!query) return mod;

                    const modMatch = mod.label.toLowerCase().includes(query) || mod.key.toLowerCase().includes(query);
                    const matchingPerms = mod.permissions.filter(p => {
                        return p.name.toLowerCase().includes(query) ||
                               p.label.toLowerCase().includes(query) ||
                               p.action.toLowerCase().includes(query);
                    });

                    if (modMatch) {
                        return mod;
                    }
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

// AKTIF DOMAIN OBJECT (Saat mode 1 domain aktif)
const currentActiveDomain = computed(() => {
    if (activeDomainKey.value === 'all') return null;
    return props.permissionDomains.find(d => d.key === activeDomainKey.value) || null;
});

// ACTION BADGE COLOR CUES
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
            return 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/40 dark:text-red-300 dark:border-red-800';
        case 'approve':
            return 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800';
        case 'restore':
            return 'bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-950/40 dark:text-teal-300 dark:border-teal-800';
        default:
            return 'bg-skybrand-50 text-skybrand-700 border-skybrand-200 dark:bg-skybrand-950/40 dark:text-skybrand-300 dark:border-skybrand-800';
    }
};

// SCROLL CHIP CONTAINER MENGGUNAKAN CHEVRON & MOUSE WHEEL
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
    // Terjemahkan wheel vertical mouse ke scroll horizontal
    if (event.deltaY !== 0) {
        chipsContainer.value.scrollLeft += event.deltaY;
    }
};

// GANTI DOMAIN AKTIF DAN RESET SCROLL PANE KANAN
const selectDomain = (domainKey) => {
    activeDomainKey.value = domainKey;
    if (rightPaneRef.value) {
        rightPaneRef.value.scrollTop = 0;
    }
};

// JIKA PENCARIAN DIISI, BERALIH KE 'all' AGAR PENCARIAN MENCAKUP SEMUA KATEGORI
watch(searchQuery, (newVal) => {
    if (newVal.trim() && activeDomainKey.value !== 'all') {
        activeDomainKey.value = 'all';
    }
});
</script>

<template>
    <div class="space-y-4">
        
        <!-- TOP CONTROL BAR: Search, Quick Actions & Live Stats -->
        <div class="bg-white dark:bg-gray-900 rounded-md border border-gray-150 dark:border-gray-800 p-4 shadow-sm space-y-3">
            
            <!-- Row 1: Search Box & Global Summary -->
            <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
                <!-- Search Box -->
                <div class="relative flex-1 max-w-xl">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                    <input
                        type="text"
                        v-model="searchQuery"
                        placeholder="Cari hak akses, label, nama modul, atau kata kunci (mis: invoice, edit, payroll)..."
                        class="w-full pl-9 pr-8 py-2 text-xs rounded-md border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/50 text-gray-800 dark:text-gray-100 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-skybrand-500 focus:border-skybrand-500 transition-colors"
                    />
                    <button
                        v-if="searchQuery"
                        type="button"
                        @click="searchQuery = ''"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 p-0.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
                        title="Hapus pencarian"
                    >
                        <X :size="14" />
                    </button>
                </div>

                <!-- Stats Counter & Progress Bar -->
                <div class="flex items-center gap-3 shrink-0 self-end lg:self-center">
                    <div class="text-right">
                        <div class="text-[11px] font-bold text-gray-700 dark:text-gray-300">
                            Terpilih: <span class="text-skybrand-600 dark:text-skybrand-400">{{ selectedCount }}</span> / {{ totalPermissionsCount }}
                        </div>
                        <div class="text-[10px] text-gray-500 font-medium">
                            ({{ selectedPercentage }}% dari total sistem)
                        </div>
                    </div>
                    <div class="w-20 bg-gray-150 dark:bg-gray-800 rounded-full h-2 overflow-hidden shrink-0">
                        <div 
                            class="bg-skybrand-600 dark:bg-skybrand-500 h-2 rounded-full transition-all duration-300"
                            :style="{ width: `${selectedPercentage}%` }"
                        ></div>
                    </div>
                </div>
            </div>

            <!-- Row 2: Quick Action Buttons -->
            <div class="flex flex-wrap items-center justify-between gap-2 pt-2.5 border-t border-gray-150 dark:border-gray-800">
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="selectAll"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold rounded-md border border-gray-200 dark:border-gray-700 bg-gray-50 hover:bg-skybrand-50 hover:text-skybrand-700 hover:border-skybrand-300 dark:bg-gray-800 dark:hover:bg-skybrand-950/40 dark:hover:text-skybrand-300 text-gray-700 dark:text-gray-200 transition-colors"
                    >
                        <CheckSquare :size="13" class="text-skybrand-600" />
                        <span>Pilih Semua ({{ totalPermissionsCount }})</span>
                    </button>
                    <button
                        type="button"
                        @click="deselectAll"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold rounded-md border border-gray-200 dark:border-gray-700 bg-gray-50 hover:bg-red-50 hover:text-red-700 hover:border-red-300 dark:bg-gray-800 dark:hover:bg-red-950/40 dark:hover:text-red-300 text-gray-700 dark:text-gray-200 transition-colors"
                    >
                        <Square :size="13" class="text-red-500" />
                        <span>Hapus Semua Pilihan</span>
                    </button>
                    <button
                        type="button"
                        @click="selectViewOnly"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold rounded-md border border-gray-200 dark:border-gray-700 bg-gray-50 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 dark:bg-gray-800 dark:hover:bg-emerald-950/40 dark:hover:text-emerald-300 text-gray-700 dark:text-gray-200 transition-colors"
                    >
                        <Eye :size="13" class="text-emerald-600" />
                        <span>Pilih Hanya Lihat (View Only)</span>
                    </button>
                </div>

                <div class="text-[11px] text-gray-500 font-medium">
                    Menampilkan: <span class="font-bold text-gray-800 dark:text-gray-200">{{ filteredDomains.reduce((acc, d) => acc + d.modules.length, 0) }} modul</span>
                </div>
            </div>

            <!-- Row 3: Horizontal Domain Quick Navigator (with scroll buttons & mouse wheel support) -->
            <div class="relative flex items-center pt-2 border-t border-gray-150 dark:border-gray-800">
                <!-- Left Scroll Arrow -->
                <button
                    type="button"
                    @click="scrollChips('left')"
                    class="hidden sm:flex items-center justify-center w-6 h-6 rounded border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 shadow-sm shrink-0 mr-1 z-10 transition-colors"
                    title="Geser ke kiri"
                >
                    <ChevronLeft :size="14" />
                </button>

                <!-- Scrollable Chip Strip -->
                <div 
                    ref="chipsContainer"
                    @wheel.prevent="handleChipWheel"
                    class="flex items-center gap-1.5 overflow-x-auto py-1 scroll-smooth no-scrollbar flex-1"
                >
                    <button
                        type="button"
                        @click="selectDomain('all')"
                        class="px-2.5 py-1 rounded-md text-xs font-semibold shrink-0 transition-colors border flex items-center gap-1.5 select-none"
                        :class="activeDomainKey === 'all' 
                            ? 'bg-skybrand-600 text-white border-skybrand-600 shadow-sm' 
                            : 'bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-750'"
                    >
                        <Sparkles :size="12" />
                        <span>Semua Kategori</span>
                        <span 
                            class="px-1.5 py-0.2 rounded text-[10px] font-bold"
                            :class="activeDomainKey === 'all' ? 'bg-white/20 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300'"
                        >
                            {{ totalPermissionsCount }}
                        </span>
                    </button>

                    <button
                        v-for="domain in permissionDomains"
                        :key="domain.key"
                        type="button"
                        @click="selectDomain(domain.key)"
                        class="px-2.5 py-1 rounded-md text-xs font-medium shrink-0 transition-colors border flex items-center gap-1.5 select-none"
                        :class="activeDomainKey === domain.key 
                            ? 'bg-skybrand-600 text-white border-skybrand-600 shadow-sm' 
                            : 'bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-750'"
                    >
                        <component :is="getDomainIcon(domain.icon)" :size="12" />
                        <span>{{ domain.label }}</span>
                        <span 
                            class="px-1.5 py-0.2 rounded text-[10px] font-bold"
                            :class="activeDomainKey === domain.key 
                                ? 'bg-white/20 text-white' 
                                : (getDomainSelectedCount(domain) > 0 ? 'bg-skybrand-50 text-skybrand-700 dark:bg-skybrand-950/60 dark:text-skybrand-300' : 'bg-gray-200 dark:bg-gray-700 text-gray-500')"
                        >
                            {{ getDomainSelectedCount(domain) }}/{{ domain.total_permissions }}
                        </span>
                    </button>
                </div>

                <!-- Right Scroll Arrow -->
                <button
                    type="button"
                    @click="scrollChips('right')"
                    class="hidden sm:flex items-center justify-center w-6 h-6 rounded border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 shadow-sm shrink-0 ml-1 z-10 transition-colors"
                    title="Geser ke kanan"
                >
                    <ChevronRight :size="14" />
                </button>
            </div>
        </div>

        <!-- Validation Error Message -->
        <div v-if="errors" class="p-3 text-xs font-medium text-red-600 bg-red-50 dark:bg-red-950/30 rounded-md border border-red-200 dark:border-red-900/40 flex items-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full bg-red-500 shrink-0"></span>
            <span>{{ errors }}</span>
        </div>

        <!-- MAIN DEDICATED WORKSPACE CONTAINER (Independent Panes with Zero Scroll Conflicts) -->
        <div class="bg-white dark:bg-gray-900 rounded-md border border-gray-150 dark:border-gray-800 shadow-sm overflow-hidden flex flex-col lg:flex-row h-[620px] xl:h-[680px]">
            
            <!-- LEFT PANE: Kategori Domain Bisnis Sidebar (Independent Vertical Scroll) -->
            <div class="w-full lg:w-72 shrink-0 border-b lg:border-b-0 lg:border-r border-gray-150 dark:border-gray-800 flex flex-col bg-gray-50/50 dark:bg-gray-900/40">
                
                <!-- Left Pane Header -->
                <div class="p-3 border-b border-gray-150 dark:border-gray-800 flex items-center justify-between bg-gray-100/60 dark:bg-gray-800/40">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                        Kategori Domain
                    </span>
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300">
                        {{ permissionDomains.length }} Kategori
                    </span>
                </div>

                <!-- Independent Category List Scroll Container -->
                <div class="flex-1 overflow-y-auto p-2 space-y-1">
                    <!-- Semua Kategori Option -->
                    <button
                        type="button"
                        @click="selectDomain('all')"
                        class="w-full flex items-center justify-between px-3 py-2 text-xs font-medium rounded-md transition-colors text-left"
                        :class="activeDomainKey === 'all' 
                            ? 'bg-skybrand-600 text-white font-semibold shadow-sm' 
                            : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800'"
                    >
                        <span class="flex items-center gap-2">
                            <Sparkles :size="14" class="shrink-0" />
                            <span>Semua Kategori</span>
                        </span>
                        <span 
                            class="px-1.5 py-0.2 rounded text-[10px] font-bold"
                            :class="activeDomainKey === 'all' ? 'bg-white/20 text-white' : 'bg-gray-200 dark:bg-gray-800 text-gray-500'"
                        >
                            {{ totalPermissionsCount }}
                        </span>
                    </button>

                    <!-- Individual Domain Items -->
                    <button
                        v-for="domain in permissionDomains"
                        :key="domain.key"
                        type="button"
                        @click="selectDomain(domain.key)"
                        class="w-full flex items-center justify-between px-3 py-2 text-xs font-medium rounded-md transition-colors text-left group"
                        :class="activeDomainKey === domain.key 
                            ? 'bg-skybrand-600 text-white font-semibold shadow-sm' 
                            : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800'"
                    >
                        <span class="flex items-center gap-2 truncate">
                            <component :is="getDomainIcon(domain.icon)" :size="14" class="shrink-0" />
                            <span class="truncate">{{ domain.label }}</span>
                        </span>
                        
                        <div class="flex items-center gap-1 shrink-0 ml-1.5">
                            <span 
                                v-if="isDomainAllSelected(domain)"
                                class="w-4 h-4 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[9px]"
                                title="Semua hak akses di domain ini telah dipilih"
                            >
                                <Check :size="10" stroke-width="3" />
                            </span>
                            <span 
                                class="px-1.5 py-0.2 rounded text-[10px] font-bold"
                                :class="activeDomainKey === domain.key 
                                    ? 'bg-white/20 text-white' 
                                    : (getDomainSelectedCount(domain) > 0 
                                        ? 'bg-skybrand-50 text-skybrand-700 dark:bg-skybrand-950/60 dark:text-skybrand-300 font-bold' 
                                        : 'bg-gray-150 dark:bg-gray-800 text-gray-500')"
                            >
                                {{ getDomainSelectedCount(domain) }}/{{ domain.total_permissions }}
                            </span>
                        </div>
                    </button>
                </div>

                <!-- Left Pane Footer Quick Info -->
                <div class="p-2.5 border-t border-gray-150 dark:border-gray-800 bg-gray-100/40 dark:bg-gray-800/20 text-[11px] text-gray-500 dark:text-gray-400">
                    <p class="leading-relaxed">
                        Klik kategori di atas untuk memfokuskan modul tanpa harus men-scroll panjang.
                    </p>
                </div>
            </div>

            <!-- RIGHT PANE: Modules & Permissions Matrix (Independent Vertical Scroll) -->
            <div class="flex-1 flex flex-col min-w-0 bg-white dark:bg-gray-900">
                
                <!-- Right Pane Header (Context Header) -->
                <div class="p-3 border-b border-gray-150 dark:border-gray-800 flex items-center justify-between bg-gray-50/70 dark:bg-gray-800/40 shrink-0">
                    <div class="flex items-center gap-2 truncate">
                        <div v-if="currentActiveDomain" class="w-6 h-6 rounded bg-skybrand-50 text-skybrand-600 dark:bg-skybrand-950/40 dark:text-skybrand-400 flex items-center justify-center border border-skybrand-100 dark:border-skybrand-800 shrink-0">
                            <component :is="getDomainIcon(currentActiveDomain.icon)" :size="13" />
                        </div>
                        <Sparkles v-else :size="16" class="text-skybrand-600 shrink-0" />
                        
                        <h3 class="text-xs font-bold text-gray-800 dark:text-gray-100 truncate">
                            {{ currentActiveDomain ? currentActiveDomain.label : 'Semua Kategori Modul' }}
                        </h3>
                        <span class="text-[11px] text-gray-400 font-normal shrink-0">
                            ({{ filteredDomains.reduce((acc, d) => acc + d.modules.length, 0) }} modul)
                        </span>
                    </div>

                    <!-- Action Toggle for Active Domain -->
                    <div v-if="currentActiveDomain" class="shrink-0">
                        <button
                            type="button"
                            @click="toggleDomain(currentActiveDomain, !isDomainAllSelected(currentActiveDomain))"
                            class="px-2 py-1 text-xs font-semibold rounded border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:bg-skybrand-50 hover:text-skybrand-700 dark:hover:bg-skybrand-950/40 dark:hover:text-skybrand-300 text-gray-700 dark:text-gray-300 transition-colors"
                        >
                            {{ isDomainAllSelected(currentActiveDomain) ? 'Batal Semua Domain Ini' : 'Pilih Semua Domain Ini' }}
                        </button>
                    </div>
                </div>

                <!-- Independent Right Pane Scroll Area -->
                <div ref="rightPaneRef" class="flex-1 overflow-y-auto p-4 space-y-6">
                    
                    <!-- Empty State When Search Produces No Matches -->
                    <div v-if="filteredDomains.length === 0" class="py-16 text-center">
                        <KeyRound :size="40" class="mx-auto text-gray-300 dark:text-gray-600 mb-3" />
                        <h4 class="text-sm font-bold text-gray-700 dark:text-gray-200">Tidak Ada Hak Akses yang Cocok</h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 max-w-sm mx-auto">
                            Tidak ditemukan modul atau hak akses dengan kata kunci "{{ searchQuery }}".
                        </p>
                        <button 
                            type="button" 
                            @click="searchQuery = ''; activeDomainKey = 'all'" 
                            class="mt-4 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold bg-skybrand-50 text-skybrand-700 hover:bg-skybrand-100 dark:bg-skybrand-950/50 dark:text-skybrand-300 transition-colors"
                        >
                            <RotateCcw :size="13" />
                            <span>Reset Pencarian</span>
                        </button>
                    </div>

                    <!-- Domains Section Rendering -->
                    <div v-for="domain in filteredDomains" :key="domain.key" class="space-y-3">
                        
                        <!-- Domain Section Subheader (Terutama saat mode 'all') -->
                        <div v-if="activeDomainKey === 'all'" class="flex items-center justify-between pt-1 pb-1 border-b border-gray-150 dark:border-gray-800">
                            <div class="flex items-center gap-2">
                                <div class="w-5 h-5 rounded bg-skybrand-50 text-skybrand-600 dark:bg-skybrand-950/40 dark:text-skybrand-400 flex items-center justify-center border border-skybrand-100 dark:border-skybrand-800">
                                    <component :is="getDomainIcon(domain.icon)" :size="12" />
                                </div>
                                <h4 class="text-xs font-bold text-gray-800 dark:text-gray-100">
                                    {{ domain.label }}
                                </h4>
                                <span class="text-[10px] text-gray-400 font-normal">
                                    ({{ domain.modules.length }} modul)
                                </span>
                            </div>

                            <button
                                type="button"
                                @click="toggleDomain(domain, !isDomainAllSelected(domain))"
                                class="text-[11px] font-semibold text-skybrand-600 hover:text-skybrand-700 dark:text-skybrand-400 transition-colors"
                            >
                                {{ isDomainAllSelected(domain) ? 'Batal Semua Domain Ini' : 'Pilih Semua Domain Ini' }}
                            </button>
                        </div>

                        <!-- 2-Column Responsive High-Density Module Grid -->
                        <div class="grid grid-cols-1 xl:grid-cols-2 gap-3.5">
                            <div 
                                v-for="mod in domain.modules" 
                                :key="mod.key" 
                                class="bg-white dark:bg-gray-900 rounded-md border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col justify-between transition-all"
                                :class="{ 'ring-1 ring-skybrand-400/80 dark:ring-skybrand-600/80': getModuleSelectedCount(mod) > 0 }"
                            >
                                <!-- Module Header -->
                                <div class="px-3 py-2 bg-gray-50/80 dark:bg-gray-800/50 rounded-t-md border-b border-gray-150 dark:border-gray-800 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 truncate">
                                        <span class="font-bold text-xs text-gray-800 dark:text-gray-200 truncate">
                                            {{ mod.label }}
                                        </span>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <span 
                                            class="px-1.5 py-0.5 rounded text-[10px] font-bold border"
                                            :class="getModuleSelectedCount(mod) > 0 
                                                ? 'bg-skybrand-50 text-skybrand-700 border-skybrand-200 dark:bg-skybrand-950/50 dark:text-skybrand-300 dark:border-skybrand-800' 
                                                : 'bg-gray-100 text-gray-500 border-gray-200 dark:bg-gray-800 dark:border-gray-700'"
                                        >
                                            {{ getModuleSelectedCount(mod) }}/{{ mod.permissions.length }}
                                        </span>
                                        <CheckboxInput
                                            :modelValue="isModuleAllSelected(mod)"
                                            @update:modelValue="(val) => toggleModule(mod, val)"
                                            title="Pilih Semua di Modul Ini"
                                        />
                                    </div>
                                </div>

                                <!-- Module Permissions Grid -->
                                <div class="p-2.5 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <label
                                        v-for="perm in mod.permissions"
                                        :key="perm.id"
                                        class="flex items-center gap-2 p-1.5 rounded border transition-colors cursor-pointer text-xs select-none"
                                        :class="isPermissionChecked(perm.name) 
                                            ? 'bg-skybrand-50/40 dark:bg-skybrand-950/20 border-skybrand-200 dark:border-skybrand-800/60' 
                                            : 'bg-gray-50/40 dark:bg-gray-800/20 border-gray-150 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/50'"
                                    >
                                        <input
                                            type="checkbox"
                                            :checked="isPermissionChecked(perm.name)"
                                            @change="(e) => togglePermission(perm.name, e.target.checked)"
                                            class="rounded border-gray-300 text-skybrand-600 shadow-sm focus:ring-skybrand-500 dark:border-gray-700 dark:bg-gray-900 w-3.5 h-3.5"
                                        />
                                        <div class="flex flex-col min-w-0">
                                            <span 
                                                class="px-1.5 py-0.2 rounded border text-[9px] font-bold uppercase tracking-wider w-fit"
                                                :class="getActionBadgeClass(perm.action)"
                                            >
                                                {{ perm.action }}
                                            </span>
                                            <span class="text-[11px] text-gray-700 dark:text-gray-300 font-medium truncate mt-0.5" :title="perm.name">
                                                {{ perm.label }}
                                            </span>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

        </div>

    </div>
</template>

<style scoped>
/* Sembunyikan scrollbar native pada horizontal chip strip */
.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
