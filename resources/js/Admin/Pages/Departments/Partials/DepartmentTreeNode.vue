<script setup>
import { ref } from 'vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import Collapsible from '@/Components/UI/Collapsible.vue';
import { 
    Building2, 
    Layers, 
    FolderTree, 
    Users, 
    ChevronRight, 
    Plus, 
    Edit, 
    Trash2 
} from 'lucide-vue-next';

defineOptions({
    name: 'DepartmentTreeNode'
});

const props = defineProps({
    node: {
        type: Object,
        required: true,
    },
    canCreate: {
        type: Boolean,
        default: false,
    },
    canEdit: {
        type: Boolean,
        default: false,
    },
    canDelete: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['edit', 'delete', 'addChild', 'toggleStatus']);

const isExpanded = ref(true);

const toggleExpand = () => {
    isExpanded.value = !isExpanded.value;
};

const getLevelBadge = (level) => {
    switch (level) {
        case 0:
            return { label: 'Level 0: Induk', class: 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800' };
        case 1:
            return { label: 'Level 1: Divisi', class: 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800' };
        default:
            return { label: `Level ${level}: Seksi`, class: 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' };
    }
};

const getNodeIcon = (level) => {
    if (level === 0) return Building2;
    if (level === 1) return Layers;
    return FolderTree;
};
</script>

<template>
    <div class="relative">
        <!-- Node Card -->
        <div 
            class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 rounded-lg border transition-all duration-200 bg-white dark:bg-gray-800/90 hover:border-indigo-300 dark:hover:border-indigo-700 shadow-2xs"
            :class="[
                node.is_active 
                    ? 'border-gray-200 dark:border-gray-700/80' 
                    : 'border-slate-200 dark:border-slate-800 opacity-75 bg-slate-50/50 dark:bg-slate-900/30'
            ]"
        >
            <!-- Left Side: Expand button, Icon & Department Info -->
            <div class="flex items-start sm:items-center gap-2.5 min-w-0">
                <!-- Expand / Collapse Button if has children -->
                <button 
                    v-if="node.all_children && node.all_children.length > 0"
                    type="button" 
                    @click="toggleExpand"
                    class="p-1 -ml-1 text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 rounded transition-colors shrink-0 cursor-pointer"
                    :title="isExpanded ? 'Tutup cabang' : 'Buka cabang'"
                >
                    <ChevronRight 
                        :size="16" 
                        class="transition-transform duration-200" 
                        :class="{ 'rotate-90': isExpanded }" 
                    />
                </button>
                <div v-else class="w-4 shrink-0"></div>

                <!-- Department Level Icon Box -->
                <div 
                    class="w-8 h-8 rounded-md flex items-center justify-center shrink-0 border"
                    :class="[
                        node.level === 0 
                            ? 'bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 border-indigo-200 dark:border-indigo-800' 
                            : node.level === 1
                                ? 'bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 border-sky-200 dark:border-sky-800'
                                : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border-slate-200 dark:border-slate-700'
                    ]"
                >
                    <component :is="getNodeIcon(node.level)" :size="16" />
                </div>

                <!-- Info Texts -->
                <div class="flex flex-col min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span 
                            v-if="node.code" 
                            class="font-mono font-bold text-[11px] px-1.5 py-0.5 rounded border bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700"
                        >
                            {{ node.code }}
                        </span>
                        <span class="font-bold text-sm text-slate-900 dark:text-slate-100 truncate">
                            {{ node.name }}
                        </span>
                        <span 
                            class="text-[10px] font-semibold px-2 py-0.5 rounded-full border"
                            :class="getLevelBadge(node.level).class"
                        >
                            {{ getLevelBadge(node.level).label }}
                        </span>
                    </div>

                    <p v-if="node.description" class="text-xs text-slate-500 dark:text-slate-400 truncate mt-0.5 max-w-md">
                        {{ node.description }}
                    </p>
                </div>
            </div>

            <!-- Right Side: Stats Badges & Actions -->
            <div class="flex flex-wrap items-center gap-3 sm:shrink-0 justify-between sm:justify-end pl-6 sm:pl-0">
                <!-- Employee Count Pill -->
                <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-100 dark:bg-slate-800/80 text-slate-700 dark:text-slate-300 border border-slate-200/80 dark:border-slate-700">
                    <Users :size="13" class="text-slate-500" />
                    <span>{{ node.employees_count || 0 }} Karyawan</span>
                </div>

                <!-- Interactive Status Toggle Button -->
                <button 
                    type="button"
                    @click="emit('toggleStatus', node)"
                    :disabled="!canEdit"
                    class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-xs font-semibold border transition-all cursor-pointer disabled:cursor-not-allowed"
                    :class="[
                        node.is_active 
                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800' 
                            : 'bg-slate-100 text-slate-500 border-slate-200 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'
                    ]"
                    :title="canEdit ? 'Klik untuk mengubah status aktif' : ''"
                >
                    <span class="w-1.5 h-1.5 rounded-full" :class="node.is_active ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                    {{ node.is_active ? 'Aktif' : 'Non-aktif' }}
                </button>

                <!-- Actions Group -->
                <div class="flex items-center gap-1.5">
                    <TableActionButton 
                        v-if="canCreate"
                        :icon="Plus" 
                        @click="emit('addChild', node)" 
                        title="Tambah Sub-Departemen" 
                        severity="info" 
                    />
                    <TableActionButton 
                        v-if="canEdit"
                        :icon="Edit" 
                        @click="emit('edit', node)" 
                        title="Ubah Departemen" 
                        severity="secondary" 
                    />
                    <TableActionButton 
                        v-if="canDelete"
                        :icon="Trash2" 
                        @click="emit('delete', node)" 
                        title="Hapus Departemen" 
                        severity="danger" 
                    />
                </div>
            </div>
        </div>

        <!-- Recursive Children Tree Nodes with Smooth Collapsible Transition -->
        <Collapsible v-if="node.all_children && node.all_children.length > 0" :open="isExpanded">
            <div class="pl-4 sm:pl-6 border-l-2 border-dashed border-indigo-200 dark:border-indigo-900/60 ml-3 sm:ml-4 mt-2 space-y-2 pb-0.5">
                <DepartmentTreeNode 
                    v-for="child in node.all_children" 
                    :key="child.id" 
                    :node="child"
                    :canCreate="canCreate"
                    :canEdit="canEdit"
                    :canDelete="canDelete"
                    @addChild="(n) => emit('addChild', n)"
                    @edit="(n) => emit('edit', n)"
                    @delete="(n) => emit('delete', n)"
                    @toggleStatus="(n) => emit('toggleStatus', n)"
                />
            </div>
        </Collapsible>
    </div>
</template>
