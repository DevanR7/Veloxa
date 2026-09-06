import '../../css/admin/app.css'; 
import '../bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { createPinia } from 'pinia';
import { ZiggyVue } from '../../../vendor/tightenco/ziggy';
import GlobalToast from '@/Components/UI/GlobalToast.vue';

// Konfigurasi PrimeVue
import PrimeVue from 'primevue/config';
import Aura from '@primevue/themes/aura';
import { definePreset } from '@primevue/themes';
import InputText from 'primevue/inputtext';
import Password from 'primevue/password';
import Button from 'primevue/button';
import Checkbox from 'primevue/checkbox';
import Message from 'primevue/message';
import ConfirmationService from 'primevue/confirmationservice';
import ToastService from 'primevue/toastservice';
import Tooltip from 'primevue/tooltip';

// IMPORT tsParticles
import Particles from "@tsparticles/vue3";
import { loadSlim } from "@tsparticles/slim"; 

// IMPORT ECHARTS
import ECharts from 'vue-echarts';
import * as echarts from 'echarts'; 

// IMPORT PERMISSIONS (Wajib agar SidebarLinks tidak crash)
import { usePermissions } from './Composables/usePermissions';

// 1. BUAT PRESET KUSTOM (Mengganti warna hijau menjadi warna Slate/Brand TDS)
const TDSPreset = definePreset(Aura, {
    semantic: {
        primary: {
            50: '#f8fafc',
            100: '#f1f5f9',
            200: '#e2e8f0',
            300: '#cbd5e1',
            400: '#94a3b8',
            500: '#64748b',
            600: '#475569',
            700: '#334155',
            800: '#1e293b',
            900: '#0f172a', // Ini adalah warna target Anda (brand)
            950: '#020617',
        },
        surface: {
            0: '#ffffff',
            50: '#fafafa',
            100: '#f4f4f5',
            200: '#e4e4e7',
            300: '#d4d4d8',
            400: '#a1a1aa',
            500: '#71717a',
            600: '#52525b',
            700: '#3f3f46',
            800: '#27272a',
            900: '#18181b',
            950: '#09090b',
        },
        colorScheme: {
            light: {
                primary: {
                    color: '{primary.900}', // Memaksa latar tombol menjadi #0f172a
                    contrastColor: '#ffffff', // Teks di dalam tombol menjadi putih
                    hoverColor: '{primary.800}', // Saat dihover, sedikit lebih terang
                    activeColor: '{primary.950}' // Saat diklik, sangat gelap
                },
                highlight: {
                    background: '{primary.50}',
                    focusBackground: '{primary.100}',
                    color: '{primary.900}',
                    focusColor: '{primary.800}'
                }
            },
            dark: {
                primary: {
                    color: '{primary.300}', // Di mode gelap, tombol butuh warna lebih terang agar terlihat
                    contrastColor: '{primary.950}',
                    hoverColor: '{primary.200}',
                    activeColor: '{primary.100}'
                },
                highlight: {
                    background: 'rgba(148, 163, 184, 0.2)', // Slate-400 dengan opacity
                    focusBackground: 'rgba(148, 163, 184, 0.3)',
                    color: '{primary.300}',
                    focusColor: '{primary.200}'
                }
            }
        }
    },
    components: {
        button: {
            colorScheme: {
                dark: {
                    outlined: {
                        primary: {
                            color: '{primary.400}',
                            borderColor: '{primary.400}',
                            hoverBackground: 'rgba(148, 163, 184, 0.05)',
                            activeBackground: 'rgba(148, 163, 184, 0.1)'
                        }
                    }
                }
            }
        }
    }
});

const appName = import.meta.env.VITE_APP_NAME || 'Trois Dinamika';
const pinia = createPinia();

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        const app = createApp({ 
            render: () => h('div', [
                h(App, props),
                h(GlobalToast)
            ]) 
        });

        app.use(plugin)
           .use(pinia)
           .use(ZiggyVue)
           .use(PrimeVue, {
               theme: {
                   preset: TDSPreset,
                   options: {
                       darkModeSelector: '.dark',
                   }
               },
               zIndex: {
                   modal: 1100,        // Dialog, Sidebar, Modal
                   overlay: 1000,      // Dropdown, Popover
                   menu: 1000,         // Context Menu
                   tooltip: 1100,      // Tooltip
                   toast: 1200         // Toast (Harus selalu paling tinggi)
               }
           })
           .use(ConfirmationService)
           .use(ToastService)
           .use(Particles, {
               init: async engine => {
                   await loadSlim(engine); 
               },
           })
           .directive('tooltip', Tooltip);

        // Register PrimeVue & ECharts Components Globals
        app.component('InputText', InputText);
        app.component('Password', Password);
        app.component('Button', Button);
        app.component('Checkbox', Checkbox);
        app.component('Message', Message);
        app.component('v-chart', ECharts);

        // Register Custom Auth Helpers Globals ($can & $role)
        const { hasPermission, hasRole } = usePermissions();
        app.config.globalProperties.$can = hasPermission;
        app.config.globalProperties.$role = hasRole;

        // Register Global Translation Helpers ($t & $__)
        app.config.globalProperties.$t = (key, replacements, defaultText) => {
            const page = app.config.globalProperties.$page;
            const translations = page?.props?.translations || {};
            let translation = translations[key];
            if (translation === undefined) {
                translation = defaultText !== undefined && defaultText !== null ? defaultText : key;
            }
            if (typeof replacements === 'object' && replacements !== null) {
                Object.keys(replacements).forEach((placeholder) => {
                    translation = String(translation).replace(`:${placeholder}`, replacements[placeholder]);
                });
            }
            return translation;
        };
        app.config.globalProperties.$__ = app.config.globalProperties.$t;

        app.mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});