import type { Directive } from 'vue';
import type { Auth, ContentSettings } from '@/types/auth';
import type { AiSettings, LoaderSettings } from '@/types/content';

export type SharedNavCounts = {
    review: number;
    breaking: number;
    unreadMessages: number;
    notifications: number;
};

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            timezone: string;
            auth: Auth;
            content: ContentSettings;
            ai?: AiSettings;
            loader?: LoaderSettings;
            navCounts?: SharedNavCounts;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}

declare module 'vue' {
    interface GlobalDirectives {
        vFocus: Directive<HTMLElement, boolean | undefined>;
    }

    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
    }
}
