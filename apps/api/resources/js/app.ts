import { createInertiaApp } from '@inertiajs/vue3';
import Aura from '@primeuix/themes/aura';
import { definePreset } from '@primeuix/themes';
import PrimeVue from 'primevue/config';
import ConfirmationService from 'primevue/confirmationservice';
import Tooltip from 'primevue/tooltip';
import 'primeicons/primeicons.css';
import '../css/loader.css';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

// Editorial newsroom preset: crimson brand, warm paper neutrals, 6px controls.
const NewsPreset = definePreset(Aura, {
    primitive: {
        borderRadius: {
            none: '0',
            xs: '2px',
            sm: '4px',
            md: '6px',
            lg: '8px',
            xl: '12px',
        },
    },
    semantic: {
        focusRing: {
            width: '2px',
            style: 'solid',
            color: '{primary.color}',
            offset: '2px',
        },
        primary: {
            50: '#fef2f2',
            100: '#fee2e2',
            200: '#fecaca',
            300: '#fca5a5',
            400: '#f87171',
            500: '#dc2626',
            600: '#b80000',
            700: '#990000',
            800: '#7f0000',
            900: '#660000',
            950: '#450a0a',
        },
        colorScheme: {
            light: {
                surface: {
                    0: '#ffffff',
                    50: '#faf9f7',
                    100: '#f3f1ed',
                    200: '#e6e2dc',
                    300: '#d4cfc7',
                    400: '#a8a29a',
                    500: '#78736c',
                    600: '#5f6670',
                    700: '#3f444b',
                    800: '#26292e',
                    900: '#16181b',
                    950: '#0d0f11',
                },
                primary: {
                    color: '{primary.600}',
                    contrastColor: '#ffffff',
                    hoverColor: '{primary.700}',
                    activeColor: '{primary.800}',
                },
            },
            dark: {
                surface: {
                    0: '#ffffff',
                    50: '#f4f4f5',
                    100: '#e4e4e7',
                    200: '#c9ced6',
                    300: '#a1a7b0',
                    400: '#7d848e',
                    500: '#5f6670',
                    600: '#3f444b',
                    700: '#2f333a',
                    800: '#22262c',
                    900: '#1a1d21',
                    950: '#121417',
                },
                primary: {
                    color: '{primary.500}',
                    contrastColor: '#ffffff',
                    hoverColor: '{primary.400}',
                    activeColor: '{primary.300}',
                },
            },
        },
    },
    components: {
        button: {
            colorScheme: {
                light: {
                    text: { danger: { color: '{red.700}' } },
                    outlined: { danger: { color: '{red.700}' } },
                },
            },
        },
        togglebutton: {
            colorScheme: {
                light: { root: { color: '{surface.700}' } },
            },
        },
    },
});

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    withApp: (app) => {
        app.use(PrimeVue, {
            theme: {
                preset: NewsPreset,
                options: {
                    darkModeSelector: '.dark',
                    cssLayer: {
                        name: 'primevue',
                        order: 'theme, base, primevue',
                    },
                },
            },
        })
            .use(ConfirmationService)
            .directive('tooltip', Tooltip);

        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#e5484d',
    },
});

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();
