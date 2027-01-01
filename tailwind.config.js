import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Tailwind configuration for the BACK OFFICE.
 *
 * Cartes blanches très arrondies sur fond gris-bleu, bleu ESCAT pour les
 * actions, vert citron en touche. Propre au back-office.
 *
 * The public site uses tailwind.site.config.js instead.
 */

/** Neutres froids de l'administration. */
const neutral = {
    0: '#FFFFFF',
    50: '#F3F5FA',
    100: '#E8EBF3',
    200: '#D5DAE6',
    300: '#B4BBCB',
    500: '#636B7E',
    700: '#333A4A',
    800: '#1E2431',
    900: '#141824',
    950: '#0B0E16',
};

export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/laravel/jetstream/**/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/Livewire/**/*.php',
    ],

    theme: {
        extend: {
            colors: {
                neutral,

                // Semantic aliases used across the back-office markup.
                ink: {
                    DEFAULT: neutral[900],
                    soft: neutral[800],
                    muted: neutral[500],
                },
                paper: {
                    DEFAULT: neutral[0],
                    warm: neutral[50],
                    dim: neutral[100],
                },
                // Bleu de marque ESCAT, utilisé pour les boutons pleins.
                brand: {
                    DEFAULT: '#2646D0',
                    dark: '#1C35A0',
                    navy: '#0E1F66',
                    soft: '#E9EDFC',
                },

                // Vert citron : touche vive, toujours sous un texte sombre.
                lime: {
                    DEFAULT: '#C8F04F',
                    deep: '#9CC41F',
                    ink: '#2F3D00',
                },

                accent: {
                    DEFAULT: '#2646D0',
                    soft: '#6C84E6',
                    deep: '#1C35A0',
                },

                // Fond gris-bleu, cartes blanches sans filet, champs teintés.
                app: {
                    frame: '#DFE3EC',
                    bg: '#F0F2F8',
                    card: '#FFFFFF',
                    field: '#F3F5FA',
                    line: '#E8EBF3',
                    text: '#141824',
                    muted: '#636B7E',
                },
                tile: {
                    blue: '#DFF0FA',
                    'blue-ink': '#299CDB',
                    amber: '#FEF4E4',
                    'amber-ink': '#F7B84B',
                    cyan: '#DAF4F0',
                    'cyan-ink': '#0AB39C',
                    violet: '#EDE7FB',
                    'violet-ink': '#6559CC',
                },
                trend: {
                    up: '#0AB39C',
                    'up-bg': '#DAF4F0',
                    down: '#F06548',
                    'down-bg': '#FDE8E4',
                },
            },

            fontFamily: {
                // The template declares DM Sans and lets it fall back to the
                // system sans; the public site does the same, so the two match.
                sans: ['"DM Sans"', ...defaultTheme.fontFamily.sans],
                display: ['"DM Sans"', ...defaultTheme.fontFamily.sans],
            },

            fontSize: {
                'display-sm': ['clamp(1.5rem, 1rem + 1.6vw, 2.25rem)', { lineHeight: '1.2', letterSpacing: '-0.01em' }],
                'display-md': ['clamp(2rem, 1.2rem + 3vw, 3rem)', { lineHeight: '1.15', letterSpacing: '-0.01em' }],
                btn: ['14px', { lineHeight: '1.4', letterSpacing: '0' }],
            },

            borderRadius: {
                card: '1.25rem',
                panel: '2rem',
            },

            maxWidth: {
                prose: '68ch',
            },

            transitionTimingFunction: {
                'out-expo': 'cubic-bezier(0.16, 1, 0.3, 1)',
            },
        },
    },

    plugins: [forms],
};
