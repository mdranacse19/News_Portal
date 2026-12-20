import { toast } from 'vue-sonner';

export type ToastMessage = {
    severity?: 'success' | 'info' | 'warn' | 'error' | 'secondary' | 'contrast';
    summary?: string;
    detail?: string;
    life?: number;
    /** Accepted for PrimeVue call-site compatibility; Sonner has one stack. */
    group?: string;
};

/**
 * PrimeVue-compatible toast API backed by the single Sonner toaster
 * mounted in the app layout.
 */
export function useToast(): { add: (message: ToastMessage) => void } {
    return {
        add({ severity = 'info', summary, detail, life }: ToastMessage): void {
            const title = summary ?? detail ?? '';
            const options = {
                description: summary ? detail : undefined,
                duration: life,
            };

            switch (severity) {
                case 'success':
                    toast.success(title, options);
                    break;
                case 'warn':
                    toast.warning(title, options);
                    break;
                case 'error':
                    toast.error(title, options);
                    break;
                default:
                    toast.info(title, options);
            }
        },
    };
}
