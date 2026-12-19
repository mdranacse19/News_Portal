import { usePage } from '@inertiajs/vue3';

const DEVELOPER = 'Developer';

function auth() {
    return usePage().props.auth;
}

export function isDeveloper(): boolean {
    return auth()?.isDeveloper === true;
}

export function hasRole(role: string | string[]): boolean {
    const roles = auth()?.roles ?? [];
    const wanted = Array.isArray(role) ? role : [role];

    return roles.includes(DEVELOPER) || wanted.some((r) => roles.includes(r));
}

/**
 * Mirrors Gate::before on the server: developers pass every check.
 */
export function hasPermission(permission: string | string[]): boolean {
    if (isDeveloper()) {
        return true;
    }

    const granted = auth()?.permissions ?? [];
    const wanted = Array.isArray(permission) ? permission : [permission];

    return wanted.some((p) => granted.includes(p));
}

export function hasEveryPermission(permissions: string[]): boolean {
    if (isDeveloper()) {
        return true;
    }

    const granted = auth()?.permissions ?? [];

    return permissions.every((p) => granted.includes(p));
}
