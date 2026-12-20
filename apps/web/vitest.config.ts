import { defineVitestProject } from '@nuxt/test-utils/config';
import { defineConfig } from 'vitest/config';

// Tests use the bundled bn/en list instead of asking a running API (i18n/module.ts).
process.env.NUXT_LANGUAGES_SOURCE ??= 'static';

// Builds use the bundled bn/en list instead of asking a running API (i18n/module.ts).
process.env.NUXT_LANGUAGES_SOURCE ??= 'static';

export default defineConfig({
    test: {
        projects: [
            // Components and composables inside the Nuxt runtime (happy-dom).
            await defineVitestProject({
                test: {
                    name: 'nuxt',
                    environment: 'nuxt',
                    include: ['tests/components/**/*.test.ts'],
                },
            }),
            // Built app served over HTTP against a mock API.
            {
                test: {
                    name: 'e2e',
                    environment: 'node',
                    include: ['tests/e2e/**/*.test.ts'],
                    testTimeout: 30_000,
                    hookTimeout: 300_000,
                },
            },
        ],
    },
});
