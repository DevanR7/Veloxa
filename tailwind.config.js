import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    darkMode: 'class',

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: '#0f172a', 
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
                    900: '#0f172a',
                    950: '#020617',
                },
                skybrand: {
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
                }
            },
        },
    },

    plugins: [
        forms({
            strategy: 'class',
        }),
    ],
};
