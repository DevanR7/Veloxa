import '../../css/partner/app.css';
import '../bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { createPinia } from 'pinia';
import { ZiggyVue } from '../../../vendor/tightenco/ziggy';

// 1. Import PrimeVue & Theme
import PrimeVue from 'primevue/config';
import Aura from '@primevue/themes/aura';

// 2. Import Komponen PrimeVue yang dibutuhkan untuk Login
import InputText from 'primevue/inputtext';
import Password from 'primevue/password';
import Button from 'primevue/button';
import Checkbox from 'primevue/checkbox';
import Message from 'primevue/message';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';
const pinia = createPinia();

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) });

        // Gunakan Plugin
        app.use(plugin)
           .use(pinia)
           .use(ZiggyVue)
           // 3. Konfigurasi PrimeVue dengan Tema Aura
           .use(PrimeVue, {
               theme: {
                   preset: Aura,
                   options: {
                       darkModeSelector: '.dark', // Konfigurasi dark mode jika nanti dibutuhkan
                   }
               }
           });

        // 4. Daftarkan Komponen PrimeVue secara Global
        app.component('InputText', InputText);
        app.component('Password', Password);
        app.component('Button', Button);
        app.component('Checkbox', Checkbox);
        app.component('Message', Message);

        app.mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});