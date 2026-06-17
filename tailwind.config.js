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
                oxblood: {
                    50: '#fdf3f4',
                    100: '#fbe4e7',
                    200: '#f6ced4',
                    300: '#f0adb7',
                    400: '#e67c8d',
                    500: '#d64c63',
                    600: '#e11d48',
                    700: '#be123c',
                    800: '#9f1239',
                    900: '#3b0413',
                    950: '#1c0108',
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
