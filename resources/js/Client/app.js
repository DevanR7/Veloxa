import '../../css/admin/app.css'; // Re-use the same tailwind styles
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

// 1. BUAT PRESET KUSTOM (Mengganti warna hijau menjadi warna Slate/Brand TDS)
const TDSPreset = definePreset(Aura, {
    semantic: {
        primary: {
            50: '#f0f7fd',
            100: '#c4e2f5',
            200: '#99cdef',
            300: '#6db8e9',
            400: '#4bb8fa',
            500: '#1591dc',
            600: '#107ac2',
            700: '#2c5ead',
            800: '#224887',
            900: '#163261',
            950: '#0e1f3f',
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
                    color: '{primary.700}', // Use solid blue sky #2C5EAD
                    contrastColor: '#ffffff',
                    hoverColor: '{primary.800}', // Go darker on hover
                    activeColor: '{primary.900}'
                },
                highlight: {
                    background: '{primary.50}',
                    focusBackground: '{primary.100}',
                    color: '{primary.700}',
                    focusColor: '{primary.800}'
                }
            },
            dark: {
                primary: {
                    color: '{primary.400}', // Use bright sky blue for contrast
                    contrastColor: '{primary.950}',
                    hoverColor: '{primary.300}',
                    activeColor: '{primary.200}'
                },
                highlight: {
                    background: 'rgba(75, 184, 250, 0.2)', // Sky-400 opacity
                    focusBackground: 'rgba(75, 184, 250, 0.3)',
                    color: '{primary.400}',
                    focusColor: '{primary.300}'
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
                            hoverBackground: 'rgba(75, 184, 250, 0.05)',
                            activeBackground: 'rgba(75, 184, 250, 0.1)'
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
    resolve: (name) => {
        const pageName = name.startsWith('Client/') ? name.substring(7) : name;
        return resolvePageComponent(
            `./Pages/${pageName}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        );
    },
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
                   modal: 1100,        
                   overlay: 1000,      
                   menu: 1000,         
                   tooltip: 1100,      
                   toast: 1200         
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
