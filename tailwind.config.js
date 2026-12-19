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
                swiss: {
                    bg: '#F4F2FC',
                    surface: '#FFFFFF',
                    border: '#C4C5D5',
                    text: '#1A1B22',
                    muted: '#444653',
                    primary: '#00288E',
                    chip: '#DDE1FF',
                },
                priority: {
                    critical: {
                        bg: '#FFDAD6',
                        text: '#93000A',
                    },
                    high: {
                        bg: '#FEF3C7',
                        text: '#92400E',
                    },
                    medium: {
                        bg: '#DDE1FF',
                        text: '#00288E',
                    },
                    low: {
                        bg: '#EEEDF7',
                        text: '#444653',
                    },
                },
                status: {
                    waiting: {
                        bg: '#FEF3C7',
                        text: '#92400E',
                    },
                    progress: {
                        bg: '#E0F2FE',
                        text: '#075985',
                    },
                    verification: {
                        bg: '#DDE1FF',
                        text: '#00288E',
                    },
                    done: {
                        bg: '#DCFCE7',
                        text: '#166534',
                    },
                },
            },
        },
    },

    plugins: [forms],
};
