<script setup>
import { ref } from 'vue';
import Menu from 'primevue/menu';
import SecondaryButton from './SecondaryButton.vue'; // Kita pakai tombol buatan kita

// Menerima prop 'items' yang berisi daftar menu (label, icon, fungsi klik)
defineProps({
    items: {
        type: Array,
        required: true
    },
    label: {
        type: String,
        default: 'Opsi'
    },
    icon: {
        type: String,
        default: 'expand_more' // Icon panah ke bawah dari Google Material
    }
});

const menu = ref();

// Fungsi untuk membuka/menutup dropdown tepat di bawah tombol yang diklik
const toggleMenu = (event) => {
    menu.value.toggle(event);
};
</script>

<template>
    <div>
        <SecondaryButton 
            :label="label" 
            :icon="icon" 
            @click="toggleMenu" 
            aria-haspopup="true" 
            aria-controls="overlay_menu" 
        />

        <Menu 
            ref="menu" 
            id="overlay_menu" 
            :model="items" 
            :popup="true" 
            class="w-48"
        >
            <template #item="{ item, props }">
                <a 
                    v-ripple 
                    class="flex items-center px-4 py-2 cursor-pointer text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors" 
                    v-bind="props.action"
                    @click="item.command ? item.command() : null"
                >
                    <span v-if="item.icon" class="material-symbols-rounded text-[18px] mr-3 text-gray-500">{{ item.icon }}</span>
                    <span class="font-medium" :class="item.class">{{ item.label }}</span>
                </a>
            </template>
        </Menu>
    </div>
</template>