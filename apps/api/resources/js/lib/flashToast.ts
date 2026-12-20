import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import type { FlashToast } from '@/types/ui';

export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const data = flash?.toast as FlashToast | undefined;

        if (!data) {
            return;
        }

        const action = data.action;

        toast[data.type](data.message, {
            duration: action ? 8000 : undefined,
            action: action
                ? {
                      label: action.label,
                      onClick: () =>
                          window.open(action.url, '_blank', 'noopener'),
                  }
                : undefined,
        });
    });
}
