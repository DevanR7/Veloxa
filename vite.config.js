import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import path from 'path';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/js/Admin/app.js',     // Entry point untuk Portal Admin
                'resources/js/Client/app.js',    // Entry point untuk Portal Client B2B
                'resources/css/web/app.css',     // Stylesheet Web Publik
                'resources/js/web/app.js',       // Script Web Publik
            ],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    resolve: {
        alias: {
            '@': path.resolve(__dirname, './resources/js'),
        },
    },
    build: {
        chunkSizeWarningLimit: 1500,
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules')) {
                        if (id.includes('echarts') || id.includes('zrender')) {
                            return 'vendor-echarts';
                        }
                        if (id.includes('primevue')) {
                            return 'vendor-primevue';
                        }
                        if (id.includes('tsparticles')) {
                            return 'vendor-particles';
                        }
                        if (id.includes('vue') || id.includes('@inertiajs') || id.includes('pinia')) {
                            return 'vendor-vue';
                        }
                        return 'vendor';
                    }
                },
            },
        },
    },
});
