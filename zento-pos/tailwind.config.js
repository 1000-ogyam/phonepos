import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                navy: {
                    50: '#eef3f8',
                    100: '#d5e2f0',
                    200: '#b4c9e2',
                    400: '#5d86b8',
                    600: '#1e4e86',
                    700: '#1a446f',
                    800: '#16345c',
                    900: '#0c2340',
                    950: '#071525',
                },
            },
        },
    },

    plugins: [forms],
};
