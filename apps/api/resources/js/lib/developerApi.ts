/**
 * JSON client for the Developer Console endpoints.
 *
 * Unlike Inertia visits, errors keep the server message (e.g. raw SQL errors)
 * and extra fields such as `requires_confirmation`.
 */

export interface ConsoleTools {
    sqlWriteEnabled: boolean;
    sqlMaxRows: number;
    dbImportEnabled: boolean;
    dbUploadMaxMb: number;
}

export class ConsoleError extends Error {
    constructor(
        message: string,
        public readonly status: number,
        public readonly data: Record<string, any> = {},
    ) {
        super(message);
    }

    get requiresConfirmation(): boolean {
        return !!this.data.requires_confirmation;
    }
}

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    if (match) {
        return decodeURIComponent(match[1]);
    }

    return (
        (
            document.querySelector(
                'meta[name="csrf-token"]',
            ) as HTMLMetaElement | null
        )?.content ?? ''
    );
}

export async function consoleRequest<T = any>(
    method: 'get' | 'post' | 'delete',
    url: string,
    body?: Record<string, any> | FormData,
): Promise<T> {
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-XSRF-TOKEN': xsrfToken(),
    };

    let payload: BodyInit | undefined;

    if (body instanceof FormData) {
        payload = body;
    } else if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
        payload = JSON.stringify(body);
    }

    const response = await fetch(url, {
        method: method.toUpperCase(),
        headers,
        body: payload,
        credentials: 'same-origin',
    });

    const text = await response.text();
    let data: any = {};

    try {
        data = text ? JSON.parse(text) : {};
    } catch {
        data = { message: text.slice(0, 500) };
    }

    if (!response.ok) {
        const validation = data.errors
            ? Object.values(data.errors).flat().join(' ')
            : '';
        throw new ConsoleError(
            validation || data.message || `Request failed (${response.status})`,
            response.status,
            data,
        );
    }

    return data as T;
}

export const consoleGet = <T = any>(url: string) =>
    consoleRequest<T>('get', url);
export const consolePost = <T = any>(
    url: string,
    body?: Record<string, any> | FormData,
) => consoleRequest<T>('post', url, body ?? {});
export const consoleDelete = <T = any>(url: string) =>
    consoleRequest<T>('delete', url);

export function formatBytes(bytes: number | null | undefined): string {
    if (bytes === null || bytes === undefined || Number.isNaN(bytes)) {
        return '—';
    }

    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    let value = bytes;
    let unit = 0;

    while (value >= 1024 && unit < units.length - 1) {
        value /= 1024;
        unit++;
    }

    return `${value.toFixed(unit === 0 ? 0 : 1)} ${units[unit]}`;
}

export function errorMessage(error: unknown): string {
    return error instanceof Error ? error.message : String(error);
}
