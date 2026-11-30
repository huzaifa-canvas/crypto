import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Billions Crypto Academy admin theme: mobile app jaisa dark plum + gold.
 *
 * - darkMode 'class' + <html class="dark"> (layouts mein) → saare `dark:` variants hamesha lagte hain.
 * - `slate` palette plum-tinted hai, is liye purane pages (bg-slate-*, text-slate-*) khud app ke rang le lete hain.
 * - `brand` = gold accent (buttons, links, highlights).
 */
// Plum-tinted neutrals (app background #1A1320, cards #2B2430, borders #3A3240)
const plum = {
    50: '#f8f6f9',
    100: '#efebf1',
    200: '#ddd6e1',
    300: '#c6bccb',
    400: '#a89cae',
    500: '#887b8e',
    600: '#5f5466',
    700: '#3a3240',
    800: '#2b2430',
    900: '#221b27',
    950: '#1a1320',
};

export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"DM Sans"', ...defaultTheme.fontFamily.sans],
                display: ['"Clash Display"', '"DM Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Gold accent (app ke buttons / prices: #F6D48B)
                brand: {
                    50: '#fefaef',
                    100: '#fdf2d6',
                    200: '#fae6b2',
                    300: '#f6d48b',
                    400: '#f2c566',
                    500: '#e9b144',
                    600: '#d2992e',
                    700: '#ad7a23',
                    800: '#8a6020',
                    900: '#704e1d',
                    950: '#3f2a0c',
                },
                // Plum-tinted neutrals (app background #1A1320, cards #2B2430, borders #3A3240)
                slate: plum,
                // Laravel pagination views `gray` use karte hain
                gray: plum,
            },
            boxShadow: {
                soft: '0 1px 2px 0 rgb(0 0 0 / 0.25), 0 8px 24px -12px rgb(0 0 0 / 0.45)',
                glow: '0 0 0 1px rgb(246 212 139 / 0.35), 0 10px 30px -12px rgb(246 212 139 / 0.35)',
            },
        },
    },

    plugins: [forms],
};
