import type { PageType } from './api';

declare module '#app' {
    interface PageMeta {
        /** Which AdSense / analytics page group this route belongs to. */
        pageType?: PageType;
    }
}

export {};
