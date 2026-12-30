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

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                gray: {
                    ...defaultTheme.colors.gray,
                    700: '#0d294b',
                    800: '#0a4a85',
                    900: '#0d294b',
                },
                brand: {
                    navy: '#0d294b',
                    blue: '#0a4a85',
                    sky: '#0a68b0',
                    teal: '#0c8770',
                    green: '#1eaa82',
                    mint: '#41c77c',
                    mist: '#eef5f8',
                },
                indigo: {
                    50: '#eef6fb',
                    100: '#d7ebf7',
                    200: '#b3d7ef',
                    300: '#7eb8e0',
                    400: '#0a68b0',
                    500: '#0a68b0',
                    600: '#0a4a85',
                    700: '#0d294b',
                    800: '#0d294b',
                    900: '#0a1c34',
                    950: '#061221',
                },
            },
        },
    },

    plugins: [forms],
};
