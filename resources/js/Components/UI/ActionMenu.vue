<script setup>
import { ref, computed } from 'vue';
import Menu from 'primevue/menu';
import SecondaryButton from './SecondaryButton.vue';
import { ChevronDown } from 'lucide-vue-next'; // Ikon default

const props = defineProps({
    items: { type: Array, required: true },
    label: { type: String, default: 'Opsi' },
    icon: { type: [String, Object, Function], default: () => ChevronDown } // Default Lucide
});

const formattedItems = computed(() => {
    return (props.items || []).map(item => ({
        ...item,
        command: item.command || item.action
    }));
});

const menu = ref();
const toggleMenu = (event) => menu.value.toggle(event);
</script>

<template>
    <div>
        <SecondaryButton :label="label" :icon="icon" @click="toggleMenu" aria-haspopup="true" aria-controls="overlay_menu" />
        <Menu ref="menu" id="overlay_menu" :model="formattedItems" :popup="true" class="w-48">
            <template #item="{ item, props: itemProps }">
                <a class="flex items-center px-4 py-2 cursor-pointer text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors" v-bind="itemProps.action">
                    <component v-if="item.icon && (typeof item.icon === 'object' || typeof item.icon === 'function')" :is="item.icon" :size="16" class="mr-3 text-gray-500 shrink-0" />
                    <span class="font-medium" :class="item.class">{{ item.label }}</span>
                </a>
            </template>
        </Menu>
    </div>
</template>
